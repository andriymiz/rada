<?php

namespace App\Filament\Resources\EdrLegalEntities\Pages;

use App\Enums\EdrFileType;
use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Concerns\HasRadaBreadcrumbs;
use App\Filament\Resources\EdrLegalEntities\EdrLegalEntityResource;
use App\Filament\Resources\EdrLegalEntities\Widgets\EdrLegalEntityStatsOverview;
use App\Jobs\PrepareEdrFileForImport;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEdrLegalEntities extends ListRecords
{
    use HasRadaBreadcrumbs;

    protected static string $resource = EdrLegalEntityResource::class;

    public const EDR_RESOURCE_URL = 'https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/d40cc921-39bb-44fd-be06-dc02589f45c6';

    protected function getHeaderWidgets(): array
    {
        return [
            EdrLegalEntityStatsOverview::class,
        ];
    }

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
            FunctionsActionGroup::make([
                Action::make('import')
                    ->label('Імпорт')
                    ->icon(Heroicon::ArrowUpTray)
                    ->modalHeading('Імпорт юридичних осіб з ЄДР')
                    ->modalDescription('Імпорт юридичних осіб відбуватиметься у фоновому режимі й може зайняти деякий час.')
                    ->modalSubmitActionLabel('Почати імпорт')
                    ->modalCancelActionLabel('Скасувати')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        PrepareEdrFileForImport::dispatch(
                            Filament::auth()->user(),
                            EdrFileType::LegalEntities,
                        );

                        Notification::make()
                            ->title('Імпорт розпочато')
                            ->success()
                            ->send();
                    }),
            ]),
        ];
    }
}
