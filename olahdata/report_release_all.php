<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/koneksi.php';

use Codedge\Fpdf\Fpdf\Fpdf;

$db = koneksi();
$fmt = function ($v) {
    $v = (float) $v;
    return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
};

// =========================================================
// CARI SEMUA CHECK DENGAN KASUS PENURUNAN MANUAL
// =========================================================
$checks = $db->query("
    SELECT DISTINCT c.id AS check_id, c.po_id, c.po_item_id, c.formula_id,
           c.total_produksi, c.qty_produksi, c.netto_produk,
           c.overhead_type, c.overhead_value, c.uom_id, c.notes, c.created_at,
           pi.batch_no, p.id AS production_id, p.production_no, p.total_production AS prod_total
    FROM t_ppic_material_check c
    JOIN t_production_po_items ppi ON ppi.check_id = c.id
    JOIN t_production p ON p.id = ppi.production_id
    JOIN t_production_items pi ON pi.production_id = p.id
    WHERE EXISTS (
        SELECT 1 FROM t_stock_movement m
        WHERE m.movement_type = 'Keluar' AND m.stock_reserve_id IS NULL
          AND m.reference_no = pi.batch_no
    )
    ORDER BY c.id
")->fetchAll();

echo "Ditemukan " . count($checks) . " material check dengan kasus manual release.\n";

$pdf = new Fpdf('P', 'mm', 'A4');
$pdf->SetMargins(8, 8, 8);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AliasNbPages();

$no = 0;
foreach ($checks as $chk) {
    $checkId = (int) $chk['check_id'];
    $batchNo = $chk['batch_no'];
    $prodId = (int) $chk['production_id'];
    $checkTotal = (float) $chk['total_produksi'];
    $prodTotal = (float) $chk['prod_total'];
    $splitRatio = ($prodTotal > 0) ? $checkTotal / $prodTotal : 1;

    $no++;
    echo "[$no/" . count($checks) . "] Check #$checkId | Batch $batchNo | ratio=" . number_format($splitRatio * 100, 0) . "% ...\n";

    // Header info
    $po = $db->query("SELECT * FROM t_purchase_orders WHERE id=" . $chk['po_id'])->fetch();
    $poi = $db->query("SELECT * FROM t_purchase_orders_items WHERE id=" . $chk['po_item_id'])->fetch();
    $product = $poi ? $db->query("SELECT * FROM m_products WHERE id=" . $poi['product_id'])->fetch() : null;
    $brand = $product ? $db->query("SELECT * FROM m_brand WHERE id=" . $product['brand_id'])->fetch() : null;
    $uom = $db->query("SELECT * FROM m_uom WHERE id=" . $chk['uom_id'])->fetch();
    $productName = trim(($brand['brand_name'] ?? '') . ' ' . ($product['name'] ?? '-'));

    // Formula
    $formulaRows = $db->query("
        SELECT f.id, f.ingredient_master_id, f.percentage, im.name master
        FROM t_formula_detail f
        JOIN m_ingredient_master im ON im.id = f.ingredient_master_id
        WHERE f.formula_id = " . $chk['formula_id'] . " ORDER BY f.id
    ")->fetchAll();

    // Reserves
    $reserves = $db->query("
        SELECT r.id, r.status, r.converted_qty qty, s.batch_number batch,
               im.id ingredient_master_id, im.name master
        FROM t_stock_reserve r
        JOIN t_stock s ON s.id = r.stock_id
        LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
        LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
        WHERE r.ppic_material_check_id = $checkId AND r.status IN ('Pending','Consumed')
        ORDER BY r.id
    ")->fetchAll();
    $reserveByIng = [];
    foreach ($reserves as $r) {
        $mid = (int) $r['ingredient_master_id'];
        $reserveByIng[$mid][] = $r;
    }

    // Manual movements
    $manMov = $db->query("
        SELECT m.id, m.converted_qty qty, s.batch_number batch, im.id ingredient_master_id
        FROM t_stock_movement m
        JOIN t_stock s ON s.id = m.stock_id
        LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
        LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
        WHERE m.movement_type = 'Keluar' AND m.reference_no = '" . addslashes($batchNo) . "'
          AND m.stock_reserve_id IS NULL
        ORDER BY m.id
    ")->fetchAll();
    $manualByIng = [];
    foreach ($manMov as $m) {
        if (!$m['ingredient_master_id']) continue;
        $mid = (int) $m['ingredient_master_id'];
        $manualByIng[$mid][] = $m;
    }

    // Build rows
    $rows = [];
    foreach ($formulaRows as $f) {
        $mid = (int) $f['ingredient_master_id'];
        $need = (float) $f['percentage'] / 100 * $checkTotal;

        $res = $reserveByIng[$mid] ?? [];
        $mnl = $manualByIng[$mid] ?? [];

        $consumedRes = array_filter($res, fn($r) => $r['status'] === 'Consumed');
        $pendingRes  = array_filter($res, fn($r) => $r['status'] === 'Pending');

        $releasedQty = 0;
        $releasedInfo = [];
        foreach ($consumedRes as $r) {
            $releasedQty += (float) $r['qty'];
            $releasedInfo[] = 'B:' . $r['batch'];
        }
        foreach ($mnl as $m) {
            $releasedQty += (float) $m['qty'] * $splitRatio;
            $releasedInfo[] = 'M:' . $m['batch'];
        }

        if (count($mnl) > 0) {
            $status = 'DITURUNKAN MANUAL';
        } elseif (count($consumedRes) > 0) {
            $status = 'DITURUNKAN';
        } elseif (count($pendingRes) > 0) {
            $status = 'DIBOOKING';
        } else {
            $status = 'BELUM';
        }

        $rows[] = [
            'name'    => $f['master'],
            'pct'     => (float) $f['percentage'],
            'need'    => $need,
            'status'  => $status,
            'released'=> $releasedQty,
            'info'    => implode('; ', $releasedInfo),
        ];
    }

    // =========================================================
    // PDF PAGE
    // =========================================================
    $pdf->AddPage();
    $m = 8;
    $pageW = 210;

    // Watermark
    $wmPath = __DIR__ . '/../public/assets/watermak.png';
    if (file_exists($wmPath)) {
        $pdf->Image($wmPath, ($pageW - 80) / 2, 110, 80, 50);
    }

    // Logo + Company + Title
    $logoPath = __DIR__ . '/../public/assets/logo.png';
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
    $pdf->Cell(0, 5, 'Material Check #' . $checkId . ' — ' . $productName, 0, 1, 'R');
    $pdf->Ln(2);
    $pdf->SetLineWidth(0.5);
    $pdf->Line($m, $pdf->GetY(), $pageW - $m, $pdf->GetY());
    $pdf->Ln(3);

    // Info
    $uomSymbol = $uom['symbol'] ?? 'gr';
    $formula = $db->query("SELECT formula_no FROM t_formula WHERE id=" . $chk['formula_id'])->fetch();
    $infoRows = [
        ['Nomor PO', $po['po_number'] ?? '-', 'Produk', $productName],
        ['Qty (pcs)', $fmt($chk['qty_produksi']), 'Batch Produksi', $batchNo],
        ['Overhead', $chk['overhead_type'] . ($chk['overhead_value'] ? ' ' . $fmt($chk['overhead_value']) . '%' : ''),
         'Total Produksi', $fmt($checkTotal) . ' ' . $uomSymbol],
        ['Formula', $formula ? ($formula['formula_no'] ?? '-') : '-',
         'Merge', $prodTotal != $checkTotal ? 'YES (' . $fmt($prodTotal) . ' gr, ratio ' . number_format($splitRatio * 100, 0) . '%)' : 'NO'],
    ];
    $infoH = 5.2;
    $labelW = 22;
    $midX = $m + ($pageW - $m * 2) / 2;
    $leftValW = $midX - $m - $labelW;
    $rightValW = $pageW - $m - $midX - $labelW;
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
    $pdf->Ln(2);

    // Summary line
    $totalBahan = count($rows);
    $dManual = count(array_filter($rows, fn($r) => $r['status'] === 'DITURUNKAN MANUAL'));
    $dBkng  = count(array_filter($rows, fn($r) => $r['status'] === 'DITURUNKAN'));
    $dBook  = count(array_filter($rows, fn($r) => $r['status'] === 'DIBOOKING'));
    $dBln   = count(array_filter($rows, fn($r) => $r['status'] === 'BELUM'));
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->Cell(0, 4, "Rekap: $totalBahan bahan | Manual: $dManual | Booking(diturunkan): $dBkng | Dibooking(belum turun): $dBook | Belum: $dBln", 0, 1, 'L');
    $pdf->Ln(1);

    // Table
    $hdr = ['No', 'Bahan Baku', '%', 'Kebutuhan', 'Status', 'Turun', 'Keterangan'];
    $cw = [7, 48, 12, 22, 30, 20, 55];
    $totalW = array_sum($cw);
    $left = $m + ($pageW - $m * 2 - $totalW) / 2;

    $pdf->SetLeftMargin($left);
    $pdf->SetX($left);
    $pdf->SetFont('Arial', 'B', 6.5);
    $pdf->SetFillColor(66, 139, 202);
    $pdf->SetTextColor(255);
    foreach ($hdr as $i => $h) {
        $pdf->Cell($cw[$i], 6, $h, 1, 0, 'C', true);
    }
    $pdf->Ln();

    $pdf->SetTextColor(0);
    $pdf->SetFont('Arial', '', 6.5);
    $rowNo = 1;
    foreach ($rows as $r) {
        $fill = false;
        if ($r['status'] === 'DITURUNKAN MANUAL') {
            $pdf->SetFillColor(214, 239, 214); $fill = true;
        } elseif ($r['status'] === 'BELUM') {
            $pdf->SetFillColor(248, 214, 214); $fill = true;
        } elseif ($r['status'] === 'DIBOOKING') {
            $pdf->SetFillColor(255, 255, 210); $fill = true;
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }

        if ($pdf->GetY() > 255) {
            $pdf->AddPage();
            $pdf->SetLeftMargin($left);
            $pdf->SetX($left);
            $pdf->SetFont('Arial', 'B', 6.5);
            $pdf->SetFillColor(66, 139, 202); $pdf->SetTextColor(255);
            foreach ($hdr as $i => $h) { $pdf->Cell($cw[$i], 6, $h, 1, 0, 'C', true); }
            $pdf->Ln(); $pdf->SetTextColor(0); $pdf->SetFont('Arial', '', 6.5);
        }

        $pdf->SetX($left);
        $pdf->Cell($cw[0], 5.5, $rowNo, 1, 0, 'C', $fill);
        $pdf->Cell($cw[1], 5.5, $r['name'], 1, 0, 'L', $fill);
        $pdf->Cell($cw[2], 5.5, $fmt($r['pct']) . '%', 1, 0, 'C', $fill);
        $pdf->Cell($cw[3], 5.5, $fmt($r['need']), 1, 0, 'R', $fill);
        $pdf->Cell($cw[4], 5.5, $r['status'], 1, 0, 'C', $fill);
        $pdf->Cell($cw[5], 5.5, $r['released'] > 0 ? $fmt($r['released']) : '-', 1, 0, 'R', $fill);
        $infoText = $r['info'];
        if ($pdf->GetStringWidth($infoText) > $cw[6] - 1) {
            $infoText = mb_substr($infoText, 0, 28) . '...';
        }
        $pdf->Cell($cw[6], 5.5, $infoText, 1, 1, 'L', $fill);
        $rowNo++;
    }

    // Footer note
    $pdf->Ln(2);
    $pdf->SetFont('Arial', '', 6);
    $pdf->SetLeftMargin($m);
    $pdf->Cell(0, 3.5, 'Ref: ' . $batchNo . ($prodTotal != $checkTotal ? ' (gabungan, prodTotal=' . $fmt($prodTotal) . ', split=' . number_format($splitRatio * 100, 0) . '%)' : ''), 0, 1, 'L');
}

$pdf->SetLeftMargin(8);
$pdf->Output('F', __DIR__ . '/output/release_report_all.pdf');
echo "\nSelesai! PDF disimpan: " . __DIR__ . '/output/release_report_all.pdf' . "\n";
