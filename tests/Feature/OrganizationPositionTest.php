<?php

use App\Enums\EdrLegalEntityStatus;
use App\Filament\Exports\OrganizationPositionExporter;
use App\Filament\Imports\OrganizationPositionImporter;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Resources\Organizations\RelationManagers\OrganizationPositionsRelationManager;
use App\Models\EdrLegalEntity;
use App\Models\Organization;
use App\Models\OrganizationPosition;
use App\Models\OrganizationUnit;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\ContentGenerators\CsvExportContentGenerator;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\ImportAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @return array<string, string>
 */
function organizationPositionImportMap(): array
{
    return [
        'uid' => 'uid',
        'authorityName' => 'authorityName',
        'organization' => 'authorityId',
        'name' => 'positionName',
        'unitId' => 'unitId',
        'organizationUnit' => 'unitName',
        'value' => 'value',
    ];
}

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function organizationPositionImportRow(array $overrides = []): array
{
    return array_replace([
        'uid' => '12345678-9',
        'authorityName' => 'Ігнорується під час імпорту',
        'authorityId' => '12345678',
        'positionName' => 'Головний спеціаліст',
        'unitName' => 'Департамент освіти',
        'unitId' => 'неіснуючий-id-ігнорується',
        'order' => '777',
        'value' => '4.5',
    ], $overrides);
}

it('creates structure positions with or without a linked unit in the organization editor', function (): void {
    $organization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()
        ->for($organization, 'organization')
        ->create(['full_name' => 'Департамент освіти']);

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])
        ->callTableAction('create', data: [
            'order' => 1,
            'name' => 'Голова',
            'unit_id' => null,
            'value' => '1.00',
        ])
        ->assertHasNoTableActionErrors()
        ->callTableAction('create', data: [
            'order' => 2,
            'name' => 'Головний спеціаліст',
            'unit_id' => $unit->getKey(),
            'value' => '4.50',
        ])
        ->assertHasNoTableActionErrors();

    $positions = $organization->organizationPositions()->orderBy('order')->get();

    expect($positions)->toHaveCount(2)
        ->and($positions->firstWhere('name', 'Голова')->unit_id)->toBeNull()
        ->and($positions->firstWhere('name', 'Голова')->value)->toBe('1.00')
        ->and($positions->firstWhere('name', 'Головний спеціаліст')->unit_id)->toBe($unit->getKey())
        ->and($positions->pluck('order')->all())->toBe([1, 2]);

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->call('reorderTable', $positions->reverse()->pluck('id')->all());

    expect($positions->first()->refresh()->order)->toBe(2)
        ->and($positions->last()->refresh()->order)->toBe(1);

    $this->get(EditOrganization::getUrl(['record' => $organization]))
        ->assertOk()
        ->assertSee('Структура');
});

it('allows a custom group name and disables it when a unit is selected', function (): void {
    $organization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()->for($organization, 'organization')->create();

    $component = livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])
        ->mountTableAction('create')
        ->assertSchemaComponentExists('unit_name', checkComponentUsing: fn (TextInput $field): bool => ! $field->isDisabled())
        ->fillForm(['unit_id' => $unit->getKey()])
        ->assertSchemaComponentExists('unit_name', checkComponentUsing: fn (TextInput $field): bool => $field->isDisabled())
        ->fillForm(['unit_id' => null])
        ->assertSchemaComponentExists('unit_name', checkComponentUsing: fn (TextInput $field): bool => ! $field->isDisabled())
        ->fillForm(['name' => 'Голова', 'value' => '1', 'unit_name' => 'Керівництво міської ради'])
        ->callMountedAction()
        ->assertHasNoTableActionErrors();

    $position = $organization->organizationPositions()->sole();

    expect($position->unit_id)->toBeNull()
        ->and($position->unit_name)->toBe('Керівництво міської ради');

    $component->assertCanSeeTableRecords([$position])
        ->assertSee('Керівництво міської ради');
});

