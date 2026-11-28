<?php

namespace App\Modules\HairHistory\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Support\HairAccess;
use Illuminate\Support\Facades\DB;

/**
 * Records (or corrects) what was done on a visit: one record per booking, written while the
 * service is under way or after it. A barber may record only their own bookings (HairAccess).
 */
final class RecordHairHistory
{
    /**
     * @param  array{hair_style?: string|null, beard_style?: string|null, guard_numbers?: array<string, int|float|string>|null, length_notes?: string|null, products_used?: list<string>|null, notes_private?: string|null, notes_visible?: string|null}  $data
     */
    public function __invoke(Booking $booking, User $actor, array $data): HairHistory
    {
        if (! HairAccess::canRecordFor($actor, $booking)) {
            throw new AppException(ErrorCode::NotFound);
        }
        if (! in_array($booking->status, [BookingStatus::InService, BookingStatus::Completed], true)) {
            throw new AppException(ErrorCode::HairHistoryNotOpen);
        }

        return DB::transaction(function () use ($booking, $data) {
            $history = HairHistory::query()->where('booking_id', $booking->id)->lockForUpdate()->first()
                ?? new HairHistory(['booking_id' => $booking->id, 'customer_id' => $booking->customer_id]);
            $history->fill([
                'barber_id' => $booking->barber_id,
                'hair_style_id' => $this->style($data['hair_style'] ?? null, 'hair'),
                'beard_style_id' => $this->style($data['beard_style'] ?? null, 'beard'),
                'guard_numbers' => ($data['guard_numbers'] ?? []) === [] ? null : $data['guard_numbers'],
                'length_notes' => $data['length_notes'] ?? null,
                'products_used' => ($data['products_used'] ?? []) === [] ? null : $data['products_used'],
                'notes_private' => $data['notes_private'] ?? null,
                'notes_visible' => $data['notes_visible'] ?? null,
            ])->save();

            return $history;
        });
    }

    private function style(?string $publicId, string $kind): ?int
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }
        $style = HaircutStyle::query()->where('public_id', $publicId)->where('kind', $kind)->first();

        return ($style ?? throw new AppException(ErrorCode::HairStyleInvalid))->id;
    }
}
