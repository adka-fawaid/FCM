<?php

namespace App\Services\Cmf;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocumentWorkbookExportService
{
    const SHEET_NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    const RELATIONSHIP_NAMESPACE = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    const PACKAGE_RELATIONSHIP_NAMESPACE = 'http://schemas.openxmlformats.org/package/2006/relationships';
    const CONTENT_TYPES_NAMESPACE = 'http://schemas.openxmlformats.org/package/2006/content-types';

    private $sheetNames = [
        'cr' => 'CR - Form RFC',
        'cia' => 'CR - Form Analisa Dampak',
        'vld' => 'CR - Validasi',
        'dpr' => 'CR - Deployment Plan',
        'rb' => 'CR - Rollback Plan ',
        'uat' => 'CR - UAT',
        'barb' => 'CR - BA Rollback ',
    ];

    public function create($cr, array $relatedDocuments)
    {
        $templatePath = base_path('Form Change Management.xlsx');
        if (!is_file($templatePath)) {
            throw new RuntimeException('Template Form Change Management.xlsx tidak ditemukan.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'cmf-workbook-');
        if ($temporaryPath === false || !copy($templatePath, $temporaryPath)) {
            throw new RuntimeException('File ekspor Excel tidak dapat disiapkan.');
        }

        $documents = ['cr' => $cr];
        foreach ($relatedDocuments as $type => $items) {
            if ($items && $items->isNotEmpty()) {
                $documents[$type] = $items->first();
            }
        }

        $archive = new ZipArchive();
        if ($archive->open($temporaryPath) !== true) {
            @unlink($temporaryPath);
            throw new RuntimeException('Template Excel tidak dapat dibuka.');
        }

        try {
            $sharedStrings = $this->sharedStrings($archive);
            $workbook = $this->loadXml($archive, 'xl/workbook.xml');
            $relationships = $this->loadXml($archive, 'xl/_rels/workbook.xml.rels');
            $sheetEntries = $this->sheetEntries($workbook, $relationships);
            $catalog = config('cmf.documents');

            foreach ($sheetEntries as $entry) {
                if ($entry['name'] === 'x') {
                    $this->removeWorksheet($archive, $workbook, $relationships, $entry);
                    continue;
                }

                $type = array_search($entry['name'], $this->sheetNames, true);
                if ($type === false) {
                    continue;
                }

                $sheetXml = $this->loadXml($archive, $entry['path']);
                $document = $documents[$type] ?? null;
                $meta = $catalog[$type];

                $this->clearTemplateAnswers($sheetXml, $sharedStrings, $meta);
                if ($document) {
                    $this->fillDocumentSheet($sheetXml, $sharedStrings, $meta, $document, $type);
                }

                $archive->addFromString($entry['path'], $sheetXml->saveXML());
            }

            $archive->addFromString('xl/workbook.xml', $workbook->saveXML());
            $archive->addFromString('xl/_rels/workbook.xml.rels', $relationships->saveXML());
        } catch (\Throwable $exception) {
            $archive->close();
            @unlink($temporaryPath);
            throw $exception;
        }

        $archive->close();

        return $temporaryPath;
    }

    private function sharedStrings(ZipArchive $archive)
    {
        $xml = $this->loadXml($archive, 'xl/sharedStrings.xml');
        $xpath = $this->xpath($xml, self::SHEET_NAMESPACE);
        $strings = [];

        foreach ($xpath->query('//s:si') as $item) {
            $strings[] = $item->textContent;
        }

        return $strings;
    }

    private function loadXml(ZipArchive $archive, $path)
    {
        $contents = $archive->getFromName($path);
        if ($contents === false) {
            throw new RuntimeException('Komponen workbook tidak ditemukan: ' . $path);
        }

        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->preserveWhiteSpace = false;
        $xml->formatOutput = false;
        if (!$xml->loadXML($contents, LIBXML_NONET)) {
            throw new RuntimeException('Komponen workbook tidak valid: ' . $path);
        }

        return $xml;
    }

    private function xpath(DOMDocument $xml, $namespace, $prefix = 's')
    {
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace($prefix, $namespace);

        return $xpath;
    }

    private function sheetEntries(DOMDocument $workbook, DOMDocument $relationships)
    {
        $workbookXPath = $this->xpath($workbook, self::SHEET_NAMESPACE);
        $relationshipXPath = $this->xpath($relationships, self::PACKAGE_RELATIONSHIP_NAMESPACE, 'r');
        $entries = [];

        foreach ($workbookXPath->query('//s:sheets/s:sheet') as $sheet) {
            $relationshipId = $sheet->getAttributeNS(self::RELATIONSHIP_NAMESPACE, 'id');
            $relationship = $relationshipXPath->query('//r:Relationship[@Id="' . $relationshipId . '"]')->item(0);
            if (!$relationship) {
                continue;
            }

            $target = ltrim($relationship->getAttribute('Target'), '/');
            $path = strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
            $entries[] = [
                'name' => $sheet->getAttribute('name'),
                'relationship_id' => $relationshipId,
                'target' => $target,
                'path' => $path,
            ];
        }

        return $entries;
    }

    private function removeWorksheet(ZipArchive $archive, DOMDocument $workbook, DOMDocument $relationships, array $entry)
    {
        $workbookXPath = $this->xpath($workbook, self::SHEET_NAMESPACE);
        $sheet = $workbookXPath->query('//s:sheet[@name="x"]')->item(0);
        if ($sheet && $sheet->parentNode) {
            $sheet->parentNode->removeChild($sheet);
        }

        $relationshipXPath = $this->xpath($relationships, self::PACKAGE_RELATIONSHIP_NAMESPACE, 'r');
        $relationship = $relationshipXPath->query('//r:Relationship[@Id="' . $entry['relationship_id'] . '"]')->item(0);
        if ($relationship && $relationship->parentNode) {
            $relationship->parentNode->removeChild($relationship);
        }

        $contentTypes = $this->loadXml($archive, '[Content_Types].xml');
        $contentTypesXPath = $this->xpath($contentTypes, self::CONTENT_TYPES_NAMESPACE, 'ct');
        $partName = '/' . $entry['path'];
        $override = $contentTypesXPath->query('//ct:Override[@PartName="' . $partName . '"]')->item(0);
        if ($override && $override->parentNode) {
            $override->parentNode->removeChild($override);
        }

        $archive->addFromString('[Content_Types].xml', $contentTypes->saveXML());
        $archive->deleteName($entry['path']);
    }

    private function fillDocumentSheet(DOMDocument $sheet, array $sharedStrings, array $meta, $document, $type)
    {
        $this->writeDocumentNumber($sheet, $sharedStrings, $meta, $document, $type);
        $cursor = ['row' => 1, 'column' => 0];

        foreach ($meta['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                if ($field['type'] === 'table') {
                    $this->writeTableField($sheet, $sharedStrings, $section, $field, data_get($document->data, $field['name'], []), $cursor);
                    continue;
                }

                $labelCell = $this->findLabelCell($sheet, $sharedStrings, $field['label'], $cursor);
                if ($labelCell) {
                    $cursor = $this->cellPosition($labelCell);
                    $cursor['column'] += 1;
                }

                $value = data_get($document->data, $field['name']);
                if (in_array($field['type'], ['radio', 'checkboxes'], true)) {
                    $this->writeChoiceField($sheet, $sharedStrings, $field, $value, $cursor);
                    continue;
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($labelCell) {
                    $target = $this->valueCellForLabel($sheet, $labelCell);
                    if ($target) {
                        $this->setCellValue($sheet, $target, $this->displayValue($value));
                        continue;
                    }
                }

                $this->appendFallbackValue($sheet, $field['label'], $this->displayValue($value));
            }
        }
    }

    private function displayValue($value)
    {
        if (is_array($value)) {
            return implode(', ', array_map('strval', $value));
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }

    private function clearTemplateAnswers(DOMDocument $sheet, array $sharedStrings, array $meta)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $knownValues = $this->knownTemplateValues($meta);

        foreach ($xpath->query('//s:sheetData/s:row/s:c') as $cell) {
            $value = $this->cellText($cell, $sharedStrings);
            if ($value === '') {
                continue;
            }

            $position = $this->cellPosition($cell);
            if ($this->isTemplateLabel($value, $position['column'], $knownValues)) {
                continue;
            }

            $this->clearCell($cell);
        }
    }

    private function knownTemplateValues(array $meta)
    {
        $known = [];
        $known[] = $meta['title'];
        $known[] = $meta['short_title'];

        foreach ($meta['sections'] as $section) {
            $known[] = $section['title'];
            foreach ($section['fields'] as $field) {
                $known[] = $field['label'];
                foreach ($field['options'] ?? [] as $option) {
                    $known[] = $option;
                }
                foreach ($field['columns'] ?? [] as $column) {
                    $known[] = $column['label'];
                    foreach ($column['options'] ?? [] as $option) {
                        $known[] = $option;
                    }
                }
            }
        }

        return array_values(array_filter(array_map([$this, 'normalizeLabel'], $known)));
    }

    private function isTemplateLabel($value, $column, array $knownValues)
    {
        $normalized = $this->normalizeLabel($value);
        if ($normalized === '' || in_array($normalized, $knownValues, true)) {
            return true;
        }

        if (preg_match('/^[a-z]\\.\\s*/i', trim($value)) || preg_match('/^(phapros|change management form|dokumen rencana rollback)/i', trim($value))) {
            return true;
        }

        if ($column <= 2 && mb_strlen($value, 'UTF-8') <= 100) {
            return true;
        }

        foreach ($knownValues as $knownValue) {
            if (mb_strlen($knownValue, 'UTF-8') < 5) {
                continue;
            }
            if (strpos($normalized, $knownValue) !== false) {
                return true;
            }
        }

        return false;
    }

    private function normalizeLabel($value)
    {
        $value = mb_strtolower((string) $value, 'UTF-8');
        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($transliterated !== false) {
            $value = $transliterated;
        }

        $tokens = preg_split('/[^a-z0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
        $ignored = ['nomor', 'dokumen', 'terkait', 'opsional', 'form', 'formulir', 'diisi', 'oleh'];
        $tokens = array_values(array_diff($tokens, $ignored));
        sort($tokens);

        return implode(' ', $tokens);
    }

    private function cellText(DOMElement $cell, array $sharedStrings)
    {
        $type = $cell->getAttribute('t');
        $xpath = $this->xpath($cell->ownerDocument, self::SHEET_NAMESPACE);

        if ($type === 's') {
            $value = $xpath->query('./s:v', $cell)->item(0);
            return $value ? ($sharedStrings[(int) $value->textContent] ?? '') : '';
        }

        if ($type === 'inlineStr') {
            $inline = $xpath->query('./s:is', $cell)->item(0);
            return $inline ? $inline->textContent : '';
        }

        $value = $xpath->query('./s:v', $cell)->item(0);

        return $value ? $value->textContent : '';
    }

    private function clearCell(DOMElement $cell)
    {
        $xpath = $this->xpath($cell->ownerDocument, self::SHEET_NAMESPACE);
        foreach (['./s:v', './s:is'] as $query) {
            $node = $xpath->query($query, $cell)->item(0);
            if ($node) {
                $cell->removeChild($node);
            }
        }
        $cell->removeAttribute('t');
    }

    private function cellPosition($cell)
    {
        $reference = $cell instanceof DOMElement ? $cell->getAttribute('r') : (string) $cell;
        preg_match('/^([A-Z]+)([0-9]+)$/i', $reference, $matches);
        $letters = strtoupper($matches[1] ?? 'A');
        $row = (int) ($matches[2] ?? 1);
        $column = 0;

        for ($index = 0; $index < strlen($letters); $index++) {
            $column = ($column * 26) + (ord($letters[$index]) - 64);
        }

        return ['row' => $row, 'column' => $column, 'reference' => $reference];
    }

    private function columnName($column)
    {
        $name = '';
        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $column = (int) (($column - $remainder - 1) / 26);
        }

        return $name;
    }

    private function writeDocumentNumber(DOMDocument $sheet, array $sharedStrings, array $meta, $document, $type)
    {
        $labels = [
            'cr' => 'Nomor RFC',
            'cia' => 'Nomor CIA',
            'vld' => 'Nomor Validasi',
            'uat' => 'Nomor UAT',
            'dpr' => 'Nomor Deployment',
            'rb' => 'Nomor Rollback Plan',
            'barb' => 'Nomor Berita Acara Rollback',
        ];
        $label = $this->findLabelCell($sheet, $sharedStrings, $labels[$type] ?? 'Nomor Dokumen', ['row' => 1, 'column' => 0]);

        if ($label) {
            $target = $this->valueCellForLabel($sheet, $label);
            if ($target) {
                $this->setCellValue($sheet, $target, $document->document_number);
            }
        }
    }

    private function findLabelCell(DOMDocument $sheet, array $sharedStrings, $label, array $cursor)
    {
        $target = $this->normalizeLabel($label);
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $candidates = [];

        foreach ($xpath->query('//s:sheetData/s:row/s:c') as $cell) {
            $text = $this->cellText($cell, $sharedStrings);
            if ($text === '' || mb_strlen($text, 'UTF-8') > 100) {
                continue;
            }

            $position = $this->cellPosition($cell);
            if ($position['column'] > 10) {
                continue;
            }

            $normalized = $this->normalizeLabel($text);
            $score = $this->labelSimilarity($target, $normalized);
            if ($score < 0.7) {
                continue;
            }

            $position['cell'] = $cell;
            $position['score'] = $score;
            $position['text'] = $text;
            $candidates[] = $position;
        }

        usort($candidates, function ($left, $right) use ($cursor) {
            $leftAfter = ($left['row'] > $cursor['row']) || ($left['row'] === $cursor['row'] && $left['column'] >= $cursor['column']);
            $rightAfter = ($right['row'] > $cursor['row']) || ($right['row'] === $cursor['row'] && $right['column'] >= $cursor['column']);
            if ($leftAfter !== $rightAfter) {
                return $leftAfter ? -1 : 1;
            }
            if ($left['score'] !== $right['score']) {
                return $left['score'] > $right['score'] ? -1 : 1;
            }
            if ($left['row'] !== $right['row']) {
                return $left['row'] <=> $right['row'];
            }

            return $left['column'] <=> $right['column'];
        });

        return $candidates ? $candidates[0]['cell'] : null;
    }

    private function labelSimilarity($left, $right)
    {
        if ($left === $right) {
            return 1;
        }

        $leftTokens = array_filter(explode(' ', $left));
        $rightTokens = array_filter(explode(' ', $right));
        if (!$leftTokens || !$rightTokens) {
            return 0;
        }

        $intersection = count(array_intersect($leftTokens, $rightTokens));
        $union = count(array_unique(array_merge($leftTokens, $rightTokens)));
        $score = $union ? $intersection / $union : 0;

        if (strpos($left, $right) !== false || strpos($right, $left) !== false) {
            $score = max($score, 0.8);
        }

        return $score;
    }

    private function valueCellForLabel(DOMDocument $sheet, DOMElement $labelCell)
    {
        $position = $this->cellPosition($labelCell);
        $merges = $this->mergeRanges($sheet);
        $labelEndColumn = $position['column'];
        foreach ($merges as $merge) {
            if ($position['row'] === $merge['start_row'] && $position['column'] >= $merge['start_column'] && $position['column'] <= $merge['end_column']) {
                $labelEndColumn = $merge['end_column'];
                break;
            }
        }

        $sameRow = array_values(array_filter($merges, function ($merge) use ($position, $labelEndColumn) {
            return $merge['start_row'] === $position['row']
                && $merge['end_row'] === $position['row']
                && $merge['start_column'] > $labelEndColumn;
        }));
        usort($sameRow, function ($left, $right) {
            return $left['start_column'] <=> $right['start_column'];
        });

        if ($sameRow) {
            return $this->cellReference($sameRow[0]['start_column'], $sameRow[0]['start_row']);
        }

        $below = array_values(array_filter($merges, function ($merge) use ($position) {
            return $merge['start_row'] > $position['row']
                && $merge['start_row'] <= $position['row'] + 2
                && $merge['start_column'] === 1;
        }));
        usort($below, function ($left, $right) {
            return $left['start_row'] <=> $right['start_row'];
        });

        if ($below) {
            return $this->cellReference($below[0]['start_column'], $below[0]['start_row']);
        }

        return $this->cellReference($labelEndColumn + 1, $position['row']);
    }

    private function mergeRanges(DOMDocument $sheet)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $ranges = [];

        foreach ($xpath->query('//s:mergeCells/s:mergeCell') as $node) {
            $parts = explode(':', $node->getAttribute('ref'));
            $start = $this->cellPosition($parts[0]);
            $end = $this->cellPosition($parts[1] ?? $parts[0]);
            $ranges[] = [
                'start_row' => $start['row'],
                'end_row' => $end['row'],
                'start_column' => $start['column'],
                'end_column' => $end['column'],
                'node' => $node,
            ];
        }

        return $ranges;
    }

    private function cellReference($column, $row)
    {
        return $this->columnName($column) . (int) $row;
    }

    private function writeChoiceField(DOMDocument $sheet, array $sharedStrings, array $field, $value, array &$cursor)
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        $options = $field['options'] ?? [];
        if (!$options) {
            return;
        }

        if ($field['type'] === 'radio') {
            $choiceCell = $this->findCombinedChoiceCell($sheet, $sharedStrings, $options, $cursor);
            if ($choiceCell) {
                $parts = [];
                foreach ($options as $option) {
                    $mark = (string) $value === (string) $option ? '●' : '○';
                    $parts[] = $mark . ' ' . $option;
                }
                $this->setCellValue($sheet, $choiceCell->getAttribute('r'), implode('     ', $parts));
                $cursor = $this->cellPosition($choiceCell);
                $cursor['column'] += 1;
                return;
            }

            $labelCell = $this->findLabelCell($sheet, $sharedStrings, $field['label'], $cursor);
            if ($labelCell) {
                $target = $this->valueCellForLabel($sheet, $labelCell);
                if ($target) {
                    $this->setCellValue($sheet, $target, (string) $value);
                    $cursor = $this->cellPosition($labelCell);
                    $cursor['column'] += 1;
                    return;
                }
            }

            $this->appendFallbackValue($sheet, $field['label'], (string) $value);
            return;
        }

        $selected = is_array($value) ? array_map('strval', $value) : [(string) $value];
        foreach ($options as $option) {
            $optionCell = $this->findLabelCell($sheet, $sharedStrings, $option, $cursor);
            if (!$optionCell) {
                continue;
            }

            $position = $this->cellPosition($optionCell);
            if ($position['column'] > 1) {
                $marker = $this->cellReference($position['column'] - 1, $position['row']);
                $this->setCellValue($sheet, $marker, in_array((string) $option, $selected, true) ? '✓' : '□');
            }
            $cursor = $position;
            $cursor['column'] += 1;
        }
    }