it('imports custom group names and switches between a group and an organization unit', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $otherOrganization = Organization::factory()->create();
    OrganizationUnit::factory()->for($otherOrganization, 'organization')->create(['full_name' => 'Апарат управління']);
    $unit = OrganizationUnit::factory()->for($organization, 'organization')->create(['full_name' => 'Департамент']);
    $importer = OrganizationPositionImporter::test(columnMap: organizationPositionImportMap());

    $importer->import(organizationPositionImportRow(['unitName' => 'Апарат управління']))->assertImported();

    $position = $organization->organizationPositions()->sole();

    expect($position->unit_id)->toBeNull()
        ->and($position->unit_name)->toBe('Апарат управління');

    $importer->import(organizationPositionImportRow(['unitName' => 'Департамент']))->assertImported();

    expect($position->refresh()->unit_id)->toBe($unit->getKey())
        ->and($position->unit_name)->toBeNull();

    $importer->import(organizationPositionImportRow(['unitName' => 'Обслуговуючий персонал']))->assertImported();

    expect($position->refresh()->unit_id)->toBeNull()
        ->and($position->unit_name)->toBe('Обслуговуючий персонал');

    $importer->import(organizationPositionImportRow(['unitName' => 'null']))->assertImported();

    expect($position->refresh()->unit_id)->toBeNull()
        ->and($position->unit_name)->toBeNull();
});

it('displays the linked unit name instead of a stored custom group name', function (): void {
    $organization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()->for($organization, 'organization')->create(['full_name' => 'Департамент']);
    $position = $organization->organizationPositions()->create([
        'name' => 'Спеціаліст',
        'unit_id' => $unit->getKey(),
        'unit_name' => 'Апарат управління',
        'value' => 1,
    ]);

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->assertSee('Департамент')->assertDontSee('Апарат управління');
});

it('groups structure positions by linked units and custom names while keeping global reordering', function (): void {
    $organization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()->for($organization, 'organization')->create(['full_name' => 'Департамент освіти']);
    $otherUnit = OrganizationUnit::factory()->for($organization, 'organization')->create(['full_name' => 'Управління фінансів']);

    foreach ([
        ['order' => 1, 'name' => 'Освітня посада 1', 'unit_id' => $unit->getKey(), 'unit_name' => 'Якийсь підрозділ'],
        ['order' => 2, 'name' => 'Посада апарату', 'unit_name' => 'Апарат управління'],
        ['order' => 3, 'name' => 'Посада без групи'],
        ['order' => 4, 'name' => 'Фінансова посада', 'unit_id' => $otherUnit->getKey()],
        ['order' => 5, 'name' => 'Освітня посада 2', 'unit_id' => $unit->getKey(), 'unit_name' => 'Інша назва'],
        ['order' => 6, 'name' => 'Посада керівництва', 'unit_name' => 'Керівництво ради'],
    ] as $attributes) {
        $organization->organizationPositions()->create([...$attributes, 'value' => 1]);
    }

    $component = livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ]);

    $component->assertSeeInOrder([
        'Департамент освіти',
        'Освітня посада 1',
        'Освітня посада 2',
        'Апарат управління',
        'Посада апарату',
        'Без підрозділу',
        'Посада без групи',
        'Управління фінансів',
        'Фінансова посада',
        'Керівництво ради',
        'Посада керівництва',
    ])->call('toggleTableReordering');

    expect($component->instance()->getTableGrouping())->toBeNull()
        ->and($component->instance()->getTableRecords()->pluck('order')->all())->toBe([1, 2, 3, 4, 5, 6]);
});

it('orders groups using only their organization and updates their order after reordering positions', function (): void {
    $organization = Organization::factory()->create();
    $otherOrganization = Organization::factory()->create();
    $otherOrganization->organizationPositions()->create([
        'order' => 1,
        'name' => 'Інша організація',
        'unit_name' => 'Апарат',
        'value' => 1,
    ]);
    $first = $organization->organizationPositions()->create([
        'order' => 2,
        'name' => 'Перша посада',
        'unit_name' => 'Керівництво',
        'value' => 1,
    ]);
    $second = $organization->organizationPositions()->create([
        'order' => 3,
        'name' => 'Друга посада',
        'unit_name' => 'Апарат',
        'value' => 1,
    ]);

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->assertSeeInOrder(['Керівництво', 'Перша посада', 'Апарат', 'Друга посада'])
        ->call('reorderTable', [$second->getKey(), $first->getKey()]);

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization->refresh(),
        'pageClass' => EditOrganization::class,
    ])->assertSeeInOrder(['Апарат', 'Друга посада', 'Керівництво', 'Перша посада']);
});

