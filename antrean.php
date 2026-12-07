<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        try {
            $no = generateId($pdo, 'antrean', 'no_antrean', 'ANT');
            $id_peminjam = isPetugas() ? $_POST['id_peminjam'] : $_SESSION['id_profil'];
            $id_sepeda = $_POST['id_sepeda'] ?? '';
            $jenisPeminjaman = $_POST['jenis_peminjaman'] ?? '';

            if (!in_array($jenisPeminjaman, ['Harian', 'Jangka Panjang'], true)) {
                throw new Exception('Pilih jenis peminjaman terlebih dahulu.');
            }
            if (empty($id_sepeda)) {
                throw new Exception('Pilih unit sepeda terlebih dahulu agar petugas dapat memproses antrean.');
            }

            $cekSepeda = $pdo->prepare("SELECT COUNT(*) FROM sepeda WHERE id_sepeda = ? AND id_jenis_sepeda = ? AND status_sepeda = 'Tersedia'");
            $cekSepeda->execute([$id_sepeda, $_POST['id_jenis']]);
            if (!$cekSepeda->fetchColumn()) {
                throw new Exception('Sepeda yang dipilih sudah tidak tersedia. Silakan pilih unit lain.');
            }

            $stmt = $pdo->prepare("INSERT INTO antrean (no_antrean, id_jenis_sepeda, id_peminjam, id_sepeda, jenis_peminjaman) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$no, $_POST['id_jenis'], $id_peminjam, $id_sepeda, $jenisPeminjaman]);
            $pesan = "Antrean berhasil dibuat dengan nomor $no.";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } elseif ($aksi === 'status' && isPetugas()) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM antrean WHERE no_antrean = ? FOR UPDATE");
            $stmt->execute([$_POST['no_antrean']]);
            $antrean = $stmt->fetch();
            if (!$antrean) {
                throw new Exception('Data antrean tidak ditemukan.');
            }

            $statusBaru = $_POST['status_antrean'] ?? '';
            if (!in_array($statusBaru, ['Menunggu', 'Diproses', 'Selesai', 'Batal'], true)) {
                throw new Exception('Status antrean tidak valid.');
            }

            if ($statusBaru === 'Selesai' && $antrean['status_antrean'] !== 'Selesai') {
                if (empty($antrean['id_sepeda'])) {
                    throw new Exception('Antrean ini belum memiliki unit sepeda. Hapus antrean ini dan buat ulang dengan memilih unit sepeda.');
                }
                if (empty($antrean['jenis_peminjaman'])) {
                    throw new Exception('Jenis peminjaman belum dipilih mahasiswa. Antrean lama perlu dibuat ulang.');
                }

                $cekSepeda = $pdo->prepare("SELECT status_sepeda FROM sepeda WHERE id_sepeda = ? FOR UPDATE");
                $cekSepeda->execute([$antrean['id_sepeda']]);
                $statusSepeda = $cekSepeda->fetchColumn();
                if ($statusSepeda !== 'Tersedia') {
                    throw new Exception('Sepeda tidak lagi tersedia. Transaksi tidak dibuat.');
                }

                $idPinjam = generateId($pdo, 'peminjaman', 'id_peminjaman', 'PJM');
                $stmtPinjam = $pdo->prepare("INSERT INTO peminjaman (id_peminjaman, id_petugas, id_sepeda, id_peminjam, jenis_peminjaman) VALUES (?, ?, ?, ?, ?)");
                $stmtPinjam->execute([$idPinjam, $_SESSION['id_profil'], $antrean['id_sepeda'], $antrean['id_peminjam'], $antrean['jenis_peminjaman']]);

                if ($antrean['jenis_peminjaman'] === 'Harian') {
                    $idHarian = generateId($pdo, 'peminjaman_harian', 'id_peminjaman_harian', 'HRN');
                    $jam = '16:00:00';
                    $pdo->prepare("INSERT INTO peminjaman_harian (id_peminjaman_harian, id_peminjaman, batas_jam_kembali) VALUES (?, ?, ?)")
                        ->execute([$idHarian, $idPinjam, $jam]);
                } else {
                    $idJP = generateId($pdo, 'peminjaman_jangka_panjang', 'id_peminjaman_jangka_panjang', 'PJP');
                    $tempo = $pdo->query("SELECT (CURRENT_DATE + INTERVAL '1 month')::date")->fetchColumn();
                    $pdo->prepare("INSERT INTO peminjaman_jangka_panjang (id_peminjaman_jangka_panjang, id_peminjaman, tgl_jatuh_tempo) VALUES (?, ?, ?)")
                        ->execute([$idJP, $idPinjam, $tempo]);
                }

                $pdo->prepare("UPDATE sepeda SET status_sepeda = 'Dipinjam' WHERE id_sepeda = ?")
                    ->execute([$antrean['id_sepeda']]);
                $pesan = "Antrean selesai dan transaksi $idPinjam berhasil dibuat.";
            } elseif ($antrean['status_antrean'] === 'Selesai' && $statusBaru === 'Selesai') {
                throw new Exception('Antrean ini sudah pernah diselesaikan. Transaksi tidak dibuat ulang.');
            }

            $pdo->prepare("UPDATE antrean SET status_antrean = ? WHERE no_antrean = ?")
                ->execute([$statusBaru, $_POST['no_antrean']]);
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    } elseif ($aksi === 'hapus') {
        $stmt = $pdo->prepare("DELETE FROM antrean WHERE no_antrean = ? AND (id_peminjam = ? OR ? = 'petugas') AND status_antrean <> 'Selesai'");
        $stmt->execute([$_POST['no_antrean'], $_SESSION['id_profil'], $_SESSION['role']]);
        $pesan = $stmt->rowCount() ? 'Antrean berhasil dihapus.' : 'Antrean tidak dapat dihapus.';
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
<?php if ($pesan): ?><div class="alert alert-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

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
            <select name="id_sepeda" class="form-select" required>
                <option value="">-- Pilih Unit Sepeda --</option>
                <?php foreach ($sepedaTersedia as $s): ?>
                    <option value="<?= $s['id_sepeda'] ?>"><?= $s['id_sepeda'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="jenis_peminjaman" id="jenisPeminjaman" class="form-select" required onchange="ubahJenisPeminjaman()">
                <option value="">-- Jenis Peminjaman --</option>
                <option value="Harian">Harian</option>
                <option value="Jangka Panjang">Jangka Panjang</option>
            </select>
        </div>
        <div class="col-md-6">
            <div class="alert alert-info mb-0">
                Harian: wajib kembali hari yang sama pukul 16.00 WIB.
                Jangka panjang: jatuh tempo otomatis 1 bulan sejak transaksi dibuat.
                Jika ingin lebih lama, ajukan melalui menu Perpanjangan.
            </div>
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
        <tr><th>No Antrean</th><th>Peminjam</th><th>Jenis Sepeda</th><th>Unit</th><th>Jenis Peminjaman</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php foreach ($antreanList as $a): ?>
        <tr>
            <td><?= $a['no_antrean'] ?></td>
            <td><?= $a['nama_peminjam'] ?></td>
            <td><?= $a['nama_jenis_sepeda'] ?></td>
            <td><?= htmlspecialchars($a['id_sepeda'] ?? '-') ?></td>
            <td><?= htmlspecialchars($a['jenis_peminjaman'] ?? '-') ?></td>
            <td><?= htmlspecialchars($a['tgl_daftar_antrean']) ?></td>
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
