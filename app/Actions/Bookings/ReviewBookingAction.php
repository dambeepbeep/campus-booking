<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ReviewBookingAction
{
    public function execute(User $reviewer, int $bookingId, BookingStatus $decision, string $fingerprint): bool
    {
        Gate::forUser($reviewer)->authorize('review', Booking::class);

        if (! in_array($decision, [BookingStatus::Approved, BookingStatus::Rejected], true)) {
            throw new InvalidArgumentException('Invalid booking decision.');
        }

        return DB::transaction(function () use ($bookingId, $decision, $fingerprint, $reviewer) {
            $booking = Booking::query()->lockForUpdate()->find($bookingId);

            if (! $booking || $booking->status !== BookingStatus::Pending || ! hash_equals($booking->reviewFingerprint(), $fingerprint)) {
                return false;
            }

            return Booking::query()->whereKey($bookingId)->where('status', BookingStatus::Pending->value)
                ->update(['status' => $decision->value, 'reviewed_by' => $reviewer->id]) === 1;
        });
    }
}
