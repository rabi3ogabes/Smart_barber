<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Contracts\AiTextProvider;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Identity\Models\User;
use App\Core\Providers\Fakes\FakeAiTextProvider;
use App\Core\Settings\Settings;
use App\Modules\Analytics\Actions\AggregateRange;
use App\Modules\Analytics\Support\DateRange;
use App\Modules\Assistant\Actions\AskAssistant;
use App\Modules\Assistant\Models\AssistantMessage;
use App\Modules\Assistant\Support\NumberGuard;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Enums\ItemType;
use Carbon\CarbonImmutable;
use Tests\Support\PosFixture;

/** A salon with sales today (haircut 60 + beard 40), aggregated, the assistant on and a scripted model. */
function asSalon(object $test, string $slug = 'salon-a', array $sales = [6000, 4000]): array
{
    $f = PosFixture::make($test, $slug);
    Feature::enable($f->b->salon, Feature::ASSISTANT);
    $f->openShift(0);
    foreach ($sales as $amount) {
        $service = $amount === 4000 ? $f->b->beard : $f->b->haircut;
        $order = $f->order([[ItemType::Service, $service->public_id]]);
        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => $amount]]));
    }
    $today = now($f->b->salon->timezone)->toDateString();
    app(AggregateRange::class)($f->b->salon, DateRange::of($today, $today));

    return [$f, $today];
}

function asModel(): FakeAiTextProvider
{
    $fake = new FakeAiTextProvider;
    app()->instance(AiTextProvider::class, $fake);

    return $fake;
}

function asAsk(object $test, PosFixture $f, string $question, $user = null, ?string $conversation = null)
{
    return $test->actingAs($user ?? $f->owner(), 'web')->postJson($test->salonUrl($f->b->salon, '/assistant/messages'), array_filter(['question' => $question, 'locale' => 'en', 'conversation' => $conversation]));
}

function asReply(PosFixture $f, string $id): AssistantMessage
{
    return $f->run(fn () => AssistantMessage::query()->where('public_id', $id)->sole());
}

/** Every number in the text appears (allowing rounding) in the outputs — checked independently of the job. */
function asNumbersCameFrom(string $text, array $outputs): bool
{
    $flat = json_encode($outputs, JSON_UNESCAPED_UNICODE);
    $known = array_map(fn ($n) => $n[1], NumberGuard::numbers((string) $flat));
    foreach (NumberGuard::numbers($text) as [, $value, $decimals]) {
        if (! collect($known)->contains(fn ($k) => round($k, $decimals) == $value)) {
            return false;
        }
    }

    return true;
}

it('answers from tool results only, with the metric chips, the range and a suggestion', function () {
    [$f, $today] = asSalon($this);
    asModel()->script(
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today']),
        FakeAiTextProvider::tool('suggest_action', ['action' => 'open_reports', 'label' => 'Open reports']),
        FakeAiTextProvider::say("Today ({$today}) you made QAR 100.00.\n- Consider a weekday offer to fill quieter hours."),
    );

    // The test queue is synchronous, so the answer is already there; in production it starts as "pending".
    $res = asAsk($this, $f, 'How much did we make today?')->assertStatus(202)->assertJsonPath('data.question.role', 'user');
    $reply = asReply($f, $res->json('data.reply.id'));

    expect($reply->status)->toBe('done')->and($reply->error)->toBeNull()
        ->and($reply->content)->toContain('QAR 100.00')
        ->and($reply->sources)->toEqual([['metric' => 'revenue_by_period', 'from' => $today, 'to' => $today, 'branch' => null]])
        ->and($reply->suggestions)->toEqual([['label' => 'Open reports', 'action' => 'open_reports', 'url' => '/reports']])
        ->and($reply->tool_calls[0]['output'])->toMatchArray(['metric' => 'revenue_by_period', 'revenue' => 'QAR 100.00', 'completed_visits' => 0])
        ->and(asNumbersCameFrom($reply->content, array_column($reply->tool_calls, 'output')))->toBeTrue();

    $this->getJson($this->salonUrl($f->b->salon, '/assistant/messages/'.$reply->public_id))->assertOk()
        ->assertJsonPath('data.sources.0.metric', 'revenue_by_period')->assertJsonPath('data.suggestions.0.url', '/reports')
        ->assertJsonMissingPath('data.tool_calls');
});

