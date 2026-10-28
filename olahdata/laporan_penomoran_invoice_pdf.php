<?php

require __DIR__ . '/../vendor/autoload.php';

use Codedge\Fpdf\Fpdf\Fpdf;

const ROMAN_MONTHS = [
    1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
    7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
];

const MONTH_NAMES = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

const PREFIX_FIRST_PATTERN = '/^(PI|INV)\/(\d+)\/([A-Za-z0-9._-]+)(\/P)?\/([A-Za-z0-9]+)\/(\d{4})(?:[\s-].*)?$/i';
const SEQUENCE_FIRST_PATTERN = '/^(\d+)-(PI|INV)\/([A-Za-z0-9._-]+)(\/P)?\/([IVX]+)\/(\d{4})$/i';
const NEW_INVOICE_PATTERN = '/^(PI|INV)\/(\d{3})\/([A-Za-z0-9._-]+)(\/P)?\/([IVX]+)\/(\d{4})$/';

date_default_timezone_set(envValue('APP_TIMEZONE', 'Asia/Jakarta'));

function envValue(string $key, string $default = ''): string
{
    static $env = null;

    if ($env === null) {
        $env = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$name, $value] = explode('=', $line, 2);
                $value = trim($value);
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[0] === substr($value, -1)) {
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

function romanMonth(int $month): string
{
    return ROMAN_MONTHS[$month] ?? 'I';
}

function monthName(int $month): string
{
    return MONTH_NAMES[$month] ?? '-';
}

function parseSupplier(string $invoiceNo): ?string
{
    $invoiceNo = trim($invoiceNo);

    if (preg_match(PREFIX_FIRST_PATTERN, $invoiceNo, $match)) {
        return $match[3];
    }

    if (preg_match(SEQUENCE_FIRST_PATTERN, $invoiceNo, $match)) {
        return $match[3];
    }

    $parts = explode('/', $invoiceNo);
    if (count($parts) >= 2 && preg_match('/^\d+-(PI|INV)$/i', $parts[0])) {
        return $parts[1];
    }
    if (count($parts) >= 3 && in_array(strtoupper($parts[0]), ['PI', 'INV'], true)) {
        return $parts[2];
    }

    return null;
}

function parseInvoiceSequence(string $invoiceNo): ?int
{
    $invoiceNo = trim($invoiceNo);

    if (preg_match(PREFIX_FIRST_PATTERN, $invoiceNo, $match)) {
        return (int) $match[2];
    }

    if (preg_match(SEQUENCE_FIRST_PATTERN, $invoiceNo, $match)) {
        return (int) $match[1];
    }

    return null;
}

function parseInvoiceMonthYear(string $invoiceNo): array
{
    $invoiceNo = trim($invoiceNo);

    if (preg_match(PREFIX_FIRST_PATTERN, $invoiceNo, $match)) {
        $token = strtoupper($match[5]);
        $month = ctype_digit($token) ? (int) $token : array_search($token, ROMAN_MONTHS, true);
        return [$month !== false ? (int) $month : null, (int) $match[6]];
    }

    if (preg_match(SEQUENCE_FIRST_PATTERN, $invoiceNo, $match)) {
        $month = array_search(strtoupper($match[5]), ROMAN_MONTHS, true);
        return [$month !== false ? (int) $month : null, (int) $match[6]];
    }

    return [null, null];
}

function isNewInvoiceFormat(string $invoiceNo): bool
{
    return (bool) preg_match(NEW_INVOICE_PATTERN, trim($invoiceNo));
}

function hasPpnMarker(string $invoiceNo): bool
{
    $parts = array_map('strtoupper', explode('/', $invoiceNo));
    return in_array('P', $parts, true);
}

function textLines(Fpdf $pdf, string $text, float $width): int
{
    $text = trim($text);
    if ($text === '') {
        return 1;
    }

    $lines = 1;
    $current = '';
    foreach (preg_split('/\s+/', $text) as $word) {
        $test = $current === '' ? $word : $current . ' ' . $word;
        if ($pdf->GetStringWidth($test) <= $width) {
            $current = $test;
        } else {
            $lines++;
            $current = $word;
        }
    }

    return max(1, $lines);
}

function buildReport(array $invoices): array
{
    $prepared = [];
    $usedByGroup = [];
    $firstOwner = [];

    foreach ($invoices as $invoice) {
        $createdAt = !empty($invoice['created_at']) ? new DateTime($invoice['created_at']) : new DateTime('1970-01-01');
        $year = (int) $createdAt->format('Y');
        $month = (int) $createdAt->format('n');
        $ym = $createdAt->format('Y-m');

        $current = trim((string) ($invoice['invoice_no'] ?? ''));
        $type = strtoupper((string) ($invoice['type'] ?? ''));
        $isPpn = (int) ($invoice['is_ppn'] ?? 0) === 1;
        $prefix = $type === 'PROFORMA' ? 'PI' : 'INV';
        $id = (int) $invoice['id'];

        $supplier = trim((string) ($invoice['supplier_code'] ?? ''));
        if ($supplier === '') {
            $supplier = parseSupplier($current) ?: 'TANPA-SUPPLIER';
        }

        $groupKey = implode('|', [$ym, $type, $supplier, $isPpn ? '1' : '0']);
        $currentSequence = parseInvoiceSequence($current);

        if ($currentSequence !== null) {
            $usedByGroup[$groupKey][$currentSequence] = true;
            if (!isset($firstOwner[$groupKey][$currentSequence])) {
                $firstOwner[$groupKey][$currentSequence] = $id;
            }
        }

        $prepared[] = [
            'id' => $id,
            'date' => $createdAt,
            'date_text' => $createdAt->format('d/m/Y'),
            'year' => $year,
            'month' => $month,
            'ym' => $ym,
            'type' => $type,
            'prefix' => $prefix,
            'supplier' => $supplier,
            'is_ppn' => $isPpn,
            'group_key' => $groupKey,
            'current' => $current,
            'current_sequence' => $currentSequence,
            'format_baru' => isNewInvoiceFormat($current),
            'ppn_mismatch' => hasPpnMarker($current) !== $isPpn,
        ];
    }

    $rows = [];

    foreach ($prepared as $item) {
        $groupKey = $item['group_key'];
        $currentSequence = $item['current_sequence'];
        $isFirstOwner = $currentSequence !== null
            && ($firstOwner[$groupKey][$currentSequence] ?? null) === $item['id'];
        $isDuplicate = $currentSequence !== null && !$isFirstOwner;
        $scan = $usedByGroup[$groupKey] ?? [];

        if ($isFirstOwner) {
            unset($scan[$currentSequence]);
        }

        $sequence = 1;
        while (isset($scan[$sequence])) {
            $sequence++;
        }

        $usedByGroup[$groupKey][$sequence] = true;

        $expected = sprintf(
            '%s/%03d/%s%s/%s/%d',
            $item['prefix'],
            $sequence,
            $item['supplier'],
            $item['is_ppn'] ? '/P' : '',
            romanMonth($item['month']),
            $item['year']
        );

        [$currentMonth, $currentYear] = parseInvoiceMonthYear($item['current']);
        $currentSupplier = parseSupplier($item['current']);

        $notes = [];
        if ($isDuplicate) {
            $notes[] = 'Duplikat urutan';
        }

        if ($item['current'] !== $expected) {
            if ($item['format_baru']) {
                if ($currentSequence !== null && $currentSequence !== $sequence) {
                    $notes[] = 'Urutan beda';
                }
                if ($item['ppn_mismatch']) {
                    $notes[] = 'Tanda /P tidak sesuai';
                }
            } else {
                if (!in_array('Format lama', $notes, true)) {
                    $notes[] = 'Format lama';
                }
                if ($item['ppn_mismatch']) {
                    $notes[] = 'Tanda /P tidak sesuai';
                }
            }

            if ($currentSupplier !== null && $currentSupplier !== $item['supplier']) {
                $notes[] = 'Kode supplier beda';
            }
            if ($currentMonth !== null && $currentYear !== null && ($currentMonth !== $item['month'] || $currentYear !== $item['year'])) {
                $notes[] = 'Bulan/tahun nomor beda';
            }
            if (empty($notes)) {
                $notes[] = 'Nomor beda';
            }
        }

        $isMatch = $item['current'] === $expected;

        $rows[] = [
            'id' => $item['id'],
            'date' => $item['date'],
            'date_text' => $item['date_text'],
            'year' => $item['year'],
            'month' => $item['month'],
            'ym' => $item['ym'],
            'type' => $item['type'],
            'supplier' => $item['supplier'],
            'is_ppn' => $item['is_ppn'],
            'current' => $item['current'],
            'expected' => $expected,
            'status' => $isMatch ? 'SESUAI' : 'BEDA',
            'is_match' => $isMatch,
            'format_lama' => !$item['format_baru'],
            'ppn_mismatch' => $item['ppn_mismatch'],
            'duplicate' => $isDuplicate,
            'notes' => empty($notes) ? '-' : implode('; ', $notes),
        ];
    }

    $overall = [
        'total' => count($rows),
        'match' => count(array_filter($rows, fn ($row) => $row['is_match'])),
        'mismatch' => count(array_filter($rows, fn ($row) => !$row['is_match'])),
        'format_lama' => count(array_filter($rows, fn ($row) => $row['format_lama'])),
        'ppn_mismatch' => count(array_filter($rows, fn ($row) => $row['ppn_mismatch'])),
        'duplicate' => count(array_filter($rows, fn ($row) => $row['duplicate'])),
    ];

    $months = [];
    foreach ($rows as $row) {
        $months[$row['ym']]['year'] = $row['year'];
        $months[$row['ym']]['month'] = $row['month'];
        $months[$row['ym']]['rows'][] = $row;
    }
    ksort($months);

    $byMonth = [];
    foreach ($months as $ym => $monthData) {
        $monthRows = $monthData['rows'];
        $byMonth[] = [
            'ym' => $ym,
            'label' => monthName($monthData['month']) . ' ' . $monthData['year'],
            'total' => count($monthRows),
            'match' => count(array_filter($monthRows, fn ($row) => $row['is_match'])),
            'mismatch' => count(array_filter($monthRows, fn ($row) => !$row['is_match'])),
            'format_lama' => count(array_filter($monthRows, fn ($row) => $row['format_lama'])),
            'ppn_mismatch' => count(array_filter($monthRows, fn ($row) => $row['ppn_mismatch'])),
            'duplicate' => count(array_filter($monthRows, fn ($row) => $row['duplicate'])),
        ];
    }

    $seriesSummary = [];
    foreach ($rows as $row) {
        $key = implode('|', [$row['type'], $row['supplier'], $row['is_ppn'] ? '1' : '0']);
        if (!isset($seriesSummary[$key])) {
            $seriesSummary[$key] = [
                'type' => $row['type'],
                'supplier' => $row['supplier'],
                'is_ppn' => $row['is_ppn'],
                'total' => 0,
                'match' => 0,
                'mismatch' => 0,
            ];
        }
        $seriesSummary[$key]['total']++;
        $seriesSummary[$key]['match'] += $row['is_match'] ? 1 : 0;
        $seriesSummary[$key]['mismatch'] += $row['is_match'] ? 0 : 1;
    }
    uasort($seriesSummary, function ($a, $b) {
        $typeOrder = ['FINAL' => 0, 'PROFORMA' => 1];
        $typeCompare = ($typeOrder[$a['type']] ?? 9) <=> ($typeOrder[$b['type']] ?? 9);
        if ($typeCompare !== 0) {
            return $typeCompare;
        }
        $supplierCompare = strcmp($a['supplier'], $b['supplier']);
        if ($supplierCompare !== 0) {
            return $supplierCompare;
        }
        return ($b['is_ppn'] ? 1 : 0) <=> ($a['is_ppn'] ? 1 : 0);
    });

    foreach ($months as $ym => &$monthData) {
        $series = [];
        foreach ($monthData['rows'] as $row) {
            $key = implode('|', [$row['type'], $row['supplier'], $row['is_ppn'] ? '1' : '0']);
            $series[$key]['type'] = $row['type'];
            $series[$key]['supplier'] = $row['supplier'];
            $series[$key]['is_ppn'] = $row['is_ppn'];
            $series[$key]['rows'][] = $row;
        }
        uasort($series, function ($a, $b) {
            $typeOrder = ['FINAL' => 0, 'PROFORMA' => 1];
            $typeCompare = ($typeOrder[$a['type']] ?? 9) <=> ($typeOrder[$b['type']] ?? 9);
            if ($typeCompare !== 0) {
                return $typeCompare;
            }
            $supplierCompare = strcmp($a['supplier'], $b['supplier']);
            if ($supplierCompare !== 0) {
                return $supplierCompare;
            }
            return ($b['is_ppn'] ? 1 : 0) <=> ($a['is_ppn'] ? 1 : 0);
        });
        $monthData['series'] = $series;
    }
    unset($monthData);

    return [
        'rows' => $rows,
        'overall' => $overall,
        'by_month' => $byMonth,
        'by_series' => $seriesSummary,
        'months' => $months,
    ];
}

class InvoiceNumberingReportPdf extends Fpdf
{
    private array $report;
    private float $margin = 8;
    private float $pageW = 297;

    public function __construct(array $report)
    {
        parent::__construct('L', 'mm', 'A4');
        $this->report = $report;
        $this->SetMargins(8, 23, 8);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    public function Header(): void
    {
        $logoPath = dirname(__DIR__) . '/public/assets/logo.png';
        if (is_file($logoPath)) {
            $this->Image($logoPath, $this->margin, 7, 18);
        }

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(29, 7);
        $this->Cell(110, 5, 'Lunaray Beauty Factory', 0, 0, 'L');

        $this->SetFont('Arial', '', 6);
        $this->SetXY(29, 12);
        $this->Cell(150, 3, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kab. Bandung, Jawa Barat 40217', 0, 0, 'L');

        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(160, 7);
        $this->Cell(129, 5, 'LAPORAN ANALISIS PENOMORAN INVOICE', 0, 0, 'R');

        $this->SetFont('Arial', '', 7);
        $this->SetXY(160, 12);
        $this->Cell(129, 3, 'Perbandingan nomor invoice saat ini dengan aturan penomoran ERP', 0, 0, 'R');

        $this->SetDrawColor(180, 192, 204);
        $this->SetLineWidth(0.4);
        $this->Line($this->margin, 19.5, $this->pageW - $this->margin, 19.5);
        $this->SetY(23);
    }

    public function Footer(): void
    {
        $this->SetY(-11);
        $this->SetDrawColor(215, 222, 229);
        $this->SetLineWidth(0.3);
        $this->Line($this->margin, $this->GetY(), $this->pageW - $this->margin, $this->GetY());
        $this->SetY(-9.5);
        $this->SetFont('Arial', '', 6.5);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(150, 4, 'Dicetak: ' . date('d/m/Y H:i') . '  |  Sumber: t_invoices', 0, 0, 'L');
        $this->Cell(0, 4, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }

    public function generate(string $path): string
    {
        $this->AddPage();
        $this->drawSummary();

        $this->SetAutoPageBreak(false);
        $this->AddPage();
        $this->SetY(23);
        $this->drawDetails();

        $this->Output('F', $path);

        return $path;
    }

    private function drawSummary(): void
    {
        $overall = $this->report['overall'];
        $byMonth = $this->report['by_month'];
        $bySeries = $this->report['by_series'];

        $this->SetY(27);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 8, 'LAPORAN ANALISIS PENOMORAN INVOICE', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->MultiCell(281, 4, 'Perbandingan nomor invoice saat ini dengan aturan penomoran ERP. Laporan mencakup seluruh data invoice pada tabel t_invoices.', 0, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3);

        $firstMonth = $byMonth[0] ?? null;
        $lastMonth = $byMonth ? $byMonth[count($byMonth) - 1] : null;
        $period = $firstMonth && $lastMonth ? $firstMonth['label'] . ' s/d ' . $lastMonth['label'] : '-';

        $this->SetDrawColor(200, 214, 229);
        $this->SetFillColor(238, 244, 250);
        $this->SetFont('Arial', 'B', 6.5);
        $this->Cell(24, 7, 'Total invoice', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->Cell(16, 7, (string) $overall['total'], 1, 0, 'L', true);
        $this->SetFont('Arial', 'B', 6.5);
        $this->Cell(24, 7, 'Periode data', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->Cell(60, 7, $period, 1, 0, 'L', true);
        $this->SetFont('Arial', 'B', 6.5);
        $this->Cell(24, 7, 'Tanggal cetak', 1, 0, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->Cell(40, 7, date('d/m/Y H:i'), 1, 0, 'L', true);
        $this->Ln(10);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Aturan penomoran yang dianalisis', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7.5);

        $rules = [
            '1. Format PPN: PI|INV/{nomor}/{supplier}/P/{bulan romawi}/{tahun}, contoh PI/002/LCA/P/X/2026.',
            '2. Format non-PPN: PI|INV/{nomor}/{supplier}/{bulan romawi}/{tahun}, contoh PI/001/LCA/X/2026.',
            '3. PI untuk PROFORMA dan INV untuk FINAL. Urutan PI dan INV terpisah.',
            '4. Urutan terpisah per supplier (contoh LCA dan DIA memiliki seri sendiri).',
            '5. PPN dan non-PPN terpisah. PPN memakai /P, non-PPN tanpa /P.',
            '6. Nomor urut 3 digit, di-reset setiap bulan, dan nomor kosong terkecil diisi lebih dulu.',
            '7. Nomor lama tetap dihitung agar tidak dobel. Nomor lama tidak diubah; kolom Seharusnya adalah simulasi.',
        ];
        foreach ($rules as $rule) {
            $this->MultiCell(281, 4, $rule, 0, 'L');
        }
        $this->Ln(2);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Ringkasan keseluruhan', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.8);
        foreach ([['Total data', 35], ['Sesuai', 35], ['Beda', 35], ['Format lama', 50], ['Duplikat urutan', 45], ['Tanda /P tidak sesuai', 60]] as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(244, 248, 252);
        $this->SetFont('Arial', '', 7);
        $this->Cell(35, 6, (string) $overall['total'], 1, 0, 'C', true);
        $this->Cell(35, 6, (string) $overall['match'], 1, 0, 'C', true);
        $this->Cell(35, 6, (string) $overall['mismatch'], 1, 0, 'C', true);
        $this->Cell(50, 6, (string) $overall['format_lama'], 1, 0, 'C', true);
        $this->Cell(45, 6, (string) $overall['duplicate'], 1, 0, 'C', true);
        $this->Cell(60, 6, (string) $overall['ppn_mismatch'], 1, 0, 'C', true);
        $this->Ln(9);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Ringkasan per bulan', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.8);
        foreach ([['Bulan', 45], ['Total', 18], ['Sesuai', 18], ['Beda', 18], ['Format lama', 28], ['Duplikat', 22], ['Tanda /P tidak sesuai', 38]] as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        foreach ($byMonth as $index => $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $this->Cell(45, 4.8, $row['label'], 1, 0, 'L', true);
            $this->Cell(18, 4.8, (string) $row['total'], 1, 0, 'C', true);
            $this->Cell(18, 4.8, (string) $row['match'], 1, 0, 'C', true);
            $this->Cell(18, 4.8, (string) $row['mismatch'], 1, 0, 'C', true);
            $this->Cell(28, 4.8, (string) $row['format_lama'], 1, 0, 'C', true);
            $this->Cell(22, 4.8, (string) $row['duplicate'], 1, 0, 'C', true);
            $this->Cell(38, 4.8, (string) $row['ppn_mismatch'], 1, 0, 'C', true);
            $this->Ln();
        }
        $this->SetFillColor(238, 244, 250);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(45, 4.8, 'TOTAL', 1, 0, 'L', true);
        $this->Cell(18, 4.8, (string) $overall['total'], 1, 0, 'C', true);
        $this->Cell(18, 4.8, (string) $overall['match'], 1, 0, 'C', true);
        $this->Cell(18, 4.8, (string) $overall['mismatch'], 1, 0, 'C', true);
        $this->Cell(28, 4.8, (string) $overall['format_lama'], 1, 0, 'C', true);
        $this->Cell(22, 4.8, (string) $overall['duplicate'], 1, 0, 'C', true);
        $this->Cell(38, 4.8, (string) $overall['ppn_mismatch'], 1, 0, 'C', true);
        $this->Ln(9);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Ringkasan per seri', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.8);
        foreach ([['Seri', 95], ['Total', 23], ['Sesuai', 23], ['Beda', 23]] as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        $index = 0;
        foreach ($bySeries as $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $label = $row['type'] . ' - ' . $row['supplier'] . ' - ' . ($row['is_ppn'] ? 'PPN' : 'NON-PPN');
            $this->Cell(95, 4.8, $label, 1, 0, 'L', true);
            $this->Cell(23, 4.8, (string) $row['total'], 1, 0, 'C', true);
            $this->Cell(23, 4.8, (string) $row['match'], 1, 0, 'C', true);
            $this->Cell(23, 4.8, (string) $row['mismatch'], 1, 0, 'C', true);
            $this->Ln();
            $index++;
        }

        $this->Ln(2);
        $this->SetFont('Arial', '', 6.5);
        $this->SetTextColor(100, 100, 100);
        $this->MultiCell(281, 3.5, 'Catatan: kolom Seharusnya dihitung berurutan menurut tanggal pembuatan. Nomor yang sudah dipakai, termasuk format lama, tetap dihitung agar tidak dobel; nomor kosong terkecil dipilih. Duplikat urutan ditandai. Invoice yang sudah dihapus tidak dapat direkonstruksi. Laporan ini tidak mengubah data apa pun.', 0, 'L');
        $this->SetTextColor(0, 0, 0);
    }

    private function drawDetails(): void
    {
        $months = $this->report['months'];
        $lastMonthKey = array_key_last($months);

        foreach ($months as $ym => $monthData) {
            $monthLabel = 'DETAIL ' . strtoupper(monthName($monthData['month'])) . ' ' . $monthData['year'] . ' - ' . count($monthData['rows']) . ' INVOICE';

            if ($this->GetY() + 14 > $this->PageBreakTrigger) {
                $this->AddPage();
            }
            $this->drawMonthHeader($monthLabel);

            foreach ($monthData['series'] as $series) {
                $seriesLabel = $series['type'] . ' - ' . $series['supplier'] . ' - ' . ($series['is_ppn'] ? 'PPN' : 'NON-PPN') . ' (' . count($series['rows']) . ' invoice)';

                if ($this->GetY() + 26 > $this->PageBreakTrigger) {
                    $this->AddPage();
                    $this->drawMonthHeader($monthLabel . ' (LANJUTAN)');
                }

                $this->drawSeriesHeader($seriesLabel);
                $this->drawTableHeader();

                foreach ($series['rows'] as $index => $row) {
                    $this->SetFont('Arial', '', 6.5);
                    $texts = [
                        (string) ($index + 1),
                        (string) $row['id'],
                        $row['date_text'],
                        $row['current'],
                        $row['expected'],
                        $row['status'],
                        $row['notes'],
                    ];
                    $widths = [10, 12, 18, 82, 82, 18, 59];
                    $aligns = ['C', 'C', 'C', 'L', 'L', 'C', 'L'];
                    $lineHeight = 3.1;
                    $maxLines = 1;
                    foreach ($texts as $i => $text) {
                        $maxLines = max($maxLines, textLines($this, $text, $widths[$i] - 1.6));
                    }
                    $rowHeight = max(5.2, $maxLines * $lineHeight + 2.0);

                    if ($this->GetY() + $rowHeight > $this->PageBreakTrigger) {
                        $this->AddPage();
                        $this->drawMonthHeader($monthLabel . ' (LANJUTAN)');
                        $this->drawSeriesHeader($seriesLabel);
                        $this->drawTableHeader();
                    }

                    $y = $this->GetY();
                    $x = $this->margin;
                    foreach ($texts as $i => $text) {
                        $this->SetDrawColor(201, 216, 229);
                        $this->Rect($x, $y, $widths[$i], $rowHeight);
                        $this->SetXY($x + 0.8, $y + 0.9);

                        if ($i === 5) {
                            $this->SetTextColor($row['is_match'] ? 27 : 179, $row['is_match'] ? 127 : 38, $row['is_match'] ? 59 : 30);
                            $this->SetFont('Arial', 'B', 6.5);
                        } elseif ($i === 6 && $row['notes'] !== '-') {
                            $this->SetTextColor(122, 75, 0);
                            $this->SetFont('Arial', '', 6.3);
                        } else {
                            $this->SetTextColor(0, 0, 0);
                            $this->SetFont('Arial', '', 6.5);
                        }

                        $this->MultiCell($widths[$i] - 1.6, $lineHeight, $text, 0, $aligns[$i]);
                        $x += $widths[$i];
                    }
                    $this->SetTextColor(0, 0, 0);
                    $this->SetY($y + $rowHeight);
                }

                $this->Ln(2);
            }

            if ($ym !== $lastMonthKey) {
                $this->Ln(1);
            }
        }
    }

    private function drawMonthHeader(string $label): void
    {
        $this->SetFillColor(220, 232, 243);
        $this->SetTextColor(11, 79, 138);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(281, 7, $label, 0, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(1);
    }

    private function drawSeriesHeader(string $label): void
    {
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 7.5);
        $this->Cell(281, 6, $label, 0, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);
    }

    private function drawTableHeader(): void
    {
        $headers = ['No', 'ID', 'Tanggal', 'No. Invoice Sekarang', 'No. Seharusnya', 'Status', 'Keterangan'];
        $widths = [10, 12, 18, 82, 82, 18, 59];
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(220, 230, 240);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 6.5);
        foreach ($headers as $i => $header) {
            $this->Cell($widths[$i], 6, $header, 1, 0, 'C', true);
        }
        $this->Ln();
    }
}

$pdo = connectDb();
$invoices = $pdo->query(
    "SELECT i.id, i.invoice_no, i.type, i.is_ppn, i.po_id, i.created_at, s.supplier_code
     FROM t_invoices i
     LEFT JOIN t_purchase_orders po ON po.id = i.po_id
     LEFT JOIN m_supplier s ON s.id = po.supplier_id
     ORDER BY i.created_at ASC, i.id ASC"
)->fetchAll();

$report = buildReport($invoices);
$outputDir = __DIR__ . '/output';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}
$outputPath = $outputDir . '/Laporan_Analisis_Penomoran_Invoice_' . date('Ymd_His') . '.pdf';

$pdf = new InvoiceNumberingReportPdf($report);
$pdf->generate($outputPath);

echo 'PDF: ' . $outputPath . PHP_EOL;
echo 'Total: ' . $report['overall']['total']
    . ' | Sesuai: ' . $report['overall']['match']
    . ' | Beda: ' . $report['overall']['mismatch'] . PHP_EOL;
