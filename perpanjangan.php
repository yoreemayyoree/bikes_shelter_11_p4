<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // Mahasiswa hanya mengajukan. Jatuh tempo belum diubah sampai petugas menyetujui.
    if ($aksi === 'tambah' && !isPetugas()) {
        try {
            $pdo->beginTransaction();
            $sqlCek = "SELECT pjp.id_peminjaman_jangka_panjang, pjp.tgl_jatuh_tempo, pm.id_peminjam
                       FROM peminjaman_jangka_panjang pjp
                       JOIN peminjaman pm ON pm.id_peminjaman = pjp.id_peminjaman
                       WHERE pjp.id_peminjaman_jangka_panjang = ?
                         AND pm.status_peminjaman IN ('Aktif', 'Terlambat')
                       FOR UPDATE";
            $cek = $pdo->prepare($sqlCek);
            $cek->execute([$_POST['id_pjp'] ?? '']);
            $pinjaman = $cek->fetch();

            if (!$pinjaman || $pinjaman['id_peminjam'] !== $_SESSION['id_profil']) {
                throw new Exception('Peminjaman tidak ditemukan atau bukan milik akun Anda.');
            }

            $tempoLama = new DateTimeImmutable($pinjaman['tgl_jatuh_tempo']);
            $tempoBaru = new DateTimeImmutable($_POST['tgl_baru'] ?? '');
            $maksTempo = $tempoLama->modify('+1 month');
            $hariIni = new DateTimeImmutable('today');
            if ($tempoBaru <= $tempoLama || $tempoBaru <= $hariIni) {
                throw new Exception('Tanggal perpanjangan harus setelah jatuh tempo saat ini dan setelah hari ini.');
            }
            if ($tempoBaru > $maksTempo) {
                throw new Exception('Perpanjangan maksimal 1 bulan dari jatuh tempo saat ini.');
            }

            $cekPending = $pdo->prepare("SELECT COUNT(*) FROM perpanjangan WHERE id_peminjaman_jangka_panjang = ? AND status_perpanjangan = 'Menunggu'");
            $cekPending->execute([$_POST['id_pjp']]);
            if ((int)$cekPending->fetchColumn() > 0) {
                throw new Exception('Masih ada pengajuan perpanjangan yang menunggu konfirmasi petugas.');
            }

            $id = generateId($pdo, 'perpanjangan', 'id_perpanjangan', 'PPJ');
            $stmt = $pdo->prepare("INSERT INTO perpanjangan (id_perpanjangan, id_peminjaman_jangka_panjang, tgl_jatuh_tempo_baru, status_perpanjangan) VALUES (?, ?, ?, 'Menunggu')");
            $stmt->execute([$id, $_POST['id_pjp'], $tempoBaru->format('Y-m-d')]);
            $pdo->commit();
            $pesan = 'Pengajuan perpanjangan berhasil dikirim dan menunggu konfirmasi petugas.';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Gagal mengajukan perpanjangan: ' . $e->getMessage();
        }
    }

    // Hanya petugas yang boleh menyetujui atau menolak pengajuan.
    if (in_array($aksi, ['setujui', 'tolak'], true) && isPetugas()) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT pp.id_perpanjangan, pp.id_peminjaman_jangka_panjang, pp.tgl_jatuh_tempo_baru, pp.status_perpanjangan, pjp.tgl_jatuh_tempo
                                   FROM perpanjangan pp
                                   JOIN peminjaman_jangka_panjang pjp ON pjp.id_peminjaman_jangka_panjang = pp.id_peminjaman_jangka_panjang
                                   WHERE pp.id_perpanjangan = ? FOR UPDATE");
            $stmt->execute([$_POST['id_perpanjangan'] ?? '']);
            $pengajuan = $stmt->fetch();
            if (!$pengajuan || $pengajuan['status_perpanjangan'] !== 'Menunggu') {
                throw new Exception('Pengajuan tidak ditemukan atau sudah diproses.');
            }

            if ($aksi === 'setujui') {
                $tempoLama = new DateTimeImmutable($pengajuan['tgl_jatuh_tempo']);
                $tempoBaru = new DateTimeImmutable($pengajuan['tgl_jatuh_tempo_baru']);
                if ($tempoBaru <= $tempoLama || $tempoBaru > $tempoLama->modify('+1 month')) {
                    throw new Exception('Tanggal pengajuan tidak lagi memenuhi batas perpanjangan maksimal 1 bulan.');
                }
                $pdo->prepare("UPDATE peminjaman_jangka_panjang SET tgl_jatuh_tempo = ? WHERE id_peminjaman_jangka_panjang = ?")
                    ->execute([$tempoBaru->format('Y-m-d'), $pengajuan['id_peminjaman_jangka_panjang']]);
                $pdo->prepare("UPDATE perpanjangan SET status_perpanjangan = 'Disetujui' WHERE id_perpanjangan = ?")
                    ->execute([$pengajuan['id_perpanjangan']]);
                $pdo->prepare("UPDATE peminjaman SET status_peminjaman = 'Aktif' WHERE id_peminjaman = (SELECT id_peminjaman FROM peminjaman_jangka_panjang WHERE id_peminjaman_jangka_panjang = ?)")
                    ->execute([$pengajuan['id_peminjaman_jangka_panjang']]);
                $pesan = 'Pengajuan perpanjangan disetujui. Jatuh tempo telah diperbarui.';
            } else {
                $pdo->prepare("UPDATE perpanjangan SET status_perpanjangan = 'Ditolak' WHERE id_perpanjangan = ?")
                    ->execute([$pengajuan['id_perpanjangan']]);
                $pesan = 'Pengajuan perpanjangan ditolak. Jatuh tempo tidak berubah.';
            }
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Gagal memproses pengajuan: ' . $e->getMessage();
        }
    }
}

