<?php

namespace App\Models;

use Database\Factories\OrganizationPositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $order
 * @property string $name
 * @property string $value
 * @property int $organization_id
 * @property int|null $unit_id
 * @property string|null $unit_name
 * @property-read Organization $organization
 * @property-read OrganizationUnit|null $organizationUnit
 */
#[Fillable([
    'order',
    'organization_id',
    'unit_id',
    'unit_name',
    'name',
    'value',
])]
class OrganizationPosition extends Model
{
    /** @use HasFactory<OrganizationPositionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (OrganizationPosition $position): void {
            if (blank($position->order)) {
                $position->order = ((int) static::query()
                    ->where('organization_id', $position->organization_id)
                    ->max('order')) + 1;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'value' => 'decimal:2',
        ];
    }

    /** @return Attribute<non-falsy-string, never> */
    protected function uid(): Attribute
    {
        return Attribute::get(fn () => $this->organization->edrpou.'-'.$this->order);
    }

    /** @return Attribute<string, never> */
    protected function displayUnitName(): Attribute
    {
        return Attribute::get(fn () => $this->organizationUnit->full_name ?? $this->unit_name);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<OrganizationUnit, $this> */
    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'unit_id');
    }
}
