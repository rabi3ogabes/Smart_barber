<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\User;
use App\Core\Media\Media;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Jobs\PurgeCustomerPhotos;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\Payment\Support\PaymentMethods;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BookingFixture as F;

function hairKey(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

/** A booking for [barber] moved straight to [status] (transitions are tested in Phase 4). */
function hairBooking(F $f, $barber, string $status = 'in_service', int $daysAhead = 3, string $time = '10:00'): Booking
{
    return $f->run(function () use ($f, $barber, $status, $daysAhead, $time) {
        $b = app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), F::at($time, $daysAhead), BookingSource::Dashboard, $barber, $f->owner);
        $b->forceFill(['status' => $status])->save();

        return $b->refresh();
    });
}

function barberUser($barber): User
{
    return User::query()->findOrFail($barber->user_id);
}

function style(F $f, string $kind = 'hair'): HaircutStyle
{
    return $f->run(fn () => HaircutStyle::query()->where('kind', $kind)->orderBy('sort_order')->firstOrFail());
}

describe('recording a visit', function () {
    it('lets a barber record their own booking, never another barber’s', function () {
        $f = F::make($this);
        $mine = hairBooking($f, $f->barberA);
        $theirs = hairBooking($f, $f->barberB, time: '11:00');
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);
        $body = ['hair_style' => style($f)->public_id, 'beard_style' => style($f, 'beard')->public_id, 'guard_numbers' => ['sides' => 1, 'top' => 4], 'notes_private' => 'Sensitive scalp', 'notes_visible' => 'Use the matte wax'];

        $this->postJson("/api/v1/staff/bookings/{$mine->public_id}/hair-history", $body, $h)->assertCreated()
            ->assertJsonPath('data.hair_style.id', style($f)->public_id)->assertJsonPath('data.guard_numbers.top', 4);
        $this->postJson("/api/v1/staff/bookings/{$theirs->public_id}/hair-history", $body, $h)->assertNotFound();
        // Correcting it updates the one record for the booking.
        $this->postJson("/api/v1/staff/bookings/{$mine->public_id}/hair-history", ['notes_visible' => 'Wax, not gel'], $h)->assertCreated();
        expect($f->run(fn () => HairHistory::query()->count()))->toBe(1)
            ->and($f->run(fn () => HairHistory::query()->sole()->notes_visible))->toBe('Wax, not gel');
    });

    it('refuses before the service starts, and a beard style in the hair slot', function () {
        $f = F::make($this);
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);
        $confirmed = hairBooking($f, $f->barberA, 'confirmed');
        $this->postJson("/api/v1/staff/bookings/{$confirmed->public_id}/hair-history", [], $h)->assertStatus(409)->assertJsonPath('code', 'HAIR_HISTORY_NOT_OPEN');
        $open = hairBooking($f, $f->barberA, time: '12:00');
        $this->postJson("/api/v1/staff/bookings/{$open->public_id}/hair-history", ['hair_style' => style($f, 'beard')->public_id], $h)->assertUnprocessable()->assertJsonPath('code', 'HAIR_STYLE_INVALID');
        $this->postJson("/api/v1/staff/bookings/{$open->public_id}/hair-history", ['guard_numbers' => ['ears' => 2]], $h)->assertUnprocessable();
    });
});

describe('photo consent', function () {
    it('stores a photo only under the customer’s current consent, and a revoke removes the photos', function () {
        Storage::fake('media');
        Bus::fake([PurgeCustomerPhotos::class]);
        $f = F::make($this);
        $booking = hairBooking($f, $f->barberA);
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);
        $id = $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/hair-history", [], $h)->json('data.id');
        $photo = fn () => ['photo' => UploadedFile::fake()->image('front.jpg', 600, 800), 'angle' => 'front'];

        $this->post("/api/v1/staff/hair-history/{$id}/photos", $photo(), $h)->assertStatus(409)->assertJsonPath('code', 'PHOTO_CONSENT_REQUIRED');
        expect($f->run(fn () => Media::query()->count()))->toBe(0);

        // The customer agrees in person; the barber records it on the staff device.
        $this->postJson("/api/v1/staff/customers/{$f->customer->public_id}/photo-consent", ['granted' => true], $h)->assertOk()->assertJsonPath('data.granted', true);
        $this->post("/api/v1/staff/hair-history/{$id}/photos", $photo(), $h)->assertCreated()->assertJsonCount(1, 'data.photos');
        $row = $f->run(fn () => HairHistoryPhoto::query()->with('media')->sole());
        expect($row->consent_id)->toBe($f->run(fn () => PhotoConsent::query()->latest('id')->value('id')))
            ->and($row->media->visibility)->toBe('private')->and($row->media->contains_pii)->toBeTrue();

        // Later the customer withdraws it in the app: photos go, and new ones are refused.
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
        $this->putJson('/api/v1/customer/photo-consent', ['salon' => $f->salon->slug, 'granted' => false], $this->customerHeaders($account))->assertOk()->assertJsonPath('data.granted', false);
        expect($f->run(fn () => HairHistoryPhoto::query()->count()))->toBe(0);
        Bus::assertDispatched(PurgeCustomerPhotos::class, fn ($job) => $job->mediaIds === [$row->media_id]);
        app('auth')->forgetGuards();
        $this->post("/api/v1/staff/hair-history/{$id}/photos", $photo(), $h)->assertStatus(409);
        // The consent ledger kept every step.
        expect($f->run(fn () => PhotoConsent::query()->orderBy('id')->pluck('channel', 'action')->all()))->toBe(['granted' => 'staff_device', 'revoked' => 'app']);
    });

    it('keeps consent per salon', function () {
        Storage::fake('media');
        $a = F::make($this, 'salon-a');
        $b = F::make($this, 'salon-b');
        $this->postJson("/api/v1/staff/customers/{$a->customer->public_id}/photo-consent", ['granted' => true], $this->staffHeaders($a->owner, $a->salon))->assertOk();
        app('auth')->forgetGuards();
        $booking = hairBooking($b, $b->barberA);
        $h = $this->staffHeaders(barberUser($b->barberA), $b->salon);
        $id = $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/hair-history", [], $h)->json('data.id');
        $this->post("/api/v1/staff/hair-history/{$id}/photos", ['photo' => UploadedFile::fake()->image('x.jpg'), 'angle' => 'back'], $h)->assertStatus(409);
    });
});

