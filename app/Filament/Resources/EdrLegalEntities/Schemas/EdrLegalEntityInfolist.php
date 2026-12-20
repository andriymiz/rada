<?php

namespace App\Filament\Resources\EdrLegalEntities\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EdrLegalEntityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('Ідентифікатор ЄДР'),
                TextEntry::make('edrpou')
                    ->label('ЄДРПОУ'),
                TextEntry::make('name')
                    ->label('Назва'),
                TextEntry::make('short_name')
                    ->label('Коротка назва')
                    ->placeholder('—'),
                TextEntry::make('opf')
                    ->label('Організаційно-правова форма'),
                TextEntry::make('status')
                    ->label('Статус'),
                TextEntry::make('registration')
                    ->label('Реєстрація')
                    ->placeholder('—'),
                TextEntry::make('purpose')
                    ->label('Мета діяльності')
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('founders')
                    ->label('Засновники')
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('signers')
                    ->label('Підписанти')
                    ->listWithLineBreaks()
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('managing_paper')
                    ->label('Керівний документ')
                    ->placeholder('—')
                    ->columnSpanFull(),
            ]);
    }
}
