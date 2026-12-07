<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isPetugas()) {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        $id = generateId($pdo, 'sepeda', 'id_sepeda', 'SPD');
        $stmt = $pdo->prepare("INSERT INTO sepeda (id_sepeda, id_jenis_sepeda, status_sepeda) VALUES (?, ?, ?)");
        $stmt->execute([$id, $_POST['id_jenis'], $_POST['status']]);
    } elseif ($aksi === 'edit') {
        $stmt = $pdo->prepare("UPDATE sepeda SET id_jenis_sepeda=?, status_sepeda=? WHERE id_sepeda=?");
        $stmt->execute([$_POST['id_jenis'], $_POST['status'], $_POST['id_sepeda']]);
    } elseif ($aksi === 'hapus') {
        $stmt = $pdo->prepare("DELETE FROM sepeda WHERE id_sepeda=?");
        $stmt->execute([$_POST['id_sepeda']]);
    }
}

$jenisList = $pdo->query("SELECT * FROM jenis_sepeda")->fetchAll();
$cari = $_GET['cari'] ?? '';
$stmt = $pdo->prepare("SELECT s.*, j.nama_jenis_sepeda FROM sepeda s JOIN jenis_sepeda j ON s.id_jenis_sepeda = j.id_jenis_sepeda WHERE s.id_sepeda ILIKE ? OR j.nama_jenis_sepeda ILIKE ? ORDER BY s.id_sepeda");
$stmt->execute(["%$cari%", "%$cari%"]);
$sepedaList = $stmt->fetchAll();
?>

<h3>Data & Ketersediaan Sepeda</h3>

<?php if (isPetugas()): ?>
<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-4">
            <select name="id_jenis" class="form-select" required>
                <?php foreach ($jenisList as $j): ?>
                    <option value="<?= $j['id_jenis_sepeda'] ?>"><?= $j['nama_jenis_sepeda'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="Tersedia">Tersedia</option>
                <option value="Dipinjam">Dipinjam</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Rusak">Rusak</option>
            </select>
        </div>
        <div class="col-md-4"><button type="submit" class="btn btn-primary w-100">Tambah Sepeda</button></div>
    </form>
</div>
<?php endif; ?>

<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="cari" class="form-control w-50" placeholder="Cari ID Sepeda atau Jenis Sepeda..." value="<?= htmlspecialchars($cari) ?>">
    <button type="submit" class="btn btn-secondary">Cari</button>
</form>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID Sepeda</th><th>Jenis Sepeda</th><th>Tgl Daftar</th><th>Status</th><?php if (isPetugas()): ?><th>Aksi</th><?php endif; ?></tr>
    </thead>
    <tbody>
        <?php foreach ($sepedaList as $s): ?>
        <tr>
            <td><?= $s['id_sepeda'] ?></td>
            <td><?= $s['nama_jenis_sepeda'] ?></td>
            <td><?= $s['tgl_daftar_sepeda'] ?></td>
            <td><span class="badge bg-<?= $s['status_sepeda']=='Tersedia'?'success':($s['status_sepeda']=='Dipinjam'?'warning':'danger') ?>"><?= $s['status_sepeda'] ?></span></td>
            <?php if (isPetugas()): ?>
            <td>
                <form method="POST" class="d-flex gap-1">
                    <input type="hidden" name="id_sepeda" value="<?= $s['id_sepeda'] ?>">
                    <select name="id_jenis" class="form-select form-select-sm">
                        <?php foreach ($jenisList as $j): ?>
                            <option value="<?= $j['id_jenis_sepeda'] ?>" <?= $j['id_jenis_sepeda']==$s['id_jenis_sepeda']?'selected':'' ?>><?= $j['nama_jenis_sepeda'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach (['Tersedia','Dipinjam','Maintenance','Rusak'] as $st): ?>
                            <option value="<?= $st ?>" <?= $st==$s['status_sepeda']?'selected':'' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="aksi" value="edit" class="btn btn-warning btn-sm">Update</button>
                    <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>