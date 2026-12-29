<?php

namespace App\Filament\Resources\TerritorialUnits\Widgets;

use App\Models\Organization;
use App\Models\TerritorialUnit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;

class TerritorialUnitStatsOverview extends StatsOverviewWidget
{
    public const TOTAL_COUNT_CACHE_KEY = 'territorial_units_total_count';

    protected static bool $isLazy = true;

    public static function canView(): bool
    {
        return Organization::query()->exists();
    }

    protected function getStats(): array
    {
        $organization = Organization::query()
            ->orderBy('id')
            ->with('territorialUnit.parent.parent.parent')
            ->firstOrFail();

        Gate::authorize('view', $organization);

        $community = $organization->territorialUnit?->parent;
        $oblast = $community?->parent?->parent;
        $settlementCount = $community === null
            ? 0
            : TerritorialUnit::query()
                ->whereBelongsTo($community, 'parent')
                ->whereLevel(4)
                ->count();
        $communityCount = $oblast === null
            ? 0
            : TerritorialUnit::query()
                ->whereLevel(3)
                ->whereHas('parent.parent', function (Builder $query) use ($oblast): void {
                    $query->whereKey($oblast->getKey());
                })
                ->count();
        $communityDescription = $community === null
            ? 'Громаду не визначено'
            : "{$community->name} громада";
        $oblastDescription = $oblast === null
            ? 'Область не визначена'
            : "{$oblast->name} область";

        return [
            Stat::make('Усього', Number::format(Cache::remember(
                self::TOTAL_COUNT_CACHE_KEY,
                now()->addDay(),
                fn (): int => TerritorialUnit::query()->count(),
            )))
                ->description('територіальних одиниць'),
            Stat::make($oblastDescription, Number::format($communityCount))
                ->description('громад'),
            Stat::make($communityDescription, Number::format($settlementCount))
                ->description('населених пунктів'),
        ];
    }
}
