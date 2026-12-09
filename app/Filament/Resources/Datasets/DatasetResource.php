<?php

namespace App\Filament\Resources\Datasets;

use App\Filament\Resources\Datasets\Pages\EditDataset;
use App\Filament\Resources\Datasets\Pages\ManageDatasets;
use App\Filament\Resources\Datasets\RelationManagers\ResourcesRelationManager;
use App\Filament\Resources\Datasets\Schemas\DatasetForm;
use App\Filament\Resources\Datasets\Tables\DatasetsTable;
use App\Models\Dataset;
use App\Services\OpenDataPortal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnexpectedValueException;

class DatasetResource extends Resource
{
    protected static ?string $model = Dataset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'набір даних';

    protected static ?string $pluralModelLabel = 'Набори даних';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return DatasetForm::configure($schema);
    }

    public static function syncPortalMetadata(Dataset $dataset, OpenDataPortal $portal): void
    {
        try {
            $portal->syncDatasetMetadata($dataset);
        } catch (UnexpectedValueException $exception) {
            Notification::make()
                ->title('Не вдалося завантажити додаткову інформацію')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Додаткову інформацію з порталу оновлено')
            ->success()
            ->send();
    }

    public static function table(Table $table): Table
    {
        return DatasetsTable::configure($table);
    }

    public static function documentationLinkAction(): Action
    {
        return Action::make('documentationLink')
            ->label('Про набір')
            ->icon(Heroicon::OutlinedInformationCircle)
            ->url(fn (Dataset $record): ?string => $record->rec_code?->getExternalLink())
            ->openUrlInNewTab()
            ->visible(fn (Dataset $record): bool => $record->rec_code !== null);
    }

    public static function portalLinkAction(): Action
    {
        return Action::make('portalLink')
            ->label('На портал')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn (Dataset $record): ?string => $record->url)
            ->openUrlInNewTab()
            ->visible(fn (Dataset $record): bool => filled($record->external_id));
    }

    public static function getRelations(): array
    {
        return [
            ResourcesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDatasets::route('/'),
            'edit' => EditDataset::route('/{record}/edit'),
        ];
    }
}
