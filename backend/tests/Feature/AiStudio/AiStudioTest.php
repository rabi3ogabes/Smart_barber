<?php

use App\Core\Contracts\AiImageProvider;
use App\Core\Contracts\StorageService;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Media\Media;
use App\Modules\AiStudio\Actions\PurgeExpiredOriginals;
use App\Modules\AiStudio\Jobs\GenerateHairstyleJob;
use App\Modules\AiStudio\Jobs\PurgeStudioMedia;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\Recommendation;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\AiStudio\Support\StudioLimits;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BookingFixture as F;

/** A provider that fails [failures] times, then returns a recognisable result; records its inputs. */
final class ScriptedImageProvider implements AiImageProvider
{
    /** @var list<string> */
    public array $inputs = [];

    public function __construct(public int $failures = 0) {}

    public function name(): string
    {
        return 'scripted';
    }

    public function model(): ?string
    {
        return 'test-1';
    }

    public function generateHairstyle(string $originalImage, array $params): array
    {
        $this->inputs[] = $originalImage;
        if ($this->failures-- > 0) {
            throw new RuntimeException('provider timeout');
        }
        $img = imagecreatetruecolor(512, 512);
        ob_start();
        imagejpeg($img);

        return ['image' => (string) ob_get_clean(), 'mime' => 'image/jpeg', 'cost_units' => 3];
    }
}

function studio(object $test, bool $feature = true): array
{
    Storage::fake('media');
    $f = F::make($test);
    if ($feature) {
        Feature::enable($f->salon, Feature::AI_STUDIO);
    }
    $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
    $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());

    return [$f, $test->customerHeaders($account), $account];
}

/** A JPEG with an EXIF (APP1) segment carrying a GPS-like marker. */
function photoWithExif(int $w = 1600, int $h = 2000): UploadedFile
{
    $img = imagecreatetruecolor($w, $h);
    ob_start();
    imagejpeg($img, null, 90);
    $jpeg = (string) ob_get_clean();
    $payload = "Exif\0\0MM\0*\0\0\0\x08\0\0".'GPS-SECRET-LOCATION';
    $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
    $path = tempnam(sys_get_temp_dir(), 'exif').'.jpg';
    file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

    return new UploadedFile($path, 'me.jpg', 'image/jpeg', null, true);
}

function salonQ(F $f): string
{
    return '?salon='.$f->salon->slug;
}

function key9(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

it('is off unless the salon has the ai_studio feature', function () {
    [$f, $h] = studio($this, feature: false);
    $this->getJson('/api/v1/customer/ai-studio'.salonQ($f), $h)->assertForbidden()->assertJsonPath('code', 'FEATURE_NOT_AVAILABLE');
    $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif()], $h)->assertForbidden();
});

it('stores the photo stripped of EXIF and resized, and never changes it', function () {
    [$f, $h] = studio($this);
    $provider = new ScriptedImageProvider;
    app()->instance(AiImageProvider::class, $provider);

    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif()], $h)->assertCreated()->json('data.id');
    $original = $f->run(fn () => StudioSession::query()->with('originalPhoto')->where('public_id', $session)->sole()->originalPhoto);
    $bytes = Storage::disk('media')->get($original->path);
    [$w, $h2] = getimagesizefromstring($bytes);
    expect($bytes)->not->toContain('GPS-SECRET-LOCATION')->not->toContain('Exif')
        ->and(max($w, $h2))->toBe(1024)
        ->and($original->visibility)->toBe('private')->and($original->contains_pii)->toBeTrue();
    $hash = hash('sha256', $bytes);

    $style = $f->run(fn () => HaircutStyle::query()->where('kind', 'hair')->orderBy('sort_order')->firstOrFail());
    $gen = $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['hairstyle' => $style->public_id, 'fade' => 'low'], $h + key9())->assertStatus(202)->json('data.id');
    $this->getJson("/api/v1/customer/ai-studio/generations/{$gen}".salonQ($f), $h)->assertOk()
        ->assertJsonPath('data.status', 'succeeded')->assertJsonPath('data.style.name.en', 'Low fade');

    $g = $f->run(fn () => Generation::query()->where('public_id', $gen)->sole());
    expect($g->result_media_id)->not->toBe($original->id)
        ->and($g->provider)->toBe('scripted')->and($g->cost_units)->toBe(3)->and($g->latency_ms)->not->toBeNull()
        ->and($provider->inputs)->toBe([$bytes]) // the provider got the prepared original
        ->and(hash('sha256', Storage::disk('media')->get($original->path)))->toBe($hash) // untouched
        ->and($f->run(fn () => DB::table('usage_records')->where('meter', 'ai_generation')->count()))->toBe(1);
});

