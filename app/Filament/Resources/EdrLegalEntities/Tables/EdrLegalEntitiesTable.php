<?php

namespace App\Filament\Resources\EdrLegalEntities\Tables;

use App\Enums\EdrLegalEntityStatus;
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
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(
                            ctype_digit($search) ? 'edrpou' : 'name',
                            'like',
                            ctype_digit($search) ? "{$search}%" : "%{$search}%",
                        ))
                    ->sortable()
                    ->fontFamily(FontFamily::Mono)
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Назва')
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
                    ->options(EdrLegalEntityStatus::class),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->searchable(true)
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
