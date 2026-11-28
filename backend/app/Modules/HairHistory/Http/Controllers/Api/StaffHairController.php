<?php

namespace App\Modules\HairHistory\Http\Controllers\Api;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Actions\AddHistoryPhoto;
use App\Modules\HairHistory\Actions\RecordHairHistory;
use App\Modules\HairHistory\Actions\RecordPhotoConsent;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\HairHistory\Support\CustomerCard;
use App\Modules\HairHistory\Support\HairAccess;
use App\Modules\HairHistory\Support\HistoryPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Haircut history for the staff app: style chips, the customer card, the visit history, recording a
 * visit (with consented photos) and recording consent given in person. A barber reaches only
 * customers they serve and their own bookings; anything else is NOT_FOUND.
 *
 * @group Staff hair history
 */
final class StaffHairController
{
    public function styles(Request $request): JsonResponse
    {
        $this->user($request);

        return ApiResponse::success(HaircutStyle::query()->where('is_active', true)->orderBy('kind')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (HaircutStyle $s) => HistoryPresenter::style($s))->values()->all());
    }

    public function card(Request $request, Customer $customer): JsonResponse
    {
        $user = $this->user($request);
        Gate::forUser($user)->authorize('viewAny', Customer::class);
        HairAccess::authorizeCustomer($user, $customer);

        return ApiResponse::success(CustomerCard::build($customer, $user));
    }

    public function history(Request $request, Customer $customer): JsonResponse
    {
        $user = $this->user($request);
        HairAccess::authorizeCustomer($user, $customer);
        $photos = HairAccess::canSeeCustomer($user, $customer, 'hair_history.photos.view');
        $private = Access::scope($user, 'customer.notes.private') !== null;
        $rows = HairHistory::query()->with(['hairStyle', 'beardStyle', 'barber', 'booking', 'photos.media'])
            ->where('customer_id', $customer->id)->latest('created_at')->latest('id')->cursorPaginate(20);

        return ApiResponse::success(collect($rows->items())->map(fn (HairHistory $h) => HistoryPresenter::forStaff($h, $photos, $private))->all(), meta: ['next_cursor' => $rows->nextCursor()?->encode()]);
    }

    public function record(Request $request, Booking $booking, RecordHairHistory $record): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'hair_style' => ['nullable', 'string', 'size:26'],
            'beard_style' => ['nullable', 'string', 'size:26'],
            'guard_numbers' => ['nullable', 'array', 'max:6'],
            'guard_numbers.*' => ['nullable', 'numeric', 'between:0,8'],
            'length_notes' => ['nullable', 'string', 'max:190'],
            'products_used' => ['nullable', 'array', 'max:10'],
            'products_used.*' => ['string', 'max:80'],
            'notes_private' => ['nullable', 'string', 'max:2000'],
            'notes_visible' => ['nullable', 'string', 'max:1000'],
        ]);
        foreach (array_keys($data['guard_numbers'] ?? []) as $key) {
            if (! in_array($key, ['sides', 'back', 'top', 'neckline', 'beard'], true)) {
                throw new AppException(ErrorCode::ValidationFailed, errors: ['guard_numbers' => [__('validation.in', ['attribute' => 'guard_numbers'])]]);
            }
        }
        $history = $record($booking, $user, $data);

        return ApiResponse::success($this->present($history, $user), status: 201);
    }

    public function photo(Request $request, HairHistory $history, AddHistoryPhoto $add): JsonResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'angle' => ['required', Rule::in(HairHistoryPhoto::ANGLES)],
        ]);
        $add($history, $user, $request->file('photo'), $data['angle']);

        return ApiResponse::success($this->present($history->refresh(), $user), status: 201);
    }

    /** Consent given (or withdrawn) in person, on this staff device. */
    public function consent(Request $request, Customer $customer, RecordPhotoConsent $record): JsonResponse
    {
        $user = $this->user($request);
        HairAccess::authorizeCustomer($user, $customer);
        $data = $request->validate(['granted' => ['required', 'boolean']]);
        $record($customer, (bool) $data['granted'], 'staff_device', $user);

        return ApiResponse::success(['granted' => PhotoConsent::currentGrant($customer->id) !== null, 'policy_version' => PhotoConsent::POLICY_VERSION]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(HairHistory $h, User $user): array
    {
        $h->load(['hairStyle', 'beardStyle', 'barber', 'booking', 'photos.media', 'customer']);
        $customer = $h->customer;

        return HistoryPresenter::forStaff($h, $customer !== null && HairAccess::canSeeCustomer($user, $customer, 'hair_history.photos.view'), true);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : throw new AppException(ErrorCode::Unauthenticated);
    }
}