    private function findCombinedChoiceCell(DOMDocument $sheet, array $sharedStrings, array $options, array $cursor)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $bestCell = null;
        $bestMatches = 1;
        $bestDistance = PHP_INT_MAX;

        foreach ($xpath->query('//s:sheetData/s:row/s:c') as $cell) {
            $text = $this->normalizeLabel($this->cellText($cell, $sharedStrings));
            if ($text === '') {
                continue;
            }

            $position = $this->cellPosition($cell);
            if ($position['row'] < $cursor['row'] || $position['row'] > $cursor['row'] + 4) {
                continue;
            }
            if ($position['row'] === $cursor['row'] && $position['column'] < $cursor['column']) {
                continue;
            }

            $matches = 0;
            foreach ($options as $option) {
                $normalizedOption = $this->normalizeLabel($option);
                if ($normalizedOption !== '' && strpos($text, $normalizedOption) !== false) {
                    $matches += 1;
                }
            }

            $distance = (($position['row'] - $cursor['row']) * 20) + abs($position['column'] - $cursor['column']);
            if ($matches > $bestMatches || ($matches === $bestMatches && $matches > 1 && $distance < $bestDistance)) {
                $bestMatches = $matches;
                $bestDistance = $distance;
                $bestCell = $cell;
            }
        }

