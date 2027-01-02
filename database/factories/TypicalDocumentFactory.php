<?php

namespace Database\Factories;

use App\Models\TypicalDocument;
use App\Models\TypicalDocumentSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TypicalDocument>
 */
class TypicalDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => TypicalDocumentSection::factory(),
            'number' => fake()->unique()->numberBetween(1, 2170),
            'description' => fake()->sentence(),
            'retention_naf' => '5 р.',
            'retention_non_naf' => '5 р.',
            'note' => null,
        ];
    }
}
