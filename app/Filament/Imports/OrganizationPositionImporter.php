<?php

namespace App\Filament\Imports;

use App\Models\OrganizationPosition;
use App\Models\OrganizationUnit;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrganizationPositionImporter extends Importer
{
    protected static ?string $model = OrganizationPosition::class;

    /** @var OrganizationPosition */
    protected ?Model $record;

    protected static bool $shouldPreventFormulaInjection = true;

    /** @return array<ImportColumn> */
    public static function getColumns(): array
    {
        return [
            ImportColumn::make('uid')
                ->label('Ідентифікатор')
                ->rules(['bail', 'required', 'string', 'regex:/^\d{8}-[1-9]\d{0,9}$/'])
                ->fillRecordUsing(function (OrganizationPosition $record, string $state): void {
                    [, $order] = explode('-', $state);
                    $record->order = (int) $order;
                }),
            ImportColumn::make('organization')
                ->label('ЄДРПОУ розпорядника')
                ->guesses(['authorityId'])
                ->rules(['required', 'string', 'regex:/^\d{8}$/', 'exists:organizations,edrpou'])
                ->relationship(resolveUsing: 'edrpou'),
            ImportColumn::make('name')
                ->label('Назва посади')
                ->guesses(['positionName'])
                ->rules(['required', 'string', 'max:255']),
            ImportColumn::make('organizationUnit')
                ->label('Підрозділ')
                ->guesses(['unitName'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'string', 'max:255'])
                ->fillRecordUsing(function (OrganizationPosition $record, ?string $state, array $data): void {
                    $unit = filled($state)
                        ? OrganizationUnit::query()
                            ->where('full_name', $state)
                            ->whereHas('organization', fn (Builder $query): Builder => $query
                                ->where('edrpou', $data['organization'] ?? null))
                            ->first()
                        : null;

                    $record->organizationUnit()->associate($unit);
                    $record->unit_name = $unit === null ? $state : null;
                }),
            ImportColumn::make('value')
                ->label('Штатні одиниці')
                ->rules(['required', 'numeric', 'min:0', 'decimal:0,2']),
        ];
    }

    public function resolveRecord(): OrganizationPosition
    {
        $uid = explode('-', $this->data['uid'] ?? '');

        return OrganizationPosition::query()
            ->where('order', (int) ($uid[1] ?? 0))
            ->whereHas('organization', fn (Builder $query): Builder => $query->where('edrpou', $uid[0]))
            ->firstOrNew();
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return ImportHelper::getCompletedNotificationBody($import);
    }
}
