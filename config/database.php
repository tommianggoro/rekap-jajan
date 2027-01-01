<?php
// config/database.php

$host = getenv('MYSQLHOST') ?: ($_ENV['MYSQLHOST'] ?? null);
$db   = getenv('MYSQLDATABASE') ?: ($_ENV['MYSQLDATABASE'] ?? null);
$user = getenv('MYSQLUSER') ?: ($_ENV['MYSQLUSER'] ?? null);
$pass = getenv('MYSQLPASSWORD') ?: ($_ENV['MYSQLPASSWORD'] ?? null);
$port = getenv('MYSQLPORT') ?: ($_ENV['MYSQLPORT'] ?? '4000');
$ca   = getenv('MYSQL_SSL_CA') ?: ($_ENV['MYSQL_SSL_CA'] ?? null);

if (!$host) {
    error_log("DATABASE ERROR: Variable MYSQLHOST tidak ditemukan di Environment Variables.");
    exit("Gagal koneksi: Konfigurasi host kosong.");
}

// Opsional: jika kamu menyimpan isi CA cert TiDB Cloud di env MYSQL_SSL_CA_PEM,
// tulis ke /tmp agar bisa dipakai oleh PDO::MYSQL_ATTR_SSL_CA.
$caPem = getenv('MYSQL_SSL_CA_PEM') ?: ($_ENV['MYSQL_SSL_CA_PEM'] ?? null);
if (!$ca && $caPem) {
    $tmpCaPath = '/tmp/tidb-ca.pem';
    if (!file_exists($tmpCaPath)) {
        file_put_contents($tmpCaPath, $caPem);
    }
    $ca = $tmpCaPath;
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_TIMEOUT => 5,
];

if (extension_loaded('pdo_mysql')) {
    if ($ca && file_exists($ca)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    } elseif (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        // Fallback cepat untuk serverless jika belum pasang CA bundle khusus
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log("DATABASE ERROR: " . $e->getMessage());
    exit("Gagal koneksi database: " . $e->getMessage());
}