<?php

namespace App\Filament\Exports;

use App\Models\LegalBaseAct;
use Filament\Actions\Exports\ExportColumn;

class LegalBaseActExporter extends BaseExporter
{
    protected static ?string $model = LegalBaseAct::class;

    protected static string $fileName = 'legalBases';

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('title')->label('legalActTitle'),
            ExportColumn::make('number')->label('legalActId'),
            ExportColumn::make('date')
                ->label('legalActDate')
                ->state(fn (LegalBaseAct $record): string => $record->date->toDateString()),
            ExportColumn::make('publication')->label('legalActPublication'),
            ExportColumn::make('type')
                ->label('legalActType')
                ->state(fn (LegalBaseAct $record): string => $record->type->getLabel()),
            ExportColumn::make('adopter_name')->label('legalActAdopterName'),
            ExportColumn::make('adopter_id')->label('legalActAdopterId'),
            ExportColumn::make('status')
                ->label('legalActStatus')
                ->state(fn (LegalBaseAct $record): string => $record->status->getLabel()),
            ExportColumn::make('url')->label('legalActUrl'),
            ExportColumn::make('text')->label('text'),
        ];
    }
}
