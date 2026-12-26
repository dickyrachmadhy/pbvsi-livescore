<?php
/**
 * Native PHP XLSX & CSV Importer for Team Data
 * Supports the official multi-sheet eScore Excel template format:
 *   Sheet 1: Team     (A:Code, B:Full Name, C:Country, D:Color1, E:Color2, F:Color3)
 *   Sheet 2: Player   (A:Index, B:No, C:Pos, D:Passport Name, E:Shirt Name, F:Country, G:Birthday, ..., N:Captain 1/0)
 *   Sheet 3: Official (A:Index, B:Title, C:Passport Name, D:Country, E:On Bench)
 *
 * Also handles single-file CSV fallback.
 */
require_once dirname(__DIR__) . '/config/database.php';

function colLettersToIndex($letters) {
    $letters = strtoupper($letters);
    $len = strlen($letters);
    $index = 0;
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - 64);
    }
    return $index - 1; // 0-based
}

function excelSerialToDate($val) {
    $val = trim((string)$val);
    if ($val === '') return '';
    // Already YYYY-MM-DD
    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $val, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
    }
    // DD/MM/YYYY or DD-MM-YYYY
    if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $val, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    // Numeric Excel serial date (days since 1899-12-30)
    if (is_numeric($val)) {
        $num = (float)$val;
        if ($num > 1000 && $num < 80000) {
            $ts = (int)round(($num - 25569) * 86400);
            return gmdate('Y-m-d', $ts);
        }
    }
    $ts = strtotime($val);
    return $ts ? date('Y-m-d', $ts) : '';
}

function mapColorAlias($color) {
    $c = trim((string)$color);
    if ($c === '') return '';
    $lower = strtolower($c);
    $aliases = [
        'merah' => 'RED',
        'biru' => 'BLUE',
        'biru tua' => 'NAVY',
        'dongker' => 'NAVY',
        'hijau' => 'GREEN',
        'kuning' => 'YELLOW',
        'putih' => 'WHITE',
        'hitam' => 'BLACK',
        'coklat' => 'BROWN',
        'ungu' => 'PURPLE',
        'oranye' => 'ORANGE',
        'jingga' => 'ORANGE',
        'abu' => 'GRAY',
        'abu-abu' => 'GRAY',
        'merah muda' => 'PINK',
        'emas' => 'GOLD',
        'perak' => 'SILVER',
    ];
    if (isset($aliases[$lower])) {
        return $aliases[$lower];
    }
    return strtoupper($c);
}

function parseXlsxSheets($filePath) {
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif.');
    }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new RuntimeException('File Excel (.xlsx) tidak dapat dibuka atau rusak.');
    }

    // 1. Load shared strings
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $ss = @simplexml_load_string($ssXml);
        if ($ss) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } elseif (isset($si->r)) {
                    $buf = '';
                    foreach ($si->r as $run) {
                        $buf .= (string)$run->t;
                    }
                    $sharedStrings[] = $buf;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }
    }

    // 2. Map relationship IDs -> worksheet paths
    $relsMap = [];
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($relsXml !== false) {
        $rels = @simplexml_load_string($relsXml);
        if ($rels) {
            foreach ($rels->Relationship as $rel) {
                $id = (string)$rel['Id'];
                $target = ltrim((string)$rel['Target'], '/');
                if (strpos($target, 'xl/') !== 0) {
                    $target = 'xl/' . $target;
                }
                $relsMap[$id] = $target;
            }
        }
    }

    // 3. Resolve sheets by name from xl/workbook.xml
    $sheets = [];
    $wbXml = $zip->getFromName('xl/workbook.xml');
    if ($wbXml === false) {
        $zip->close();
        throw new RuntimeException('Struktur xl/workbook.xml tidak ditemukan di file Excel.');
    }
    $wb = @simplexml_load_string($wbXml);
    if (!$wb) {
        $zip->close();
        throw new RuntimeException('Gagal membaca xl/workbook.xml.');
    }
    $wb->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

    $sheetIdx = 0;
    foreach ($wb->sheets->sheet as $sheetNode) {
        $sheetIdx++;
        $sheetName = trim((string)$sheetNode['name']);
        $attrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $rId = isset($attrs['id']) ? (string)$attrs['id'] : '';
        $target = ($rId && isset($relsMap[$rId])) ? $relsMap[$rId] : ('xl/worksheets/sheet' . $sheetIdx . '.xml');

        $sheetXml = $zip->getFromName($target);
        if ($sheetXml === false) {
            continue;
        }
        $ws = @simplexml_load_string($sheetXml);
        if (!$ws || !isset($ws->sheetData)) {
            continue;
        }

        $rows = [];
        foreach ($ws->sheetData->row as $rowNode) {
            $rNum = (int)$rowNode['r'];
            $rowCells = [];
            foreach ($rowNode->c as $cNode) {
                $ref = (string)$cNode['r'];
                if (!preg_match('/^([A-Z]+)(\d+)$/i', $ref, $cm)) {
                    continue;
                }
                $colIdx = colLettersToIndex($cm[1]);
                $type = (string)$cNode['t'];
                $val = '';

                if ($type === 's') {
                    $ssIndex = (int)$cNode->v;
                    $val = $sharedStrings[$ssIndex] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cNode->is->t)) {
                        $val = (string)$cNode->is->t;
                    } elseif (isset($cNode->is->r)) {
                        foreach ($cNode->is->r as $run) {
                            $val .= (string)$run->t;
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string)$cNode->v === '1') ? '1' : '0';
                } else {
                    $val = isset($cNode->v) ? (string)$cNode->v : '';
                }
                $rowCells[$colIdx] = trim($val);
            }
            if (!empty($rowCells)) {
                $rows[$rNum] = $rowCells;
            }
        }
        $sheets[$sheetName] = $rows;
    }

    $zip->close();
    return $sheets;
}

