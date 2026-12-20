<?php

namespace App\Filament\Resources\LegalBaseActs\Schemas;

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Schema;

class LegalBaseActForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Назва нормативно-правового акта')
                    ->required()
                    ->maxLength(500)
                    ->columnSpanFull(),
                TextInput::make('number')
                    ->label('Ідентифікатор акта')
                    ->required()
                    ->maxLength(100),
                DatePicker::make('date')
                    ->label('Дата акта')
                    ->required(),
                Textarea::make('publication')
                    ->label('Джерело опублікування')
                    ->required()
                    ->columnSpanFull(),
                Select::make('type')
                    ->label('Тип акта')
                    ->options(LegalBaseActType::class)
                    ->required()
                    ->native(false),
                TextInput::make('adopter_name')
                    ->label('Назва органу, що прийняв акт')
                    ->required()
                    ->maxLength(255),
                TextInput::make('adopter_id')
                    ->label('Ідентифікатор органу, що прийняв акт')
                    ->required()
                    ->maxLength(100),
                Select::make('status')
                    ->label('Статус акта')
                    ->options(LegalBaseActStatus::class)
                    ->required()
                    ->native(false),
                TextInput::make('url')
                    ->label('Посилання на акт')
                    ->required()
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('group_id')
                    ->label('Група')
                    ->relationship('group', 'title', fn (Builder $query) => $query->orderBy('order'))
                    ->preload()
                    ->nullable(),
                Textarea::make('text')
                    ->label('Текст акта')
                    ->columnSpanFull(),
            ]);
    }
}
