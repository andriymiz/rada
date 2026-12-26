<?php

use App\Enums\DatasetRecommendation;
use App\Enums\DatasetUpdateFrequency;
use App\Enums\EdrLegalEntityStatus;
use App\Filament\Exports\DatasetExporter;
use App\Filament\Exports\OfficialExporter;
use App\Filament\Exports\OrganizationExporter;
use App\Filament\Exports\OrganizationPositionExporter;
use App\Filament\Exports\OrganizationUnitExporter;
use App\Filament\Resources\Datasets\Pages\ManageDatasets;
use App\Jobs\UploadDataset;
use App\Models\Dataset;
use App\Models\DatasetResource;
use App\Models\EdrLegalEntity;
use App\Models\Organization;
use App\Models\User;
use App\Services\OpenDataPortal;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\ContentGenerators\CsvExportContentGenerator;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Jobs\CompleteExport;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use League\Csv\Bom;
use League\Csv\Reader;
use Psr\Http\Message\StreamInterface;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('rada');
    $this->actingAs(User::factory()->admin()->create());
});

function exporterMetadata(array $overrides = []): array
{
    return array_replace([
        'description' => 'Опис набору.',
        'accrual_periodicity' => DatasetUpdateFrequency::Yearly->value,
        'keywords' => ['реєстр'],
        'purpose' => 'Підстава.',
        'contact_point_name' => 'Контакт порталу',
        'contact_point_email' => 'portal@example.gov.ua',
    ], $overrides);
}

