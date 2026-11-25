<?php

namespace Database\Seeders;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\Category;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $reporter = User::firstOrCreate(
            ['email' => 'maintenance-example@example.test'],
            ['name' => 'Example Reporter', 'password' => Str::random(40)],
        );

        $category = Category::firstOrCreate(['name' => 'Example Rooms']);
        $facility = Facility::firstOrCreate(
            ['category_id' => $category->id, 'name' => 'Example Study Room'],
            ['location' => 'Example Building', 'capacity' => 20, 'is_active' => true],
        );

        $examples = [
            ['Projector will not turn on', 'The projector does not power on when the remote or power button is used.', MaintenancePriority::Medium, MaintenanceStatus::Open],
            ['Air conditioner is not cooling', 'The air conditioner runs, but the room remains warm after 30 minutes.', MaintenancePriority::High, MaintenanceStatus::InProgress],
            ['Loose door handle', 'The door handle was loose and has been tightened.', MaintenancePriority::Low, MaintenanceStatus::Resolved],
        ];

        foreach ($examples as [$title, $description, $priority, $status]) {
            MaintenanceRequest::firstOrCreate(
                ['facility_id' => $facility->id, 'reported_by' => $reporter->id, 'title' => $title],
                ['description' => $description, 'priority' => $priority, 'status' => $status,
                    'resolved_at' => $status === MaintenanceStatus::Resolved ? now() : null],
            );
        }
    }
}
