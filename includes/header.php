<?php require_once __DIR__ . '/auth.php'; cekLogin(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bikes Shelter System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #253C8E; color: white; }
        .sidebar a { color: #cbd5e1; text-decoration: none; display: block; padding: 10px 15px; border-radius: 6px; margin-bottom: 4px; transition: all 0.2s ease; }
        .sidebar a:hover, .sidebar a.active { background-color: #1e293b; color: white; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar p-3">
            <h5 class="text-white fw-bold mb-1">🚲 Bikes Shelter</h5>
            <small class="text-info d-block mb-3">
                <?= htmlspecialchars($_SESSION['nama']) ?> (<?= strtoupper($_SESSION['role']) ?>)
            </small>
            <hr class="border-secondary">
            <?php $page = basename($_SERVER['PHP_SELF']); ?>
            <a href="dashboard.php" class="<?= $page=='dashboard.php'?'active':'' ?>">Dashboard</a>
            <?php if (isPetugas()): ?>
                <a href="peminjam.php" class="<?= $page=='peminjam.php'?'active':'' ?>">Data Peminjam</a>
            <?php endif; ?>
            <a href="sepeda.php" class="<?= $page=='sepeda.php'?'active':'' ?>">Data Sepeda</a>
            <a href="antrean.php" class="<?= $page=='antrean.php'?'active':'' ?>">Antrean Sepeda</a>
            <a href="peminjaman.php" class="<?= $page=='peminjaman.php'?'active':'' ?>">Peminjaman</a>
            <a href="perpanjangan.php" class="<?= $page=='perpanjangan.php'?'active':'' ?>">Perpanjangan</a>
            <a href="pengembalian.php" class="<?= $page=='pengembalian.php'?'active':'' ?>">Pengembalian</a>
            <?php if (isPetugas()): ?>
                <a href="maintenance.php" class="<?= $page=='maintenance.php'?'active':'' ?>">Maintenance</a>
                 <a href="admin.php" class="<?= $page=='admin.php'?'active':'' ?>">Tambah Admin</a>
            <?php endif; ?>
            <a href="pencarian.php" class="<?= $page=='pencarian.php'?'active':'' ?>">Pencarian Data</a>
            <hr class="border-secondary">
            <a href="logout.php" class="text-danger fw-bold">Keluar (Logout)</a>
        </nav>
        <main class="col-md-10 ms-sm-auto px-md-4 py-4">
