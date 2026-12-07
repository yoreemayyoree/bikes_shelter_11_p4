<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isPetugas()) {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        try {
            $pdo->beginTransaction();
            $id_pinjam = generateId($pdo, 'peminjaman', 'id_peminjaman', 'PJM');
            $jenis = $_POST['jenis_peminjaman'];

            $stmt = $pdo->prepare("INSERT INTO peminjaman (id_peminjaman, id_petugas, id_sepeda, id_peminjam, jenis_peminjaman) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_pinjam, $_SESSION['id_profil'], $_POST['id_sepeda'], $_POST['id_peminjam'], $jenis]);

            if ($jenis === 'Harian') {
                $id_harian = generateId($pdo, 'peminjaman_harian', 'id_peminjaman_harian', 'HRN');
                $jam = $_POST['batas_jam'] ?: '17:00:00';
                $pdo->prepare("INSERT INTO peminjaman_harian VALUES (?, ?, ?)")->execute([$id_harian, $id_pinjam, $jam]);
            } else {
                $id_jp = generateId($pdo, 'peminjaman_jangka_panjang', 'id_peminjaman_jangka_panjang', 'PJP');
                $tempo = $_POST['tgl_jatuh_tempo'];
                $pdo->prepare("INSERT INTO peminjaman_jangka_panjang VALUES (?, ?, ?)")->execute([$id_jp, $id_pinjam, $tempo]);
            }

            // Update status sepeda menjadi Dipinjam
            $pdo->prepare("UPDATE sepeda SET status_sepeda = 'Dipinjam' WHERE id_sepeda = ?")->execute([$_POST['id_sepeda']]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } elseif ($aksi === 'update_detail') {
        $pdo->prepare("UPDATE peminjaman SET status_peminjaman = ? WHERE id_peminjaman = ?")
            ->execute([$_POST['status_peminjaman'], $_POST['id_peminjaman']]);
        if (!empty($_POST['batas_jam'])) {
            $pdo->prepare("UPDATE peminjaman_harian SET batas_jam_kembali = ? WHERE id_peminjaman = ?")
                ->execute([$_POST['batas_jam'], $_POST['id_peminjaman']]);
        }
        if (!empty($_POST['tgl_jatuh_tempo'])) {
            $pdo->prepare("UPDATE peminjaman_jangka_panjang SET tgl_jatuh_tempo = ? WHERE id_peminjaman = ?")
                ->execute([$_POST['tgl_jatuh_tempo'], $_POST['id_peminjaman']]);
        }
    } elseif ($aksi === 'hapus') {
        try {
            $pdo->beginTransaction();
            $id = $_POST['id_peminjaman'];
            $id_spd = $_POST['id_sepeda'];
            $pdo->prepare("DELETE FROM peminjaman_harian WHERE id_peminjaman = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM peminjaman_jangka_panjang WHERE id_peminjaman = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman = ?")->execute([$id]);
            $pdo->prepare("UPDATE sepeda SET status_sepeda = 'Tersedia' WHERE id_sepeda = ?")->execute([$id_spd]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<div class='alert alert-danger'>Gagal hapus (mungkin sudah ada data perpanjangan/pengembalian).</div>";
        }
    }
}

$sql = "SELECT pm.*, p.nama_peminjam, s.id_sepeda, ph.batas_jam_kembali, pjp.id_peminjaman_jangka_panjang, pjp.tgl_jatuh_tempo
        FROM peminjaman pm
        JOIN peminjam p ON pm.id_peminjam = p.id_peminjam
        JOIN sepeda s ON pm.id_sepeda = s.id_sepeda
        LEFT JOIN peminjaman_harian ph ON pm.id_peminjaman = ph.id_peminjaman
        LEFT JOIN peminjaman_jangka_panjang pjp ON pm.id_peminjaman = pjp.id_peminjaman
        WHERE 1=1";
$params = [];
if (!isPetugas()) {
    $sql .= " AND pm.id_peminjam = ?";
    $params[] = $_SESSION['id_profil'];
}
$sql .= " ORDER BY pm.id_peminjaman DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

$sepedaTersedia = $pdo->query("SELECT * FROM sepeda WHERE status_sepeda = 'Tersedia'")->fetchAll();
$peminjamList = $pdo->query("SELECT * FROM peminjam")->fetchAll();
?>

<h3>Manajemen Peminjaman (Harian & Jangka Panjang)</h3>

<?php if (isPetugas()): ?>
<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-3">
            <label class="small">Mahasiswa</label>
            <select name="id_peminjam" class="form-select" required>
                <?php foreach ($peminjamList as $p): ?>
                    <option value="<?= $p['id_peminjam'] ?>"><?= $p['nama_peminjam'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="small">Sepeda Tersedia</label>
            <select name="id_sepeda" class="form-select" required>
                <?php foreach ($sepedaTersedia as $s): ?>
                    <option value="<?= $s['id_sepeda'] ?>"><?= $s['id_sepeda'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="small">Jenis Peminjaman</label>
            <select name="jenis_peminjaman" id="jenisSelect" class="form-select" onchange="toggleJenis()">
                <option value="Harian">Harian</option>
                <option value="Jangka Panjang">Jangka Panjang</option>
            </select>
        </div>
        <div class="col-md-3" id="boxHarian">
            <label class="small">Batas Jam Kembali</label>
            <input type="time" name="batas_jam" value="17:00" class="form-control">
        </div>
        <div class="col-md-3 d-none" id="boxJP">
            <label class="small">Tgl Jatuh Tempo</label>
            <input type="date" name="tgl_jatuh_tempo" class="form-control">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Buat Peminjaman</button>
        </div>
    </form>
</div>
<script>
function toggleJenis() {
    const val = document.getElementById('jenisSelect').value;
    document.getElementById('boxHarian').classList.toggle('d-none', val !== 'Harian');
    document.getElementById('boxJP').classList.toggle('d-none', val === 'Harian');
}
</script>
<?php endif; ?>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID</th><th>Peminjam</th><th>Sepeda</th><th>Jenis</th><th>Tgl Pinjam</th><th>Batas Waktu / Jatuh Tempo</th><th>Status</th><?php if (isPetugas()): ?><th>Aksi</th><?php endif; ?></tr>
    </thead>
    <tbody>
        <?php foreach ($list as $r): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="id_peminjaman" value="<?= $r['id_peminjaman'] ?>">
                <input type="hidden" name="id_sepeda" value="<?= $r['id_sepeda'] ?>">
                <td><?= $r['id_peminjaman'] ?></td>
                <td><?= $r['nama_peminjam'] ?></td>
                <td><?= $r['id_sepeda'] ?></td>
                <td><?= $r['jenis_peminjaman'] ?></td>
                <td><?= $r['tgl_pinjam'] ?></td>
                <td>
                    <?php if ($r['jenis_peminjaman'] === 'Harian'): ?>
                        Jam: <?= isPetugas() ? "<input type='time' name='batas_jam' value='{$r['batas_jam_kembali']}' class='form-control form-control-sm d-inline w-auto'>" : $r['batas_jam_kembali'] ?>
                    <?php else: ?>
                        Tempo: <?= isPetugas() ? "<input type='date' name='tgl_jatuh_tempo' value='{$r['tgl_jatuh_tempo']}' class='form-control form-control-sm d-inline w-auto'>" : $r['tgl_jatuh_tempo'] ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (isPetugas()): ?>
                        <select name="status_peminjaman" class="form-select form-select-sm">
                            <?php foreach (['Aktif','Selesai','Terlambat'] as $st): ?>
                                <option value="<?= $st ?>" <?= $st==$r['status_peminjaman']?'selected':'' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <?= $r['status_peminjaman'] ?>
                    <?php endif; ?>
                </td>
                <?php if (isPetugas()): ?>
                <td class="d-flex gap-1">
                    <button type="submit" name="aksi" value="update_detail" class="btn btn-warning btn-sm">Simpan</button>
                    <button type="submit" name="aksi" value="hapus" class="btn btn-danger btn-sm" onclick="return confirm('Hapus transaksi?')">Hapus</button>
                </td>
                <?php endif; ?>
            </form>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>