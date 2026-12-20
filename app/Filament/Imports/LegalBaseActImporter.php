<?php

namespace App\Filament\Imports;

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use App\Models\LegalBaseAct;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;

class LegalBaseActImporter extends Importer
{
    protected static ?string $model = LegalBaseAct::class;

    /** @var LegalBaseAct */
    protected ?Model $record;

    protected static bool $shouldPreventFormulaInjection = true;

    /**
     * @return array<ImportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ImportColumn::make('title')
                ->label('Назва')
                ->guesses(['legalActTitle'])
                ->rules(['required', 'string', 'max:500']),
            ImportColumn::make('number')
                ->label('Ідентифікатор')
                ->guesses(['legalActId'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'string', 'max:100']),
            ImportColumn::make('date')
                ->label('Дата')
                ->guesses(['legalActDate'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'date_format:Y-m-d']),
            ImportColumn::make('publication')
                ->label('Джерело')
                ->guesses(['legalActPublication'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'string']),
            ImportColumn::make('type')
                ->label('Тип')
                ->guesses(['legalActType'])
                ->castStateUsing(function (mixed $state, mixed $originalState): mixed {
                    $state = ImportHelper::normalizeNullCastState($state, $originalState);

                    if (! is_string($state)) {
                        return $state;
                    }

                    $type = LegalBaseActType::tryFromLabel($state);

                    return $type === null ? $state : $type->value;
                })
                ->enum(LegalBaseActType::class)
                ->rules(['required']),
            ImportColumn::make('adopter_name')
                ->label('Назва органу, що прийняв акт')
                ->guesses(['legalActAdopterName'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'string', 'max:255']),
            ImportColumn::make('adopter_id')
                ->label('Ідентифікатор органу, що прийняв акт')
                ->guesses(['legalActAdopterId'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'string', 'max:100']),
            ImportColumn::make('status')
                ->label('Статус')
                ->guesses(['legalActStatus'])
                ->castStateUsing(function (mixed $state, mixed $originalState): mixed {
                    $state = ImportHelper::normalizeNullCastState($state, $originalState);

                    if (! is_string($state)) {
                        return $state;
                    }

                    $status = LegalBaseActStatus::tryFromLabel($state);

                    return $status === null ? $state : $status->value;
                })
                ->enum(LegalBaseActStatus::class)
                ->rules(['required']),
            ImportColumn::make('url')
                ->label('Посилання')
                ->guesses(['legalActUrl'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['required', 'url:http,https', 'max:255']),
            ImportColumn::make('text')
                ->label('Текст')
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'string']),
        ];
    }

    public function resolveRecord(): LegalBaseAct
    {
        return LegalBaseAct::query()
            ->firstOrNew(['number' => $this->data['number'] ?? null]);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return ImportHelper::getCompletedNotificationBody($import);
    }
}
