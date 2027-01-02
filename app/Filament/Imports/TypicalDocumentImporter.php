<?php

namespace App\Filament\Imports;

use App\Enums\TypicalDocumentPart;
use App\Models\TypicalDocument;
use App\Models\TypicalDocumentSection;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;

class TypicalDocumentImporter extends Importer
{
    protected static ?string $model = TypicalDocument::class;

    /** @var TypicalDocument */
    protected ?Model $record;

    /**
     * @return array<ImportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ImportColumn::make('part')
                ->label('Частина')
                ->requiredMapping()
                ->fillRecordUsing(fn (): null => null)
                ->rules(['required', 'integer', 'in:1,2']),
            ImportColumn::make('section')
                ->label('Розділ')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:255', 'regex:/^\d+\.(?!\d)\h*.+$/u'])
                ->relationship(resolveUsing: self::resolveSectionRelationship(...)),
            ImportColumn::make('subsection')
                ->label('Підрозділ')
                ->requiredMapping()
                ->castStateUsing(self::normalizeNullableText(...))
                ->rules(['nullable', 'string', 'max:255', 'regex:/^\d+\.\d+\.\h*.+$/u'])
                ->relationship(resolveUsing: self::resolveSubsectionRelationship(...)),
            ImportColumn::make('number')
                ->label('Номер статті')
                ->requiredMapping()
                ->numeric()
                ->rules(['required', 'integer', 'min:1', 'max:65535']),
            ImportColumn::make('description')
                ->label('Опис')
                ->requiredMapping()
                ->rules(['required', 'string']),
            ImportColumn::make('retention_naf')
                ->label('Строк зберігання (НАФ)')
                ->requiredMapping()
                ->castStateUsing(self::normalizeNullableText(...))
                ->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('retention_non_naf')
                ->label('Строк зберігання (без НАФ)')
                ->requiredMapping()
                ->castStateUsing(self::normalizeNullableText(...))
                ->rules(['nullable', 'string', 'max:255']),
            ImportColumn::make('note')
                ->label('Примітка')
                ->requiredMapping()
                ->castStateUsing(self::normalizeNullableText(...))
                ->rules(['nullable', 'string']),
        ];
    }

    public function resolveRecord(): TypicalDocument
    {
        return TypicalDocument::query()
            ->firstOrNew(['number' => $this->data['number'] ?? null]);
    }

    protected function beforeSave(): void
    {
        $section = $this->record->section;

        if (! $section->exists) {
            $section->save();
            $this->record->section()->associate($section);
        }

        $subsection = $this->record->subsection;

        if ($subsection === null || $subsection->exists) {
            return;
        }

        $subsection->parentSection()->associate($section);
        $subsection->save();
        $this->record->subsection()->associate($subsection);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        return ImportHelper::getCompletedNotificationBody($import);
    }

    private static function normalizeNullableText(mixed $state, mixed $originalState): mixed
    {
        return blank($originalState) ? null : ImportHelper::normalizeNullCastState($state, $originalState);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function resolveSectionRelationship(?string $state, array $data): ?TypicalDocumentSection
    {
        $part = TypicalDocumentPart::tryFrom((int) ($data['part'] ?? 0));

        if ($part === null) {
            return null;
        }

        $sectionLabel = trim((string) $state);

        if (preg_match('/^(?<number>\d+)\.(?!\d)\h*(?<name>.+)$/u', $sectionLabel, $sectionMatches) !== 1) {
            return null;
        }

        return TypicalDocumentSection::query()->firstOrNew([
            'part' => $part->value,
            'number' => (int) $sectionMatches['number'],
            'section_id' => null,
        ], [
            'name' => trim($sectionMatches['name']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function resolveSubsectionRelationship(?string $state, array $data): ?TypicalDocumentSection
    {
        if (blank($state)) {
            return null;
        }

        $sectionLabel = trim((string) ($data['section'] ?? ''));
        $subsectionLabel = trim($state);
        $part = TypicalDocumentPart::tryFrom((int) ($data['part'] ?? 0));
        $sectionMatches = [];
        $subsectionMatches = [];

        if (
            $part === null
            || preg_match('/^(?<number>\d+)\.(?!\d)\h*.+$/u', $sectionLabel, $sectionMatches) !== 1
            || preg_match('/^(?<section>\d+)\.(?<number>\d+)\.\h*(?<name>.+)$/u', $subsectionLabel, $subsectionMatches) !== 1
        ) {
            return null;
        }

        if ((int) $subsectionMatches['section'] !== (int) $sectionMatches['number']) {
            throw new RowImportFailedException('The subsection number does not match the selected section.');
        }

        $rootSection = self::resolveSectionRelationship($sectionLabel, $data);

        if ($rootSection === null) {
            return null;
        }

        if ($rootSection->exists) {
            return $rootSection->subsections()->firstOrNew([
                'part' => $part->value,
                'number' => (int) $subsectionMatches['number'],
            ], [
                'name' => trim($subsectionMatches['name']),
            ]);
        }

        $subsection = new TypicalDocumentSection([
            'part' => $part->value,
            'number' => (int) $subsectionMatches['number'],
            'name' => trim($subsectionMatches['name']),
        ]);
        $subsection->parentSection()->associate($rootSection);

        return $subsection;
    }
}
