<?php

use App\Enums\EdrLegalEntityStatus;
use App\Enums\TerritorialUnitCategory;
use App\Filament\Exports\OrganizationExporter;
use App\Filament\Imports\OfficialImporter;
use App\Filament\Imports\OrganizationImporter;
use App\Filament\Imports\OrganizationUnitImporter;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Resources\Organizations\RelationManagers\OfficialsRelationManager;
use App\Models\EdrLegalEntity;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\OrganizationGroup;
use App\Models\OrganizationPosition;
use App\Models\OrganizationUnit;
use App\Models\Person;
use App\Models\TerritorialUnit;
use App\Models\User;
use Filament\Actions\ImportAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @return array{region: TerritorialUnit, district: TerritorialUnit, community: TerritorialUnit, settlement: TerritorialUnit}
 */
function createOrganizationTerritorialUnitHierarchy(): array
{
    $region = TerritorialUnit::query()->create([
        'system_number' => 13043,
        'katottg_code' => 'UA01000000000013043',
        'category' => TerritorialUnitCategory::FirstLevel,
        'name' => 'Тестова',
    ]);
    $district = TerritorialUnit::query()->create([
        'system_number' => 22387,
        'parent_number' => $region->getKey(),
        'katottg_code' => 'UA01020000000022387',
        'category' => TerritorialUnitCategory::SecondLevel,
        'name' => 'Тестовий',
    ]);
    $community = TerritorialUnit::query()->create([
        'system_number' => 48857,
        'parent_number' => $district->getKey(),
        'katottg_code' => 'UA01020010000048857',
        'category' => TerritorialUnitCategory::ThirdLevel,
        'name' => 'Тестова',
    ]);
    $settlement = TerritorialUnit::query()->create([
        'system_number' => 75540,
        'parent_number' => $community->getKey(),
        'katottg_code' => 'UA01020010010075540',
        'category' => TerritorialUnitCategory::Village,
        'name' => 'Тестове',
    ]);

    return compact('region', 'district', 'community', 'settlement');
}

it('formats settlement labels with a type prefix and region', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    $city = TerritorialUnit::query()->create([
        'system_number' => 75541,
        'parent_number' => $territorialUnits['community']->getKey(),
        'katottg_code' => 'UA01020010010075541',
        'category' => TerritorialUnitCategory::City,
        'name' => 'Тестове',
    ]);
    $settlement = TerritorialUnit::query()->create([
        'system_number' => 75542,
        'parent_number' => $territorialUnits['community']->getKey(),
        'katottg_code' => 'UA01020010010075542',
        'category' => TerritorialUnitCategory::Settlement,
        'name' => 'Тестове',
    ]);

    expect($territorialUnits['settlement']->formattedName())->toBe('с. Тестове, Тестовий район')
        ->and($city->formattedName())->toBe('м. Тестове, Тестовий район')
        ->and($settlement->formattedName())->toBe('с. Тестове, Тестовий район');
});

