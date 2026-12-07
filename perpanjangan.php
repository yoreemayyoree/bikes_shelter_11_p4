<?php
require_once 'config/database.php';
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    if ($aksi === 'tambah') {
        try {
            $pdo->beginTransaction();
            $id = generateId($pdo, 'perpanjangan', 'id_perpanjangan', 'PPJ');
            $stmt = $pdo->prepare("INSERT INTO perpanjangan (id_perpanjangan, id_peminjaman_jangka_panjang, tgl_jatuh_tempo_baru) VALUES (?, ?, ?)");
            $stmt->execute([$id, $_POST['id_pjp'], $_POST['tgl_baru']]);

            // Update jatuh tempo di tabel Peminjaman_Jangka_Panjang
            $pdo->prepare("UPDATE peminjaman_jangka_panjang SET tgl_jatuh_tempo = ? WHERE id_peminjaman_jangka_panjang = ?")
                ->execute([$_POST['tgl_baru'], $_POST['id_pjp']]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<div class='alert alert-danger'>Gagal perpanjangan (pastikan tanggal baru > hari ini): " . $e->getMessage() . "</div>";
        }
    } elseif ($aksi === 'edit' && isPetugas()) {
        $pdo->prepare("UPDATE perpanjangan SET tgl_jatuh_tempo_baru = ? WHERE id_perpanjangan = ?")
            ->execute([$_POST['tgl_baru'], $_POST['id_perpanjangan']]);
    }
}

// Ambil daftar peminjaman jangka panjang aktif
$sqlJP = "SELECT pjp.id_peminjaman_jangka_panjang, pm.id_peminjaman, p.nama_peminjam, pm.id_sepeda, pjp.tgl_jatuh_tempo
          FROM peminjaman_jangka_panjang pjp
          JOIN peminjaman pm ON pjp.id_peminjaman = pm.id_peminjaman
          JOIN peminjam p ON pm.id_peminjam = p.id_peminjam
          WHERE pm.status_peminjaman = 'Aktif'";
if (!isPetugas()) {
    $sqlJP .= " AND pm.id_peminjam = " . $pdo->quote($_SESSION['id_profil']);
}
$jpList = $pdo->query($sqlJP)->fetchAll();

// Riwayat perpanjangan
$sqlHist = "SELECT pp.*, p.nama_peminjam, pm.id_sepeda
            FROM perpanjangan pp
            JOIN peminjaman_jangka_panjang pjp ON pp.id_peminjaman_jangka_panjang = pjp.id_peminjaman_jangka_panjang
            JOIN peminjaman pm ON pjp.id_peminjaman = pm.id_peminjaman
            JOIN peminjam p ON pm.id_peminjam = p.id_peminjam WHERE 1=1";
if (!isPetugas()) {
    $sqlHist .= " AND pm.id_peminjam = " . $pdo->quote($_SESSION['id_profil']);
}
$histList = $pdo->query($sqlHist . " ORDER BY pp.id_perpanjangan DESC")->fetchAll();
?>

<h3>Perpanjangan Peminjaman Jangka Panjang</h3>

<div class="card p-3 mb-3">
    <form method="POST" class="row g-2">
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-5">
            <select name="id_pjp" class="form-select" required>
                <option value="">-- Pilih Peminjaman Jangka Panjang Aktif --</option>
                <?php foreach ($jpList as $jp): ?>
                    <option value="<?= $jp['id_peminjaman_jangka_panjang'] ?>">
                        <?= $jp['id_peminjaman'] ?> - <?= $jp['nama_peminjam'] ?> (Sepeda: <?= $jp['id_sepeda'] ?>, Tempo: <?= $jp['tgl_jatuh_tempo'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <input type="date" name="tgl_baru" class="form-control" required>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">Ajukan Perpanjangan</button>
        </div>
    </form>
</div>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID Perpanjangan</th><th>Peminjam</th><th>Sepeda</th><th>Tgl Perpanjangan</th><th>Jatuh Tempo Baru</th><?php if (isPetugas()): ?><th>Aksi</th><?php endif; ?></tr>
    </thead>
    <tbody>
        <?php foreach ($histList as $h): ?>
        <tr>
            <form method="POST">
                <input type="hidden" name="id_perpanjangan" value="<?= $h['id_perpanjangan'] ?>">
                <td><?= $h['id_perpanjangan'] ?></td>
                <td><?= $h['nama_peminjam'] ?></td>
                <td><?= $h['id_sepeda'] ?></td>
                <td><?= $h['tgl_perpanjangan'] ?></td>
                <td>
                    <?= isPetugas() ? "<input type='date' name='tgl_baru' value='{$h['tgl_jatuh_tempo_baru']}' class='form-control form-control-sm'>" : $h['tgl_jatuh_tempo_baru'] ?>
                </td>
                <?php if (isPetugas()): ?>
                <td><button type="submit" name="aksi" value="edit" class="btn btn-warning btn-sm">Ubah Tanggal</button></td>
                <?php endif; ?>
            </form>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require_once 'includes/footer.php'; ?>