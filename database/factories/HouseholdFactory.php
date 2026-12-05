<?php

namespace Database\Factories;

use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Area;
use App\Modules\Community\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Household>
 */
class HouseholdFactory extends Factory
{
    protected $model = Household::class;

    public function definition(): array
    {
        return [
            'code' => 'HH-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'house_name' => fake()->lastName().' House',
            'house_number' => (string) fake()->numberBetween(1, 400),
            'address_line' => fake()->streetAddress(),
            'area_id' => Area::factory(),
            'post_office' => fake()->city(),
            'pin_code' => (string) fake()->numberBetween(560001, 695999),
            'mobile' => '9'.fake()->numerify('#########'),
            'registration_date' => fake()->dateTimeBetween('-5 years', 'now'),
            'status' => HouseholdStatus::Active,
            'monthly_contribution' => fake()->randomElement([100, 150, 200, 250]),
        ];
    }
}
