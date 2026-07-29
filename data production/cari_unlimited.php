<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=erp_033;charset=utf8mb4', 'root', '', [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$codes = ['BB260002', 'BB260041', 'BB260042', 'BB260043', 'BB260044', 'BB260045'];

echo "=== Sebelum update ===\n";
$stmt = $pdo->prepare("SELECT id, ingredient_code, ingredient_name, is_unlimited FROM m_ingredients_technical WHERE ingredient_code IN (" . implode(',', array_fill(0, count($codes), '?')) . ")");
$stmt->execute($codes);
$rows = $stmt->fetchAll();
foreach ($rows as $r) {
    echo "{$r['id']} | {$r['ingredient_code']} | {$r['ingredient_name']} | is_unlimited={$r['is_unlimited']}\n";
}

$stmt = $pdo->prepare("UPDATE m_ingredients_technical SET is_unlimited = 1 WHERE ingredient_code IN (" . implode(',', array_fill(0, count($codes), '?')) . ")");
$stmt->execute($codes);
echo "\nUpdated: {$stmt->rowCount()} baris\n";

echo "\n=== Sesudah update ===\n";
$stmt = $pdo->prepare("SELECT id, ingredient_code, ingredient_name, is_unlimited FROM m_ingredients_technical WHERE ingredient_code IN (" . implode(',', array_fill(0, count($codes), '?')) . ")");
$stmt->execute($codes);
$rows = $stmt->fetchAll();
foreach ($rows as $r) {
    echo "{$r['id']} | {$r['ingredient_code']} | {$r['ingredient_name']} | is_unlimited={$r['is_unlimited']}\n";
}
