<?php

namespace App\Filament\Resources\EdrLegalEntities;

use App\Filament\Resources\EdrLegalEntities\Pages\ListEdrLegalEntities;
use App\Filament\Resources\EdrLegalEntities\Schemas\EdrLegalEntityInfolist;
use App\Filament\Resources\EdrLegalEntities\Tables\EdrLegalEntitiesTable;
use App\Models\EdrLegalEntity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EdrLegalEntityResource extends Resource
{
    protected static ?string $model = EdrLegalEntity::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Довідники';

    protected static ?string $navigationLabel = 'Юридичні особи';

    protected static ?string $modelLabel = 'юридична особа';

    protected static ?string $pluralModelLabel = 'Юридичні особи';

    protected static ?string $recordTitleAttribute = 'name';

    public static function infolist(Schema $schema): Schema
    {
        return EdrLegalEntityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EdrLegalEntitiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEdrLegalEntities::route('/'),
        ];
    }
}
