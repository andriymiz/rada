<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Actions\FunctionsActionGroup;
use App\Filament\Concerns\HasRadaBreadcrumbs;
use App\Filament\Exports\OfficialExporter;
use App\Filament\Exports\OrganizationExporter;
use App\Filament\Exports\OrganizationPositionExporter;
use App\Filament\Exports\OrganizationUnitExporter;
use App\Filament\Imports\OfficialImporter;
use App\Filament\Imports\OrganizationImporter;
use App\Filament\Imports\OrganizationPositionImporter;
use App\Filament\Imports\OrganizationUnitImporter;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Employee;
use App\Models\OrganizationPosition;
use App\Models\OrganizationUnit;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListOrganizations extends ListRecords
{
    use HasRadaBreadcrumbs;

    protected static string $resource = OrganizationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            FunctionsActionGroup::make([
                Action::make('import')
                    ->label('Імпорт')
                    ->icon(Heroicon::ArrowUpTray)
                    ->modalDescription('Оберіть тип даних для імпорту:')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->extraModalFooterActions([
                        ImportAction::make('importOrganizations')
                            ->label('Організації')
                            ->pluralModelLabel('організацій')
                            ->importer(OrganizationImporter::class),
                        ImportAction::make('importOrganizationUnits')
                            ->label('Підрозділи')
                            ->pluralModelLabel('підрозділів')
                            ->importer(OrganizationUnitImporter::class),
                        ImportAction::make('importOfficials')
                            ->label('Посадовці')
                            ->pluralModelLabel('посадовців')
                            ->importer(OfficialImporter::class),
                        ImportAction::make('importOrganizationPositions')
                            ->label('Структура')
                            ->pluralModelLabel('записів структури')
                            ->importer(OrganizationPositionImporter::class),
                    ]),
                Action::make('export')
                    ->label('Експорт')
                    ->icon(Heroicon::ArrowDownTray)
                    ->modalDescription('Оберіть тип даних для експорту:')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->extraModalFooterActions([
                        ExportAction::make('exportOrganizations')
                            ->label('Організації')
                            ->pluralModelLabel('організацій')
                            ->exporter(OrganizationExporter::class)
                            ->fileName('organizations')
                            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                                'head.person',
                                'parentOrganization',
                            ])),
                        ExportAction::make('exportOrganizationUnits')
                            ->label('Підрозділи')
                            ->pluralModelLabel('підрозділів')
                            ->exporter(OrganizationUnitExporter::class)
                            ->fileName('organizationUnits')
                            ->modifyQueryUsing(fn (): Builder => OrganizationUnitExporter::modifyQuery(OrganizationUnit::query())),
                        ExportAction::make('exportOfficials')
                            ->label('Посадовці')
                            ->pluralModelLabel('посадовців')
                            ->exporter(OfficialExporter::class)
                            ->fileName('posts')
                            ->modifyQueryUsing(fn (): Builder => OfficialExporter::modifyQuery(Employee::query())),
                        ExportAction::make('exportOrganizationPositions')
                            ->label('Структура')
                            ->pluralModelLabel('записів структури')
                            ->exporter(OrganizationPositionExporter::class)
                            ->fileName('orgStructure')
                            ->modifyQueryUsing(fn (): Builder => OrganizationPositionExporter::modifyQuery(OrganizationPosition::query())),
                    ]),
            ]),
            CreateAction::make(),
        ];
    }
}
