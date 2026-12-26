<?php

namespace App\Filament\Resources\Datasets\Schemas;

use App\Enums\DatasetRecommendation;
use App\Enums\DatasetStatus;
use App\Enums\DatasetUpdateFrequency;
use App\Filament\Resources\Datasets\DatasetResource;
use App\Filament\Resources\Datasets\Pages\EditDataset;
use App\Models\Dataset;
use App\Models\Organization;
use App\Services\OpenDataPortal;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DatasetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('rec_code')
                    ->label('Набір даних із переліку')
                    ->options(DatasetRecommendation::class)
                    ->searchable()
                    ->rule(Rule::enum(DatasetRecommendation::class))
                    ->unique(ignoreRecord: true)
                    ->columnSpanFull(),
                TextInput::make('title')
                    ->label('Назва')
                    ->required()
                    ->maxLength(500)
                    ->columnSpan(2),
                Select::make('group_id')
                    ->label('Група')
                    ->relationship('group', 'name', fn (Builder $query): Builder => $query->orderBy('sort'))
                    ->preload()
                    ->columnSpan(2),
                Select::make('publisher_id')
                    ->label('Розпорядник')
                    ->relationship('publisher', 'internal_name')
                    ->searchable()
                    ->preload()
                    ->columnSpan(2)
                    ->default(fn (): ?int => Organization::query()->orderBy('id')->value('id'))
                    ->required(),
                TextInput::make('info_owner')
                    ->label('Внутрішній розпорядник')
                    ->columnSpan(2)
                    ->maxLength(255),
                Select::make('status')
                    ->label('Статус')
                    ->options(DatasetStatus::class)
                    ->default(DatasetStatus::Collecting->value)
                    ->required()
                    ->live()
                    ->rule(Rule::enum(DatasetStatus::class)),
                TextInput::make('status_note')
                    ->label('Коментар до статусу')
                    ->required(fn (Get $get): bool => in_array($get('status'), [
                        DatasetStatus::NoInformation->value,
                        DatasetStatus::NotPublished->value,
                    ], true))
                    ->requiredIf('status', [
                        DatasetStatus::NoInformation->value,
                        DatasetStatus::NotPublished->value,
                    ])
                    ->maxLength(255),
                TextInput::make('external_id')
                    ->label('Ідентифікаційний номер набору даних')
                    ->columnSpan(2)
                    ->placeholder('Введіть ID або знайдіть за назвою')
                    ->suffixAction(
                        Action::make('searchPortalDataset')
                            ->label('Пошук набору на порталі за назвою')
                            ->icon(Heroicon::MagnifyingGlass)
                            ->modalHeading('Пошук набору даних на порталі')
                            ->modalSubmitActionLabel('Вибрати')
                            ->schema([
                                Select::make('package_id')
                                    ->label('Набір даних')
                                    ->searchable()
                                    ->getSearchResultsUsing(
                                        fn (string $search, OpenDataPortal $portal): array => $portal->searchPackages($search),
                                    )
                                    ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                                    ->required(),
                            ])
                            ->action(function (array $data, Set $schemaSet): void {
                                $schemaSet('external_id', $data['package_id'] ?? null);
                            }),
                    )
                    ->live(onBlur: true)
                    ->rules(['nullable', 'uuid'])
                    ->unique(ignoreRecord: true),
                Section::make('Додаткова інформація з порталу')
                    ->key('portalMetadata')
                    ->schema([
                        TextEntry::make('meta.description')
                            ->label('Опис')
                            ->markdown(),
                        TextEntry::make('meta.accrual_periodicity')
                            ->label('Частота оновлення')
                            ->formatStateUsing(fn (DatasetUpdateFrequency $state): string => $state->getLabel()),
                        TextEntry::make('meta.keywords')
                            ->label('Ключові слова')
                            ->badge(),
                        TextEntry::make('meta.purpose')
                            ->label('Підстава та призначення')
                            ->formatStateUsing(fn (?string $state): string => self::formatPurpose($state))
                            ->html()
                            ->prose(),
                        TextEntry::make('meta.contact_point')
                            ->label('Контактна особа')
                            ->markdown(),
                    ])
                    ->headerActions([
                        fn (): Action => Action::make('syncPortalMetadata')
                            ->label('Оновити')
                            ->icon(Heroicon::ArrowPath)
                            ->disabled(function (Get $schemaGet, mixed $record): bool {
                                return $schemaGet('external_id') !== $record->external_id;
                            })
                            ->action(function (
                                Get $schemaGet,
                                EditDataset $livewire,
                                OpenDataPortal $portal,
                            ): void {
                                $dataset = $livewire->getRecord();
                                $selectedPackageId = $schemaGet('external_id');

                                if (
                                    ! is_string($selectedPackageId)
                                    || blank($selectedPackageId)
                                    || $dataset->external_id !== $selectedPackageId
                                ) {
                                    Notification::make()
                                        ->title('Спочатку збережіть вибір набору на порталі.')
                                        ->warning()
                                        ->send();

                                    return;
                                }

                                DatasetResource::syncPortalMetadata($dataset, $portal);
                            }),
                    ])
                    ->visible(fn (mixed $record): bool => $record instanceof Dataset && filled($record->external_id))
                    ->columnSpanFull(),
            ])
            ->columns(4);
    }

    private static function formatPurpose(?string $purpose): string
    {
        return Str::of($purpose)
            ->split('/\R/u')
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '')
            ->values()
            ->map(function (string $line): string {
                $link = self::getPurposeLink($line);

                return $link['url'] !== null
                    ? '<a href="'.e($link['url']).'" target="_blank" rel="noopener noreferrer">'.e($link['label']).'</a>'
                    : e($link['label']);
            })
            ->implode('<br>');
    }

    /**
     * @return array{url: string|null, label: string}
     */
    private static function getPurposeLink(string $line): array
    {
        preg_match('/^(.*?)\s*\((https?:\/\/[^\s)]+)\)/i', $line, $matches);

        return [
            'url' => $matches[2] ?? null,
            'label' => trim($matches[1] ?? $line),
        ];
    }
}