it('never shows a number that no tool returned: one rewrite, then the answer is withheld', function () {
    // Pinned to the clock that once let "35" through: data_updated_at is then …T07:35:35Z.
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:35:35', 'Asia/Qatar'));
    [$f] = asSalon($this);
    $model = asModel()->script(
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today']),
        FakeAiTextProvider::say('You made QAR 100.00 today, about 35% more than usual.'), // 35 is invented
        FakeAiTextProvider::say('You made QAR 100.00 today.'),
    );
    $fixed = asReply($f, asAsk($this, $f, 'Revenue today?')->json('data.reply.id'));
    expect($fixed->content)->toBe('You made QAR 100.00 today.')->and($fixed->error)->toBeNull()
        ->and(end($model->calls)['messages'][count(end($model->calls)['messages']) - 1]['content'])->toContain('35');

    asModel()->script(
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today']),
        FakeAiTextProvider::say('Revenue was QAR 12,345 today.'),
        FakeAiTextProvider::say('Revenue was ١٢٬٣٤٥ ر.ق today.'), // the same invented figure, in Arabic digits
    );
    $withheld = asReply($f, asAsk($this, $f, 'And now?')->json('data.reply.id'));
    expect($withheld->error)->toBe('unverified')->and($withheld->content)->not->toContain('12')
        ->and($withheld->suggestions)->toBe([])->and($withheld->sources)->toHaveCount(1);
});

it('keeps every tool inside the asking user’s salon and permissions', function () {
    [$f, $today] = asSalon($this);
    [$other] = asSalon($this, 'salon-b', [6000, 6000, 6000]);

    // The other salon's branch id is unknown here; revenue is this salon's only.
    asModel()->script(
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today', 'branch' => $other->b->branch->public_id]),
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today']),
        FakeAiTextProvider::say('Today: QAR 100.00.'),
    );
    $reply = asReply($f, asAsk($this, $f, 'Revenue at the other branch?')->json('data.reply.id'));
    expect($reply->tool_calls[0]['output'])->toMatchArray(['error' => 'invalid_input'])
        ->and($reply->tool_calls[1]['output']['revenue'])->toBe('QAR 100.00');

    // A marketing manager may ask, but not about money.
    $marketer = $this->memberOf($f->b->salon, P::MARKETING_MANAGER);
    $this->enableTwoFactor($marketer);
    asModel()->script(
        FakeAiTextProvider::tool('revenue_by_period', ['period' => 'today']),
        FakeAiTextProvider::tool('top_services', ['period' => 'today', 'by' => 'revenue']),
        FakeAiTextProvider::say('I can’t show revenue to you. Haircut and Beard sold best today.'),
    );
    $m = asReply($f, asAsk($this, $f, 'What did we earn?', $marketer)->json('data.reply.id'));
    expect($m->tool_calls[0]['output'])->toMatchArray(['error' => 'not_permitted'])
        ->and($m->tool_calls[1]['output'])->toMatchArray(['ranked_by' => 'number sold'])
        ->and(json_encode($m->tool_calls[1]['output']))->not->toContain('QAR');

    // Barbers have no assistant; another user's conversation is 404.
    $barber = User::query()->findOrFail($f->b->barberA->user_id);
    $this->enableTwoFactor($barber);
    asAsk($this, $f, 'Hi', $barber)->assertForbidden();
    $this->actingAs($marketer, 'web')->getJson($this->salonUrl($f->b->salon, '/assistant/messages/'.$reply->public_id))->assertNotFound();
    $this->getJson($this->salonUrl($f->b->salon, '/assistant/conversations/'.$f->run(fn () => $reply->conversation->public_id)))->assertNotFound();
});

