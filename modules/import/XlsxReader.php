<?php
/**
 * Native PHP .xlsx reader using ZipArchive + SimpleXMLElement (zero Composer dependencies).
 * Supports shared strings, Excel serial dates, and multi-sheet parsing.
 */

class XlsxReader
{
    /**
     * Parse an .xlsx file into an associative map of [sheetName => array<int, array<int, string>>].
     *
     * @return array<string, array<int, array<int, string>>>
     */
    public static function readFile(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('Excel file is missing or unreadable.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('Invalid .xlsx archive.');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $dateStyleIds = self::readDateStyleIds($zip);
            $sheetTargets = self::readSheetTargets($zip);

            $sheets = [];
            foreach ($sheetTargets as $sheetName => $xmlPath) {
                $xmlStr = $zip->getFromName($xmlPath);
                if ($xmlStr === false) {
                    continue;
                }
                $sheets[$sheetName] = self::parseWorksheet($xmlStr, $sharedStrings, $dateStyleIds);
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * Convert an Excel serial date number (1900 date system) to YYYY-MM-DD.
     */
    public static function excelSerialToDate(float $serial): ?string
    {
        if ($serial < 1 || $serial > 2958465) {
            return null;
        }
        $unix = (int) round(($serial - 25569) * 86400);
        return gmdate('Y-m-d', $unix);
    }

    /**
     * @return array<int, string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if ($xml === false) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $buf = '';
                foreach ($si->r as $run) {
                    $buf .= (string) ($run->t ?? '');
                }
                $strings[] = $buf;
            } else {
                $strings[] = '';
            }
        }
        return $strings;
    }

    /**
     * Identify cell style indices (xf) that represent date formats.
     *
     * @return array<int, bool>
     */
    private static function readDateStyleIds(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/styles.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if ($xml === false) {
            return [];
        }

        $customDateFmts = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $nf) {
                $id = (int) ($nf['numFmtId'] ?? 0);
                $code = strtolower((string) ($nf['formatCode'] ?? ''));
                if ($code !== '' && preg_match('/[ymd]/', $code) && !str_contains($code, 'red')) {
                    $customDateFmts[$id] = true;
                }
            }
        }

        $dateStyleIds = [];
        if (isset($xml->cellXfs->xf)) {
            $idx = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) ($xf['numFmtId'] ?? 0);
                if (($numFmtId >= 14 && $numFmtId <= 22) || isset($customDateFmts[$numFmtId])) {
                    $dateStyleIds[$idx] = true;
                }
                $idx++;
            }
        }
        return $dateStyleIds;
    }

    /**
     * Map sheet display names to their internal zip paths.
     *
     * @return array<string, string>
     */
    private static function readSheetTargets(ZipArchive $zip): array
    {
        $wbStr = $zip->getFromName('xl/workbook.xml');
        if ($wbStr === false) {
            throw new InvalidArgumentException('Missing xl/workbook.xml in .xlsx file.');
        }

        $wbXml = @simplexml_load_string($wbStr);
        if ($wbXml === false) {
            throw new InvalidArgumentException('Corrupted workbook.xml.');
        }

        $rels = [];
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsStr !== false) {
            $relsXml = @simplexml_load_string($relsStr);
            if ($relsXml !== false) {
                foreach ($relsXml->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if (!str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $rels[$id] = $target;
                }
            }
        }

        $targets = [];
        $rNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $sheetIdx = 1;
        if (isset($wbXml->sheets->sheet)) {
            foreach ($wbXml->sheets->sheet as $sheet) {
                $name = (string) ($sheet['name'] ?? ("Sheet{$sheetIdx}"));
                $rAttrs = $sheet->attributes($rNs);
                $rId = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';
                $targets[$name] = $rels[$rId] ?? "xl/worksheets/sheet{$sheetIdx}.xml";
                $sheetIdx++;
            }
        }

        return $targets;
    }

    /**
     * @param array<int, string> $sharedStrings
     * @param array<int, bool> $dateStyleIds
     * @return array<int, array<int, string>>
     */
    private static function parseWorksheet(string $xmlStr, array $sharedStrings, array $dateStyleIds): array
    {
        $xml = @simplexml_load_string($xmlStr);
        if ($xml === false || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            $maxCol = -1;

            foreach ($row->c as $c) {
                $ref = (string) ($c['r'] ?? '');
                $colIdx = $ref !== '' ? self::colRefToIndex($ref) : ($maxCol + 1);
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) ($c['t'] ?? '');
                $styleIdx = isset($c['s']) ? (int) $c['s'] : -1;
                $val = '';

                if ($type === 's') {
                    $ssIdx = (int) ($c->v ?? -1);
                    $val = $sharedStrings[$ssIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } elseif ($type === 'str' || $type === 'b') {
                    $val = (string) ($c->v ?? '');
                } else {
                    $raw = isset($c->v) ? (string) $c->v : '';
                    if ($raw !== '' && is_numeric($raw) && isset($dateStyleIds[$styleIdx])) {
                        $val = self::excelSerialToDate((float) $raw) ?? $raw;
                    } else {
                        $val = $raw;
                    }
                }

                $rowCells[$colIdx] = trim($val);
            }

            if ($maxCol >= 0) {
                $dense = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $dense[] = $rowCells[$i] ?? '';
                }
                if (implode('', $dense) !== '') {
                    $rows[] = $dense;
                }
            }
        }

        return $rows;
    }

    private static function colRefToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef)) ?? 'A';
        $idx = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = ($idx * 26) + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    }
}
