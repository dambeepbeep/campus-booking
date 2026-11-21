<?php

namespace App\Actions\Facilities;

use App\Models\Facility;

class ToggleFacilityStatus
{
    public function handle(Facility $facility): Facility
    {
        $facility->update([
            'is_active' => ! $facility->is_active,
        ]);

        return $facility->refresh();
    }
}
