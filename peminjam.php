<?php
require_once 'config/database.php';
require_once 'includes/header.php';
wajibPetugas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        $id = generateId($pdo, 'peminjam', 'id_peminjam', 'PMJ');
        $stmt = $pdo->prepare("INSERT INTO peminjam (id_peminjam, ktm_peminjam, nama_peminjam, kontak_peminjam) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['ktm'], $_POST['nama'], $_POST['kontak']]);
    } elseif ($aksi === 'edit') {
        $stmt = $pdo->prepare("UPDATE peminjam SET ktm_peminjam=?, nama_peminjam=?, kontak_peminjam=? WHERE id_peminjam=?");
        $stmt->execute([$_POST['ktm'], $_POST['nama'], $_POST['kontak'], $_POST['id_peminjam']]);
    } elseif ($aksi === 'hapus') {
        try {
            $stmt = $pdo->prepare("DELETE FROM peminjam WHERE id_peminjam=?");
            $stmt->execute([$_POST['id_peminjam']]);
        } catch (Exception $e) {
            echo "<div class='alert alert-danger'>Tidak dapat dihapus karena terhubung dengan riwayat transaksi.</div>";
        }
    }
}

$cari = $_GET['cari'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM peminjam WHERE nama_peminjam ILIKE ? OR ktm_peminjam ILIKE ? ORDER BY id_peminjam");
$stmt->execute(["%$cari%", "%$cari%"]);
$data = $stmt->fetchAll();
?>

<h3>Manajemen Data Peminjam (Mahasiswa)</h3>

<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-3"><input type="text" name="ktm" class="form-control" placeholder="KTM (9-15 digit)" required></div>
        <div class="col-md-4"><input type="text" name="nama" class="form-control" placeholder="Nama Mahasiswa" required></div>
        <div class="col-md-3"><input type="text" name="kontak" class="form-control" placeholder="No HP" required></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Tambah</button></div>
    </form>
</div>

<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="cari" class="form-control w-50" placeholder="Cari Nama atau KTM..." value="<?= htmlspecialchars($cari) ?>">
    <button type="submit" class="btn btn-secondary">Cari</button>
</form>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID</th><th>KTM</th><th>Nama Peminjam</th><th>Kontak</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php foreach ($data as $r): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="id_peminjam" value="<?= $r['id_peminjam'] ?>">
                <td><?= $r['id_peminjam'] ?></td>
                <td><input type="text" name="ktm" value="<?= htmlspecialchars($r['ktm_peminjam']) ?>" class="form-control form-control-sm"></td>
                <td><input type="text" name="nama" value="<?= htmlspecialchars($r['nama_peminjam']) ?>" class="form-control form-control-sm"></td>
                <td><input type="text" name="kontak" value="<?= htmlspecialchars($r['kontak_peminjam']) ?>" class="form-control form-control-sm"></td>
                <td class="d-flex gap-1">
                    <button type="submit" name="aksi" value="edit" class="btn btn-warning btn-sm">Simpan</button>
                    <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Hapus peminjam ini?')">Hapus</button>
                </td>
            </form>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>