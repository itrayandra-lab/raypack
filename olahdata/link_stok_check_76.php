<?php
/**
 * LINK STOK MANUAL KE RESERVE — Material Check #76
 *
 * Prinsip : halaman show menghitung status dari t_stock_reserve
 *           (status='Consumed' AND ppic_material_check_id=76), bukan dari movement.
 *
 * Fix     : buat reserve 'Consumed' utk ingredient yang diturunkan MANUAL
 *           (VEGAROL, REGREASE, OMC, SP POLAWAX, LICORICE), lalu LINK ke
 *           movement manual (isi movement.stock_reserve_id), persis seperti
 *           penurunan non-manual (contoh reserve #2293 -> movement #4408).
 *
 * Qty reserve = kebutuhan check 76 per ingredient (ratio x qty fisik per batch),
 *              supaya tampil "SUDAH DIBOOKING" + "Telah diturunkan" + total turun = kebutuhan.
 *
 * Idempotent: skip bila ingredient sudah punya reserve Consumed utk check 76.
 */

require 'koneksi.php';
$db = koneksi();

$CHECK_ID = 76;
$BATCH = '0926 025';
$PO_NUMBER = '114/PO-FG/MYK-IMB/VIII/2026';
$PRODUCT_ID = 290;
$REFERENSI_PRODUK = 'Daylight Glow Sunscreen';
$REQUESTER_ID = 41;
$KETERANGAN = 'Booking dari PPIC untuk Inerme Beaute Daylight Glow Sunscreen';
$UOM_ID = 3;

// Kebutuhan check & split ratio
$c = $db->query("SELECT c.total_produksi, c.formula_id, p.total_production AS prod_total
  FROM t_ppic_material_check c
  JOIN t_production_po_items ppi ON ppi.check_id = c.id
  JOIN t_production p ON p.id = ppi.production_id
  WHERE c.id = $CHECK_ID")->fetch();
$checkTotal = (float) $c['total_produksi'];
$prodTotal = (float) $c['prod_total'];
$ratio = $prodTotal > 0 ? $checkTotal / $prodTotal : 1;
echo "Check #$CHECK_ID total_produksi=$checkTotal, production_total=$prodTotal, ratio=" . round($ratio, 4) . "\n\n";

// Kebutuhan per ingredient = percentage x total_produksi (akurat dari formula)
$formulaNeed = [];
$fdRows = $db->query("SELECT ingredient_master_id, percentage FROM t_formula_detail WHERE formula_id = {$c['formula_id']}")->fetchAll();
foreach ($fdRows as $f) {
    $formulaNeed[(int) $f['ingredient_master_id']] = round((float) $f['percentage'] / 100 * $checkTotal, 3);
}

// Movement manual (Keluar, ref batch, blm punya reserve) -> per ingredient
$moves = $db->query("SELECT m.id, m.stock_id, m.converted_qty, it.ingredient_master_id AS mid
  FROM t_stock_movement m
  JOIN t_stock s ON s.id = m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
  WHERE m.movement_type='Keluar' AND DATE(m.transaction_date)='2026-09-15'
    AND m.reference_no = '$BATCH' AND m.stock_reserve_id IS NULL
  ORDER BY m.id")->fetchAll();

$movesByMaster = [];
foreach ($moves as $m) {
    if (!$m['mid']) continue;
    $movesByMaster[(int) $m['mid']][] = $m;
}

if (!$movesByMaster) {
    fwrite(STDERR, "Tidak ada movement manual (ref $BATCH, stock_reserve_id NULL) yg ditemukan.\n");
    exit(1);
}

$db->beginTransaction();
$created = [];

foreach ($movesByMaster as $mid => $rows) {
    $need = $formulaNeed[$mid] ?? null;
    if (!$need || $need <= 0) {
        echo "  SKIP master=$mid: kebutuhan tidak ditemukan.\n";
        continue;
    }

    // Cek sudah ada reserve Consumed check 76 utk ingredient ini?
    $exists = $db->query("SELECT COUNT(*) FROM t_stock_reserve r
      JOIN t_stock s ON s.id = r.stock_id
      JOIN m_ingredients_technical it ON it.id = s.item_id
      WHERE r.ppic_material_check_id=$CHECK_ID AND r.status='Consumed'
        AND it.ingredient_master_id=$mid")->fetchColumn();
    if ($exists > 0) {
        echo "  SKIP master=$mid: sudah ada reserve Consumed utk check 76.\n";
        continue;
    }

    $manualTotal = array_sum(array_column($rows, 'converted_qty'));
    $allocated = 0.0;
    $reserveIds = [];
    foreach ($rows as $i => $r) {
        $qty = ($i === count($rows) - 1)
            ? round($need - $allocated, 3)
            : round($r['converted_qty'] / $manualTotal * $need, 3);
        $allocated += $qty;
        if ($qty <= 0) continue;

        $stmt = $db->prepare("INSERT INTO t_stock_reserve
          (stock_id, qty_number, original_uom_id, converted_uom_id, original_qty, converted_qty,
           requester_id, status, reference_no, referensi_product, product_id, ppic_material_check_id,
           keterangan, created_at, updated_at)
          VALUES (?, ?, ?, ?, ?, ?, ?, 'Consumed', ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([
            $r['stock_id'], $qty, $UOM_ID, $UOM_ID, $qty, $qty,
            $REQUESTER_ID, $PO_NUMBER, $REFERENSI_PRODUK, $PRODUCT_ID, $CHECK_ID, $KETERANGAN,
        ]);
        $rid = (int) $db->lastInsertId();
        $reserveIds[] = $rid;

        $db->prepare("UPDATE t_stock_movement SET stock_reserve_id = ? WHERE id = ?")->execute([$rid, $r['id']]);
        printf("  reserve#%-6s stock=%-5s qty=%-10s (total %s) => linked ke mov#%s\n",
            $rid, $r['stock_id'], $qty, round($need, 3), $r['id']);
    }

    if ($reserveIds) $created[$mid] = $reserveIds;
}

$db->commit();

echo "\n=== SELESAI ===\n";
echo "Langkah: reserve Consumed dibuat + movement di-link (stock_reserve_id). Stok TIDAK diubah (fisik sudah keluar).\n";
echo "Cek jumlah reserve yg dibuat: " . count($created) . " ingredient.\n";