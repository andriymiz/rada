<?php

namespace App\Models;

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use Database\Factories\LegalBaseActFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $title
 * @property string $number
 * @property Carbon $date
 * @property string $publication
 * @property LegalBaseActType $type
 * @property string $adopter_name
 * @property string $adopter_id
 * @property LegalBaseActStatus $status
 * @property string $url
 * @property string|null $text
 * @property int $order
 * @property int|null $group_id
 * @property-read string $website_title
 * @property-read LegalBaseGroup|null $group
 */
#[Fillable([
    'title',
    'number',
    'date',
    'publication',
    'type',
    'adopter_name',
    'adopter_id',
    'status',
    'url',
    'text',
    'order',
    'group_id',
])]
class LegalBaseAct extends Model
{
    /** @use HasFactory<LegalBaseActFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (LegalBaseAct $legalBaseAct): void {
            $legalBaseAct->order ??= ((int) static::query()->max('order')) + 1;
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => LegalBaseActStatus::class,
            'type' => LegalBaseActType::class,
        ];
    }

    /** @return Attribute<string, never> */
    protected function websiteTitle(): Attribute
    {
        return Attribute::get(fn (): string => $this->type === LegalBaseActType::Law
            ? "Закону України «{$this->title}»"
            : $this->title);
    }

    /** @return BelongsTo<LegalBaseGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LegalBaseGroup::class, 'group_id');
    }
}
