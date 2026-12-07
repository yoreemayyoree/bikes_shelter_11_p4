<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cekLogin() {
    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit;
    }
}

function wajibPetugas() {
    cekLogin();
    if ($_SESSION['role'] !== 'petugas') {
        echo "<script>alert('Akses ditolak! Halaman ini khusus Petugas/Admin.'); window.location='dashboard.php';</script>";
        exit;
    }
}

function isPetugas() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'petugas';
}

// Helper untuk membuat ID CHAR(6) otomatis (contoh: SPD004)
function generateId($pdo, $table, $col, $prefix) {
    $stmt = $pdo->query("SELECT $col FROM $table ORDER BY $col DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    if (!$last) {
        return $prefix . "001";
    }
    $num = (int) substr($last, strlen($prefix));
    return $prefix . str_pad($num + 1, 6 - strlen($prefix), "0", STR_PAD_LEFT);
}
?>