// Daftar pinjaman yang dapat diajukan perpanjangan.
$sqlJP = "SELECT pjp.id_peminjaman_jangka_panjang, pm.id_peminjaman, p.nama_peminjam, pm.id_sepeda, pjp.tgl_jatuh_tempo
          FROM peminjaman_jangka_panjang pjp
          JOIN peminjaman pm ON pjp.id_peminjaman = pm.id_peminjaman
          JOIN peminjam p ON pm.id_peminjam = p.id_peminjam
          WHERE pm.status_peminjaman IN ('Aktif', 'Terlambat')";
$paramsJP = [];
if (!isPetugas()) {
    $sqlJP .= " AND pm.id_peminjam = ?";
    $paramsJP[] = $_SESSION['id_profil'];
}
$sqlJP .= " ORDER BY pjp.tgl_jatuh_tempo";
$stmtJP = $pdo->prepare($sqlJP);
$stmtJP->execute($paramsJP);
$jpList = $stmtJP->fetchAll();

// Riwayat dan antrean persetujuan.
$sqlHist = "SELECT pp.*, p.nama_peminjam, pm.id_sepeda
            FROM perpanjangan pp
            JOIN peminjaman_jangka_panjang pjp ON pp.id_peminjaman_jangka_panjang = pjp.id_peminjaman_jangka_panjang
            JOIN peminjaman pm ON pjp.id_peminjaman = pm.id_peminjaman
            JOIN peminjam p ON pm.id_peminjam = p.id_peminjam";
$paramsHist = [];
if (!isPetugas()) {
    $sqlHist .= " WHERE pm.id_peminjam = ?";
    $paramsHist[] = $_SESSION['id_profil'];
}
$sqlHist .= " ORDER BY pp.tgl_perpanjangan DESC, pp.id_perpanjangan DESC";
$stmtHist = $pdo->prepare($sqlHist);
$stmtHist->execute($paramsHist);
$histList = $stmtHist->fetchAll();
?>

<h3>Perpanjangan Peminjaman Jangka Panjang</h3>
<?php if (!empty($pesan)): ?><div class="alert alert-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="alert alert-info">Pengajuan tidak langsung mengubah jatuh tempo. Perpanjangan baru berlaku setelah disetujui petugas. Maksimal tambahan masa pinjam adalah 1 bulan dari jatuh tempo sebelumnya.</div>

<?php if (!isPetugas()): ?>
<div class="card p-3 mb-3">
    <h5>Ajukan Perpanjangan</h5>
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-5">
            <select name="id_pjp" class="form-select" required>
                <option value="">-- Pilih Peminjaman Jangka Panjang --</option>
                <?php foreach ($jpList as $jp): ?>
                    <option value="<?= htmlspecialchars($jp['id_peminjaman_jangka_panjang']) ?>">
                        <?= htmlspecialchars($jp['id_peminjaman'] . ' - ' . $jp['nama_peminjam'] . ' (Sepeda: ' . $jp['id_sepeda'] . ', Tempo: ' . $jp['tgl_jatuh_tempo'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><input type="date" name="tgl_baru" class="form-control" required></div>
        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Ajukan Perpanjangan</button></div>
    </form>
</div>
<?php endif; ?>

<h5><?= isPetugas() ? 'Daftar Pengajuan Perpanjangan' : 'Riwayat Pengajuan Perpanjangan' ?></h5>
<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID Perpanjangan</th><th>Peminjam</th><th>Sepeda</th><th>Tanggal Pengajuan</th><th>Jatuh Tempo Diminta</th><th>Status</th><?php if (isPetugas()): ?><th>Aksi</th><?php endif; ?></tr>
    </thead>
    <tbody>
        <?php if (!$histList): ?><tr><td colspan="<?= isPetugas() ? 7 : 6 ?>" class="text-center">Belum ada pengajuan perpanjangan.</td></tr><?php endif; ?>
        <?php foreach ($histList as $h): ?>
        <tr>
            <td><?= htmlspecialchars($h['id_perpanjangan']) ?></td>
            <td><?= htmlspecialchars($h['nama_peminjam']) ?></td>
            <td><?= htmlspecialchars($h['id_sepeda']) ?></td>
            <td><?= htmlspecialchars($h['tgl_perpanjangan']) ?></td>
            <td><?= htmlspecialchars($h['tgl_jatuh_tempo_baru']) ?></td>
            <td><?= htmlspecialchars($h['status_perpanjangan']) ?></td>
            <?php if (isPetugas()): ?>
            <td>
                <?php if ($h['status_perpanjangan'] === 'Menunggu'): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="id_perpanjangan" value="<?= htmlspecialchars($h['id_perpanjangan']) ?>">
                    <button name="aksi" value="setujui" class="btn btn-success btn-sm" onclick="return confirm('Setujui perpanjangan ini?')">Setujui</button>
                    <button name="aksi" value="tolak" class="btn btn-danger btn-sm" onclick="return confirm('Tolak perpanjangan ini?')">Tolak</button>
                </form>
                <?php else: ?>- <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>