it('exports dataset rows using the open data register schema', function (): void {
    config(['services.open_data.base_url' => 'https://data.gov.ua']);

    EdrLegalEntity::query()->create([
        'edrpou' => '04058410',
        'name' => 'ЗБОРІВСЬКА МІСЬКА РАДА',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $publisher = Organization::factory()->create([
        'edrpou' => '04058410',
    ]);
    $dataset = Dataset::factory()
        ->for($publisher, 'publisher')
        ->create([
            'external_id' => 'c65f219b-4f4e-4e51-8dc6-7a1df3001252',
            'title' => 'Реєстр',
            'rec_code' => DatasetRecommendation::LocalDeputies,
        ]);
    $dataset->resources()->createMany([
        [
            'external_id' => 'csv-resource',
            'name' => 'deputies.csv',
            'format' => 'CSV',
        ],
        [
            'external_id' => 'json-resource',
            'name' => 'posts.csv',
            'format' => 'JSON',
        ],
        [
            'external_id' => 'csv-copy',
            'name' => 'organizations.csv',
            'format' => 'CSV',
        ],
    ]);
    Http::preventStrayRequests();
    $dataset->meta()->create(exporterMetadata([
        'description' => 'Перелік наборів даних розпорядника.',
        'accrual_periodicity' => DatasetUpdateFrequency::Yearly->value,
        'keywords' => ['реєстр', 'набори даних'],
        'purpose' => 'Закон України «Про доступ до публічної інформації».',
        'contact_point_name' => 'Контакт порталу',
        'contact_point_email' => 'portal@example.gov.ua',
    ]));
    $dataset->load(['meta', 'publisher']);

    expect(DatasetExporter::test()->export($dataset))->toBe([
        'c65f219b-4f4e-4e51-8dc6-7a1df3001252',
        'Дані про депутатів місцевих рад, зокрема контактна інформація та графік прийому',
        'Перелік наборів даних розпорядника.',
        'Щороку',
        'реєстр, набори даних',
        'Закон України «Про доступ до публічної інформації».',
        'https://data.gov.ua/dataset/c65f219b-4f4e-4e51-8dc6-7a1df3001252',
        'CSV, JSON',
        'ЗБОРІВСЬКА МІСЬКА РАДА',
        '04058410',
        'Контакт порталу',
        'portal@example.gov.ua',
    ]);
});

it('selects organization export resources from the matching recommended dataset', function (
    string $exporterClass,
    string $resourceName,
    DatasetRecommendation $recommendation,
): void {
    Dataset::factory()->create(['rec_code' => DatasetRecommendation::DatasetsRegister])
        ->resources()
        ->create([
            'external_id' => 'resource-from-other-dataset',
            'name' => $resourceName,
        ]);

    $dataset = Dataset::factory()->create(['rec_code' => $recommendation]);
    $expectedResource = $dataset->resources()->create([
        'external_id' => 'expected-resource',
        'name' => $resourceName,
    ]);

    $export = new Export(['exporter' => $exporterClass]);

    expect($export->getExporter([], [])->getDatasetResource($export)->is($expectedResource))->toBeTrue();
})->with([
    'organizations' => [OrganizationExporter::class, 'organizations.csv', DatasetRecommendation::OrganizationsDirectory],
    'organization units' => [OrganizationUnitExporter::class, 'organizationalUnits.csv', DatasetRecommendation::OrganizationStructure],
    'officials' => [OfficialExporter::class, 'posts.csv', DatasetRecommendation::OrganizationStructure],
    'organization positions' => [OrganizationPositionExporter::class, 'orgStructure.csv', DatasetRecommendation::OrganizationStructure],
]);

it('exports metadata contact values without using the responsible official', function (): void {
    $publisher = Organization::factory()->create([
        'edrpou' => 'null',
    ]);
    $dataset = Dataset::factory()
        ->for($publisher, 'publisher')
        ->create([
            'external_id' => 'c65f219b-4f4e-4e51-8dc6-7a1df3001253',
        ]);
    $dataset->meta()->create(exporterMetadata([
        'contact_point_name' => 'Контакт із метаданих',
        'contact_point_email' => 'metadata@example.gov.ua',
    ]));
    $dataset->load(['meta', 'publisher']);

    expect(array_slice(DatasetExporter::test()->export($dataset), 9))
        ->toBe([
            'null',
            'Контакт із метаданих',
            'metadata@example.gov.ua',
        ]);
});

it('exports dataset metadata stored in its related record', function (): void {
    $dataset = Dataset::factory()->create([
        'external_id' => 'c65f219b-4f4e-4e51-8dc6-7a1df3001252',
        'title' => 'Коротка назва',
    ]);
    $dataset->meta()->create(exporterMetadata([
        'description' => 'Опис із порталу',
        'accrual_periodicity' => 'once a year',
        'keywords' => ['реєстр', 'дані'],
        'purpose' => 'Підстава.',
    ]));
    $dataset->load(['meta', 'publisher']);

    expect(array_slice(DatasetExporter::test()->export($dataset), 1, 7))->toBe([
        'Коротка назва',
        'Опис із порталу',
        'Щороку',
        'реєстр, дані',
        'Підстава.',
        'https://data.gov.ua/dataset/c65f219b-4f4e-4e51-8dc6-7a1df3001252',
        'null',
    ]);
});

it('exports contact information from the related metadata when present', function (): void {
    $dataset = Dataset::factory()->create([
        'external_id' => 'c65f219b-4f4e-4e51-8dc6-7a1df3001254',
    ]);
    $dataset->meta()->create(exporterMetadata([
        'contact_point_name' => 'Контакт порталу',
        'contact_point_email' => 'portal-contact@example.gov.ua',
    ]));
    $dataset->load(['meta', 'publisher']);

    expect(array_slice(DatasetExporter::test()->export($dataset), 10))
        ->toBe(['Контакт порталу', 'portal-contact@example.gov.ua']);
});

it('exports only the complete register schema as a CSV resource', function (): void {
    livewire(ManageDatasets::class)
        ->assertActionExists('export', fn (ExportAction $action): bool => $action->getExporter() === DatasetExporter::class
            && $action->getFileName(new Export) === null
            && $action->getFormats() === [ExportFormat::Csv])
        ->assertActionDoesNotExist('publishRegister');

    $export = new Export(['exporter' => DatasetExporter::class]);

    expect($export->getExporter([], [])->getFileName($export))->toBe('register');
});

it('uploads a completed dataset export when the option is selected', function (): void {
    config(['queue.default' => 'sync']);
    config(['services.open_data.base_url' => 'https://data.gov.ua', 'services.open_data.api_token' => 'test-token']);
    Storage::fake('local');
    Queue::fake([UploadDataset::class]);
    Log::spy();
    Http::preventStrayRequests();
    Http::fake([
        'data.gov.ua/api/3/action/resource_patch' => function (Request $request) {
            $upload = collect($request->data())->first(fn (array $part): bool => $part['name'] === 'upload');
            $export = Export::query()->sole();
            $contents = implode('', iterator_to_array(app(CsvExportContentGenerator::class)($export)));
            $body = $request->toPsrRequest()->getBody()->getContents();
            expect($upload['contents'])->toBeInstanceOf(StreamInterface::class)
                ->and($body)->toContain($contents)
                ->and($request->hasHeader('Content-Length'))->toBeFalse()
                ->and($request->header('Transfer-Encoding'))->toBe(['chunked']);

            return Http::response([
                'success' => true,
                'result' => ['id' => 'register-resource'],
            ]);
        },
    ]);
    $userId = auth()->id();

    EdrLegalEntity::query()->create([
        'edrpou' => '04058410',
        'name' => 'Розпорядник',
        'opf' => 'УСТАНОВА',
        'status' => EdrLegalEntityStatus::Registered,
    ]);
    $publisher = Organization::factory()->create(['edrpou' => '04058410']);
    $first = Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => 'first-id',
        'title' => 'Перший набір',
        'rec_code' => DatasetRecommendation::DatasetsRegister,
    ]);
    $first->meta()->create(exporterMetadata(['contact_point_email' => 'updated@example.gov.ua']));
    $first->resources()->create([
        'external_id' => 'csv-resource',
        'name' => 'deputies.csv',
        'format' => 'CSV',
    ]);
    DatasetResource::factory()->for($first)->create([
        'external_id' => 'register-resource',
        'name' => 'register.csv',
        'format' => 'CSV',
    ]);
    $second = Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => 'second-id',
        'title' => 'Другий набір',
    ]);
    $second->meta()->create(exporterMetadata());
    Dataset::factory()->for($publisher, 'publisher')->create(['external_id' => 'missing-meta']);
    $missingId = Dataset::factory()->for($publisher, 'publisher')->create(['external_id' => null]);
    $missingId->meta()->create(exporterMetadata());

    livewire(ManageDatasets::class)
        ->callAction('export', data: ['upload_to_portal' => true])
        ->assertNotified();

    $export = Export::query()->sole();
    expect($export->file_name)->toBe('register')
        ->and($export->user_id)->toBe($userId)
        ->and((bool) $export->upload_to_portal)->toBeTrue()
        ->and($export->total_rows)->toBe(2)
        ->and($export->processed_rows)->toBe(2)
        ->and($export->successful_rows)->toBe(2)
        ->and($export->completed_at)->not->toBeNull();
    Queue::assertPushed(UploadDataset::class, fn (UploadDataset $job): bool => $job->export->is($export));
    $job = Queue::pushed(UploadDataset::class)->first();
    unserialize(serialize($job))->handle(app(OpenDataPortal::class));

    $notification = $export->user->notifications()
        ->where('data->title', 'Ресурс успішно завантажено')
        ->sole();
    expect($notification->data['format'])->toBe('filament')
        ->and($notification->data['status'])->toBe('success')
        ->and($notification->data['actions'][0]['label'])->toBe('Переглянути на порталі')
        ->and($notification->data['actions'][0]['url'])->toBe('https://data.gov.ua/dataset/first-id/resource/register-resource')
        ->and($notification->data['actions'][0]['shouldOpenUrlInNewTab'])->toBeTrue();

    $contents = implode('', iterator_to_array(app(CsvExportContentGenerator::class)($export)));
    Storage::disk('local')->assertMissing($export->getFileDirectory().'/register.csv');
    expect($contents)->toStartWith(Bom::Utf8->value);
    $csv = Reader::fromString($contents);
    $csv->setHeaderOffset(0);
    expect($csv->getHeader())->toBe([
        'uid', 'title', 'description', 'accrualPeriodicity', 'keywords', 'purpose',
        'url', 'distributionFormat', 'publisherName', 'publisherId', 'contactPointName', 'contactPointEmail',
    ]);
    $rows = array_values(iterator_to_array($csv->getRecords()));
    expect($rows)->toHaveCount(2)
        ->and(array_column($rows, 'uid'))->toBe(['first-id', 'second-id'])
        ->and($rows[0]['contactPointEmail'])->toBe('updated@example.gov.ua')
        ->and($rows[0]['distributionFormat'])->toBe('CSV')
        ->and($rows[1]['title'])->toBe('Другий набір');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://data.gov.ua/api/3/action/resource_patch'
        && $request->hasHeader('Authorization', 'test-token')
        && $request->hasFile('upload', filename: 'register.csv')
        && collect($request->data())->contains(fn (array $part): bool => $part['name'] === 'id' && $part['contents'] === 'register-resource'));
});

