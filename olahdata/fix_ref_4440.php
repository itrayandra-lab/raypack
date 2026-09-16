<?php
require __DIR__ . '/koneksi.php';
$db = koneksi();
$stmt = $db->prepare("UPDATE t_stock_movement SET reference_no = :ref WHERE id = :id");
$stmt->execute(['ref' => '0926 025', 'id' => 4440]);
echo "Movement 4440 ref updated: {$stmt->rowCount()} row(s).\n";
$row = $db->query("SELECT id, reference_no, notes FROM t_stock_movement WHERE id = 4440")->fetch();
printf("  id=%s ref='%s' notes=%s\n", $row['id'], $row['reference_no'], $row['notes'] ? 'TERISI' : 'KOSONG');