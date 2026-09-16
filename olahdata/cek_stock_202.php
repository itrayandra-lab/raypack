<?php
require 'koneksi.php';
$db = koneksi();

$id = 202;

echo "=== t_stock id=$id ===\n";
$cols = $db->query("DESCRIBE t_stock")->fetchAll();
$stock = $db->query("SELECT * FROM t_stock WHERE id = $id")->fetch();
if (!$stock) { echo "TIDAK DITEMUKAN\n"; exit; }

// Ambil nama kolom untuk item lookup
$itemTypeInfo = '';
$itemType = $stock['item_type'] ?? '';
$itemId = $stock['item_id'] ?? null;

echo "item_type: $itemType, item_id: " . ($itemId ?? 'NULL') . "\n";

$joinInfo = '';
if ($itemType === 'IngredientsTechnical') {
    $item = $db->query("SELECT id, ingredient_name FROM m_ingredients_technical WHERE id = " . (int)$itemId)->fetch();
    $joinInfo = $item ? $item['ingredient_name'] : '-';
} elseif ($itemType === 'BahanBaku') {
    $item = $db->query("SELECT id, name FROM m_ingredient_master WHERE id = " . (int)$itemId)->fetch();
    $joinInfo = $item ? $item['name'] : '-';
} else {
    $item = $db->query("SELECT id, ingredient_name FROM m_ingredients_technical WHERE id = " . (int)$itemId)->fetch();
    $joinInfo = $item ? $item['ingredient_name'] : '-';
}
echo "Nama Bahan: $joinInfo\n\n";

foreach ($stock as $k => $v) {
    echo str_pad($k, 30) . ": " . (is_null($v) ? 'NULL' : $v) . "\n";
}

echo "\n=== t_stock_movement (stock_id=$id) — " . count($db->query("SELECT id FROM t_stock_movement WHERE stock_id = $id")->fetchAll()) . " baris ===\n";
echo "Struktur kolom t_stock_movement:\n";
foreach ($cols = $db->query("DESCRIBE t_stock_movement")->fetchAll() as $c) {
    echo "  - " . $c['Field'] . " (" . $c['Type'] . ")\n";
}
echo "\n--- Data urut id desc ---\n";
$movements = $db->query("SELECT * FROM t_stock_movement WHERE stock_id = $id ORDER BY id DESC")->fetchAll();
foreach ($movements as $m) {
    $tanggal = $m['transaction_date'] ?? '';
    $type = $m['movement_type'] ?? '';
    $qty = $m['qty'] ?? '';
    $qtyConv = $m['converted_qty'] ?? '';
    $ref = $m['reference_no'] ?? '';
    $batch = $m['batch_number'] ?? '';
    $notes = $m['notes'] ?? '';
    $a = $m['after_qty'] ?? ($m['after_qty_available'] ?? '');
    echo "id={$m['id']} | {$tanggal} | {$type} | qty={$qty} | conv={$qtyConv} | sisa(after)=" . (is_null($a)?'NULL':$a) . " | ref={$ref} | batch={$batch} | notes=" . substr((string)$notes,0,80) . "\n";
}