it('notifies the export owner and fails the job when portal upload throws', function (bool $resourceExists): void {
    config(['services.open_data.base_url' => 'https://data.gov.ua', 'services.open_data.api_token' => 'test-token']);
    Storage::fake('local');
    Http::preventStrayRequests();
    Http::fake(['data.gov.ua/api/3/action/resource_patch' => Http::response([], 500)]);

    $owner = User::factory()->admin()->create();
    $export = new Export([
        'file_disk' => 'local',
        'exporter' => DatasetExporter::class,
        'total_rows' => 1,
        'user_id' => $owner->id,
    ]);
    $export->save();
    Storage::disk('local')->put($export->getFileDirectory().'/headers.csv', "uid\n");

    if ($resourceExists) {
        DatasetResource::factory()
            ->for(Dataset::factory()->create(['rec_code' => DatasetRecommendation::DatasetsRegister]))
            ->create(['name' => 'register.csv', 'external_id' => 'register-resource']);
    }

    (new UploadDataset($export))->handle(app(OpenDataPortal::class));
    // expect(fn () => (new UploadDataset($export))->handle(app(OpenDataPortal::class)));

    $notification = $owner->notifications()->sole();
    expect($notification->data['title'])->toBe('Помилка завантаження набору даних на портал')
        ->and($notification->data['status'])->toBe('danger')
        ->and($notification->data['format'])->toBe('filament')
        ->and(auth()->user()->notifications()->count())->toBe(0);
})->with([true, false]);

