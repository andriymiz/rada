<?php

namespace App\Filament\Resources\Laws\Widgets;

use App\Enums\LawStatus;
use App\Enums\LawType;
use App\Models\Law;
use Closure;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;

class LawStatsOverview extends StatsOverviewWidget
{
    public const TOTAL_COUNT_CACHE_KEY = 'laws.total_count';

    public const IN_FORCE_COUNT_CACHE_KEY = 'laws.in_force_count';

    public const LAW_COUNT_CACHE_KEY = 'laws.law_count';

    protected static bool $isLazy = true;

    public static function clearCachedCounts(): void
    {
        foreach ([
            self::TOTAL_COUNT_CACHE_KEY,
            self::IN_FORCE_COUNT_CACHE_KEY,
            self::LAW_COUNT_CACHE_KEY,
        ] as $cacheKey) {
            Cache::forget($cacheKey);
        }
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Усього документів', Number::format($this->cachedCount(
                self::TOTAL_COUNT_CACHE_KEY,
                fn (): int => Law::query()->count(),
            ))),
            Stat::make('Чинних документів', Number::format($this->cachedCount(
                self::IN_FORCE_COUNT_CACHE_KEY,
                fn (): int => Law::query()->where('status', LawStatus::InForce->value)->count(),
            ))),
            Stat::make('Законів', Number::format($this->cachedCount(
                self::LAW_COUNT_CACHE_KEY,
                fn (): int => Law::query()->where('type', LawType::Law->value)->count(),
            ))),
        ];
    }

    /**
     * @param  Closure(): int  $count
     */
    private function cachedCount(string $cacheKey, Closure $count): int
    {
        return Cache::remember($cacheKey, now()->addDay(), $count);
    }
}
