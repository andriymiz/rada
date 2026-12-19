<?php

namespace App\Filament\Exports;

use App\Models\Employee;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;

class OfficialExporter extends BaseExporter
{
    protected static ?string $model = Employee::class;

    protected static string $fileName = 'posts';

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uid')->label('uid'),
            ExportColumn::make('person.full_name')->label('name'),
            ExportColumn::make('person.gender')->label('gender'),
            ExportColumn::make('organizationPosition.name')->label('positionName'),
            ExportColumn::make('organizationPosition.organizationUnit.uid')->label('unitId'),
            ExportColumn::make('organizationPosition.organizationUnit.full_name')->label('unitName'),
            ExportColumn::make('organization.edrpou')->label('orgId'),
            ExportColumn::make('organization.full_name')->label('orgName'),
            ExportColumn::make('image')->label('img'),
            ExportColumn::make('homepage')->label('homepage'),
            ExportColumn::make('social_accounts')->label('socialAccount'),
            ExportColumn::make('phone')->label('telephone'),
            ExportColumn::make('email')->label('email'),
            ExportColumn::make('opening_hours')->label('openingHours'),
            ExportColumn::make('availability_restriction')->label('availabilityRestriction'),
        ];
    }

    /**
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        return $query
            ->where('has_public_post', true)
            ->orderBy('organization_id')
            ->orderBy('order')
            ->with(['person', 'organization', 'organizationPosition.organizationUnit']);
    }
}