it('lists organizations and creates and edits their profile details', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    $group = OrganizationGroup::factory()->create(['name' => 'Місцеві ради']);
    EdrLegalEntity::query()->create([
        'edrpou' => '12345678',
        'name' => 'Повна назва за ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create([
        'internal_name' => 'Міська рада',
        'group_id' => $group->getKey(),
    ]);

    livewire(ListOrganizations::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$organization])
        ->assertSee('Організації')
        ->assertActionExists('import')
        ->assertActionExists('import.importOrganizations', fn (ImportAction $action): bool => $action->getImporter() === OrganizationImporter::class)
        ->assertActionExists('import.importOrganizationUnits', fn (ImportAction $action): bool => $action->getImporter() === OrganizationUnitImporter::class)
        ->assertActionExists('import.importOfficials', fn (ImportAction $action): bool => $action->getImporter() === OfficialImporter::class)
        ->assertActionExists('export.exportOrganizations')
        ->mountAction('import')
        ->assertMountedActionModalSee([
            'Організації',
            'Підрозділи',
            'Посадовці',
        ])
        ->assertTableColumnStateSet('internal_name', 'Міська рада', $organization)
        ->searchTable('Міська рада')
        ->assertCanSeeTableRecords([$organization]);

    livewire(CreateOrganization::class)
        ->fillForm([
            'edrpou' => '12345678',
            'internal_name' => 'Коротка назва',
            'group_id' => $group->getKey(),
            'description' => 'Опис організації',
            'constituent_doc' => 'https://example.com/statut',
            'homepage' => 'https://example.com',
            'social_accounts' => [['url' => 'https://social.example.com/org']],
            'contact_point' => 'Приймальня',
            'email' => 'rada@example.com',
            'phone' => '+380501234567',
            'additional_contacts' => [['name' => 'Приймальня', 'value' => 'кабінет 12']],
            'opening_hours' => 'Пн 09:00-18:00',
            'availability_restriction' => 'За записом',
            'logo' => 'https://example.com/logo.png',
            'territorial_unit_id' => $territorialUnits['settlement']->getKey(),
            'address_post_code' => '01001',
            'address_thoroughfare' => 'Шевченка',
            'address_locator_designator' => '10',
            'address_locator_name' => 'Адміністративна будівля',
        ])
        ->assertSee('с. Тестове, Тестовий район')
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $createdOrganization = Organization::query()->where('edrpou', '12345678')->firstOrFail();

    $this->assertModelExists($createdOrganization);

    livewire(EditOrganization::class, ['record' => $createdOrganization->getKey()])
        ->assertFormFieldDisabled('full_name')
        ->fillForm([
            'full_name' => 'Змінена назва вручну',
            'internal_name' => 'Оновлена внутрішня назва',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($createdOrganization->refresh()->full_name)->toBe('Повна назва за ЄДР')
        ->and($createdOrganization->internal_name)->toBe('Оновлена внутрішня назва')
        ->and($createdOrganization->group->is($group))->toBeTrue()
        ->and($createdOrganization->social_accounts)->toBe(['https://social.example.com/org'])
        ->and($createdOrganization->contact_point)->toBe('Приймальня')
        ->and($createdOrganization->email)->toBe('rada@example.com')
        ->and($createdOrganization->phone)->toBe('+380501234567')
        ->and($createdOrganization->territorial_unit_id)->toBe($territorialUnits['settlement']->getKey())
        ->and($createdOrganization->address_post_code)->toBe('01001')
        ->and($createdOrganization->address_thoroughfare)->toBe('Шевченка')
        ->and($createdOrganization->address_locator_designator)->toBe('10')
        ->and($createdOrganization->address_locator_name)->toBe('Адміністративна будівля')
        ->and($createdOrganization->additional_contacts)->toBe(['кабінет 12'])
        ->and($createdOrganization->opening_hours)->toBe('Пн 09:00-18:00')
        ->and($createdOrganization->availability_restriction)->toBe('За записом');

    $this->assertDatabaseHas(Organization::class, [
        'id' => $createdOrganization->getKey(),
        'full_name' => 'Повна назва за ЄДР',
        'internal_name' => 'Оновлена внутрішня назва',
    ]);
});

