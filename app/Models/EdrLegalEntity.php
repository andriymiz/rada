<?php

namespace App\Models;

use App\Enums\EdrLegalEntityStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $name
 * @property string|null $short_name
 * @property string $edrpou
 * @property string $opf
 * @property EdrLegalEntityStatus $status
 * @property string|null $registration
 * @property string|null $purpose
 * @property array<int, string>|null $founders
 * @property array<int, string>|null $signers
 * @property string|null $managing_paper
 */
#[Fillable([
    'id',
    'name',
    'short_name',
    'edrpou',
    'opf',
    'status',
    'registration',
    'purpose',
    'founders',
    'signers',
    'managing_paper',
])]
class EdrLegalEntity extends Model
{
    public const TOTAL_COUNT_CACHE_KEY = 'edr_legal_entities.total_count';

    public static function cachedTotalCount(): int
    {
        return Cache::remember(
            self::TOTAL_COUNT_CACHE_KEY,
            now()->addDay(),
            fn (): int => static::query()->count(),
        );
    }

    public static function clearCachedTotalCount(): void
    {
        Cache::forget(self::TOTAL_COUNT_CACHE_KEY);
    }

    protected function casts(): array
    {
        return [
            'founders' => 'array',
            'signers' => 'array',
            'status' => EdrLegalEntityStatus::class,
        ];
    }
}
