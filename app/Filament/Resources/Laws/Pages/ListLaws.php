<?php

namespace App\Filament\Resources\Laws\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Actions\HelpActionGroup;
use App\Filament\Resources\Laws\LawResource;
use App\Filament\Resources\Laws\Widgets\LawStatsOverview;
use App\Jobs\ImportLaws;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use LogicException;

class ListLaws extends ListRecords
{
    protected static string $resource = LawResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            LawStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            HelpActionGroup::make([
                Action::make('help')
                    ->label('Пошук законодавства')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url('https://zakon.rada.gov.ua/laws/main')
                    ->openUrlInNewTab(),
            ]),
            FunctionsActionGroup::make([
                Action::make('import')
                    ->label('Імпорт')
                    ->icon(Heroicon::ArrowUpTray)
                    ->modalHeading('Імпорт законодавства України')
                    ->modalDescription('Спочатку буде імпортовано довідник органів, потім записи законодавства. Імпорт відбувається у фоновому режимі.')
                    ->modalSubmitActionLabel('Почати імпорт')
                    ->modalCancelActionLabel('Скасувати')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $user = Filament::auth()->user();

                        if (! $user instanceof User) {
                            throw new LogicException('Для імпорту законодавства потрібен авторизований користувач.');
                        }

                        ImportLaws::dispatch($user);

                        Notification::make()
                            ->title('Імпорт законодавства розпочато')
                            ->success()
                            ->send();
                    }),
            ]),
        ];
    }
}
