<?php

namespace App\Models;

use Database\Factories\LegalBaseGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property int $order
 */
#[Fillable(['title', 'order'])]
class LegalBaseGroup extends Model
{
    /** @use HasFactory<LegalBaseGroupFactory> */
    use HasFactory;

    /** @return HasMany<LegalBaseAct, $this> */
    public function legalBaseActs(): HasMany
    {
        return $this->hasMany(LegalBaseAct::class, 'group_id');
    }
}