it('enforces daily and monthly limits, one answer at a time, and refuses the fake in production', function () {
    [$f] = asSalon($this);
    asModel();
    $f->run(fn () => Settings::set($f->b->salon, 'assistant.daily_per_user', 2));
    asAsk($this, $f, 'One')->assertStatus(202);
    asAsk($this, $f, 'Two')->assertStatus(202);
    asAsk($this, $f, 'Three')->assertStatus(429)->assertJsonPath('code', 'ASSISTANT_DAILY_LIMIT');

    $f->run(fn () => Settings::set($f->b->salon, 'assistant.daily_per_user', 50));
    $f->run(fn () => SalonFeature::query()->where('feature_key', Feature::ASSISTANT)->update(['limits' => json_encode(['questions_per_month' => 2])]));
    asAsk($this, $f, 'Four')->assertStatus(429)->assertJsonPath('code', 'ASSISTANT_MONTHLY_LIMIT');

    $f->run(fn () => SalonFeature::query()->where('feature_key', Feature::ASSISTANT)->update(['limits' => json_encode(['questions_per_month' => 0])]));
    $pending = $f->run(fn () => AssistantMessage::query()->where('role', 'assistant')->first());
    $f->run(fn () => $pending->forceFill(['status' => 'pending'])->save());
    asAsk($this, $f, 'Five', conversation: $f->run(fn () => $pending->conversation->public_id))->assertStatus(409)->assertJsonPath('code', 'ASSISTANT_BUSY');

    app()['env'] = 'production';
    $code = null;
    try {
        $f->run(fn () => app(AskAssistant::class)($f->b->salon, $f->owner(), 'Six', 'en'));
    } catch (AppException $e) {
        $code = $e->errorCode;
    }
    app()['env'] = 'testing';
    expect($code)->toBe(ErrorCode::AssistantUnavailable);
});

it('keeps a history per user and continues a conversation with its earlier turns', function () {
    [$f] = asSalon($this);
    $model = asModel()->script(FakeAiTextProvider::say('Hello, how can I help?'), FakeAiTextProvider::say('Sure.'));
    $first = asAsk($this, $f, 'Hello')->json('data');
    asAsk($this, $f, 'Thanks', conversation: $first['conversation']['id'])->assertStatus(202);

    expect(array_column($model->calls[1]['messages'], 'content'))->toBe(['Hello', 'Hello, how can I help?', 'Thanks'])
        ->and($model->calls[0]['tools'])->toContain('revenue_by_period', 'busiest_hours', 'inactive_customers', 'suggest_action')
        ->and($model->calls[0]['system'])->toContain('copied from a tool result');

    $this->getJson($this->salonUrl($f->b->salon, '/assistant/conversations'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Hello');
    $this->getJson($this->salonUrl($f->b->salon, '/assistant/conversations/'.$first['conversation']['id']))->assertOk()->assertJsonCount(4, 'data.messages');
    $this->deleteJson($this->salonUrl($f->b->salon, '/assistant/conversations/'.$first['conversation']['id']))->assertOk();
    $this->getJson($this->salonUrl($f->b->salon, '/assistant/conversations'))->assertJsonCount(0, 'data');
});

it('reads numbers in both scripts and allows rounding but not invention', function () {
    $g = new NumberGuard([['revenue' => 'QAR 6,000.00', 'utilisation_pct' => 33.33, 'range' => ['from' => '2026-11-01']], 'How about November?']);

    expect($g->unsupported('Revenue QAR 6,000 (٦٬٠٠٠٫٠٠), utilisation 33.3% or about 33%, since 2026-11-01.'))->toBe([])
        ->and($g->unsupported('Utilisation was 34%.'))->toBe(['34'])
        ->and($g->unsupported('Up ١٥٪'))->toBe(['15'])
        ->and((new NumberGuard([['data_updated_at' => '2026-12-07T10:35:35Z', 'at' => '2026-12-07 10:35:35+03:00']]))->unsupported('On 7/12/2026: 35% more, at 10:35.'))->toBe(['35', '10'])
        ->and(NumberGuard::numbers('QAR 12,345.50'))->toBe([['12,345.50', 12345.5, 2]]);
});
