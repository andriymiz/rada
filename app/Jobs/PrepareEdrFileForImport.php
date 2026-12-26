<?php

namespace App\Jobs;

use App\Enums\EdrFileType;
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
use Throwable;
use ZipArchive;

class PrepareEdrFileForImport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 7200;

    public int $uniqueFor = 10860;

    public function __construct(public User $user, public EdrFileType $fileType) {}

    public function uniqueId(): string
    {
        return 'edr-file-preparation';
    }

    public function handle(): void
    {
        $disk = Storage::disk('local');
        $archivePath = $this->fileType->archivePath();
        $xmlPath = $this->fileType->xmlPath();

        $disk->makeDirectory('edr');
        $disk->delete($archivePath);

        Log::info('EDR archive download started', [
            'file_type' => $this->fileType->value,
            'url' => $this->fileType->archiveUrl(),
            'user_id' => $this->user->id,
        ]);

        Http::connectTimeout(30)
            ->timeout(6900)
            ->sink($disk->path($archivePath))
            ->get($this->fileType->archiveUrl())
            ->throw();

        Log::info('EDR archive download completed & extraction started', [
            'file_type' => $this->fileType->value,
            'archive_path' => $archivePath,
            'size_bytes' => $disk->size($archivePath),
        ]);

        $xmlEntry = $this->extractXml($disk->path($archivePath));

        Log::info('EDR archive extraction completed', [
            'file_type' => $this->fileType->value,
            'archive_entry' => $xmlEntry,
            'xml_path' => $xmlPath,
            'size_bytes' => $disk->size($xmlPath),
        ]);

        if ($this->fileType !== EdrFileType::LegalEntities) {
            return;
        }

        $import = Import::query()->create([
            'user_id' => $this->user->id,
            'file_name' => $this->fileType->xmlFileName(),
            'file_path' => $xmlPath,
            'importer' => EdrLegalEntityImporter::class,
            'total_rows' => 0,
        ]);

        ImportEdrLegalEntities::dispatch($import);
    }

    public function failed(?Throwable $exception): void
    {
        $disk = Storage::disk('local');
        $archivePath = $this->fileType->archivePath();
        $xmlPath = $this->fileType->xmlPath();
        $disk->delete($archivePath);
        $disk->delete($xmlPath);

        Log::error('EDR archive preparation failed', [
            'file_type' => $this->fileType->value,
            'archive_path' => $archivePath,
            'exception' => $exception,
        ]);

        Notification::make()
            ->title('Не вдалося завантажити файл з ЄДР')
            ->danger()
            ->sendToDatabase($this->user);
    }

    private function extractXml(string $archivePath): string
    {
        $archive = new ZipArchive;
        $archive->open($archivePath);
        $xmlPath = $this->fileType->xmlPath();

        try {
            $xmlFileName = $this->fileType->xmlFileName();
            $entryIndex = $archive->locateName($xmlFileName, ZipArchive::FL_NODIR | ZipArchive::FL_NOCASE);
            $xmlEntry = $archive->getNameIndex($entryIndex === false ? -1 : $entryIndex);
            $stream = $archive->getStream($xmlEntry === false ? '' : $xmlEntry);

            try {
                Storage::disk('local')->put($xmlPath, $stream === false ? '' : $stream);
            } finally {
                if ($stream !== false) {
                    fclose($stream);
                }
            }

            return $xmlEntry === false ? '' : $xmlEntry;
        } finally {
            $archive->close();
        }
    }
}
