<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\OrganizationPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationPosition>
 */
class OrganizationPositionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->jobTitle(),
            'value' => fake()->randomFloat(2, 0, 100),
        ];
    }
}
