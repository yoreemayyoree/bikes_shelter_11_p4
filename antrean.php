<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        $no = generateId($pdo, 'antrean', 'no_antrean', 'ANT');
        $id_peminjam = isPetugas() ? $_POST['id_peminjam'] : $_SESSION['id_profil'];
        $id_sepeda = !empty($_POST['id_sepeda']) ? $_POST['id_sepeda'] : null;
        $stmt = $pdo->prepare("INSERT INTO antrean (no_antrean, id_jenis_sepeda, id_peminjam, id_sepeda) VALUES (?, ?, ?, ?)");
        $stmt->execute([$no, $_POST['id_jenis'], $id_peminjam, $id_sepeda]);
    } elseif ($aksi === 'status' && isPetugas()) {
        $stmt = $pdo->prepare("UPDATE antrean SET status_antrean=? WHERE no_antrean=?");
        $stmt->execute([$_POST['status_antrean'], $_POST['no_antrean']]);
    } elseif ($aksi === 'hapus') {
        $stmt = $pdo->prepare("DELETE FROM antrean WHERE no_antrean=?");
        $stmt->execute([$_POST['no_antrean']]);
    }
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT a.*, p.nama_peminjam, j.nama_jenis_sepeda FROM antrean a 
        JOIN peminjam p ON a.id_peminjam = p.id_peminjam 
        JOIN jenis_sepeda j ON a.id_jenis_sepeda = j.id_jenis_sepeda WHERE 1=1";
$params = [];

if (!isPetugas()) {
    $sql .= " AND a.id_peminjam = ?";
    $params[] = $_SESSION['id_profil'];
}
if ($statusFilter !== '') {
    $sql .= " AND a.status_antrean = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY a.no_antrean DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$antreanList = $stmt->fetchAll();

$jenisList = $pdo->query("SELECT * FROM jenis_sepeda")->fetchAll();
$sepedaTersedia = $pdo->query("SELECT * FROM sepeda WHERE status_sepeda = 'Tersedia'")->fetchAll();
$peminjamList = isPetugas() ? $pdo->query("SELECT * FROM peminjam")->fetchAll() : [];
?>

<h3>Antrean Peminjaman Sepeda</h3>

<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <?php if (isPetugas()): ?>
        <div class="col-md-3">
            <select name="id_peminjam" class="form-select" required>
                <option value="">-- Pilih Mahasiswa --</option>
                <?php foreach ($peminjamList as $p): ?>
                    <option value="<?= $p['id_peminjam'] ?>"><?= $p['nama_peminjam'] ?> (<?= $p['ktm_peminjam'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-3">
            <select name="id_jenis" class="form-select" required>
                <option value="">-- Pilih Jenis Sepeda --</option>
                <?php foreach ($jenisList as $j): ?>
                    <option value="<?= $j['id_jenis_sepeda'] ?>"><?= $j['nama_jenis_sepeda'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="id_sepeda" class="form-select">
                <option value="">-- Pilih Unit (Opsional) --</option>
                <?php foreach ($sepedaTersedia as $s): ?>
                    <option value="<?= $s['id_sepeda'] ?>"><?= $s['id_sepeda'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Daftar Antrean</button></div>
    </form>
</div>

<form method="GET" class="mb-3 d-flex gap-2 w-50">
    <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach (['Menunggu','Diproses','Selesai','Batal'] as $st): ?>
            <option value="<?= $st ?>" <?= $statusFilter==$st?'selected':'' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>No Antrean</th><th>Peminjam</th><th>Jenis Sepeda</th><th>Unit</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php foreach ($antreanList as $a): ?>
        <tr>
            <td><?= $a['no_antrean'] ?></td>
            <td><?= $a['nama_peminjam'] ?></td>
            <td><?= $a['nama_jenis_sepeda'] ?></td>
            <td><?= $a['id_sepeda'] ?? '-' ?></td>
            <td><?= $a['tgl_daftar_antrean'] ?></td>
            <td><?= $a['status_antrean'] ?></td>
            <td>
                <form method="POST" class="d-flex gap-1">
                    <input type="hidden" name="no_antrean" value="<?= $a['no_antrean'] ?>">
                    <?php if (isPetugas()): ?>
                        <select name="status_antrean" class="form-select form-select-sm">
                            <?php foreach (['Menunggu','Diproses','Selesai','Batal'] as $st): ?>
                                <option value="<?= $st ?>" <?= $st==$a['status_antrean']?'selected':'' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="aksi" value="status" class="btn btn-warning btn-sm">Ubah</button>
                    <?php endif; ?>
                    <?php if (isPetugas() || $a['status_antrean'] === 'Menunggu'): ?>
                        <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan/Hapus antrean?')">Hapus</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>