it('does not prepare a portal register when the upload option is unchecked or absent', function (array $options): void {
    config(['queue.default' => 'sync']);
    Storage::fake('local');
    Queue::fake([UploadDataset::class]);
    $publisher = Organization::factory()->create();
    $dataset = Dataset::factory()->for($publisher, 'publisher')->create(['external_id' => 'first-id']);
    $dataset->meta()->create(exporterMetadata());
    $datasetWithoutExternalId = Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => null,
        'title' => 'Набір без зовнішнього ідентифікатора',
    ]);
    $datasetWithoutExternalId->meta()->create(exporterMetadata());
    Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => 'missing-meta',
        'title' => 'Набір без метаданих',
    ]);

    livewire(ManageDatasets::class)
        ->callAction('export', data: $options)
        ->assertNotified();

    $export = Export::query()->sole();
    expect((bool) $export->upload_to_portal)->toBeFalse()
        ->and($export->total_rows)->toBe(3);
    Storage::disk('local')->assertMissing($export->getFileDirectory().'/register.csv');
    $contents = implode('', iterator_to_array(app(CsvExportContentGenerator::class)($export)));
    expect($contents)->toContain('first-id')
        ->toContain('Набір без зовнішнього ідентифікатора');
    Queue::assertNotPushed(UploadDataset::class);
})->with([[['upload_to_portal' => false]], [[]]]);

