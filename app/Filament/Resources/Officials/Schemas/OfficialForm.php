<?php

namespace App\Filament\Resources\Officials\Schemas;

use App\Filament\Resources\People\Schemas\PersonForm;
use App\Models\OrganizationPosition;
use App\Models\Person;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OfficialForm
{
    public static function configure(Schema $schema, int $organizationId): Schema
    {
        return $schema
            ->components([
                Select::make('person_id')
                    ->label('Особа')
                    ->relationship('person', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Person $record): string => $record->full_name)
                    ->searchable(['last_name', 'first_name', 'middle_name'])
                    ->required()
                    ->createOptionForm(PersonForm::components())
                    ->createOptionUsing(fn (array $data): int => (int) Person::query()
                        ->create($data)
                        ->getKey())
                    ->createOptionModalHeading('Нова особа')
                    ->editOptionForm(PersonForm::components()),
                Select::make('position_id')
                    ->label('Посада')
                    ->relationship(
                        'organizationPosition',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('organization_id', $organizationId),
                    )
                    ->options(fn (): array => self::getPositionOptions($organizationId))
                    ->getSearchResultsUsing(fn (string $search): array => self::getPositionOptions($organizationId, $search))
                    ->searchable()
                    ->preload()
                    ->required(),
                Toggle::make('has_public_post')
                    ->label('Публічна посада')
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
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Телефон')
                    ->maxLength(255)
                    ->rule('not_regex:/,/'),
                Repeater::make('additional_contacts')
                    ->label('Додаткові контакти')
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->simple(TextInput::make('value')->maxLength(255)->required()),
                Textarea::make('opening_hours')->label('Графік прийому')->maxLength(2048),
                Textarea::make('availability_restriction')->label('Обмеження доступності')->maxLength(2048),
            ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private static function getPositionOptions(int $organizationId, ?string $search = null): array
    {
        return OrganizationPosition::query()
            ->where('organization_id', $organizationId)
            ->when(filled($search), fn (Builder $query): Builder => $query
                ->where(fn (Builder $query): Builder => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('unit_name', 'like', "%{$search}%")
                    ->orWhereHas('organizationUnit', fn (Builder $query): Builder => $query
                        ->where('full_name', 'like', "%{$search}%"))))
            ->with('organizationUnit')
            ->orderBy('order')
            ->get()
            ->groupBy(fn (OrganizationPosition $position): string => $position->display_unit_name ?? 'Без підрозділу')
            ->sortKeys()
            ->map(fn (Collection $positions): array => $positions
                ->mapWithKeys(fn (OrganizationPosition $position): array => [
                    $position->getKey() => $position->name,
                ])
                ->all())
            ->all();
    }
}
