<?php

namespace App\Filament\Imports;

use App\Models\EdrLegalEntity;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

class EdrLegalEntityImporter extends Importer
{
    protected static ?string $model = EdrLegalEntity::class;

    public static function getColumns(): array
    {
        return [];
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return 'Успішно імпортовано '
            .Number::format($import->successful_rows)
            .' із '.Number::format($import->total_rows)
            .' записів.';
    }
}
