<?php
require 'koneksi.php';
$db = koneksi();
$CHECK_ID = 77;

echo "=== 0. HEADER CHECK 77 ===\n";
$c = $db->query("SELECT c.*, po.po_number,
    COALESCE(CONCAT(b.brand_name,' '),'') p_full,
    p.name p_name, u.symbol uom_sym
  FROM t_ppic_material_check c
  LEFT JOIN t_purchase_orders po ON po.id=c.po_id
  LEFT JOIN t_purchase_orders_items poi ON poi.id=c.po_item_id
  LEFT JOIN m_products p ON p.id=poi.product_id
  LEFT JOIN m_brand b ON b.id=p.brand_id
  LEFT JOIN m_uom u ON u.id=c.uom_id
  WHERE c.id=$CHECK_ID")->fetch();
if (!$c) { fwrite(STDERR, "Check $CHECK_ID tidak ada.\n"); exit(1); }

foreach ([
    'qty_produksi', 'total_produksi', 'overhead_type', 'overhead_value',
    'formula_id', 'po_item_id', 'purchase_order_id', 'uom_id',
    'po_number', 'p_full', 'p_name', 'uom_sym'] as $k) {
    printf("  %-18s : %s\n", $k, $c[$k] ?? '-');
}

echo "\n=== 0b. PRODUCTION untuk po_item check ===\n";
$prod = $db->query("SELECT p.id, p.production_no, p.total_production, p.uom_id, p.qty_production,
    pi.batch_no, pi.id pi_id, ppi.check_id
  FROM t_production_po_items ppi
  JOIN t_production p ON p.id=ppi.production_id
  LEFT JOIN t_production_items pi ON pi.production_id=p.id
  WHERE ppi.check_id=$CHECK_ID
  ORDER BY pi.id")->fetchAll();
foreach ($prod as $p) {
    printf("  prod=#%-4s %-12s total=%-10s batch='%s' check_id=%s\n",
        $p['id'], $p['production_no'], $p['total_production'], $p['batch_no'] ?? '-', $p['check_id']);
}

echo "\n=== 0c. FORMULA DETAIL (kebutuhan per ingredient) ===\n";
$fds = $db->query("SELECT fd.ingredient_master_id, fd.percentage, im.name master
  FROM t_formula_detail fd
  LEFT JOIN m_ingredient_master im ON im.id=fd.ingredient_master_id
  WHERE fd.formula_id={$c['formula_id']} ORDER BY fd.id")->fetchAll();
$checkTotal = (float) $c['total_produksi'];
foreach ($fds as $f) {
    printf("  %-26s pct=%-8s need=%s\n",
        mb_substr($f['master'],0,24), $f['percentage'], round((float)$f['percentage']/100*$checkTotal,3));
}

echo "\n=== 1. DETAIL CHECK (t_ppic_material_check_detail) ===\n";
$ds = $db->query("SELECT d.id, d.ingredient_master_id, d.qty_kebutuhan, d.stock_reserve_id, im.name master
  FROM t_ppic_material_check_detail d
  LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id
  WHERE d.check_id=$CHECK_ID ORDER BY d.id")->fetchAll();
printf("  total detail: %d\n", count($ds));
foreach ($ds as $d) {
    printf("  #%-5s %-26s need=%s reserve=%s\n",
        $d['id'], mb_substr($d['master'],0,24), $d['qty_kebutuhan'], $d['stock_reserve_id'] ?? '-');
}

echo "\n=== 2. RESERVE utk check 77 (semua status) ===\n";
$rs = $db->query("SELECT r.id, r.stock_id, r.qty_number, r.status, r.reference_no,
    r.ppic_material_check_id, r.product_id, s.batch_number, im.name master
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID ORDER BY r.id")->fetchAll();
printf("  total reserve: %d\n", count($rs));
foreach ($rs as $r) {
    printf("  #%-5s %-26s stock=%-5s %-12s qty=%-10s status=%-9s ref='%s'\n",
        $r['id'], mb_substr($r['master']??'-',0,24), $r['stock_id'], $r['batch_number']??'-',
        $r['qty_number'], $r['status'], $r['reference_no'] ?? '-');
}

echo "\n=== 3. MOVEMENT KELUAR utk batch produksi (cek manual vs booking) ===\n";
$batch = $prod[0]['batch_no'] ?? null;
if ($batch) {
    $ms = $db->query("SELECT m.id, m.transaction_date, m.stock_id, m.converted_qty, m.reference_no,
        m.stock_reserve_id, m.notes, s.batch_number, im.name master
      FROM t_stock_movement m
      LEFT JOIN t_stock s ON s.id=m.stock_id
      LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
      LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
      WHERE m.movement_type='Keluar'
        AND (m.reference_no='$batch' OR m.batch_number='$batch')
      ORDER BY m.id")->fetchAll();
    printf("  batch='%s' — total movement Keluar: %d\n", $batch, count($ms));
    foreach ($ms as $m) {
        printf("  #%-5s %-10s %-26s stock=%-5s %-12s qty=%-10s reserve=%s ref='%s'\n",
            $m['id'], $m['transaction_date'], mb_substr($m['master']??'-',0,24), $m['stock_id'],
            $m['batch_number']??'-', $m['converted_qty'], $m['stock_reserve_id'] ?? '-', $m['reference_no']);
    }
} else {
    echo "  batch tidak ditemukan.\n";
}

echo "\n=== 4. STOK utk stock yang terlibat (konsistensi) ===\n";
$stockIds = [];
foreach ($rs as $r) $stockIds[$r['stock_id']] = 1;
foreach ($ms ?? [] as $m) $stockIds[$m['stock_id']] = 1;
foreach (array_keys($stockIds) as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id=$sid")->fetch();
    if (!$s) continue;
    $sum = $s['qty_available'] + $s['qty_reserved'];
    printf("  stock=%-5s %-12s total=%-12s avail=%-12s reserved=%-12s sum=%s %s\n",
        $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved'], round($sum,3),
        abs($sum - $s['qty_total']) < 0.01 ? 'OK' : 'CEK!');
}

echo "\n=== 5. STATUS per ingredient (simulasi calculatePreview: dari reserve) ===\n";
$needByMid = [];
foreach ($fds as $f) $needByMid[(int)$f['ingredient_master_id']] = round((float)$f['percentage']/100*$checkTotal,3);

$consumed = [];
foreach ($rs as $r) {
    $mid = null;
    $srow = $db->query("SELECT it.ingredient_master_id FROM t_stock s JOIN m_ingredients_technical it ON it.id=s.item_id WHERE s.id={$r['stock_id']}")->fetch();
    if ($srow) $mid = (int)$srow['ingredient_master_id'];
    if ($mid && $r['status']==='Consumed') $consumed[$mid][] = $r;
}
$pending = [];
foreach ($rs as $r) {
    $mid = null;
    $srow = $db->query("SELECT it.ingredient_master_id FROM t_stock s JOIN m_ingredients_technical it ON it.id=s.item_id WHERE s.id={$r['stock_id']}")->fetch();
    if ($srow) $mid = (int)$srow['ingredient_master_id'];
    if ($mid && $r['status']==='Pending') $pending[$mid][] = $r;
}
$manualMid = [];
foreach ($ms ?? [] as $m) {
    if ($m['stock_reserve_id']) continue;
    $mid = null;
    $srow = $db->query("SELECT it.ingredient_master_id FROM t_stock s JOIN m_ingredients_technical it ON it.id=s.item_id WHERE s.id={$m['stock_id']}")->fetch();
    if ($srow) $mid = (int)$srow['ingredient_master_id'];
    if ($mid) $manualMid[$mid][] = $m;
}

$ratio = 1;
if ($prod && (float)$prod[0]['total_production'] > 0) {
    $ratio = $checkTotal / (float)$prod[0]['total_production'];
}
foreach ($fds as $f) {
    $mid = (int)$f['ingredient_master_id'];
    $need = $needByMid[$mid];
    $c = $consumed[$mid] ?? [];
    $p = $pending[$mid] ?? [];
    $mc = $manualMid[$mid] ?? [];
    $booked = array_sum(array_column(array_map(fn($x)=>(array)$x,$c),'qty_number'));
    $manualQty = 0; foreach ($mc as $x) $manualQty += (float)$x['converted_qty'];
    $total = $booked + $manualQty * $ratio;
    $status = $mc ? 'DITURUNKAN MANUAL' : ($c ? 'DITURUNKAN' : ($p ? 'DIBOOKING' : 'BELUM'));
    printf("  %-26s need=%-10s manualQty=%-10s booked=%-10s totalTurun=%-10s => %s %s\n",
        mb_substr($f['master'],0,24), $need, round($manualQty*$ratio,3), round($booked,3), round($total,3), $status,
        $total >= $need - 0.01 ? '(SUDAH DIBOOKING)' : '(CUKUP)');
}

echo "\n=== 6. SIMULASI apa yang AKAN dibuat sync (idempotent check) ===\n";
$movesToSync = $db->query("SELECT m.id, m.transaction_date, m.stock_id, m.converted_qty, m.converted_uom_id,
      s.batch_number, it.ingredient_master_id AS mid
    FROM t_stock_movement m
    JOIN t_stock s ON s.id=m.stock_id
    LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
    WHERE m.movement_type='Keluar' AND m.reference_no='$batch'
      AND m.stock_reserve_id IS NULL AND it.ingredient_master_id IS NOT NULL
    ORDER BY m.id")->fetchAll();
if (!$movesToSync) {
    echo "  TIDAK ADA movement manual yang perlu disinkron.\n";
} else {
    foreach ($movesToSync as $m) {
        // cek apakah ingredient sudah punya reserve consumed utk check ini
        $exists = $db->query("SELECT COUNT(*) FROM t_stock_reserve r
          JOIN t_stock s ON s.id=r.stock_id
          JOIN m_ingredients_technical it ON it.id=s.item_id
          WHERE r.ppic_material_check_id=$CHECK_ID AND r.status='Consumed'
            AND it.ingredient_master_id={$m['mid']}")->fetchColumn();
        printf("  mov#%-5s %-10s %-22s stock=%-5s %-12s qty=%-10s uom=%-3s => %s\n",
            $m['id'], $m['transaction_date'], mb_substr($m['batch_number']??'-',0,22), $m['stock_id'],
            $m['batch_number']??'-', $m['converted_qty'], $m['converted_uom_id'],
            $exists > 0 ? 'SUDAH ADA reserve (skip)' : 'AKAN di-sync');
    }
}