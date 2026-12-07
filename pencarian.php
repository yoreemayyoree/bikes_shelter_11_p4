<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$kategori = $_GET['kategori'] ?? 'peminjaman';
$keyword  = $_GET['keyword'] ?? '';
$status   = $_GET['status'] ?? '';
$tanggal  = $_GET['tanggal'] ?? '';
$hasil    = [];

if ($kategori === 'peminjam') {
    $stmt = $pdo->prepare("SELECT * FROM peminjam WHERE nama_peminjam ILIKE ? OR ktm_peminjam ILIKE ?");
    $stmt->execute(["%$keyword%", "%$keyword%"]);
    $hasil = $stmt->fetchAll();
} elseif ($kategori === 'sepeda') {
    $sql = "SELECT s.*, j.nama_jenis_sepeda FROM sepeda s JOIN jenis_sepeda j ON s.id_jenis_sepeda = j.id_jenis_sepeda WHERE (s.id_sepeda ILIKE ? OR j.nama_jenis_sepeda ILIKE ?)";
    $params = ["%$keyword%", "%$keyword%"];
    if ($status) { $sql .= " AND s.status_sepeda = ?"; $params[] = $status; }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $hasil = $stmt->fetchAll();
} elseif ($kategori === 'peminjaman') {
    $sql = "SELECT pm.*, p.nama_peminjam FROM peminjaman pm JOIN peminjam p ON pm.id_peminjam = p.id_peminjam WHERE (p.nama_peminjam ILIKE ? OR pm.id_peminjaman ILIKE ? OR pm.id_sepeda ILIKE ?)";
    $params = ["%$keyword%", "%$keyword%", "%$keyword%"];
    if (!isPetugas()) { $sql .= " AND pm.id_peminjam = ?"; $params[] = $_SESSION['id_profil']; }
    if ($status) { $sql .= " AND pm.status_peminjaman = ?"; $params[] = $status; }
    if ($tanggal) { $sql .= " AND pm.tgl_pinjam = ?"; $params[] = $tanggal; }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $hasil = $stmt->fetchAll();
} elseif ($kategori === 'pengembalian') {
    $sql = "SELECT kb.*, pm.id_sepeda, p.nama_peminjam FROM pengembalian kb JOIN peminjaman pm ON kb.id_peminjaman = pm.id_peminjaman JOIN peminjam p ON pm.id_peminjam = p.id_peminjam WHERE (p.nama_peminjam ILIKE ? OR kb.id_pengembalian ILIKE ?)";
    $params = ["%$keyword%", "%$keyword%"];
    if (!isPetugas()) { $sql .= " AND pm.id_peminjam = ?"; $params[] = $_SESSION['id_profil']; }
    if ($status) { $sql .= " AND kb.kondisi_kembali = ?"; $params[] = $status; }
    if ($tanggal) { $sql .= " AND kb.tgl_pengembalian = ?"; $params[] = $tanggal; }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $hasil = $stmt->fetchAll();
}
?>

<h3>Pencarian & Filter Data Terpadu</h3>

<div class="card p-3 mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-2">
            <label class="small">Kategori Data</label>
            <select name="kategori" class="form-select">
                <?php if (isPetugas()): ?><option value="peminjam" <?= $kategori=='peminjam'?'selected':'' ?>>Data Peminjam</option><?php endif; ?>
                <option value="sepeda" <?= $kategori=='sepeda'?'selected':'' ?>>Data Sepeda</option>
                <option value="peminjaman" <?= $kategori=='peminjaman'?'selected':'' ?>>Transaksi Peminjaman</option>
                <option value="pengembalian" <?= $kategori=='pengembalian'?'selected':'' ?>>Data Pengembalian</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="small">Kata Kunci (Nama/ID)</label>
            <input type="text" name="keyword" class="form-control" value="<?= htmlspecialchars($keyword) ?>" placeholder="Ketik kata kunci...">
        </div>
        <div class="col-md-3">
            <label class="small">Filter Status / Kondisi</label>
            <input type="text" name="status" class="form-control" value="<?= htmlspecialchars($status) ?>" placeholder="Contoh: Tersedia, Aktif, Baik">
        </div>
        <div class="col-md-2">
            <label class="small">Filter Tanggal</label>
            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Cari Data</button>
        </div>
    </form>
</div>

<?php if ($hasil): ?>
<div class="table-responsive">
    <table class="table table-bordered bg-white">
        <thead class="table-dark">
            <tr>
                <?php foreach (array_keys($hasil[0]) as $col): ?>
                    <th><?= htmlspecialchars($col) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($hasil as $row): ?>
            <tr>
                <?php foreach ($row as $val): ?>
                    <td><?= htmlspecialchars((string)$val) ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="alert alert-info">Tidak ada data ditemukan untuk filter tersebut.</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>