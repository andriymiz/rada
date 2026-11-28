<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property bool $is_post
 * @property array<int, string>|null $social_accounts
 * @property string|null $email
 * @property string|null $phone
 * @property array<int, array{name: string, value: string}>|null $additional_contacts
 * @property string|null $address_post_code
 * @property string|null $address_thoroughfare
 * @property string|null $address_locator_designator
 * @property string|null $address_locator_name
 * @property int|null $territorial_unit_id
 * @property-read TerritorialUnit|null $territorialUnit
 */
#[Fillable([
    'person_id',
    'organization_id',
    'territorial_unit_id',
    'position',
    'is_post',
    'image',
    'homepage',
    'social_accounts',
    'email',
    'phone',
    'additional_contacts',
    'address_post_code',
    'address_thoroughfare',
    'address_locator_designator',
    'address_locator_name',
    'opening_hours',
    'availability_restriction',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $table = 'employees';

    protected function casts(): array
    {
        return [
            'is_post' => 'boolean',
            'social_accounts' => 'array',
            'additional_contacts' => 'array',
        ];
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<TerritorialUnit, $this> */
    public function territorialUnit(): BelongsTo
    {
        return $this->belongsTo(TerritorialUnit::class, 'territorial_unit_id', 'system_number');
    }

    /** @return HasMany<OrganizationUnit, $this> */
    public function headedUnits(): HasMany
    {
        return $this->hasMany(OrganizationUnit::class, 'head_id');
    }
}
