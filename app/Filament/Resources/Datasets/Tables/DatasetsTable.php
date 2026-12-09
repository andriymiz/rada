<?php

namespace App\Filament\Resources\Datasets\Tables;

use App\Enums\DatasetStatus;
use App\Filament\Resources\Datasets\DatasetResource;
use App\Models\Dataset;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DatasetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('sort')
                    ->label('№'),
                TextColumn::make('title')
                    ->label('Назва')
                    ->searchable()
                    ->wrap()
                    ->limit(200)
                    ->url(fn (Dataset $record): string => DatasetResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('status')
                    ->label('Статус')
                    ->tooltip(fn (Dataset $record): ?string => $record->status_note),
                TextColumn::make('info_owner')
                    ->label('Розпорядник')
                    ->wrap()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(DatasetStatus::class),
            ])
            ->recordClasses(fn (Dataset $record): string => match ($record->status) {
                DatasetStatus::Unknown => 'dataset-status-unknown',
                DatasetStatus::NoInformation => 'dataset-status-no-information',
                DatasetStatus::NotPublished => 'dataset-status-not-published',
                DatasetStatus::Collecting => 'dataset-status-collecting',
                DatasetStatus::Published => 'dataset-status-published',
            })
            ->defaultGroup(
                Group::make('group_id')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(fn (Dataset $record): string => $record->group->name ?? 'Інше')
                    ->collapsible(),
            )
            ->defaultSort('sort')
            ->reorderable('sort')
            ->searchable(true)
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'group',
            ]))
            ->recordActions([
                DatasetResource::documentationLinkAction()->iconButton(),
                DatasetResource::portalLinkAction()->iconButton(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
