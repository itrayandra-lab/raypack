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

const SJ_PATTERN = '/^(\d{3,})\/SJ-([A-Za-z]+)\/([A-Za-z0-9._-]+)\/([IVX]+)\/(\d{4})$/i';

const CATEGORY_ORDER = ['BB' => 0, 'FG' => 1, 'KMS' => 2, 'BRG' => 3, 'XXX' => 9];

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

function romanToMonth(string $roman): ?int
{
    $index = array_search(strtoupper($roman), ROMAN_MONTHS, true);

    return $index === false ? null : (int) $index;
}

function monthName(int $month): string
{
    return MONTH_NAMES[$month] ?? '-';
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

function parseSjNumber(string $sjNo): ?array
{
    if (!preg_match(SJ_PATTERN, trim($sjNo), $match)) {
        return null;
    }

    return [
        'seq' => (int) $match[1],
        'category' => strtoupper($match[2]),
        'company' => strtoupper($match[3]),
        'month' => romanToMonth($match[4]),
        'year' => (int) $match[5],
    ];
}

function buildReport(array $rows): array
{
    $prepared = [];

    foreach ($rows as $row) {
        $date = new DateTime($row['delivery_date']);
        $createdAt = !empty($row['created_at']) ? new DateTime($row['created_at']) : $date;
        $ym = $date->format('Y-m');
        $month = (int) $date->format('n');
        $year = (int) $date->format('Y');
        $category = strtoupper(trim((string) ($row['category_code'] ?? ''))) ?: 'XXX';
        $companyCode = strtoupper(trim((string) ($row['company_code'] ?? ''))) ?: 'LCA';
        $companyName = trim((string) ($row['company_name'] ?? '')) ?: '-';
        $current = trim((string) ($row['sj_no'] ?? ''));
        $parsed = parseSjNumber($current);
        $orderNumber = ($row['order_number'] !== null && $row['order_number'] !== '')
            ? (int) $row['order_number']
            : null;

        $prepared[] = [
            'id' => (int) $row['id'],
            'date' => $date,
            'created_at' => $createdAt,
            'date_text' => $date->format('d/m/Y'),
            'ym' => $ym,
            'year' => $year,
            'month' => $month,
            'category' => $category,
            'company_code' => $companyCode,
            'company_name' => $companyName,
            'group_key' => implode('|', [$ym, $category, $companyCode]),
            'current' => $current,
            'parsed' => $parsed,
            'order_number' => $orderNumber,
        ];
    }

    usort($prepared, function (array $a, array $b): int {
        $dateCompare = $a['created_at'] <=> $b['created_at'];
        return $dateCompare !== 0 ? $dateCompare : $a['id'] <=> $b['id'];
    });

    $counters = [];
    $seenSequences = [];
    $result = [];

    foreach ($prepared as $item) {
        $groupKey = $item['group_key'];
        $counters[$groupKey] = ($counters[$groupKey] ?? 0) + 1;
        $expectedSeq = $counters[$groupKey];

        $parsed = $item['parsed'];
        $seq = $parsed['seq'] ?? null;
        $isDuplicate = $seq !== null && isset($seenSequences[$groupKey][$seq]);
        if ($seq !== null) {
            $seenSequences[$groupKey][$seq] = true;
        }

        $expected = sprintf(
            '%03d/SJ-%s/%s/%s/%d',
            $expectedSeq,
            $item['category'],
            $item['company_code'],
            romanMonth($item['month']),
            $item['year']
        );

        $formatNotes = [];
        if ($parsed === null) {
            $formatStatus = 'BEBAS';
            $formatNotes[] = 'Tidak mengikuti pola';
        } else {
            if ($parsed['category'] !== $item['category']) {
                $formatNotes[] = 'Kategori beda (' . $parsed['category'] . ' vs ' . $item['category'] . ')';
            }
            if ($parsed['company'] !== $item['company_code']) {
                $formatNotes[] = 'Kode company beda (' . $parsed['company'] . ' vs ' . $item['company_code'] . ')';
            }
            if ($parsed['month'] !== $item['month'] || $parsed['year'] !== $item['year']) {
                $formatNotes[] = 'Bulan/tahun nomor beda';
            }
            $formatStatus = $formatNotes === [] ? 'SESUAI' : 'BEDA';
        }

        if ($seq === null) {
            $urutanStatus = 'BEBAS';
        } elseif ($isDuplicate) {
            $urutanStatus = 'DUPLIKAT';
        } elseif ($seq === $expectedSeq) {
            $urutanStatus = 'SESUAI';
        } elseif ($seq > $expectedSeq) {
            $urutanStatus = 'LOMPAT';
        } else {
            $urutanStatus = 'MUNDUR';
        }

        $orderStatus = $item['order_number'] === $seq ? 'SINKRON' : 'BEDA';

        $notes = $formatNotes;
        if ($urutanStatus === 'LOMPAT') {
            $notes[] = 'Lompatan urutan +' . ($seq - $expectedSeq);
        } elseif ($urutanStatus === 'MUNDUR') {
            $notes[] = 'Urutan mundur -' . ($expectedSeq - $seq);
        } elseif ($urutanStatus === 'DUPLIKAT') {
            $notes[] = 'Duplikat urutan ' . $seq;
        }
        if ($orderStatus === 'BEDA') {
            $notes[] = 'Order number ' . ($item['order_number'] ?? '-') . ' vs urutan ' . ($seq ?? '-');
        }
        if ($notes === []) {
            $notes[] = '-';
        }

        $perluCek = $formatStatus !== 'SESUAI'
            || $urutanStatus !== 'SESUAI'
            || $orderStatus !== 'SINKRON';

        $result[] = [
            'id' => $item['id'],
            'date' => $item['date'],
            'date_text' => $item['date_text'],
            'ym' => $item['ym'],
            'year' => $item['year'],
            'month' => $item['month'],
            'category' => $item['category'],
            'company_code' => $item['company_code'],
            'company_name' => $item['company_name'],
            'group_key' => $groupKey,
            'current' => $item['current'],
            'expected' => $expected,
            'format_status' => $formatStatus,
            'urutan_status' => $urutanStatus,
            'order_status' => $orderStatus,
            'order_number' => $item['order_number'],
            'seq' => $seq,
            'expected_seq' => $expectedSeq,
            'notes' => implode('; ', $notes),
            'perlu_cek' => $perluCek,
            'is_duplicate' => $isDuplicate,
            'is_company_mismatch' => $parsed !== null && $parsed['company'] !== $item['company_code'],
        ];
    }

    $overall = [
        'total' => count($result),
        'format_sesuai' => 0,
        'format_beda' => 0,
        'format_bebas' => 0,
        'urutan_sesuai' => 0,
        'urutan_lompat' => 0,
        'urutan_mundur' => 0,
        'urutan_duplikat' => 0,
        'urutan_bebas' => 0,
        'order_sinkron' => 0,
        'order_beda' => 0,
        'company_beda' => 0,
        'perlu_cek' => 0,
    ];

    foreach ($result as $row) {
        $overall['format_' . strtolower($row['format_status'])]++;
        $overall['urutan_' . strtolower($row['urutan_status'])]++;
        $overall['order_' . strtolower($row['order_status'])]++;
        if ($row['is_company_mismatch']) {
            $overall['company_beda']++;
        }
        if ($row['perlu_cek']) {
            $overall['perlu_cek']++;
        }
    }

    $months = [];
    foreach ($result as $row) {
        if (!isset($months[$row['ym']])) {
            $months[$row['ym']] = [
                'ym' => $row['ym'],
                'year' => $row['year'],
                'month' => $row['month'],
                'rows' => [],
                'series' => [],
            ];
        }
        $months[$row['ym']]['rows'][] = $row;
    }
    ksort($months);

    $byMonth = [];
    foreach ($months as $ym => &$monthData) {
        foreach ($monthData['rows'] as $row) {
            $seriesKey = implode('|', [$row['category'], $row['company_code']]);
            $monthData['series'][$seriesKey]['category'] = $row['category'];
            $monthData['series'][$seriesKey]['company_code'] = $row['company_code'];
            $monthData['series'][$seriesKey]['company_name'] = $row['company_name'];
            $monthData['series'][$seriesKey]['rows'][] = $row;
        }
        uasort($monthData['series'], function (array $a, array $b): int {
            $categoryCompare = (CATEGORY_ORDER[$a['category']] ?? 9) <=> (CATEGORY_ORDER[$b['category']] ?? 9);
            return $categoryCompare !== 0 ? $categoryCompare : strcmp($a['company_code'], $b['company_code']);
        });

        $monthRows = $monthData['rows'];
        $byMonth[] = [
            'ym' => $ym,
            'label' => monthName($monthData['month']) . ' ' . $monthData['year'],
            'total' => count($monthRows),
            'format_sesuai' => count(array_filter($monthRows, fn ($r) => $r['format_status'] === 'SESUAI')),
            'format_beda' => count(array_filter($monthRows, fn ($r) => $r['format_status'] === 'BEDA')),
            'urutan_sesuai' => count(array_filter($monthRows, fn ($r) => $r['urutan_status'] === 'SESUAI')),
            'urutan_lompat' => count(array_filter($monthRows, fn ($r) => $r['urutan_status'] === 'LOMPAT')),
            'urutan_mundur' => count(array_filter($monthRows, fn ($r) => $r['urutan_status'] === 'MUNDUR')),
            'urutan_duplikat' => count(array_filter($monthRows, fn ($r) => $r['urutan_status'] === 'DUPLIKAT')),
            'order_beda' => count(array_filter($monthRows, fn ($r) => $r['order_status'] === 'BEDA')),
            'perlu_cek' => count(array_filter($monthRows, fn ($r) => $r['perlu_cek'])),
        ];
    }
    unset($monthData);

    $seriesSummary = [];
    foreach ($result as $row) {
        $key = implode('|', [$row['category'], $row['company_code']]);
        if (!isset($seriesSummary[$key])) {
            $seriesSummary[$key] = [
                'category' => $row['category'],
                'company_code' => $row['company_code'],
                'company_name' => $row['company_name'],
                'total' => 0,
                'format_sesuai' => 0,
                'format_beda' => 0,
                'urutan_sesuai' => 0,
                'order_beda' => 0,
                'perlu_cek' => 0,
                'max_order' => 0,
                'max_seq' => 0,
                'last_number' => '-',
                'last_date' => null,
            ];
        }
        $seriesSummary[$key]['total']++;
        $seriesSummary[$key]['format_sesuai'] += $row['format_status'] === 'SESUAI' ? 1 : 0;
        $seriesSummary[$key]['format_beda'] += $row['format_status'] === 'BEDA' ? 1 : 0;
        $seriesSummary[$key]['urutan_sesuai'] += $row['urutan_status'] === 'SESUAI' ? 1 : 0;
        $seriesSummary[$key]['order_beda'] += $row['order_status'] === 'BEDA' ? 1 : 0;
        $seriesSummary[$key]['perlu_cek'] += $row['perlu_cek'] ? 1 : 0;
        $seriesSummary[$key]['max_order'] = max($seriesSummary[$key]['max_order'], $row['order_number'] ?? 0);
        $seriesSummary[$key]['max_seq'] = max($seriesSummary[$key]['max_seq'], $row['seq'] ?? 0);
        if ($seriesSummary[$key]['last_date'] === null || $row['date'] >= $seriesSummary[$key]['last_date']) {
            $seriesSummary[$key]['last_date'] = $row['date'];
            $seriesSummary[$key]['last_number'] = $row['current'];
        }
    }
    uasort($seriesSummary, function (array $a, array $b): int {
        $categoryCompare = (CATEGORY_ORDER[$a['category']] ?? 9) <=> (CATEGORY_ORDER[$b['category']] ?? 9);
        return $categoryCompare !== 0 ? $categoryCompare : strcmp($a['company_code'], $b['company_code']);
    });

    $groupSummary = [];
    foreach ($result as $row) {
        $key = $row['group_key'];
        if (!isset($groupSummary[$key])) {
            $groupSummary[$key] = [
                'ym' => $row['ym'],
                'year' => $row['year'],
                'month' => $row['month'],
                'category' => $row['category'],
                'company_code' => $row['company_code'],
                'company_name' => $row['company_name'],
                'total' => 0,
                'max_order' => 0,
                'max_seq' => 0,
                'seqs' => [],
                'last_number' => '-',
                'last_date' => null,
            ];
        }
        $groupSummary[$key]['total']++;
        $groupSummary[$key]['max_order'] = max($groupSummary[$key]['max_order'], $row['order_number'] ?? 0);
        $groupSummary[$key]['max_seq'] = max($groupSummary[$key]['max_seq'], $row['seq'] ?? 0);
        if ($row['seq'] !== null) {
            $groupSummary[$key]['seqs'][$row['seq']] = true;
        }
        if ($groupSummary[$key]['last_date'] === null || $row['date'] >= $groupSummary[$key]['last_date']) {
            $groupSummary[$key]['last_date'] = $row['date'];
            $groupSummary[$key]['last_number'] = $row['current'];
        }
    }
    ksort($groupSummary);

    $nextNumbers = [];
    foreach ($groupSummary as $key => $group) {
        $highest = max($group['max_order'], $group['max_seq']);
        $nextSeq = $highest + 1;
        $seqs = array_keys($group['seqs']);
        sort($seqs);
        $missing = [];
        $maxSeq = $seqs === [] ? 0 : max($seqs);
        for ($i = 1; $i <= $maxSeq; $i++) {
            if (!in_array($i, $seqs, true)) {
                $missing[] = $i;
            }
        }
        $nextNumbers[] = [
            'label' => monthName($group['month']) . ' ' . $group['year'] . ' - ' . $group['category'] . ' - ' . $group['company_code'],
            'category' => $group['category'],
            'company_code' => $group['company_code'],
            'company_name' => $group['company_name'],
            'total' => $group['total'],
            'max_order' => $group['max_order'],
            'max_seq' => $group['max_seq'],
            'next_number' => sprintf(
                '%03d/SJ-%s/%s/%s/%d',
                $nextSeq,
                $group['category'],
                $group['company_code'],
                romanMonth($group['month']),
                $group['year']
            ),
            'missing' => $missing,
            'last_number' => $group['last_number'],
        ];
    }

    $formatIssues = array_values(array_filter($result, fn ($r) => $r['format_status'] === 'BEDA' || $r['format_status'] === 'BEBAS'));
    $orderIssues = array_values(array_filter($result, fn ($r) => $r['order_status'] === 'BEDA'));
    $duplicateIssues = array_values(array_filter($result, fn ($r) => $r['is_duplicate']));

    $findings = [];
    $findings[] = 'Total ' . $overall['total'] . ' surat jalan dianalisis. Format sesuai: ' . $overall['format_sesuai']
        . ', menyimpang: ' . $overall['format_beda'] . ', bebas/lama: ' . $overall['format_bebas'] . '.';
    if ($formatIssues !== []) {
        $parts = [];
        foreach (array_slice($formatIssues, 0, 8) as $issue) {
            $parts[] = 'ID ' . $issue['id'] . ' (' . $issue['current'] . ' -> ' . $issue['expected'] . ')';
        }
        $findings[] = 'Nomor dengan komponen format tidak sesuai: ' . implode('; ', $parts)
            . (count($formatIssues) > 8 ? '; dan ' . (count($formatIssues) - 8) . ' lainnya.' : '.');
    } else {
        $findings[] = 'Tidak ada nomor dengan komponen format yang menyimpang.';
    }
    if ($orderIssues !== []) {
        $ids = array_map(fn ($r) => (string) $r['id'], $orderIssues);
        $findings[] = 'Order number tidak sinkron dengan urutan pada nomor: ' . count($orderIssues)
            . ' data (ID ' . implode(', ', array_slice($ids, 0, 20)) . (count($ids) > 20 ? ', ...' : '') . ').';
    } else {
        $findings[] = 'Seluruh order number sinkron dengan urutan pada nomor surat jalan.';
    }
    $findings[] = 'Duplikat urutan: ' . count($duplicateIssues) . ' data.';
    $gapParts = [];
    foreach ($nextNumbers as $group) {
        if ($group['missing'] !== []) {
            $gapParts[] = $group['label'] . ' ('
                . count($group['missing']) . ' celah: '
                . implode(', ', array_map(fn ($n) => sprintf('%03d', $n), array_slice($group['missing'], 0, 12)))
                . (count($group['missing']) > 12 ? ', ...' : '') . ')';
        }
    }
    if ($gapParts !== []) {
        $findings[] = 'Celah nomor per seri: ' . implode('; ', $gapParts)
            . '. Celah tidak dipakai ulang; ERP melanjutkan dari nomor tertinggi.';
    } else {
        $findings[] = 'Tidak ada celah nomor pada setiap seri.';
    }
    $nextParts = [];
    foreach ($nextNumbers as $group) {
        $nextParts[] = $group['category'] . ' - ' . $group['company_code'] . ': ' . $group['next_number'];
    }
    if ($nextParts !== []) {
        $findings[] = 'Nomor berikutnya per seri: ' . implode('; ', $nextParts) . '.';
    }
    $findings[] = 'Catatan: data lama dapat berasal dari aturan penomoran sebelum pemisahan per company. '
        . 'Laporan ini tidak mengubah data; kolom Seharusnya adalah simulasi urutan bersih per bulan, kategori, dan company.';

    return [
        'rows' => $result,
        'overall' => $overall,
        'by_month' => $byMonth,
        'by_series' => $seriesSummary,
        'months' => $months,
        'next_numbers' => $nextNumbers,
        'findings' => $findings,
    ];
}

class SuratJalanNumberingReportPdf extends Fpdf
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
        $this->Cell(129, 5, 'LAPORAN ANALISIS PENOMORAN SURAT JALAN', 0, 0, 'R');

        $this->SetFont('Arial', '', 7);
        $this->SetXY(160, 12);
        $this->Cell(129, 3, 'Perbandingan nomor surat jalan saat ini dengan aturan penomoran ERP', 0, 0, 'R');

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
        $this->Cell(150, 4, 'Dicetak: ' . date('d/m/Y H:i') . '  |  Sumber: t_delivery_note, m_company', 0, 0, 'L');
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
        $nextNumbers = $this->report['next_numbers'];

        $this->SetY(27);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 8, 'LAPORAN ANALISIS PENOMORAN SURAT JALAN', 0, 1, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->MultiCell(281, 4, 'Perbandingan nomor surat jalan saat ini dengan aturan penomoran ERP. Laporan mencakup seluruh data surat jalan pada tabel t_delivery_note.', 0, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3);

        $firstMonth = $byMonth[0] ?? null;
        $lastMonth = $byMonth ? $byMonth[count($byMonth) - 1] : null;
        $period = $firstMonth && $lastMonth ? $firstMonth['label'] . ' s/d ' . $lastMonth['label'] : '-';

        $this->SetDrawColor(200, 214, 229);
        $this->SetFillColor(238, 244, 250);
        $this->SetFont('Arial', 'B', 6.5);
        $this->Cell(24, 7, 'Total surat jalan', 1, 0, 'L', true);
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
            '1. Format: {urut:003}/SJ-{kategori}/{kode company}/{bulan romawi}/{tahun}, contoh 001/SJ-FG/LCA/X/2026.',
            '2. Kategori: BB (Bahan Baku), FG (Finish Good), KMS (Kemasan), BRG (Barang).',
            '3. Kode company diambil dari m_company.code. Jika company kosong, dipakai LCA.',
            '4. Urutan 3 digit, di-reset setiap bulan, per kategori, dan per company.',
            '5. Nomor manual yang mengikuti format melanjutkan urutan; nomor manual bebas tidak menggeser urutan otomatis.',
            '6. Nomor surat jalan harus unik (unique index pada t_delivery_note.sj_no).',
            '7. order_number internal harus sama dengan urutan yang tertulis pada nomor surat jalan.',
            '8. Nomor lama tidak diubah. Kolom Seharusnya adalah simulasi urutan bersih berdasarkan tanggal pembuatan.',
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
        $this->SetFont('Arial', 'B', 6.3);
        $overallHeaders = [
            ['Total', 28], ['Format sesuai', 26], ['Format beda', 24], ['Format bebas', 24],
            ['Urutan sesuai', 28], ['Urutan lompat', 28], ['Urutan mundur', 24], ['Duplikat', 20],
            ['Order sinkron', 26], ['Order beda', 24], ['Company beda', 29],
        ];
        foreach ($overallHeaders as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(244, 248, 252);
        $this->SetFont('Arial', '', 7);
        $overallValues = [
            $overall['total'], $overall['format_sesuai'], $overall['format_beda'], $overall['format_bebas'],
            $overall['urutan_sesuai'], $overall['urutan_lompat'], $overall['urutan_mundur'], $overall['urutan_duplikat'],
            $overall['order_sinkron'], $overall['order_beda'], $overall['company_beda'],
        ];
        foreach ($overallValues as $index => $value) {
            $this->Cell($overallHeaders[$index][1], 6, (string) $value, 1, 0, 'C', true);
        }
        $this->Ln(9);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Ringkasan per bulan', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.5);
        $monthHeaders = [
            ['Bulan', 72], ['Total', 18], ['Format sesuai', 25], ['Format beda', 23],
            ['Urutan sesuai', 25], ['Urutan lompat', 25], ['Urutan mundur', 23], ['Duplikat', 20],
            ['Order beda', 25], ['Perlu cek', 25],
        ];
        foreach ($monthHeaders as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        foreach ($byMonth as $index => $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $values = [
                $row['label'], $row['total'], $row['format_sesuai'], $row['format_beda'],
                $row['urutan_sesuai'], $row['urutan_lompat'], $row['urutan_mundur'], $row['urutan_duplikat'],
                $row['order_beda'], $row['perlu_cek'],
            ];
            foreach ($values as $i => $value) {
                $this->Cell($monthHeaders[$i][1], 4.8, (string) $value, 1, 0, $i === 0 ? 'L' : 'C', true);
            }
            $this->Ln();
        }
        $this->SetFillColor(238, 244, 250);
        $this->SetFont('Arial', 'B', 7);
        $monthTotals = [
            'TOTAL', $overall['total'], $overall['format_sesuai'], $overall['format_beda'],
            $overall['urutan_sesuai'], $overall['urutan_lompat'], $overall['urutan_mundur'], $overall['urutan_duplikat'],
            $overall['order_beda'], $overall['perlu_cek'],
        ];
        foreach ($monthTotals as $i => $value) {
            $this->Cell($monthHeaders[$i][1], 4.8, (string) $value, 1, 0, $i === 0 ? 'L' : 'C', true);
        }
        $this->Ln(9);

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Ringkasan per seri', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.5);
        $seriesHeaders = [
            ['Seri', 95], ['Total', 20], ['Format sesuai', 26], ['Urutan sesuai', 26],
            ['Order beda', 24], ['Perlu cek', 30], ['Nomor terakhir', 30], ['Nomor berikutnya', 30],
        ];
        foreach ($seriesHeaders as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        $index = 0;
        foreach ($bySeries as $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $highest = max($row['max_order'], $row['max_seq']);
            $nextNumber = sprintf(
                '%03d/SJ-%s/%s/%s/%d',
                $highest + 1,
                $row['category'],
                $row['company_code'],
                romanMonth((int) date('n')),
                (int) date('Y')
            );
            $label = $row['category'] . ' - ' . $row['company_code'] . ($row['company_name'] !== '-' ? ' (' . $row['company_name'] . ')' : '');
            $values = [
                $label, $row['total'], $row['format_sesuai'], $row['urutan_sesuai'],
                $row['order_beda'], $row['perlu_cek'], $row['last_number'], $nextNumber,
            ];
            foreach ($values as $i => $value) {
                $this->Cell($seriesHeaders[$i][1], 4.8, (string) $value, 1, 0, $i === 0 ? 'L' : 'C', true);
            }
            $this->Ln();
            $index++;
        }

        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Nomor berikutnya per seri (per bulan)', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(185, 202, 217);
        $this->SetFillColor(11, 79, 138);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 6.5);
        $nextHeaders = [
            ['Periode / kategori / company', 70], ['Total', 16], ['Max order', 22], ['Max urut', 22],
            ['Nomor berikutnya', 82], ['Celah nomor', 69],
        ];
        foreach ($nextHeaders as $header) {
            $this->Cell($header[1], 6, $header[0], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6.5);
        foreach ($nextNumbers as $index => $row) {
            $this->SetFillColor($index % 2 === 0 ? 247 : 255, $index % 2 === 0 ? 250 : 255, $index % 2 === 0 ? 252 : 255);
            $missing = $row['missing'] === []
                ? '-'
                : count($row['missing']) . ' celah: ' . implode(', ', array_map(fn ($n) => sprintf('%03d', $n), array_slice($row['missing'], 0, 14)))
                    . (count($row['missing']) > 14 ? ', ...' : '');
            $values = [
                $row['label'], $row['total'], (string) $row['max_order'], (string) $row['max_seq'],
                $row['next_number'], $missing,
            ];
            foreach ($values as $i => $value) {
                $this->Cell($nextHeaders[$i][1], 4.8, (string) $value, 1, 0, $i === 0 ? 'L' : 'C', true);
            }
            $this->Ln();
        }

        $this->Ln(4);
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(11, 79, 138);
        $this->Cell(0, 5, 'Temuan utama', 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 7);
        foreach ($this->report['findings'] as $finding) {
            $this->MultiCell(281, 3.8, '- ' . $finding, 0, 'L');
        }

        $this->Ln(1);
        $this->SetFont('Arial', '', 6.3);
        $this->SetTextColor(100, 100, 100);
        $this->MultiCell(281, 3.4, 'Catatan: kolom Seharusnya dihitung berurutan menurut tanggal pembuatan per bulan, kategori, dan company. Nomor yang sudah dipakai tetap dihitung agar tidak dobel. Nomor manual yang melompat tetap ditandai sebagai lompatan. Laporan ini tidak mengubah data apa pun.', 0, 'L');
        $this->SetTextColor(0, 0, 0);
    }

    private function drawDetails(): void
    {
        $months = $this->report['months'];
        $lastMonthKey = array_key_last($months);

        foreach ($months as $ym => $monthData) {
            $monthLabel = 'DETAIL ' . strtoupper(monthName($monthData['month'])) . ' ' . $monthData['year'] . ' - ' . count($monthData['rows']) . ' SURAT JALAN';

            if ($this->GetY() + 14 > $this->PageBreakTrigger) {
                $this->AddPage();
            }
            $this->drawMonthHeader($monthLabel);

            foreach ($monthData['series'] as $series) {
                $seriesLabel = $series['category'] . ' - ' . $series['company_code']
                    . ($series['company_name'] !== '-' ? ' (' . $series['company_name'] . ')' : '')
                    . ' (' . count($series['rows']) . ' surat jalan)';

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
                        $row['format_status'],
                        $row['urutan_status'],
                        $row['order_status'],
                        $row['notes'],
                    ];
                    $widths = [10, 12, 18, 66, 66, 18, 18, 18, 55];
                    $aligns = ['C', 'C', 'C', 'L', 'L', 'C', 'C', 'C', 'L'];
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
                            $this->SetTextColor(
                                $row['format_status'] === 'SESUAI' ? 27 : ($row['format_status'] === 'BEDA' ? 179 : 122),
                                $row['format_status'] === 'SESUAI' ? 127 : ($row['format_status'] === 'BEDA' ? 38 : 75),
                                $row['format_status'] === 'SESUAI' ? 59 : ($row['format_status'] === 'BEDA' ? 30 : 0)
                            );
                            $this->SetFont('Arial', 'B', 6.3);
                        } elseif ($i === 6) {
                            $this->SetTextColor(
                                $row['urutan_status'] === 'SESUAI' ? 27 : ($row['urutan_status'] === 'BEBAS' ? 122 : 179),
                                $row['urutan_status'] === 'SESUAI' ? 127 : ($row['urutan_status'] === 'BEBAS' ? 75 : 38),
                                $row['urutan_status'] === 'SESUAI' ? 59 : ($row['urutan_status'] === 'BEBAS' ? 0 : 30)
                            );
                            $this->SetFont('Arial', 'B', 6.3);
                        } elseif ($i === 7) {
                            $this->SetTextColor(
                                $row['order_status'] === 'SINKRON' ? 27 : 179,
                                $row['order_status'] === 'SINKRON' ? 127 : 38,
                                $row['order_status'] === 'SINKRON' ? 59 : 30
                            );
                            $this->SetFont('Arial', 'B', 6.3);
                        } elseif ($i === 8 && $row['notes'] !== '-') {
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
        $headers = ['No', 'ID', 'Tanggal', 'No. Surat Jalan Sekarang', 'No. Seharusnya', 'Format', 'Urutan', 'Order', 'Keterangan'];
        $widths = [10, 12, 18, 66, 66, 18, 18, 18, 55];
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
$rows = $pdo->query(
    "SELECT dn.id, dn.sj_no, dn.order_number, dn.category_code, dn.company_id,
            dn.delivery_date, dn.created_at, c.code AS company_code, c.nama AS company_name
     FROM t_delivery_note dn
     LEFT JOIN m_company c ON c.id = dn.company_id
     ORDER BY dn.created_at ASC, dn.id ASC"
)->fetchAll();

$report = buildReport($rows);
$outputDir = __DIR__ . '/output';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}
$outputPath = $outputDir . '/Laporan_Analisis_Penomoran_Surat_Jalan_' . date('Ymd_His') . '.pdf';

$pdf = new SuratJalanNumberingReportPdf($report);
$pdf->generate($outputPath);

echo 'PDF: ' . $outputPath . PHP_EOL;
echo 'Total: ' . $report['overall']['total']
    . ' | Format sesuai: ' . $report['overall']['format_sesuai']
    . ' | Format beda: ' . $report['overall']['format_beda']
    . ' | Order beda: ' . $report['overall']['order_beda']
    . ' | Perlu cek: ' . $report['overall']['perlu_cek'] . PHP_EOL;
