<?php

namespace Database\Factories;

use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Household;
use App\Modules\Community\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resident>
 */
class ResidentFactory extends Factory
{
    protected $model = Resident::class;

    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());

        return [
            'code' => 'RES-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'household_id' => Household::factory(),
            'is_member' => true,
            'full_name' => $gender === Gender::Male ? fake()->firstNameMale().' '.fake()->lastName() : fake()->firstNameFemale().' '.fake()->lastName(),
            'gender' => $gender,
            'date_of_birth' => fake()->dateTimeBetween('-80 years', '-1 year'),
            'father_name' => fake()->firstNameMale().' '.fake()->lastName(),
            'mother_name' => fake()->firstNameFemale().' '.fake()->lastName(),
            'mobile' => '9'.fake()->numerify('#########'),
            'registration_date' => fake()->dateTimeBetween('-5 years', 'now'),
            'status' => ResidentStatus::Active,
        ];
    }

    public function nonMember(): static
    {
        return $this->state(fn () => ['is_member' => false, 'household_id' => null]);
    }
}
