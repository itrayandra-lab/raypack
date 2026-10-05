<?php
require 'koneksi.php';
$db = koneksi();
foreach ($db->query('SHOW COLUMNS FROM t_production') as $r) {
    echo $r['Field'], '  ', $r['Type'], "\n";
}