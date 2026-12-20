<?php

namespace Database\Factories;

use App\Models\LegalBaseGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalBaseGroup>
 */
class LegalBaseGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(2, true),
        ];
    }
}
