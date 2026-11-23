<?php

namespace App\Actions\Facilities;

use App\Models\Facility;

class UpdateFacility
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Facility $facility, array $data): Facility
    {
        $facility->update([
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'location' => $data['location'],
            'capacity' => (int) $data['capacity'],
            'description' => $data['description'] ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return $facility->refresh();
    }
}
