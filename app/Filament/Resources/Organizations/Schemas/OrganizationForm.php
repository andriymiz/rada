<?php

namespace App\Filament\Resources\Organizations\Schemas;

use App\Filament\Resources\EdrLegalEntities\EdrLegalEntityResource;
use App\Models\EdrLegalEntity;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\OrganizationGroup;
use App\Models\TerritorialUnit;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('edrpou')
                    ->label('ЄДРПОУ')
                    ->placeholder('Введіть ЄДРПОУ юридичної особи')
                    ->relationship(name: 'edrLegalEntity', titleAttribute: 'name')
                    ->getSelectedRecordUsing(fn (Select $component): ?EdrLegalEntity => EdrLegalEntity::query()
                        ->where('edrpou', (string) $component->getState())
                        ->first())
                    ->searchable(['edrpou'])
                    ->getOptionLabelFromRecordUsing(fn (EdrLegalEntity $record): string => "{$record->edrpou}: {$record->name}")
                    ->live()
                    ->unique(ignoreRecord: true)
                    ->helperText(fn (Select $component): ?string => $component->getSelectedRecord()->name ?? null)
                    ->suffixAction(
                        ViewAction::make('viewEdrLegalEntity')
                            ->label('Переглянути юридичну особу')
                            ->icon(Heroicon::Eye)
                            ->record(fn (Select $component): ?EdrLegalEntity => ($entity = $component->getSelectedRecord()) instanceof EdrLegalEntity
                                ? $entity
                                : null)
                            ->schema(fn (Schema $schema): Schema => EdrLegalEntityResource::infolist($schema))
                            ->visible(fn (ViewAction $action): bool => $action->getRecord() instanceof EdrLegalEntity)
                            ->authorize(fn (ViewAction $action): bool => ($entity = $action->getRecord()) instanceof EdrLegalEntity
                                && Gate::allows('view', $entity)),
                    )
                    ->required(),
                TextInput::make('full_name')
                    ->label('Повна назва за ЄДР')
                    ->disabled()
                    ->dehydrated(false)
                    ->maxLength(510),
                TextInput::make('internal_name')
                    ->label('Внутрішня назва')
                    ->required()
                    ->maxLength(255),
                Select::make('group_id')
                    ->label('Група')
                    ->relationship('group', 'name')
                    ->preload()
                    ->createOptionForm(self::groupOptionForm())
                    ->editOptionForm(self::groupOptionForm()),
                Select::make('head_id')
                    ->label('Керівник')
                    ->relationship(
                        'head',
                        'position',
                        modifyQueryUsing: fn (Builder $query, ?Organization $record): Builder => $query
                            ->where('organization_id', $record?->getKey() ?? 0)
                            ->with('person'),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Employee $record): string => $record->person->short_name)
                    ->searchable()
                    ->preload()
                    ->getSearchResultsUsing(function (string $search, ?Organization $record): array {
                        if ($record === null) {
                            return [];
                        }

                        $parts = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

                        return Employee::query()
                            ->whereBelongsTo($record, 'organization')
                            ->whereHas('person', function (Builder $person) use ($parts): void {
                                foreach ($parts as $part) {
                                    $person->where(fn (Builder $names): Builder => $names
                                        ->where('last_name', 'like', "%{$part}%")
                                        ->orWhere('first_name', 'like', "%{$part}%")
                                        ->orWhere('middle_name', 'like', "%{$part}%"));
                                }
                            })
                            ->with('person')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (Employee $employee): array => [
                                $employee->getKey() => $employee->person->short_name,
                            ])
                            ->all();
                    })
                    ->nullable()
                    ->rule(fn (?Organization $record) => Rule::exists('employees', 'id')
                        ->where('organization_id', $record?->getKey() ?? 0)),
                TextInput::make('logo')
                    ->label('Логотип')
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048),
                Textarea::make('description')
                    ->label('Опис')
                    ->maxLength(300)
                    ->required()
                    ->columnSpanFull(),
                Select::make('parent_org_id')
                    ->label('Належність до сфери управління')
                    ->relationship(
                        'parentOrganization',
                        'internal_name',
                        modifyQueryUsing: fn (Builder $query, ?Organization $record): Builder => $query
                            ->when($record, fn (Builder $query): Builder => $query->whereKeyNot($record->getKey())),
                    )
                    ->searchable()
                    ->preload(),
                TextInput::make('constituent_doc')
                    ->label('Установчий документ')
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048),
                TextInput::make('homepage')
                    ->label('Офіційний веб-сайт')
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048),
                TextInput::make('contact_point')
                    ->label('Контактна особа')
                    ->maxLength(255),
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
                Repeater::make('social_accounts')
                    ->label('Соціальні мережі')
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->simple(TextInput::make('url')->url()->rule('url:http,https')->maxLength(2048)->required()),
                Textarea::make('opening_hours')
                    ->label('Графік роботи')
                    ->maxLength(2048),
                Textarea::make('availability_restriction')
                    ->label('Обмеження доступності')
                    ->maxLength(2048),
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
            ]);
    }

    /**
     * @return array<int, TextInput>
     */
    private static function groupOptionForm(): array
    {
        return [
            TextInput::make('name')
                ->label('Назва групи')
                ->required()
                ->maxLength(255)
                ->unique(OrganizationGroup::class, 'name', ignoreRecord: true),
        ];
    }
}
