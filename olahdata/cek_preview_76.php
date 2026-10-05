<?php
/**
 * Verifikasi pasca link_stok_check_76.php — meniru calculatePreview() utk check 76.
 * Cek: is_Booked, booked_consumed_qty, status tampilan utk tiap ingredient.
 */
require 'koneksi.php';
$db = koneksi();
$CHECK_ID = 76;

// Ambil check + formula + kebutuhan (sama spt calculatePreview)
$c = $db->query("SELECT c.id, c.total_produksi, c.formula_id FROM t_ppic_material_check c WHERE c.id=$CHECK_ID")->fetch();
$checkTotal = (float) $c['total_produksi'];

$fdRows = $db->query("SELECT f.ingredient_master_id, f.percentage, f.id formula_detail_id, im.name master
  FROM t_formula_detail f LEFT JOIN m_ingredient_master im ON im.id=f.ingredient_master_id
  WHERE f.formula_id={$c['formula_id']} ORDER BY f.id")->fetchAll();

// Reserve check 76 (Pending + Consumed)
$reserves = $db->query("SELECT r.*, s.batch_number, it.ingredient_master_id mid
  FROM t_stock_reserve r JOIN t_stock s ON s.id=r.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
  WHERE r.ppic_material_check_id=$CHECK_ID AND r.status IN ('Pending','Consumed') ORDER BY r.id")->fetchAll();
foreach ($reserves as $r) {
    if ($r['status'] === 'Consumed') {
        $consumedByIng[(int)$r['mid']][] = $r;
    } else {
        $pendingByIng[(int)$r['mid']][] = $r;
    }
}

echo "No | Bahan | % | Kebutuhan | Consumed | is_booked | Status halaman | Keterangan\n";
foreach ($fdRows as $i => $f) {
    $mid = (int) $f['ingredient_master_id'];
    $need = round((float) $f['percentage'] / 100 * $checkTotal, 3);
    $pending = $pendingByIng[$mid] ?? [];
    $consumed = $consumedByIng[$mid] ?? [];
    $pendingQty = array_sum(array_column($pending, 'qty_number'));
    $consumedQty = array_sum(array_column($consumed, 'qty_number'));
    $totalBooked = $pendingQty + $consumedQty;
    $isBooked = $totalBooked >= $need;

    printf("#%-3d %-26s %-5s %-10s %-10s %-8s %-20s %s\n",
        $i+1, mb_substr($f['master'],0,24), $f['percentage'], $need, $consumedQty,
        $isBooked ? 'TRUE' : '-', $isBooked ? 'SUDAH DIBOOKING' : 'BELUM',
        implode('; ', array_map(fn($r) => $r['batch_number'].' = '.$r['qty_number'].'gr', $consumed)));
}