<?php

use App\Enums\LawStatus;
use App\Enums\LawType;
use App\Filament\Resources\Laws\Widgets\LawStatsOverview;
use App\Jobs\ImportLaws;
use App\Models\Law;
use App\Models\LawOrganization;
use App\Models\User;
use App\Services\LawCardApiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('imports organizations before laws and maps the first type and issuer', function (): void {
    $user = User::factory()->admin()->create();
    LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Стара назва',
        'short_name' => 'Стара скорочена назва',
        'genitive_name' => 'Верховної Ради України',
    ]);
    $organizations = mb_convert_encoding(
        "1\tВерховна Рада України\t\n",
        'Windows-1251',
        'UTF-8',
    );
    $laws = mb_convert_encoding(
        "42\t1000-IX\tНазва нормативного акта\t5\t2|168\t1:20261222:123\t\t1\t20261223\n",
        'Windows-1251',
        'UTF-8',
    );
    Cache::put(LawStatsOverview::TOTAL_COUNT_CACHE_KEY, 0, now()->addDay());
    Cache::put(LawStatsOverview::IN_FORCE_COUNT_CACHE_KEY, 0, now()->addDay());
    Cache::put(LawStatsOverview::LAW_COUNT_CACHE_KEY, 0, now()->addDay());

    Http::preventStrayRequests();
    Http::fake([
        'https://data.rada.gov.ua/ogd/zak/laws/data/csv/orgname.txt' => Http::response($organizations),
        'https://data.rada.gov.ua/ogd/zak/laws/data/csv/doc.txt' => Http::response($laws),
    ]);

    (new ImportLaws($user))->handle();

    $law = Law::query()->findOrFail(42);

    expect(LawOrganization::query()->findOrFail(1)->name)->toBe('Верховна Рада України')
        ->and(LawOrganization::query()->findOrFail(1)->short_name)->toBe('Верховна Рада України')
        ->and(LawOrganization::query()->findOrFail(1)->genitive_name)->toBe('Верховної Ради України')
        ->and($law->number)->toBe('1000-IX')
        ->and($law->title)->toBe('Назва нормативного акта')
        ->and($law->status)->toBe(LawStatus::InForce)
        ->and($law->type)->toBe(LawType::Resolution)
        ->and($law->adopter_id)->toBe(1)
        ->and($law->adopter_date->toDateString())->toBe('2026-12-22')
        ->and($law->adopter_number)->toBe('123')
        ->and($law->current_edition_date->toDateString())->toBe('2026-12-23')
        ->and(Cache::get(LawStatsOverview::TOTAL_COUNT_CACHE_KEY))->toBeNull()
        ->and(Cache::get(LawStatsOverview::IN_FORCE_COUNT_CACHE_KEY))->toBeNull()
        ->and(Cache::get(LawStatsOverview::LAW_COUNT_CACHE_KEY))->toBeNull();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/orgname.txt')
        && $request->hasHeader('User-Agent', 'OpenData'));
});

it('ignores records whose first type is not selected for import', function (): void {
    $user = User::factory()->admin()->create();
    $organizations = mb_convert_encoding("1\tВерховна Рада України\tВРУ\n", 'Windows-1251', 'UTF-8');
    $laws = mb_convert_encoding(
        "42\t1000-IX\tНесумісний тип\t5\t78\t1:20261222:123\t\t1\t20261223\n".
        "43\t1001-IX\tНевідомий тип\t5\t999\t1:20261222:123\t\t1\t20261223\n",
        'Windows-1251',
        'UTF-8',
    );

    Http::preventStrayRequests();
    Http::fake([
        'https://data.rada.gov.ua/ogd/zak/laws/data/csv/orgname.txt' => Http::response($organizations),
        'https://data.rada.gov.ua/ogd/zak/laws/data/csv/doc.txt' => Http::response($laws),
    ]);

    (new ImportLaws($user))->handle();

    $this->assertDatabaseCount('laws', 0);
    $this->assertDatabaseCount('law_organizations', 1);
});

it('caches API card details for six hours using the required OpenData user agent', function (): void {
    LawOrganization::query()->create([
        'id' => 1,
        'name' => 'Верховна Рада України',
        'short_name' => 'ВРУ',
    ]);
    $law = Law::query()->create([
        'id' => 42,
        'number' => '1000-IX',
        'title' => 'Назва нормативного акта',
        'status' => LawStatus::InForce,
        'type' => LawType::Resolution,
        'adopter_id' => 1,
    ]);
    Cache::forget('law-card-api-details:42');

    Http::preventStrayRequests();
    Http::fake([
        'https://data.rada.gov.ua/laws/card/1000-IX.json' => Http::sequence()
            ->push([
                'dokid' => 42,
                'nreg' => '1000-IX',
                'nazva' => 'Назва нормативного акта',
                'datred' => 20261223,
            ])
            ->push([
                'dokid' => 42,
                'nreg' => '1000-IX',
                'nazva' => 'Оновлена назва',
                'datred' => 20261224,
            ]),
    ]);

    $api = new LawCardApiClient;
    $details = $api->getDetails($law);
    $cachedDetails = $api->getDetails($law);

    expect($details)->toBe([
        'dokid' => 42,
        'nreg' => '1000-IX',
        'nazva' => 'Назва нормативного акта',
        'datred' => 20261223,
    ])->and($cachedDetails)->toBe($details);

    Http::assertSentCount(1);

    $this->travel(7)->hours();

    expect($api->getDetails($law)['nazva'])->toBe('Оновлена назва');

    Http::assertSentCount(2);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('User-Agent', 'OpenData'));
});
