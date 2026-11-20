<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Enums\BookingStatus;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::instance(fake()->dateTimeBetween('+1 day', '+2 weeks'))
            ->minute(0)->second(0);

        return [
            'user_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'start_time' => $start,
            'end_time' => $start->copy()->addHours(2),
            'purpose' => fake()->sentence(4),
            'status' => BookingStatus::Pending,
        ];
    }
}
