<?php

use App\Enums\LawStatus;
use App\Enums\LawType;
use App\Filament\Resources\Laws\Pages\ListLaws;
use App\Filament\Resources\Laws\Widgets\LawStatsOverview;
use App\Jobs\ImportLaws;
use App\Models\Law;
use App\Models\LawOrganization;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

it('lists laws with read-only detail actions and a help link', function (): void {
    $organization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Міністерство аграрної політики та продовольства України',
        'short_name' => 'Мінагрополітики',
    ]);
    $law = Law::query()->create([
        'id' => 42,
        'number' => 'z1601-26',
        'title' => 'Про затвердження Вимог належної дистрибуційної практики ветеринарних лікарських засобів',
        'status' => LawStatus::InForce,
        'type' => LawType::Order,
        'adopter_id' => $organization->getKey(),
        'adopter_date' => '2026-10-09',
        'adopter_number' => '41',
    ]);
    Cache::put(LawStatsOverview::TOTAL_COUNT_CACHE_KEY, 1, now()->addDay());
    Cache::put(LawStatsOverview::IN_FORCE_COUNT_CACHE_KEY, 1, now()->addDay());
    Cache::put(LawStatsOverview::LAW_COUNT_CACHE_KEY, 0, now()->addDay());
    $connection = DB::connection();
    $connection->flushQueryLog();
    $connection->enableQueryLog();

    try {
        livewire(ListLaws::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$law])
            ->assertSeeHtml('href="https://zakon.rada.gov.ua/go/z1601-26"')
            ->assertSeeHtml('target="_blank"')
            ->assertSeeHtml('<em>Мінагрополітики</em>; Наказ від 09.10.2026 № <strong>41</strong>')
            ->assertDontSee('Тип')
            ->assertDontSee('Видавець')
            ->assertActionExists('import')
            ->assertActionExists('help')
            ->assertActionHasUrl('help', 'https://zakon.rada.gov.ua/laws/main')
            ->assertActionDoesNotExist('create')
            ->assertTableActionExists('view', record: $law)
            ->assertTableActionDoesNotExist('edit', record: $law)
            ->assertTableActionDoesNotExist('delete', record: $law)
            ->assertTableColumnStateSet('status', LawStatus::InForce, $law);

        livewire(LawStatsOverview::class)
            ->assertOk()
            ->assertSeeInOrder([
                'Усього документів',
                '1',
                'Чинних документів',
                '1',
                'Законів',
                '0',
            ]);
    } finally {
        $queries = $connection->getQueryLog();
        $connection->disableQueryLog();
    }

    expect(collect($queries)->pluck('query')->contains(
        fn (string $query): bool => str_contains(strtolower($query), 'count(*)')
            && str_contains(strtolower($query), 'laws'),
    ))->toBeFalse();
});

it('shows totals for in-force documents and laws', function (): void {
    $organization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Верховна Рада України',
        'short_name' => 'ВРУ',
    ]);

    foreach ([
        [LawStatus::InForce, LawType::Law],
        [LawStatus::InForce, LawType::Resolution],
        [LawStatus::InForce, LawType::Decree],
        [LawStatus::NoLongerInForce, LawType::Law],
    ] as $index => [$status, $type]) {
        Law::query()->create([
            'id' => 100 + $index,
            'number' => "test-{$index}",
            'title' => 'Тестовий документ',
            'status' => $status,
            'type' => $type,
            'adopter_id' => $organization->getKey(),
        ]);
    }

    LawStatsOverview::clearCachedCounts();

    livewire(LawStatsOverview::class)
        ->assertOk()
        ->assertSeeInOrder([
            'Усього документів',
            '4',
            'Чинних документів',
            '3',
            'Законів',
            '2',
        ]);
});

it('uses the genitive issuer name after the type when available', function (): void {
    $organization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Кабінет Міністрів України',
        'short_name' => 'КМУ',
        'genitive_name' => 'Кабінету Міністрів України <script>alert(1)</script>',
    ]);
    Law::query()->create([
        'id' => 42,
        'number' => '1000-IX',
        'title' => 'Законодавчий акт',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => $organization->getKey(),
        'adopter_date' => '2026-12-19',
        'adopter_number' => '1622',
    ]);

    livewire(ListLaws::class)
        ->assertOk()
        ->assertSeeHtml('<em>Постанова Кабінету Міністрів України &lt;script&gt;alert(1)&lt;/script&gt;</em> від 19.12.2026 № <strong>1622</strong>')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('rejects law organizations without a short name', function (): void {
    expect(fn () => LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Кабінет Міністрів України',
        'short_name' => null,
    ]))->toThrow(QueryException::class);
});