it('refuses a photo that is too small or not an image', function () {
    [$f, $h] = studio($this);
    $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => UploadedFile::fake()->image('tiny.jpg', 100, 100)], $h)->assertUnprocessable()->assertJsonPath('code', 'AI_PHOTO_INVALID');
    $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], $h)->assertUnprocessable();
});

it('limits try-ons per customer per day and per salon per month; failures do not count', function () {
    [$f, $h] = studio($this);
    app()->instance(AiImageProvider::class, new ScriptedImageProvider);
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $try = fn () => $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9());

    foreach (range(1, 5) as $i) {
        $try()->assertStatus(202);
    }
    $try()->assertStatus(429)->assertJsonPath('code', 'AI_STUDIO_DAILY_LIMIT');
    $f->run(fn () => Generation::query()->latest('id')->first()->forceFill(['status' => 'failed'])->save());
    $try()->assertStatus(202); // a failed one gave its slot back

    $this->travel(1)->days();
    $f->run(fn () => SalonFeature::query()->where('feature_key', Feature::AI_STUDIO)->update(['limits' => json_encode(['generations_per_month' => 5])]));
    $try()->assertStatus(429)->assertJsonPath('code', 'AI_STUDIO_MONTHLY_LIMIT');
    $this->getJson('/api/v1/customer/ai-studio'.salonQ($f), $h)->assertOk()->assertJsonPath('data.usage.salon_quota_reached', true)->assertJsonPath('data.usage.daily_used', 0)->assertJsonMissingPath('data.usage.monthly_used');
})->skip(fn () => now('Asia/Qatar')->day === (int) now('Asia/Qatar')->endOfMonth()->format('d'), 'month rolls over during the test');

it('retries a failing provider and fails cleanly after the last attempt', function () {
    [$f, $h] = studio($this);
    Queue::fake();
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $gen = $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9())->assertStatus(202)->json('data.id');
    Queue::assertPushedOn('ai', GenerateHairstyleJob::class);
    $id = $f->run(fn () => Generation::query()->where('public_id', $gen)->value('id'));
    $job = new GenerateHairstyleJob($id, $f->salon->id);

    // Attempt 1 fails (the queue retries it); attempt 2 succeeds.
    app()->instance(AiImageProvider::class, $provider = new ScriptedImageProvider(failures: 1));
    expect(fn () => app()->call([$job, 'handle']))->toThrow(RuntimeException::class);
    expect($f->run(fn () => Generation::query()->find($id)->only(['status', 'attempts'])))->toBe(['status' => 'processing', 'attempts' => 1]);
    app()->call([$job, 'handle']);
    expect($f->run(fn () => Generation::query()->find($id)->only(['status', 'attempts'])))->toBe(['status' => 'succeeded', 'attempts' => 2]);

    // A second generation fails every attempt: the queue calls failed(), the app shows a friendly error.
    $gen2 = $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'long'], $h + key9())->json('data.id');
    $id2 = $f->run(fn () => Generation::query()->where('public_id', $gen2)->value('id'));
    (new GenerateHairstyleJob($id2, $f->salon->id))->failed(new RuntimeException('provider timeout'));
    $this->getJson("/api/v1/customer/ai-studio/generations/{$gen2}".salonQ($f), $h)->assertOk()
        ->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error.code', 'PROVIDER_ERROR')
        ->assertJsonPath('data.error.message', 'We couldn’t create this preview. Please try again.')
        ->assertJsonPath('data.result_url', null);
    // A duplicate delivery after it settled does nothing.
    app()->call([new GenerateHairstyleJob($id2, $f->salon->id), 'handle']);
    expect($f->run(fn () => Generation::query()->find($id2)->status))->toBe('failed')
        ->and($f->run(fn () => DB::table('usage_records')->where('meter', 'ai_generation')->count()))->toBe(1); // only the success is billed
});

