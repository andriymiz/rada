<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;

final class HelpActionGroup
{
    /**
     * @param  array<Action|ActionGroup>  $actions
     */
    public static function make(array $actions): ActionGroup
    {
        return ActionGroup::make($actions)
            ->label('Довідка')
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('gray')
            ->button();
    }
}
