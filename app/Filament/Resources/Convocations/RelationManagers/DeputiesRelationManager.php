<?php

namespace App\Filament\Resources\Convocations\RelationManagers;

use App\Filament\Exports\DeputyExporter;
use App\Filament\Imports\DeputyImporter;
use App\Filament\Resources\Deputies\Schemas\DeputyForm;
use App\Filament\Resources\Deputies\Tables\DeputiesTable;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeputiesRelationManager extends RelationManager
{
    protected static string $relationship = 'deputies';

    protected static ?string $title = 'Депутати';

    protected static ?string $recordTitleAttribute = 'short_name';

    public function table(Table $table): Table
    {
        return DeputiesTable::configure($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['person', 'politicalParty']))
            ->headerActions([
                ActionGroup::make([
                    ImportAction::make()
                        ->pluralModelLabel('депутатів')
                        ->importer(DeputyImporter::class)
                        ->options(fn (): array => [
                            'convocationId' => $this->getOwnerRecord()->getKey(),
                            'convocation' => $this->getOwnerRecord(),
                        ]),
                    ExportAction::make()
                        ->pluralModelLabel('депутатів')
                        ->exporter(DeputyExporter::class)
                        ->fileName('deputies'),
                ])
                    ->label('Функції')
                    ->color('gray')
                    ->button(),
                CreateAction::make()->schema(DeputyForm::components()),
            ])
            ->recordActions([
                EditAction::make()->schema(DeputyForm::components()),
                DeleteAction::make(),
            ]);
    }
}
