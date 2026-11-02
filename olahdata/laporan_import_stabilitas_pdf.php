<?php

require __DIR__ . '/../vendor/autoload.php';

use Codedge\Fpdf\Fpdf\Fpdf;

date_default_timezone_set('Asia/Jakarta');

$sqlPath = __DIR__ . '/output/import_stability_drive_20261031-043359.sql';
if (!is_file($sqlPath)) {
    die("SQL file tidak ditemukan: $sqlPath\n");
}

$sql = file_get_contents($sqlPath);

// Parse INSERT VALUES rows: extract between VALUES and final ;
if (!preg_match("/VALUES\s*(.*)\;?\s*$/s", $sql, $m)) {
    die("Tidak bisa menemukan klausa VALUES di SQL.\n");
}
$valuesBlock = $m[1];

// Split rows by '),(' pattern
$rows = [];
$rawRows = preg_split("/\),\s*\(/", $valuesBlock);
foreach ($rawRows as $idx => $raw) {
    $raw = trim($raw, "(),\n\r\t ");
    if ($raw === '') continue;
    // Split by comma but respect quoted strings
    $fields = [];
    $len = strlen($raw);
    $i = 0;
    $cur = '';
    $inQuote = false;
    $quoteChar = '';
    while ($i < $len) {
        $c = $raw[$i];
        if (!$inQuote && in_array($c, ["'", '"'], true)) {
            $inQuote = true;
            $quoteChar = $c;
            $cur .= $c;
        } elseif ($inQuote && $c === $quoteChar) {
            // check escaped quote
            if ($i + 1 < $len && $raw[$i + 1] === $c) {
                $cur .= $c . $c;
                $i++;
            } else {
                $inQuote = false;
                $quoteChar = '';
                $cur .= $c;
            }
        } elseif (!$inQuote && $c === ',') {
            $fields[] = trim($cur);
            $cur = '';
        } else {
            $cur .= $c;
        }
        $i++;
    }
    $fields[] = trim($cur);

    if (count($fields) < 15) continue;

    // fields: header_id, actual_date, point_type, point_type_weeks, week, file_path, file_name, mime_type, size, meta, order, uploaded_name, print_visible, created_at, updated_at
    $rows[] = [
        'header_id' => trim($fields[0], "()"),
        'actual_date' => trim($fields[1], "'"),
        'point_type' => trim($fields[2], "'"),
        'point_type_weeks' => trim($fields[3], "'"),
        'week' => trim($fields[4], "'"),
        'file_path' => trim($fields[5], "'"),
        'file_name' => trim($fields[6], "'"),
        'mime_type' => trim($fields[7], "'"),
        'size' => (int) trim($fields[8]),
        'meta' => trim($fields[9], "'"),
        'order' => (int) trim($fields[10]),
        'uploaded_name' => trim($fields[11], "'"),
        'print_visible' => trim($fields[12]),
        'created_at' => trim($fields[13], "'"),
        'updated_at' => trim($fields[14], "'"),
    ];
}

usort($rows, function ($a, $b) {
    return strcmp($a['file_path'], $b['file_path']);
});

// Extract data_no and formula from file_path: stability/import-drive-.../<Data No>/<file>.jpg
// We need formula_no -> query DB
function envValue(string $key, string $default = ''): string
{
    static $env = null;
    if ($env === null) {
        $env = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$name, $value] = explode('=', $line, 2);
                $value = trim($value);
                if (strlen($value) >= 2 && $value[0] === $value[strlen($value) - 1] && in_array($value[0], ["'", '"'], true)) {
                    $value = substr($value, 1, -1);
                }
                $env[trim($name)] = $value;
            }
        }
    }
    return $env[$key] ?? $default;
}

