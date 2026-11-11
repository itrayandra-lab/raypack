<?php

use PhpOffice\PhpSpreadsheet\IOFactory;

require __DIR__ . '/../vendor/autoload.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$argvExcel = $argv[1] ?? null;
if (!$argvExcel || !file_exists($argvExcel)) {
    die("Usage: php " . basename(__FILE__) . " <path-to-excel.xlsx>\n");
}

$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'dbname' => 'erp_050',
        'username' => 'root',
        'password' => '',
    ],
    'sheet' => 'Sheet1',
    'header_row' => 1,
    'storage_root' => __DIR__ . '/../storage/app/public',
    'image_folder' => 'stability/import-drive-' . date('Ymd-His'),
    'sql_out' => __DIR__ . '/../olahdata/output/import_stability_drive_' . date('Ymd-His') . '.sql',
    'concurrency' => 8,
    'timeout' => 90,
];

$pdo = new PDO(
    "mysql:host={$config['db']['host']};port={$config['db']['port']};dbname={$config['db']['dbname']};charset=utf8mb4",
    $config['db']['username'],
    $config['db']['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$ptw = [
    '0 minggu' => 0, '1 minggu' => 1, '2 minggu' => 2, '3 minggu' => 3, '4 minggu' => 4, '5 minggu' => 5,
    '6 minggu' => 6, '7 minggu' => 7, '8 minggu' => 8,
    '3 bulan' => 12, '6 bulan' => 24, '9 bulan' => 36, '12 bulan' => 48,
    '18 bulan' => 72, '24 bulan' => 96, '36 bulan' => 144,
];

function clean($v) {
    if ($v === null) {
        return '';
    }
    return trim((string) $v);
}

function colIndex(array $headers, $name) {
    $n = strtolower(trim((string) $name));
    $aliases = [
        'drive id' => ['drive id', 'drive_id', 'driveid', 'google drive id', 'gdrive id', 'meta.drive_id', 'meta drive id', 'drive'],
        'file name' => ['file name', 'file_name', 'filename', 'nama file'],
        'mime type' => ['mime type', 'mime_type', 'mimetype', 'tipe file'],
        'file path' => ['file path', 'file_path', 'filepath', 'path'],
        'no stabtest' => ['no stabtest', 'no_stabtest', 'nostabtest', 'data no', 'data_no', 'datan o', 'stabtest'],
        'point type' => ['point type', 'point_type', 'pointtype', 'tipe titik'],
        'actual date' => ['actual date', 'actual_date', 'actualdate', 'tanggal aktual'],
        'week' => ['week', 'minggu ke'],
        'size' => ['size', 'ukuran'],
        'order' => ['order', 'urutan'],
        'uploaded name' => ['uploaded name', 'uploaded_name', 'nama pengunggah'],
        'print visible' => ['print visible', 'print_visible', 'cetak visible'],
        'share token' => ['share token', 'share_token', 'sharet token'],
        'meta' => ['meta'],
    ];
    foreach ($aliases[$n] ?? [] as $alias) {
        foreach ($headers as $i => $h) {
            if (strtolower(trim((string) $h)) === $alias) {
                return $i;
            }
        }
    }
    return null;
}

function extractDriveId($fileName) {
    $s = clean($fileName);
    if ($s === '') {
        return '';
    }
    if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $s, $m)) {
        return $m[1];
    }
    if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $s, $m)) {
        return $m[1];
    }
    return '';
}

function excelSerialToDate($v) {
    if (is_numeric($v)) {
        $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v);
        return $dt->format('Y-m-d');
    }
    $s = trim((string) $v);
    if ($s === '') {
        return null;
    }
    $d = \DateTime::createFromFormat('Y-m-d', $s);
    if ($d) {
        return $d->format('Y-m-d');
    }
    $d = \DateTime::createFromFormat('d/m/Y', $s);
    if ($d) {
        return $d->format('Y-m-d');
    }
    $d = \DateTime::createFromFormat('Y/m/d', $s);
    if ($d) {
        return $d->format('Y-m-d');
    }
    return null;
}

$imageFolderAbs = $config['storage_root'] . '/' . $config['image_folder'];
if (!is_dir($imageFolderAbs)) {
    @mkdir($imageFolderAbs, 0777, true);
}

