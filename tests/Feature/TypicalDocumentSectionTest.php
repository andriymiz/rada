<?php

use App\Enums\TypicalDocumentPart;
use App\Models\TypicalDocumentSection;

it('builds hierarchical numbers and casts the part', function (): void {
    $section = TypicalDocumentSection::factory()->create([
        'part' => TypicalDocumentPart::Management,
        'number' => 11,
        'name' => 'Адміністративне обслуговування',
    ]);
    $subsection = TypicalDocumentSection::factory()->create([
        'part' => TypicalDocumentPart::Management,
        'number' => 7,
        'section_id' => $section->getKey(),
        'name' => 'Цивільна оборона',
    ]);

    expect($subsection->fullNumber())->toBe('11.7')
        ->and($subsection->part)->toBe(TypicalDocumentPart::Management);
});

it('allows repeated section numbers without a unique constraint', function (): void {
    $firstSection = TypicalDocumentSection::factory()->create([
        'part' => TypicalDocumentPart::Management,
        'number' => 1,
    ]);
    $secondSection = TypicalDocumentSection::factory()->create([
        'part' => TypicalDocumentPart::Management,
        'number' => 1,
    ]);

    expect($firstSection->id)->not->toBe($secondSection->id)
        ->and(TypicalDocumentSection::query()
            ->where('part', TypicalDocumentPart::Management->value)
            ->where('number', 1)
            ->count())->toBe(2);
});
