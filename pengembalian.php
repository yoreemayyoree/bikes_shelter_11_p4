<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isPetugas()) {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        try {
            $pdo->beginTransaction();
            $id = generateId($pdo, 'pengembalian', 'id_pengembalian', 'KMB');
            $kondisi = $_POST['kondisi'];
            $id_pinjam = $_POST['id_peminjaman'];

            $pdo->prepare("INSERT INTO pengembalian (id_pengembalian, id_peminjaman, kondisi_kembali) VALUES (?, ?, ?)")
                ->execute([$id, $id_pinjam, $kondisi]);

            $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Selesai' WHERE id_peminjaman = ?")
                ->execute([$id_pinjam]);

            $status_sepeda = ($kondisi === 'Baik') ? 'Tersedia' : (($kondisi === 'Perlu Perawatan') ? 'Maintenance' : 'Rusak');
            $pdo->prepare("UPDATE sepeda SET status_sepeda = ? WHERE id_sepeda = (SELECT id_sepeda FROM peminjaman WHERE id_peminjaman = ?)")
                ->execute([$status_sepeda, $id_pinjam]);

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } elseif ($aksi === 'edit') {
        $pdo->prepare("UPDATE pengembalian SET kondisi_kembali = ? WHERE id_pengembalian = ?")
            ->execute([$_POST['kondisi'], $_POST['id_pengembalian']]);
    } elseif ($aksi === 'hapus') {
        $pdo->prepare("DELETE FROM pengembalian WHERE id_pengembalian = ?")->execute([$_POST['id_pengembalian']]);
    }
}

$aktifList = $pdo->query("SELECT pm.id_peminjaman, p.nama_peminjam, pm.id_sepeda FROM peminjaman pm JOIN peminjam p ON pm.id_peminjam = p.id_peminjam WHERE pm.status_peminjaman IN ('Aktif','Terlambat')")->fetchAll();

$sql = "SELECT kb.*, pm.id_sepeda, p.nama_peminjam FROM pengembalian kb
        JOIN peminjaman pm ON kb.id_peminjaman = pm.id_peminjaman
        JOIN peminjam p ON pm.id_peminjam = p.id_peminjam WHERE 1=1";
if (!isPetugas()) {
    $sql .= " AND pm.id_peminjam = " . $pdo->quote($_SESSION['id_profil']);
}
$list = $pdo->query($sql . " ORDER BY kb.id_pengembalian DESC")->fetchAll();
?>

<h3>Pengembalian Sepeda</h3>

<?php if (isPetugas()): ?>
<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-5">
            <select name="id_peminjaman" class="form-select" required>
                <option value="">-- Pilih Peminjaman Aktif --</option>
                <?php foreach ($aktifList as $a): ?>
                    <option value="<?= $a['id_peminjaman'] ?>"><?= $a['id_peminjaman'] ?> - <?= $a['nama_peminjam'] ?> (<?= $a['id_sepeda'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <select name="kondisi" class="form-select">
                <option value="Baik">Baik</option>
                <option value="Perlu Perawatan">Perlu Perawatan</option>
                <option value="Rusak">Rusak</option>
            </select>
        </div>
        <div class="col-md-3"><button type="submit" class="btn btn-success w-100">Catat Pengembalian</button></div>
    </form>
</div>
<?php endif; ?>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID Kembali</th><th>ID Pinjam</th><th>Peminjam</th><th>Sepeda</th><th>Tgl Kembali</th><th>Kondisi</th><?php if (isPetugas()): ?><th>Aksi</th><?php endif; ?></tr>
    </thead>
    <tbody>
        <?php foreach ($list as $r): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="id_pengembalian" value="<?= $r['id_pengembalian'] ?>">
                <td><?= $r['id_pengembalian'] ?></td>
                <td><?= $r['id_peminjaman'] ?></td>
                <td><?= $r['nama_peminjam'] ?></td>
                <td><?= $r['id_sepeda'] ?></td>
                <td><?= $r['tgl_pengembalian'] ?></td>
                <td>
                    <?php if (isPetugas()): ?>
                        <select name="kondisi" class="form-select form-select-sm">
                            <?php foreach (['Baik','Perlu Perawatan','Rusak'] as $k): ?>
                                <option value="<?= $k ?>" <?= $k==$r['kondisi_kembali']?'selected':'' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <?= $r['kondisi_kembali'] ?>
                    <?php endif; ?>
                </td>
                <?php if (isPetugas()): ?>
                <td class="d-flex gap-1">
                    <button type="submit" name="aksi" value="edit" class="btn btn-warning btn-sm">Ubah</button>
                    <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</button>
                </td>
                <?php endif; ?>
            </form>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>