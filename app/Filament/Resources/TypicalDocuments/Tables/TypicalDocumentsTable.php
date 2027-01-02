<?php

namespace App\Filament\Resources\TypicalDocuments\Tables;

use App\Models\TypicalDocument;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TypicalDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('№')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Опис')
                    ->searchable()
                    ->wrap(),
            ])
            ->defaultGroup(
                Group::make('section_id')
                    ->label('Розділ / підрозділ')
                    ->titlePrefixedWithLabel(false)
                    ->getKeyFromRecordUsing(fn (TypicalDocument $record): string => "{$record->section_id}:".($record->subsection_id ?? ''))
                    ->getTitleFromRecordUsing(fn (TypicalDocument $record): string => $record->subsection === null
                        ? $record->section->displayName()
                        : "{$record->section->displayName()} — {$record->subsection->fullNumber()}. {$record->subsection->name}")
                    ->orderQueryUsing(fn (Builder $query, string $direction): Builder => $query
                        ->reorder('section_id', $direction)
                        ->orderBy('subsection_id', $direction)
                        ->orderBy('number')
                        ->orderBy('id'))
                    ->scopeQueryByKeyUsing(static function (Builder $query, string $key): Builder {
                        [$sectionId, $subsectionId] = explode(':', $key, 2);

                        return $query
                            ->where('section_id', $sectionId)
                            ->when(
                                $subsectionId === '',
                                fn (Builder $query): Builder => $query->whereNull('subsection_id'),
                                fn (Builder $query): Builder => $query->where('subsection_id', $subsectionId),
                            );
                    })
                    ->collapsible(),
            )
            ->filters([
                SelectFilter::make('section')
                    ->label('Розділ')
                    ->relationship('section', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('subsection')
                    ->label('Підрозділ')
                    ->relationship('subsection', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (TypicalDocument $record): string => "Типовий документ № {$record->number}")
                    ->schema([
                        TextEntry::make('section')
                            ->label('Розділ')
                            ->state(fn (TypicalDocument $record): string => $record->subsection === null
                                ? $record->section->displayName()
                                : "{$record->section->displayName()} / {$record->subsection->fullNumber()}. {$record->subsection->name}")
                            ->columnSpanFull(),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('description')
                                    ->label('Опис')
                                    ->formatStateUsing(self::formatTextWithLineBreaks(...))
                                    ->html(),
                                Grid::make(2)
                                    ->schema([
                                        TextEntry::make('retention_naf')
                                            ->label('Строк (НАФ)')
                                            ->formatStateUsing(self::formatTextWithLineBreaks(...))
                                            ->html()
                                            ->placeholder('—'),
                                        TextEntry::make('retention_non_naf')
                                            ->label('Строк (без НАФ)')
                                            ->formatStateUsing(self::formatTextWithLineBreaks(...))
                                            ->html()
                                            ->placeholder('—'),
                                    ]),
                            ]),
                        TextEntry::make('note')
                            ->label('Примітка')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['section', 'subsection.parentSection'])
                ->orderBy('number')
                ->orderBy('id'))
            ->paginationMode(PaginationMode::Simple)
            ->searchable(true);
    }

    private static function formatTextWithLineBreaks(?string $state): ?string
    {
        return $state === null ? null : nl2br(e($state));
    }
}