it('uploads the filtered export when portal upload is selected', function (): void {
    config(['queue.default' => 'sync', 'services.open_data.base_url' => 'https://data.gov.ua', 'services.open_data.api_token' => 'test-token']);
    Storage::fake('local');
    Queue::fake([UploadDataset::class]);
    Http::preventStrayRequests();
    Http::fake([
        'data.gov.ua/api/3/action/resource_patch' => function (Request $request) {
            $body = $request->toPsrRequest()->getBody()->getContents();
            expect($body)->toContain('included-id')->not->toContain('excluded-id');

            return Http::response(['success' => true, 'result' => ['id' => 'register-resource']]);
        },
    ]);
    $publisher = Organization::factory()->create();
    $included = Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => 'included-id',
        'title' => 'Included dataset',
        'rec_code' => DatasetRecommendation::DatasetsRegister,
    ]);
    $included->meta()->create(exporterMetadata());
    $excluded = Dataset::factory()->for($publisher, 'publisher')->create([
        'external_id' => 'excluded-id',
        'title' => 'Other dataset',
        'rec_code' => DatasetRecommendation::LocalDeputies,
    ]);
    $excluded->meta()->create(exporterMetadata());
    $excluded->resources()->create([
        'external_id' => 'other-register-resource',
        'name' => 'register.csv',
    ]);
    DatasetResource::factory()->for($included)->create(['name' => 'register.csv', 'external_id' => 'register-resource']);

    livewire(ManageDatasets::class)
        ->searchTable('Included dataset')
        ->callAction('export', data: ['upload_to_portal' => true])
        ->assertNotified();

    Queue::assertPushed(UploadDataset::class);
    $job = Queue::pushed(UploadDataset::class)->first();
    $job->handle(app(OpenDataPortal::class));
    Storage::disk('local')->assertMissing($job->export->getFileDirectory().'/register.csv');
    Http::assertSent(fn (Request $request): bool => collect($request->data())
        ->contains(fn (array $part): bool => $part['name'] === 'id' && $part['contents'] === 'register-resource'));
});

it('uses the saved upload decision when the completion job is serialized', function (bool $uploadToPortal): void {
    config(['queue.default' => 'sync']);
    Queue::fake([UploadDataset::class]);
    $export = new Export([
        'file_disk' => 'local',
        'exporter' => DatasetExporter::class,
        'total_rows' => 1,
        'processed_rows' => 1,
        'successful_rows' => 1,
        'user_id' => auth()->id(),
    ]);
    $export->options(['upload_to_portal' => $uploadToPortal])->save();
    expect((bool) $export->fresh()->upload_to_portal)->toBe($uploadToPortal);
    $job = app(CompleteExport::class, [
        'export' => $export,
        'columnMap' => [],
        'formats' => [],
        'options' => ['upload_to_portal' => ! $uploadToPortal],
        'authGuard' => 'web',
    ]);

    unserialize(serialize($job))->handle();

    if ($uploadToPortal) {
        Queue::assertPushed(UploadDataset::class);
    } else {
        Queue::assertNotPushed(UploadDataset::class);
    }
})->with([true, false]);

