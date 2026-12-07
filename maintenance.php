<?php
require_once 'config/database.php';
require_once 'includes/header.php';
wajibPetugas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        $id = generateId($pdo, 'maintenance', 'id_maintenance', 'MNT');
        $pdo->prepare("INSERT INTO maintenance (id_maintenance, id_sepeda, id_petugas, jenis_maintenance, status_maintenance) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id, $_POST['id_sepeda'], $_SESSION['id_profil'], $_POST['jenis'], $_POST['status']]);
        if ($_POST['status'] !== 'Selesai') {
            $pdo->prepare("UPDATE sepeda SET status_sepeda = 'Maintenance' WHERE id_sepeda = ?")->execute([$_POST['id_sepeda']]);
        }
    } elseif ($aksi === 'status') {
        $pdo->prepare("UPDATE maintenance SET status_maintenance = ? WHERE id_maintenance = ?")
            ->execute([$_POST['status'], $_POST['id_maintenance']]);
        if ($_POST['status'] === 'Selesai') {
            $pdo->prepare("UPDATE sepeda SET status_sepeda = 'Tersedia' WHERE id_sepeda = ?")->execute([$_POST['id_sepeda']]);
        }
    } elseif ($aksi === 'hapus') {
        $pdo->prepare("DELETE FROM maintenance WHERE id_maintenance = ?")->execute([$_POST['id_maintenance']]);
    }
}

$sepedaList = $pdo->query("SELECT * FROM sepeda")->fetchAll();
$list = $pdo->query("SELECT m.*, pt.nama_petugas FROM maintenance m JOIN petugas pt ON m.id_petugas = pt.id_petugas ORDER BY m.id_maintenance DESC")->fetchAll();
?>

<h3>Manajemen Maintenance Sepeda</h3>

<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-3">
            <select name="id_sepeda" class="form-select" required>
                <?php foreach ($sepedaList as $s): ?>
                    <option value="<?= $s['id_sepeda'] ?>"><?= $s['id_sepeda'] ?> (<?= $s['status_sepeda'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><input type="text" name="jenis" class="form-control" placeholder="Jenis Perawatan (misal: Ganti Ban)" required></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="Dijadwalkan">Dijadwalkan</option>
                <option value="Dalam Proses">Dalam Proses</option>
                <option value="Selesai">Selesai</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Simpan</button></div>
    </form>
</div>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID</th><th>Sepeda</th><th>Petugas</th><th>Jenis Perawatan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php foreach ($list as $r): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="id_maintenance" value="<?= $r['id_maintenance'] ?>">
                <input type="hidden" name="id_sepeda" value="<?= $r['id_sepeda'] ?>">
                <td><?= $r['id_maintenance'] ?></td>
                <td><?= $r['id_sepeda'] ?></td>
                <td><?= $r['nama_petugas'] ?></td>
                <td><?= $r['jenis_maintenance'] ?></td>
                <td><?= $r['tgl_maintenance'] ?></td>
                <td>
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach (['Dijadwalkan','Dalam Proses','Selesai'] as $st): ?>
                            <option value="<?= $st ?>" <?= $st==$r['status_maintenance']?'selected':'' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="d-flex gap-1">
                    <button type="submit" name="aksi" value="status" class="btn btn-warning btn-sm">Update</button>
                    <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</button>
                </td>
            </form>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>