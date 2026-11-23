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

class CreateBookingAction
{
    /**
     * @param  array{facility_id: int, start_time: string, end_time: string, purpose: string}  $data
     */
    public function execute(User $user, array $data): Booking
    {
        Gate::forUser($user)->authorize('create', Booking::class);

        $data['start_time'] = Carbon::parse($data['start_time'])
            ->toDateTimeString();

        $data['end_time'] = Carbon::parse($data['end_time'])
            ->toDateTimeString();

        return DB::transaction(function () use ($user, $data) {
            $facility = Facility::query()
                ->lockForUpdate()
                ->find($data['facility_id']);

            if (! $facility || ! $facility->is_active) {
                throw ValidationException::withMessages([
                    'facility_id' => 'Please choose an active facility.',
                ]);
            }

            $overlaps = Booking::query()
                ->where('facility_id', $facility->id)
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

            return Booking::create([
                'user_id' => $user->id,
                'facility_id' => $facility->id,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'purpose' => $data['purpose'],
                'status' => BookingStatus::Pending,
            ]);
        });
    }
}
