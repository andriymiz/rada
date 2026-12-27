<?php

namespace App\Filament\Resources\Laws;

use App\Filament\Resources\Laws\Pages\ListLaws;
use App\Filament\Resources\Laws\Schemas\LawInfolist;
use App\Filament\Resources\Laws\Tables\LawsTable;
use App\Models\Law;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LawResource extends Resource
{
    protected static ?string $model = Law::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Довідники';

    protected static ?string $navigationLabel = 'Законодавство';

    protected static ?string $modelLabel = 'документ законодавства';

    protected static ?string $pluralModelLabel = 'Законодавство';

    protected static ?string $recordTitleAttribute = 'title';

    public static function infolist(Schema $schema): Schema
    {
        return LawInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LawsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLaws::route('/'),
        ];
    }
}