it('searches registry entities by EDRPOU in the organization field', function (): void {
    $entity = EdrLegalEntity::query()->create([
        'edrpou' => '12345678',
        'name' => 'Товариство з обмеженою відповідальністю «Приклад»',
        'opf' => 'ТОВ',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => '87654321',
        'name' => 'Інша юридична особа',
        'opf' => 'ТОВ',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $livewire = livewire(CreateOrganization::class);
    $edrpouField = $livewire->instance()->getSchema('form')?->getComponent('edrpou');

    expect($edrpouField)->toBeInstanceOf(Select::class);

    /** @var Select $edrpouField */
    expect($edrpouField->getSearchResults('1234'))
        ->toBe(['12345678' => '12345678: Товариство з обмеженою відповідальністю «Приклад»'])
        ->and($edrpouField->getSearchResults('Приклад'))
        ->toBe([]);
});

it('shows the linked legal entity details in the organization form', function (): void {
    $entity = EdrLegalEntity::query()->create([
        'edrpou' => '12345678',
        'name' => 'Товариство з обмеженою відповідальністю «Приклад»',
        'opf' => 'ТОВ',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create(['edrpou' => $entity->edrpou]);

    expect($organization->edrLegalEntity->is($entity))->toBeTrue();

    livewire(EditOrganization::class, ['record' => $organization->getKey()])
        ->assertSee('12345678: Товариство з обмеженою відповідальністю «Приклад»')
        ->assertFormComponentActionVisible('edrpou', 'viewEdrLegalEntity')
        ->mountFormComponentAction('edrpou', 'viewEdrLegalEntity')
        ->assertMountedActionModalSee([
            '12345678',
            'Товариство з обмеженою відповідальністю «Приклад»',
            'ТОВ',
        ]);
});

it('queries the linked legal entity using a string EDRPOU binding', function (): void {
    $entity = EdrLegalEntity::query()->create([
        'edrpou' => '44164814',
        'name' => 'Товариство з обмеженою відповідальністю «Приклад»',
        'opf' => 'ТОВ',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create(['edrpou' => $entity->edrpou]);
    $edrpouBinding = null;

    DB::listen(static function (QueryExecuted $query) use (&$edrpouBinding): void {
        if (! str_contains($query->sql, 'edr_legal_entities') || ! str_contains($query->sql, 'edrpou')) {
            return;
        }

        foreach ($query->bindings as $binding) {
            if ((string) $binding === '44164814') {
                $edrpouBinding = $binding;

                return;
            }
        }
    });

    livewire(EditOrganization::class, ['record' => $organization->getKey()])
        ->assertOk();

    expect($edrpouBinding)->toBe('44164814');
});

it('stores the parent organization relationship', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    $parent = Organization::factory()->create();
    $organization = Organization::factory()->create([
        'territorial_unit_id' => $territorialUnits['settlement']->getKey(),
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => $organization->edrpou,
        'name' => 'Організація',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);

    livewire(EditOrganization::class, ['record' => $organization->getKey()])
        ->fillForm(['parent_org_id' => $parent->getKey(), 'description' => 'Опис', 'email' => 'office@example.com', 'phone' => '+380501234567'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($organization->refresh()->parentOrganization->is($parent))->toBeTrue()
        ->and($parent->refresh()->childOrganizations->contains($organization))->toBeTrue();
});

it('validates singular contacts in the organization form', function (): void {
    livewire(CreateOrganization::class)
        ->fillForm([
            'edrpou' => '12345678',
            'internal_name' => 'Організація',
            'email' => 'not-an-email',
            'phone' => '123,456',
        ])
        ->call('create')
        ->assertHasFormErrors(['email', 'phone']);

    expect(Organization::query()->where('edrpou', '12345678')->exists())->toBeFalse();
});

it('requires email and telephone in the organization form', function (): void {
    livewire(CreateOrganization::class)
        ->fillForm(['edrpou' => '12345678', 'internal_name' => 'Організація', 'email' => '', 'phone' => ''])
        ->call('create')
        ->assertHasFormErrors(['email' => 'required', 'phone' => 'required']);

    expect(Organization::query()->where('edrpou', '12345678')->exists())->toBeFalse();
});

it('requires a complete territorial address in the organization form', function (): void {
    livewire(CreateOrganization::class)
        ->fillForm([
            'edrpou' => '12345678',
            'internal_name' => 'Організація',
            'email' => 'office@example.com',
            'phone' => '+380501234567',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'territorial_unit_id',
        ]);

    expect(Organization::query()->where('edrpou', '12345678')->exists())->toBeFalse();
});

it('requires primary contacts when importing an organization', function (): void {
    OrganizationImporter::test()
        ->import([
            'edrpou' => '12345678',
            'name' => 'Організація',
            'description' => 'Опис',
            'email' => 'null',
            'phone' => '',
        ])
        ->assertHasErrors(['phone' => 'required']);

    expect(Organization::query()->where('edrpou', '12345678')->exists())->toBeFalse();
});

it('selects an organization head from its associated officials', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    $organization = Organization::factory()->create([
        'territorial_unit_id' => $territorialUnits['settlement']->getKey(),
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => $organization->edrpou,
        'name' => 'Організація',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $head = Employee::factory()
        ->for($organization, 'organization')
        ->create(['has_public_post' => true]);
    $candidate = Employee::factory()
        ->for($organization, 'organization')
        ->create(['has_public_post' => false]);
    $unrelatedOfficial = Employee::factory()->create();

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])
        ->assertCanSeeTableRecords([$head, $candidate])
        ->assertCanNotSeeTableRecords([$unrelatedOfficial])
        ->assertTableColumnStateSet('has_public_post', true, $head);

    livewire(EditOrganization::class, ['record' => $organization->getKey()])
        ->fillForm([
            'head_id' => $candidate->getKey(),
            'description' => 'Опис організації',
            'email' => 'office@example.com',
            'phone' => '+380501234567',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($organization->refresh()->head->is($candidate))->toBeTrue()
        ->and($head->refresh()->has_public_post)->toBeTrue()
        ->and($candidate->refresh()->has_public_post)->toBeFalse();
});

it('rejects organization heads that belong to a different organization', function (): void {
    $organization = Organization::factory()->create();
    $otherOfficial = Employee::factory()->create();

    livewire(EditOrganization::class, ['record' => $organization->getKey()])
        ->fillForm([
            'head_id' => $otherOfficial->getKey(),
            'description' => 'Опис організації',
            'email' => 'office@example.com',
            'phone' => '+380501234567',
        ])
        ->call('save')
        ->assertHasFormErrors(['head_id']);

    expect($organization->refresh()->head_id)->toBeNull();
});

it('creates officials from the organization edit page relation manager', function (): void {
    $organization = Organization::factory()->create();
    $position = OrganizationPosition::factory()->for($organization)->create([
        'name' => 'Секретар',
    ]);
    $person = Person::factory()->create();

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])
        ->callTableAction('create', data: [
            'person_id' => $person->getKey(),
            'position_id' => $position->getKey(),
            'email' => 'official@example.com',
            'phone' => '+380501234567',
        ]);

    $official = Employee::query()->where('person_id', $person->getKey())->firstOrFail();

    expect($official->organization->is($organization))->toBeTrue();

    $this->get(OrganizationResource::getUrl('edit', ['record' => $organization]))
        ->assertOk()
        ->assertSeeLivewire(OfficialsRelationManager::class);
});

it('groups official position options by organization unit', function (): void {
    $organization = Organization::factory()->create();
    $unit = OrganizationUnit::factory()->for($organization)->create([
        'full_name' => 'Відділ кадрів',
        'head_id' => null,
    ]);
    $unitPosition = OrganizationPosition::factory()
        ->for($organization)
        ->for($unit, 'organizationUnit')
        ->create(['name' => 'Начальник']);
    $organizationPosition = OrganizationPosition::factory()
        ->for($organization)
        ->create(['name' => 'Голова']);

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])
        ->mountTableAction('create')
        ->assertSchemaComponentExists('position_id', checkComponentUsing: fn (Select $field): bool => $field->getOptions() === [
            'Без підрозділу' => [$organizationPosition->getKey() => 'Голова'],
            'Відділ кадрів' => [$unitPosition->getKey() => 'Начальник'],
        ]);
});

it('reorders officials within their organization from the relation manager', function (): void {
    $organization = Organization::factory()->create();
    $first = Employee::factory()->for($organization, 'organization')->create();
    $second = Employee::factory()->for($organization, 'organization')->create();
    $other = Employee::factory()->create();

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $organization,
        'pageClass' => EditOrganization::class,
    ])->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect($second->refresh()->order)->toBe(1)
        ->and($second->uid)->toBe($organization->edrpou.'-1')
        ->and($first->refresh()->order)->toBe(2)
        ->and($first->uid)->toBe($organization->edrpou.'-2')
        ->and($other->refresh()->order)->toBe(1);
});

it('saves official contact details', function (): void {
    $official = Employee::factory()->create();
    $position = OrganizationPosition::factory()->for($official->organization)->create();
    $official->update(['position_id' => $position->getKey()]);

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $official->organization,
        'pageClass' => EditOrganization::class,
    ])
        ->callTableAction('edit', $official, [
            'email' => 'official@example.com',
            'phone' => '+380501234567',
            'has_public_post' => true,
            'additional_contacts' => [['name' => 'Помічник', 'value' => 'assistant@example.com']],
            'social_accounts' => [['url' => 'https://facebook.com/official']],
            'opening_hours' => 'Пн 09:00-12:00',
            'availability_restriction' => 'За записом',
        ])
        ->assertHasNoTableActionErrors();

    $official->refresh();
    expect($official->email)->toBe('official@example.com')
        ->and($official->phone)->toBe('+380501234567')
        ->and($official->has_public_post)->toBeTrue()
        ->and($official->additional_contacts)->toBe(['assistant@example.com'])
        ->and($official->social_accounts)->toBe(['https://facebook.com/official'])
        ->and($official->opening_hours)->toBe('Пн 09:00-12:00')
        ->and($official->availability_restriction)->toBe('За записом');
});

it('validates each contact in the official form', function (): void {
    $official = Employee::factory()->create();
    $position = OrganizationPosition::factory()->for($official->organization)->create();
    $official->update(['position_id' => $position->getKey()]);

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $official->organization,
        'pageClass' => EditOrganization::class,
    ])->callTableAction('edit', $official, [
        'email' => 'not-an-email',
        'phone' => '123,456',
    ])->assertHasTableActionErrors(['email', 'phone']);

    expect($official->refresh()->email)->toBeNull();
});