        return $bestCell;
    }

    private function writeTableField(DOMDocument $sheet, array $sharedStrings, array $section, array $field, $value, array &$cursor)
    {
        $rows = is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
        if (!$rows) {
            return;
        }

        $columns = $field['columns'] ?? [];
        $header = $this->findTableHeader($sheet, $sharedStrings, $columns, $cursor);
        if (!$header) {
            $this->appendFallbackTable($sheet, $field, $rows);
            return;
        }

        $defaultRows = count($field['default_rows'] ?? []);
        $extraRows = max(0, count($rows) - $defaultRows);
        if ($extraRows > 0 && $defaultRows > 0) {
            $this->insertRowsBefore($sheet, $header['row'] + 1 + $defaultRows, $extraRows, $header['row'] + $defaultRows);
        }

        foreach ($rows as $rowIndex => $row) {
            $targetRow = $header['row'] + 1 + $rowIndex;
            foreach ($columns as $column) {
                $columnIndex = $header['columns'][$column['name']] ?? null;
                if (!$columnIndex) {
                    continue;
                }

                $cellReference = $this->mergedCellReference($sheet, $columnIndex, $targetRow);
                $cellValue = $row[$column['name']] ?? '';
                if ($cellValue !== '' && $cellValue !== null) {
                    $this->setCellValue($sheet, $cellReference, $this->displayValue($cellValue));
                }
            }
        }

        $cursor = ['row' => $header['row'] + count($rows), 'column' => 1];
    }

    private function findTableHeader(DOMDocument $sheet, array $sharedStrings, array $columns, array $cursor)
    {
        if (!$columns) {
            return null;
        }

        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $byRow = [];
        foreach ($xpath->query('//s:sheetData/s:row') as $row) {
            $rowIndex = (int) $row->getAttribute('r');
            if ($rowIndex < $cursor['row']) {
                continue;
            }

            foreach ($xpath->query('./s:c', $row) as $cell) {
                $text = $this->cellText($cell, $sharedStrings);
                if ($text !== '') {
                    $byRow[$rowIndex][] = ['cell' => $cell, 'text' => $text, 'position' => $this->cellPosition($cell)];
                }
            }
        }

        $best = null;
        foreach ($byRow as $rowIndex => $cells) {
            $matchedColumns = [];
            foreach ($columns as $column) {
                $label = $this->normalizeLabel($column['label']);
                foreach ($cells as $cell) {
                    if ($this->labelSimilarity($label, $this->normalizeLabel($cell['text'])) >= 0.72) {
                        $matchedColumns[$column['name']] = $cell['position']['column'];
                        break;
                    }
                }
            }

            if (count($matchedColumns) > count($best['columns'] ?? [])) {
                $best = ['row' => (int) $rowIndex, 'columns' => $matchedColumns];
            }
            if (count($matchedColumns) === count($columns)) {
                return ['row' => (int) $rowIndex, 'columns' => $matchedColumns];
            }
        }

        return $best && count($best['columns']) >= max(1, (int) ceil(count($columns) / 2)) ? $best : null;
    }

    private function mergedCellReference(DOMDocument $sheet, $column, $row)
    {
        foreach ($this->mergeRanges($sheet) as $merge) {
            if ($merge['start_row'] <= $row && $merge['end_row'] >= $row
                && $merge['start_column'] <= $column && $merge['end_column'] >= $column) {
                return $this->cellReference($merge['start_column'], $row);
            }
        }

        return $this->cellReference($column, $row);
    }

    private function insertRowsBefore(DOMDocument $sheet, $insertAt, $count, $sourceRowNumber)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $sheetData = $xpath->query('//s:sheetData')->item(0);
        if (!$sheetData || $count < 1) {
            return;
        }

        for ($insertIndex = 0; $insertIndex < $count; $insertIndex++) {
            $sourceRow = $xpath->query('//s:sheetData/s:row[@r="' . $sourceRowNumber . '"]')->item(0);
            $clonedRow = $sourceRow ? $sourceRow->cloneNode(true) : $sheet->createElementNS(self::SHEET_NAMESPACE, 'row');
            $clonedRow->setAttribute('r', (string) $insertAt);
            $clonedMerges = [];

            foreach ($this->mergeRanges($sheet) as $merge) {
                if ($merge['start_row'] === $sourceRowNumber && $merge['end_row'] === $sourceRowNumber) {
                    $clonedMerges[] = $this->cellReference($merge['start_column'], $insertAt)
                        . ':' . $this->cellReference($merge['end_column'], $insertAt);
                }
            }

            $rows = $xpath->query('//s:sheetData/s:row');
            for ($rowIndex = $rows->length - 1; $rowIndex >= 0; $rowIndex--) {
                $row = $rows->item($rowIndex);
                $currentRow = (int) $row->getAttribute('r');
                if ($currentRow < $insertAt) {
                    continue;
                }

                $row->setAttribute('r', (string) ($currentRow + 1));
                foreach ($xpath->query('./s:c', $row) as $cell) {
                    $position = $this->cellPosition($cell);
                    $cell->setAttribute('r', $this->cellReference($position['column'], $position['row'] + 1));
                }
            }

            foreach ($xpath->query('//s:mergeCells/s:mergeCell') as $mergeCell) {
                $parts = explode(':', $mergeCell->getAttribute('ref'));
                $start = $this->cellPosition($parts[0]);
                $end = $this->cellPosition($parts[1] ?? $parts[0]);
                if ($start['row'] >= $insertAt) {
                    $start['row'] += 1;
                }
                if ($end['row'] >= $insertAt) {
                    $end['row'] += 1;
                }
                $mergeCell->setAttribute('ref', $this->cellReference($start['column'], $start['row'])
                    . ':' . $this->cellReference($end['column'], $end['row']));
            }

            foreach ($xpath->query('./s:c', $clonedRow) as $cell) {
                $position = $this->cellPosition($cell);
                $cell->setAttribute('r', $this->cellReference($position['column'], $insertAt));
                $this->clearCell($cell);
            }

            $insertBefore = null;
            foreach ($xpath->query('./s:row', $sheetData) as $row) {
                if ((int) $row->getAttribute('r') > $insertAt) {
                    $insertBefore = $row;
                    break;
                }
            }
            if ($insertBefore) {
                $sheetData->insertBefore($clonedRow, $insertBefore);
            } else {
                $sheetData->appendChild($clonedRow);
            }

            if ($clonedMerges) {
                $mergeCells = $xpath->query('//s:mergeCells')->item(0);
                if ($mergeCells) {
                    foreach ($clonedMerges as $reference) {
                        $mergeCell = $sheet->createElementNS(self::SHEET_NAMESPACE, 'mergeCell');
                        $mergeCell->setAttribute('ref', $reference);
                        $mergeCells->appendChild($mergeCell);
                    }
                    $mergeCells->setAttribute('count', (string) $mergeCells->childNodes->length);
                }
            }

            $this->increaseDimension($sheet, 1);
            $insertAt += 1;
        }
    }

    private function increaseDimension(DOMDocument $sheet, $amount)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $dimension = $xpath->query('//s:dimension')->item(0);
        if (!$dimension) {
            return;
        }

        $parts = explode(':', $dimension->getAttribute('ref'));
        $end = $this->cellPosition(end($parts));
        $dimension->setAttribute('ref', $parts[0] . ':' . $this->cellReference($end['column'], $end['row'] + $amount));
    }

    private function setCellValue(DOMDocument $sheet, $reference, $value)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $cell = $xpath->query('//s:sheetData/s:row/s:c[@r="' . $reference . '"]')->item(0);
        if (!$cell) {
            $position = $this->cellPosition($reference);
            $sheetData = $xpath->query('//s:sheetData')->item(0);
            $row = $xpath->query('//s:sheetData/s:row[@r="' . $position['row'] . '"]')->item(0);

            if (!$row) {
                $previousMaximum = $this->maxRow($sheet);
                $row = $sheet->createElementNS(self::SHEET_NAMESPACE, 'row');
                $row->setAttribute('r', (string) $position['row']);
                $insertBefore = null;
                foreach ($xpath->query('./s:row', $sheetData) as $candidate) {
                    if ((int) $candidate->getAttribute('r') > $position['row']) {
                        $insertBefore = $candidate;
                        break;
                    }
                }
                if ($insertBefore) {
                    $sheetData->insertBefore($row, $insertBefore);
                } else {
                    $sheetData->appendChild($row);
                }
                if ($position['row'] > $previousMaximum) {
                    $this->increaseDimension($sheet, $position['row'] - $previousMaximum);
                }
            }

            $cell = $sheet->createElementNS(self::SHEET_NAMESPACE, 'c');
            $cell->setAttribute('r', $reference);
            $insertBefore = null;
            foreach ($xpath->query('./s:c', $row) as $candidate) {
                if ($this->cellPosition($candidate)['column'] > $position['column']) {
                    $insertBefore = $candidate;
                    break;
                }
            }
            if ($insertBefore) {
                $row->insertBefore($cell, $insertBefore);
            } else {
                $row->appendChild($cell);
            }
        }

        $this->clearCell($cell);
        $cell->setAttribute('t', 'inlineStr');
        $inlineString = $sheet->createElementNS(self::SHEET_NAMESPACE, 'is');
        $text = $sheet->createElementNS(self::SHEET_NAMESPACE, 't');
        $text->appendChild($sheet->createTextNode((string) $value));
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $inlineString->appendChild($text);
        $cell->appendChild($inlineString);
    }

    private function maxRow(DOMDocument $sheet)
    {
        $xpath = $this->xpath($sheet, self::SHEET_NAMESPACE);
        $maximum = 1;
        foreach ($xpath->query('//s:sheetData/s:row') as $row) {
            $maximum = max($maximum, (int) $row->getAttribute('r'));
        }

        return $maximum;
    }

    private function appendFallbackValue(DOMDocument $sheet, $label, $value)
    {
        $row = $this->maxRow($sheet) + 2;
        $this->setCellValue($sheet, 'A' . $row, $label);
        $this->setCellValue($sheet, 'C' . $row, $value);
    }

    private function appendFallbackTable(DOMDocument $sheet, array $field, array $rows)
    {
        $rowNumber = $this->maxRow($sheet) + 2;
        $this->setCellValue($sheet, 'A' . $rowNumber, $field['label']);
        $headerRow = $rowNumber + 1;
        foreach (array_values($field['columns'] ?? []) as $index => $column) {
            $this->setCellValue($sheet, $this->columnName($index + 1) . $headerRow, $column['label']);
        }

        foreach ($rows as $rowIndex => $values) {
            foreach (array_values($field['columns'] ?? []) as $columnIndex => $column) {
                $this->setCellValue(
                    $sheet,
                    $this->columnName($columnIndex + 1) . ($headerRow + 1 + $rowIndex),
                    $this->displayValue($values[$column['name']] ?? '')
                );
            }
        }
    }

}

