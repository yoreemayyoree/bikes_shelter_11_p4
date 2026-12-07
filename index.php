<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['id_user'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'petugas') {
            $q = $pdo->prepare("SELECT id_petugas, nama_petugas FROM petugas WHERE id_user = ?");
            $q->execute([$user['id_user']]);
            $p = $q->fetch();
            $_SESSION['id_profil'] = $p['id_petugas'] ?? 'PTG001';
            $_SESSION['nama'] = $p['nama_petugas'] ?? $user['username'];
        } else {
            $q = $pdo->prepare("SELECT id_peminjam, nama_peminjam FROM peminjam WHERE id_user = ?");
            $q->execute([$user['id_user']]);
            $m = $q->fetch();
            $_SESSION['id_profil'] = $m['id_peminjam'];
            $_SESSION['nama'] = $m['nama_peminjam'] ?? $user['username'];
        }
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Bikes Shelter</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-3">🚲 Bikes Shelter Login</h4>
                    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                    <div class="text-center mt-3">
                        <small>Mahasiswa baru? <a href="register.php">Daftar Akun Peminjam</a></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>