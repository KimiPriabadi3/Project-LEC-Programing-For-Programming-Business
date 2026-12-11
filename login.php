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
$email = $_COOKIE['remember_email'] ?? '';
$remember_checked = isset($_COOKIE['remember_email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);
    $remember_checked = $remember;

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
                if ($remember) {
                    setcookie('remember_email', $user['email'], time() + (86400 * 30), "/");
                } else {
                    setcookie('remember_email', '', time() - 3600, "/");
                }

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
    <link rel="stylesheet" href="auth.css">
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
                    <div class="password-box">
                        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
                        <button type="button" class="toggle-eye" onclick="toggleSandi('password', this)" aria-label="Tampilkan sandi">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="remember-row">
                    <input type="checkbox" id="remember_me" name="remember_me" <?= $remember_checked ? 'checked' : '' ?>>
                    <label for="remember_me">Remember me (Ingat email saya)</label>
                </div>

                <button type="submit" class="btn-primary">Masuk</button>
            </form>

            <div class="auth-footer">
                Belum punya akun? <a href="register.php">Daftar sekarang</a>
            </div>
        </div>
    </div>

    <script>
        function toggleSandi(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            }
        }
    </script>
</body>
</html>