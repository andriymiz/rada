<?php

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use App\Filament\Imports\LegalBaseActImporter;
use App\Filament\Resources\LegalBaseActs\Pages\CreateLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\EditLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\ListLegalBaseActs;
use App\Models\LegalBaseAct;
use App\Models\User;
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
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($createdAct->refresh()->title)->toBe('Оновлений акт')
        ->and($createdAct->status)->toBe(LegalBaseActStatus::InForce)
        ->and($createdAct->type)->toBe(LegalBaseActType::Law)
        ->and($createdAct->date->toDateString())->toBe('1997-05-21')
        ->and($createdAct->adopter_id)->toBe('20064120');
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
        ->assertSee('Офіційна назва')
        ->assertSee('href="https://example.com/legal-act"', false);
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
