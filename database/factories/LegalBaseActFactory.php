<?php

namespace Database\Factories;

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use App\Models\LegalBaseAct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalBaseAct>
 */
class LegalBaseActFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'number' => fake()->unique()->numerify('####-##'),
            'date' => fake()->date(),
            'publication' => fake()->sentence(),
            'type' => LegalBaseActType::Law->value,
            'adopter_name' => 'Верховна Рада України',
            'adopter_id' => '20064120',
            'status' => LegalBaseActStatus::InForce->value,
            'url' => fake()->url(),
            'text' => null,
        ];
    }
}
