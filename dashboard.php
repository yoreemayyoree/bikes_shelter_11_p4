<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$total_sepeda = $pdo->query("SELECT COUNT(*) FROM sepeda")->fetchColumn();
$sepeda_tersedia = $pdo->query("SELECT COUNT(*) FROM sepeda WHERE status_sepeda = 'Tersedia'")->fetchColumn();
$sepeda_dipinjam = $pdo->query("SELECT COUNT(*) FROM sepeda WHERE status_sepeda = 'Dipinjam'")->fetchColumn();
$peminjaman_aktif = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status_peminjaman = 'Aktif'")->fetchColumn();
$jumlah_antrean = $pdo->query("SELECT COUNT(*) FROM antrean WHERE status_antrean IN ('Menunggu', 'Diproses')")->fetchColumn();
?>

<h3 class="mb-4">Dashboard Bikes Shelter</h3>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-primary shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Total Sepeda</h6>
                <h2 class="text-primary"><?= $total_sepeda ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-success shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Sepeda Tersedia</h6>
                <h2 class="text-success"><?= $sepeda_tersedia ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-warning shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Sepeda Dipinjam</h6>
                <h2 class="text-warning"><?= $sepeda_dipinjam ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-info shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Peminjaman Aktif</h6>
                <h2 class="text-info"><?= $peminjaman_aktif ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-danger shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Antrean Aktif (Menunggu / Diproses)</h6>
                <h2 class="text-danger"><?= $jumlah_antrean ?></h2>
            </div>
        </div>
    </div>
</div>
//hehe
<?php require_once 'includes/footer.php'; ?>
