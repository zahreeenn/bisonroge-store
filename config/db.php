<?php
$database_url = getenv('DATABASE_URL');

if ($database_url) {
    // Parsing koneksi otomatis dari Railway PostgreSQL
    $dbopts = parse_url($database_url);
    $host = $dbopts["host"];
    $port = $dbopts["port"] ?? "5432";
    $db   = ltrim($dbopts["path"], '/');
    $user = $dbopts["user"];
    $pass = $dbopts["pass"];
} else {
    // Konfigurasi lokal (XAMPP / PostgreSQL lokalmu)
    $host = "localhost";
    $port = "5432";
    $db   = "bisonroge";
    $user = "postgres";  
    $pass = "passwords"; 
}

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>