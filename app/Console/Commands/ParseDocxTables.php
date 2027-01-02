<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\ListItemRun;
use PhpOffice\PhpWord\Element\PreserveText;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Style;
use PhpOffice\PhpWord\Style\Numbering;
use RuntimeException;

#[Signature('typical-documents:docx-to-csv {file : Path to a DOCX file}')]
#[Description('Parses DOCX tables and creates a CSV file')]
class ParseDocxTables extends Command
{
    public function handle(): int
    {
        $filePath = (string) $this->argument('file');

        $document = IOFactory::createReader('Word2007')->load($filePath);
        $tableIndex = 0;
        /** @var array<int, array<int, array<int, string>>> $rowsToLog */
        $rowsToLog = [];
        $numbers = [];

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (! $element instanceof Table) {
                    continue;
                }

                $tableIndex++;

                if ($tableIndex > 2) {
                    break 2;
                }

                $currentArticleNumber = null;
                $sectionTitle = '';
                $subsectionTitle = '';

                foreach ($element->getRows() as $row) {
                    $rowCells = $row->getCells();
                    $cells = array_map(
                        fn (Cell $cell): string => $this->getCellText($cell),
                        $rowCells,
                    );
                    $hasText = array_filter(
                        $cells,
                        fn (string $cell): bool => trim($cell) !== '',
                    ) !== [];

                    if (count($cells) === 1) {
                        if (! $hasText) {
                            continue;
                        }

                        if (preg_match('/^\d+\.\d+\./u', $cells[0]) === 1) {
                            $subsectionTitle = $cells[0];
                        } elseif (preg_match('/^\d+\./u', $cells[0]) === 1) {
                            $sectionTitle = $cells[0];
                            $subsectionTitle = '';
                        } else {
                            throw new RuntimeException("Could not determine section from [{$cells[0]}].");
                        }

                        continue;
                    }

                    $firstCell = $rowCells[0] ?? null;
                    if ($firstCell !== null) {
                        $merge = $firstCell->getStyle()?->getVMerge();
                        $listItem = null;
                        $cellText = trim($cells[0] ?? '');
                        $hasTextArticleNumber = preg_match('/^(\d+)\./u', $cellText, $textArticleNumber) === 1;

                        foreach ($firstCell->getElements() as $child) {
                            if ($child instanceof ListItemRun) {
                                $listItem = $child;

                                break;
                            }
                        }

                        if ($listItem instanceof ListItemRun && ($merge !== 'continue' || $currentArticleNumber === null)) {
                            $currentArticleNumber = $this->getListItemNumber($listItem, $numbers);
                        } elseif ($hasTextArticleNumber) {
                            $currentArticleNumber = $textArticleNumber[1].'.';
                        }

                        if ($currentArticleNumber !== null && ($merge === 'continue' || $listItem instanceof ListItemRun) && ! $hasTextArticleNumber) {
                            $cells[0] = $currentArticleNumber.($cellText === '' ? '' : " {$cellText}");
                        }
                    }

                    if (! $hasText) {
                        continue;
                    }

                    array_unshift($cells, $sectionTitle, $subsectionTitle);

                    if (preg_match('/^(\d+)\./u', $cells[2] ?? '', $matches) === 1) {
                        $recordIndex = (int) $matches[1];

                        if (array_key_exists($recordIndex, $rowsToLog[$tableIndex] ?? [])) {
                            $existingCells = $rowsToLog[$tableIndex][$recordIndex];
                            array_pop($existingCells);

                            foreach ([3, 4, 5] as $columnIndex) {
                                $newText = $cells[$columnIndex] ?? '';

                                if ($newText !== '') {
                                    $existingCells[$columnIndex] = $this->appendText(
                                        $existingCells[$columnIndex] ?? '',
                                        $newText,
                                    );
                                }
                            }

                            $existingCells[] = (string) $tableIndex;
                            $rowsToLog[$tableIndex][$recordIndex] = $existingCells;

                            continue;
                        }
                    } else {
                        continue;
                    }

                    $cells[] = (string) $tableIndex;
                    $rowsToLog[$tableIndex][$recordIndex] = $cells;
                }
            }
        }

        $rowCount = array_sum(array_map('count', $rowsToLog));
        $outputPath = dirname($filePath).DIRECTORY_SEPARATOR.pathinfo($filePath, PATHINFO_FILENAME).'.csv';
        $csvFile = fopen($outputPath, 'wb');

        if ($csvFile === false) {
            throw new RuntimeException("Could not create CSV file [{$outputPath}].");
        }

        try {
            if (fwrite($csvFile, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException("Could not write the CSV byte-order mark to [{$outputPath}].");
            }

            $headers = [
                'part',
                'section',
                'subsection',
                'number',
                'description',
                'retention_naf',
                'retention_non_naf',
                'note',
            ];

            if (fputcsv($csvFile, $headers, ',', '"', '', "\r\n") === false) {
                throw new RuntimeException("Could not write the CSV header to [{$outputPath}].");
            }

            foreach ($rowsToLog as $tableRows) {
                foreach ($tableRows as $cells) {
                    $part = array_pop($cells);

                    if (! is_string($part)) {
                        throw new RuntimeException('A parsed row is missing its table index.');
                    }

                    if (preg_match('/^(\d+)\./u', $cells[2] ?? '', $numberMatches) !== 1) {
                        throw new RuntimeException('A parsed row is missing its article number.');
                    }

                    $cells[2] = $numberMatches[1];
                    $csvRow = array_slice(array_pad($cells, count($headers) - 1, ''), 0, count($headers) - 1);
                    array_unshift($csvRow, $part);

                    if (fputcsv($csvFile, $csvRow, ',', '"', '', "\r\n") === false) {
                        throw new RuntimeException("Could not write a CSV row to [{$outputPath}].");
                    }
                }
            }
        } finally {
            fclose($csvFile);
        }

        $this->components->info("Оброблено рядків: {$rowCount}. CSV: {$outputPath}");

        return self::SUCCESS;
    }

    private function appendText(string $existingText, string $newText): string
    {
        if ($newText === '') {
            return $existingText;
        }

        return $existingText === '' ? $newText : "{$existingText}\n{$newText}";
    }

    private function getCellText(Cell $cell): string
    {
        $texts = array_map(
            fn (AbstractElement $element): string => $this->getElementText($element),
            $cell->getElements(),
        );

        $text = implode(' ', array_filter($texts, fn (string $text): bool => trim($text) !== ''));

        return trim(preg_replace('/ {2,}/u', ' ', $text) ?? $text);
    }

    /**
     * @param  array<string, int>  $numbers
     */
    private function getListItemNumber(ListItemRun $listItem, array &$numbers): string
    {
        $numberingStyleName = $listItem->getStyle()->getNumStyle();
        $numberingStyle = Style::getStyle($numberingStyleName);

        if (! $numberingStyle instanceof Numbering) {
            throw new RuntimeException("Numbering style [{$numberingStyleName}] was not found.");
        }

        $depth = $listItem->getDepth();
        $level = $numberingStyle->getLevels()[$depth] ?? null;

        if ($level === null || $level->getFormat() !== 'decimal') {
            throw new RuntimeException("A decimal numbering level was not found for [{$numberingStyleName}].");
        }

        $key = "{$numberingStyleName}:{$depth}";
        $number = ($numbers[$key] ?? $level->getStart() - 1) + 1;
        $numbers[$key] = $number;
        $label = $level->getText();
        $placeholder = '%'.($depth + 1);

        if (! is_string($label) || ! str_contains($label, $placeholder)) {
            throw new RuntimeException("A numbering label was not found for [{$numberingStyleName}].");
        }

        return str_replace($placeholder, (string) $number, $label);
    }

    private function getElementText(AbstractElement $element): string
    {
        if ($element instanceof TextBreak) {
            return ' ';
        }

        if ($element instanceof Text) {
            return $element->getText() ?? '';
        }

        if ($element instanceof PreserveText) {
            $text = $element->getText();

            if (is_array($text)) {
                return implode('', array_filter(
                    $text,
                    fn (mixed $fragment): bool => is_string($fragment)
                        && (! str_starts_with($fragment, '{') || ! str_ends_with($fragment, '}')),
                ));
            }

            return is_string($text) ? $text : '';
        }

        if (method_exists($element, 'getElements')) {
            return implode('', array_map(
                fn (AbstractElement $child): string => $this->getElementText($child),
                $element->getElements(),
            ));
        }

        if (method_exists($element, 'getText')) {
            $text = $element->getText();

            return is_string($text) ? $text : '';
        }

        return '';
    }
}