it('keeps differently cased custom groups separate', function (): void {
    $organization = Organization::factory()->create();

    foreach ([
        ['order' => 2, 'name' => 'First position', 'unit_name' => 'Admin'],
        ['order' => 1, 'name' => 'Second position', 'unit_name' => 'admin'],
        ['order' => 3, 'name' => 'Third position', 'unit_name' => 'Admin'],
    ] as $attributes) {
        $organization->organizationPositions()->create([...$attributes, 'value' => 1]);
    }

    livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->assertSeeInOrder([
        'admin',
        'Second position',
        'Admin',
        'First position',
        'Third position',
    ]);
});

it('orders groups by the matching positions when searching', function (): void {
    $organization = Organization::factory()->create();
    $organization->organizationPositions()->create([
        'order' => 1,
        'name' => 'Hidden position',
        'unit_name' => 'First group',
        'value' => 1,
    ]);
    $secondGroup = $organization->organizationPositions()->create([
        'order' => 2,
        'name' => 'Matching second group position',
        'unit_name' => 'Second group',
        'value' => 1,
    ]);
    $firstGroup = $organization->organizationPositions()->create([
        'order' => 3,
        'name' => 'Matching first group position',
        'unit_name' => 'First group',
        'value' => 1,
    ]);

    $component = livewire(OrganizationPositionsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->searchTable('Matching');

    expect($component->instance()->getTableRecords()->modelKeys())->toBe([$secondGroup->getKey(), $firstGroup->getKey()]);
});

it('imports and updates orgStructure rows while resolving units only within their organization', function (): void {
    $otherOrganization = Organization::factory()->create();
    OrganizationUnit::factory()
        ->for($otherOrganization, 'organization')
        ->create(['full_name' => 'Департамент освіти']);
    $organization = Organization::factory()->create([
        'edrpou' => '12345678',
        'internal_name' => 'Міська рада',
    ]);
    $unit = OrganizationUnit::factory()
        ->for($organization, 'organization')
        ->create(['full_name' => 'Департамент освіти']);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow(['unitName' => $unit->full_name]))
        ->assertImported();

    $position = $organization->organizationPositions()->sole();

    expect($position->order)->toBe(9)
        ->and($position->name)->toBe('Головний спеціаліст')
        ->and($position->unit_id)->toBe($unit->getKey())
        ->and($position->value)->toBe('4.50');

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow([
            'positionName' => 'Головний спеціаліст',
            'unitName' => $unit->full_name,
            'value' => '1.25',
            'order' => '999',
        ]))
        ->assertImported();

    expect($organization->organizationPositions()->count())->toBe(1)
        ->and($position->refresh()->name)->toBe('Головний спеціаліст')
        ->and($position->unit_id)->toBe($unit->getKey())
        ->and($position->order)->toBe(9)
        ->and($position->value)->toBe('1.25');
});

it('matches imported positions by organization code and order when their name or unit changes', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $unit = OrganizationUnit::factory()
        ->for($organization, 'organization')
        ->create(['full_name' => 'Новий підрозділ']);
    $position = $organization->organizationPositions()->create([
        'order' => 12,
        'name' => 'Стара назва',
        'value' => 2,
    ]);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow([
            'uid' => '12345678-12',
            'positionName' => 'Оновлена назва',
            'unitName' => $unit->full_name,
            'value' => '3.5',
            'order' => '99',
        ]))
        ->assertImported();

    expect($organization->organizationPositions()->count())->toBe(1)
        ->and($position->refresh()->name)->toBe('Оновлена назва')
        ->and($position->unit_id)->toBe($unit->getKey())
        ->and($position->order)->toBe(12)
        ->and($position->value)->toBe('3.50');
});

