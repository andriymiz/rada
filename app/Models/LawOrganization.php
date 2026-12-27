<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $short_name
 * @property string|null $genitive_name
 * @property string|null $edrpou
 */
#[Fillable([
    'id',
    'name',
    'short_name',
    'genitive_name',
    'edrpou',
])]
class LawOrganization extends Model
{
    public $incrementing = false;

    protected $keyType = 'int';

    /** @return HasMany<Law, $this> */
    public function laws(): HasMany
    {
        return $this->hasMany(Law::class, 'adopter_id');
    }
}