it('allows blank email and telephone in the official form', function (): void {
    $official = Employee::factory()->create();
    $position = OrganizationPosition::factory()->for($official->organization)->create();
    $official->update(['position_id' => $position->getKey()]);

    livewire(OfficialsRelationManager::class, [
        'ownerRecord' => $official->organization,
        'pageClass' => EditOrganization::class,
    ])->callTableAction('edit', $official, [
        'email' => '',
        'phone' => '',
    ])->assertHasNoTableActionErrors();

    expect($official->refresh()->email)->toBeEmpty()
        ->and($official->phone)->toBeEmpty();
});

it('stores organization heads separately from public post flags', function (): void {
    expect(Schema::hasTable('employees'))->toBeTrue()
        ->and(Schema::hasTable('officials'))->toBeFalse()
        ->and(Schema::hasColumn('employees', 'has_public_post'))->toBeTrue()
        ->and(Schema::hasColumn('employees', 'is_post'))->toBeFalse()
        ->and(Schema::hasColumn('employees', 'territorial_unit_id'))->toBeFalse()
        ->and(Schema::hasColumn('employees', 'is_head'))->toBeFalse()
        ->and(Schema::hasColumn('organizations', 'head_id'))->toBeTrue();
});

it('stores singular and additional contacts for every contactable entity', function (): void {
    foreach (['organizations', 'organization_units', 'employees', 'deputies'] as $table) {
        expect(Schema::hasColumns($table, [
            'email',
            'phone',
            'additional_contacts',
        ]))->toBeTrue()
            ->and(Schema::hasColumn($table, 'emails'))->toBeFalse()
            ->and(Schema::hasColumn($table, 'phones'))->toBeFalse();
    }

    foreach (['organizations', 'organization_units', 'deputies'] as $table) {
        expect(Schema::hasColumns($table, [
            'address_post_code',
            'address_thoroughfare',
            'address_locator_designator',
            'address_locator_name',
        ]))->toBeTrue();
    }

    expect(Schema::hasColumns('employees', [
        'address_post_code',
        'address_thoroughfare',
        'address_locator_designator',
        'address_locator_name',
    ]))->toBeFalse();

    expect(Schema::hasColumn('organizations', 'group_id'))->toBeTrue()
        ->and(Schema::hasColumn('organizations', 'full_name'))->toBeTrue()
        ->and(Schema::hasColumn('organizations', 'internal_name'))->toBeTrue()
        ->and(Schema::hasColumn('organizations', 'short_name'))->toBeFalse()
        ->and(Schema::hasColumn('organizations', 'name'))->toBeFalse()
        ->and(Schema::hasColumn('organizations', 'territorial_unit_id'))->toBeTrue()
        ->and(Schema::hasColumn('organizations', 'katoottg'))->toBeFalse()
        ->and(Schema::hasTable('receptions'))->toBeFalse();
});

