<?php

namespace App\Models;

use App\Enums\DeputyStatus;
use Database\Factories\DeputyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Person $person
 * @property-read string $full_name
 * @property-read string $short_name
 * @property int|null $territorial_unit_id
 * @property int|null $number
 * @property DeputyStatus $status
 * @property array<int, string>|null $social_accounts
 * @property string|null $email
 * @property string|null $phone
 * @property array<int, array{name: string, value: string}>|null $additional_contacts
 * @property string|null $address_post_code
 * @property string|null $address_thoroughfare
 * @property string|null $address_locator_designator
 * @property string|null $address_locator_name
 * @property Carbon|null $start_date
 * @property-read TerritorialUnit|null $territorialUnit
 */
#[Fillable([
    'person_id',
    'convocation_id',
    'territorial_unit_id',
    'number',
    'political_party_id',
    'permanent_commission_id',
    'faction_id',
    'voting_identifier',
    'status',
    'start_date',
    'end_date',
    'faction_position',
    'commission_position',
    'area_id',
    'homepage',
    'image',
    'biography',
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
class Deputy extends Model
{
    /** @use HasFactory<DeputyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Deputy $deputy): void {
            if (
                $deputy->permanent_commission_id !== null
                && ! $deputy->permanentCommission()
                    ->where('convocation_id', $deputy->convocation_id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'permanent_commission_id' => 'Постійна комісія має належати до вибраного скликання.',
                ]);
            }

            if (
                $deputy->faction_id !== null
                && ! $deputy->faction()
                    ->where('convocation_id', $deputy->convocation_id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'faction_id' => 'Фракція має належати до вибраного скликання.',
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DeputyStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'social_accounts' => 'array',
            'additional_contacts' => 'array',
        ];
    }

    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => $this->person->full_name);
    }

    /** @return Attribute<string, never> */
    protected function shortName(): Attribute
    {
        return Attribute::get(fn (): string => $this->person->short_name);
    }

    /** @return BelongsTo<Person, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return BelongsTo<Convocation, $this> */
    public function convocation(): BelongsTo
    {
        return $this->belongsTo(Convocation::class);
    }

    /** @return BelongsTo<PoliticalParty, $this> */
    public function politicalParty(): BelongsTo
    {
        return $this->belongsTo(PoliticalParty::class);
    }

    /** @return BelongsTo<Faction, $this> */
    public function faction(): BelongsTo
    {
        return $this->belongsTo(Faction::class);
    }

    /** @return BelongsTo<PermanentCommission, $this> */
    public function permanentCommission(): BelongsTo
    {
        return $this->belongsTo(PermanentCommission::class);
    }

    /** @return BelongsTo<TerritorialUnit, $this> */
    public function territorialUnit(): BelongsTo
    {
        return $this->belongsTo(TerritorialUnit::class, 'territorial_unit_id', 'system_number');
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }
}
