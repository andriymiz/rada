<?php

namespace App\Filament\Resources\EdrLegalEntities\Tables;

use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EdrLegalEntitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('edrpou')
                    ->label('ЄДРПОУ')
                    ->searchable()
                    ->sortable()
                    ->fontFamily(FontFamily::Mono)
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Назва')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where('name', 'like', "{$search}%"))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('opf')
                    ->label('Тип')
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
