<?php

namespace App\Fpdf;

use App\Models\PurchaseOrder;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;

class PurchaseOrderPrint2Fpdf extends Fpdf
{
    protected $po;
    protected $supplier;
    protected $customer;
    protected $company;
    protected $showPrices;
    protected $blue = [0, 84, 166];
    protected $white = [255, 255, 255];
    protected $pw = 210;
    protected $lm = 15;
    protected $rm = 15;
    protected $printW;

    public function __construct($po)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->po = $po;
        $this->supplier = $po->supplier ?? null;
        $this->customer = $po->customer ?? null;
        $this->company = $po->poSource ?? null;
        $this->showPrices = auth()->user()->can('view purchase order prices');
        $this->printW = $this->pw - $this->lm - $this->rm;
        $this->SetMargins($this->lm, $this->lm, $this->rm);
        $this->SetAutoPageBreak(true, 20);
        $this->AliasNbPages();
    }

    public function build()
    {
        $this->AddPage();

        $this->drawHeader();
        $afterHeaderY = $this->drawSupplierSection();
        $this->SetY($afterHeaderY);

        $this->drawTable();
        $this->drawNoteAndSummary();
        $this->drawSignature();

        return $this->Output('S', $this->getFilename());
    }

    public function getFilename()
    {
        return 'PO_' . str_replace(['/', '\\', ' '], '_', $this->po->po_number ?? $this->po->id) . '.pdf';
    }

    protected function drawHeader()
    {
        $po = $this->po;
        $rightX = $this->lm + $this->printW / 2 + 5;
        $rightW = $this->printW / 2 - 5;

        $logoPath = public_path('assets/logo.png');
        if ($this->company && $this->company->logo_path) {
            $companyLogo = storage_path('app/public/' . ltrim(str_replace('storage/', '', $this->company->logo_path), '/'));
            if (file_exists($companyLogo)) $logoPath = $companyLogo;
        }

        $logoW = 55;
        $logoH = 16;
        if (file_exists($logoPath)) {
            $this->Image($logoPath, $this->lm, $this->lm, $logoW, $logoH);
        }

        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($rightX, $this->lm);
        $this->Cell($rightW, 8, 'PURCHASE ORDER', 0, 1, 'C');

        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line($rightX, $this->lm + 8, $rightX + $rightW, $this->lm + 8);

        $infoRows = [
            ['No PO', $po->po_number ?? '-'],
            ['Tanggal PO', $po->po_date ? Carbon::parse($po->po_date)->format('d/m/Y') : '-'],
            ['Dari', $this->company ? $this->company->nama . ($this->company->code ? ' (' . $this->company->code . ')' : '') : '-'],
        ];
        $iy = $this->lm + 10;
        $lbW = 28;
        foreach ($infoRows as $r) {
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(60, 60, 60);
            $this->SetXY($rightX, $iy);
            $this->Cell($lbW, 5, $r[0], 0, 0, 'L');
            $this->Cell(3, 5, ':', 0, 0, 'C');
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(0, 0, 0);
            $this->Cell($rightW - $lbW - 3, 5, $r[1], 0, 1, 'L');
            $iy += 5;
        }
    }

    protected function drawSupplierSection()
    {
        $halfW = $this->printW / 2 - 5;
        $logoH = 16;
        $supY = $this->lm + $logoH + 5;

        $supplierName = $this->supplier ? ($this->supplier->full_name ?? $this->supplier->supplier_name) : '-';
        $supplierAddr = $this->supplier ? ($this->supplier->address ?? '-') : '-';

        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY($this->lm, $supY);
        $this->Cell(20, 5, 'Nama Supplier', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', 'B', 7);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($halfW - 23, 5, $supplierName, 0, 1, 'L');

        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY($this->lm, $supY + 5);
        $this->Cell(20, 5, 'Kirim Ke', 0, 0, 'L');
        $this->Cell(3, 5, ':', 0, 0, 'C');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm + 23, $supY + 5);
        $this->MultiCell($halfW - 23, 4, $supplierAddr, 0, 'L');

        $afterHeaderY = $this->GetY() + 4;
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.3);
        $this->Line($this->lm, $afterHeaderY - 2, $this->pw - $this->rm, $afterHeaderY - 2);

        return $afterHeaderY;
    }

    /**
     * Definisi kolom item sesuai kategori PO.
     * Urutan kolom mengikuti spesifikasi masing-masing kategori.
     */
    protected function buildColumns()
    {
        $po = $this->po;
        $catCode = $po->category->code ?? null;

        $map = [
            'FG'    => ['deskripsi', 'brand', 'product', 'netto', 'satuan', 'formulasi', 'qty', 'price', 'total'],
            'ADMIN' => ['deskripsi', 'qty', 'price', 'total'],
            'HKI'   => ['deskripsi', 'brand', 'qty', 'price', 'total'],
            'UJI'   => ['deskripsi', 'brand', 'product', 'netto', 'satuan', 'formulasi', 'qty', 'price', 'total'],
            'HALAL' => ['deskripsi', 'brand', 'product', 'formulasi', 'qty', 'price', 'total'],
            'REG'   => ['deskripsi', 'brand', 'product', 'formulasi', 'qty', 'price', 'total'],
            'CLS'   => ['deskripsi', 'qty', 'price', 'total'],
            'KI'    => ['deskripsi', 'qty', 'price', 'total'],
            'BB'    => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
            'KMS'   => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
            'PACK'  => ['deskripsi', 'product', 'qty', 'satuan', 'price', 'total'],
            'ONG'   => ['deskripsi', 'qty', 'price', 'total'],
        ];

        $keys = $map[$catCode] ?? $map['FG'];

        if (!$this->showPrices) {
            $keys = array_values(array_diff($keys, ['price', 'total']));
        }

        $labels = [
            'deskripsi' => 'Deskripsi',
            'brand'     => 'Brand',
            'product'   => $catCode === 'BB' ? 'Nama Bahan Baku'
                : (in_array($catCode, ['KMS', 'PACK']) ? 'Nama Kemasan' : 'Product'),
            'netto'     => 'Netto',
            'satuan'    => 'Satuan',
            'formulasi' => 'Formulasi',
            'qty'       => 'Qty',
            'price'     => 'Harga',
            'total'     => 'Sub Total',
        ];

        $base = [
            'deskripsi' => 26,
            'brand'     => 22,
            'product'   => 32,
            'netto'     => 15,
            'satuan'    => 10,
            'formulasi' => 20,
            'qty'       => 8,
            'price'     => 20,
            'total'     => 20,
        ];

        $noW = 7;
        $sum = $noW;
        foreach ($keys as $k) {
            $sum += $base[$k];
        }

        // Sisa lebar dibagikan ke kolom teks agar total tetap = printW.
        $leftover = $this->printW - $sum;
        $flex = array_values(array_intersect(['deskripsi', 'product', 'brand', 'formulasi'], $keys));
        if (!$flex) {
            $flex = ['deskripsi'];
        }
        $share = $leftover / count($flex);

        $cols = [['key' => 'no', 'label' => 'No', 'w' => $noW, 'align' => 'C']];
        foreach ($keys as $k) {
            $cols[] = [
                'key'   => $k,
                'label' => $labels[$k],
                'w'     => $base[$k] + (in_array($k, $flex) ? $share : 0),
                'align' => in_array($k, ['deskripsi', 'brand', 'product', 'netto', 'satuan']) ? 'L'
                    : (in_array($k, ['price', 'total']) ? 'R' : 'C'),
            ];
        }

        return $cols;
    }

    /**
     * Ukur tinggi baris tanpa mencetak teks (output percobaan dibuang dari buffer halaman).
     */
    protected function measureRowHeight(array $columns, array $offsets, array $values, $x, $y, $minH = 5, &$textHeights = [])
    {
        $oldBMargin = $this->bMargin;
        $this->bMargin = -10000;
        $rowH = $minH;
        $textHeights = [];

        foreach ($columns as $idx => $col) {
            if (!in_array($col['key'], ['deskripsi', 'product', 'brand', 'formulasi'])) {
                continue;
            }

            $before = strlen($this->pages[$this->page]);
            $this->SetXY($x + $offsets[$idx], $y);
            $this->MultiCell($col['w'], 4, (string) $values[$col['key']], 0, 'L');
            $textH = $this->GetY() - $y;
            $textHeights[$col['key']] = $textH;
            $rowH = max($rowH, $textH);

            // Buang output pengukuran agar teks tidak tercetak dua kali.
            $this->pages[$this->page] = substr($this->pages[$this->page], 0, $before);
        }

        $this->bMargin = $oldBMargin;
        $this->SetXY($x, $y);

        return $rowH;
    }

    protected function drawTable()
    {
        $po = $this->po;
        $printW = $this->printW;
        $catCode = $po->category->code ?? null;

        $columns = $this->buildColumns();
        $offsets = [];
        $cursor = 0;
        foreach ($columns as $idx => $col) {
            $offsets[$idx] = $cursor;
            $cursor += $col['w'];
        }

        $this->SetFillColor(50, 50, 50);
        $this->SetTextColor(...$this->white);
        $this->SetFont('Arial', 'B', 7);
        $this->SetDrawColor(180, 180, 180);
        $this->SetLineWidth(0.2);
        foreach ($columns as $col) {
            $this->Cell($col['w'], 6, $col['label'], 1, 0, $col['align'], true);
        }
        $this->Ln();

        $totalRows = 15;
        $items = $po->items;
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(0, 0, 0);

        for ($i = 0; $i < $totalRows; $i++) {
            $item = $items[$i] ?? null;
            $fill = ($i % 2 === 0);
            $this->SetFillColor(248, 248, 248);

            if (!$item) {
                foreach ($columns as $col) {
                    $this->Cell($col['w'], 5, '', 1, 0, $col['align'], $fill);
                }
                $this->Ln();
                continue;
            }

            // Nama produk / bahan baku / kemasan.
            $prodName = '';
            if ($item->item_type === 'INGREDIENT' && $item->ingredient) {
                $prodName = $item->ingredient->ingredient_name ?? '';
            } elseif ($item->item_type === 'PACKAGING' && $item->packaging) {
                $prodName = \App\Models\PackagingType::formatDisplayName($item->packaging);
            } elseif ($item->product) {
                $prodName = $item->product->name ?? '';
            }

            // Deskripsi lama yang hanya berisi kode kategori dianggap kosong.
            $rawDesc = trim((string) ($item->description ?? ''));
            $desc = ($rawDesc !== '' && strtoupper($rawDesc) !== strtoupper((string) $catCode)) ? $rawDesc : '';
            if ($desc === '') {
                $descDefaults = [
                    'UJI' => 'Uji',
                    'HALAL' => 'Registrasi Halal',
                    'HKI' => 'Pendaftaran Merek',
                    'REG' => 'Notifikasi Produk',
                    'KI' => 'Kunjungan Industri',
                    'ONG' => 'Ongkir',
                ];
                $desc = $descDefaults[$catCode] ?? '';
            }
            if ($desc === '' && !in_array('product', array_column($columns, 'key'))) {
                $desc = $prodName;
            }

            $brandName = $item->brand?->brand_name
                ?? $item->product?->brand?->brand_name
                ?? $po->brand?->brand_name
                ?? '';

            $nettoVal = floatval($item->netto);
            $netto = ($nettoVal > 0)
                ? rtrim(rtrim(number_format($nettoVal, 3, ',', '.'), '0'), ',') . ' ' . ($item->uom?->symbol ?? '')
                : '-';

            $values = [
                'no'        => $i + 1,
                'deskripsi' => $desc !== '' ? $desc : '-',
                'brand'     => $brandName !== '' ? $brandName : '-',
                'product'   => $prodName !== '' ? $prodName : '-',
                'netto'     => $netto,
                'satuan'    => $item->uom?->symbol ?? '-',
                'formulasi' => $item->formula?->formula_no ?? '-',
                'qty'       => rtrim(rtrim(number_format((float) $item->qty, 3, ',', '.'), '0'), ','),
                'price'     => 'Rp. ' . number_format($item->price_per_qty, 0, '.', '.'),
                'total'     => 'Rp. ' . number_format($item->qty * $item->price_per_qty, 0, '.', '.'),
            ];

            $x = $this->GetX();
            $y = $this->GetY();

            $textHeights = [];
            $rowH = $this->measureRowHeight($columns, $offsets, $values, $x, $y, 5, $textHeights);

            // Pastikan satu baris tidak terpotong ke halaman berikutnya.
            if ($y + $rowH > $this->PageBreakTrigger) {
                $this->AddPage();
                $x = $this->GetX();
                $y = $this->GetY();
            }

            $this->SetXY($x, $y);
            if ($fill) {
                $this->SetFillColor(248, 248, 248);
                $this->Rect($x, $y, $printW, $rowH, 'F');
            }

            foreach ($columns as $idx => $col) {
                $cellX = $x + $offsets[$idx];

                if (in_array($col['key'], ['deskripsi', 'product', 'brand', 'formulasi'])) {
                    // Deskripsi/Brand/Product: rata kiri dan rata tengah secara vertikal.
                    $cellY = $y;
                    if (in_array($col['key'], ['deskripsi', 'brand', 'product'])
                        && !empty($textHeights[$col['key']])
                        && $rowH > $textHeights[$col['key']]) {
                        $cellY = $y + (($rowH - $textHeights[$col['key']]) / 2);
                    }

                    $this->SetXY($cellX, $cellY);
                    $this->MultiCell($col['w'], 4, (string) $values[$col['key']], 0, 'L');
                    $this->Rect($cellX, $y, $col['w'], $rowH);
                } else {
                    $this->SetXY($cellX, $y);
                    $this->Cell($col['w'], $rowH, (string) $values[$col['key']], 1, 0, $col['align']);
                }
            }

            $this->SetXY($x, $y + $rowH);
        }
    }

    protected function drawNoteAndSummary()
    {
        $po = $this->po;
        $printW = $this->printW;

        $noteY = $this->GetY() + 2;
        $noteW = $printW * 0.45;
        $totalX = $this->lm + $noteW + 5;
        $totalW = $printW - $noteW - 5;
        $noteH = 25;

        $this->SetFillColor(200, 210, 200);
        $this->SetDrawColor(150, 150, 150);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->lm, $noteY);
        $this->Cell($noteW, 5, 'Note', 1, 1, 'L', true);
        $this->SetFont('Arial', '', 7);
        $this->SetXY($this->lm, $noteY + 5);
        $this->SetFillColor(220, 230, 220);
        $this->Cell($noteW, $noteH, '', 1, 0, 'L', true);

        if ($po->note) {
            $this->SetXY($this->lm + 1, $noteY + 6);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 7);
            $this->MultiCell($noteW - 2, 4, $po->note, 0, 'L');
        }

        $sy = $noteY;
        if ($this->showPrices) {
            $taxAmt = $po->tax_status ? $po->tax : 0;
            $sumRows = [
                ['Total', 'Rp. ' . number_format($po->subtotal, 0, '.', '.'), false],
                ['PPN / VAT 11%', 'Rp.  ' . number_format($taxAmt, 0, '.', '.'), false],
                ['Ongkir', '', false],
                ['GRAND TOTAL', 'Rp. ' . number_format($po->grand_total, 0, '.', '.'), true],
            ];

            foreach ($sumRows as $sr) {
                $this->SetXY($totalX, $sy);
                if ($sr[2]) {
                    $this->SetFillColor(50, 50, 50);
                    $this->SetTextColor(...$this->white);
                    $this->SetFont('Arial', 'B', 8);
                    $this->Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    $this->Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                } else {
                    $this->SetFillColor(240, 240, 240);
                    $this->SetTextColor(0, 0, 0);
                    $this->SetFont('Arial', '', 8);
                    $this->Cell($totalW / 2, 6, $sr[0], 1, 0, 'L', true);
                    $this->Cell($totalW / 2, 6, $sr[1], 1, 1, 'R', true);
                }
                $sy += 6;
            }
        }
    }

    protected function drawSignature()
    {
        $po = $this->po;
        $printW = $this->printW;

        $noteY = $this->GetY() - 6;
        $noteH = 25;
        $footY = max($this->GetY(), $noteY + $noteH + 5) + 18;
        $colTtd = $printW / 3;
        $qrSize = 18;

        $financeSignoff = $po->signoffs->where('sign_status', 'approved')->whereNotIn('role', ['customer'])->first();
        $creatorName = $this->shortenName($po->creator->name ?? auth()->user()->name ?? '');

        $dateStr = 'Bandung, ' . Carbon::now()->locale('id')->isoFormat('DD MMM YYYY');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY($this->lm + $colTtd * 2, $footY - 8);
        $this->Cell($colTtd, 4, $dateStr, 0, 1, 'C');

        $ttdStartY = $footY + 6;

        $cols = [
            ['label' => 'Menyetujui', 'name' => 'Hamdan Busyari', 'qr' => false],
            ['label' => 'Mengetahui', 'name' => 'Siti Maulina Rahayu', 'qr' => false],
            ['label' => 'Dibuat Oleh', 'name' => $creatorName, 'qr' => true, 'signoff' => $financeSignoff],
        ];

        foreach ($cols as $idx => $col) {
            $colX = $this->lm + $idx * $colTtd;

            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(80, 80, 80);
            $this->SetXY($colX, $ttdStartY - 8);
            $this->Cell($colTtd, 5, $col['label'], 0, 1, 'C');

            if ($col['qr'] && isset($col['signoff']) && $col['signoff'] && $col['signoff']->verification_code) {
                $signoff = $col['signoff'];
                $verifyUrl = url('/verify/' . $signoff->verification_code);
                $qrFile = $this->generateQrTempFile($verifyUrl);
                $qrX = $colX + 8;
                if ($qrFile) {
                    $this->Image($qrFile, $qrX, $ttdStartY - 2, $qrSize, $qrSize);
                    unlink($qrFile);
                }

                $txtX = $qrX + $qrSize + 1;
                $this->SetFont('Arial', 'I', 5.5);
                $this->SetTextColor(120, 120, 120);
                $this->SetXY($txtX, $ttdStartY);
                $this->Cell(25, 3, 'Ditandatangani elektronik:', 0, 1, 'L');
                $this->SetFont('Arial', 'B', 6);
                $this->SetTextColor(0, 0, 0);
                $this->SetX($txtX);
                $this->Cell(25, 3, strtoupper($col['name']), 0, 1, 'L');
                $this->SetFont('Arial', '', 5.5);
                $this->SetTextColor(120, 120, 120);
                $this->SetX($txtX);
                $this->Cell(25, 3, $signoff->signed_at->format('d-m-Y'), 0, 1, 'L');
                $this->SetX($txtX);
                $this->Cell(25, 3, $signoff->signed_at->setTimezone('Asia/Jakarta')->format('H:i:s') . ' WIB', 0, 1, 'L');
            }

            $lineY = $ttdStartY + $qrSize + 4;
            $this->SetLineWidth(0.3);
            $this->SetDrawColor(0, 0, 0);
            $this->Line($colX + 2, $lineY, $colX + $colTtd - 2, $lineY);
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(0, 0, 0);
            $this->SetXY($colX, $lineY + 2);
            $this->Cell($colTtd, 4, strtoupper($col['name']), 0, 1, 'C');
        }
    }

    protected function shortenName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) <= 2) return $name;
        $short = $parts[0] . ' ' . $parts[1];
        for ($i = 2; $i < count($parts); $i++) {
            $short .= ' ' . strtoupper(substr($parts[$i], 0, 1)) . '.';
        }
        return $short;
    }

    protected function generateQrTempFile(string $url): ?string
    {
        // QR lokal (QRGenerateHelper), tanpa API remote. Dicetak 18mm → ecc H + logo 25%.
        return qr_generate_temp_file($url, ['size' => 400, 'ecc' => 'H', 'logo_ratio' => 0.25]);
    }
}