describe('who sees what', function () {
    it('shows a barber only their own bookings and customers unless their role allows more', function () {
        $f = F::make($this);
        hairBooking($f, $f->barberA, 'confirmed');
        $stranger = $f->run(fn () => Customer::query()->create(['name' => 'Omar', 'phone' => '+97455000077']));
        $f->run(function () use ($f, $stranger) {
            $b = app(CreateBooking::class)($f->branch, $stranger, $f->haircut(), F::at('14:00'), BookingSource::Dashboard, $f->barberB, $f->owner);
        });
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);

        $list = $this->getJson('/api/v1/staff/bookings?date='.F::day(), $h)->assertOk()->json('data');
        expect($list)->toHaveCount(1)->and($list[0]['barber']['id'] ?? $list[0]['barber'])->not->toBeNull();
        $this->getJson("/api/v1/staff/customers/{$f->customer->public_id}/card", $h)->assertOk()->assertJsonPath('data.name', 'Ali');
        $this->getJson("/api/v1/staff/customers/{$stranger->public_id}/card", $h)->assertNotFound();
        $this->getJson("/api/v1/staff/customers/{$stranger->public_id}/hair-history", $h)->assertNotFound();

        app('auth')->forgetGuards();
        $manager = $this->memberOf($f->salon, P::BRANCH_MANAGER, [$f->branch]);
        $hm = $this->staffHeaders($manager, $f->salon);
        expect($this->getJson('/api/v1/staff/bookings?date='.F::day(), $hm)->assertOk()->json('data'))->toHaveCount(2);
        $this->getJson("/api/v1/staff/customers/{$stranger->public_id}/card", $hm)->assertOk();
    });
});

