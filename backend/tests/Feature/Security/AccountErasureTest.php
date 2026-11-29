<?php

use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\User;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\HairHistory\Models\HairHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BookingFixture as F;

/*
| Phase 15 audit (DATA-02). Deleting the account in the customer app must erase the photos of the
| person — AI Studio face photos and results, haircut-history photos — and the notes about them,
| not only the salon profile's name and phone.
*/
it('erases face photos, haircut photos and notes when the customer deletes the account', function () {
    Storage::fake('media');
    $f = F::make($this);
    Feature::enable($f->salon, Feature::AI_STUDIO);
    $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
    $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
    $h = $this->customerHeaders($account);

    // An AI Studio session with a face photo.
    $this->post("/api/v1/customer/ai-studio/sessions?salon={$f->salon->slug}", ['photo' => UploadedFile::fake()->image('face.jpg', 800, 1000)], $h)->assertCreated();

    // A visit with a haircut photo (consent recorded) and notes.
    $booking = $f->run(function () use ($f) {
        $b = app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), F::at('10:00'), BookingSource::Dashboard, $f->barberA, $f->owner);
        $b->forceFill(['status' => 'in_service'])->save();

        return $b;
    });
    $barber = User::query()->findOrFail($f->barberA->user_id);
    $sh = $this->staffHeaders($barber, $f->salon);
    $history = $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/hair-history", ['notes_private' => 'scar on the left side', 'notes_visible' => 'keep it short'], $sh)->assertCreated()->json('data.id');
    $this->postJson("/api/v1/staff/customers/{$f->customer->public_id}/photo-consent", ['granted' => true], $sh)->assertOk();
    $this->post("/api/v1/staff/hair-history/{$history}/photos", ['photo' => UploadedFile::fake()->image('front.jpg', 600, 800), 'angle' => 'front'], $sh)->assertCreated();
    expect(count(Storage::disk('media')->allFiles()))->toBeGreaterThanOrEqual(2);
    app('auth')->forgetGuards();

    $this->postJson('/api/v1/customer/me/deletion-request', ['reason' => 'privacy'], $h)->assertStatus(202);

    expect(Storage::disk('media')->allFiles())->toBe([])
        ->and($f->run(fn () => StudioSession::query()->where('customer_id', $f->customer->id)->pluck('status')->unique()->all()))->toBe(['deleted'])
        ->and($f->run(fn () => HairHistory::query()->where('customer_id', $f->customer->id)->get(['notes_private', 'notes_visible'])->toArray()))
        ->toBe([['notes_private' => null, 'notes_visible' => null]])
        ->and(DB::table('notification_logs')->where('notifiable_type', $f->customer->getMorphClass())->where('notifiable_id', $f->customer->id)->pluck('variables')->unique()->values()->all())
        ->toBe(['{}']);
});
