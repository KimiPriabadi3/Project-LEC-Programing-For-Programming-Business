<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('user');

$user_id = $_SESSION['user_id'];
$errors = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_profil') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $tinggi_badan = trim($_POST['tinggi_badan'] ?? '');

        if ($nama === '' || strlen($nama) < 3) {
            $errors[] = "Nama lengkap wajib diisi minimal 3 karakter.";
        }

        if ($tanggal_lahir === '') {
            $errors[] = "Tanggal lahir wajib diisi.";
        } else {
            $tgl_obj = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
            $hari_ini = new DateTime();
            if (!$tgl_obj || $tgl_obj > $hari_ini || $hari_ini->diff($tgl_obj)->y < 18) {
                $errors[] = "Tanggal lahir tidak valid atau usia kurang dari 18 tahun.";
            }
        }

        if ($jenis_kelamin !== 'L' && $jenis_kelamin !== 'P') {
            $errors[] = "Jenis kelamin tidak valid.";
        }

        if ($tinggi_badan === '' || !is_numeric($tinggi_badan) || $tinggi_badan < 100 || $tinggi_badan > 250) {
            $errors[] = "Tinggi badan harus antara 100 sampai 250 cm.";
        }

        if (empty($errors)) {
            $tinggi_float = (float) $tinggi_badan;
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users SET nama_lengkap = ?, tanggal_lahir = ?, jenis_kelamin = ?, tinggi_badan = ? WHERE user_id = ?"
            );
            mysqli_stmt_bind_param($stmt, "sssdi", $nama, $tanggal_lahir, $jenis_kelamin, $tinggi_float, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['nama_lengkap'] = $nama;
                $sukses = "Data profil berhasil diperbarui.";
            } else {
                $errors[] = "Gagal memperbarui profil.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'ganti_password') {
        $pass_lama = $_POST['password_lama'] ?? '';
        $pass_baru = $_POST['password_baru'] ?? '';
        $pass_konfirmasi = $_POST['konfirmasi_password'] ?? '';

        $q_pw = mysqli_query($conn, "SELECT password_hash FROM users WHERE user_id = $user_id LIMIT 1");
        $row_pw = mysqli_fetch_assoc($q_pw);

        if (!password_verify($pass_lama, $row_pw['password_hash'])) {
            $errors[] = "Kata sandi lama tidak sesuai.";
        } elseif (strlen($pass_baru) < 8) {
            $errors[] = "Kata sandi baru minimal harus 8 karakter.";
        } elseif ($pass_baru !== $pass_konfirmasi) {
            $errors[] = "Konfirmasi kata sandi baru tidak cocok.";
        } else {
            $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
            $stmt_pw = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt_pw, "si", $hash_baru, $user_id);
            if (mysqli_stmt_execute($stmt_pw)) {
                $sukses = "Kata sandi berhasil diubah.";
            } else {
                $errors[] = "Gagal mengubah kata sandi.";
            }
            mysqli_stmt_close($stmt_pw);
        }
    }
}

$q_user = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id LIMIT 1");
$profil = mysqli_fetch_assoc($q_user);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_user.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Profil Pengguna</h1>
                    <p>Perbarui data fisik Anda agar kalkulasi IMT dan batas referensi tetap akurat.</p>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($sukses !== ''): ?>
                <div class="alert-success"><?= htmlspecialchars($sukses) ?></div>
            <?php endif; ?>

            <div class="two-col-grid">
                <div class="panel-card">
                    <h2>Informasi Pribadi</h2>
                    <form method="POST" action="profile.php" novalidate>
                        <input type="hidden" name="aksi" value="update_profil">

                        <div class="form-group">
                            <label>Email Terdaftar (Tidak dapat diubah)</label>
                            <input type="email" value="<?= htmlspecialchars($profil['email']) ?>" disabled>
                        </div>

                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($profil['nama_lengkap']) ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir</label>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($profil['tanggal_lahir']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="jenis_kelamin">Jenis Kelamin</label>
                                <select id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="L" <?= $profil['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= $profil['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="tinggi_badan">Tinggi Badan (cm)</label>
                            <input type="number" step="0.1" id="tinggi_badan" name="tinggi_badan" value="<?= htmlspecialchars($profil['tinggi_badan']) ?>" required>
                        </div>

                        <button type="submit" class="btn-primary">Simpan Perubahan Profil</button>
                    </form>
                </div>

                <div class="panel-card">
                    <h2>Keamanan Akun</h2>
                    <form method="POST" action="profile.php" novalidate>
                        <input type="hidden" name="aksi" value="ganti_password">

                        <div class="form-group">
                            <label for="password_lama">Kata Sandi Lama</label>
                            <input type="password" id="password_lama" name="password_lama" required>
                        </div>

                        <div class="form-group">
                            <label for="password_baru">Kata Sandi Baru</label>
                            <input type="password" id="password_baru" name="password_baru" placeholder="Minimal 8 karakter" required>
                        </div>

                        <div class="form-group">
                            <label for="konfirmasi_password">Ulangi Kata Sandi Baru</label>
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" required>
                        </div>

                        <button type="submit" class="btn-primary">Perbarui Kata Sandi</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>