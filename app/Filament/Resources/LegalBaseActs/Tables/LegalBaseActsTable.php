<?php

namespace App\Filament\Resources\LegalBaseActs\Tables;

use App\Filament\Resources\LegalBaseActs\LegalBaseActResource;
use App\Models\LegalBaseAct;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LegalBaseActsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')
                    ->label('№')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('summary')
                    ->label('НПА')
                    ->state(fn (LegalBaseAct $record): string => $record->title)
                    ->description(fn (LegalBaseAct $record): string => "{$record->adopter_name}, {$record->type->getLabel()} від {$record->date->format('d.m.Y')} № {$record->number}")
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->url(fn (LegalBaseAct $record): string => $record->url)
                    ->openUrlInNewTab(),
                TextColumn::make('title')
                    ->label('Назва')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable()
                    ->url(fn (LegalBaseAct $record): string => LegalBaseActResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('number')
                    ->label('Ідентифікатор')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Тип акта')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->searchable()
                    ->toggleable(),
            ])
            ->defaultGroup(
                Group::make('group_id')
                    ->label('Група')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(fn (LegalBaseAct $record): string => $record->group_id === null
                        ? 'Інші нормативно-правові акти'
                        : $record->group->title)
                    ->collapsible(),
            )
            ->recordActions([
                LegalBaseActResource::portalLinkAction()->iconButton(),
                EditAction::make(),
            ])
            ->defaultSort('order')
            ->reorderable('order')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('group'));
    }
}
