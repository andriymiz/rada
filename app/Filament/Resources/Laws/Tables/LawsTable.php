<?php

namespace App\Filament\Resources\Laws\Tables;

use App\Enums\LawStatus;
use App\Models\Law;
use App\Services\LawCardApiClient;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class LawsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label('Номер')
                    ->searchable()
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Назва документа')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(fn (Builder $query): Builder => $query
                            ->where('title', 'like', "%{$search}%")
                            ->orWhereHas(
                                'adopter',
                                fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"),
                            ));
                    })
                    ->wrap()
                    ->description(fn (Law $record): HtmlString => self::formatAdoptionDetails($record))
                    ->url(fn (Law $record): string => "https://zakon.rada.gov.ua/go/{$record->number}")
                    ->openUrlInNewTab(),
                TextColumn::make('status')
                    ->label('Стан')
                    ->badge(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (Law $record): string => $record->title)
                    ->extraModalFooterActions([
                        Action::make('refreshApiDetails')
                            ->label('Оновити дані з API')
                            ->icon(Heroicon::ArrowPath)
                            ->action(function (Law $record, LawCardApiClient $api): void {
                                $api->forget($record);
                                $api->getDetails($record);

                                Notification::make()
                                    ->title('Дані API оновлено')
                                    ->success()
                                    ->send();
                            }),
                    ]),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(LawStatus::class),
            ])
            ->paginationMode(PaginationMode::Simple)
            ->defaultSort('id', 'desc')
            ->searchable(true)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('adopter'));
    }

    private static function formatAdoptionDetails(Law $law): HtmlString
    {
        $organization = $law->adopter;

        if (filled($organization->genitive_name)) {
            $details = '<em>'.e($law->type->getLabel().' '.$organization->genitive_name).'</em>';
        } else {
            $details = '<em>'.e($organization->short_name).'</em>; '
                .e($law->type->getLabel());
        }

        if ($law->adopter_date !== null) {
            $details .= ' від '.e($law->adopter_date->format('d.m.Y'));
        }

        if (filled($law->adopter_number)) {
            $details .= ' № <strong>'.e($law->adopter_number).'</strong>';
        }

        return new HtmlString($details);
    }
}
