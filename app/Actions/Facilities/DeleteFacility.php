<?php

namespace App\Actions\Facilities;

use App\Models\Facility;
use RuntimeException;

class DeleteFacility
{
    public function handle(Facility $facility): void
    {
        $hasActiveBookings = $facility->bookings()
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->exists();

        if ($hasActiveBookings) {
            throw new RuntimeException('Cannot delete a facility that has active or upcoming bookings.');
        }

        $facility->delete();
    }
}