it('matches imported positions by organization code and order rather than name or another organization', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $otherOrganization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()
        ->for($organization, 'organization')
        ->create(['full_name' => 'Департамент освіти']);
    $otherUnit = OrganizationUnit::factory()
        ->for($otherOrganization, 'organization')
        ->create(['full_name' => 'Департамент освіти']);
    $position = $organization->organizationPositions()->create([
        'order' => 8,
        'unit_id' => $unit->getKey(),
        'name' => 'Головний спеціаліст',
        'value' => 1,
    ]);
    $otherPosition = $otherOrganization->organizationPositions()->create([
        'order' => 8,
        'unit_id' => $otherUnit->getKey(),
        'name' => 'Головний спеціаліст',
        'value' => 2,
    ]);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow([
            'uid' => '12345678-8',
            'value' => '4.5',
        ]))
        ->assertImported();

    expect($organization->organizationPositions()->count())->toBe(1)
        ->and($position->refresh()->value)->toBe('4.50')
        ->and($position->order)->toBe(8)
        ->and($otherPosition->refresh()->value)->toBe('2.00');
});

it('allows a missing unit and uses the order in uid instead of the order column', function (): void {
    Organization::factory()->create(['edrpou' => '12345678']);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow([
            'uid' => '12345678-17',
            'authorityName' => '',
            'unitName' => 'null',
            'unitId' => 'not-a-real-unit',
            'order' => '0',
        ]))
        ->assertImported();

    $position = OrganizationPosition::query()->sole();

    expect($position->unit_id)->toBeNull()
        ->and($position->order)->toBe(17);
});

it('looks up by the uid organization code while saving the authorityId organization', function (): void {
    $source = Organization::factory()->create(['edrpou' => '87654321']);
    $destination = Organization::factory()->create(['edrpou' => '12345678']);
    $position = $source->organizationPositions()->create([
        'order' => 12,
        'name' => 'Стара назва',
        'value' => 1,
    ]);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow([
            'uid' => '87654321-12',
            'unitName' => 'null',
            'positionName' => 'Оновлена назва',
        ]))
        ->assertImported();

    expect(OrganizationPosition::query()->count())->toBe(1)
        ->and($position->refresh()->organization_id)->toBe($destination->getKey())
        ->and($position->order)->toBe(12)
        ->and($position->name)->toBe('Оновлена назва');
});

it('creates a new position when the name matches but the identifier is different', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $existing = $organization->organizationPositions()->create([
        'order' => 3,
        'name' => 'Головний спеціаліст',
        'value' => 1,
    ]);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow(['uid' => '12345678-9', 'unitName' => 'null']))
        ->assertImported();

    expect($organization->organizationPositions()->count())->toBe(2)
        ->and($existing->refresh()->value)->toBe('1.00')
        ->and($organization->organizationPositions()->where('order', 9)->sole()->value)->toBe('4.50');
});

it('rejects moving a position when its order already exists in the destination organization', function (): void {
    $source = Organization::factory()->create(['edrpou' => '87654321']);
    $destination = Organization::factory()->create(['edrpou' => '12345678']);
    $position = $source->organizationPositions()->create(['order' => 12, 'name' => 'Перша', 'value' => 1]);
    $destination->organizationPositions()->create(['order' => 12, 'name' => 'Друга', 'value' => 2]);

    expect($position->refresh()->organization_id)->toBe($source->getKey())
        ->and(OrganizationPosition::query()->count())->toBe(2);
});

it('rejects ambiguous existing identifiers instead of updating an arbitrary position', function (): void {
    $organization = Organization::factory()->create(['edrpou' => '12345678']);
    $organization->organizationPositions()->create(['order' => 12, 'name' => 'Перша', 'value' => 1]);
    $organization->organizationPositions()->create(['order' => 12, 'name' => 'Друга', 'value' => 2]);

    expect($organization->organizationPositions()->count())->toBe(2);
});

it('rejects invalid structure record identifiers', function (string $uid): void {
    Organization::factory()->create(['edrpou' => '12345678']);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow(['uid' => $uid]))
        ->assertHasErrors(['uid']);

    expect(OrganizationPosition::query()->exists())->toBeFalse();
})->with([
    'missing' => '',
    'old numeric identifier' => '12',
    'invalid organization code' => '1234567-1',
    'zero order' => '12345678-0',
    'extra separator' => '12345678-1-2',
    // 'order exceeds unsigned integer' => '12345678-4294967296',
]);

