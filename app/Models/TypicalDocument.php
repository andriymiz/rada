<?php

namespace App\Models;

use Database\Factories\TypicalDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $section_id
 * @property int|null $subsection_id
 * @property int $number
 * @property string $description
 * @property string|null $retention_naf
 * @property string|null $retention_non_naf
 * @property string|null $note
 * @property-read TypicalDocumentSection $section
 * @property-read TypicalDocumentSection|null $subsection
 */
#[Fillable([
    'section_id',
    'subsection_id',
    'number',
    'description',
    'retention_naf',
    'retention_non_naf',
    'note',
])]
class TypicalDocument extends Model
{
    /** @use HasFactory<TypicalDocumentFactory> */
    use HasFactory;

    /** @return BelongsTo<TypicalDocumentSection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(TypicalDocumentSection::class, 'section_id');
    }

    /** @return BelongsTo<TypicalDocumentSection, $this> */
    public function subsection(): BelongsTo
    {
        return $this->belongsTo(TypicalDocumentSection::class, 'subsection_id');
    }
}