$outDir = dirname($config['sql_out']);
if (!is_dir($outDir)) {
    @mkdir($outDir, 0777, true);
}

$spreadsheet = IOFactory::load($argvExcel);
$sheet = $spreadsheet->getSheetByName($config['sheet']);
if (!$sheet) {
    die("Sheet '{$config['sheet']}' not found in Excel.\n");
}

$rows = $sheet->toArray(null, true, true, true);
$headerRow = $config['header_row'];
$headers = [];
foreach ($rows[$headerRow] as $col => $val) {
    $headers[$col] = clean($val);
}

$idx = [
    'no_stabtest' => colIndex($headers, 'No Stabtest'),
    'point_type' => colIndex($headers, 'Point Type'),
    'actual_date' => colIndex($headers, 'Actual Date'),
    'week' => colIndex($headers, 'Week'),
    'file_path' => colIndex($headers, 'File Path'),
    'file_name' => colIndex($headers, 'File Name'),
    'mime_type' => colIndex($headers, 'Mime Type'),
    'size' => colIndex($headers, 'Size'),
    'order' => colIndex($headers, 'Order'),
    'uploaded_name' => colIndex($headers, 'Uploaded Name'),
    'print_visible' => colIndex($headers, 'Print Visible'),
    'share_token' => colIndex($headers, 'Share Token'),
    'drive_id' => colIndex($headers, 'Drive ID'),
    'meta' => colIndex($headers, 'meta'),
];

$dataRows = array_slice($rows, $headerRow + 1);

$headersMap = [];
foreach ($pdo->query("SELECT id, data_no FROM t_stability_headers") as $r) {
    $headersMap[$r['data_no']] = (int) $r['id'];
}

$existing = [];
foreach ($pdo->query("SELECT stability_header_id, meta FROM t_stability_detail_files WHERE meta IS NOT NULL") as $r) {
    $meta = json_decode($r['meta'] ?? null, true);
    if (is_array($meta) && isset($meta['drive_id'])) {
        $existing[(int) $r['stability_header_id']][] = $meta['drive_id'];
    }
}

// Build jobs
$jobs = [];
$counts = ['total' => 0, 'image_drive' => 0, 'skipped_no_header' => 0, 'skipped_exists' => 0];

foreach ($dataRows as $row) {
    $get = function ($key) use ($row, $idx) {
        $i = $idx[$key];
        return $i === null ? '' : ($row[$i] ?? '');
    };

    $dataNo = clean($get('no_stabtest'));
    $pointType = clean($get('point_type'));
    $actualRaw = $get('actual_date');
    $actualDate = excelSerialToDate($actualRaw);
    $weekRaw = clean($get('week'));
    $week = $weekRaw !== '' && is_numeric($weekRaw) ? (int) $weekRaw : null;
    $filePathExcel = clean($get('file_path'));
    $fileNameUrl = clean($get('file_name'));
    $mimeType = clean($get('mime_type'));
    $sizeRaw = clean($get('size'));
    $size = $sizeRaw !== '' && is_numeric($sizeRaw) ? (int) $sizeRaw : null;
    $orderRaw = clean($get('order'));
    $order = $orderRaw !== '' && is_numeric($orderRaw) ? (int) $orderRaw : 0;
    $uploadedName = clean($get('uploaded_name'));
    $printVisible = in_array(strtolower(clean($get('print_visible'))), ['ya', 'y', '1', 'true'], true);
    $shareToken = clean($get('share_token'));
    $driveId = clean($get('drive_id'));

    if ($driveId === '') {
        $driveId = extractDriveId($fileNameUrl);
    }
    if ($driveId === '') {
        $metaRaw = clean($get('meta'));
        if ($metaRaw !== '') {
            $metaDec = json_decode($metaRaw, true);
            if (is_array($metaDec) && isset($metaDec['drive_id'])) {
                $driveId = clean($metaDec['drive_id']);
            }
        }
    }

    if ($dataNo === '' && $driveId === '' && $filePathExcel === '') {
        continue;
    }
    $counts['total']++;

    if (stripos($mimeType, 'image/') !== 0) {
        $mimeType = 'image/jpeg';
    }
    if ($driveId === '') {
        continue;
    }

    $counts['image_drive']++;

    $headerId = $headersMap[$dataNo] ?? null;
    if (!$headerId) {
        $counts['skipped_no_header']++;
        continue;
    }

    if (in_array($driveId, $existing[$headerId] ?? [], true)) {
        $counts['skipped_exists']++;
        continue;
    }

    $destName = $driveId . '.jpg';
    $destDir = $imageFolderAbs . '/' . str_replace('/', '_', $dataNo);
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0777, true);
    }
    $dest = $destDir . '/' . $destName;
    $relPath = $config['image_folder'] . '/' . str_replace('/', '_', $dataNo) . '/' . $destName;

    $jobs[] = [
        'dataNo' => $dataNo,
        'headerId' => $headerId,
        'driveId' => $driveId,
        'dest' => $dest,
        'destName' => $destName,
        'relPath' => $relPath,
        'actualDate' => $actualDate,
        'pointType' => $pointType !== '' ? $pointType : null,
        'pointTypeWeeks' => $ptw[$pointType] ?? null,
        'week' => $week,
        'mimeType' => $mimeType,
        'size' => $size,
        'order' => $order,
        'uploadedName' => $uploadedName !== '' ? $uploadedName : null,
        'printVisible' => $printVisible,
        'alreadyLocal' => file_exists($dest),
    ];
}

