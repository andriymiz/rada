<?php

namespace App\Filament\Resources\EdrLegalEntities\Pages;

use App\Filament\Actions\HelpActionGroup;
use App\Filament\Concerns\HasRadaBreadcrumbs;
use App\Filament\Resources\EdrLegalEntities\EdrLegalEntityResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEdrLegalEntities extends ListRecords
{
    use HasRadaBreadcrumbs;

    protected static string $resource = EdrLegalEntityResource::class;

    public const EDR_RESOURCE_URL = 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/d40cc921-39bb-44fd-be06-dc02589f45c6';

    protected function getHeaderActions(): array
    {
        return [
            HelpActionGroup::make([
                Action::make('openRegistryResource')
                    ->label('Ресурс набору в ЄДР')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(self::EDR_RESOURCE_URL)
                    ->openUrlInNewTab(),
            ]),
        ];
    }
}
