<?php

namespace App\Filament\Resources\Laws\Schemas;

use App\Models\Law;
use App\Services\LawCardApiClient;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LawInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('number')
                    ->label('Ідентифікатор'),
                TextEntry::make('type')
                    ->label('Вид')
                    ->badge(),
                TextEntry::make('status')
                    ->label('Стан')
                    ->badge(),
                TextEntry::make('current_edition_date')
                    ->label('Дата поточної редакції')
                    ->date(),
                TextEntry::make('adopter.name')
                    ->label('Видавник')
                    ->columnSpanFull()
                    ->state(fn (Law $record): string => "{$record->adopter->name} ({$record->adopter->short_name} від {$record->adopter_date?->format('d.m.Y')} № {$record->adopter_number})"),
                Section::make('Додаткові відомості з API')
                    ->schema([
                        TextEntry::make('api_details')
                            ->label('Картка документа (JSON)')
                            ->state(fn (Law $record, LawCardApiClient $api): string => json_encode(
                                $api->getDetails($record),
                                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                            ))
                            ->copyable()
                            ->columnSpanFull(),
                    ])->columnSpanFull(),
            ]);
    }
}
