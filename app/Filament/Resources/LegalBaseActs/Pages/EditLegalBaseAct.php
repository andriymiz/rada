<?php

namespace App\Filament\Resources\LegalBaseActs\Pages;

use App\Filament\Resources\LegalBaseActs\LegalBaseActResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLegalBaseAct extends EditRecord
{
    protected static string $resource = LegalBaseActResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