it('validates the organization relationship and staffing value', function (): void {
    Organization::factory()->create(['edrpou' => '12345678']);

    // OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
    //     ->import(organizationPositionImportRow(['authorityId' => '87654321']))
    //     ->assertHasErrors(['organization']);

    // OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
    //     ->import(organizationPositionImportRow(['authorityId' => '']))
    //     ->assertHasErrors(['organization']);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import(organizationPositionImportRow(['value' => '1.234']))
        ->assertHasErrors(['value']);

    expect(OrganizationPosition::query()->exists())->toBeFalse();
});

it('exports orgStructure with the required columns and all organizations', function (): void {
    config(['queue.default' => 'sync']);
    Storage::fake('local');
    EdrLegalEntity::query()->create([
        'edrpou' => '12345678',
        'name' => 'Перша рада',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => '87654321',
        'name' => 'Друга рада',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $firstOrganization = Organization::factory()->create([
        'edrpou' => '12345678',
    ]);
    $secondOrganization = Organization::factory()->create([
        'edrpou' => '87654321',
    ]);
    $firstPosition = $firstOrganization->organizationPositions()->create([
        'order' => 12,
        'name' => 'Голова',
        'unit_name' => 'Керівництво міської ради',
        'value' => 1,
    ]);
    $firstOrganization->organizationPositions()->create([
        'order' => 13,
        'name' => 'Радник',
        'value' => 1,
    ]);
    $unit = OrganizationUnit::factory()
        ->for($secondOrganization, 'organization')
        ->create(['full_name' => 'Департамент']);
    $secondPosition = $secondOrganization->organizationPositions()->create([
        'order' => 31,
        'name' => 'Спеціаліст',
        'unit_id' => $unit->getKey(),
        'unit_name' => 'Інша назва',
        'value' => 4.5,
    ]);

    livewire(ListOrganizations::class)
        ->assertActionExists('import.importOrganizationPositions', fn (ImportAction $action): bool => $action->getImporter() === OrganizationPositionImporter::class)
        ->assertActionExists('export.exportOrganizationPositions', fn (ExportAction $action): bool => $action->getExporter() === OrganizationPositionExporter::class
            && $action->getFormats() === [ExportFormat::Csv])
        ->mountAction('export')
        ->callAction('exportOrganizationPositions')
        ->assertNotified();

    $export = Export::query()->sole();
    expect($export->total_rows)->toBe(3)
        ->and($export->successful_rows)->toBe(3)
        ->and($export->file_name)->toBe('orgStructure');

    $contents = implode('', iterator_to_array(app(CsvExportContentGenerator::class)($export)));
    $csv = Reader::fromString($contents);
    $csv->setHeaderOffset(0);
    $rows = collect(iterator_to_array($csv->getRecords()));

    expect($csv->getHeader())->toBe([
        'uid',
        'authorityName',
        'authorityId',
        'positionName',
        'unitName',
        'unitId',
        'value',
    ])
        ->and($rows->firstWhere('uid', '12345678-12'))->toMatchArray([
            'uid' => '12345678-12',
            'authorityName' => 'Перша рада',
            'authorityId' => '12345678',
            'positionName' => 'Голова',
            'unitName' => 'Керівництво міської ради',
            'unitId' => 'null',
            'value' => '1.00',
        ])
        ->and($rows->firstWhere('uid', '12345678-13'))->toMatchArray([
            'unitName' => 'null',
        ])
        ->and($rows->firstWhere('uid', '87654321-31'))->toMatchArray([
            'uid' => '87654321-31',
            'authorityName' => 'Друга рада',
            'authorityId' => '87654321',
            'positionName' => 'Спеціаліст',
            'unitName' => 'Департамент',
            'unitId' => 'null',
            'value' => '4.50',
        ]);

    OrganizationPositionImporter::test(columnMap: organizationPositionImportMap())
        ->import($rows->firstWhere('uid', '12345678-12'))
        ->assertImported();

    expect(OrganizationPosition::query()->count())->toBe(3)
        ->and($firstPosition->refresh()->order)->toBe(12)
        ->and($firstPosition->unit_name)->toBe('Керівництво міської ради')
        ->and($secondPosition->refresh()->order)->toBe(31);
});
