
<?php
require_once "config/database.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $kontak = trim($_POST["kontak"]);

    if (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO shelter.users
                (username, password_hash, role)
                VALUES (?, ?, 'petugas')
                RETURNING id_user"
            );

            $stmt->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $idUser = $stmt->fetchColumn();

            $idPetugas = "PT" . str_pad(
                (string)$idUser, 4, "0", STR_PAD_LEFT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO shelter.petugas
                (id_petugas, nama_petugas, jadwal_petugas,
                 kontak_petugas, id_user)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $idPetugas,
                $nama,
                "Senin - Jumat",
                $kontak,
                $idUser
            ]);

            $pdo->commit();
            $pesan = "Akun petugas berhasil dibuat. Silakan login.";

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan = "Gagal membuat akun. Periksa username dan data lainnya.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat Akun Petugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card mx-auto shadow" style="max-width:450px">
        <div class="card-body">
            <h3>Buat Akun Petugas</h3>

            <?php if ($pesan): ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <label>Nama Petugas</label>
                <input name="nama" class="form-control mb-3" required>

                <label>Username</label>
                <input name="username" class="form-control mb-3" required>

                <label>Password (minimal 8 karakter)</label>
                <input type="password" name="password"
                       minlength="8" class="form-control mb-3" required>

                <label>Kontak</label>
                <input name="kontak" class="form-control mb-3" required>

                <button class="btn btn-primary w-100">Buat Akun</button>
            </form>
            <p class="text-center mt-3">
    <a href="logout.php">Kembali ke Halaman Login</a>
</p>
        </div>
    </div>
</div>
</body>
</html>
