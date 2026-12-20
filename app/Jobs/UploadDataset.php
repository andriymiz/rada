<?php

namespace App\Jobs;

use App\Filament\Exports\BaseExporter;
use App\Services\OpenDataPortal;
use Filament\Actions\Action;
use Filament\Actions\Exports\ContentGenerators\CsvExportContentGenerator;
use Filament\Actions\Exports\Models\Export;
use Filament\Notifications\Notification;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class UploadDataset implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Export $export) {}

    public function handle(OpenDataPortal $portal): void
    {
        $stream = Utils::streamFor((function (): \Generator {
            foreach (app(CsvExportContentGenerator::class)($this->export) as $segment) {
                yield $segment;
            }
        })());

        try {
            /** @var BaseExporter $exporter */
            $exporter = $this->export->getExporter([], []);
            $resource = $exporter->getDatasetResource($this->export);
            $portal->uploadResource($stream, $resource);
            $url = $portal->getResourcePageUrl($resource->dataset->external_id, $resource->external_id);

            Notification::make()
                ->title('Ресурс успішно завантажено')
                ->success()
                ->actions([
                    Action::make('viewPortalResource')
                        ->label('Переглянути на порталі')
                        ->url($url, true),
                ])
                ->sendToDatabase($this->export->user);

            Log::info('Dataset register uploaded to open data portal', [
                'export' => $this->export,
            ]);
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Помилка завантаження набору даних на портал')
                ->danger()
                ->sendToDatabase($this->export->user);

            report($exception);
        } finally {
            $stream->close();
            unset($stream);
        }
    }
}
