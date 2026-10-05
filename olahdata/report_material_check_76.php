<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/koneksi.php';

use Codedge\Fpdf\Fpdf\Fpdf;

$db = koneksi();
$checkId = 76;

// =========================================================
// 1. HEADER CHECK
// =========================================================
$check = $db->query("SELECT * FROM t_ppic_material_check WHERE id=$checkId")->fetch();
$po = $db->query("SELECT * FROM t_purchase_orders WHERE id=" . $check['po_id'])->fetch();
$poi = $db->query("SELECT * FROM t_purchase_orders_items WHERE id=" . $check['po_item_id'])->fetch();
$product = $db->query("SELECT * FROM m_products WHERE id=" . $poi['product_id'])->fetch();
$brand = $product ? $db->query("SELECT * FROM m_brand WHERE id=" . $product['brand_id'])->fetch() : null;
$formula = $db->query("SELECT * FROM t_formula WHERE id=" . $check['formula_id'])->fetch();
$uom = $db->query("SELECT * FROM m_uom WHERE id=" . $check['uom_id'])->fetch();
$productName = ($brand['brand_name'] ?? '') . ' ' . ($product['name'] ?? '') ;

// =========================================================
// 2. PRODUCTION + BATCH (via t_production_po_items)
// =========================================================
$prod = $db->query("SELECT DISTINCT p.* FROM t_production_po_items ppi
    JOIN t_production p ON p.id = ppi.production_id
    WHERE ppi.check_id=$checkId")->fetch();
$batchNo = '-';
$prodTotal = 0;
if ($prod) {
    $pi = $db->query("SELECT * FROM t_production_items WHERE production_id=" . $prod['id'] . " ORDER BY id LIMIT 1")->fetch();
    $batchNo = $pi ? $pi['batch_no'] : '-';
    $prodTotal = (float) $prod['total_production'];
}
$splitRatio = ($prodTotal > 0) ? ((float) $check['total_produksi'] / $prodTotal) : 1;

// =========================================================
// 3. FORMULA DETAILS (20 bahan)
// =========================================================
$formulaRows = $db->query("SELECT f.id, f.ingredient_master_id, f.percentage, im.name master
    FROM t_formula_detail f
    JOIN m_ingredient_master im ON im.id = f.ingredient_master_id
    WHERE f.formula_id=" . $check['formula_id'] . " ORDER BY f.id")->fetchAll();

// =========================================================
// 4. RESERVES (status + batch) per ingredient
// =========================================================
$reserves = $db->query("SELECT r.id rid, r.status, r.converted_qty qty, r.stock_id,
        s.batch_number batch, s.item_id, s.item_type,
        im.id ingredient_master_id, im.name master
    FROM t_stock_reserve r
    JOIN t_stock s ON s.id = r.stock_id
    LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
    LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
    WHERE r.ppic_material_check_id=$checkId AND r.status IN ('Pending','Consumed')
    ORDER BY r.id")->fetchAll();

$reserveByIng = [];
foreach ($reserves as $r) {
    $mid = (int) $r['ingredient_master_id'];
    $reserveByIng[$mid][] = $r;
}

// =========================================================
// 5. MANUAL OUT MOVEMENTS (reference = batch produksi)
// =========================================================
$manualRows = $db->query("SELECT m.id mid, m.stock_id, m.transaction_date, m.converted_qty qty,
        m.reference_no ref, s.batch_number batch, im.id ingredient_master_id, im.name master
    FROM t_stock_movement m
    JOIN t_stock s ON s.id = m.stock_id
    LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
    LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
    WHERE m.movement_type='Keluar' AND m.reference_no = '" . addslashes($batchNo) . "'
      AND m.stock_reserve_id IS NULL
    ORDER BY m.id")->fetchAll();

$manualByIng = [];
foreach ($manualRows as $m) {
    if (!$m['ingredient_master_id']) continue;
    $mid = (int) $m['ingredient_master_id'];
    $manualByIng[$mid][] = $m;
}

$mst = $db->query("SELECT * FROM m_uom WHERE id=3")->fetch();
$uomSymbol = $uom['symbol'] ?? ($mst['symbol'] ?? 'gr');

// =========================================================
// 6. BUILD TABLE ROWS
// =========================================================
$fmt = function ($v) {
    $v = (float) $v;
    return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
};

$rows = [];
foreach ($formulaRows as $f) {
    $mid = (int) $f['ingredient_master_id'];
    $need = (float) $f['percentage'] / 100 * (float) $check['total_produksi'];

    $res = $reserveByIng[$mid] ?? [];
    $mnl = $manualByIng[$mid] ?? [];

    $consumedRes = array_filter($res, fn($r) => $r['status'] === 'Consumed');
    $pendingRes = array_filter($res, fn($r) => $r['status'] === 'Pending');

    // Jumlah diturunkan (per check)
    $releasedQty = 0;
    $releasedInfo = [];
    foreach ($consumedRes as $r) {
        $releasedQty += (float) $r['qty'];
        $releasedInfo[] = 'Booking ' . $r['batch'];
    }
    foreach ($mnl as $m) {
        $releasedQty += (float) $m['qty'] * $splitRatio;
        $releasedInfo[] = 'Manual ' . $m['batch'];
    }

    // Status
    if (count($mnl) > 0) {
        $status = 'DITURUNKAN MANUAL';
    } elseif (count($consumedRes) > 0) {
        $status = 'DITURUNKAN';
    } elseif (count($pendingRes) > 0) {
        $status = 'DIBOOKING (BELUM TURUN)';
    } else {
        $status = 'BELUM';
    }

    $rows[] = [
        'name' => $f['master'],
        'pct' => (float) $f['percentage'],
        'need' => $need,
        'status' => $status,
        'released' => $releasedQty,
        'info' => implode('; ', $releasedInfo),
    ];
}

// =========================================================
// 7. PDF
// =========================================================
$pdf = new Fpdf('P', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AliasNbPages();
$pdf->AddPage();

$m = 8;
$pageW = 210;

// Watermark
if (file_exists(__DIR__ . '/../public/assets/watermak.png')) {
    $pdf->Image(__DIR__ . '/../public/assets/watermak.png', ($pageW - 80) / 2, 110, 80, 50);
}

// Logo + Co + Title
if (file_exists(__DIR__ . '/../public/assets/logo.png')) {
    $pdf->Image(__DIR__ . '/../public/assets/logo.png', $m, 8, 28);
}
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetXY(40, 9);
$pdf->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
$pdf->SetFont('Arial', '', 6);
$pdf->SetX(40);
$pdf->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
$pdf->SetY(30);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'LAPORAN PENURUNAN BAHAN BAKU', 0, 1, 'R');
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'Material Check #' . $checkId, 0, 1, 'R');
$pdf->Ln(4);
$pdf->SetLineWidth(0.5);
$pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
$pdf->Ln(4);

// Info section
$infoRows = [
    ['Nomor PO', $po['po_number'] ?? '-', 'Nama Produk', $productName],
    ['Qty Produksi', $fmt($check['qty_produksi']) . ' pcs', 'Batch Produksi', $batchNo],
    ['Overhead', $check['overhead_type'] . ($check['overhead_value'] ? ' ' . $fmt($check['overhead_value']) . '%' : ''), 'Total Produksi', $fmt($check['total_produksi']) . ' ' . $uomSymbol],
];
$infoH = 5.5;
$labelW = 28;
$midX = $m + ($pageW - $m * 2) / 2;
$leftValW = $midX - $m - $labelW;
$rightValW = $pageW - $m - $midX - $labelW;

foreach ($infoRows as $row) {
    $pdf->SetX($m);
    $yRow = $pdf->GetY();
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell($labelW, $infoH, $row[0], 0, 0, 'L');
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell($leftValW, $infoH, $row[1], 0, 0, 'L');
    $pdf->SetX($midX);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell($labelW, $infoH, $row[2], 0, 0, 'L');
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell($rightValW, $infoH, $row[3], 0, 1, 'L');
}
$pdf->Ln(4);

// Table
$hdr = ['No', 'Bahan Baku', '%', 'Kebutuhan (' . $uomSymbol . ')', 'Status', 'Turun (' . $uomSymbol . ')', 'Keterangan'];
$cw = [7, 52, 12, 24, 28, 20, 51];
$totalW = array_sum($cw);
$left = $m + ($pageW - $m * 2 - $totalW) / 2;

$pdf->SetLeftMargin($left);
$pdf->SetX($left);
$pdf->SetFont('Arial', 'B', 7);
$pdf->SetFillColor(66, 139, 202);
$pdf->SetTextColor(255);
foreach ($hdr as $i => $h) {
    $pdf->Cell($cw[$i], 7, $h, 1, 0, 'C', true);
}
$pdf->Ln();

$pdf->SetTextColor(0);
$pdf->SetFont('Arial', '', 7);
$no = 1;
foreach ($rows as $r) {
    $fill = false;
    if ($r['status'] === 'DITURUNKAN MANUAL') {
        $pdf->SetFillColor(214, 239, 214);
        $fill = true;
    } elseif ($r['status'] === 'BELUM') {
        $pdf->SetFillColor(248, 214, 214);
        $fill = true;
    }

    $y0 = $pdf->GetY();
    if ($y0 > 250) {
        $pdf->AddPage();
        $pdf->SetLeftMargin($left);
        $pdf->SetX($left);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetFillColor(66, 139, 202);
        $pdf->SetTextColor(255);
        foreach ($hdr as $i => $h) {
            $pdf->Cell($cw[$i], 7, $h, 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetTextColor(0);
        $pdf->SetFont('Arial', '', 7);
        $y0 = $pdf->GetY();
    }

    $pdf->SetX($left);
    $pdf->Cell($cw[0], 6, $no, 1, 0, 'C', $fill);
    $pdf->Cell($cw[1], 6, $r['name'], 1, 0, 'L', $fill);
    $pdf->Cell($cw[2], 6, $fmt($r['pct']) . '%', 1, 0, 'C', $fill);
    $pdf->Cell($cw[3], 6, $fmt($r['need']), 1, 0, 'R', $fill);
    $pdf->Cell($cw[4], 6, $r['status'], 1, 0, 'C', $fill);
    $pdf->Cell($cw[5], 6, $r['released'] > 0 ? $fmt($r['released']) : '-', 1, 0, 'R', $fill);
    $pdf->Cell($cw[6], 6, $r['info'], 1, 1, 'L', $fill);
    $no++;
}

// Summary
$pdf->Ln(4);
$totalBahan = count($rows);
$diturunkan = count(array_filter($rows, fn($r) => strpos($r['status'], 'DITURUNKAN') !== false));
$booked = count(array_filter($rows, fn($r) => strpos($r['status'], 'DIBOOKING') !== false));
$belum = count(array_filter($rows, fn($r) => $r['status'] === 'BELUM'));
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'Rekap: Total Bahan ' . $totalBahan . ' | Diturunkan: ' . $diturunkan . ' | Dibooking Belum Turun: ' . $booked . ' | Belum: ' . $belum, 0, 1, 'L');

$pdf->Ln(6);
$pdf->SetFont('Arial', '', 7);
$pdf->Cell(0, 4, 'Catatan: "Diturunkan Manual" terdeteksi dari t_stock_movement Keluar dengan nomor referensi = batch produksi (' . $batchNo . ')', 0, 1, 'L');
$pdf->Cell(0, 4, 'dan tidak melalui booking. Jumlah per check diproporsikan terhadap total produksi gabungan (' . $fmt($prodTotal) . ' gr, rasio ' . $fmt($splitRatio * 100) . '%).', 0, 1, 'L');

$outDir = __DIR__ . '/output';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}
$file = $outDir . '/material_check_' . $checkId . '_release_report.pdf';
$pdf->Output('F', $file);
echo "PDF tersimpan: $file\n";