<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $order
 * @property-read non-falsy-string $uid
 * @property bool $has_public_post
 * @property int|null $position_id
 * @property array<int, string>|null $social_accounts
 * @property string|null $email
 * @property string|null $phone
 * @property array<int, array{name: string, value: string}>|null $additional_contacts
 * @property-read OrganizationPosition|null $organizationPosition
 */
#[Fillable([
    'person_id',
    'organization_id',
    'position_id',
    'order',
    'position',
    'has_public_post',
    'image',
    'homepage',
    'social_accounts',
    'email',
    'phone',
    'additional_contacts',
    'opening_hours',
    'availability_restriction',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $table = 'employees';

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            if (blank($employee->order)) {
                $employee->order = ((int) static::query()
                    ->where('organization_id', $employee->organization_id)
                    ->max('order')) + 1;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'has_public_post' => 'boolean',
            'social_accounts' => 'array',
            'additional_contacts' => 'array',
        ];
    }

    /** @return Attribute<non-falsy-string, never> */
    protected function uid(): Attribute
    {
        return Attribute::get(fn (): string => $this->organization->edrpou.'-'.$this->order);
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

    /** @return BelongsTo<OrganizationPosition, $this> */
    public function organizationPosition(): BelongsTo
    {
        return $this->belongsTo(OrganizationPosition::class, 'position_id');
    }

    /** @return HasMany<OrganizationUnit, $this> */
    public function headedUnits(): HasMany
    {
        return $this->hasMany(OrganizationUnit::class, 'head_id');
    }
}