it('persists the organization full name from the EDR and requires an internal name', function (): void {
    $entity = EdrLegalEntity::query()->create([
        'edrpou' => '44164814',
        'name' => 'Повна назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create([
        'edrpou' => $entity->edrpou,
        'internal_name' => 'Внутрішня назва',
    ]);

    expect($organization->full_name)->toBe($entity->name);

    $this->assertDatabaseHas(Organization::class, [
        'id' => $organization->getKey(),
        'full_name' => $entity->name,
    ]);

    $this->expectException(QueryException::class);

    Organization::factory()->create(['internal_name' => null]);
});

it('imports organizations and resolves their official head and parent', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    $group = OrganizationGroup::factory()->create(['name' => 'Місцеві ради']);
    $parent = Organization::factory()->create([
        'edrpou' => '11112222',
        'internal_name' => 'Батьківська організація',
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Назва, що зберігається в ЄДР',
        'short_name' => 'Установа',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'group' => 'groupName',
        'additional_contacts' => 'additionalContacts',
        'addressAdminUnitL1' => 'addressAdminUnitL1',
        'addressAdminUnitL2' => 'addressAdminUnitL2',
        'addressAdminUnitL3' => 'addressAdminUnitL3',
        'addressAdminUnitL4' => 'addressAdminUnitL4',
        'addressPostName' => 'addressPostName',
        'address_post_code' => 'addressPostCode',
        'address_thoroughfare' => 'addressThoroughfare',
        'address_locator_designator' => 'addressLocatorDesignator',
        'address_locator_name' => 'addressLocatorName',
        'description' => 'description',
        'constituent_doc' => 'constituentDocUrl',
        'homepage' => 'homepage',
        'social_accounts' => 'socialAccount',
        'contact_point' => 'contactPointName',
        'email' => 'contactPointEmail',
        'phone' => 'contactPointTelephone',
        'opening_hours' => 'openingHours',
        'availability_restriction' => 'availabilityRestriction',
        'logo' => 'logo',
        'headName' => 'headName',
        'headPost' => 'headPost',
        'parentOrganization' => 'subOrgOfId',
        'parentOrganizationName' => 'subOrgOfName',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'name' => 'Повна назва установи',
            'internalName' => 'Установа',
            'groupName' => 'Місцеві ради',
            'additionalContacts' => 'Кабінет 12, reception@example.com',
            'addressAdminUnitL1' => 'Інша країна',
            'addressAdminUnitL2' => 'Інша область',
            'addressAdminUnitL3' => 'Інший район',
            'addressAdminUnitL4' => 'Інша громада',
            'addressPostName' => 'Інше місто',
            'addressPostCode' => '01001',
            'addressThoroughfare' => 'Шевченка',
            'addressLocatorDesignator' => '10',
            'addressLocatorName' => 'Адміністративна будівля',
            'description' => 'Опис установи',
            'constituentDocUrl' => 'null',
            'homepage' => 'https://example.com',
            'socialAccount' => 'https://social.example.com/one, https://social.example.com/two',
            'contactPointName' => 'Приймальня',
            'contactPointEmail' => 'rada@example.com',
            'contactPointTelephone' => '380501234567',
            'openingHours' => 'Пн 09:00-18:00',
            'availabilityRestriction' => 'За записом',
            'logo' => 'null',
            'headName' => 'Коваль Олена Вікторівна',
            'headPost' => 'Директор',
            'subOrgOfId' => '11112222',
            'subOrgOfName' => 'Батьківська організація',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertImported();

    $organization = Organization::query()->where('edrpou', '33334444')->firstOrFail();

    expect($organization->full_name)->toBe('Назва, що зберігається в ЄДР')
        ->and($organization->internal_name)->toBe('Установа')
        ->and($organization->group->is($group))->toBeTrue()
        ->and($organization->additional_contacts)->toBe(['Кабінет 12', 'reception@example.com'])
        ->and($organization->constituent_doc)->toBeNull()
        ->and($organization->social_accounts)->toBe([
            'https://social.example.com/one',
            'https://social.example.com/two',
        ])
        ->and($organization->contact_point)->toBe('Приймальня')
        ->and($organization->email)->toBe('rada@example.com')
        ->and($organization->phone)->toBe('+380501234567')
        ->and($organization->territorialUnit->is($territorialUnits['settlement']))->toBeTrue()
        ->and($organization->address_post_code)->toBe('01001')
        ->and($organization->address_thoroughfare)->toBe('Шевченка')
        ->and($organization->address_locator_designator)->toBe('10')
        ->and($organization->address_locator_name)->toBe('Адміністративна будівля')
        ->and($organization->opening_hours)->toBe('Пн 09:00-18:00')
        ->and($organization->availability_restriction)->toBe('За записом')
        ->and($organization->parentOrganization->is($parent))->toBeTrue()
        ->and($organization->head->position)->toBe('Директор')
        ->and($organization->head->person->full_name)->toBe('Коваль Олена Вікторівна');
});

it('imports an organization when optional columns are absent', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва з ЄДР',
        'short_name' => 'Коротка назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'name' => 'Назва із CSV',
            'description' => 'Опис установи',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertImported();

    $organization = Organization::query()->where('edrpou', '33334444')->firstOrFail();

    expect($organization->internal_name)->toBe('Назва із CSV')
        ->and($organization->full_name)->toBe('Повна назва з ЄДР')
        ->and($organization->group_id)->toBeNull()
        ->and($organization->additional_contacts)->toBeNull();
});

