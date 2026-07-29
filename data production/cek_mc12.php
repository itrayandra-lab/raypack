<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=erp_033;charset=utf8mb4', 'root', '', [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$checkId = 12;

echo "=== DETAILS dengan stock_reserve_id ===\n";
$stmt = $pdo->prepare("SELECT id, ingredient_master_id, qty_kebutuhan, status_ketersediaan, stock_reserve_id FROM t_ppic_material_check_detail WHERE check_id = ? AND stock_reserve_id IS NOT NULL");
$stmt->execute([$checkId]);
$details = $stmt->fetchAll();
echo "Total detail booking: " . count($details) . "\n";

$reserveIds = array_column($details, 'stock_reserve_id');
echo "Reserve IDs: " . implode(', ', $reserveIds) . "\n\n";

echo "=== STOCK RESERVE ===\n";
$placeholders = implode(',', array_fill(0, count($reserveIds), '?'));
$stmt = $pdo->prepare("SELECT * FROM t_stock_reserve WHERE id IN ($placeholders) ORDER BY id");
$stmt->execute($reserveIds);
$reserves = $stmt->fetchAll();
echo "Kolom: " . implode(', ', array_keys($reserves[0])) . "\n";
foreach ($reserves as $r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}

$stockIds = array_column($reserves, 'stock_id');
echo "\nStock IDs: " . implode(', ', $stockIds) . "\n";

echo "\n=== STOCK BATCH ===\n";
$columns = $pdo->query("SHOW COLUMNS FROM t_stock")->fetchAll(PDO::FETCH_COLUMN);
echo "Kolom t_stock: " . implode(', ', $columns) . "\n\n";

$placeholders = implode(',', array_fill(0, count($stockIds), '?'));
$stmt = $pdo->prepare("SELECT * FROM t_stock WHERE id IN ($placeholders) ORDER BY id");
$stmt->execute($stockIds);
$stocks = $stmt->fetchAll();
foreach ($stocks as $s) {
    echo json_encode($s, JSON_UNESCAPED_UNICODE) . "\n";
}
