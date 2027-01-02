<?php

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

use function Pest\Laravel\artisan;

it('tracks text article numbers and merges continuations only within their table', function () {
    $temporaryDocumentPath = tempnam(sys_get_temp_dir(), 'phpword-');

    if ($temporaryDocumentPath === false) {
        throw new RuntimeException('Could not create a temporary DOCX file for the test.');
    }

    $documentPath = $temporaryDocumentPath.'.docx';
    $csvPath = dirname($documentPath).DIRECTORY_SEPARATOR.pathinfo($documentPath, PATHINFO_FILENAME).'.csv';

    if (! rename($temporaryDocumentPath, $documentPath)) {
        unlink($temporaryDocumentPath);
        throw new RuntimeException('Could not prepare a DOCX filename for the test.');
    }

    try {
        $word = new PhpWord;
        $word->addNumberingStyle('articleNumbers', [
            'type' => 'singleLevel',
            'levels' => [[
                'start' => 7,
                'format' => 'decimal',
                'text' => '%1.',
            ]],
        ]);
        $section = $word->addSection();

        $firstTable = $section->addTable();
        $firstTable->addRow();
        $firstTable->addCell()->addText('1. Розділ тесту');
        $firstTable->addRow();
        $firstTable->addCell()->addText('1.1. Підрозділ тесту');
        $firstTable->addRow();
        $firstTable->addCell()->addText('Заголовок');
        $firstTable->addCell()->addText('Перша клітинка');
        $lineBreakCell = $firstTable->addCell();
        $lineBreakCell->addText('Перший');
        $lineBreakCell->addTextBreak();
        $lineBreakCell->addText('рядок');
        $firstTable->addCell()->addPreserveText('Укази{xe "службовий запис"}:');
        $firstTable->addRow();
        $firstTable->addCell(null, ['vMerge' => 'restart'])->addListItemRun(0, 'articleNumbers');
        $firstTable->addCell()->addText('  Друга   клітинка  ');
        $firstTable->addCell()->addText('Пост.');
        $firstTable->addCell()->addText('–');
        $firstTable->addCell()->addText('Перша примітка');
        $firstTable->addRow();
        $firstTable->addCell(null, ['vMerge' => 'continue']);
        $firstTable->addCell()->addText('Підпункт');
        $firstTable->addCell()->addText('5 р.');
        $firstTable->addCell()->addText('3 р.');
        $firstTable->addCell()->addText('Друга примітка');
        $firstTable->addRow();
        $firstTable->addCell()->addText('2. Розділ без підрозділу');
        $firstTable->addRow();
        $firstTable->addCell()->addListItemRun(0, 'articleNumbers');
        $firstTable->addCell()->addText('Наступна стаття');
        $firstTable->addCell()->addTextBreak(3);
        $firstTable->addRow();
        $firstTable->addCell()->addListItemRun(0, 'articleNumbers');
        $firstTable->addCell();
        $firstTable->addCell();
        $firstTable->addRow();
        $firstTable->addCell();
        $firstTable->addCell();
        $firstTable->addCell();
        $firstTable->addRow();
        $firstTable->addCell();
        $firstTable->addRow();
        $firstTable->addCell(null, ['vMerge' => 'restart'])->addText('10.');
        $firstTable->addCell()->addText('Текстовий номер статті');
        $firstTable->addRow();
        $firstTable->addCell(null, ['vMerge' => 'continue']);
        $firstTable->addCell()->addText('Продовження текстової статті');

        $section->addText('Текст між таблицями');

        $secondTable = $section->addTable();
        $secondTable->addRow();
        $secondTable->addCell()->addText('3. Розділ другої частини');
        $secondTable->addRow();
        $secondTable->addCell()->addListItemRun(0, 'articleNumbers');
        $secondTable->addCell()->addText('Стаття з другої таблиці');

        IOFactory::createWriter($word, 'Word2007')->save($documentPath);

        artisan('typical-documents:docx-to-csv', [
            'file' => $documentPath,
        ])->assertExitCode(0);

        $csvFile = fopen($csvPath, 'rb');

        if ($csvFile === false) {
            throw new RuntimeException('The parser did not create a CSV file.');
        }

        expect(fread($csvFile, 3))->toBe("\xEF\xBB\xBF");

        $csvRows = [];
        while (($row = fgetcsv($csvFile, null, ',', '"', '')) !== false) {
            $csvRows[] = $row;
        }

        fclose($csvFile);

        expect($csvRows)->toBe([
            ['part', 'section', 'subsection', 'number', 'description', 'retention_naf', 'retention_non_naf', 'note'],
            ['1', '1. Розділ тесту', '1.1. Підрозділ тесту', '7', "Друга клітинка\nПідпункт", "Пост.\n5 р.", "–\n3 р.", 'Перша примітка'],
            ['1', '2. Розділ без підрозділу', '', '8', 'Наступна стаття', '', '', ''],
            ['1', '2. Розділ без підрозділу', '', '10', "Текстовий номер статті\nПродовження текстової статті", '', '', ''],
            ['2', '3. Розділ другої частини', '', '10', 'Стаття з другої таблиці', '', '', ''],
        ]);
    } finally {
        unlink($documentPath);

        if (file_exists($csvPath)) {
            unlink($csvPath);
        }
    }
});
