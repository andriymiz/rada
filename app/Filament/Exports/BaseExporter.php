<?php

namespace App\Filament\Exports;

use App\Enums\DatasetResourceType;
use App\Models\DatasetResource;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Forms\Components\Checkbox;
use Illuminate\Support\Number;

abstract class BaseExporter extends Exporter
{
    public static function getOptionsFormComponents(): array
    {
        return [
            Checkbox::make('upload_to_portal')
                ->label('Автоматично завантажити набір на портал відкритих даних'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return class_basename($export->exporter)
            .' - Успішно експортовано '.Number::format($export->successful_rows)
            .' із '.Number::format($export->total_rows)
            .' '.trans_choice('{1} запис|[2,4] записи|[5,*] записів', $export->total_rows).'.';
    }

    public static function getDatasetResource(Export $export): DatasetResource
    {
        switch ($export->exporter) {
            case OrganizationExporter::class:
                return DatasetResource::query()
                    ->where('name', DatasetResourceType::Organizations)
                    ->first();
            case OrganizationUnitExporter::class:
                return DatasetResource::query()
                    ->where('name', DatasetResourceType::OrganizationUnits)
                    ->first();
            case OfficialExporter::class:
                return DatasetResource::query()
                    ->where('name', DatasetResourceType::Posts)
                    ->first();
            case OrganizationPositionExporter::class:
                return DatasetResource::query()
                    ->where('name', DatasetResourceType::OrganizationStructure)
                    ->firstOrFail();
            case DatasetExporter::class:
                return DatasetResource::query()
                    ->where('name', DatasetResourceType::Register)
                    ->first();
            default:
                throw new \InvalidArgumentException('Unknown exporter: '.$export->exporter);
        }
    }
}