it('overwrites an existing organization internal name when it is mapped during import', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create([
        'edrpou' => '33334444',
        'internal_name' => 'Збережена внутрішня назва',
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'name' => 'Оновлена повна назва із CSV',
            'internalName' => 'Назва з файлу',
            'description' => 'Опис організації',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertImported();

    expect($organization->refresh()->internal_name)->toBe('Назва з файлу')
        ->and($organization->full_name)->toBe('Повна назва з ЄДР');
});

it('preserves an existing internal name when its import column is not mapped', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create([
        'edrpou' => '33334444',
        'internal_name' => 'Збережена внутрішня назва',
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'name' => 'Назва з файлу',
            'internalName' => 'Не зіставлена назва',
            'description' => 'Опис організації',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertImported();

    expect($organization->refresh()->internal_name)->toBe('Збережена внутрішня назва');
});

it('requires a value when the internal name column is mapped', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'name' => 'Повна назва із CSV',
            'internalName' => '',
            'description' => 'Опис організації',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertHasErrors(['internal_name' => 'required']);

    expect(Organization::query()->where('edrpou', '33334444')->exists())->toBeFalse();
});

it('rejects an organization without a matching EDR legal entity', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '99999999',
            'name' => 'Повна назва із CSV',
            'internalName' => 'Внутрішня назва',
            'description' => 'Опис організації',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['settlement']->katottg_code,
        ])
        ->assertHasErrors(['edrpou']);

    expect(Organization::query()->where('edrpou', '99999999')->exists())->toBeFalse();
});