it('lets the customer delete a session with its photos, and purges originals after the retention days', function () {
    [$f, $h] = studio($this);
    app()->instance(AiImageProvider::class, new ScriptedImageProvider);
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $gen = $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9())->json('data.id');
    $this->postJson("/api/v1/customer/ai-studio/generations/{$gen}/save".salonQ($f), [], $h)->assertOk()->assertJsonPath('data.saved', true);
    $s = $f->run(fn () => StudioSession::query()->where('public_id', $session)->sole());
    $files = [$s->original_media_id, $f->run(fn () => Generation::query()->where('public_id', $gen)->value('result_media_id'))];

    Bus::fake([PurgeStudioMedia::class]);
    $this->deleteJson("/api/v1/customer/ai-studio/sessions/{$session}".salonQ($f), [], $h)->assertOk();
    Bus::assertDispatched(PurgeStudioMedia::class, fn ($job) => $job->mediaIds === $files);
    $this->getJson("/api/v1/customer/ai-studio/generations/{$gen}".salonQ($f), $h)->assertNotFound();
    $this->getJson('/api/v1/customer/ai-studio'.salonQ($f), $h)->assertJsonCount(0, 'data.saved')->assertJsonCount(0, 'data.sessions');
    (new PurgeStudioMedia($f->salon->id, $files))->handle(app(StorageService::class));
    expect($f->run(fn () => Media::query()->whereIn('id', $files)->count()))->toBe(0);

    // Retention: originals older than 30 days are purged; the session can't make new try-ons.
    Bus::fake([PurgeStudioMedia::class]);
    $old = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $this->travel(31)->days();
    expect($f->run(fn () => app(PurgeExpiredOriginals::class)()))->toBe(1);
    Bus::assertDispatched(PurgeStudioMedia::class);
    $this->postJson("/api/v1/customer/ai-studio/sessions/{$old}/generations".salonQ($f), ['length' => 'short'], $h + key9())->assertStatus(409)->assertJsonPath('code', 'AI_SESSION_EXPIRED');
});

it('recommends the salon’s styles from the answers, labelled as a suggestion, mapped to a barber', function () {
    [$f, $h] = studio($this);
    $f->run(fn () => Barber::query()->whereKey($f->barberB->id)->update(['specialties' => json_encode(['classic_cut'])]));
    $res = $this->postJson('/api/v1/customer/ai-studio/recommendations'.salonQ($f), ['maintenance' => 'low', 'length' => 'short', 'vibe' => 'modern'], $h)->assertOk();

    expect($res->json('data.label.en'))->toBe('Suggested based on your preferences and the photo provided')
        ->and($res->json('data.label.ar'))->toBe('مقترحة بناءً على تفضيلاتك والصورة المرسلة')
        ->and($res->json('data.top.style.name.en'))->toBe('French crop')
        ->and($res->json('data.top.reasons.en'))->toContain('Short, like you asked')->toContain('Easy to look after day to day')
        ->and($res->json('data.top.booking.barber.id'))->toBe($f->barberB->public_id)
        ->and($res->json('data.alternatives'))->toHaveCount(2)
        ->and($f->run(fn () => Recommendation::query()->sole()->provider))->toBe('rules');
    $this->postJson('/api/v1/customer/ai-studio/recommendations'.salonQ($f), ['maintenance' => 'none', 'length' => 'short', 'vibe' => 'modern'], $h)->assertUnprocessable();
});

