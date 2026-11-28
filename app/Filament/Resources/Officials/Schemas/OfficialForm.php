<?php

namespace App\Filament\Resources\Officials\Schemas;

use App\Filament\Resources\People\Schemas\PersonForm;
use App\Models\Person;
use App\Models\TerritorialUnit;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class OfficialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('person_id')
                    ->label('Особа')
                    ->relationship('person', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Person $record): string => $record->full_name)
                    ->searchable(['last_name', 'first_name', 'middle_name'])
                    ->required()
                    ->disabledOn('edit')
                    ->createOptionForm(PersonForm::components())
                    ->createOptionUsing(fn (array $data): int => (int) Person::query()
                        ->create($data)
                        ->getKey())
                    ->createOptionModalHeading('Нова особа'),
                TextInput::make('position')
                    ->label('Посада')
                    ->required()
                    ->maxLength(255),
                Toggle::make('is_post')
                    ->label('Посадова особа')
                    ->columnSpanFull(),
                TextInput::make('image')
                    ->label('Посилання на фото')
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048),
                TextInput::make('homepage')
                    ->label('Сторінка на сайті')
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048),
                Repeater::make('social_accounts')
                    ->label('Соціальні мережі')
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->simple(TextInput::make('url')->url()->rule('url:http,https')->maxLength(2048)->required()),
                TextInput::make('email')
                    ->label('Електронна пошта')
                    ->email()
                    ->maxLength(255)
                    ->required(),
                TextInput::make('phone')
                    ->label('Телефон')
                    ->maxLength(255)
                    ->rule('not_regex:/,/')
                    ->required(),
                Repeater::make('additional_contacts')
                    ->label('Додаткові контакти')
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->simple(TextInput::make('value')->maxLength(255)->required()),
                Textarea::make('opening_hours')->label('Графік прийому')->maxLength(2048),
                Textarea::make('availability_restriction')->label('Обмеження доступності')->maxLength(2048),
                Section::make('Адреса прийому громадян')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('territorial_unit_id')
                            ->label('Населений пункт')
                            ->relationship(
                                name: 'territorialUnit',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->whereLevel(4)
                                    ->with('parent.parent.parent')
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(fn (TerritorialUnit $record): string => $record->formattedName())
                            ->required(),
                        TextInput::make('address_post_code')
                            ->label('Поштовий індекс')
                            ->maxLength(12),
                        TextInput::make('address_thoroughfare')
                            ->label('Вулиця')
                            ->maxLength(255),
                        TextInput::make('address_locator_designator')
                            ->label('Номер будинку (об’єкта)')
                            ->maxLength(255),
                        TextInput::make('address_locator_name')
                            ->label('Назва будівлі або її частини')
                            ->maxLength(255),
                    ]),
            ]);
    }
}
