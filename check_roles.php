<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=erp_013;charset=utf8', 'root', '');
$roles = $pdo->query('SELECT name FROM roles ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
foreach ($roles as $r) echo $r . "\n";
