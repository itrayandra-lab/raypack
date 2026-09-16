<?php
/**
 * LAPORAN SINKRONISASI STOK — Material Check #76
 *
 * Halaman 1: Ringkasan aksi sinkronisasi (before/after)
 * Halaman 2: Status bahan setelah sinkronisasi
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/koneksi.php';

use Codedge\Fpdf\Fpdf\Fpdf;

$db = koneksi();
$fmt = function ($v) {
    $v = (float) $v;
    return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
};

$CHECK_ID = 76;
$checkId = $CHECK_ID;
$BATCH = '0926 025';

// Ambil data check
$chk = $db->query("SELECT c.*, p.total_production, pi.batch_no
  FROM t_ppic_material_check c
  LEFT JOIN t_production_po_items ppi ON ppi.check_id = c.id
  LEFT JOIN t_production p ON p.id = ppi.production_id
  LEFT JOIN t_production_items pi ON pi.production_id = p.id
  WHERE c.id = $CHECK_ID")->fetch();

$po = $db->query("SELECT * FROM t_purchase_orders WHERE id=" . $chk['po_id'])->fetch();
$poi = $db->query("SELECT * FROM t_purchase_orders_items WHERE id=" . $chk['po_item_id'])->fetch();
$product = $poi ? $db->query("SELECT * FROM m_products WHERE id=" . $poi['product_id'])->fetch() : null;
$brand = $product ? $db->query("SELECT * FROM m_brand WHERE id=" . $product['brand_id'])->fetch() : null;
$uom = $db->query("SELECT * FROM m_uom WHERE id=" . $chk['uom_id'])->fetch();
$productName = trim(($brand['brand_name'] ?? '') . ' ' . ($product['name'] ?? '-'));
$uomSymbol = $uom['symbol'] ?? 'gr';
$prodTotal = (float) $chk['total_production'];
$checkTotal = (float) $chk['total_produksi'];
$splitRatio = $prodTotal > 0 ? $checkTotal / $prodTotal : 1;
$formula = $db->query("SELECT formula_no FROM t_formula WHERE id=" . $chk['formula_id'])->fetch();

// Data before (snapshot)
$snapFile = __DIR__ . '/output/sync_check_76_snapshot_before.json';
$snapBefore = file_exists($snapFile) ? json_decode(file_get_contents($snapFile), true) : [];

// Data after
$stocksAfter = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id IN (17, 1104)")->fetchAll();
$stocksAfterKey = [];
foreach ($stocksAfter as $s) $stocksAfterKey[$s['id']] = $s;

$reservesAfter = $db->query("SELECT r.id, r.status, r.qty_number, s.batch_number, im.name master
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID ORDER BY r.id")->fetchAll();

$movementsAfter = $db->query("SELECT id, reference_no, converted_qty, notes FROM t_stock_movement
  WHERE movement_type='Keluar' AND DATE(transaction_date)='2026-09-15' AND reference_no IN ('$BATCH')
  ORDER BY id")->fetchAll();

// Status bahan
$formulaRows = $db->query("SELECT f.id, f.ingredient_master_id, f.percentage, im.name master
  FROM t_formula_detail f JOIN m_ingredient_master im ON im.id=f.ingredient_master_id
  WHERE f.formula_id = " . $chk['formula_id'] . " ORDER BY f.id")->fetchAll();

$reserves = $db->query("SELECT r.id, r.status, r.converted_qty qty, s.batch_number batch, im.id mid
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID AND r.status IN ('Pending','Consumed')")->fetchAll();
$resByIng = [];
foreach ($reserves as $r) $resByIng[(int)$r['mid']][] = $r;

$manMov = $db->query("SELECT m.converted_qty qty, s.batch_number batch, im.id mid
  FROM t_stock_movement m JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.reference_no='$BATCH' AND m.stock_reserve_id IS NULL")->fetchAll();
$manByIng = [];
foreach ($manMov as $m) if ($m['mid']) $manByIng[(int)$m['mid']][] = $m;

$rows = [];
foreach ($formulaRows as $f) {
    $mid = (int) $f['ingredient_master_id'];
    $need = (float) $f['percentage'] / 100 * $checkTotal;
    $res = $resByIng[$mid] ?? [];
    $mnl = $manByIng[$mid] ?? [];
    $consumed = array_filter($res, fn($r) => $r['status']==='Consumed');
    $pending  = array_filter($res, fn($r) => $r['status']==='Pending');
    $releasedQty = 0; $info = [];
    foreach ($consumed as $r) { $releasedQty += (float)$r['qty']; $info[] = 'B:'.$r['batch']; }
    foreach ($mnl as $m) { $releasedQty += (float)$m['qty'] * $splitRatio; $info[] = 'M:'.$m['batch']; }
    if (count($mnl) > 0) $status = 'DITURUNKAN MANUAL';
    elseif (count($consumed) > 0) $status = 'DITURUNKAN';
    elseif (count($pending) > 0) $status = 'DIBOOKING';
    else $status = 'BELUM';
    $rows[] = ['name'=>$f['master'],'pct'=>$f['percentage'],'need'=>$need,'status'=>$status,'released'=>$releasedQty,'info'=>implode('; ',$info)];
}

// ================================================================
// PDF
// ================================================================
$pdf = new Fpdf('P', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AliasNbPages();
$wmPath = __DIR__ . '/../public/assets/watermak.png';
$logoPath = __DIR__ . '/../public/assets/logo.png';

// ========== HALAMAN 1: RINGKASAN ==========
$pdf->AddPage();
$m = 8;
$pageW = 210;

// Watermark
if (file_exists($wmPath)) {
    $pdf->Image($wmPath, ($pageW - 80) / 2, 110, 80, 50);
}

// Logo + Company
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, $m, 8, 28);
}
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetXY(40, 9);
$pdf->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
$pdf->SetFont('Arial', '', 6);
$pdf->SetX(40);
$pdf->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
$pdf->SetY(24);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, 'LAPORAN SINKRONISASI STOK', 0, 1, 'R');
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'Material Check #' . $checkId . ' — ' . $productName, 0, 1, 'R');
$pdf->Ln(2);
$pdf->SetLineWidth(0.5);
$pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
$pdf->Ln(3);

// Info header
$poNumber = $po['po_number'] ?? '-';
$infoRows = [
    ['Nomor PO', $poNumber, 'Produk', $productName],
    ['Qty (pcs)', $fmt($chk['qty_produksi']), 'Batch Produksi', $BATCH],
    ['Overhead', $chk['overhead_type'] . ($chk['overhead_value'] ? ' ' . $fmt($chk['overhead_value']) . '%' : ''),
     'Total Produksi', $fmt($checkTotal) . ' ' . $uomSymbol],
    ['Formula', $formula ? ($formula['formula_no'] ?? '-') : '-',
     'Merge', $prodTotal != $checkTotal ? 'YES (' . $fmt($prodTotal) . ' gr, ratio ' . number_format($splitRatio*100,0) . '%)' : 'NO'],
];
$labelW = 22;
$midX = $m + ($pageW - $m*2) / 2;
$leftValW = $midX - $m - $labelW;
$rightValW = $pageW - $m - $midX - $labelW;
$infoH = 5.2;
foreach ($infoRows as $row) {
    $pdf->SetX($m);
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->Cell($labelW, $infoH, $row[0], 0, 0, 'L');
    $pdf->SetFont('Arial', '', 7);
    $pdf->Cell($leftValW, $infoH, $row[1], 0, 0, 'L');
    $pdf->SetX($midX);
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->Cell($labelW, $infoH, $row[2], 0, 0, 'L');
    $pdf->SetFont('Arial', '', 7);
    $pdf->Cell($rightValW, $infoH, $row[3], 0, 1, 'L');
}
$pdf->Ln(3);

// Ringkasan Aksi
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'RINGKASAN AKSI SINKRONISASI', 0, 1, 'L');
$pdf->SetLineWidth(0.3);
$pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
$pdf->Ln(1);

$aksi = [
    '1. Cancel booking "hantu" (reserve Pending tanpa movement):',
    '   - Reserve #2296 : REGREASE ININ  220,5 gr @ Stock 17  (BB0626-060B)  -> DELETED',
    '   - Reserve #2785 : SP POLAWAX     525,0 gr @ Stock 1104 (BB0926-020)  -> DELETED',
    '',
    '2. Perbaiki reference_no (typo):',
    '   - Movement #4440 : SP POLAWAX 1050 gr  ref "0925 025" -> "0926 025"',
    '',
    '3. Isi notes t_stock_movement (production #60, batch 0926 025):',
];
$pdf->SetFont('Arial', '', 7);
foreach ($aksi as $line) {
    $pdf->SetX($m);
    $pdf->Cell(0, 3.8, $line, 0, 1, 'L');
}
foreach ($movementsAfter as $mv) {
    $pdf->SetX($m + 5);
    $pdf->Cell(0, 3.8, sprintf("#%-4s %s %s gr  -> notes: TERISI", $mv['id'], $mv['reference_no'], $fmt($mv['converted_qty'])), 0, 1, 'L');
}
$pdf->Ln(3);

// Tabel Before/After
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'PERUBAHAN STOK (before -> after)', 0, 1, 'L');
$pdf->SetLineWidth(0.3);
$pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
$pdf->Ln(1);

$hdr = ['Stock', 'Batch', 'Field', 'Sebelum', 'Sesudah', 'Selisih'];
$cw = [14, 24, 24, 32, 32, 32];
$totalW = array_sum($cw);
$left = $m + ($pageW - $m*2 - $totalW) / 2;
$pdf->SetLeftMargin($left);
$pdf->SetX($left);
$pdf->SetFont('Arial', 'B', 6.5);
$pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
foreach ($hdr as $i => $h) $pdf->Cell($cw[$i], 6, $h, 1, 0, 'C', true);
$pdf->Ln();
$pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);

$beforeStocks = [];
foreach ($snapBefore['stocks'] ?? [] as $s) $beforeStocks[$s['id']] = $s;

foreach ([17, 1104] as $sid) {
    $b = $beforeStocks[$sid] ?? [];
    $a = $stocksAfterKey[$sid] ?? [];
    $batchLabel = $a['batch_number'] ?? '-';
    $fields = [
        ['qty_available', (float)($b['qty_available'] ?? 0), (float)($a['qty_available'] ?? 0)],
        ['qty_reserved',  (float)($b['qty_reserved'] ?? 0),  (float)($a['qty_reserved'] ?? 0)],
    ];
    foreach ($fields as $fi => $field) {
        $pdf->SetX($left);
        $pdf->Cell($cw[0], 5.5, $sid, 1, 0, 'C', false);
        $pdf->Cell($cw[1], 5.5, $fi === 0 ? $batchLabel : '', 1, 0, 'L', false);
        $pdf->Cell($cw[2], 5.5, $field[0], 1, 0, 'L', false);
        $pdf->Cell($cw[3], 5.5, $fmt($field[1]), 1, 0, 'R', false);
        $pdf->Cell($cw[4], 5.5, $fmt($field[2]), 1, 0, 'R', false);
        $selisih = $field[2] - $field[1];
        $pdf->Cell($cw[5], 5.5, ($selisih >= 0 ? '+' : '') . $fmt($selisih), 1, 1, 'R', false);
    }
}
$pdf->SetLeftMargin(8);
$pdf->Ln(3);

// Status ringkasan
$dManual = count(array_filter($rows, fn($r) => $r['status'] === 'DITURUNKAN MANUAL'));
$dBkng  = count(array_filter($rows, fn($r) => $r['status'] === 'DITURUNKAN'));
$dBook  = count(array_filter($rows, fn($r) => $r['status'] === 'DIBOOKING'));
$dBln   = count(array_filter($rows, fn($r) => $r['status'] === 'BELUM'));
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(0, 4, "Total bahan: " . count($rows) . "  |  DITURUNKAN MANUAL: $dManual  |  DITURUNKAN: $dBkng  |  DIBOOKING: $dBook  |  BELUM: $dBln", 0, 1, 'L');

// ========== HALAMAN 2: STATUS BAHAN ==========
$pdf->AddPage();
if (file_exists($wmPath)) {
    $pdf->Image($wmPath, ($pageW - 80) / 2, 110, 80, 50);
}
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, $m, 8, 28);
}
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetXY(40, 9);
$pdf->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
$pdf->SetFont('Arial', '', 6);
$pdf->SetX(40);
$pdf->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kabupaten Bandung, Jawa Barat 40217', 0, 'L');
$pdf->SetY(24);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, 'LAPORAN PENURUNAN BAHAN BAKU', 0, 1, 'R');
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'Material Check #' . $checkId . ' — ' . $productName . ' [SETelah SYNC]', 0, 1, 'R');
$pdf->Ln(2);
$pdf->SetLineWidth(0.5);
$pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
$pdf->Ln(3);

// Table
$hdr2 = ['No', 'Bahan Baku', '%', 'Kebutuhan', 'Status', 'Turun', 'Keterangan'];
$cw2 = [7, 48, 12, 22, 30, 20, 55];
$totalW2 = array_sum($cw2);
$left2 = $m + ($pageW - $m*2 - $totalW2) / 2;

$pdf->SetLeftMargin($left2);
$pdf->SetX($left2);
$pdf->SetFont('Arial', 'B', 6.5);
$pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
foreach ($hdr2 as $i => $h) $pdf->Cell($cw2[$i], 6, $h, 1, 0, 'C', true);
$pdf->Ln();
$pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);
$rowNo = 1;
foreach ($rows as $r) {
    $fill = false;
    if ($r['status'] === 'DITURUNKAN MANUAL') { $pdf->SetFillColor(214, 239, 214); $fill = true; }
    elseif ($r['status'] === 'BELUM') { $pdf->SetFillColor(248, 214, 214); $fill = true; }
    elseif ($r['status'] === 'DIBOOKING') { $pdf->SetFillColor(255, 255, 210); $fill = true; }
    else { $pdf->SetFillColor(255, 255, 255); }

    if ($pdf->GetY() > 255) {
        $pdf->AddPage();
        $pdf->SetLeftMargin($left2);
        $pdf->SetX($left2);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
        foreach ($hdr2 as $i => $h) $pdf->Cell($cw2[$i], 6, $h, 1, 0, 'C', true);
        $pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);
    }

    $pdf->SetX($left2);
    $pdf->Cell($cw2[0], 5.5, $rowNo, 1, 0, 'C', $fill);
    $pdf->Cell($cw2[1], 5.5, $r['name'], 1, 0, 'L', $fill);
    $pdf->Cell($cw2[2], 5.5, $fmt($r['pct']) . '%', 1, 0, 'C', $fill);
    $pdf->Cell($cw2[3], 5.5, $fmt($r['need']), 1, 0, 'R', $fill);
    $pdf->Cell($cw2[4], 5.5, $r['status'], 1, 0, 'C', $fill);
    $pdf->Cell($cw2[5], 5.5, $r['released'] > 0 ? $fmt($r['released']) : '-', 1, 0, 'R', $fill);
    $infoText = $r['info'];
    if ($pdf->GetStringWidth($infoText) > $cw2[6] - 1) $infoText = mb_substr($infoText, 0, 28) . '...';
    $pdf->Cell($cw2[6], 5.5, $infoText, 1, 1, 'L', $fill);
    $rowNo++;
}

$pdf->SetLeftMargin(8);
$pdf->Ln(2);
$pdf->SetFont('Arial', '', 6);
$pdf->Cell(0, 3.5, 'Ref: ' . $BATCH . ' (gabungan, prodTotal=' . $fmt($prodTotal) . ', split=' . number_format($splitRatio*100,0) . '%)', 0, 1, 'L');

$pdf->Output('F', __DIR__ . '/output/laporan_sync_check_76.pdf');
echo "PDF disimpan: " . __DIR__ . '/output/laporan_sync_check_76.pdf' . "\n";