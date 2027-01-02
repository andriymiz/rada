<?php

namespace App\Models;

use App\Enums\TypicalDocumentPart;
use Database\Factories\TypicalDocumentSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property TypicalDocumentPart $part
 * @property int $number
 * @property int|null $section_id
 * @property string $name
 * @property-read TypicalDocumentSection|null $parentSection
 * @property-read Collection<int, TypicalDocumentSection> $subsections
 * @property-read Collection<int, TypicalDocument> $documents
 */
#[Fillable(['part', 'number', 'section_id', 'name'])]
class TypicalDocumentSection extends Model
{
    /** @use HasFactory<TypicalDocumentSectionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'part' => TypicalDocumentPart::class,
        ];
    }

    /** @return BelongsTo<TypicalDocumentSection, $this> */
    public function parentSection(): BelongsTo
    {
        return $this->belongsTo(self::class, 'section_id');
    }

    /** @return HasMany<TypicalDocumentSection, $this> */
    public function subsections(): HasMany
    {
        return $this->hasMany(self::class, 'section_id');
    }

    /** @return HasMany<TypicalDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(TypicalDocument::class, 'section_id');
    }

    /** @return HasMany<TypicalDocument, $this> */
    public function subsectionDocuments(): HasMany
    {
        return $this->hasMany(TypicalDocument::class, 'subsection_id');
    }

    public function fullNumber(): string
    {
        return $this->parentSection === null
            ? (string) $this->number
            : "{$this->parentSection->fullNumber()}.{$this->number}";
    }

    public function displayName(): string
    {
        return "{$this->fullNumber()}. {$this->name}";
    }
}
