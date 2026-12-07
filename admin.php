<?php
require_once 'config/database.php';
require_once 'includes/header.php';

// Hanya admin (petugas) yang boleh mengakses halaman ini
wajibPetugas();

$sukses = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $nama     = trim($_POST['nama']);
    $jadwal   = trim($_POST['jadwal']);
    $kontak   = trim($_POST['kontak']);

    if (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert ke tabel users dengan role 'petugas'
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmtUser = $pdo->prepare("
                INSERT INTO users (username, password_hash, role)
                VALUES (?, ?, 'petugas')
                RETURNING id_user
            ");
            $stmtUser->execute([$username, $passwordHash]);
            $idUser = $stmtUser->fetchColumn();

            // 2. Generate ID_Petugas otomatis (contoh: PTG002)
            $idPetugas = generateId($pdo, 'petugas', 'id_petugas', 'PTG');

            // 3. Insert ke tabel petugas & hubungkan dengan id_user
            $stmtPetugas = $pdo->prepare("
                INSERT INTO petugas (id_petugas, nama_petugas, jadwal_petugas, kontak_petugas, id_user)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtPetugas->execute([$idPetugas, $nama, $jadwal, $kontak, $idUser]);

            $pdo->commit();
            $sukses = "Akun Admin berhasil dibuat! ID Petugas: <b>$idPetugas</b> | Username: <b>" . htmlspecialchars($username) . "</b>";
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23505') {
                $error = "Username sudah digunakan! Silakan pilih username lain.";
            } else {
                $error = "Gagal membuat akun admin: " . $e->getMessage();
            }
        }
    }
}

// Ambil daftar akun petugas/admin yang sudah ada
$daftarAdmin = $pdo->query("
    SELECT pt.id_petugas, pt.nama_petugas, pt.jadwal_petugas, pt.kontak_petugas, u.username, u.created_at
    FROM petugas pt
    LEFT JOIN users u ON pt.id_user = u.id_user
    ORDER BY pt.id_petugas ASC
")->fetchAll();
?>

<h3 class="mb-4">Manajemen Akun Admin (Petugas)</h3>

<?php if ($sukses): ?>
    <div class="alert alert-success"><?= $sukses ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white">
        <strong>Buat Akun Admin Baru</strong>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Nama Lengkap Petugas</label>
                <input type="text" name="nama" class="form-control" placeholder="Contoh: Siti Rahmawati" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Jadwal Tugas</label>
                <input type="text" name="jadwal" class="form-control" placeholder="Contoh: Senin - Jumat (08:00 - 16:00)" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">No. HP / Kontak</label>
                <input type="text" name="kontak" maxlength="15" class="form-control" placeholder="081234567890" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Username Login</label>
                <input type="text" name="username" class="form-control" placeholder="Contoh: admin_siti" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Password (min. 6 karakter)</label>
                <input type="password" name="password" minlength="6" class="form-control" required>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Simpan Akun Admin</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Daftar Akun Admin / Petugas Terdaftar</strong>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID Petugas</th>
                    <th>Username</th>
                    <th>Nama Petugas</th>
                    <th>Jadwal</th>
                    <th>Kontak</th>
                    <th>Dibuat Pada</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarAdmin as $adm): ?>
                <tr>
                    <td><?= htmlspecialchars($adm['id_petugas']) ?></td>
                    <td><?= htmlspecialchars($adm['username'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($adm['nama_petugas']) ?></td>
                    <td><?= htmlspecialchars($adm['jadwal_petugas']) ?></td>
                    <td><?= htmlspecialchars($adm['kontak_petugas']) ?></td>
                    <td><?= htmlspecialchars($adm['created_at'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
