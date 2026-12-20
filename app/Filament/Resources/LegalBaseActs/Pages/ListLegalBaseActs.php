<?php

namespace App\Filament\Resources\LegalBaseActs\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Exports\LegalBaseActExporter;
use App\Filament\Imports\LegalBaseActImporter;
use App\Filament\Resources\LegalBaseActs\LegalBaseActResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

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
            ]),
            CreateAction::make(),
        ];
    }
}