it('streams CSV chunks in order without creating a register file on retries', function (): void {
    Storage::fake('local');
    Queue::fake([UploadDataset::class]);
    config(['services.open_data.base_url' => 'https://data.gov.ua', 'services.open_data.api_token' => 'test-token']);
    Http::preventStrayRequests();
    $first = str_repeat('a', 20000)."\n";
    Http::fake([
        'data.gov.ua/api/3/action/resource_patch' => function (Request $request) use ($first) {
            $body = $request->toPsrRequest()->getBody()->getContents();
            expect($body)->toContain("uid\n{$first}second\n")
                ->not->toContain('ignored')
                ->and($request->hasHeader('Content-Length'))->toBeFalse()
                ->and($request->header('Transfer-Encoding'))->toBe(['chunked']);

            return Http::response(['success' => true, 'result' => ['id' => 'register-resource']]);
        },
    ]);
    DatasetResource::factory()
        ->for(Dataset::factory()->create(['rec_code' => DatasetRecommendation::DatasetsRegister]))
        ->create(['name' => 'register.csv', 'external_id' => 'register-resource']);
    $export = new Export([
        'file_disk' => 'local',
        'exporter' => DatasetExporter::class,
        'total_rows' => 2,
        'processed_rows' => 2,
        'successful_rows' => 2,
        'user_id' => auth()->id(),
    ]);
    $export->options(['upload_to_portal' => true])->save();
    $directory = $export->getFileDirectory();
    $disk = Storage::disk('local');
    $disk->put($directory.'/headers.csv', "uid\n");
    $disk->put($directory.'/0000000000000001.csv', $first);
    $disk->put($directory.'/0000000000000002.csv', "second\n");
    $disk->put($directory.'/0000000000000003.csv', '');
    $disk->put($directory.'/ignored.txt', 'ignored');
    $disk->put($directory.'/otherheaders.csv', 'ignored');

    $export->touch('completed_at');

    Queue::assertPushed(UploadDataset::class);
    $job = Queue::pushed(UploadDataset::class)->first();
    $restoredJob = unserialize(serialize($job));
    $restoredJob->handle(app(OpenDataPortal::class));
    $restoredJob->handle(app(OpenDataPortal::class));

    $disk->assertMissing($directory.'/register.csv');
    expect(implode('', iterator_to_array(app(CsvExportContentGenerator::class)($export))))->toBe("uid\n{$first}second\n");
    Http::assertSentCount(2);
});

it('does not prepare a register when exported records are incomplete', function (int $processedRows, int $successfulRows): void {
    config(['queue.default' => 'sync']);
    Storage::fake('local');
    Queue::fake([UploadDataset::class]);
    Log::spy();
    $export = new Export([
        'file_disk' => 'local',
        'exporter' => DatasetExporter::class,
        'total_rows' => 2,
        'processed_rows' => $processedRows,
        'successful_rows' => $successfulRows,
        'user_id' => auth()->id(),
    ]);
    $export->options(['upload_to_portal' => true])->save();

    $export->touch('completed_at');

    Storage::disk('local')->assertMissing($export->getFileDirectory().'/register.csv');
    Queue::assertNotPushed(UploadDataset::class);
})->with([[2, 1], [1, 1]]);

it('does not log updates that do not fill the completion timestamp', function (): void {
    Queue::fake([UploadDataset::class]);
    $export = new Export([
        'file_disk' => 'local',
        'exporter' => DatasetExporter::class,
        'total_rows' => 1,
        'user_id' => auth()->id(),
        'completed_at' => now()->subDay(),
    ]);
    $export->options(['upload_to_portal' => true])->save();
    Log::spy();

    $export->update(['file_name' => 'register']);
    $export->touch('completed_at');
    $export->update(['completed_at' => null]);

    Log::shouldNotHaveReceived('info');
    Queue::assertNotPushed(UploadDataset::class);
});

it('shows a concise completion message with exported and total row counts', function (): void {
    $export = new Export([
        'exporter' => DatasetExporter::class,
        'successful_rows' => 8,
        'total_rows' => 10,
    ]);

    expect(DatasetExporter::getCompletedNotificationBody($export))
        ->toBe('DatasetExporter - Успішно експортовано 8 із 10 записів.');
});
