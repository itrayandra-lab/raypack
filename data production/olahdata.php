<?php
$host = '127.0.0.1';
$port = 3306;
$dbname = 'erp_033';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "Koneksi berhasil\n";
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage() . "\n");
}
