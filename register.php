<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $username = trim($_POST['username']);
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $ktm = trim($_POST['ktm']);
        $nama = trim($_POST['nama']);
        $kontak = trim($_POST['kontak']);

        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'mahasiswa') RETURNING id_user");
        $stmt->execute([$username, $pass]);
        $id_user = $stmt->fetchColumn();

        $id_peminjam = generateId($pdo, 'peminjam', 'id_peminjam', 'PMJ');
        $stmt2 = $pdo->prepare("INSERT INTO peminjam (id_peminjam, ktm_peminjam, nama_peminjam, kontak_peminjam, id_user) VALUES (?, ?, ?, ?, ?)");
        $stmt2->execute([$id_peminjam, $ktm, $nama, $kontak, $id_user]);

        $pdo->commit();
        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='index.php';</script>";
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = "Gagal mendaftar: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Mahasiswa - Bikes Shelter</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-3">Registrasi Mahasiswa</h4>
                    <?php if ($msg): ?><div class="alert alert-danger"><?= $msg ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="mb-2">
                            <label>NIM / Nomor KTM (9-15 karakter)</label>
                            <input type="text" name="ktm" minlength="9" maxlength="15" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label>No. HP / WhatsApp</label>
                            <input type="text" name="kontak" maxlength="15" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label>Username Login</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Daftar Sekarang</button>
                    </form>
                    <div class="text-center mt-3"><a href="index.php">Kembali ke Login</a></div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>