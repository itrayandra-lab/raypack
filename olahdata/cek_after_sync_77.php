<?php
require 'koneksi.php';
$db = koneksi();
$CHECK_ID = 77;

echo "=== 1. RESERVE utk check 77 — SEMUA (confirm ada 6 baru) ===\n";
$rs = $db->query("SELECT r.id, r.stock_id, r.qty_number, r.status, r.reference_no,
    r.ppic_material_check_id, r.product_id, r.referensi_product, r.keterangan, r.requester_id,
    r.original_uom_id, r.converted_uom_id, r.created_at,
    s.batch_number, im.name master
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID
  ORDER BY r.id")->fetchAll();
printf("total reserve: %d\n", count($rs));
foreach ($rs as $r) {
    printf("  #%-6s %-26s stock=%-5s %-12s qty=%-10s status=%-9s ref='%s' created=%s\n",
        $r['id'], mb_substr($r['master']??'-',0,24), $r['stock_id'], $r['batch_number']??'-',
        $r['qty_number'], $r['status'], $r['reference_no']??'-', $r['created_at']);
}

echo "\n=== 2. RESERVE BARU — detail lengkap (cek field penting) ===\n";
$newIds = [3511,3512,3513,3514,3515]; // adjust if wrong
// auto-detect: reserve created after 2026-09-15 or last known IDs
$newRs = $db->query("SELECT r.*, s.batch_number, im.name master
  FROM t_stock_reserve r
  LEFT JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID AND r.status='Consumed'
  ORDER BY r.id DESC LIMIT 10")->fetchAll();
foreach ($newRs as $r) {
    printf("  #%-6s %-22s stock=%-5s batch=%-12s qty=%-10s uom_orig=%-3s uom_conv=%-3s\n",
        $r['id'], mb_substr($r['master']??'-',0,20), $r['stock_id'], $r['batch_number']??'-',
        $r['qty_number'], $r['original_uom_id'], $r['converted_uom_id']);
    printf("    ref='%s' product='%s' product_id=%s check=%s requester=%s keterangan='%s'\n",
        $r['reference_no']??'-', $r['referensi_product']??'-', $r['product_id'],
        $r['ppic_material_check_id'], $r['requester_id'], mb_substr($r['keterangan']??'-',0,60));
}

echo "\n=== 3. MOVEMENT — cek stock_reserve_id terisi (5 movements) ===\n";
$ms = $db->query("SELECT m.id, m.transaction_date, m.stock_id, m.converted_qty, m.converted_uom_id,
    m.reference_no, m.stock_reserve_id, m.notes, s.batch_number, im.name master
  FROM t_stock_movement m
  LEFT JOIN t_stock s ON s.id=m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.reference_no='0826 028'
  ORDER BY m.id")->fetchAll();
printf("total movement Keluar ref 0826 028: %d\n", count($ms));
foreach ($ms as $m) {
    $linked = $m['stock_reserve_id'] ? '#' . $m['stock_reserve_id'] : 'NULL';
    printf("  #%-5s %-10s %-22s stock=%-5s qty=%-10s reserve=%-8s ref='%s'\n",
        $m['id'], $m['transaction_date'], mb_substr($m['master']??'-',0,20), $m['stock_id'],
        $m['converted_qty'], $linked, $m['reference_no']);
}

echo "\n=== 4. STOK konsistensi utk stock yg terlibat ===\n";
$stockIds = [];
foreach ($rs as $r) $stockIds[$r['stock_id']] = 1;
foreach ($ms as $m) $stockIds[$m['stock_id']] = 1;
foreach (array_keys($stockIds) as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id=$sid")->fetch();
    if (!$s) continue;
    $sum = $s['qty_available'] + $s['qty_reserved'];
    printf("  stock=%-5s %-12s total=%-12s avail=%-12s reserved=%-12s sum=%s %s\n",
        $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved'], round($sum,3),
        abs($sum - $s['qty_total']) < 0.01 ? 'OK' : 'CEK!');
}

echo "\n=== 5. DETAIL check — cek stock_reserve_id terisi ===\n";
$ds = $db->query("SELECT d.id, d.ingredient_master_id, d.qty_kebutuhan, d.stock_reserve_id, im.name master
  FROM t_ppic_material_check_detail d
  LEFT JOIN m_ingredient_master im ON im.id=d.ingredient_master_id
  WHERE d.check_id=$CHECK_ID AND d.stock_reserve_id IS NOT NULL ORDER BY d.id")->fetchAll();
printf("total detail dengan stock_reserve_id terisi: %d\n", count($ds));
foreach ($ds as $d) {
    printf("  #%-6s %-26s need=%s reserve_id=%s\n",
        $d['id'], mb_substr($d['master'],0,24), $d['qty_kebutuhan'], $d['stock_reserve_id']);
}

echo "\n=== 6. STATUS per ingredient (calculatePreview simulasi) ===\n";
$fds = $db->query("SELECT fd.ingredient_master_id, fd.percentage, im.name master
  FROM t_formula_detail fd LEFT JOIN m_ingredient_master im ON im.id=fd.ingredient_master_id
  WHERE fd.formula_id=(SELECT formula_id FROM t_ppic_material_check WHERE id=$CHECK_ID)
  ORDER BY fd.id")->fetchAll();
$checkTotal = 39375;

$consumed = [];
$pending = [];
foreach ($rs as $r) {
    $srow = $db->query("SELECT it.ingredient_master_id FROM t_stock s JOIN m_ingredients_technical it ON it.id=s.item_id WHERE s.id={$r['stock_id']}")->fetch();
    if (!$srow) continue;
    $mid = (int)$srow['ingredient_master_id'];
    if ($r['status']==='Consumed') $consumed[$mid][] = $r;
    if ($r['status']==='Pending') $pending[$mid][] = $r;
}

$prod = $db->query("SELECT p.total_production FROM t_production p JOIN t_production_po_items ppi ON ppi.production_id=p.id WHERE ppi.check_id=$CHECK_ID ORDER BY ppi.id LIMIT 1")->fetch();
$prodTotal = (float)($prod['total_production'] ?? 1);
$ratio = $prodTotal > 0 ? $checkTotal / $prodTotal : 1;

$manualMid = [];
foreach ($ms as $m) {
    if ($m['stock_reserve_id']) continue;
    $srow = $db->query("SELECT it.ingredient_master_id FROM t_stock s JOIN m_ingredients_technical it ON it.id=s.item_id WHERE s.id={$m['stock_id']}")->fetch();
    if ($srow) $manualMid[(int)$srow['ingredient_master_id']][] = $m;
}

foreach ($fds as $f) {
    $mid = (int)$f['ingredient_master_id'];
    $need = round((float)$f['percentage']/100*$checkTotal, 3);
    $c = $consumed[$mid] ?? [];
    $p = $pending[$mid] ?? [];
    $mc = $manualMid[$mid] ?? [];
    $booked = 0;
    foreach ($c as $x) $booked += (float)$x['qty_number'];
    $manualQty = 0;
    foreach ($mc as $x) $manualQty += (float)$x['converted_qty'];
    $total = $booked + $manualQty * $ratio;
    if ($mc) $status = 'DITURUNKAN MANUAL';
    elseif ($c) $status = 'DITURUNKAN';
    elseif ($p) $status = 'DIBOOKING';
    else $status = 'BELUM';
    $label = $total >= $need - 0.01 ? 'SUDAH DIBOOKING' : 'CUKUP';
    printf("  %-26s need=%-10s booked=%-10s manual=%-10s total=%-10s => %s [%s]\n",
        mb_substr($f['master'],0,24), $need, round($booked,3), round($manualQty*$ratio,3), round($total,3), $status, $label);
}

echo "\n=== 7. TOTAL SUMMARY ===\n";
$totalRes = count($rs);
$consumedRes = 0; foreach ($rs as $r) if ($r['status']==='Consumed') $consumedRes++;
$pendingRes = count($rs) - $consumedRes;
$linkedMov = 0; foreach ($ms as $m) if ($m['stock_reserve_id']) $linkedMov++;
$manualMov = count($ms) - $linkedMov;
printf("  Reserves: %d total (%d Consumed, %d Pending)\n", $totalRes, $consumedRes, $pendingRes);
printf("  Movements: %d total (%d linked, %d unlinked/manual)\n", count($ms), $linkedMov, $manualMov);
