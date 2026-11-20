<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\MaintenanceStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User', 'email' => 'admin@campus.test',
        ]);
        $staff = User::factory()->staff()->create([
            'name' => 'Staff User', 'email' => 'staff@campus.test',
        ]);
        $user = User::factory()->create([
            'name' => 'Student User', 'email' => 'user@campus.test',
        ]);
        $others = User::factory()->count(3)->create();

        $catalog = [
            'Lecture Halls' => ['Dewan Kuliah A', 'Dewan Kuliah B'],
            'Computer Labs' => ['Makmal Komputer 1', 'Makmal Komputer 2'],
            'Meeting Rooms' => ['Bilik Mesyuarat 1', 'Bilik Mesyuarat 2'],
            'Sports Facilities' => ['Futsal Court', 'Badminton Court'],
            'Auditorium' => ['Main Auditorium'],
        ];

        $facilities = collect();
        foreach ($catalog as $categoryName => $names) {
            $category = Category::create([
                'name' => $categoryName,
                'description' => "Bookable {$categoryName} on campus.",
            ]);
            foreach ($names as $name) {
                $facilities->push(Facility::factory()->create([
                    'category_id' => $category->id,
                    'name' => $name,
                ]));
            }
        }

        $bookers = $others->push($user);
        foreach (BookingStatus::cases() as $status) {
            Booking::factory()->count(2)->create([
                'user_id' => $bookers->random()->id,
                'facility_id' => $facilities->random()->id,
                'status' => $status,
                'reviewed_by' => $status === BookingStatus::Pending ? null : $admin->id,
            ]);
        }

        foreach (MaintenanceStatus::cases() as $status) {
            MaintenanceRequest::factory()->count(2)->create([
                'facility_id' => $facilities->random()->id,
                'reported_by' => $bookers->random()->id,
                'assigned_to' => $status === MaintenanceStatus::Open ? null : $staff->id,
                'status' => $status,
                'resolved_at' => $status === MaintenanceStatus::Resolved ? now() : null,
            ]);
        }
    }
}
