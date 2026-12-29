<?php

namespace App\Jobs;

use App\Enums\EdrLegalEntityStatus;
use App\Filament\Imports\EdrLegalEntityImporter;
use App\Filament\Resources\EdrLegalEntities\Widgets\EdrLegalEntityStatsOverview;
use App\Models\EdrLegalEntity;
use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleXMLElement;
use Throwable;
use XMLReader;

class ImportEdrLegalEntities implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    private const BATCH_SIZE = 500;

    private const UPDATE_COLUMNS = [
        'name',
        'short_name',
        'edrpou',
        'opf',
        'status',
        'registration',
        'purpose',
        'founders',
        'signers',
        'managing_paper',
    ];

    public function __construct(public Import $import) {}

    public function handle(): void
    {
        $xmlPath = Storage::disk('local')->path($this->import->file_path);

        Log::info('EDR UO XML import started', [
            'import_id' => $this->import->id,
            'xml_path' => $this->import->file_path,
        ]);

        $totalRows = $this->readSubjects($xmlPath);
        $this->import->update(['total_rows' => $totalRows]);

        Log::info('EDR UO XML total rows counted', [
            'import_id' => $this->import->id,
            'total_rows' => $totalRows,
        ]);

        $batch = [];
        $successfulRows = 0;
        $processedRows = 0;
        $this->readSubjects(
            $xmlPath,
            function (XMLReader $reader) use (&$batch, &$successfulRows, &$processedRows, $totalRows): void {
                $processedRows++;

                $subject = simplexml_load_string(
                    $reader->readOuterXML(),
                    SimpleXMLElement::class,
                    LIBXML_NONET,
                );

                if (! $subject instanceof SimpleXMLElement) {
                    throw new RuntimeException('An EDR UO subject could not be parsed.');
                }

                $record = $this->mapSubject($subject);

                if ($record !== null) {
                    $batch[] = $record;
                }

                if ($processedRows % self::BATCH_SIZE === 0) {
                    $this->saveBatch($batch, $processedRows, $totalRows, $successfulRows);
                }
            },
        );

        $this->saveBatch($batch, $processedRows, $totalRows, $successfulRows);
        $this->import->update([
            'processed_rows' => $processedRows,
            'completed_at' => now(),
        ]);
        EdrLegalEntityStatsOverview::clearCachedCounts();

        Log::info('EDR UO XML import completed', [
            'import_id' => $this->import->id,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'successful_rows' => $successfulRows,
        ]);

        Notification::make()
            ->title('Імпорт юридичних осіб завершено')
            ->body(EdrLegalEntityImporter::getCompletedNotificationBody($this->import))
            ->status($successfulRows === $totalRows ? 'success' : 'warning')
            ->sendToDatabase($this->import->user);
    }

    public function failed(?Throwable $exception): void
    {
        EdrLegalEntityStatsOverview::clearCachedCounts();
        $this->import->update(['completed_at' => now()]);

        Log::error('EDR UO XML import failed', [
            'import_id' => $this->import->id,
            'exception' => $exception,
        ]);

        Notification::make()
            ->title('Не вдалося імпортувати юридичних осіб з ЄДР')
            ->danger()
            ->sendToDatabase($this->import->user);
    }

    /**
     * @param  (callable(XMLReader): void)|null  $callback
     */
    private function readSubjects(string $xmlPath, ?callable $callback = null): int
    {
        $previousInternalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $reader = new XMLReader;

        try {
            if (! $reader->open($xmlPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new RuntimeException('The EDR UO XML file could not be opened.');
            }

            $count = 0;

            while ($reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'SUBJECT') {
                    continue;
                }

                if ($callback !== null) {
                    $callback($reader);
                }
                $count++;
            }

            $errors = libxml_get_errors();

            if ($errors !== []) {
                $error = $errors[0];

                throw new RuntimeException("Invalid EDR UO XML at line {$error->line}: ".trim($error->message));
            }

            return $count;
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previousInternalErrors);
        }
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     short_name: string|null,
     *     edrpou: string,
     *     opf: string,
     *     status: int,
     *     registration: string|null,
     *     purpose: string|null,
     *     founders: string|null,
     *     signers: string|null,
     *     managing_paper: string|null
     * }|null
     */
    private function mapSubject(SimpleXMLElement $subject): ?array
    {
        $record = $this->getValue($subject, 'RECORD');
        $id = $record === null
            ? false
            : filter_var($record, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = $this->getValue($subject, 'NAME');
        $edrpou = $this->getValue($subject, 'EDRPOU');
        $opf = $this->getValue($subject, 'OPF');
        $status = $this->getValue($subject, 'STAN');
        $entityStatus = $status === null ? null : EdrLegalEntityStatus::tryFromLabel($status);

        if (
            $id === false
            || $name === null
            || $edrpou === null
            || preg_match('/^\d{8}$/D', $edrpou) !== 1
            || $opf === null
            || $entityStatus === null
        ) {
            return null;
        }

        $founders = $this->getValues($subject, 'FOUNDERS', 'FOUNDER');
        $signers = $this->getValues($subject, 'SIGNERS', 'SIGNER');

        return [
            'id' => $id,
            'name' => $name,
            'short_name' => $this->getValue($subject, 'SHORT_NAME'),
            'edrpou' => $edrpou,
            'opf' => $opf,
            'status' => $entityStatus->value,
            'registration' => $this->getValue($subject, 'REGISTRATION'),
            'purpose' => $this->getValue($subject, 'PURPOSE'),
            'founders' => $founders === null ? null : json_encode($founders, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'signers' => $signers === null ? null : json_encode($signers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'managing_paper' => $this->getValue($subject, 'MANAGING_PAPER'),
        ];
    }

    private function getValue(SimpleXMLElement $subject, string $tag): ?string
    {
        $value = trim((string) $subject->{$tag});

        return $value === '' ? null : $value;
    }

    /**
     * @return array<int, string>|null
     */
    private function getValues(SimpleXMLElement $subject, string $parentTag, string $tag): ?array
    {
        if (! isset($subject->{$parentTag}->{$tag})) {
            return null;
        }

        $values = [];

        foreach ($subject->{$parentTag}->{$tag} as $item) {
            $value = trim((string) $item);

            if ($value !== '') {
                $values[] = $value;
            }
        }

        return $values === [] ? null : $values;
    }

    /**
     * @param  array<int, array<string, int|string|null>>  $batch
     */
    private function saveBatch(array &$batch, int $processedRows, int $totalRows, int &$successfulRows): void
    {
        if ($batch !== []) {
            EdrLegalEntity::query()->upsert($batch, ['id'], self::UPDATE_COLUMNS);
            $successfulRows += count($batch);
            $batch = [];
        }

        $this->import->update([
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'successful_rows' => $successfulRows,
        ]);
    }
}
