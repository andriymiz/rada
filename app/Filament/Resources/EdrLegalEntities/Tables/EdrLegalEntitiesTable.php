<?php

namespace App\Filament\Resources\EdrLegalEntities\Tables;

use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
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
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'архівний',
                        'в стані припинення',
                        'зареєстровано',
                        'зареєстровано, свідоцтво про державну реєстрацію недійсне',
                        'порушено справу про банкрутство',
                        'порушено справу про банкрутство (санація)',
                        'припинено',
                        'скасовано',
                    ]),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->searchable(true)
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
