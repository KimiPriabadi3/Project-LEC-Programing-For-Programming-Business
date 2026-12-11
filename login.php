<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors[] = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }

    if ($password === '') {
        $errors[] = "Kata sandi wajib diisi.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT user_id, nama_lengkap, email, password_hash, role, status_akun FROM users WHERE email = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status_akun'] === 'nonaktif') {
                $errors[] = "Akun Anda sedang dinonaktifkan oleh administrator.";
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            }
        } else {
            $errors[] = "Email atau kata sandi yang Anda masukkan salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Got’ ur Health!</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-banner">
            <div>
                <span class="brand-badge">Got’ ur Health!</span>
                <h1>Selamat Datang Kembali</h1>
                <p>Pantau perkembangan berat badan, tekanan darah, gula darah puasa, durasi tidur, dan konsumsi air harianmu dengan mudah.</p>
                <ul class="banner-list">
                    <li><span>✓</span> Evaluasi otomatis sesuai usia & jenis kelamin</li>
                    <li><span>✓</span> Grafik perkembangan kesehatan berkala</li>
                    <li><span>✓</span> Pengingat saat metrik di luar batas normal</li>
                </ul>
            </div>
            <p style="font-size: 12px; opacity: 0.85;">Akun Demo User: rina@email.com | Sandi: password</p>
        </div>

        <div class="auth-form-box">
            <h2>Masuk ke Akun</h2>
            <p class="auth-subtitle">Silakan masukkan email dan kata sandi terdaftar.</p>

            <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses'): ?>
                <div class="alert-success">
                    Pendaftaran berhasil! Silakan masuk menggunakan akun barumu.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'sukses'): ?>
                <div class="alert-success">
                    Anda telah berhasil keluar dari sesi.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
                </div>

                <button type="submit" class="btn-primary">Masuk</button>
            </form>

            <div class="auth-footer">
                Belum punya akun? <a href="register.php">Daftar sekarang</a>
            </div>
        </div>
    </div>
</body>
</html>