echo "Jobs to download: " . count($jobs) . " (concurrency {$config['concurrency']})\n";
flush();

$results = [];
$tmps = [];
$GLOBALS['fhs'] = [];
$jobCount = count($jobs);
$mh = curl_multi_init();
$handles = []; // resource id => job index
$nextJob = 0;
$completed = 0;

function enqueue(&$mh, &$handles, &$jobs, &$results, &$tmps, &$nextJob, &$completed, $jobCount, $config) {
    while ($nextJob < count($jobs) && count($handles) < $config['concurrency']) {
        $job = $jobs[$nextJob];
        if ($job['alreadyLocal']) {
            $results[$nextJob] = ['ok' => true, 'tmp' => null, 'skipped' => true];
            $tmps[$nextJob] = null;
            $nextJob++;
            $completed++;
            echo "LOCAL [{$completed}/{$jobCount}] {$job['dataNo']} {$job['driveId']}\n";
            flush();
            continue;
        }
        $url = 'https://drive.google.com/uc?id=' . urlencode($job['driveId']) . '&export=download';
        $tmp = tempnam(sys_get_temp_dir(), 'gdrive_') . '.bin';
        $fp = @fopen($tmp, 'wb');
        if (!$fp) {
            $results[$nextJob] = ['ok' => false, 'tmp' => null, 'error' => 'cannot open temp'];
            $tmps[$nextJob] = null;
            $nextJob++;
            $completed++;
            echo "FAIL [{$completed}/{$jobCount}] {$job['dataNo']} {$job['driveId']} temp\n";
            flush();
            continue;
        }
        fclose($fp);
        $tmps[$nextJob] = $tmp;
        $ch = curl_init($url);
        $fh = fopen($tmp, 'wb');
        curl_setopt($ch, CURLOPT_FILE, $fh);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, $config['timeout']);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_multi_add_handle($mh, $ch);
        $handles[(int) $ch] = $nextJob;
        $GLOBALS['fhs'][(int) $ch] = $fh;
        $nextJob++;
    }
}

enqueue($mh, $handles, $jobs, $results, $tmps, $nextJob, $completed, $jobCount, $config);

while (!empty($handles)) {
    $running = null;
    do {
        $rc = curl_multi_exec($mh, $running);
    } while ($rc === CURLM_CALL_MULTI_PERFORM);

    if ($running > 0) {
        curl_multi_select($mh, $config['timeout']);
    }

    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        $rid = (int) $ch;
        $idxJob = $handles[$rid] ?? null;
        if ($idxJob === null) {
            continue;
        }
        $job = $jobs[$idxJob];
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        unset($handles[$rid]);
        $fh = $GLOBALS['fhs'][$rid] ?? null;
        if ($fh) {
            fclose($fh);
            unset($GLOBALS['fhs'][$rid]);
        }
        $tmpPath = $tmps[$idxJob] ?? null;

        $ok = false;
        $error = '';
        if ($tmpPath && file_exists($tmpPath)) {
            $ok = $httpCode === 200 && filesize($tmpPath) > 0 && (@getimagesize($tmpPath) !== false);
            if (!$ok) {
                $error = "http=$httpCode size=" . filesize($tmpPath);
                @unlink($tmpPath);
            }
        } else {
            $error = "http=$httpCode nofile";
        }

        $completed++;
        if ($ok) {
            $results[$idxJob] = ['ok' => true, 'tmp' => $tmpPath];
            echo "OK   [{$completed}/{$jobCount}] {$job['dataNo']} {$job['driveId']}\n";
        } else {
            $results[$idxJob] = ['ok' => false, 'tmp' => null, 'error' => $error];
            echo "FAIL [{$completed}/{$jobCount}] {$job['dataNo']} {$job['driveId']} $error\n";
        }
        flush();

        enqueue($mh, $handles, $jobs, $results, $tmps, $nextJob, $completed, $jobCount, $config);
    }
}

