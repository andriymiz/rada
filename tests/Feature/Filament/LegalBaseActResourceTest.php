<?php

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use App\Filament\Imports\LegalBaseActImporter;
use App\Filament\Resources\LegalBaseActs\Pages\CreateLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\EditLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\ListLegalBaseActs;
use App\Models\LegalBaseAct;
use App\Models\LegalBaseGroup;
use App\Models\User;
use Database\Seeders\LegalBaseGroupSeeder;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    Auth::login(User::factory()->admin()->create());
});

it('lists, creates, and edits legal base acts', function (): void {
    $existingAct = LegalBaseAct::factory()->create([
        'title' => 'Законодавчий акт',
        'number' => '1000-IX',
    ]);
    $group = LegalBaseGroup::factory()->create([
        'title' => 'Основні акти',
    ]);

    livewire(ListLegalBaseActs::class)
        ->assertOk()
        ->assertSee('Законодавча база')
        ->assertCanSeeTableRecords([$existingAct])
        ->assertActionExists('import', fn (ImportAction $action): bool => $action->getImporter() === LegalBaseActImporter::class)
        ->assertActionExists('export')
        ->assertActionExists('create');

    livewire(CreateLegalBaseAct::class)
        ->fillForm([
            'title' => 'Про місцеве самоврядування',
            'number' => '280/97-ВР',
            'date' => '1997-05-21',
            'publication' => 'Відомості Верховної Ради України',
            'type' => LegalBaseActType::Law->value,
            'adopter_name' => 'Верховна Рада України',
            'adopter_id' => '20064120',
            'status' => LegalBaseActStatus::InForce->value,
            'url' => 'https://zakon.rada.gov.ua/laws/show/280/97-%D0%B2%D1%80#Text',
            'text' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $createdAct = LegalBaseAct::query()->where('number', '280/97-ВР')->firstOrFail();

    livewire(EditLegalBaseAct::class, ['record' => $createdAct->getKey()])
        ->fillForm([
            'title' => 'Оновлений акт',
            'status' => LegalBaseActStatus::InForce->value,
            'group_id' => $group->getKey(),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($createdAct->refresh()->title)->toBe('Оновлений акт')
        ->and($createdAct->status)->toBe(LegalBaseActStatus::InForce)
        ->and($createdAct->type)->toBe(LegalBaseActType::Law)
        ->and($createdAct->date->toDateString())->toBe('1997-05-21')
        ->and($createdAct->adopter_id)->toBe('20064120')
        ->and($createdAct->group_id)->toBe($group->getKey());
});

it('shows a linked act title with publisher, type, date, and number', function (): void {
    $act = LegalBaseAct::factory()->create([
        'title' => 'Закон про місцеве самоврядування',
        'number' => '42-IX',
        'date' => '2024-03-05',
        'adopter_name' => 'Верховна Рада України',
        'type' => LegalBaseActType::Law->value,
        'url' => 'https://example.com/legal-act',
    ]);

    livewire(ListLegalBaseActs::class)
        ->assertCanSeeTableRecords([$act])
        ->assertSee('Назва')
        ->assertSee('href="https://example.com/legal-act"', false);
});

it('groups legal base acts in the table by their assigned group', function (): void {
    $group = LegalBaseGroup::factory()->create([
        'title' => 'Основні акти',
    ]);
    $groupedAct = LegalBaseAct::factory()->create([
        'group_id' => $group->getKey(),
    ]);
    $ungroupedAct = LegalBaseAct::factory()->create();

    livewire(ListLegalBaseActs::class)
        ->assertCanSeeTableRecords([$groupedAct, $ungroupedAct])
        ->assertSee('Основні акти')
        ->assertSee('Інші нормативно-правові акти');
});

it('groups legal acts in order in the website modal', function (): void {
    $mainActsGroup = LegalBaseGroup::factory()->create([
        'title' => 'Основні акти',
        'order' => 2,
    ]);
    $communityDocumentsGroup = LegalBaseGroup::factory()->create([
        'title' => 'Документи громади',
        'order' => 1,
    ]);

    LegalBaseAct::factory()->create([
        'title' => 'Другий акт',
        'number' => '2',
        'date' => '2021-02-03',
        'adopter_name' => 'Орган другий',
        'url' => 'https://example.com/second',
        'order' => 2,
        'group_id' => $mainActsGroup->getKey(),
    ]);
    LegalBaseAct::factory()->create([
        'title' => 'Перший акт',
        'number' => '1',
        'date' => '2020-01-02',
        'adopter_name' => 'Орган перший',
        'url' => 'https://example.com/first',
        'order' => 1,
        'group_id' => $mainActsGroup->getKey(),
    ]);
    LegalBaseAct::factory()->create([
        'title' => 'Документ громади',
        'number' => '3',
        'date' => '2022-04-05',
        'adopter_name' => 'Міська рада',
        'url' => 'https://example.com/community',
        'order' => 3,
        'group_id' => $communityDocumentsGroup->getKey(),
        'type' => LegalBaseActType::Code->value,
    ]);
    LegalBaseAct::factory()->create([
        'title' => 'Не згрупований акт',
        'number' => '4',
        'date' => '2023-06-07',
        'adopter_name' => 'Міська рада',
        'url' => 'https://example.com/ungrouped',
        'order' => 4,
    ]);

    $component = livewire(ListLegalBaseActs::class);
    $component
        ->assertActionExists('website')
        ->mountAction('website')
        ->assertActionMounted('website');

    $schema = $component->instance()->getSchema('mountedActionSchema0');
    $html = $schema->toHtml();

    expect($html)
        ->toContain('fi-prose')
        ->toContain('fi-sr-only')
        ->toContain('Міська рада у своїй діяльності керується Конституцією України')
        ->toContain('href="https://zakon.rada.gov.ua/laws/show/254%D0%BA/96-%D0%B2%D1%80#Text"')
        ->toContain('href="https://zakon.rada.gov.ua/laws/show/280/97-%D0%B2%D1%80#Text"')
        ->toContain('<ul>')
        ->not->toContain('<ol>')
        ->toContain('<h3>Документи громади</h3>')
        ->toContain('<h3>Основні акти</h3>')
        ->toContain('<h3>Інші нормативно-правові акти</h3>')
        ->toContain('<a href="https://example.com/community"')
        ->toContain('>Документ громади</a>')
        ->toContain('<a href="https://example.com/first"')
        ->toContain('>Закону України «Перший акт»</a>')
        ->toContain('Перший акт')
        ->toContain('<a href="https://example.com/second"')
        ->toContain('Другий акт')
        ->toContain('<a href="https://example.com/ungrouped"')
        ->toContain('Не згрупований акт');

    expect($html)
        ->not->toContain('Орган перший')
        ->not->toContain('Орган другий')
        ->not->toContain('від 02.01.2020')
        ->not->toContain('№ 1');

    expect(strpos($html, '<h3>Документи громади</h3>'))
        ->toBeLessThan(strpos($html, '<h3>Основні акти</h3>'))
        ->and(strpos($html, 'Перший акт'))
        ->toBeLessThan(strpos($html, 'Другий акт'));
});

it('seeds the initial legal base groups without overwriting their order', function (): void {
    $this->seed(LegalBaseGroupSeeder::class);

    $mainActsGroup = LegalBaseGroup::query()
        ->where('title', 'Основні документи')
        ->firstOrFail();
    $mainActsGroup->update(['order' => 5]);

    $this->seed(LegalBaseGroupSeeder::class);

    expect(LegalBaseGroup::query()->count())->toBe(8)
        ->and($mainActsGroup->refresh()->order)->toBe(5);
});

it('displays legal act status labels as colored badges', function (): void {
    $act = LegalBaseAct::factory()->create([
        'status' => LegalBaseActStatus::InForce->value,
    ]);

    livewire(ListLegalBaseActs::class)
        ->assertTableColumnStateSet('status', LegalBaseActStatus::InForce, $act)
        ->assertSee('Чинний');

    expect(LegalBaseActStatus::InForce->getColor())->toBe('success');
});

it('keeps the Ukrainian labels for legal act status codes', function (): void {
    $labels = collect(LegalBaseActStatus::cases())
        ->mapWithKeys(fn (LegalBaseActStatus $status): array => [$status->value => $status->getLabel()])
        ->all();

    expect($labels)->toBe([
        0 => 'Не визначено',
        1 => 'Втратив чинність',
        2 => 'Набирає чинності',
        3 => 'Дію зупинено',
        4 => 'Дію відновлено',
        5 => 'Чинний',
        6 => 'Не набрав чинності',
        7 => 'Не застосовується на території України',
        8 => 'Частково набрав чинності',
        9 => 'Втратив чинність крім окремих положень',
    ]);
});

it('assigns new acts the next order value', function (): void {
    $first = LegalBaseAct::factory()->create();
    $second = LegalBaseAct::factory()->create();

    expect($first->order)->toBe(1)
        ->and($second->order)->toBe(2);
});

it('reorders legal base acts in the table', function (): void {
    $first = LegalBaseAct::factory()->create(['order' => 1]);
    $second = LegalBaseAct::factory()->create(['order' => 2]);
    $third = LegalBaseAct::factory()->create(['order' => 3]);

    livewire(ListLegalBaseActs::class)
        ->assertCanSeeTableRecords([$first, $second, $third])
        ->call('reorderTable', [$second->getKey(), $first->getKey(), $third->getKey()]);

    expect($second->refresh()->order)->toBe(1)
        ->and($first->refresh()->order)->toBe(2)
        ->and($third->refresh()->order)->toBe(3);
});

it('requires the portal-mandated fields in the record form', function (): void {
    livewire(CreateLegalBaseAct::class)
        ->fillForm(['title' => 'Нормативно-правовий акт'])
        ->call('create')
        ->assertHasFormErrors([
            'number' => 'required',
            'date' => 'required',
            'publication' => 'required',
            'type' => 'required',
            'adopter_name' => 'required',
            'adopter_id' => 'required',
            'status' => 'required',
            'url' => 'required',
        ]);

    expect(LegalBaseAct::query()->exists())->toBeFalse();
});

it('stores legal act URLs as strings and statuses as numbers', function (): void {
    expect(Schema::getColumnType('legal_base_acts', 'url'))->toBe('varchar');
    expect(Schema::getColumnType('legal_base_acts', 'status'))->toBe('integer');
    expect(Schema::getColumnType('legal_base_acts', 'type'))->toBe('integer');
});

it('imports the CSV schema, normalizes nulls, and updates existing acts by identifier', function (): void {
    LegalBaseActImporter::test(columnMap: legalBaseActImportMap())
        ->import([
            'legalActTitle' => 'Початкова назва',
            'legalActId' => '1000-IX',
            'legalActDate' => '2020-01-02',
            'legalActPublication' => 'Відомості Верховної Ради України',
            'legalActType' => 'Закон України',
            'legalActAdopterName' => 'Верховна Рада України',
            'legalActAdopterId' => '20064120',
            'legalActStatus' => 'чинний',
            'legalActUrl' => 'https://example.com/act',
            'text' => 'null',
        ])
        ->assertImported();

    LegalBaseActImporter::test(columnMap: legalBaseActImportMap())
        ->import([
            'legalActTitle' => 'Оновлена назва',
            'legalActId' => '1000-IX',
            'legalActDate' => '2020-01-02',
            'legalActPublication' => 'Відомості Верховної Ради України',
            'legalActType' => '1',
            'legalActAdopterName' => 'Верховна Рада України',
            'legalActAdopterId' => '20064120',
            'legalActStatus' => '5',
            'legalActUrl' => 'https://example.com/act',
            'text' => 'null',
        ])
        ->assertImported();

    $act = LegalBaseAct::query()->sole();

    expect($act->title)->toBe('Оновлена назва')
        ->and($act->status)->toBe(LegalBaseActStatus::InForce)
        ->and($act->type)->toBe(LegalBaseActType::Law)
        ->and($act->publication)->toBe('Відомості Верховної Ради України')
        ->and($act->text)->toBeNull()
        ->and($act->date->toDateString())->toBe('2020-01-02');
});

it('rejects imported legal act types outside the enum', function (): void {
    LegalBaseActImporter::test(columnMap: legalBaseActImportMap())
        ->import([
            'legalActTitle' => 'Нормативно-правовий акт',
            'legalActId' => '1000-IX',
            'legalActDate' => '2020-01-02',
            'legalActPublication' => 'Публікація',
            'legalActType' => '2',
            'legalActAdopterName' => 'Верховна Рада України',
            'legalActAdopterId' => '20064120',
            'legalActStatus' => '5',
            'legalActUrl' => 'https://example.com/act',
            'text' => 'null',
        ])
        ->assertHasErrors(['type']);

    expect(LegalBaseAct::query()->exists())->toBeFalse();
});

it('rejects imported legal act status values outside the enum', function (): void {
    LegalBaseActImporter::test(columnMap: legalBaseActImportMap())
        ->import([
            'legalActTitle' => 'Нормативно-правовий акт',
            'legalActId' => '1000-IX',
            'legalActDate' => '2020-01-02',
            'legalActPublication' => 'Публікація',
            'legalActType' => 'Закон України',
            'legalActAdopterName' => 'Верховна Рада України',
            'legalActAdopterId' => '20064120',
            'legalActStatus' => '10',
            'legalActUrl' => 'https://example.com/act',
            'text' => 'null',
        ])
        ->assertHasErrors(['status']);

    expect(LegalBaseAct::query()->exists())->toBeFalse();
});

it('rejects imported rows missing portal-mandated fields', function (): void {
    LegalBaseActImporter::test(columnMap: legalBaseActImportMap())
        ->import([
            'legalActTitle' => 'Нормативно-правовий акт',
            'legalActId' => 'null',
            'legalActDate' => 'null',
            'legalActPublication' => 'null',
            'legalActType' => 'null',
            'legalActAdopterName' => 'null',
            'legalActAdopterId' => 'null',
            'legalActStatus' => 'null',
            'legalActUrl' => 'null',
            'text' => 'null',
        ])
        ->assertHasErrors([
            'number' => 'required',
            'date' => 'required',
            'publication' => 'required',
            'type' => 'required',
            'adopter_name' => 'required',
            'adopter_id' => 'required',
            'status' => 'required',
            'url' => 'required',
        ]);

    expect(LegalBaseAct::query()->exists())->toBeFalse();
});

it('dispatches the attached legal base CSV headers to its importer', function (): void {
    $imports = ImportAction::fake();
    $csv = implode("\n", [
        'legalActTitle,legalActId,legalActDate,legalActPublication,legalActType,legalActAdopterName,legalActAdopterId,legalActStatus,legalActUrl,text',
        'Конституція України,254к/96-ВР,1996-06-28,Публікація,Конституція України,Верховна Рада України,20064120,чинний,https://example.com/constitution,null',
    ]);

    livewire(ListLegalBaseActs::class)
        ->mountAction('import')
        ->fillForm([
            'file' => UploadedFile::fake()->createWithContent('legalBases.csv', $csv),
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $imports->assertDispatched(
        LegalBaseActImporter::class,
        static fn (Import $import, array $columnMap): bool => $columnMap === legalBaseActImportMap(),
    );
});

it('restricts the legal base resource to administrators', function (): void {
    Auth::login(User::factory()->create());

    livewire(ListLegalBaseActs::class)->assertForbidden();
});

/**
 * @return array<string, string>
 */
function legalBaseActImportMap(): array
{
    return [
        'title' => 'legalActTitle',
        'number' => 'legalActId',
        'date' => 'legalActDate',
        'publication' => 'legalActPublication',
        'type' => 'legalActType',
        'adopter_name' => 'legalActAdopterName',
        'adopter_id' => 'legalActAdopterId',
        'status' => 'legalActStatus',
        'url' => 'legalActUrl',
        'text' => 'text',
    ];
}
