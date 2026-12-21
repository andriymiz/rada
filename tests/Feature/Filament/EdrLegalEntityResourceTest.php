<?php

use App\Filament\Resources\EdrLegalEntities\Pages\ListEdrLegalEntities;
use App\Jobs\PrepareEdrFileForImport;
use App\Models\EdrLegalEntity;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

it('lists legal entities with read-only details and a registry link', function (): void {
    $entity = EdrLegalEntity::query()->create([
        'id' => '77933',
        'edrpou' => '32983105',
        'name' => 'Товариство з обмеженою відповідальністю «Приклад»',
        'short_name' => 'ТОВ «Приклад»',
        'opf' => 'ТОВАРИСТВО З ОБМЕЖЕНОЮ ВІДПОВІДАЛЬНІСТЮ',
        'status' => 'зареєстровано',
        'registration' => '17.09.2025; 17.09.2025; 1010261020000002193',
        'purpose' => 'Мета діяльності',
        'founders' => ['Засновник один', 'Засновник два'],
        'signers' => ['Керівник'],
        'managing_paper' => 'Установчий документ',
    ]);

    livewire(ListEdrLegalEntities::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$entity])
        ->assertActionDoesNotExist('create')
        ->assertActionExists('help.openRegistryResource')
        ->assertActionHasUrl(
            'help.openRegistryResource',
            'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/d40cc921-39bb-44fd-be06-dc02589f45c6',
        )
        ->assertTableActionExists('view', record: $entity)
        ->assertTableActionDoesNotExist('edit', record: $entity)
        ->assertTableActionDoesNotExist('delete', record: $entity)
        ->assertTableColumnStateSet('edrpou', '32983105', $entity)
        ->assertTableColumnStateSet('name', 'Товариство з обмеженою відповідальністю «Приклад»', $entity)
        ->mountTableAction('view', $entity)
        ->assertMountedActionModalSee([
            '77933',
            '32983105',
            'Товариство з обмеженою відповідальністю «Приклад»',
            'ТОВАРИСТВО З ОБМЕЖЕНОЮ ВІДПОВІДАЛЬНІСТЮ',
            'Засновник один',
            'Засновник два',
            'Керівник',
        ]);

    expect($entity->refresh()->founders)->toBe(['Засновник один', 'Засновник два'])
        ->and($entity->signers)->toBe(['Керівник'])
        ->and($entity->getKey())->toBeInt()
        ->and($entity->id)->toBe(77933);
});

it('shows the cached total without repeating the table count for pagination', function (): void {
    EdrLegalEntity::query()->create([
        'edrpou' => '32983105',
        'name' => 'Товариство з обмеженою відповідальністю «Приклад»',
        'opf' => 'ТОВАРИСТВО З ОБМЕЖЕНОЮ ВІДПОВІДАЛЬНІСТЮ',
        'status' => 'зареєстровано',
    ]);

    Cache::forget(EdrLegalEntity::TOTAL_COUNT_CACHE_KEY);

    $countQueries = [];

    DB::listen(static function (QueryExecuted $query) use (&$countQueries): void {
        $sql = strtolower($query->sql);

        if (str_contains($sql, 'count(') && str_contains($sql, 'edr_legal_entities')) {
            $countQueries[] = $sql;
        }
    });

    livewire(ListEdrLegalEntities::class)
        ->assertOk()
        ->assertSee('Усього юридичних осіб: 1');

    expect(count($countQueries))->toBe(1);

    $countQueries = [];

    livewire(ListEdrLegalEntities::class)
        ->assertOk()
        ->assertSee('Усього юридичних осіб: 1');

    expect($countQueries)->toBe([]);
});

it('searches legal entities by code and name prefix', function (): void {
    $codeMatch = EdrLegalEntity::query()->create([
        'id' => '1001',
        'edrpou' => '12345678',
        'name' => 'Північна громада',
        'opf' => 'ГРОМАДА',
        'status' => 'зареєстровано',
    ]);
    $nameMatch = EdrLegalEntity::query()->create([
        'id' => '1002',
        'edrpou' => '87654321',
        'name' => 'Південна громада',
        'opf' => 'ГРОМАДА',
        'status' => 'зареєстровано',
    ]);
    $otherEntity = EdrLegalEntity::query()->create([
        'id' => '1003',
        'edrpou' => '11223344',
        'name' => 'Західна громада',
        'opf' => 'ГРОМАДА',
        'status' => 'зареєстровано',
    ]);

    livewire(ListEdrLegalEntities::class)
        ->searchTable('1234')
        ->assertCanSeeTableRecords([$codeMatch])
        ->assertCanNotSeeTableRecords([$nameMatch, $otherEntity])
        ->searchTable('Північна')
        ->assertCanSeeTableRecords([$codeMatch])
        ->assertCanNotSeeTableRecords([$nameMatch, $otherEntity]);
});

it('filters legal entities by status', function (): void {
    $registeredEntity = EdrLegalEntity::query()->create([
        'id' => 1004,
        'edrpou' => '22334455',
        'name' => 'Зареєстрована організація',
        'opf' => 'ГРОМАДА',
        'status' => 'зареєстровано',
    ]);
    $terminatedEntity = EdrLegalEntity::query()->create([
        'id' => 1005,
        'edrpou' => '55443322',
        'name' => 'Припинена організація',
        'opf' => 'ГРОМАДА',
        'status' => 'припинено',
    ]);

    livewire(ListEdrLegalEntities::class)
        ->filterTable('status', 'зареєстровано')
        ->assertCanSeeTableRecords([$registeredEntity])
        ->assertCanNotSeeTableRecords([$terminatedEntity]);
});

it('does not expose the registry catalog to non-administrators', function (): void {
    $this->actingAs(User::factory()->create());

    livewire(ListEdrLegalEntities::class)
        ->assertForbidden();
});

it('requires confirmation before dispatching the archive import', function (): void {
    Queue::fake([PrepareEdrFileForImport::class]);

    livewire(ListEdrLegalEntities::class)
        ->mountAction('import')
        ->assertMountedActionModalSee([
            'Імпорт юридичних осіб з ЄДР',
        ]);

    Queue::assertNothingPushed();
    $this->assertDatabaseCount('imports', 0);
});

it('dispatches the archive import after confirmation', function (): void {
    Queue::fake([PrepareEdrFileForImport::class]);

    livewire(ListEdrLegalEntities::class)
        ->mountAction('import')
        ->callMountedAction()
        ->assertNotified();

    $this->assertDatabaseCount('imports', 0);

    Queue::assertPushed(
        PrepareEdrFileForImport::class,
        fn (PrepareEdrFileForImport $job): bool => $job->user->is(auth()->user()),
    );
});
