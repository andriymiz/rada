<?php

namespace App\Filament\Exports;

use App\Enums\DatasetRecommendation;
use App\Models\DatasetResource;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Forms\Components\Checkbox;
use Illuminate\Support\Number;

abstract class BaseExporter extends Exporter
{
    protected static string $fileName;

    public function getFileName(Export $export): string
    {
        return static::$fileName;
    }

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

    public function getDatasetResource(Export $export): DatasetResource
    {
        $recommendation = match ($export->exporter) {
            OrganizationExporter::class => DatasetRecommendation::OrganizationsDirectory,
            OrganizationUnitExporter::class => DatasetRecommendation::OrganizationStructure,
            OfficialExporter::class => DatasetRecommendation::OrganizationStructure,
            OrganizationPositionExporter::class => DatasetRecommendation::OrganizationStructure,
            DatasetExporter::class => DatasetRecommendation::DatasetsRegister,
            LegalBaseActExporter::class => DatasetRecommendation::LegalFramework,
            default => throw new \InvalidArgumentException('Unknown exporter: '.$export->exporter),
        };

        return DatasetResource::query()
            ->where('name', $this->getFileName($export).'.csv')
            ->whereHas('dataset', fn ($query) => $query->where('rec_code', $recommendation))
            ->firstOrFail();
    }
}
