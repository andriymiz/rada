<?php

namespace App\Filament\Resources\EdrLegalEntities\Widgets;

use App\Enums\EdrLegalEntityStatus;
use App\Models\EdrLegalEntity;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;

class EdrLegalEntityStatsOverview extends StatsOverviewWidget
{
    public const TOTAL_COUNT_CACHE_KEY = 'edr_legal_entities.total_count';

    public const REGISTERED_COUNT_CACHE_KEY = 'edr_legal_entities.registered_count';

    protected static bool $isLazy = true;

    public static function clearCachedCounts(): void
    {
        Cache::forget(self::TOTAL_COUNT_CACHE_KEY);
        Cache::forget(self::REGISTERED_COUNT_CACHE_KEY);
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Усього юридичних осіб', Number::format(Cache::remember(
                self::TOTAL_COUNT_CACHE_KEY,
                now()->addDay(),
                fn (): int => EdrLegalEntity::query()->count(),
            ))),
            Stat::make('Зареєстровані', Number::format(Cache::remember(
                self::REGISTERED_COUNT_CACHE_KEY,
                now()->addDay(),
                fn (): int => EdrLegalEntity::query()
                    ->where('status', EdrLegalEntityStatus::Registered->value)
                    ->count(),
            ))),
        ];
    }
}