curl_multi_close($mh);

echo "\n--- Download complete ---\n";
flush();

// Move tmp files to final dest and build SQL
$now = date('Y-m-d H:i:s');
$counts['downloaded'] = 0;
$counts['failed'] = 0;
$counts['sql_rows'] = 0;

$sqlLines = ["-- Generated by stability_drive_import.php", "-- DB: {$config['db']['dbname']}", "-- Images stored under: storage/app/public/{$config['image_folder']}", "", "INSERT INTO `t_stability_detail_files` (`stability_header_id`, `actual_date`, `point_type`, `point_type_weeks`, `week`, `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `uploaded_name`, `print_visible`, `created_at`, `updated_at`) VALUES"];

foreach ($jobs as $i => $job) {
    $res = $results[$i] ?? ['ok' => false, 'error' => 'no result'];
    if (!$res['ok']) {
        $counts['failed']++;
        continue;
    }

    if (!empty($res['skipped'])) {
        $actualSize = (int) filesize($job['dest']);
        $actualMime = mime_content_type($job['dest']);
        $counts['downloaded']++;
    } else {
        $tmpPath = $res['tmp'];
        if (!rename($tmpPath, $job['dest'])) {
            copy($tmpPath, $job['dest']);
            @unlink($tmpPath);
        }
        $actualSize = (int) filesize($job['dest']);
        $actualMime = mime_content_type($job['dest']);
        $counts['downloaded']++;
    }

    $meta = json_encode(['drive_id' => $job['driveId'], 'source' => 'google_drive', 'imported_at' => $now], JSON_UNESCAPED_SLASHES);
    $counts['sql_rows']++;

    $sqlLines[] = "  (" . $job['headerId'] . ", " . var_export($job['actualDate'], true) . ", " . var_export($job['pointType'], true) . ", " . var_export($job['pointTypeWeeks'], true) . ", " . var_export($job['week'], true) . ", " . var_export($job['relPath'], true) . ", " . var_export($job['destName'], true) . ", " . var_export($actualMime !== '' ? $actualMime : $job['mimeType'], true) . ", " . var_export($actualSize, true) . ", " . var_export($meta, true) . ", " . var_export($job['order'], true) . ", " . var_export($job['uploadedName'], true) . ", " . var_export($job['printVisible'] && stripos($actualMime, 'image/') === 0, true) . ", " . var_export($now, true) . ", " . var_export($now, true) . "),";
}

if ($counts['sql_rows'] > 0) {
    $sqlLines[count($sqlLines) - 1] = rtrim($sqlLines[count($sqlLines) - 1], ',') . ';';
} else {
    array_pop($sqlLines);
}
$sqlLines[] = "";
file_put_contents($config['sql_out'], implode(PHP_EOL, $sqlLines));

echo "\nExcel: $argvExcel\n";
echo "Total rows scanned: {$counts['total']}\n";
echo "Image rows with Drive ID: {$counts['image_drive']}\n";
echo "Skipped (header not found): {$counts['skipped_no_header']}\n";
echo "Skipped (already in DB): {$counts['skipped_exists']}\n";
echo "Downloaded: {$counts['downloaded']}\n";
echo "Failed: {$counts['failed']}\n";
echo "SQL rows: {$counts['sql_rows']}\n";
echo "Images stored under: storage/app/public/{$config['image_folder']}/\n";
echo "SQL written to: {$config['sql_out']}\n";
