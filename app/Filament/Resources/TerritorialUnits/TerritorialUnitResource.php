<?php

namespace App\Filament\Resources\TerritorialUnits;

use App\Enums\TerritorialUnitCategory;
use App\Filament\Resources\TerritorialUnits\Pages\ListTerritorialUnits;
use App\Models\TerritorialUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TerritorialUnitResource extends Resource
{
    protected static ?string $model = TerritorialUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Налаштування';

    protected static ?string $modelLabel = 'територіальна одиниця';

    protected static ?string $pluralModelLabel = 'КАТОТТГ';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('katottg_code')
                    ->label('Код')
                    ->copyable()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Категорія')
                    ->badge()
                    ->formatStateUsing(fn (?TerritorialUnitCategory $state): ?string => $state?->getLabel()),
                TextColumn::make('name')
                    ->label('Назва')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Категорія')
                    ->options(TerritorialUnitCategory::class),
                SelectFilter::make('parent_number')
                    ->label('Батьківська територія')
                    ->relationship('parent', 'name')
                    ->searchable(),
            ])
            ->searchable()
            ->defaultSort('katottg_code')
            ->recordActions([
                Action::make('filterByParent')
                    ->iconButton()
                    ->label('Показати дочірні одиниці')
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->action(function (TerritorialUnit $record, ListTerritorialUnits $livewire): void {
                        $livewire->resetTableFiltersForm();
                        $livewire->getTableFiltersForm()->fill([
                            'parent_number' => ['value' => $record->getKey()],
                        ]);
                        $livewire->applyTableFilters();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerritorialUnits::route('/'),
        ];
    }
}
