<?php

use App\Enums\TypicalDocumentPart;
use App\Filament\Imports\TypicalDocumentImporter;
use App\Filament\Resources\TypicalDocuments\Pages\ListTypicalDocuments;
use App\Models\TypicalDocument;
use App\Models\TypicalDocumentSection;
use App\Models\User;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    Auth::login(User::factory()->admin()->create());
});

it('imports the generated CSV through the typical documents resource', function (): void {
    $imports = ImportAction::fake();
    $headers = [
        'part',
        'section',
        'subsection',
        'number',
        'description',
        'retention_naf',
        'retention_non_naf',
        'note',
    ];
    $csv = "\xEF\xBB\xBF".implode(',', $headers)."\r\n"
        ."1,1. Розділ,1.1. Підрозділ,125,Опис,5 р.,,Примітка\r\n";

    livewire(ListTypicalDocuments::class)
        ->assertOk()
        ->assertSee('Довідка')
        ->assertSee('Функції')
        ->assertActionHasUrl('help', 'https://zakon.rada.gov.ua/go/z0571-12')
        ->assertActionExists('import', fn (ImportAction $action): bool => $action->getImporter() === TypicalDocumentImporter::class)
        ->mountAction('import')
        ->fillForm([
            'file' => UploadedFile::fake()->createWithContent('typical-documents.csv', $csv),
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $imports->assertDispatched(
        TypicalDocumentImporter::class,
        static fn (Import $import, array $columnMap): bool => $columnMap === [
            'part' => 'part',
            'section' => 'section',
            'subsection' => 'subsection',
            'number' => 'number',
            'description' => 'description',
            'retention_naf' => 'retention_naf',
            'retention_non_naf' => 'retention_non_naf',
            'note' => 'note',
        ],
    );
});

it('creates the section hierarchy and document fields from an imported row', function (): void {
    TypicalDocumentImporter::test()
        ->import([
            'part' => '1',
            'section' => '1. Організація системи управління',
            'subsection' => '1.2. Організація роботи',
            'number' => '125',
            'description' => 'Типовий документ',
            'retention_naf' => '5 р.',
            'retention_non_naf' => '3 р.',
            'note' => 'Примітка',
        ])
        ->assertImported();

    $rootSection = TypicalDocumentSection::query()
        ->where('part', TypicalDocumentPart::Management->value)
        ->where('number', 1)
        ->whereNull('section_id')
        ->sole();
    $subsection = TypicalDocumentSection::query()
        ->where('section_id', $rootSection->getKey())
        ->where('number', 2)
        ->sole();

    $this->assertDatabaseHas('typical_documents', [
        'section_id' => $rootSection->getKey(),
        'subsection_id' => $subsection->getKey(),
        'number' => 125,
        'description' => 'Типовий документ',
        'retention_naf' => '5 р.',
        'retention_non_naf' => '3 р.',
        'note' => 'Примітка',
    ]);

    expect($rootSection->name)->toBe('Організація системи управління')
        ->and($subsection->name)->toBe('Організація роботи')
        ->and($subsection->part)->toBe(TypicalDocumentPart::Management);
});

it('updates an existing article by number and accepts a root section without a subsection', function (): void {
    $row = [
        'part' => '1',
        'section' => '1. Початковий розділ',
        'subsection' => '1.1. Початковий підрозділ',
        'number' => '125',
        'description' => 'Початковий опис',
        'retention_naf' => '5 р.',
        'retention_non_naf' => '3 р.',
        'note' => '',
    ];

    TypicalDocumentImporter::test()->import($row)->assertImported();
    TypicalDocumentImporter::test()->import(array_replace($row, [
        'part' => '2',
        'section' => '1. Науково-дослідна робота',
        'subsection' => '',
        'description' => 'Оновлений опис',
        'retention_naf' => '',
        'retention_non_naf' => '',
        'note' => '',
    ]))->assertImported();

    $document = TypicalDocument::query()->where('number', 125)->sole();
    $rootSection = TypicalDocumentSection::query()
        ->where('part', TypicalDocumentPart::Research->value)
        ->where('number', 1)
        ->whereNull('section_id')
        ->sole();

    expect(TypicalDocument::query()->count())->toBe(1)
        ->and($document->description)->toBe('Оновлений опис')
        ->and($document->section_id)->toBe($rootSection->getKey())
        ->and($document->subsection_id)->toBeNull()
        ->and($document->retention_naf)->toBeNull()
        ->and($document->retention_non_naf)->toBeNull()
        ->and($document->note)->toBeNull();
});

it('rejects invalid parts without creating sections or documents', function (): void {
    TypicalDocumentImporter::test()
        ->import([
            'part' => '3',
            'section' => '1. Розділ',
            'subsection' => '',
            'number' => '125',
            'description' => 'Типовий документ',
            'retention_naf' => '',
            'retention_non_naf' => '',
            'note' => '',
        ])
        ->assertHasErrors(['part']);

    expect(TypicalDocument::query()->exists())->toBeFalse()
        ->and(TypicalDocumentSection::query()->exists())->toBeFalse();
});

it('does not persist relationship records when another column fails validation', function (): void {
    TypicalDocumentImporter::test()
        ->import([
            'part' => '1',
            'section' => '1. Розділ',
            'subsection' => '1.1. Підрозділ',
            'number' => '125',
            'description' => '',
            'retention_naf' => '',
            'retention_non_naf' => '',
            'note' => '',
        ])
        ->assertHasErrors(['description']);

    expect(TypicalDocument::query()->exists())->toBeFalse()
        ->and(TypicalDocumentSection::query()->exists())->toBeFalse();
});
