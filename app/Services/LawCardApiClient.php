<?php

namespace App\Services;

use App\Models\Law;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LawCardApiClient
{
    private const CACHE_TTL_HOURS = 6;

    /**
     * @return array<string, mixed>
     */
    public function getDetails(Law $law): array
    {
        return Cache::remember(
            'law-card-api-details:'.$law->getKey(),
            now()->addHours(self::CACHE_TTL_HOURS),
            fn (): array => Http::withUserAgent('OpenData')
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->get("https://data.rada.gov.ua/laws/card/{$law->number}.json")
                ->throw()
                ->json(),
        );
    }

    public function forget(Law $law): void
    {
        Cache::forget('law-card-api-details:'.$law->getKey());
    }
}
