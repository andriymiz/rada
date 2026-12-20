<?php

namespace App\Filament\Resources\LegalBaseActs\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Exports\LegalBaseActExporter;
use App\Filament\Imports\LegalBaseActImporter;
use App\Filament\Resources\LegalBaseActs\LegalBaseActResource;
use App\Models\LegalBaseAct;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class ListLegalBaseActs extends ListRecords
{
    protected static string $resource = LegalBaseActResource::class;

    public const ZAKON_RADA_URL = 'https://zakon.rada.gov.ua/laws/main';

    protected function getHeaderActions(): array
    {
        return [
            HelpActionGroup::make([
                Action::make('help')
                    ->label('Законодавство')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(self::ZAKON_RADA_URL)
                    ->openUrlInNewTab(),
            ]),
            FunctionsActionGroup::make([
                ImportAction::make()
                    ->pluralModelLabel('нормативно-правових актів')
                    ->importer(LegalBaseActImporter::class),
                ExportAction::make()
                    ->pluralModelLabel('нормативно-правових актів')
                    ->exporter(LegalBaseActExporter::class),
                Action::make('website')
                    ->label('Для вебсайту')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->modalHeading('Правова база діяльності міської ради')
                    ->schema([
                        TextEntry::make('websiteContent')
                            ->label('Перелік актів')
                            ->hiddenLabel()
                            ->state(fn (): string => view('filament.resources.legal-base-acts.website-list', [
                                'sections' => LegalBaseAct::query()
                                    ->with('group')
                                    ->orderBy('order')
                                    ->get()
                                    ->groupBy(fn (LegalBaseAct $act): int|string => $act->group_id ?? 'ungrouped')
                                    ->sortBy(fn (Collection $acts): int => $acts->first()->group_id === null
                                        ? PHP_INT_MAX
                                        : $acts->first()->group->order)
                                    ->map(fn (Collection $acts): array => [
                                        'title' => $acts->first()->group_id === null
                                            ? 'Інші нормативно-правові акти'
                                            : $acts->first()->group->title,
                                        'acts' => $acts,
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
