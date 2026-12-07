<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['id_user'])) {
    header("Location: logout.php");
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPB Bike Shelter | Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --blue: #203289;
            --blue-dark: #162363;
            --yellow: #f4d118;
            --green: #397b45;
            --text: #1e293b;
            --muted: #64748b;
            --background: #f8fafc;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        /* navbar atas */
        .navbar-ipb {
            background: #fff;
            border-bottom: 3px solid var(--blue);
            box-shadow: 0 2px 15px rgba(24, 38, 107, 0.04);
            z-index: 10;
        }

        .logo-ipb {
            width: 265px;
            max-width: 100%;
            height: auto;
            transition: transform 0.25s ease;
        }

        .logo-ipb:hover {
            transform: scale(1.015);
        }

        .header-divider {
            height: 34px;
            width: 1px;
            background: #e2e8f0;
        }

        .header-brand {
            color: var(--blue);
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.2px;
        }

        .header-brand i {
            font-size: 22px;
            margin-right: 7px;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .header-brand:hover i {
            transform: translateX(3px) rotate(-6deg);
        }

        /* layout utama kiri-kanan */
        .split-main {
            flex: 1 0 auto;
            display: flex;
            min-height: calc(100vh - 76px);
        }

        .split-left {
            position: relative;
            flex: 1 1 56%;
            min-height: 540px;
            background: #18266b url('assets/Andi_Hakim_Nasution_building.jpg') center center / cover no-repeat;
            display: flex;
            align-items: flex-end;
            padding: 56px;
            color: #fff;
            overflow: hidden;
        }

        .split-left::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(19, 31, 92, 0.14) 0%,
                rgba(19, 31, 92, 0.68) 55%,
                rgba(15, 25, 77, 0.94) 100%
            );
            z-index: 0;
        }

        .split-right {
            position: relative;
            flex: 1 1 44%;
            background-color: #fcf8f3;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 36px;
            overflow: hidden;
        }

     
        .split-right::before,
        .split-right::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            filter: blur(65px);
            pointer-events: none;
            z-index: 0;
            animation: floatGlow 11s ease-in-out infinite alternate;
        }

        .split-right::before {
            width: 340px;
            height: 340px;
            background: rgba(32, 50, 137, 0.08);
            top: -80px;
            right: -60px;
        }

        .split-right::after {
            width: 300px;
            height: 300px;
            background: rgba(244, 209, 24, 0.12);
            bottom: -70px;
            left: -50px;
            animation-delay: -5s;
        }

        /* teks & info di sisi kiri */
        .intro-section {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 620px;
        }

        .intro-title {
            font-family: 'Montserrat', sans-serif;
            color: #fff;
            font-size: clamp(40px, 4.3vw, 58px);
            font-weight: 900;
            line-height: 1.08;
            letter-spacing: -1.5px;
            margin-bottom: 12px;
            text-shadow: 0 6px 24px rgba(10, 17, 54, 0.35);
            animation: slideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .intro-subtitle {
            font-size: 19px;
            font-weight: 700;
            color: var(--yellow);
            letter-spacing: -0.2px;
            margin-bottom: 14px;
            animation: slideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
        }

        .intro-description {
            color: rgba(255, 255, 255, 0.88);
            font-size: 14px;
            line-height: 1.75;
            max-width: 530px;
            margin-bottom: 32px;
            animation: slideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
        }

        /* poin keunggulan */
        .feature-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.22);
            animation: slideUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.3s both;
        }

        .feature-item {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            transition: transform 0.25s ease;
        }

        .feature-item:hover {
            transform: translateY(-3px);
        }

        .feature-header {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feature-header i {
            font-size: 18px;
            color: var(--yellow);
            transition: transform 0.25s ease;
        }

        .feature-item:hover .feature-header i {
            transform: scale(1.15);
        }

        .feature-title {
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.1px;
        }

        .feature-desc {
            font-size: 11.5px;
            line-height: 1.45;
            color: rgba(255, 255, 255, 0.78);
        }

        /* form login */
        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            animation: cardPop 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.15s both;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 14px;
            box-shadow: 
                0 4px 12px rgba(24, 38, 107, 0.04),
                0 20px 45px -10px rgba(24, 38, 107, 0.12);
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-4px);
            box-shadow: 
                0 8px 18px rgba(24, 38, 107, 0.06),
                0 28px 55px -12px rgba(24, 38, 107, 0.16);
        }

        .login-card .card-body {
            padding: 38px 36px;
        }

        .login-header {
            margin-bottom: 28px;
        }

        .login-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--blue);
            letter-spacing: -0.5px;
            margin-bottom: 4px;
        }

        .login-description {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
            line-height: 1.5;
        }

        .form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }

        .form-control {
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            padding: 11px 14px;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--text);
            background: #f8fafc;
            transition: all 0.22s ease;
        }

        .form-control:hover {
            border-color: #94a3b8;
            background: #fff;
        }

        .form-control:focus {
            background: #fff;
            border-color: var(--blue);
            transform: translateY(-1px);
            box-shadow: 
                0 0 0 3.5px rgba(32, 50, 137, 0.12),
                0 6px 14px rgba(32, 50, 137, 0.06);
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .btn-masuk {
            position: relative;
            overflow: hidden;
            background: var(--blue);
            color: #fff;
            border: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            padding: 12px 16px;
            margin-top: 6px;
            box-shadow: 0 6px 16px rgba(32, 50, 137, 0.22);
            transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        }

    
        .btn-masuk::after {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(255, 255, 255, 0.22),
                transparent
            );
            transition: left 0.55s ease;
        }

        .btn-masuk:hover {
            background: var(--blue-dark);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(32, 50, 137, 0.3);
        }

        .btn-masuk:hover::after {
            left: 140%;
        }

        .btn-masuk:active {
            transform: translateY(0);
            box-shadow: 0 4px 10px rgba(32, 50, 137, 0.2);
        }

        .login-footer-link {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            font-size: 12.5px;
            color: var(--muted);
        }

        .login-footer-link a {
            color: var(--blue);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .login-footer-link a:hover {
            color: var(--blue-dark);
            text-decoration: underline;
        }

        /* footer */
        .footer-ipb {
            background: var(--blue);
            color: white;
            z-index: 5;
        }

        .footer-content {
            padding: 18px 0;
        }

        .footer-title {
            font-size: 11.5px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .footer-info {
            color: rgba(255, 255, 255, 0.72);
            font-size: 10.5px;
            line-height: 1.6;
        }

        .footer-gold-strip {
            height: 4px;
            background: var(--yellow);
        }

        /* keyframes animasi */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes cardPop {
            from {
                opacity: 0;
                transform: translateY(22px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes floatGlow {
            0% {
                transform: translate(0, 0) scale(1);
            }
            100% {
                transform: translate(-25px, 20px) scale(1.08);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        /* responsif tablet & hp */
        @media (max-width: 991px) {
            .split-main {
                flex-direction: column;
                min-height: auto;
            }

            .split-left {
                min-height: 400px;
                padding: 40px 28px;
            }

            .split-right {
                padding: 40px 20px;
            }
        }

        @media (max-width: 576px) {
            .logo-ipb {
                width: 190px;
            }

            .header-brand {
                font-size: 12.5px;
            }

            .split-left {
                min-height: 360px;
                padding: 32px 20px;
            }

            .intro-title {
                font-size: 34px;
            }

            .intro-subtitle {
                font-size: 16px;
            }

            .feature-list {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .login-card .card-body {
                padding: 28px 22px;
            }

            .footer-content {
                text-align: center;
            }

            .footer-right {
                margin-top: 8px;
            }
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">

    <header class="navbar-ipb py-3">
        <div class="container d-flex align-items-center gap-3">
            <a href="https://www.ipb.ac.id/" target="_blank" rel="noopener">
                <img
                    src="https://www.ipb.ac.id/wp-content/uploads/2023/12/Logo-IPB-University_Horizontal.png"
                    alt="IPB University"
                    class="logo-ipb"
                >
            </a>

            <div class="header-divider"></div>

            <div class="header-brand d-flex align-items-center">
                <i class="bi bi-bicycle"></i>
                IPB Bike Shelter

            </div>
        </div>
    </header>

    <main class="split-main">

        <section class="split-left">
            <div class="intro-section">

                <h1 class="intro-title">
                    IPB Bike Shelter
                </h1>

                <h4 class="intro-subtitle">
                    Sistem Peminjaman Sepeda Kampus
                </h4>

                <p class="intro-description">
                    Nikmati kemudahan akses transportasi di lingkungan
                    IPB University. Temukan sepeda yang tersedia dan
                    lakukan peminjaman melalui layanan yang praktis,
                    tertib, dan terintegrasi.
                </p>

                <div class="feature-list">

                    <div class="feature-item">
                        <div class="feature-header">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="feature-title">Praktis &amp; Mudah</span>
                        </div>
                        <div class="feature-desc">
                            Proses peminjaman cepat dan sederhana
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-header">
                            <i class="bi bi-globe-asia-australia"></i>
                            <span class="feature-title">Ramah Lingkungan</span>
                        </div>
                        <div class="feature-desc">
                            Mendukung mobilitas kampus berkelanjutan
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-header">
                            <i class="bi bi-hdd-network"></i>
                            <span class="feature-title">Terintegrasi</span>
                        </div>
                        <div class="feature-desc">
                            Pengelolaan data shelter terpusat
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <section class="split-right">
            <div class="login-wrapper">

                <div class="card login-card">
                    <div class="card-body">

                        <div class="login-header">
                            <h3 class="login-title">
                                Selamat Datang
                            </h3>
                            <p class="login-description">
                                Masuk ke akun Anda untuk mengakses layanan peminjaman sepeda.
                            </p>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger small py-2">
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">

                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    Username
                                </label>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    class="form-control"
                                    placeholder="Masukkan username"
                                    autocomplete="username"
                                    required
                                >
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">
                                    Password
                                </label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn btn-masuk w-100">
                                Masuk
                            </button>

                        </form>

                        <div class="login-footer-link">
                            Belum memiliki akun?
                            <a href="register.php">Daftar sebagai Peminjam</a>
                        </div>

                    </div>
                </div>

            </div>
        </section>

    </main>

    <footer class="footer-ipb mt-auto">
        <div class="container footer-content">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="footer-title">
                        <i class="bi bi-geo-alt-fill me-1"></i>
                        Bikes Shelter — Kampus IPB Dramaga
                    </div>
                    <div class="footer-info">
                        Jl. Raya Dramaga, Bogor 16680, Jawa Barat
                    </div>
                </div>

                <div class="col-md-6 text-md-end footer-right">
                    <div class="footer-info">
                        © <?= date('Y') ?> IPB Bike Shelter. IPB University.
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-gold-strip"></div>
    </footer>

</body>
</html>
