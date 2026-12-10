<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Models\OrganizationPosition;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\MySqlConnection;
use Illuminate\Validation\Rule;

class OrganizationPositionsRelationManager extends RelationManager
{
    protected static string $relationship = 'organizationPositions';

    protected static ?string $title = 'Структура';

    protected static ?string $modelLabel = 'посаду';

    protected static ?string $pluralModelLabel = 'посади';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Назва посади')
                    ->required()
                    ->maxLength(255),
                TextInput::make('value')
                    ->label('Кількість штатних одиниць')
                    ->numeric()
                    ->step('0.01')
                    ->minValue(0)
                    ->rule('decimal:0,2')
                    ->required(),
                Select::make('unit_id')
                    ->label('Підрозділ')
                    ->relationship(
                        name: 'organizationUnit',
                        titleAttribute: 'full_name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('organization_id', $this->getOwnerRecord()->getKey()),
                    )
                    ->searchable()
                    ->preload()
                    ->live()
                    ->nullable()
                    ->rule(Rule::exists('organization_units', 'id')
                        ->where('organization_id', $this->getOwnerRecord()->getKey()))
                    ->columnSpanFull(),
                TextInput::make('unit_name')
                    ->label('Довільна назва групи')
                    ->maxLength(255)
                    ->disabled(fn (Get $get): bool => filled($get('unit_id')))
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('order')
                    ->label('№')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Посада')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('value')
                    ->label('Штатні одиниці')
                    ->sortable(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('organizationUnit'))
            ->defaultGroup(
                Group::make('unit_id')
                    ->label('Підрозділ')
                    ->getKeyFromRecordUsing(fn (OrganizationPosition $record): string => match (true) {
                        $record->unit_id !== null => 'unit:'.$record->unit_id,
                        $record->unit_name !== null => 'name:'.$record->unit_name,
                        default => 'unassigned',
                    })
                    ->getTitleFromRecordUsing(fn (OrganizationPosition $record): string => $record->display_unit_name ?? 'Без підрозділу')
                    ->orderQueryUsing(function (Builder $query, string $direction): Builder {
                        $direction = $direction === 'desc' ? 'desc' : 'asc';
                        $isMySql = $query->getQuery()->getConnection() instanceof MySqlConnection;
                        $orderColumn = $isMySql ? '`order`' : '"order"';
                        $unitName = $isMySql ? 'BINARY unit_name' : 'unit_name';
                        $customGroup = "CASE WHEN unit_id IS NULL THEN {$unitName} END";

                        return $query
                            ->orderByRaw("MIN({$orderColumn}) OVER (PARTITION BY unit_id, {$customGroup}) {$direction}")
                            ->orderBy('unit_id', $direction)
                            ->orderByRaw("{$customGroup} {$direction}");
                    })
                    ->titlePrefixedWithLabel(false)
                    ->collapsible(),
            )
            ->defaultSort('order')
            ->reorderable('order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
