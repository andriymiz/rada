<?php

namespace App\Filament\Resources\LegalBaseActs;

use App\Filament\Resources\LegalBaseActs\Pages\CreateLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\EditLegalBaseAct;
use App\Filament\Resources\LegalBaseActs\Pages\ListLegalBaseActs;
use App\Filament\Resources\LegalBaseActs\Schemas\LegalBaseActForm;
use App\Filament\Resources\LegalBaseActs\Tables\LegalBaseActsTable;
use App\Models\LegalBaseAct;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LegalBaseActResource extends Resource
{
    protected static ?string $model = LegalBaseAct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Налаштування';

    protected static ?string $navigationLabel = 'Законодавча база';

    protected static ?string $modelLabel = 'нормативно-правовий акт';

    protected static ?string $pluralModelLabel = 'Законодавча база';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return LegalBaseActForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LegalBaseActsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalBaseActs::route('/'),
            'create' => CreateLegalBaseAct::route('/create'),
            'edit' => EditLegalBaseAct::route('/{record}/edit'),
        ];
    }

    public static function portalLinkAction(): Action
    {
        return Action::make('portalLink')
            ->label('На портал')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn (LegalBaseAct $record): string => $record->url)
            ->openUrlInNewTab();
    }
}
