<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

final class FunctionsActionGroup
{
    /**
     * @param  array<Action|ActionGroup>  $actions
     */
    public static function make(array $actions): ActionGroup
    {
        return ActionGroup::make($actions)
            ->label('Функції')
            ->color('gray')
            ->button();
    }
}
