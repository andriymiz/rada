<?php

use App\Enums\DatasetRecommendation;
use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use App\Filament\Exports\LegalBaseActExporter;
use App\Models\Dataset;
use App\Models\LegalBaseAct;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;

it('exports legal acts using the legalBases CSV schema', function (): void {
    Filament::setCurrentPanel('rada');
    $act = LegalBaseAct::factory()->create([
        'title' => 'Конституція України',
        'number' => '254к/96-ВР',
        'date' => '1996-06-28',
        'publication' => 'Відомості Верховної Ради України',
        'type' => LegalBaseActType::Constitution->value,
        'adopter_name' => 'Верховна Рада України',
        'adopter_id' => '20064120',
        'status' => LegalBaseActStatus::InForce->value,
        'url' => 'https://example.com/constitution',
        'text' => null,
    ]);

    expect(LegalBaseActExporter::test()->export($act))->toBe([
        'Конституція України',
        '254к/96-ВР',
        '1996-06-28',
        'Відомості Верховної Ради України',
        'Конституція України',
        'Верховна Рада України',
        '20064120',
        'Чинний',
        'https://example.com/constitution',
        'null',
    ]);

    expect(collect(LegalBaseActExporter::getColumns())
        ->map(fn (ExportColumn $column): ?string => $column->getLabel())
        ->all())->toBe([
            'legalActTitle',
            'legalActId',
            'legalActDate',
            'legalActPublication',
            'legalActType',
            'legalActAdopterName',
            'legalActAdopterId',
            'legalActStatus',
            'legalActUrl',
            'text',
        ]);
});

it('targets the legal framework dataset resource for portal exports', function (): void {
    $dataset = Dataset::factory()->create([
        'rec_code' => DatasetRecommendation::LegalFramework,
    ]);
    $resource = $dataset->resources()->create([
        'external_id' => 'legal-bases',
        'name' => 'legalBases.csv',
        'format' => 'CSV',
    ]);
    $export = new Export(['exporter' => LegalBaseActExporter::class]);
    $exporter = $export->getExporter([], []);

    if (! $exporter instanceof LegalBaseActExporter) {
        throw new RuntimeException('Unexpected exporter type.');
    }

    expect($exporter->getDatasetResource($export)->is($resource))->toBeTrue();
});
