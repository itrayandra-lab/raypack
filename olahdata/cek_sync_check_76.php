<?php
/**
 * Verifikasi hasil sinkronisasi stok material-check 76 (hasil sync_stok_check_76.php).
 */
require 'koneksi.php';
$db = koneksi();

$CHECK_ID = 76;
$BATCH = '0926 025';

echo "=== 1. Status per bahan (logika modal syncStockData) ===\n";
$chk = $db->query("SELECT c.*, p.total_production, pi.batch_no FROM t_ppic_material_check c
  LEFT JOIN t_production_po_items ppi ON ppi.check_id = c.id
  LEFT JOIN t_production p ON p.id = ppi.production_id
  LEFT JOIN t_production_items pi ON pi.production_id = p.id
  WHERE c.id = $CHECK_ID")->fetch();
$totalProduksi = (float) $chk['total_produksi'];
$prodTotal = (float) $chk['total_production'];
$splitRatio = $prodTotal > 0 ? $totalProduksi / $prodTotal : 1;

$formulaRows = $db->query("SELECT f.id, f.ingredient_master_id, f.percentage, im.name master
  FROM t_formula_detail f JOIN m_ingredient_master im ON im.id = f.ingredient_master_id
  WHERE f.formula_id = " . $chk['formula_id'] . " ORDER BY f.id")->fetchAll();

$reserves = $db->query("SELECT r.id, r.status, r.converted_qty qty, s.batch_number batch, im.id mid
  FROM t_stock_reserve r
  JOIN t_stock s ON s.id = r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
  LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
  WHERE r.ppic_material_check_id = $CHECK_ID AND r.status IN ('Pending','Consumed')")->fetchAll();
$resByIng = [];
foreach ($reserves as $r) $resByIng[(int)$r['mid']][] = $r;

$manMov = $db->query("SELECT m.converted_qty qty, s.batch_number batch, im.id mid
  FROM t_stock_movement m
  JOIN t_stock s ON s.id = m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
  LEFT JOIN m_ingredient_master im ON im.id = it.ingredient_master_id
  WHERE m.movement_type='Keluar' AND m.reference_no='$BATCH' AND m.stock_reserve_id IS NULL")->fetchAll();
$manByIng = [];
foreach ($manMov as $m) if ($m['mid']) $manByIng[(int)$m['mid']][] = $m;

$rekap = ['Manual'=>0, 'Diturunkan'=>0, 'Dibooking'=>0, 'Belum'=>0];
echo "No | Bahan | % | Kebutuhan | Status | Turun | Keterangan\n";
foreach ($formulaRows as $i => $f) {
    $mid = (int)$f['ingredient_master_id'];
    $need = (float)$f['percentage'] / 100 * $totalProduksi;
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

    if ($status==='DITURUNKAN MANUAL') $rekap['Manual']++;
    elseif ($status==='DITURUNKAN') $rekap['Diturunkan']++;
    elseif ($status==='DIBOOKING') $rekap['Dibooking']++;
    else $rekap['Belum']++;

    printf("#%-3d | %-28s | %-5s | %-10s | %-20s | %-10s | %s\n",
        $i+1, mb_substr($f['master'],0,26), $f['percentage'], round($need,2), $status, round($releasedQty,2), implode('; ',$info));
}
print_r($rekap);

echo "\n=== 2. Reserve check $CHECK_ID (harus TIDAK ada yang Pending utk REGREASE/SP POLAWAX) ===\n";
$res2 = $db->query("SELECT r.id, r.status, r.qty_number qty, s.batch_number, im.name master
  FROM t_stock_reserve r
  JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  LEFT JOIN m_ingredient_master im ON im.id=it.ingredient_master_id
  WHERE r.ppic_material_check_id=$CHECK_ID")->fetchAll();
foreach ($res2 as $r) printf("  #%-5s %-10s %-10s %-14s %s\n", $r['id'], $r['status'], $r['qty'], $r['batch_number']??'-', mb_substr($r['master']??'-',0,28));

echo "\n=== 3. Konsistensi stock 17 & 1104 (total vs avail+reserved) ===\n";
foreach ([17,1104] as $sid) {
  $s = $db->query("SELECT * FROM t_stock WHERE id=$sid")->fetch();
  $sum = $s['qty_available'] + $s['qty_reserved'];
  $flag = abs($sum - $s['qty_total']) < 0.01 ? 'OK' : 'CEK!';
  printf("  stock=%s %-12s total=%-12s avail=%-12s reserved=%-12s sum=%-12s %s\n",
    $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved'], $sum, $flag);
}

echo "\n=== 4. Movement 4436 (VEGAROL -697,585) notes & ref ===\n";
$m = $db->query("SELECT id, transaction_date, movement_type, converted_qty, reference_no, stock_id, notes FROM t_stock_movement WHERE id=4436")->fetch();
printf("  #4436 ref=%s qty=%s stock=%s\n  notes='%s'\n", $m['reference_no'], $m['converted_qty'], $m['stock_id'], str_replace("\n"," | ",$m['notes']??''));

echo "\n=== 5. Semua movement manual batch $BATCH setelah update ===\n";
$ms = $db->query("SELECT id, converted_qty, reference_no, notes FROM t_stock_movement
  WHERE movement_type='Keluar' AND DATE(transaction_date)='2026-09-15' AND reference_no IN ('$BATCH','0925 025') ORDER BY id")->fetchAll();
foreach ($ms as $mm) printf("  #%-5s ref=%-9s qty=%-10s notes=%s\n", $mm['id'], $mm['reference_no'], $mm['converted_qty'], $mm['notes'] ? 'TERISI' : 'KOSONG');