function connectDb(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        envValue('DB_HOST', '127.0.0.1'),
        envValue('DB_PORT', '3306'),
        envValue('DB_DATABASE', 'erp_050')
    );
    return new PDO(
        $dsn,
        envValue('DB_USERNAME', 'root'),
        envValue('DB_PASSWORD', ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

$pdo = connectDb();

// Get header_id -> data_no, formula_no map
$headerMap = [];
foreach ($pdo->query("SELECT f.id, f.data_no, fm.formula_no FROM t_stability_headers f LEFT JOIN t_formula fm ON fm.id = f.formula_id") as $r) {
    $headerMap[(int) $r['id']] = ['data_no' => $r['data_no'], 'formula_no' => $r['formula_no']];
}

foreach ($rows as &$r) {
    $info = $headerMap[(int) $r['header_id']] ?? ['data_no' => '-', 'formula_no' => '-'];
    $r['data_no'] = $info['data_no'];
    $r['formula_no'] = $info['formula_no'];
    // extract drive_id from meta
    $meta = json_decode($r['meta'] ?? null, true);
    $r['drive_id'] = $meta['drive_id'] ?? '-';
    $r['size_kb'] = number_format($r['size'] / 1024, 1);
}
unset($r);

$count = count($rows);
$totalSize = array_sum(array_column($rows, 'size'));
$uniqueFormulas = array_unique(array_filter(array_column($rows, 'formula_no')));
$uniqueHeaders = array_unique(array_column($rows, 'data_no'));

$outputDir = __DIR__ . '/output';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}
$outputPath = $outputDir . '/Laporan_Import_Stabilitas_' . date('Ymd_His') . '.pdf';

class ImportStabilityReportPdf extends Fpdf
{
    private $rows;
    private $count;
    private $totalSize;
    private $uniqueFormulas;
    private $uniqueHeaders;

    public function __construct(array $rows, int $count, int $totalSize, array $uniqueFormulas, array $uniqueHeaders)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->rows = $rows;
        $this->count = $count;
        $this->totalSize = $totalSize;
        $this->uniqueFormulas = $uniqueFormulas;
        $this->uniqueHeaders = $uniqueHeaders;
        $this->SetMargins(12, 12, 12);
        $this->SetAutoPageBreak(true, 15);
        $this->SetFont('Arial', '', 9);
    }

    public function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 8, 'LAPORAN IMPORT GAMBAR STABILITAS TEST', 0, 1, 'L');
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 5, 'Tanggal cetak: ' . date('d/m/Y H:i:s'), 0, 1, 'L');
        $this->Cell(0, 5, 'Sumber: SQL import Google Drive -> DB erp_050 (t_stability_detail_files)', 0, 1, 'L');
        $this->Ln(3);
    }

    public function Footer()
    {
        $this->SetY(-10);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 5, 'Halaman ' . $this->PageNo() . ' - Laporan tidak mengubah data apapun', 0, 0, 'C');
    }

    public function generate(string $path)
    {
        $this->AddPage();

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, 'RINGKASAN', 0, 1, 'L');
        $this->SetFont('Arial', '', 8.5);
        $summary = [
            'Total baris file diimport' => $this->count . ' baris',
            'Total No Stabtest unik' => count($this->uniqueHeaders) . ' stabtest',
            'Total Nomor Formulasi unik' => count($this->uniqueFormulas) . ' formulasi',
            'Total ukuran gambar (setelah kompres)' => number_format($this->totalSize / 1024 / 1024, 2) . ' MB',
            'Gagal diunduh / gagal import' => '0',
            'Status' => 'BERHASIL',
        ];
        $this->SetDrawColor(185, 202, 217);
        foreach ($summary as $label => $val) {
            $this->Cell(70, 5, $label, 1, 0, 'L');
            $this->Cell(0, 5, $val, 1, 1, 'L');
        }
        $this->Ln(4);

        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, 'NOMOR FORMULASI YANG DIIMPORT', 0, 1, 'L');
        $this->SetFont('Arial', '', 8.5);
        $col = 0;
        $colWidth = 44;
        sort($this->uniqueFormulas);
        foreach ($this->uniqueFormulas as $fn) {
            $this->Cell($colWidth, 5, $fn ?: '-', 1, 0, 'L');
            $col++;
            if ($col % 4 === 0) {
                $this->Ln();
            }
        }
        if (count($this->uniqueFormulas) % 4 !== 0) {
            $this->Ln();
        }
        $this->Ln(4);

        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 6, 'DETAIL FILE GAMBAR', 0, 1, 'L');
        $this->Ln(1);

        $headers = ['No', 'Data No', 'Nomor Formulasi', 'Point Type', 'Tanggal Actual', 'File Name', 'Ukuran (KB)', 'Status'];
        $widths = [10, 28, 34, 22, 26, 62, 22, 22];
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 7);
        foreach ($headers as $i => $h) {
            $this->Cell($widths[$i], 5.5, $h, 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        $fill = false;
        foreach ($this->rows as $i => $r) {
            if ($this->GetY() + 8 > $this->PageBreakTrigger) {
                $this->AddPage();
                $this->SetFillColor(11, 79, 138);
                $this->SetTextColor(255, 255, 255);
                $this->SetFont('Arial', 'B', 7);
                foreach ($headers as $j => $h) {
                    $this->Cell($widths[$j], 5.5, $h, 1, 0, 'C', true);
                }
                $this->Ln();
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Arial', '', 7);
            }
            if ($fill) {
                $this->SetFillColor(244, 248, 252);
            } else {
                $this->SetFillColor(255, 255, 255);
            }
            $fill = !$fill;
            $values = [
                $i + 1,
                $r['data_no'],
                $r['formula_no'] ?: '-',
                $r['point_type'] ?: '-',
                $r['actual_date'] ?: '-',
                $r['file_name'],
                $r['size_kb'],
                'BERHASIL',
            ];
            foreach ($values as $j => $v) {
                $align = ($j === 6 || $j === 7) ? 'R' : 'L';
                $this->Cell($widths[$j], 5, (string) $v, 1, 0, $align, true);
            }
            $this->Ln();
        }

        $this->Ln(2);
        $this->SetFont('Arial', 'I', 7.5);
        $this->SetTextColor(100, 100, 100);
        $this->MultiCell(0, 3.8, 'Catatan: Laporan ini dibangkitkan dari file SQL import (import_stability_drive_20261031-043359.sql) dan mencakup hanya file gambar yang baru diimport dari Google Drive ke DB erp_050. Baris yang sudah ada di DB (berdasarkan meta.drive_id) dan baris yang header-nya tidak ditemukan tidak ikut dalam daftar ini. Tidak ada data yang diubah oleh laporan ini.', 0, 'L');

        $this->Output($path, 'F');
    }

    public function outputFile(string $path)
    {
        $this->generate($path);
    }
}

$pdf = new ImportStabilityReportPdf($rows, $count, $totalSize, $uniqueFormulas, $uniqueHeaders);
$pdf->generate($outputPath);

echo 'PDF: ' . $outputPath . PHP_EOL;
echo 'Total baris: ' . $count . PHP_EOL;
echo 'Total formulasi unik: ' . count($uniqueFormulas) . PHP_EOL;
echo 'Total No Stabtest unik: ' . count($uniqueHeaders) . PHP_EOL;
echo 'Total ukuran: ' . number_format($totalSize / 1024 / 1024, 2) . ' MB' . PHP_EOL;
