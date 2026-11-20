<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateBookingAction
{
    /**
     * @param  array{facility_id: int, start_time: string, end_time: string, purpose: string}  $data
     */
    public function execute(
        User $user,
        Booking $booking,
        array $data
    ): Booking {
        Gate::forUser($user)->authorize('update', $booking);

        $data['start_time'] = Carbon::parse($data['start_time'])
            ->toDateTimeString();

        $data['end_time'] = Carbon::parse($data['end_time'])
            ->toDateTimeString();

        return DB::transaction(function () use ($user, $booking, $data) {
            $facility = Facility::query()
                ->lockForUpdate()
                ->find($data['facility_id']);

            if (! $facility || ! $facility->is_active) {
                throw ValidationException::withMessages([
                    'facility_id' => 'Please choose an active facility.',
                ]);
            }

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            Gate::forUser($user)->authorize('update', $booking);

            $overlaps = Booking::query()
                ->where('facility_id', $facility->id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status', [
                    BookingStatus::Pending->value,
                    BookingStatus::Approved->value,
                ])
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'start_time' => 'This facility is already booked during that time.',
                ]);
            }

            $booking->update([
                'facility_id' => $facility->id,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'purpose' => $data['purpose'],
            ]);

            return $booking;
        });
    }
}
