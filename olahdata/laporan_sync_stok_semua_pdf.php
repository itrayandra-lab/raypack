<?php
/**
 * LAPORAN SINKRONISASI STOK — SEMUA MATERIAL CHECK
 *
 * PDF laporan perubahan database:
 *  - Bagian 1: Ringkasan umum
 *  - Bagian 2: Detail per check (reserve dibuat + movement linked)
 *  - Bagian 3: Movement yang TIDAK disync + alasan
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/koneksi.php';

use Codedge\Fpdf\Fpdf\Fpdf;

$db = koneksi();
$fmt = function ($v) {
    $v = (float) $v;
    return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
};

$pdf = new Fpdf('P', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AliasNbPages();
$wmPath = __DIR__ . '/../public/assets/watermak.png';
$logoPath = __DIR__ . '/../public/assets/logo.png';
$pageW = 210;
$m = 8;

function addHeader($pdf, $title, $subtitle, $wmPath, $logoPath, $m, $pageW) {
    if (file_exists($wmPath)) $pdf->Image($wmPath, ($pageW - 80) / 2, 110, 80, 50);
    if (file_exists($logoPath)) $pdf->Image($logoPath, $m, 8, 28);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetXY(40, 9);
    $pdf->Cell(80, 5, 'Lunaray Beauty Factory', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 6);
    $pdf->SetX(40);
    $pdf->MultiCell(80, 2.5, 'Nanjung Industrial Park, Jl. Terusan Nanjung Kav.9, Sukabirus, Kec. Margaasih, Kab. Bandung, Jawa Barat 40217', 0, 'L');
    $pdf->SetY(24);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 7, $title, 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(0, 4, $subtitle, 0, 1, 'R');
    $pdf->Ln(1);
    $pdf->SetLineWidth(0.5);
    $pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
    $pdf->Ln(3);
}

// ============================================================
// Data: reserve yang dibuat (#3155-#3243)
// ============================================================
$reserves = $db->query("SELECT r.id, r.stock_id, r.qty_number, r.status, r.ppic_material_check_id,
    r.referensi_product, r.product_id, r.reference_no, r.keterangan, r.created_at,
    s.batch_number, im.name master, it.ingredient_master_id mid
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.id BETWEEN 3155 AND 3243
  ORDER BY r.ppic_material_check_id, im.name, r.id")->fetchAll();

$byCheck = [];
foreach ($reserves as $r) $byCheck[$r['ppic_material_check_id']][] = $r;

// ============================================================
// Data: movement yang tidak disync
// ============================================================
$leftover = $db->query("SELECT m.id, m.reference_no, m.stock_id, m.converted_qty, m.transaction_date,
    it.ingredient_master_id AS mid, im.name, s.batch_number
  FROM t_stock_movement m
  JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.stock_reserve_id IS NULL
    AND m.reference_no IN (SELECT DISTINCT pi.batch_no FROM t_production_items pi)
    AND it.ingredient_master_id IS NOT NULL
  ORDER BY m.reference_no, m.id")->fetchAll();

// Map: movement id -> alasan
$skipReasons = [];
foreach ($leftover as $lv) {
    $cp = $db->query("SELECT ppi.check_id, c.formula_id
      FROM t_production_po_items ppi
      JOIN t_production p ON p.id=ppi.production_id
      JOIN t_production_items pi ON pi.production_id=p.id
      LEFT JOIN t_ppic_material_check c ON c.id=ppi.check_id
      WHERE pi.batch_no='" . addslashes($lv['reference_no']) . "'
      GROUP BY ppi.check_id, c.formula_id")->fetchAll();
    $checkIds = array_map(fn($x) => $x['check_id'], $cp);
    $formulaIds = array_unique(array_map(fn($x) => (int)$x['formula_id'], $cp));

    // Cek: sudah ada Consumed reserve utk check+ingredient ini?
    $hasConsumed = false;
    $masterInFormula = false;
    foreach ($formulaIds as $fid) {
        $fds = $db->query("SELECT ingredient_master_id FROM t_formula_detail WHERE formula_id=$fid")->fetchAll();
        $masterIds = array_map(fn($x) => (int)$x['ingredient_master_id'], $fds);
        if (in_array((int)$lv['mid'], $masterIds)) $masterInFormula = true;

        foreach ($checkIds as $cid) {
            $exists = $db->query("SELECT COUNT(*) FROM t_stock_reserve r
              JOIN t_stock s ON s.id=r.stock_id
              JOIN m_ingredients_technical it ON it.id=s.item_id
              WHERE r.ppic_material_check_id=$cid AND r.status='Consumed'
                AND it.ingredient_master_id={$lv['mid']}")->fetchColumn();
            if ($exists > 0) $hasConsumed = true;
        }
    }

    if ($hasConsumed) {
        $reason = 'Sudah ada reserve Consumed (ingredient lain sudah dibooking)';
    } elseif (!$masterInFormula) {
        $reason = 'Ingredient_master_id #' . $lv['mid'] . ' tidak ada di formula (beda/master Premix)';
    } else {
        $reason = 'Lainnya';
    }
    $skipReasons[$lv['id']] = [
        'reason' => $reason,
        'check_ids' => $checkIds,
    ];
}

// ============================================================
// HALAMAN 1: RINGKASAN UMUM
// ============================================================
$pdf->AddPage();
addHeader($pdf, 'LAPORAN SINKRONISASI STOK', 'Laporan Lengkap — Semua Material Check', $wmPath, $logoPath, $m, $pageW);

// Info ringkasan
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'RINGKASAN UMUM', 0, 1, 'L');
$pdf->SetLineWidth(0.3); $pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY()); $pdf->Ln(2);

$today = date('d/m/Y');
$pdf->SetFont('Arial', '', 7.5);
$summary = [
    "Tanggal eksekusi : $today",
    "Metode           : Script PHP olahdata/sync_stok_semua.php (--run)",
    "Logika           : Identik dgn link_stok_check_76.php & controller syncStock()",
    "Reserve dibuat   : 89 reserve (id #3155 - #3243), status 'Consumed'",
    "Movement linked  : 89 movement (stock_reserve_id = reserve.id)",
    "Check dipengaruhi: 14 check dari total 23+ check dengan manual release",
    "Stok             : TIDAK diubah (t_stock tidak disentuh, fisik sudah keluar duluan)",
    "Alasan tidak disync: 12 movement (ingredient sudah punya reserve / master id tdk di formula)",
];
foreach ($summary as $s) { $pdf->SetX($m); $pdf->Cell(0, 4.2, $s, 0, 1, 'L'); }
$pdf->Ln(3);

// Tabel rekap per check
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'DETAIL PERUBAHAN PER CHECK', 0, 1, 'L');
$pdf->SetLineWidth(0.3); $pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY()); $pdf->Ln(1);

$hdr = ['Check', 'Produk', 'PO', 'Reserve', 'Qty Total', 'Mov Link'];
$cw = [12, 58, 38, 14, 24, 14];
$totalW = array_sum($cw);
$left = $m + ($pageW - $m*2 - $totalW) / 2;
$pdf->SetLeftMargin($left); $pdf->SetX($left);
$pdf->SetFont('Arial', 'B', 6.5);
$pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
foreach ($hdr as $i => $h) $pdf->Cell($cw[$i], 6, $h, 1, 0, 'C', true);
$pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);

foreach ($byCheck as $checkId => $list) {
    $chk = $db->query("SELECT c.total_produksi, c.po_id, po.po_number,
      COALESCE(CONCAT(b.brand_name,' '),'') p_full, p.name p_name
    FROM t_ppic_material_check c
    LEFT JOIN t_purchase_orders po ON po.id=c.po_id
    LEFT JOIN t_purchase_orders_items poi ON poi.id=c.po_item_id
    LEFT JOIN m_products p ON p.id=poi.product_id
    LEFT JOIN m_brand b ON b.id=p.brand_id
    WHERE c.id=$checkId")->fetch();
    $product = mb_substr(trim(($chk['p_full']??'').($chk['p_name']??'-')), 0, 30);
    $poNum = mb_substr($chk['po_number'] ?? '-', 0, 22);
    $totalQty = 0;
    foreach ($list as $r) $totalQty += (float)$r['qty_number'];

    $pdf->SetX($left);
    $pdf->Cell($cw[0], 5.5, '#' . $checkId, 1, 0, 'C', false);
    $pdf->Cell($cw[1], 5.5, $product, 1, 0, 'L', false);
    $pdf->Cell($cw[2], 5.5, $poNum, 1, 0, 'L', false);
    $pdf->Cell($cw[3], 5.5, count($list), 1, 0, 'C', false);
    $pdf->Cell($cw[4], 5.5, $fmt($totalQty), 1, 0, 'R', false);
    $pdf->Cell($cw[5], 5.5, count($list), 1, 1, 'C', false);
}
$pdf->SetLeftMargin(8); $pdf->Ln(4);

// Tabel movement yang TIDAK disync
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'MOVEMENT MANUAL YANG TIDAK DISYNC', 0, 1, 'L');
$pdf->SetLineWidth(0.3); $pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY()); $pdf->Ln(1);

$hdr2 = ['Mov#', 'Tanggal', 'Check', 'Ingredient', 'Batch Stock', 'Qty', 'Alasan'];
$cw2 = [12, 20, 14, 38, 26, 16, 60];
$totalW2 = array_sum($cw2);
$left2 = $m + ($pageW - $m*2 - $totalW2) / 2;
$pdf->SetLeftMargin($left2); $pdf->SetX($left2);
$pdf->SetFont('Arial', 'B', 6.5);
$pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
foreach ($hdr2 as $i => $h) $pdf->Cell($cw2[$i], 6, $h, 1, 0, 'C', true);
$pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6);

foreach ($leftover as $mRow) {
    $info = $skipReasons[$mRow['id']] ?? ['reason'=>'?', 'check_ids'=>[]];
    $checkIds = implode(',', $info['check_ids']);
    $reason = $info['reason'];
    $fill = false;
    if (stripos($reason, 'sudah ada') !== false) { $pdf->SetFillColor(220, 255, 220); $fill = true; }
    else { $pdf->SetFillColor(255, 240, 220); $fill = true; }

    if ($pdf->GetY() > 265) {
        $pdf->AddPage();
        $pdf->SetLeftMargin($left2); $pdf->SetX($left2);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
        foreach ($hdr2 as $i => $h) $pdf->Cell($cw2[$i], 6, $h, 1, 0, 'C', true);
        $pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6);
    }

    $pdf->SetX($left2);
    $pdf->Cell($cw2[0], 5.5, '#' . $mRow['id'], 1, 0, 'C', $fill);
    $pdf->Cell($cw2[1], 5.5, $mRow['transaction_date'], 1, 0, 'C', $fill);
    $pdf->Cell($cw2[2], 5.5, $checkIds, 1, 0, 'C', $fill);
    $ingName = mb_substr($mRow['name'] ?? '-', 0, 22);
    $pdf->Cell($cw2[3], 5.5, $ingName, 1, 0, 'L', $fill);
    $pdf->Cell($cw2[4], 5.5, mb_substr($mRow['batch_number']??'-', 0, 15), 1, 0, 'L', $fill);
    $pdf->Cell($cw2[5], 5.5, $fmt($mRow['converted_qty']), 1, 0, 'R', $fill);
    $pdf->Cell($cw2[6], 5.5, mb_substr($reason, 0, 42), 1, 1, 'L', $fill);
}
$pdf->SetLeftMargin(8);

// ============================================================
// HALAMAN 2+: DETAIL PER CHECK
// ============================================================
foreach ($byCheck as $checkId => $list) {
    $chk = $db->query("SELECT c.*, c.total_produksi, po.po_number,
      COALESCE(CONCAT(b.brand_name,' '),'') p_full, p.name p_name, u.symbol uom_sym
    FROM t_ppic_material_check c
    LEFT JOIN t_purchase_orders po ON po.id=c.po_id
    LEFT JOIN t_purchase_orders_items poi ON poi.id=c.po_item_id
    LEFT JOIN m_products p ON p.id=poi.product_id
    LEFT JOIN m_brand b ON b.id=p.brand_id
    LEFT JOIN m_uom u ON u.id=c.uom_id
    WHERE c.id=$checkId")->fetch();
    $product = trim(($chk['p_full']??'').($chk['p_name']??'-'));
    $prod = $db->query("SELECT p.total_production, p.production_no FROM t_production_po_items ppi
      JOIN t_production p ON p.id=ppi.production_id WHERE ppi.check_id=$checkId ORDER BY ppi.id LIMIT 1")->fetch();
    $formula = $db->query("SELECT formula_no FROM t_formula WHERE id=" . $chk['formula_id'])->fetch();
    $totalQty = 0; foreach ($list as $r) $totalQty += (float)$r['qty_number'];

    $pdf->AddPage();
    addHeader($pdf, 'DETAIL SYNC — CHECK #' . $checkId, $product . ' | PO ' . ($chk['po_number']??'-'), $wmPath, $logoPath, $m, $pageW);

    // Info check
    $pdf->SetFont('Arial', '', 7);
    $mergeInfo = $prod && (float)$prod['total_production'] != (float)$chk['total_produksi']
        ? 'Merge: total_prod=' . $fmt($prod['total_production']) . ', ratio=' . number_format((float)$chk['total_produksi']/(float)$prod['total_production']*100,0) . '%'
        : 'Non-merge';
    $pdf->SetX($m);
    $pdf->Cell(0, 4, "Batch: " . ($list[0]['batch_number'] ?? '-') . "  |  " . $mergeInfo . "  |  Formula: " . ($formula['formula_no'] ?? '-') . "  |  Total_produksi: " . $fmt($chk['total_produksi']) . " " . ($chk['uom_sym'] ?? 'gr'), 0, 1, 'L');
    $pdf->Cell(0, 4, "Reserve dibuat: " . count($list) . "  |  Total qty reserve: " . $fmt($totalQty) . "  |  Semua status: Consumed", 0, 1, 'L');
    $pdf->Ln(2);

    // Tabel detail
    $hdr = ['#', 'Ingredient', 'Stock', 'Batch Stock', 'Reserve Qty', 'Mov#', 'PO Ref'];
    $cw = [7, 40, 12, 26, 22, 14, 40];
    $totalW = array_sum($cw);
    $left = $m + ($pageW - $m*2 - $totalW) / 2;
    $pdf->SetLeftMargin($left); $pdf->SetX($left);
    $pdf->SetFont('Arial', 'B', 6.5);
    $pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
    foreach ($hdr as $i => $h) $pdf->Cell($cw[$i], 6, $h, 1, 0, 'C', true);
    $pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);

    foreach ($list as $i => $r) {
        $fill = ($i % 2 === 0);
        if ($fill) $pdf->SetFillColor(245, 248, 255); else $pdf->SetFillColor(255, 255, 255);
        $ingName = mb_substr($r['master'] ?? '-', 0, 24);
        $poRef = mb_substr($r['reference_no'] ?? '-', 0, 24);
        $pdf->SetX($left);
        $pdf->Cell($cw[0], 5.5, $i+1, 1, 0, 'C', $fill);
        $pdf->Cell($cw[1], 5.5, $ingName, 1, 0, 'L', $fill);
        $pdf->Cell($cw[2], 5.5, $r['stock_id'], 1, 0, 'C', $fill);
        $pdf->Cell($cw[3], 5.5, mb_substr($r['batch_number']??'-', 0, 16), 1, 0, 'L', $fill);
        $pdf->Cell($cw[4], 5.5, $fmt($r['qty_number']), 1, 0, 'R', $fill);

        // Cari movement id
        $mv = $db->query("SELECT id FROM t_stock_movement WHERE stock_reserve_id={$r['id']} LIMIT 1")->fetch();
        $pdf->Cell($cw[5], 5.5, $mv ? '#' . $mv['id'] : '-', 1, 0, 'C', $fill);
        $pdf->Cell($cw[6], 5.5, $poRef, 1, 1, 'L', $fill);
    }
    $pdf->SetLeftMargin(8);
}

// ============================================================
// SIMPAN PDF
// ============================================================
$pdf->Output('F', __DIR__ . '/output/laporan_sync_stok_semua.pdf');
echo "PDF disimpan: " . __DIR__ . '/output/laporan_sync_stok_semua.pdf' . "\n";
echo "Total halaman: " . $pdf->PageNo() . "\n";
