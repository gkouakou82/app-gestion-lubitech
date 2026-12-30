<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetReader
{
    /**
     * Lit un fichier Excel / tableur (.xlsx, .ods, .csv, .txt, .xml, .xls HTML/XML)
     * et retourne un tableau 2D de chaînes (lignes x colonnes), avec propagation des cellules fusionnées.
     *
     * @return array<int, array<int, string>>
     */
    public static function read(string $path, ?string $originalExtension = null): array
    {
        $ext = strtolower((string) ($originalExtension ?: pathinfo($path, PATHINFO_EXTENSION)));
        $raw = (string) file_get_contents($path);

        if ($raw === '') {
            return [];
        }

        // Détection automatique par signature binaire (PK = ZIP pour .xlsx / .ods)
        if (str_starts_with($raw, "PK\x03\x04")) {
            $zip = new ZipArchive;
            if ($zip->open($path) === true) {
                $hasXlsx = $zip->locateName('xl/workbook.xml') !== false
                    || $zip->locateName('xl/worksheets/sheet1.xml') !== false;
                $hasOds = $zip->locateName('content.xml') !== false;
                $zip->close();

                if ($hasXlsx) {
                    return self::readXlsx($path);
                }
                if ($hasOds) {
                    return self::readOds($path);
                }
            }
        }

        $trimmed = ltrim($raw);

        // Export Excel HTML (.xls généré par ERP / PHP / navigateur)
        if (stripos($trimmed, '<table') !== false || stripos($trimmed, '<html') !== false) {
            $rows = self::readHtmlTable($raw);
            if ($rows !== []) {
                return $rows;
            }
        }

        // Export Excel SpreadsheetML XML (.xml / .xls XML)
        if (str_starts_with($trimmed, '<?xml') || stripos($trimmed, '<Workbook') !== false) {
            $rows = self::readSpreadsheetMl($raw);
            if ($rows !== []) {
                return $rows;
            }
        }

        // Fichier binaire OLE2 (.xls très ancien Excel 97-2003)
        if (str_starts_with($raw, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            throw new RuntimeException(
                'Ce fichier est un ancien format Excel binaire (.xls 97-2003). Ouvrez-le dans Excel puis cliquez sur « Enregistrer sous → Classeur Excel (.xlsx) » ou « CSV UTF-8 (.csv) » avant de l’importer.'
            );
        }

        if (in_array($ext, ['csv', 'txt', 'tsv', ''], true) || ! str_contains($raw, "\x00")) {
            return self::readDelimitedText($raw);
        }

        throw new RuntimeException('Format de fichier non reconnu. Utilisez un fichier Excel (.xlsx, .ods, .xml) ou CSV/TXT.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Impossible d’ouvrir le fichier .xlsx.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx instanceof SimpleXMLElement) {
                $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        // Trouve la première feuille de calcul disponible
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Aucune feuille trouvée dans le classeur Excel (.xlsx).');
        }

        $xml = @simplexml_load_string($sheetXml);
        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('Feuille Excel (.xlsx) illisible.');
        }

        $grid = [];
        $maxCol = 0;

        if (isset($xml->sheetData->row)) {
            foreach ($xml->sheetData->row as $row) {
                $rowIndex = (int) ($row['r'] ?? (count($grid) + 1));
                foreach ($row->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? self::columnLettersToIndex($ref) : count($grid[$rowIndex] ?? []);
                    $type = (string) ($cell['t'] ?? '');
                    $value = '';

                    if ($type === 's') {
                        $idx = (int) ($cell->v ?? 0);
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $grid[$rowIndex][$colIndex] = trim($value);
                    if ($colIndex > $maxCol) {
                        $maxCol = $colIndex;
                    }
                }
            }
        }

        // Propagation des cellules fusionnées (<mergeCells>)
        if (isset($xml->mergeCells->mergeCell)) {
            foreach ($xml->mergeCells->mergeCell as $merge) {
                $range = (string) ($merge['ref'] ?? '');
                if (! str_contains($range, ':')) {
                    continue;
                }
                [$startRef, $endRef] = explode(':', $range, 2);
                $startCol = self::columnLettersToIndex($startRef);
                $endCol = self::columnLettersToIndex($endRef);
                $startRow = (int) preg_replace('/[^0-9]/', '', $startRef);
                $endRow = (int) preg_replace('/[^0-9]/', '', $endRef);
                $masterVal = $grid[$startRow][$startCol] ?? '';

                if ($masterVal === '') {
                    continue;
                }

                for ($r = $startRow; $r <= $endRow; $r++) {
                    for ($c = $startCol; $c <= $endCol; $c++) {
                        if (($grid[$r][$c] ?? '') === '') {
                            $grid[$r][$c] = $masterVal;
                        }
                    }
                }
            }
        }

        if ($grid === []) {
            return [];
        }

        ksort($grid);
        $rows = [];
        foreach ($grid as $rowCells) {
            $line = [];
            $hasAny = false;
            for ($c = 0; $c <= $maxCol; $c++) {
                $val = trim((string) ($rowCells[$c] ?? ''));
                if ($val !== '') {
                    $hasAny = true;
                }
                $line[] = $val;
            }
            if ($hasAny) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readOds(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Impossible d’ouvrir le fichier .ods.');
        }

        $contentXml = $zip->getFromName('content.xml');
        $zip->close();

        if ($contentXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($contentXml);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $tableNs = 'urn:oasis:names:tc:opendocument:xmlns:table:1.0';
        $textNs = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
        $rows = [];

        foreach ($xml->xpath('//table:table[1]/table:table-row') ?: [] as $rowNode) {
            $line = [];
            $hasAny = false;
            foreach ($rowNode->children($tableNs) as $cellNode) {
                $attrs = $cellNode->attributes($tableNs);
                $repeat = max(1, min(50, (int) ($attrs['number-columns-repeated'] ?? 1)));
                $texts = [];
                foreach ($cellNode->children($textNs) as $p) {
                    $texts[] = trim((string) $p);
                }
                $val = trim(implode("\n", array_filter($texts, fn ($t) => $t !== '')));
                for ($i = 0; $i < $repeat; $i++) {
                    $line[] = $val;
                    if ($val !== '') {
                        $hasAny = true;
                    }
                }
            }
            if ($hasAny) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readHtmlTable(string $html): array
    {
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        $rows = [];
        foreach ($dom->getElementsByTagName('tr') as $tr) {
            $line = [];
            $hasAny = false;
            foreach ($tr->childNodes as $cell) {
                if (! in_array(strtolower($cell->nodeName), ['td', 'th'], true)) {
                    continue;
                }
                $val = trim((string) preg_replace('/[ \t]+/', ' ', $cell->textContent));
                if ($val !== '') {
                    $hasAny = true;
                }
                $line[] = $val;
            }
            if ($hasAny) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readSpreadsheetMl(string $xmlString): array
    {
        $xml = @simplexml_load_string($xmlString);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $rows = [];

        foreach ($xml->xpath('//ss:Worksheet[1]//ss:Table/ss:Row') ?: [] as $rowNode) {
            $line = [];
            $hasAny = false;
            foreach ($rowNode->children('urn:schemas-microsoft-com:office:spreadsheet') as $cell) {
                $val = trim((string) ($cell->Data ?? ''));
                if ($val !== '') {
                    $hasAny = true;
                }
                $line[] = $val;
            }
            if ($hasAny) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readDelimitedText(string $raw): array
    {
        $raw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $sampleLines = array_slice(preg_split('/\r\n|\r|\n/', $raw) ?: [], 0, 15);
        $sample = implode("\n", $sampleLines);
        $delimiter = ',';
        $counts = [
            ';' => substr_count($sample, ';'),
            "\t" => substr_count($sample, "\t"),
            ',' => substr_count($sample, ','),
        ];
        arsort($counts);
        $best = array_key_first($counts);
        if ($best !== null && $counts[$best] > 0) {
            $delimiter = $best;
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $raw);
        rewind($stream);

        $rows = [];
        while (($data = fgetcsv($stream, 0, $delimiter)) !== false) {
            $line = array_map(fn ($v) => trim((string) $v), $data);
            if (array_filter($line, fn ($v) => $v !== '') !== []) {
                $rows[] = $line;
            }
        }
        fclose($stream);

        return $rows;
    }

    private static function columnLettersToIndex(string $cellRef): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $cellRef));
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}
