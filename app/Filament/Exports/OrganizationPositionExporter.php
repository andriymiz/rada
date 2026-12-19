<?php

namespace App\Filament\Exports;

use App\Models\OrganizationPosition;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;

class OrganizationPositionExporter extends BaseExporter
{
    protected static ?string $model = OrganizationPosition::class;

    protected static string $fileName = 'orgStructure';

    /** @return array<ExportColumn> */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uid')->label('uid'),
            ExportColumn::make('organization.full_name')->label('authorityName'),
            ExportColumn::make('organization.edrpou')->label('authorityId'),
            ExportColumn::make('name')->label('positionName'),
            ExportColumn::make('displayUnitName')->label('unitName'),
            ExportColumn::make('organizationUnit.edrpou')->label('unitId')
                ->state(fn (): string => 'null'),
            ExportColumn::make('value')->label('value'),
        ];
    }

    /**
     * @param  Builder<OrganizationPosition>  $query
     * @return Builder<OrganizationPosition>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['organization', 'organizationUnit']);
    }
}
