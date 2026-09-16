<?php
require 'koneksi.php';
$db = koneksi();

function batchOfCheck($db, $checkId) {
    $r = $db->query("SELECT pi.batch_no FROM t_production_po_items ppi
      JOIN t_production p ON p.id=ppi.production_id
      LEFT JOIN t_production_items pi ON pi.production_id=p.id
      WHERE ppi.check_id=$checkId ORDER BY pi.id LIMIT 1")->fetch();
    return $r['batch_no'] ?? '';
}

echo "=== VERIFIKASI SETELAH SYNC SEMUA ===\n\n";

// 1. Semua movement manual yg masih tersisa (stock_reserve_id IS NULL)
echo "[1] MOVEMENT KELUAR manual yang masih tersisa di batch produksi:\n";
$leftover = $db->query("SELECT m.id, m.reference_no, m.stock_id, m.converted_qty, m.transaction_date,
    s.batch_number, it.ingredient_master_id AS mid, im.name
  FROM t_stock_movement m
  JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.stock_reserve_id IS NULL
    AND m.reference_no IN (SELECT DISTINCT pi.batch_no FROM t_production_items pi)
    AND it.ingredient_master_id IS NOT NULL
  ORDER BY m.reference_no, m.id")->fetchAll();
if (!$leftover) echo "  (tidak ada)\n";
foreach ($leftover as $m) {
    printf("  #%-6s %-10s ref='%s' %-22s stock=%-5s qty=%-10s\n",
        $m['id'], $m['transaction_date'], $m['reference_no'],
        mb_substr($m['name']??'-',0,20), $m['stock_id'], $m['converted_qty']);
}

// 2. Konsistensi stok
echo "\n[2] KONSISTENSI STOK (avail + reserved = total):\n";
$stocks = $db->query("SELECT DISTINCT s.id, s.batch_number, s.qty_total, s.qty_available, s.qty_reserved
  FROM t_stock s
  JOIN t_stock_movement m ON m.stock_id = s.id
  WHERE m.reference_no IN (SELECT DISTINCT pi.batch_no FROM t_production_items pi)
    AND m.movement_type='Keluar'
  ORDER BY s.id")->fetchAll();
$cek = 0; $okCount = 0;
foreach ($stocks as $s) {
    $sum = $s['qty_available'] + $s['qty_reserved'];
    $diff = abs($sum - $s['qty_total']);
    $okCount++;
    if ($diff >= 0.01) {
        $cek++;
        printf("  CEK! stock=%-5s %-12s total=%-12s avail=%-12s reserved=%-12s sum=%s\n",
            $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved'], round($sum,3));
    }
}
if ($cek === 0) echo "  ALL OK ($okCount stock diperiksa).\n";

// 3. Rekap status per check
echo "\n[3] REKAP STATUS PER CHECK (setelah sync):\n";
$checks = $db->query("
  SELECT c.id, c.total_produksi, c.formula_id,
    COALESCE(CONCAT(b.brand_name,' '),'') p_full, p.name p_name, po.po_number
  FROM t_ppic_material_check c
  LEFT JOIN t_purchase_orders po ON po.id=c.po_id
  LEFT JOIN t_purchase_orders_items poi ON poi.id=c.po_item_id
  LEFT JOIN m_products p ON p.id=poi.product_id
  LEFT JOIN m_brand b ON b.id=p.brand_id
  WHERE c.id IN (SELECT DISTINCT ppi.check_id FROM t_production_po_items ppi)
  ORDER BY c.id")->fetchAll();

foreach ($checks as $ck) {
    $checkId = (int)$ck['id'];
    $checkTotal = (float)$ck['total_produksi'];
    $formulaId = (int)$ck['formula_id'];
    if (!$formulaId) continue;

    $fds = $db->query("SELECT ingredient_master_id, SUM(percentage) pct
      FROM t_formula_detail WHERE formula_id=$formulaId GROUP BY ingredient_master_id")->fetchAll();

    $resByMid = []; $pendByMid = [];
    $rr = $db->query("SELECT r.status, it.ingredient_master_id AS mid, r.qty_number
      FROM t_stock_reserve r
      JOIN t_stock s ON s.id=r.stock_id
      JOIN m_ingredients_technical it ON it.id=s.item_id
      WHERE r.ppic_material_check_id=$checkId
        AND it.ingredient_master_id IS NOT NULL")->fetchAll();
    foreach ($rr as $r) {
        $mid = (int)$r['mid'];
        if ($r['status']==='Consumed') $resByMid[$mid] = ($resByMid[$mid] ?? 0) + (float)$r['qty_number'];
        elseif ($r['status']==='Pending') $pendByMid[$mid] = 1;
    }

    $batch = batchOfCheck($db, $checkId);
    $manualByMid = [];
    if ($batch) {
        $mm = $db->query("SELECT it.ingredient_master_id AS mid
          FROM t_stock_movement m
          JOIN t_stock s ON s.id=m.stock_id
          JOIN m_ingredients_technical it ON it.id=s.item_id
          WHERE m.reference_no='".addslashes($batch)."'
            AND m.movement_type='Keluar' AND m.stock_reserve_id IS NULL")->fetchAll();
        foreach ($mm as $m) $manualByMid[(int)$m['mid']] = 1;
    }

    $sudah = 0; $belum = 0; $booking = 0; $manual = 0;
    foreach ($fds as $f) {
        $mid = (int)$f['ingredient_master_id'];
        $need = round((float)$f['pct']/100*$checkTotal, 3);
        if ($need <= 0) continue;
        $booked = $resByMid[$mid] ?? 0;
        if ($booked >= $need - 0.01) $sudah++;
        elseif (isset($manualByMid[$mid])) $manual++;
        elseif (isset($pendByMid[$mid])) $booking++;
        else $belum++;
    }
    printf("  Check #%-4d %-42s | sudah=%d belum=%d booking=%d manual=%d\n",
        $checkId, mb_substr(trim(($ck['p_full']??'').($ck['p_name']??'-')),0,40),
        $sudah, $belum, $booking, $manual);
}

// 4. Ringkasan total
echo "\n[4] TOTAL RESERVE & MOVEMENT LINKED hari ini:\n";
$today = date('Y-m-d');
$cnt = $db->query("SELECT COUNT(*) FROM t_stock_reserve WHERE DATE(created_at)='$today' AND id >= 3155")->fetchColumn();
$mov = $db->query("SELECT COUNT(*) FROM t_stock_movement m
  JOIN t_stock_reserve r ON r.id=m.stock_reserve_id
  WHERE r.id >= 3155 AND m.stock_reserve_id IS NOT NULL")->fetchColumn();
printf("  Reserve dibuat sync ini (#3155-): %d | Movement ter-link: %d\n", $cnt, $mov);