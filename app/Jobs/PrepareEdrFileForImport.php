<?php

namespace App\Jobs;

use App\Filament\Imports\EdrLegalEntityImporter;
use App\Models\User;
use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

class PrepareEdrFileForImport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    private const ARCHIVE_URL = 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/d40cc921-39bb-44fd-be06-dc02589f45c6/download/uo.zip';

    private const ARCHIVE_PATH = 'edr/uo.zip';

    private const XML_PATH = 'edr/UO.xml';

    public function __construct(public User $user) {}

    public function uniqueId(): string
    {
        return 'edr-uo-file-preparation';
    }

    public function handle(): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('edr');
        $disk->delete(self::ARCHIVE_PATH);

        Log::info('EDR UO archive download started', [
            'url' => self::ARCHIVE_URL,
            'user_id' => $this->user->id,
        ]);

        Http::connectTimeout(30)
            ->timeout(2700)
            ->sink($disk->path(self::ARCHIVE_PATH))
            ->get(self::ARCHIVE_URL)
            ->throw();

        Log::info('EDR UO archive download completed & extraction started', [
            'archive_path' => self::ARCHIVE_PATH,
            'size_bytes' => $disk->size(self::ARCHIVE_PATH),
        ]);

        $xmlEntry = $this->extractXml($disk->path(self::ARCHIVE_PATH));

        Log::info('EDR UO archive extraction completed', [
            'archive_entry' => $xmlEntry,
            'xml_path' => self::XML_PATH,
            'size_bytes' => $disk->size(self::XML_PATH),
        ]);

        $import = Import::query()->create([
            'user_id' => $this->user->id,
            'file_name' => 'UO.xml',
            'file_path' => self::XML_PATH,
            'importer' => EdrLegalEntityImporter::class,
            'total_rows' => 0,
        ]);

        ImportEdrLegalEntities::dispatch($import);

        Log::info('EDR UO XML import job dispatched', [
            'import_id' => $import->id,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $disk = Storage::disk('local');
        $disk->delete(self::ARCHIVE_PATH);
        $disk->delete(self::XML_PATH);

        Log::error('EDR UO archive preparation failed', [
            'archive_path' => self::ARCHIVE_PATH,
            'exception' => $exception,
        ]);

        Notification::make()
            ->title('Не вдалося підготувати файл ЄДР до імпорту')
            ->danger()
            ->sendToDatabase($this->user);
    }

    private function extractXml(string $archivePath): string
    {
        $archive = new ZipArchive;
        $openResult = $archive->open($archivePath);

        if ($openResult !== true) {
            throw new RuntimeException("The downloaded EDR UO archive is invalid (ZIP error {$openResult}).");
        }

        try {
            $entryIndex = $archive->locateName('UO.xml', ZipArchive::FL_NODIR | ZipArchive::FL_NOCASE);

            if ($entryIndex === false) {
                throw new RuntimeException('The EDR UO archive does not contain UO.xml.');
            }

            $xmlEntry = $archive->getNameIndex($entryIndex);

            if ($xmlEntry === false) {
                throw new RuntimeException('The UO.xml file could not be found in the EDR archive.');
            }

            $stream = $archive->getStream($xmlEntry);

            if ($stream === false) {
                throw new RuntimeException('The UO.xml file could not be read from the EDR archive.');
            }

            try {
                if (! Storage::disk('local')->put(self::XML_PATH, $stream)) {
                    throw new RuntimeException('The UO.xml file could not be saved to private storage.');
                }
            } finally {
                fclose($stream);
            }

            return $xmlEntry;
        } finally {
            $archive->close();
        }
    }
}
