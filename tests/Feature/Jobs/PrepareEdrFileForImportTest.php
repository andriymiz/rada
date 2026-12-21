<?php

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

    $url = PrepareEdrFileForImport::ARCHIVE_URL;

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

    (new PrepareEdrFileForImport($user))->handle();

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
        ->with('EDR UO archive download started', Mockery::on(fn (array $context): bool => $context['url'] === $url));
    Log::shouldHaveReceived('info')
        ->with('EDR UO archive download completed & extraction started', Mockery::on(fn (array $context): bool => $context['archive_path'] === 'edr/uo.zip'
            && $context['size_bytes'] > 0));
    Log::shouldHaveReceived('info')
        ->with('EDR UO archive extraction completed', Mockery::on(fn (array $context): bool => $context['archive_entry'] === 'data/UO.xml'
            && $context['xml_path'] === 'edr/UO.xml'
            && $context['size_bytes'] === strlen($expectedXml)));
});

it('rejects an invalid ZIP without creating an extracted XML file', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    Http::preventStrayRequests();

    $url = PrepareEdrFileForImport::ARCHIVE_URL;
    Http::fake([
        $url => Http::response('not a ZIP archive'),
    ]);

    expect(fn () => (new PrepareEdrFileForImport($user))->handle())
        ->toThrow(RuntimeException::class);

    Storage::disk('local')->assertMissing('edr/UO.xml');
    $this->assertDatabaseCount('imports', 0);
});

it('does not queue duplicate archive preparation jobs', function (): void {
    Queue::fake([PrepareEdrFileForImport::class]);
    $user = User::factory()->create();

    PrepareEdrFileForImport::dispatch($user);
    PrepareEdrFileForImport::dispatch($user);

    Queue::assertPushed(PrepareEdrFileForImport::class, 1);
});
