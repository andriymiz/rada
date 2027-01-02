<?php

namespace App\Filament\Resources\TypicalDocuments;

use App\Filament\Resources\TypicalDocuments\Pages\ListTypicalDocuments;
use App\Filament\Resources\TypicalDocuments\Tables\TypicalDocumentsTable;
use App\Models\TypicalDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TypicalDocumentResource extends Resource
{
    protected static ?string $model = TypicalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Довідники';

    protected static ?string $navigationLabel = 'Типові документи';

    protected static ?string $modelLabel = 'типовий документ';

    protected static ?string $pluralModelLabel = 'Типові документи';

    protected static ?string $recordTitleAttribute = 'description';

    public static function table(Table $table): Table
    {
        return TypicalDocumentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTypicalDocuments::route('/'),
        ];
    }
}
