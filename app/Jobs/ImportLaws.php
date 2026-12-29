<?php

namespace App\Jobs;

use App\Enums\LawStatus;
use App\Enums\LawType;
use App\Filament\Resources\Laws\Widgets\LawStatsOverview;
use App\Models\Law;
use App\Models\LawOrganization;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImportLaws implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 7200;

    public int $uniqueFor = 10860;

    private const BATCH_SIZE = 80;

    private const ORGANIZATIONS_URL = 'https://data.rada.gov.ua/ogd/zak/laws/data/csv/orgname.txt';

    private const LAWS_URL = 'https://data.rada.gov.ua/ogd/zak/laws/data/csv/doc.txt';

    public function __construct(public User $user) {}

    public function uniqueId(): string
    {
        return 'law-data-import';
    }

    public function handle(): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('laws');

        $organizationsPath = $disk->path('laws/orgname.txt');
        $lawsPath = $disk->path('laws/doc.txt');

        Log::info('Law data import started', ['user_id' => $this->user->getKey()]);

        $this->download(self::ORGANIZATIONS_URL, $organizationsPath);
        $organizationCount = $this->importOrganizations($organizationsPath);

        $this->download(self::LAWS_URL, $lawsPath);
        $lawCount = $this->importLaws($lawsPath);

        LawStatsOverview::clearCachedCounts();

        Log::info('Law data import completed', [
            'user_id' => $this->user->getKey(),
            'organizations' => $organizationCount,
            'laws' => $lawCount,
        ]);

        Notification::make()
            ->title('Імпорт законодавства завершено')
            ->body('Організацій: '.number_format($organizationCount, thousands_separator: ' ').'; документів: '.number_format($lawCount, thousands_separator: ' ').'.')
            ->success()
            ->sendToDatabase($this->user);
    }

    public function failed(?Throwable $exception): void
    {
        LawStatsOverview::clearCachedCounts();

        Log::error('Law data import failed', [
            'user_id' => $this->user->getKey(),
            'exception' => $exception,
        ]);

        Notification::make()
            ->title('Не вдалося імпортувати законодавство')
            ->body('Перевірте журнал застосунку для відомостей про помилку.')
            ->danger()
            ->sendToDatabase($this->user);
    }

    private function download(string $url, string $path): void
    {
        Http::withUserAgent('OpenData')
            ->connectTimeout(30)
            ->timeout($this->timeout - 60)
            ->sink($path)
            ->get($url)
            ->throw();
    }

    private function importOrganizations(string $path): int
    {
        $batch = [];
        $count = $this->readRows($path, function (array $row, int $line) use (&$batch): void {
            $row = $this->decodeRow($row, 3, $line, 'довідник організацій');
            $id = $this->parseInteger($row[0], $line, 'ідентифікатор організації', allowZero: false);

            if (blank($row[1])) {
                throw new RuntimeException("Порожня назва організації у рядку {$line}.");
            }

            $now = now();
            $batch[] = [
                'id' => $id,
                'name' => $row[1],
                'short_name' => filled($row[2]) ? $row[2] : $row[1],
                'edrpou' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= self::BATCH_SIZE) {
                $this->saveOrganizationBatch($batch);
            }
        });

        $this->saveOrganizationBatch($batch);

        return $count;
    }

    private function importLaws(string $path): int
    {
        $organizationIds = array_fill_keys(LawOrganization::query()->pluck('id')->all(), true);
        $batch = [];
        $importedCount = 0;
        $this->readRows($path, function (array $row, int $line) use (&$batch, &$importedCount, $organizationIds): void {
            $row = $this->decodeRow($row, 9, $line, 'документи');
            $law = $this->mapLaw($row, $line, $organizationIds);

            if ($law !== null) {
                $batch[] = $law;
                $importedCount++;

                if (count($batch) >= self::BATCH_SIZE) {
                    $this->saveLawBatch($batch);
                }
            }
        });

        $this->saveLawBatch($batch);

        return $importedCount;
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<int, true>  $organizationIds
     * @return array<string, int|string|null>|null
     */
    private function mapLaw(array $row, int $line, array $organizationIds): ?array
    {
        $firstType = explode('|', (string) $row[4])[0];
        $typeCode = filter_var($firstType, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $type = $typeCode === false ? null : LawType::tryFrom($typeCode);

        if ($type === null) {
            return null;
        }

        $id = $this->parseInteger($row[0], $line, 'dokid', allowZero: false);
        $number = $row[1];

        if (blank($number)) {
            throw new RuntimeException("Порожній системний номер документа у рядку {$line}.");
        }

        $statusCode = $this->parseInteger($row[3], $line, 'status', allowZero: true);
        $status = LawStatus::tryFrom($statusCode);

        if ($status === null) {
            throw new RuntimeException("Невідомий код стану {$statusCode} у рядку {$line}.");
        }

        $issuer = explode(':', (string) $row[5]);
        $adopterId = $this->parseInteger(explode('|', $issuer[0])[0], $line, 'перший видавець', allowZero: false);

        if (! isset($organizationIds[$adopterId])) {
            throw new RuntimeException("Організацію {$adopterId} не знайдено для документа {$id} у рядку {$line}.");
        }

        $adopterDateValue = explode('|', $issuer[1] ?? '')[0];
        $adopterNumber = explode('|', $issuer[2] ?? '')[0];

        return [
            'id' => $id,
            'number' => $number,
            'title' => $row[2] ?? '',
            'status' => $status->value,
            'type' => $type->value,
            'adopter_id' => $adopterId,
            'adopter_date' => $this->parseDate($adopterDateValue, $line, 'дата видавця'),
            'adopter_number' => filled($adopterNumber) ? $adopterNumber : null,
            'current_edition_date' => $this->parseDate($row[8] ?? '', $line, 'дата поточної редакції'),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @param  array<int, string|null>  $row
     * @return array<int, string>
     */
    private function decodeRow(array $row, int $expectedFields, int $line, string $source): array
    {
        if (count($row) !== $expectedFields) {
            throw new RuntimeException("Некоректна кількість полів у {$source}, рядок {$line}: очікується {$expectedFields}, отримано ".count($row).'.');
        }

        return array_map(
            static fn (?string $value): string => $value === null
                ? ''
                : mb_convert_encoding($value, 'UTF-8', 'Windows-1251'),
            $row,
        );
    }

    /**
     * @param  callable(array<int, string|null>, int): void  $callback
     */
    private function readRows(string $path, callable $callback): int
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Не вдалося відкрити файл імпорту: {$path}");
        }

        try {
            $line = 0;

            while (($row = fgetcsv($handle, null, "\t", '"', '')) !== false) {
                $line++;
                $callback($row, $line);
            }

            return $line;
        } finally {
            fclose($handle);
        }
    }

    private function parseInteger(string $value, int $line, string $field, bool $allowZero): int
    {
        $pattern = $allowZero ? '/^(0|[1-9]\d*)$/D' : '/^[1-9]\d*$/D';

        if (preg_match($pattern, $value) !== 1) {
            throw new RuntimeException("Некоректне ціле значення поля {$field} у рядку {$line}.");
        }

        return (int) $value;
    }

    private function parseDate(string $value, int $line, string $field): ?string
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{8}$/D', $value) !== 1) {
            throw new RuntimeException("Некоректний формат дати поля {$field} у рядку {$line}.");
        }

        $date = Carbon::createFromFormat('!Ymd', $value);

        if ($date === null || $date->format('Ymd') !== $value) {
            throw new RuntimeException("Некоректна дата поля {$field} у рядку {$line}.");
        }

        return $date->toDateString();
    }

    /**
     * @param  array<int, array<string, int|string|null>>  $batch
     */
    private function saveOrganizationBatch(array &$batch): void
    {
        if ($batch === []) {
            return;
        }

        DB::transaction(function () use (&$batch): void {
            LawOrganization::query()->upsert($batch, ['id'], ['name', 'short_name', 'edrpou', 'updated_at']);
        });

        $batch = [];
    }

    /**
     * @param  array<int, array<string, int|string|null>>  $batch
     */
    private function saveLawBatch(array &$batch): void
    {
        if ($batch === []) {
            return;
        }

        DB::transaction(function () use (&$batch): void {
            Law::query()->upsert($batch, ['id'], [
                'number',
                'title',
                'status',
                'type',
                'adopter_id',
                'adopter_date',
                'adopter_number',
                'current_edition_date',
                'updated_at',
            ]);
        });

        $batch = [];
    }
}
