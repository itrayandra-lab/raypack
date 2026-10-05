<?php
require 'koneksi.php';
$db = koneksi();

echo "=== TEMUKAN SEMUA CHECK DENGAN MOVEMENT MANUAL BELUM SYNC ===\n\n";

// Ambil semua production + batch + check yang terhubung
$prods = $db->query("SELECT p.id prod_id, p.production_no, p.total_production, p.formula_id,
    ppi.check_id, ppi.po_item_id, pi.batch_no, c.total_produksi, c.po_id
  FROM t_production_po_items ppi
  JOIN t_production p ON p.id=ppi.production_id
  LEFT JOIN t_production_items pi ON pi.production_id=p.id
  LEFT JOIN t_ppic_material_check c ON c.id=ppi.check_id
  ORDER BY ppi.check_id, pi.id")->fetchAll();

$checkByBatch = []; // batch_no -> list of check rows
foreach ($prods as $p) {
    if (!$p['batch_no'] || !$p['check_id']) continue;
    $checkByBatch[$p['batch_no']][] = $p;
}

// Cari movement manual (Keluar, stock_reserve_id NULL) per batch
$batchRefs = array_map(function ($b) { return "'" . addslashes($b) . "'"; }, array_keys($checkByBatch));
$inBatch = implode(',', $batchRefs);

if (!$batchRefs) { die("Tidak ada batch.\n"); }

$moves = $db->query("SELECT m.id, m.reference_no, m.stock_id, m.converted_qty, m.converted_uom_id,
      m.transaction_date, s.batch_number, it.ingredient_master_id AS mid
    FROM t_stock_movement m
    JOIN t_stock s ON s.id=m.stock_id
    LEFT JOIN m_ingredients_technical it ON it.id=s.item_id
    WHERE m.movement_type='Keluar'
      AND m.reference_no IN ($inBatch)
      AND m.stock_reserve_id IS NULL
      AND it.ingredient_master_id IS NOT NULL
    ORDER BY m.reference_no, m.id")->fetchAll();

// Group by batch
$movByBatch = [];
foreach ($moves as $m) $movByBatch[$m['reference_no']][] = $m;

echo "Movement manual ditemukan: " . count($moves) . "\n\n";

foreach ($checkByBatch as $batch => $checks) {
    $mv = $movByBatch[$batch] ?? [];
    if (!$mv) continue;

    foreach ($checks as $ck) {
        echo "CHECK #" . $ck['check_id']
            . " | batch='" . $batch . "'"
            . " | prod=" . $ck['prod_id']
            . " | total_produksi=" . $ck['total_produksi']
            . " | prod_total=" . $ck['total_production']
            . " | formula=" . $ck['formula_id']
            . "\n";
        echo "    Movement manual (tanpa reserve):\n";
        foreach ($mv as $m) {
            printf("      #%-6s %-10s stock=%-5s %-22s qty=%-10s uom=%-3s mid=%s\n",
                $m['id'], $m['transaction_date'], $m['stock_id'],
                mb_substr($m['batch_number']??'-', 0, 20), $m['converted_qty'],
                $m['converted_uom_id'], $m['mid']);
        }
    }
}