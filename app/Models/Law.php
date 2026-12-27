<?php

namespace App\Models;

use App\Enums\LawStatus;
use App\Enums\LawType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $number
 * @property string $title
 * @property LawStatus $status
 * @property LawType $type
 * @property int $adopter_id
 * @property Carbon|null $adopter_date
 * @property string|null $adopter_number
 * @property Carbon|null $current_edition_date
 * @property-read LawOrganization $adopter
 */
#[Fillable([
    'id',
    'number',
    'title',
    'status',
    'type',
    'adopter_id',
    'adopter_date',
    'adopter_number',
    'current_edition_date',
])]
class Law extends Model
{
    public const TOTAL_COUNT_CACHE_KEY = 'laws.total_count';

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
            'status' => LawStatus::class,
            'type' => LawType::class,
            'adopter_date' => 'date',
            'current_edition_date' => 'date',
        ];
    }

    /** @return BelongsTo<LawOrganization, $this> */
    public function adopter(): BelongsTo
    {
        return $this->belongsTo(LawOrganization::class, 'adopter_id');
    }
}
