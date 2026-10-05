<?php
require 'koneksi.php';
$db = koneksi();
$stmt = $db->query('SHOW TABLES');
$tables = $stmt->fetchAll();
echo "Total tabel: " . count($tables) . PHP_EOL;
foreach ($tables as $row) {
    echo implode(' | ', $row) . PHP_EOL;
}