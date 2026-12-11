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
$nama = '';
$email = '';
$tanggal_lahir = '';
$jenis_kelamin = '';
$tinggi_badan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $tinggi_badan = trim($_POST['tinggi_badan'] ?? '');

    if ($nama === '') {
        $errors[] = "Nama lengkap wajib diisi.";
    } elseif (strlen($nama) < 3 || strlen($nama) > 100) {
        $errors[] = "Nama lengkap harus antara 3 sampai 100 karakter.";
    }

    if ($email === '') {
        $errors[] = "Alamat email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    } else {
        $stmt_cek = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $email);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);
        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $errors[] = "Email ini sudah terdaftar. Silakan gunakan email lain atau langsung masuk.";
        }
        mysqli_stmt_close($stmt_cek);
    }

    if ($password === '') {
        $errors[] = "Kata sandi wajib diisi.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Kata sandi minimal harus 8 karakter.";
    }

    if ($password !== $konfirmasi) {
        $errors[] = "Konfirmasi kata sandi tidak cocok.";
    }

    if ($tanggal_lahir === '') {
        $errors[] = "Tanggal lahir wajib diisi.";
    } else {
        $tgl_obj = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
        $hari_ini = new DateTime();
        if (!$tgl_obj || $tgl_obj->format('Y-m-d') !== $tanggal_lahir) {
            $errors[] = "Format tanggal lahir tidak valid.";
        } elseif ($tgl_obj > $hari_ini) {
            $errors[] = "Tanggal lahir tidak boleh melebihi hari ini.";
        } else {
            $usia = $hari_ini->diff($tgl_obj)->y;
            if ($usia < 18) {
                $errors[] = "Aplikasi ini ditujukan untuk pengguna berusia minimal 18 tahun.";
            }
        }
    }

    if ($jenis_kelamin !== 'L' && $jenis_kelamin !== 'P') {
        $errors[] = "Silakan pilih jenis kelamin yang valid.";
    }

    if ($tinggi_badan === '') {
        $errors[] = "Tinggi badan wajib diisi.";
    } elseif (!is_numeric($tinggi_badan) || $tinggi_badan < 100 || $tinggi_badan > 250) {
        $errors[] = "Tinggi badan harus berupa angka antara 100 cm hingga 250 cm.";
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $tinggi_float = (float) $tinggi_badan;

        $stmt_insert = mysqli_prepare(
            $conn,
            "INSERT INTO users (nama_lengkap, email, password_hash, tanggal_lahir, jenis_kelamin, tinggi_badan, role, status_akun)
             VALUES (?, ?, ?, ?, ?, ?, 'user', 'aktif')"
        );
        mysqli_stmt_bind_param($stmt_insert, "sssssd", $nama, $email, $hash, $tanggal_lahir, $jenis_kelamin, $tinggi_float);

        if (mysqli_stmt_execute($stmt_insert)) {
            mysqli_stmt_close($stmt_insert);
            header("Location: login.php?daftar=sukses");
            exit;
        } else {
            $errors[] = "Terjadi kesalahan saat menyimpan akun. Silakan coba lagi.";
            mysqli_stmt_close($stmt_insert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Got’ ur Health!</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-banner">
            <div>
                <span class="brand-badge">Got’ ur Health!</span>
                <h1>Mulai Pantau Kesehatan Pribadimu Secara Terstruktur</h1>
                <p>Data profil dasar seperti usia, jenis kelamin, dan tinggi badan digunakan untuk menghitung Indeks Massa Tubuh (IMT) serta mencocokkan metrik harian dengan standar resmi WHO dan Kemenkes RI.</p>
                <ul class="banner-list">
                    <li><span>1</span> Catat 5 metrik kesehatan harian dalam satu tempat</li>
                    <li><span>2</span> Evaluasi otomatis di luar batas normal</li>
                    <li><span>3</span> Pantau grafik tren dan target pribadi</li>
                </ul>
            </div>
            <p style="font-size: 12px; opacity: 0.85;">Catatan: Aplikasi ini berfungsi sebagai alat pemantauan mandiri, bukan pengganti diagnosis medis.</p>
        </div>

        <div class="auth-form-box">
            <h2>Buat Akun Baru</h2>
            <p class="auth-subtitle">Lengkapi data dirimu untuk mulai mencatat metrik kesehatan.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Rina Maharani" value="<?= htmlspecialchars($nama) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="tanggal_lahir">Tanggal Lahir</label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($tanggal_lahir) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="jenis_kelamin">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required>
                            <option value="">Pilih jenis kelamin</option>
                            <option value="L" <?= $jenis_kelamin === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= $jenis_kelamin === 'P' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="tinggi_badan">Tinggi Badan (cm)</label>
                    <input type="number" step="0.1" id="tinggi_badan" name="tinggi_badan" placeholder="Contoh: 165.5" value="<?= htmlspecialchars($tinggi_badan) ?>" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <div class="password-box">
                            <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required>
                            <button type="button" class="toggle-eye" onclick="toggleSandi('password', this)" aria-label="Tampilkan sandi">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="konfirmasi_password">Ulangi Kata Sandi</label>
                        <div class="password-box">
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ketik ulang sandi" required>
                            <button type="button" class="toggle-eye" onclick="toggleSandi('konfirmasi_password', this)" aria-label="Tampilkan konfirmasi sandi">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Daftar Sekarang</button>
            </form>

            <div class="auth-footer">
                Sudah punya akun? <a href="login.php">Masuk di sini</a>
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