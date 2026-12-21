<?php

namespace App\Filament\Resources\TerritorialUnits;

use App\Filament\Resources\TerritorialUnits\Pages\ListTerritorialUnits;
use App\Filament\Resources\TerritorialUnits\Tables\TerritorialUnitsTable;
use App\Models\TerritorialUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TerritorialUnitResource extends Resource
{
    protected static ?string $model = TerritorialUnit::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Довідники';

    protected static ?string $modelLabel = 'територіальна одиниця';

    protected static ?string $pluralModelLabel = 'КАТОТТГ';

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return TerritorialUnitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerritorialUnits::route('/'),
        ];
    }
}
