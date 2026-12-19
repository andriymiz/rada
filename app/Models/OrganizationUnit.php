<?php

namespace App\Models;

use Database\Factories\OrganizationUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $order
 * @property-read non-falsy-string $uid
 * @property string|null $address_thoroughfare
 * @property string|null $address_locator_designator
 * @property string|null $address_locator_name
 * @property string|null $address_post_code
 */
#[Fillable([
    'order', 'organization_id', 'head_id', 'parent_unit_id', 'full_name', 'short_name', 'description',
    'constituent_doc', 'homepage', 'territorial_unit_id', 'contact_point', 'email', 'phone', 'additional_contacts',
    'address_post_code', 'address_thoroughfare', 'address_locator_designator', 'address_locator_name',
    'opening_hours', 'availability_restriction',
])]
class OrganizationUnit extends Model
{
    /** @use HasFactory<OrganizationUnitFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (OrganizationUnit $unit): void {
            if (blank($unit->order)) {
                $unit->order = ((int) static::query()
                    ->where('organization_id', $unit->organization_id)
                    ->max('order')) + 1;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'additional_contacts' => 'array',
        ];
    }

    /** @return Attribute<non-falsy-string, never> */
    protected function uid(): Attribute
    {
        return Attribute::get(fn (): string => $this->organization->edrpou.'-'.$this->order);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function head(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'head_id');
    }

    /** @return BelongsTo<TerritorialUnit, $this> */
    public function territorialUnit(): BelongsTo
    {
        return $this->belongsTo(TerritorialUnit::class, 'territorial_unit_id', 'system_number');
    }

    /** @return BelongsTo<OrganizationUnit, $this> */
    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'parent_unit_id');
    }

    /** @return HasMany<OrganizationUnit, $this> */
    public function childUnits(): HasMany
    {
        return $this->hasMany(OrganizationUnit::class, 'parent_unit_id');
    }

    /** @return HasMany<OrganizationPosition, $this> */
    public function organizationPositions(): HasMany
    {
        return $this->hasMany(OrganizationPosition::class, 'unit_id');
    }
}
