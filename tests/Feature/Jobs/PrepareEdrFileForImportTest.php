<?php

use App\Enums\EdrFileType;
use App\Filament\Imports\EdrLegalEntityImporter;
use App\Jobs\ImportEdrLegalEntities;
use App\Jobs\PrepareEdrFileForImport;
use App\Models\User;
use Filament\Actions\Imports\Models\Import as FilamentImport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use ZipArchive;

it('downloads the archive to private storage and extracts UO.xml', function (): void {
    Storage::fake('local');
    $staleArchive = 'stale archive contents';
    Storage::disk('local')->put('edr/uo.zip', $staleArchive);
    $user = User::factory()->create();
    Queue::fake([ImportEdrLegalEntities::class]);
    Http::preventStrayRequests();

    $url = 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/d40cc921-39bb-44fd-be06-dc02589f45c6/download/uo.zip';

    $fixturePath = tempnam(sys_get_temp_dir(), 'edr-uo-');
    if ($fixturePath === false) {
        throw new RuntimeException('Unable to create the ZIP test fixture.');
    }

    $archive = new ZipArchive;
    if ($archive->open($fixturePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to open the ZIP test fixture.');
    }

    $expectedXml = '<UO><SUBJECT>Тестова організація</SUBJECT></UO>';
    $archive->addFromString('data/UO.xml', $expectedXml);
    $archive->close();

    $archiveContents = file_get_contents($fixturePath);
    unlink($fixturePath);

    Http::fake([
        $url => Http::response($archiveContents),
    ]);

    Log::spy();

    (new PrepareEdrFileForImport($user, EdrFileType::LegalEntities))->handle();

    Storage::disk('local')->assertExists('edr/uo.zip');
    Storage::disk('local')->assertMissing('edr/uo.zip.part');
    expect(Storage::disk('local')->get('edr/uo.zip'))->toBe($archiveContents);
    Storage::disk('local')->assertExists('edr/UO.xml');
    expect(Storage::disk('local')->get('edr/UO.xml'))->toBe($expectedXml);

    Http::assertSent(fn (Request $request): bool => $request->url() === $url);
    $import = FilamentImport::query()->firstOrFail();
    $this->assertDatabaseHas('imports', [
        'id' => $import->id,
        'user_id' => $user->id,
        'file_name' => 'UO.xml',
        'file_path' => 'edr/UO.xml',
        'importer' => EdrLegalEntityImporter::class,
        'total_rows' => 0,
    ]);

    Queue::assertPushed(
        ImportEdrLegalEntities::class,
        fn (ImportEdrLegalEntities $job): bool => $job->import->is($import),
    );

    Log::shouldHaveReceived('info')
        ->with('EDR archive download started', Mockery::on(fn (array $context): bool => $context['url'] === $url
            && $context['file_type'] === 'UO'));
    Log::shouldHaveReceived('info')
        ->with('EDR archive download completed & extraction started', Mockery::on(fn (array $context): bool => $context['archive_path'] === 'edr/uo.zip'
            && $context['size_bytes'] > 0));
    Log::shouldHaveReceived('info')
        ->with('EDR archive extraction completed', Mockery::on(fn (array $context): bool => $context['archive_entry'] === 'data/UO.xml'
            && $context['xml_path'] === 'edr/UO.xml'
            && $context['size_bytes'] === strlen($expectedXml)));
});

it('downloads and extracts FOP and branch archives without starting XML imports', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    Queue::fake([ImportEdrLegalEntities::class]);
    Http::preventStrayRequests();

    $archives = [
        [
            'file_type' => EdrFileType::IndividualEntrepreneurs,
            'archive_url' => 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/c262938f-cce7-4489-a805-2fd7c5a44e0b/download/fop.zip',
            'archive_path' => 'edr/fop.zip',
            'xml_name' => 'FOP.xml',
            'xml_path' => 'edr/FOP.xml',
        ],
        [
            'file_type' => EdrFileType::LegalEntityBranches,
            'archive_url' => 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/2b7eeee3-6c29-4ba8-8c35-1618974830eb/download/fsu.zip',
            'archive_path' => 'edr/fsu.zip',
            'xml_name' => 'FSU.xml',
            'xml_path' => 'edr/FSU.xml',
        ],
    ];

    $archiveContents = [];

    foreach ($archives as $archive) {
        $fixturePath = tempnam(sys_get_temp_dir(), 'edr-archive-');

        if ($fixturePath === false) {
            throw new RuntimeException('Unable to create the ZIP test fixture.');
        }

        try {
            $zip = new ZipArchive;

            if ($zip->open($fixturePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the ZIP test fixture.');
            }

            $zip->addFromString("data/{$archive['xml_name']}", '<DATA/>');
            $zip->close();

            $contents = file_get_contents($fixturePath);

            if ($contents === false) {
                throw new RuntimeException('Unable to read the ZIP test fixture.');
            }

            $archiveContents[$archive['archive_url']] = Http::response($contents);
        } finally {
            unlink($fixturePath);
        }
    }

    Http::fake($archiveContents);

    foreach ($archives as $archive) {
        (new PrepareEdrFileForImport($user, $archive['file_type']))->handle();

        Storage::disk('local')->assertExists($archive['archive_path']);
        Storage::disk('local')->assertExists($archive['xml_path']);
        expect(Storage::disk('local')->get($archive['xml_path']))->toBe('<DATA/>');
        Http::assertSent(fn (Request $request): bool => $request->url() === $archive['archive_url']);
    }

    Queue::assertNotPushed(ImportEdrLegalEntities::class);
    $this->assertDatabaseCount('imports', 0);
});

it('rejects an invalid ZIP without creating an extracted XML file', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    Http::preventStrayRequests();

    $url = EdrFileType::LegalEntities->archiveUrl();
    Http::fake([
        $url => Http::response('not a ZIP archive'),
    ]);

    expect(fn () => (new PrepareEdrFileForImport($user, EdrFileType::LegalEntities))->handle())
        ->toThrow(ValueError::class);

    Storage::disk('local')->assertMissing('edr/UO.xml');
    $this->assertDatabaseCount('imports', 0);
});

it('keeps the queue reservation longer than the two-hour archive preparation timeout', function (): void {
    $job = new PrepareEdrFileForImport(User::factory()->make(), EdrFileType::LegalEntities);

    expect($job->timeout)->toBe(7200)
        ->and(config('queue.connections.database.retry_after'))->toBeGreaterThan($job->timeout);
});
