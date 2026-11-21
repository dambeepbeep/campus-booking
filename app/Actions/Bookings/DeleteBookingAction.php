<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteBookingAction
{
    public function execute(User $user, Booking $booking): void
    {
        DB::transaction(function () use ($user, $booking) {
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            Gate::forUser($user)->authorize('delete', $booking);

            $booking->delete();
        });
    }
}