describe('history API', function () {
    it('gives the customer their visits with style, barber, price and visible notes — never private notes', function () {
        Storage::fake('media');
        $f = F::make($this);
        $booking = hairBooking($f, $f->barberA, 'completed');
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);
        $this->postJson("/api/v1/staff/customers/{$f->customer->public_id}/photo-consent", ['granted' => true], $h);
        $id = $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/hair-history", ['hair_style' => style($f)->public_id, 'notes_private' => 'Talks a lot', 'notes_visible' => 'Grow the top 2 weeks'], $h)->json('data.id');
        $this->post("/api/v1/staff/hair-history/{$id}/photos", ['photo' => UploadedFile::fake()->image('f.jpg'), 'angle' => 'front'], $h)->assertCreated();
        $staffView = $this->getJson("/api/v1/staff/customers/{$f->customer->public_id}/hair-history", $h)->assertOk();
        expect($staffView->json('data.0.notes_private'))->toBe('Talks a lot');

        app('auth')->forgetGuards();
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
        $list = $this->getJson("/api/v1/customer/hair-history?salon={$f->salon->slug}", $this->customerHeaders($account))->assertOk();
        expect($list->json('data.0.hair_style.name.en'))->toBe('Low fade')
            ->and($list->json('data.0.price.amount'))->toBe(6000)
            ->and($list->json('data.0.notes_visible'))->toBe('Grow the top 2 weeks')
            ->and($list->json('data.0'))->not->toHaveKey('notes_private')
            ->and($list->json('data.0.photos.0.url'))->toBeString();
        $this->getJson("/api/v1/customer/hair-history/{$id}?salon={$f->salon->slug}", $this->customerHeaders($account))->assertOk()->assertJsonPath('data.barber.id', $f->barberA->public_id);

        app('auth')->forgetGuards();
        $other = CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en']);
        $this->getJson("/api/v1/customer/hair-history/{$id}?salon={$f->salon->slug}", $this->customerHeaders($other))->assertNotFound();
        $this->getJson("/api/v1/customer/hair-history?salon={$f->salon->slug}", $this->customerHeaders($other))->assertOk()->assertJsonCount(0, 'data');
    });

    it('builds "Same as last time" with the same barber and suggested slots', function () {
        $f = F::make($this);
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
        $h = $this->customerHeaders($account);
        $this->getJson("/api/v1/customer/same-as-last-time?salon={$f->salon->slug}", $h)->assertNotFound()->assertJsonPath('code', 'NOTHING_TO_REPEAT');

        hairBooking($f, $f->barberB, 'completed', daysAhead: 1);
        $res = $this->getJson("/api/v1/customer/same-as-last-time?salon={$f->salon->slug}", $h)->assertOk();
        expect($res->json('data.services'))->toBe([$f->haircut->public_id])
            ->and($res->json('data.barber.id'))->toBe($f->barberB->public_id)
            ->and($res->json('data.same_barber_available'))->toBeTrue()
            ->and($res->json('data.suggested_slots'))->toHaveCount(6)
            ->and($res->json('data.suggested_slots.0.barbers'))->toContain($f->barberB->public_id);
    });

    it('lists platform and salon styles and keeps favourites per customer', function () {
        $f = F::make($this);
        $other = F::make($this, 'salon-b');
        $f->run(fn () => HaircutStyle::query()->create(['name' => ['ar' => 'قصتنا', 'en' => 'House cut'], 'kind' => 'hair', 'category' => 'other']));
        $other->run(fn () => HaircutStyle::query()->create(['name' => ['ar' => 'سرية', 'en' => 'Secret cut'], 'kind' => 'hair', 'category' => 'other']));
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id])->save());
        $h = $this->customerHeaders($account);

        $names = collect($this->getJson("/api/v1/customer/haircut-styles?salon={$f->salon->slug}", $h)->assertOk()->json('data'))->pluck('name.en');
        expect($names)->toContain('House cut')->toContain('Low fade')->not->toContain('Secret cut');

        $fade = style($f);
        $this->putJson("/api/v1/customer/favourite-styles/{$fade->public_id}?salon={$f->salon->slug}", [], $h)->assertOk();
        $this->putJson("/api/v1/customer/favourite-styles/{$fade->public_id}?salon={$f->salon->slug}", [], $h)->assertOk(); // idempotent
        expect(collect($this->getJson("/api/v1/customer/haircut-styles?salon={$f->salon->slug}", $h)->json('data'))->where('favourite', true)->pluck('id')->all())->toBe([$fade->public_id]);
        $this->deleteJson("/api/v1/customer/favourite-styles/{$fade->public_id}?salon={$f->salon->slug}", [], $h)->assertOk();
        expect(collect($this->getJson("/api/v1/customer/haircut-styles?salon={$f->salon->slug}", $h)->json('data'))->where('favourite', true))->toBeEmpty();
    });

    it('keeps platform styles read-only inside a salon', function () {
        $f = F::make($this);
        expect(fn () => $f->run(fn () => style($f)->update(['is_active' => false])))->toThrow(LogicException::class);
    });
});

describe('handoff to the till', function () {
    it('opens the booking’s sale for the barber, adds an add-on priced by the server, and counts own revenue', function () {
        $f = F::make($this);
        $addon = $f->run(function () use ($f) {
            $a = ServiceAddon::query()->create(['name' => ['ar' => 'غسيل', 'en' => 'Wash'], 'price' => 1500, 'extra_minutes' => 10]);
            $a->syncServices([$f->haircut->id]);

            return $a;
        });
        $booking = hairBooking($f, $f->barberA);
        $h = $this->staffHeaders(barberUser($f->barberA), $f->salon);

        $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/sale", [], $h)->assertOk()
            ->assertJsonPath('data.totals.total.amount', 6000)->assertJsonPath('data.handoff.can_checkout', false);
        $this->postJson("/api/v1/staff/bookings/{$booking->public_id}/sale/items", ['type' => 'addon', 'ref' => $addon->public_id, 'unit_price' => 1], $h + hairKey())->assertOk()
            ->assertJsonPath('data.totals.total.amount', 7500);
        $other = hairBooking($f, $f->barberB, time: '15:00');
        $this->postJson("/api/v1/staff/bookings/{$other->public_id}/sale", [], $h)->assertNotFound();

        // Reception checks out; the barber's revenue today counts their lines.
        $f->run(function () use ($f, $booking) {
            $order = PosOrder::query()->where('booking_id', $booking->id)->sole();
            PaymentMethods::for($f->salon);
            app(CompletePosOrder::class)($order, $f->owner, [['method' => 'card', 'amount' => 7500]]);
        });
        $this->getJson('/api/v1/staff/me/revenue', $h)->assertOk()->assertJsonPath('data.sales.amount', 7500)->assertJsonPath('data.services', 1);
    });
});