function findSheetByName($sheets, $candidates) {
    foreach ($candidates as $cand) {
        foreach ($sheets as $name => $rows) {
            if (strcasecmp(trim($name), $cand) === 0) {
                return $rows;
            }
        }
    }
    return [];
}

function parseExcelTeamTemplate($filePath, $origName) {
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    if ($ext === 'csv' || $ext === 'txt') {
        $content = file_get_contents($filePath);
        $lines = preg_split('/\r?\n/', $content);
        $officials = [];
        $players = [];
        foreach ($lines as $idx => $line) {
            $line = trim($line);
            if ($line === '') continue;
            if ($idx === 0 && stripos($line, 'TYPE') !== false) continue;
            $delim = (substr_count($line, ';') > substr_count($line, ',')) ? ';' : ',';
            $cols = array_map(function ($c) { return trim($c, " \t\""); }, str_getcsv($line, $delim));
            $type = strtoupper($cols[0] ?? '');
            if ($type === 'OFFICIAL') {
                $officials[] = [
                    'role' => $cols[1] ?? 'C',
                    'bench' => $cols[2] ?? ($cols[1] ?? 'C'),
                    'full_name' => $cols[3] ?? '',
                ];
            } elseif ($type === 'PLAYER' || (isset($cols[1]) && is_numeric($cols[1]))) {
                $players[] = [
                    'jersey_no' => (int)($cols[1] ?? 0),
                    'position' => strtoupper($cols[2] ?? ''),
                    'full_name' => $cols[3] ?? '',
                    'jersey_name' => strtoupper($cols[4] ?? ''),
                    'birth_date' => excelSerialToDate($cols[5] ?? ''),
                    'is_captain' => (isset($cols[6]) && in_array(strtolower($cols[6]), ['1', 'true', 'yes', 'c'], true)) ? 1 : 0,
                ];
            }
        }
        return [
            'format' => 'csv',
            'team' => null,
            'officials' => $officials,
            'players' => $players,
        ];
    }

    if ($ext !== 'xlsx') {
        throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx (seperti Team_Template BJB.xlsx) atau .csv.');
    }

    $sheets = parseXlsxSheets($filePath);
    $sheetKeys = array_keys($sheets);

    $teamRows = findSheetByName($sheets, ['Team', 'Tim']);
    if (empty($teamRows) && isset($sheetKeys[0])) {
        $teamRows = $sheets[$sheetKeys[0]];
    }
    $playerRows = findSheetByName($sheets, ['Player', 'Pemain', 'Players']);
    if (empty($playerRows) && isset($sheetKeys[1])) {
        $playerRows = $sheets[$sheetKeys[1]];
    }
    $officialRows = findSheetByName($sheets, ['Official', 'Ofisial', 'Officials']);
    if (empty($officialRows) && isset($sheetKeys[2])) {
        $officialRows = $sheets[$sheetKeys[2]];
    }

    // Parse Sheet 1: Team (Row 2)
    $team = null;
    foreach ($teamRows as $rNum => $cells) {
        if ($rNum <= 1) continue;
        $code = strtoupper(trim($cells[0] ?? ''));
        $fullName = trim($cells[1] ?? '');
        if ($code === '' && $fullName === '') continue;
        $team = [
            'code' => $code,
            'name' => $fullName,
            'country' => strtoupper(trim($cells[2] ?? 'INA')) ?: 'INA',
            'jersey_color_1' => mapColorAlias($cells[3] ?? ''),
            'jersey_color_2' => mapColorAlias($cells[4] ?? ''),
            'jersey_color_3' => mapColorAlias($cells[5] ?? ''),
        ];
        break; // Template note: *Only 1 row
    }

    // Parse Sheet 2: Player (Row 2+)
    // Cols: 0=Index, 1=No(*), 2=Position, 3=Passport Name(*), 4=Shirt Name, 5=Country, 6=Birthday, ..., 13=Captain(1:Yes)
    $players = [];
    foreach ($playerRows as $rNum => $cells) {
        if ($rNum <= 1) continue;
        $noRaw = trim($cells[1] ?? '');
        $fullName = trim($cells[3] ?? '');
        if ($noRaw === '' && $fullName === '') continue;
        $capVal = strtolower(trim($cells[13] ?? ''));
        $isCap = in_array($capVal, ['1', 'yes', 'y', 'true', 'c', 'cap'], true) ? 1 : 0;

        $players[] = [
            'is_captain' => $isCap,
            'jersey_no' => is_numeric($noRaw) ? (int)$noRaw : 0,
            'position' => strtoupper(trim($cells[2] ?? '')),
            'full_name' => $fullName,
            'jersey_name' => strtoupper(trim($cells[4] ?? '')),
            'birth_date' => excelSerialToDate($cells[6] ?? ''),
        ];
    }

    // Parse Sheet 3: Official (Row 2+)
    // Cols: 0=Index, 1=Title(*), 2=Passport Name(*), 3=Country, 4=On Bench
    $officials = [];
    foreach ($officialRows as $rNum => $cells) {
        if ($rNum <= 1) continue;
        $title = trim($cells[1] ?? '');
        $fullName = trim($cells[2] ?? '');
        if ($title === '' && $fullName === '') continue;
        $bench = strtoupper(trim($cells[4] ?? ''));
        $officials[] = [
            'role' => $title,
            'bench' => $bench,
            'full_name' => $fullName,
        ];
    }

    return [
        'format' => 'xlsx',
        'team' => $team,
        'officials' => $officials,
        'players' => $players,
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['ok' => false, 'message' => 'Metode harus POST.'], 405);
    }
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['ok' => false, 'message' => 'Silakan pilih file Excel (.xlsx) atau CSV terlebih dahulu.'], 422);
    }

    $file = $_FILES['excel_file'];
    if ($file['size'] > 10 * 1024 * 1024) {
        jsonResponse(['ok' => false, 'message' => 'Ukuran file maksimal 10 MB.'], 422);
    }

    $result = parseExcelTeamTemplate($file['tmp_name'], $file['name']);
    $pCount = count($result['players']);
    $oCount = count($result['officials']);
    $tInfo = $result['team']
        ? ('Tim ' . $result['team']['code'] . ' — ' . $result['team']['name'] . ' | ')
        : '';

    jsonResponse([
        'ok' => true,
        'message' => 'Import ' . strtoupper($result['format']) . ' berhasil! ' . $tInfo . $pCount . ' Pemain & ' . $oCount . ' Ofisial dimuat. Klik Save untuk menyimpan.',
        'data' => $result,
    ]);
} catch (Exception $e) {
    jsonResponse(['ok' => false, 'message' => $e->getMessage()], 422);
}
