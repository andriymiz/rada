<?php

use App\Filament\Resources\TypicalDocuments\Pages\ListTypicalDocuments;
use App\Models\TypicalDocument;
use App\Models\TypicalDocumentSection;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    Auth::login(User::factory()->admin()->create());
});

it('lists documents in number order without mutation actions', function (): void {
    $section = TypicalDocumentSection::factory()->create();
    $subsection = TypicalDocumentSection::factory()->create([
        'section_id' => $section->getKey(),
        'number' => 1,
    ]);
    $secondSubsection = TypicalDocumentSection::factory()->create([
        'section_id' => $section->getKey(),
        'number' => 2,
    ]);
    $firstDocument = TypicalDocument::factory()->create([
        'section_id' => $section->getKey(),
        'subsection_id' => $subsection->getKey(),
        'number' => 1200,
        'description' => "Плани проведення заходів\nпід час робочого процесу <script>alert(1)</script>",
        'retention_naf' => "10 років\n(після завершення)",
        'retention_non_naf' => "5 років\n(для документів без НАФ)",
    ]);
    $secondDocument = TypicalDocument::factory()->create([
        'section_id' => $section->getKey(),
        'number' => 1201,
        'description' => 'за місцем розроблення',
    ]);
    $thirdDocument = TypicalDocument::factory()->create([
        'section_id' => $section->getKey(),
        'subsection_id' => $secondSubsection->getKey(),
        'number' => 1202,
        'description' => 'Документ іншого підрозділу',
    ]);

    $table = livewire(ListTypicalDocuments::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$firstDocument, $secondDocument, $thirdDocument])
        ->assertTableColumnStateSet('number', 1200, $firstDocument)
        ->assertTableColumnDoesNotExist('subsection.name')
        ->assertTableColumnDoesNotExist('section.name')
        ->assertTableColumnDoesNotExist('retention_naf')
        ->assertTableColumnDoesNotExist('retention_non_naf')
        ->assertTableColumnDoesNotExist('note')
        ->assertSee($section->displayName())
        ->assertSee($subsection->fullNumber().'. '.$subsection->name)
        ->assertSee($secondSubsection->fullNumber().'. '.$secondSubsection->name)
        ->assertDontSee('Додати');

    $table->searchTable('1200')
        ->assertCanSeeTableRecords([$firstDocument])
        ->assertCanNotSeeTableRecords([$secondDocument, $thirdDocument])
        ->mountTableAction('view', $firstDocument)
        ->assertMountedActionModalSee([
            'Типовий документ № 1200',
            'Розділ',
            "{$section->displayName()} / {$subsection->fullNumber()}. {$subsection->name}",
            'Опис',
            'Плани проведення заходів',
            'під час робочого процесу',
            'Строк зберігання (НАФ)',
            '10 років',
            '(після завершення)',
            'Строк зберігання (без НАФ)',
            '5 років',
            '(для документів без НАФ)',
            'Примітка',
        ])
        ->assertMountedActionModalSeeHtml([
            '<br',
            '&lt;script&gt;alert(1)&lt;/script&gt;',
        ])
        ->assertMountedActionModalDontSeeHtml('<script>alert(1)</script>');

    expect($firstDocument->number)->toBe(1200)
        ->and($firstDocument->description)->toBe("Плани проведення заходів\nпід час робочого процесу <script>alert(1)</script>")
        ->and($secondDocument->number)->toBe(1201);
});

it('does not register document create or edit pages and denies mutations', function (): void {
    $article = TypicalDocument::factory()->create();
    $user = User::factory()->admin()->create();

    expect(Route::has('filament.rada.resources.typical-document-sections.index'))->toBeFalse()
        ->and(Route::has('filament.rada.resources.typical-documents.create'))->toBeFalse()
        ->and(Route::has('filament.rada.resources.typical-documents.edit'))->toBeFalse()
        ->and($user->can('create', TypicalDocument::class))->toBeFalse()
        ->and($user->can('update', $article))->toBeFalse()
        ->and($user->can('delete', $article))->toBeFalse();
});

it('requires a number and stores its description', function (): void {
    $section = TypicalDocumentSection::factory()->create();
    $document = TypicalDocument::query()->create([
        'section_id' => $section->getKey(),
        'number' => 1,
        'description' => 'Типовий документ',
    ]);

    expect($document->refresh()->number)->toBe(1)
        ->and($document->description)->toBe('Типовий документ');

    expect(fn () => TypicalDocument::query()->create([
        'section_id' => $section->getKey(),
        'description' => 'Документ без номера',
    ]))->toThrow(QueryException::class);
});

it('requires document numbers to be unique', function (): void {
    $section = TypicalDocumentSection::factory()->create();
    TypicalDocument::factory()->create([
        'section_id' => $section->getKey(),
        'number' => 1,
    ]);

    expect(fn () => TypicalDocument::factory()->create([
        'section_id' => $section->getKey(),
        'number' => 1,
    ]))->toThrow(QueryException::class);
});

it('forbids non-administrators from viewing typical documents', function (): void {
    Auth::login(User::factory()->create());

    livewire(ListTypicalDocuments::class)->assertForbidden();
});
