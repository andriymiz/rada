<?php

namespace App\Filament\Resources\Officials\Schemas;

use App\Filament\Resources\People\Schemas\PersonForm;
use App\Models\Employee;
use App\Models\Person;
use App\Models\TerritorialUnit;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                        Select::make('territorial_unit_level_1')
                            ->label('Область')
                            ->options(fn (): array => TerritorialUnit::query()
                                ->whereLevel(1)
                                ->orderBy('name')
                                ->pluck('name', 'system_number')
                                ->all())
                            ->searchable()
                            ->live()
                            ->required()
                            ->dehydrated(false)
                            ->rules(['exists:territorial_units,system_number'])
                            ->afterStateUpdated(function (Set $set): void {
                                $set('territorial_unit_level_2', null);
                                $set('territorial_unit_level_3', null);
                                $set('territorial_unit_id', null);
                            }),
                        Select::make('territorial_unit_level_2')
                            ->label('Район')
                            ->options(fn (Get $get): array => TerritorialUnit::query()
                                ->where('parent_number', $get('territorial_unit_level_1'))
                                ->whereLevel(2)
                                ->orderBy('name')
                                ->pluck('name', 'system_number')
                                ->all())
                            ->searchable()
                            ->live()
                            ->required()
                            ->disabled(fn (Get $get): bool => blank($get('territorial_unit_level_1')))
                            ->dehydrated(false)
                            ->rules(['exists:territorial_units,system_number'])
                            ->afterStateUpdated(function (Set $set): void {
                                $set('territorial_unit_level_3', null);
                                $set('territorial_unit_id', null);
                            }),
                        Select::make('territorial_unit_level_3')
                            ->label('Громада')
                            ->options(fn (Get $get): array => TerritorialUnit::query()
                                ->where('parent_number', $get('territorial_unit_level_2'))
                                ->whereLevel(3)
                                ->orderBy('name')
                                ->pluck('name', 'system_number')
                                ->all())
                            ->searchable()
                            ->live()
                            ->required()
                            ->disabled(fn (Get $get): bool => blank($get('territorial_unit_level_2')))
                            ->dehydrated(false)
                            ->rules(['exists:territorial_units,system_number'])
                            ->afterStateUpdated(fn (Set $set) => $set('territorial_unit_id', null)),
                        Select::make('territorial_unit_id')
                            ->label('Населений пункт')
                            ->relationship(
                                name: 'territorialUnit',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                                    ->where('parent_number', $get('territorial_unit_level_3'))
                                    ->whereLevel(4)
                                    ->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (Get $get): bool => blank($get('territorial_unit_level_3')))
                            ->rules(['exists:territorial_units,system_number'])
                            ->afterStateHydrated(function (Set $set, ?Employee $record): void {
                                $territorialUnit = $record?->territorialUnit;

                                if ($territorialUnit === null) {
                                    return;
                                }

                                $set('territorial_unit_level_1', $territorialUnit->parent?->parent?->parent?->getKey());
                                $set('territorial_unit_level_2', $territorialUnit->parent?->parent?->getKey());
                                $set('territorial_unit_level_3', $territorialUnit->parent?->getKey());
                            }),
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
