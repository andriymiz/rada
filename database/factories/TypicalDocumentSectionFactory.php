<?php

namespace Database\Factories;

use App\Enums\TypicalDocumentPart;
use App\Models\TypicalDocumentSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TypicalDocumentSection>
 */
class TypicalDocumentSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'part' => TypicalDocumentPart::Management->value,
            'number' => fake()->numberBetween(1, 12),
            'section_id' => null,
            'name' => fake()->sentence(4),
        ];
    }
}
