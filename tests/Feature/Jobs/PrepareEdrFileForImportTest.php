<?php

use App\Jobs\PrepareEdrFileForImport;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use ZipArchive;

it('downloads the archive to private storage and extracts UO.xml', function (): void {
    Storage::fake('local');
    Http::preventStrayRequests();

    $url = 'http://test1.andriyweb.dev/uo.zip';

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

    (new PrepareEdrFileForImport)->handle();

    Storage::disk('local')->assertExists('edr/uo.zip');
    Storage::disk('local')->assertExists('edr/UO.xml');
    expect(Storage::disk('local')->get('edr/UO.xml'))->toBe($expectedXml);

    Http::assertSent(fn (Request $request): bool => $request->url() === $url);

    Log::shouldHaveReceived('info')
        ->with('EDR UO archive download started', Mockery::on(fn (array $context): bool => $context['url'] === $url));
    Log::shouldHaveReceived('info')
        ->with('EDR UO archive download completed', Mockery::on(fn (array $context): bool => $context['archive_path'] === 'edr/uo.zip'
            && $context['size_bytes'] > 0));
    Log::shouldHaveReceived('info')
        ->with('EDR UO archive extraction completed', Mockery::on(fn (array $context): bool => $context['archive_entry'] === 'data/UO.xml'
            && $context['xml_path'] === 'edr/UO.xml'
            && $context['size_bytes'] === strlen($expectedXml)));
});

it('rejects an invalid ZIP without creating an extracted XML file', function (): void {
    Storage::fake('local');
    Http::preventStrayRequests();

    $url = 'http://test1.andriyweb.dev/uo.zip';
    Http::fake([
        $url => Http::response('not a ZIP archive'),
    ]);

    expect(fn () => (new PrepareEdrFileForImport)->handle())
        ->toThrow(RuntimeException::class);

    Storage::disk('local')->assertMissing('edr/UO.xml');
});
