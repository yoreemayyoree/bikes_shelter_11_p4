<?php
$host = "localhost";
$port = "5432";
$dbname = "bikes_shelter";
$user = "postgres";
$password = "makansiang"; 

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    // Set default schema ke shelter
    $pdo->exec("SET search_path TO shelter, public");
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>