it('escapes the fallback short issuer name and law title in the table', function (): void {
    $organization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Кабінет Міністрів України',
        'short_name' => 'КМУ <script>alert(1)</script>',
    ]);
    Law::query()->create([
        'id' => 42,
        'number' => '1000-IX',
        'title' => 'Закон <img src=x onerror=alert(1)>',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => $organization->getKey(),
    ]);

    livewire(ListLaws::class)
        ->assertOk()
        ->assertSeeHtml('КМУ &lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertSeeHtml('Закон &lt;img src=x onerror=alert(1)&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('filters laws by adopter name in the table search', function (): void {
    $matchingOrganization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Міністерство фінансів України',
        'short_name' => 'Мінфін',
    ]);
    $otherOrganization = LawOrganization::query()->create([
        'id' => 2,
        'name' => 'Верховна Рада України',
        'short_name' => 'ВРУ',
    ]);
    $matchingLaw = Law::query()->create([
        'id' => 42,
        'number' => '1000-IX',
        'title' => 'Законодавчий акт',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => $matchingOrganization->getKey(),
    ]);
    $otherLaw = Law::query()->create([
        'id' => 43,
        'number' => '1001-IX',
        'title' => 'Інший законодавчий акт',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => $otherOrganization->getKey(),
    ]);

    livewire(ListLaws::class)
        ->searchTable('Міністерство фінансів')
        ->assertCanSeeTableRecords([$matchingLaw])
        ->assertCanNotSeeTableRecords([$otherLaw]);
});

it('requires confirmation before dispatching the import', function (): void {
    Queue::fake([ImportLaws::class]);

    livewire(ListLaws::class)
        ->mountAction('import')
        ->assertMountedActionModalSee(['Імпорт законодавства України']);

    Queue::assertNothingPushed();
});

it('dispatches the sequential import after confirmation', function (): void {
    Queue::fake([ImportLaws::class]);

    livewire(ListLaws::class)
        ->mountAction('import')
        ->callMountedAction()
        ->assertNotified();

    Queue::assertPushed(
        ImportLaws::class,
        fn (ImportLaws $job): bool => $job->user->is(auth()->user()),
    );
});

it('loads API details and refreshes them in the view modal', function (): void {
    $organization = LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Верховна Рада України',
        'short_name' => 'ВРУ',
    ]);
    $law = Law::query()->create([
        'id' => 42,
        'number' => '1000-IX',
        'title' => 'Законодавчий акт',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => $organization->getKey(),
    ]);
    Cache::forget('law-card-api-details:42');
    Http::preventStrayRequests();
    Http::fake([
        'https://data.rada.gov.ua/laws/card/1000-IX.json' => Http::sequence()
            ->push([
                'dokid' => 42,
                'nreg' => '1000-IX',
                'nazva' => 'Дані з API',
            ])
            ->push([
                'dokid' => 42,
                'nreg' => '1000-IX',
                'nazva' => 'Оновлені дані з API',
            ]),
    ]);

    $listing = livewire(ListLaws::class)
        ->mountTableAction('view', (string) $law->getKey())
        ->assertMountedActionModalSee([
            'Законодавчий акт',
            'Верховна Рада України',
            'Додаткові відомості з API',
            'Дані з API',
        ])
        ->assertMountedActionModalDontSee('Перегляд');

    Http::assertSentCount(1);

    $listing
        ->mountTableAction('refreshApiDetails', (string) $law->getKey())
        ->callMountedTableAction()
        ->assertNotified();

    Http::assertSentCount(2);

    $this->get('/panel/laws/create')->assertNotFound();
    $this->get("/panel/laws/{$law->getKey()}/edit")->assertNotFound();
});

it('does not expose the law catalog to non-administrators', function (): void {
    $this->actingAs(User::factory()->create());

    livewire(ListLaws::class)->assertForbidden();
});

it('does not expose law details through a separate route', function (): void {
    $this->get('/panel/laws/42')->assertNotFound();
});
