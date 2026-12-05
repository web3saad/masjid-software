<?php

namespace Database\Factories;

use App\Modules\Community\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    public function definition(): array
    {
        $name = fake()->unique()->streetName();

        return [
            'name' => ['en' => $name],
            'code' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
