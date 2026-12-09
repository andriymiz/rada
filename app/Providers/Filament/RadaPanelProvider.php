<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\RadaLogin;
use App\Filament\Pages\RadaDashboard;
use App\Filament\RadaPanelTheme;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class RadaPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        FilamentTimezone::set('Europe/Kyiv');

        Table::configureUsing(function (Table $table): void {
            $table
                ->paginationMode(PaginationMode::Default)
                ->defaultDateDisplayFormat('d.m.Y')
                ->defaultDateTimeDisplayFormat('d.m.Y H:i')
                ->searchable(false);
        });
        Schema::configureUsing(function (Schema $schema): void {
            $schema
                ->defaultDateDisplayFormat('d.m.Y')
                ->defaultDateTimeDisplayFormat('d.m.Y H:i');
        });
        DateTimePicker::configureUsing(function (DateTimePicker $picker): void {
            $picker
                ->defaultDateDisplayFormat('d.m.Y')
                ->defaultDateTimeDisplayFormat('d.m.Y H:i')
                ->defaultDateTimeWithSecondsDisplayFormat('d.m.Y H:i:s');
        });
        Select::configureUsing(function (Select $select): void {
            $select->native(false)->searchable(false);
        });
        EditAction::configureUsing(function (EditAction $action): void {
            $action->iconButton();
        });
        ViewAction::configureUsing(function (ViewAction $action): void {
            $action->iconButton();
        });
        DeleteAction::configureUsing(function (DeleteAction $action): void {
            $action->iconButton()->color('primary');
        });
        DetachAction::configureUsing(function (DetachAction $action): void {
            $action->iconButton();
        });
        CreateAction::configureUsing(function (CreateAction $action): void {
            $action->label('Додати');
        });
        ImportAction::configureUsing(function (ImportAction $action): void {
            $action->label('Імпорт');
        });
        ExportAction::configureUsing(function (ExportAction $action): void {
            $action->label('Експорт')
                ->formats([ExportFormat::Csv]);
        });
        ExportColumn::configureUsing(function (ExportColumn $column): void {
            $column->default('null')->preventFormulaInjection();
        });
        ImportColumn::configureUsing(function (ImportColumn $column): void {
            $column->requiredMapping();
        });
        Repeater::configureUsing(function (Repeater $repeater): void {
            $repeater->reorderable(false)
                ->addAction(fn (Action $action) => $action->label('Додати'));
        });
    }

    public function panel(Panel $panel): Panel
    {
        return RadaPanelTheme::apply($panel)
            ->default()
            ->id('rada')
            ->path('panel')
            ->login(RadaLogin::class)
            ->breadcrumbs(hasNavigationHierarchy: true)
            ->databaseNotifications()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                RadaDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