it('does not import a territorial unit above the settlement level', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва з ЄДР',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);

    OrganizationImporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'description' => 'description',
        'phone' => 'contactPointTelephone',
        'email' => 'contactPointEmail',
        'territorialUnit' => 'CATUTTC',
    ])
        ->import([
            'Id' => '33334444',
            'internalName' => 'Внутрішня назва',
            'name' => 'Повна назва установи',
            'description' => 'Опис установи',
            'contactPointTelephone' => '+380501234567',
            'contactPointEmail' => 'office@example.com',
            'CATUTTC' => $territorialUnits['region']->katottg_code,
        ])
        ->assertHasErrors(['territorialUnit']);

    expect(Organization::query()->where('edrpou', '33334444')->exists())->toBeFalse();
});

it('exports organization rows using the structure csv columns', function (): void {
    $territorialUnits = createOrganizationTerritorialUnitHierarchy();
    EdrLegalEntity::query()->create([
        'edrpou' => '11112222',
        'name' => 'Батьківська організація',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $parent = Organization::factory()->create([
        'edrpou' => '11112222',
    ]);
    EdrLegalEntity::query()->create([
        'edrpou' => '33334444',
        'name' => 'Повна назва установи',
        'short_name' => 'Установа',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $organization = Organization::factory()->create([
        'edrpou' => '33334444',
        'internal_name' => 'Установа',
        'group_id' => OrganizationGroup::factory()->create(['name' => 'Місцеві ради'])->getKey(),
        'additional_contacts' => ['Кабінет 12', 'reception@example.com'],
        'description' => 'Опис установи',
        'constituent_doc' => 'https://example.com/statut',
        'homepage' => 'https://example.com',
        'social_accounts' => ['https://social.example.com/org'],
        'contact_point' => 'Приймальня',
        'email' => 'rada@example.com',
        'phone' => '+380501234567',
        'opening_hours' => 'Пн 09:00-18:00',
        'availability_restriction' => 'За записом',
        'logo' => 'https://example.com/logo.png',
        'territorial_unit_id' => $territorialUnits['settlement']->getKey(),
        'address_post_code' => '01001',
        'address_thoroughfare' => 'Шевченка',
        'address_locator_designator' => '10',
        'address_locator_name' => 'Адміністративна будівля',
    ]);
    $person = Person::factory()->create([
        'last_name' => 'Коваль',
        'first_name' => 'Олена',
        'middle_name' => 'Вікторівна',
    ]);
    $head = Employee::factory()
        ->for($person)
        ->for($organization, 'organization')
        ->create([
            'position' => 'Директор',
            'has_public_post' => true,
        ]);
    $organization->head()->associate($head);
    $organization->parentOrganization()->associate($parent);
    $organization->save();
    $organization->load(['head.person', 'group', 'parentOrganization.edrLegalEntity', 'territorialUnit.parent.parent.parent']);

    expect($organization->territorial_unit_id)->toBe($territorialUnits['settlement']->getKey())
        ->and($organization->territorialUnit?->katottg_code)->toBe($territorialUnits['settlement']->katottg_code);

    expect(OrganizationExporter::test(columnMap: [
        'edrpou' => 'Id',
        'full_name' => 'name',
        'internal_name' => 'internalName',
        'group.name' => 'groupName',
        'additional_contacts' => 'additionalContacts',
        'description' => 'description',
        'constituent_doc' => 'constituentDocUrl',
        'homepage' => 'homepage',
        'social_accounts' => 'socialAccount',
        'logo' => 'logo',
        'head.person.full_name' => 'headName',
        'head.position' => 'headPost',
        'parentOrganization.edrpou' => 'subOrgOfId',
        'parentOrganization.full_name' => 'subOrgOfName',
        'territorialUnit.katottg_code' => 'CATUTTC',
        'addressAdminUnitL1' => 'addressAdminUnitL1',
        'territorialUnit.parent.parent.parent.name' => 'addressAdminUnitL2',
        'territorialUnit.parent.parent.name' => 'addressAdminUnitL3',
        'territorialUnit.parent.name' => 'addressAdminUnitL4',
        'territorialUnit.name' => 'addressPostName',
        'address_thoroughfare' => 'addressThoroughfare',
        'address_locator_designator' => 'addressLocatorDesignator',
        'address_locator_name' => 'addressLocatorName',
        'address_post_code' => 'addressPostCode',
        'contact_point' => 'contactPointName',
        'email' => 'contactPointEmail',
        'phone' => 'contactPointTelephone',
        'opening_hours' => 'openingHours',
        'availability_restriction' => 'availabilityRestriction',
    ])->export($organization))->toBe([
        '33334444',
        'Повна назва установи',
        'Установа',
        'Місцеві ради',
        'Кабінет 12, reception@example.com',
        'Опис установи',
        'https://example.com/statut',
        'https://example.com',
        'https://social.example.com/org',
        'https://example.com/logo.png',
        'Коваль Олена Вікторівна',
        'Директор',
        '11112222',
        'Батьківська організація',
        'UA01020010010075540',
        'Україна',
        'Тестова',
        'Тестовий',
        'Тестова',
        'Тестове',
        'Шевченка',
        '10',
        'Адміністративна будівля',
        '01001',
        'Приймальня',
        'rada@example.com',
        '+380501234567',
        'Пн 09:00-18:00',
        'За записом',
    ]);
});

it('does not allow non-admin users to access the organizations resource', function (): void {
    $this->actingAs(User::factory()->create());

    livewire(ListOrganizations::class)->assertForbidden();

    $this->get(OrganizationResource::getUrl())->assertForbidden();
});
