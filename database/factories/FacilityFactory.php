<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Category;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(2, true),
            'location' => 'Block ' . fake()->randomLetter() . ', Level ' . fake()->numberBetween(1, 5),
            'capacity' => fake()->numberBetween(5, 200),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