it('shares a watermarked copy and keeps every generation private to its customer', function () {
    [$f, $h] = studio($this);
    app()->instance(AiImageProvider::class, new ScriptedImageProvider);
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $gen = $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9())->json('data.id');

    $shared = $this->get("/api/v1/customer/ai-studio/generations/{$gen}/share".salonQ($f), $h)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $stored = $f->run(fn () => Storage::disk('media')->get(Generation::query()->where('public_id', $gen)->sole()->result->path));
    expect($shared->getContent())->not->toBe($stored);

    app('auth')->forgetGuards();
    $other = CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en']);
    $this->getJson("/api/v1/customer/ai-studio/generations/{$gen}".salonQ($f), $this->customerHeaders($other))->assertNotFound();
    $this->deleteJson("/api/v1/customer/ai-studio/sessions/{$session}".salonQ($f), [], $this->customerHeaders($other))->assertNotFound();
});

it('never shows a fake result to real customers in production', function () {
    [$f, $h] = studio($this);
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    app()->detectEnvironment(fn () => 'production');
    $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9())->assertStatus(503)->assertJsonPath('code', 'AI_STUDIO_UNAVAILABLE');
    app()->detectEnvironment(fn () => 'testing');
});

it('links a first-time app customer by phone instead of duplicating them', function () {
    [$f, , $account] = studio($this);
    $f->run(fn () => $f->customer->forceFill(['customer_account_id' => null, 'phone' => '+97455000001'])->save());
    $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $this->customerHeaders($account))->assertCreated();
    expect($f->run(fn () => $f->customer->refresh()->customer_account_id))->toBe($account->id);
});

it('lets the owner set the daily limit and retention, and shows this month’s real counts', function () {
    [$f, $h] = studio($this);
    app()->instance(AiImageProvider::class, new ScriptedImageProvider);
    $session = $this->post('/api/v1/customer/ai-studio/sessions'.salonQ($f), ['photo' => photoWithExif(800, 800)], $h)->json('data.id');
    $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'short'], $h + key9())->assertStatus(202);
    $this->postJson("/api/v1/customer/ai-studio/sessions/{$session}/generations".salonQ($f), ['length' => 'long'], $h + key9())->assertStatus(202);
    $f->run(fn () => Generation::query()->latest('id')->first()->forceFill(['status' => 'failed'])->save());
    app('auth')->forgetGuards();

    $this->actingAs($f->owner, 'web');
    $this->get($this->salonUrl($f->salon, '/ai-studio'))->assertInertia(fn (Assert $p) => $p->component('AiStudio/Settings')
        ->where('dailyPerCustomer', 5)->where('retentionDays', 30)
        ->where('month.limit', 300)->where('month.succeeded', 1)->where('month.failed', 1));
    $this->put($this->salonUrl($f->salon, '/ai-studio'), ['daily_per_customer' => 0, 'retention_days' => 7])->assertSessionHasErrors('daily_per_customer');
    $this->put($this->salonUrl($f->salon, '/ai-studio'), ['daily_per_customer' => 2, 'retention_days' => 7])->assertSessionHasNoErrors();
    expect($f->run(fn () => [StudioLimits::dailyPerCustomer($f->salon), StudioLimits::retentionDays($f->salon)]))->toBe([2, 7]);

    $this->actingAs($f->barberA->user, 'web');
    $this->get($this->salonUrl($f->salon, '/ai-studio'))->assertForbidden();
});

it('hides the dashboard page when the salon doesn’t have the feature', function () {
    [$f] = studio($this, feature: false);
    $this->actingAs($f->owner, 'web');
    $this->get($this->salonUrl($f->salon, '/ai-studio'))->assertForbidden();
});
