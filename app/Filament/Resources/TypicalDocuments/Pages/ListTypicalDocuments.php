<?php

namespace App\Filament\Resources\TypicalDocuments\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Imports\TypicalDocumentImporter;
use App\Filament\Resources\TypicalDocuments\TypicalDocumentResource;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListTypicalDocuments extends ListRecords
{
    protected static string $resource = TypicalDocumentResource::class;

    public const TYPICAL_DOCUMENTS_REGULATION_URL = 'https://zakon.rada.gov.ua/go/z0571-12';

    protected function getHeaderActions(): array
    {
        return [
            HelpActionGroup::make([
                Action::make('help')
                    ->label('Перелік типових документів')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(self::TYPICAL_DOCUMENTS_REGULATION_URL)
                    ->openUrlInNewTab(),
            ]),
            FunctionsActionGroup::make([
                ImportAction::make()
                    ->label('Імпорт CSV')
                    ->pluralModelLabel('типових документів')
                    ->importer(TypicalDocumentImporter::class),
            ]),
        ];
    }
}
