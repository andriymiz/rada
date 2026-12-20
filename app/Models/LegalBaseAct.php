<?php

namespace App\Models;

use App\Enums\LegalBaseActStatus;
use App\Enums\LegalBaseActType;
use Database\Factories\LegalBaseActFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
}
