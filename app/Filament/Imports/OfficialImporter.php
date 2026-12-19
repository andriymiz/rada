<?php

namespace App\Filament\Imports;

use App\Enums\Gender;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\OrganizationPosition;
use App\Models\Person;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

class OfficialImporter extends Importer
{
    protected static ?string $model = Employee::class;

    /**
     * @return array<ImportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ImportColumn::make('uid')
                ->label('Ідентифікатор')
                ->rules(['bail', 'required', 'string', 'regex:/^\d{8}-[1-9]\d{0,9}$/', 'max:255'])
                ->fillRecordUsing(function (Employee $record, string $state): void {
                    $record->order = ImportHelper::getOrderByUid($state);
                }),

            ImportColumn::make('name')
                ->label('ПІБ')
                ->rules(['required', 'string', 'max:255'])
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('gender')
                ->label('Стать')
                ->enum(Gender::class)
                ->rules(['required'])
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('position_id')
                ->label('Посада')
                ->guesses(['positionName'])
                ->rules(['required', 'string', 'max:255'])
                ->relationship(
                    'organizationPosition',
                    resolveUsing: function (string $state, array $data): ?OrganizationPosition {
                        $organizationEdrpou = $data['orgId'] ?? null;
                        $unitId = ImportHelper::normalizeNullCastState($data['unitId'] ?? null, $data['unitId'] ?? null);
                        $unitName = ImportHelper::normalizeNullCastState($data['unitName'] ?? null, $data['unitName'] ?? null);

                        $query = OrganizationPosition::query()
                            ->where('name', $state)
                            ->whereHas('organization', fn (Builder $query): Builder => $query
                                ->where('edrpou', $organizationEdrpou));

                        if (filled($unitId)) {
                            $unitOrder = ImportHelper::getOrderByUid((string) $unitId);
                            $unitEdrpou = ImportHelper::getEdrpouByUid((string) $unitId);

                            if ($unitOrder === null || $unitEdrpou !== $organizationEdrpou) {
                                return null;
                            }

                            $query->whereHas('organizationUnit', fn (Builder $query): Builder => $query
                                ->where('order', $unitOrder)
                                ->whereHas('organization', fn (Builder $query): Builder => $query
                                    ->where('edrpou', $organizationEdrpou)));
                        } elseif (filled($unitName)) {
                            $query->where(fn (Builder $query): Builder => $query
                                ->where('unit_name', $unitName)
                                ->orWhereHas('organizationUnit', fn (Builder $query): Builder => $query
                                    ->where('full_name', $unitName)
                                    ->whereHas('organization', fn (Builder $query): Builder => $query
                                        ->where('edrpou', $organizationEdrpou))));
                        } else {
                            $query->whereNull('unit_id')->whereNull('unit_name');
                        }

                        $matches = $query->limit(2)->get();

                        return $matches->count() === 1 ? $matches->sole() : null;
                    },
                ),

            ImportColumn::make('orgId')
                ->label('Код організації')
                ->rules(['required', 'string', 'max:8'])
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('orgName')
                ->label('Назва організації')
                ->rules(['required', 'string', 'max:255'])
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('image')
                ->label('Фото')
                ->guesses(['img'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'url', 'max:2048']),

            ImportColumn::make('homepage')
                ->label('Домашня сторінка')
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'url', 'max:2048']),

            ImportColumn::make('social_accounts')
                ->label('Соціальна мережа')
                ->guesses(['socialAccount'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->multiple(',')
                ->rules(['nullable', 'array'])
                ->nestedRecursiveRules(['url:http,https', 'max:2048']),

            ImportColumn::make('phone')
                ->label('Телефон')
                ->guesses(['telephone'])
                ->castStateUsing(ImportHelper::normalizePhoneCastState(...))
                ->rules(['nullable', 'string', 'max:255', 'not_regex:/,/']),

            ImportColumn::make('email')
                ->label('Електронна пошта')
                ->guesses(['email'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'email', 'max:255']),

            ImportColumn::make('unitId')->label('Код підрозділу')
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('unitName')->label('Назва підрозділу')
                ->fillRecordUsing(fn (): null => null),

            ImportColumn::make('opening_hours')
                ->label('Графік прийому')
                ->guesses(['openingHours'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'string', 'max:2048']),

            ImportColumn::make('availability_restriction')
                ->label('Обмеження доступності')
                ->guesses(['availabilityRestriction'])
                ->castStateUsing(ImportHelper::normalizeNullCastState(...))
                ->rules(['nullable', 'string', 'max:2048']),
        ];
    }

    public function resolveRecord(): Employee
    {
        $order = ImportHelper::getOrderByUid($this->data['uid'] ?? '');
        $edrpou = ImportHelper::getEdrpouByUid($this->data['uid'] ?? '');

        return Employee::query()
            ->whereHas('organization', fn (Builder $query): Builder => $query->where('edrpou', $edrpou))
            ->firstOrNew(['order' => $order]);
    }

    protected function beforeSave(): void
    {
        $employee = $this->getEmployeeRecord();
        [$lastName, $firstName, $middleName] = ImportHelper::parseName($this->data['name'] ?? '');

        $person = $employee->person ?? new Person;
        $person->last_name = $lastName;
        $person->first_name = $firstName;
        $person->middle_name = $middleName;
        $person->gender = $this->data['gender'] ?? null;
        $person->save();

        $employee->person()->associate($person);
        $employee->organization()->associate($this->resolveOrganization());
        $employee->has_public_post = true;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return ImportHelper::getCompletedNotificationBody($import);
    }

    private function resolveOrganization(): Organization
    {
        $organizationId = $this->data['orgId'] ?? null;
        $organizationName = $this->data['orgName'] ?? null;

        if (! is_string($organizationId) || ! is_string($organizationName) || blank($organizationId) || blank($organizationName)) {
            throw new LogicException('Ідентифікатор і назва організації є обов’язковими для імпорту працівника.');
        }

        $organization = Organization::query()
            ->where('edrpou', $organizationId)
            ->first();

        if (! $organization instanceof Organization) {
            throw new LogicException("Організацію з кодом [{$organizationId}] не знайдено. Створіть її перед імпортом.");
        }

        return $organization;
    }

    private function getEmployeeRecord(): Employee
    {
        if (! $this->record instanceof Employee) {
            throw new LogicException('Імпортер має працювати із записом працівника.');
        }

        return $this->record;
    }
}
