<?php

namespace App\Filament\Resources\TerritorialUnits\Tables;

use App\Enums\TerritorialUnitCategory;
use App\Filament\Resources\TerritorialUnits\Pages\ListTerritorialUnits;
use App\Models\TerritorialUnit;
use Filament\Actions\Action;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TerritorialUnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('katottg_code')
                    ->label('Код')
                    ->copyable()
                    ->sortable()
                    ->fontFamily(FontFamily::Mono)
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Категорія')
                    ->badge(),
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
            ->paginationMode(PaginationMode::Simple)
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
}
