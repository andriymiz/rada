<?php

namespace App\Filament\Resources\Datasets\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Exports\DatasetExporter;
use App\Filament\Imports\DatasetImporter;
use App\Filament\Resources\Datasets\DatasetResource;
use App\Filament\Resources\Datasets\Widgets\DatasetStatsOverview;
use App\Models\Dataset;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ManageDatasets extends ManageRecords
{
    protected static string $resource = DatasetResource::class;

    public const PUBLICATION_RECOMMENDATIONS_URL = 'https://data.gov.ua/pages/835-rec-index';

    protected function getHeaderWidgets(): array
    {
        return [
            DatasetStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            HelpActionGroup::make([
                Action::make('helpPublicationRecommendations')
                    ->label('Рекомендації')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(self::PUBLICATION_RECOMMENDATIONS_URL)
                    ->openUrlInNewTab(),
            ]),
            FunctionsActionGroup::make([
                ImportAction::make()
                    ->pluralModelLabel('наборів даних')
                    ->importer(DatasetImporter::class),
                ExportAction::make()
                    ->pluralModelLabel('наборів даних')
                    ->exporter(DatasetExporter::class)
                    ->modifyQueryUsing(fn (Builder $query, array $options): Builder => $query
                        ->when($options['upload_to_portal'] ?? false, fn (Builder $query): Builder => $query
                            ->whereNotNull('external_id')
                            ->whereHas('meta')
                        )->with(['meta', 'publisher'])
                        ->reorder()
                        ->orderBy('group_id')
                        ->orderBy('sort')),
                Action::make('website')
                    ->label('Для вебсайту')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->modalHeading('Відкриті дані')
                    ->schema([
                        TextEntry::make('websiteContent')
                            ->label('Перелік наборів даних')
                            ->hiddenLabel()
                            ->state(fn (): string => view('filament.resources.datasets.website-list', [
                                'sections' => Dataset::query()
                                    ->whereNotNull('external_id')
                                    ->with('group')
                                    ->orderBy('sort')
                                    ->get()
                                    ->groupBy(fn (Dataset $dataset): int|string => $dataset->group_id ?? 'ungrouped')
                                    ->sortBy(fn (Collection $datasets): int => $datasets->first()->group_id === null
                                        ? PHP_INT_MAX
                                        : $datasets->first()->group->sort)
                                    ->map(fn (Collection $datasets): array => [
                                        'title' => $datasets->first()->group_id === null
                                            ? 'Інші набори даних'
                                            : $datasets->first()->group->name,
                                        'datasets' => $datasets,
                                    ])
                                    ->values(),
                            ])->render())
                            ->html()
                            ->prose(),
                    ])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрити'),
            ]),
            CreateAction::make(),
        ];
    }
}
