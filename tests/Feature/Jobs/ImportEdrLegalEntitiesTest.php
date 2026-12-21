<?php

use App\Filament\Imports\EdrLegalEntityImporter;
use App\Jobs\ImportEdrLegalEntities;
use App\Models\EdrLegalEntity;
use App\Models\User;
use Filament\Actions\Imports\Models\Import as FilamentImport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;

it('upserts valid Windows-1251 subjects and tracks skipped records', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $import = FilamentImport::query()->create([
        'user_id' => $user->id,
        'file_name' => 'UO.xml',
        'file_path' => 'edr/UO.xml',
        'importer' => EdrLegalEntityImporter::class,
        'total_rows' => 0,
    ]);

    EdrLegalEntity::query()->create([
        'id' => 77933,
        'name' => 'Стара назва',
        'edrpou' => '32983105',
        'opf' => 'СТАРА ФОРМА',
        'status' => 'припинено',
    ]);

    $xml = <<<'XML'
<?xml version="1.0" encoding="windows-1251"?>
<DATA>
    <SUBJECT>
        <RECORD>77933</RECORD>
        <NAME>Нова назва</NAME>
        <SHORT_NAME>Нова коротка назва</SHORT_NAME>
        <OPF>ТОВАРИСТВО З ОБМЕЖЕНОЮ ВІДПОВІДАЛЬНІСТЮ</OPF>
        <EDRPOU>00329831</EDRPOU>
        <STAN>зареєстровано</STAN>
        <PURPOSE>Мета діяльності</PURPOSE>
        <FOUNDERS><FOUNDER>Засновник</FOUNDER></FOUNDERS>
        <SIGNERS><SIGNER>Підписант</SIGNER></SIGNERS>
        <REGISTRATION>11.08.2004; 11.08.2004; 10701020000000758</REGISTRATION>
        <MANAGING_PAPER>Статутний документ</MANAGING_PAPER>
    </SUBJECT>
    <SUBJECT>
        <RECORD>77934</RECORD>
        <NAME>Неповний запис</NAME>
        <OPF>ТОВ</OPF>
        <EDRPOU>12345678</EDRPOU>
    </SUBJECT>
</DATA>
XML;

    $encodedXml = iconv('UTF-8', 'Windows-1251', $xml);
    if ($encodedXml === false) {
        throw new RuntimeException('Unable to encode the XML test fixture.');
    }

    Storage::disk('local')->put('edr/UO.xml', $encodedXml);
    Cache::put(EdrLegalEntity::TOTAL_COUNT_CACHE_KEY, 999, now()->addHour());
    Log::spy();

    (new ImportEdrLegalEntities($import))->handle();

    $entity = EdrLegalEntity::query()->findOrFail(77933);
    $import->refresh();

    expect($entity->name)->toBe('Нова назва')
        ->and($entity->edrpou)->toBe('00329831')
        ->and($entity->founders)->toBe(['Засновник'])
        ->and($entity->signers)->toBe(['Підписант'])
        ->and($entity->managing_paper)->toBe('Статутний документ')
        ->and(EdrLegalEntity::query()->count())->toBe(1)
        ->and($import->total_rows)->toBe(2)
        ->and($import->processed_rows)->toBe(2)
        ->and($import->successful_rows)->toBe(1)
        ->and($import->completed_at)->not->toBeNull();
    expect(Cache::get(EdrLegalEntity::TOTAL_COUNT_CACHE_KEY))->toBeNull();

    $notification = $user->notifications()->firstOrFail();
    expect($notification->data['title'])->toBe('Імпорт юридичних осіб завершено')
        ->and($notification->data['body'])->toBe('Успішно імпортовано 1 із 2 записів.');

    Log::shouldHaveReceived('info')
        ->with('EDR UO XML import started', Mockery::on(fn (array $context): bool => $context['import_id'] === $import->id));
    Log::shouldHaveReceived('info')
        ->with('EDR UO XML import completed', Mockery::on(fn (array $context): bool => $context['processed_rows'] === 2
            && $context['successful_rows'] === 1));
});

it('upserts records in batches and stores final import counts', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $import = FilamentImport::query()->create([
        'user_id' => $user->id,
        'file_name' => 'UO.xml',
        'file_path' => 'edr/UO.xml',
        'importer' => EdrLegalEntityImporter::class,
        'total_rows' => 0,
    ]);

    $subjects = '';

    for ($index = 1; $index <= 501; $index++) {
        $id = 100000 + $index;
        $edrpou = str_pad((string) $index, 8, '0', STR_PAD_LEFT);
        $subjects .= "<SUBJECT><RECORD>{$id}</RECORD><NAME>Організація {$index}</NAME><OPF>ТОВ</OPF><EDRPOU>{$edrpou}</EDRPOU><STAN>зареєстровано</STAN></SUBJECT>";
    }

    Storage::disk('local')->put(
        'edr/UO.xml',
        "<?xml version=\"1.0\" encoding=\"UTF-8\"?><DATA>{$subjects}</DATA>",
    );

    (new ImportEdrLegalEntities($import))->handle();

    expect(EdrLegalEntity::query()->count())->toBe(501)
        ->and($import->fresh()->total_rows)->toBe(501)
        ->and($import->fresh()->processed_rows)->toBe(501)
        ->and($import->fresh()->successful_rows)->toBe(501);
});

it('clears the cached legal entity total when an import fails', function (): void {
    $user = User::factory()->create();
    $import = FilamentImport::query()->create([
        'user_id' => $user->id,
        'file_name' => 'UO.xml',
        'file_path' => 'edr/UO.xml',
        'importer' => EdrLegalEntityImporter::class,
        'total_rows' => 0,
    ]);

    Cache::put(EdrLegalEntity::TOTAL_COUNT_CACHE_KEY, 999, now()->addHour());

    (new ImportEdrLegalEntities($import))->failed(new RuntimeException('Import failed.'));

    expect(Cache::get(EdrLegalEntity::TOTAL_COUNT_CACHE_KEY))->toBeNull();
});
