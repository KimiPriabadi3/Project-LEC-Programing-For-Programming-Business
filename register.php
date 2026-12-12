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

$min_tgl_batas = date('Y-m-d', strtotime('-120 years'));
$max_tgl_batas = date('Y-m-d', strtotime('-18 years'));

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
    } elseif (strlen($nama) < 3 or strlen($nama) > 100) {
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
        if (!$tgl_obj or $tgl_obj->format('Y-m-d') !== $tanggal_lahir) {
            $errors[] = "Format tanggal lahir tidak valid.";
        } elseif ($tgl_obj > $hari_ini) {
            $errors[] = "Tanggal lahir tidak boleh melebihi hari ini.";
        } else {
            $usia = $hari_ini->diff($tgl_obj)->y;
            if ($usia < 18 or $usia > 120) {
                $errors[] = "Usia pengguna harus berada di antara 18 hingga 120 tahun.";
            }
        }
    }

    if ($jenis_kelamin !== 'L' and $jenis_kelamin !== 'P') {
        $errors[] = "Silakan pilih jenis kelamin yang valid.";
    }

    if ($tinggi_badan === '') {
        $errors[] = "Tinggi badan wajib diisi.";
    } elseif (!is_numeric($tinggi_badan) or $tinggi_badan < 100 or $tinggi_badan > 250) {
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
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased min-h-screen bg-slate-50">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-6 bg-gradient-to-br from-brand-700 via-brand-600 to-emerald-500 text-white p-8 sm:p-12 lg:p-16 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
            <div class="absolute bottom-0 right-0 w-96 h-96 rounded-full bg-emerald-900/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center border border-white/30 shadow-lg">
                        <i data-lucide="activity" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <span class="font-display font-bold text-xl tracking-tight block">Got’ ur Health!</span>
                        <span class="text-xs text-brand-100">Personal Health & Wellness Tracker</span>
                    </div>
                </div>

                <h1 class="font-display text-3xl sm:text-4xl font-extrabold leading-tight mb-5">
                    Mulai Pantau Kesehatan Pribadimu Secara Terstruktur
                </h1>
                <p class="text-brand-50/90 text-base max-w-lg leading-relaxed mb-8">
                    Data profil seperti usia, jenis kelamin, dan tinggi badan digunakan untuk menghitung Indeks Massa Tubuh (IMT) serta mencocokkan metrik harian dengan standar resmi <strong>WHO</strong> dan <strong>Kemenkes RI</strong>.
                </p>

                <div class="space-y-3 max-w-md text-sm">
                    <div class="flex items-center gap-3 bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-3.5">
                        <span class="w-7 h-7 rounded-xl bg-white/20 flex items-center justify-center font-bold text-xs shrink-0">1</span>
                        <span>Catat metrik kesehatan harian dalam satu tempat</span>
                    </div>
                    <div class="flex items-center gap-3 bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-3.5">
                        <span class="w-7 h-7 rounded-xl bg-white/20 flex items-center justify-center font-bold text-xs shrink-0">2</span>
                        <span>Evaluasi otomatis jika nilai keluar dari batas normal</span>
                    </div>
                    <div class="flex items-center gap-3 bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-3.5">
                        <span class="w-7 h-7 rounded-xl bg-white/20 flex items-center justify-center font-bold text-xs shrink-0">3</span>
                        <span>Pantau grafik tren berkala & target pribadi</span>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-8 mt-8 border-t border-white/20 text-xs text-brand-100">
                Catatan: Aplikasi ini berfungsi sebagai alat pemantauan mandiri, bukan pengganti diagnosis tenaga medis.
            </div>
        </div>

        <div class="lg:col-span-6 flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-lg bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/50 p-7 sm:p-9 animate-page">
                <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-2xl mb-7">
                    <a href="login.php" class="py-2.5 text-sm font-semibold rounded-xl text-slate-600 hover:text-slate-900 text-center transition-all">
                        Masuk
                    </a>
                    <a href="register.php" class="py-2.5 text-sm font-semibold rounded-xl bg-white text-brand-700 shadow-sm text-center transition-all">
                        Daftar Akun
                    </a>
                </div>

                <div class="mb-5">
                    <h2 class="font-display text-2xl font-bold text-slate-900">Buat Akun Baru</h2>
                    <p class="text-sm text-slate-500 mt-1">Data profil digunakan untuk menyesuaikan batas referensi usia, jenis kelamin, dan IMT.</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="mb-5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                        <?php foreach ($errors as $err): ?>
                            <div class="flex items-center gap-2">
                                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                                <span><?= htmlspecialchars($err) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" class="space-y-4" novalidate>
                    <div>
                        <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                        <div class="relative">
                            <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Rina Maharani" value="<?= htmlspecialchars($nama) ?>" required class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>" required class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" min="<?= $min_tgl_batas ?>" max="<?= $max_tgl_batas ?>" value="<?= htmlspecialchars($tanggal_lahir) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                        </div>

                        <div>
                            <label for="tinggi_badan" class="block text-xs font-semibold text-slate-700 mb-1.5">Tinggi Badan (cm)</label>
                            <div class="relative">
                                <input type="number" step="0.1" id="tinggi_badan" name="tinggi_badan" placeholder="165" value="<?= htmlspecialchars($tinggi_badan) ?>" required class="w-full pl-3.5 pr-11 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                                <span class="text-xs font-semibold text-slate-400 absolute right-3.5 top-3">cm</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" name="jenis_kelamin" value="L" <?= $jenis_kelamin === 'L' ? 'checked' : '' ?> class="peer sr-only" />
                                <div class="py-2.5 px-4 rounded-xl border border-slate-200 bg-slate-50 text-sm font-medium text-slate-600 text-center peer-checked:bg-brand-50 peer-checked:border-brand-600 peer-checked:text-brand-700 peer-checked:font-semibold transition-all">
                                    Laki-laki
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="jenis_kelamin" value="P" <?= $jenis_kelamin === 'P' ? 'checked' : '' ?> class="peer sr-only" />
                                <div class="py-2.5 px-4 rounded-xl border border-slate-200 bg-slate-50 text-sm font-medium text-slate-600 text-center peer-checked:bg-brand-50 peer-checked:border-brand-600 peer-checked:text-brand-700 peer-checked:font-semibold transition-all">
                                    Perempuan
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                            <div class="relative">
                                <input type="password" id="password" name="password" placeholder="Min. 8 karakter" required class="w-full pl-3.5 pr-10 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                                <button type="button" onclick="toggleSandi('password', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-brand-600 transition-colors">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="konfirmasi_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Sandi</label>
                            <div class="relative">
                                <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi sandi" required class="w-full pl-3.5 pr-10 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                                <button type="button" onclick="toggleSandi('konfirmasi_password', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-brand-600 transition-colors">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-smooth w-full mt-2 py-3 px-4 bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm rounded-xl shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Daftar Sekarang</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
                    Sudah punya akun? <a href="login.php" class="text-brand-600 hover:text-brand-700 font-semibold">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        function toggleSandi(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<i data-lucide="eye-off" class="w-4 h-4"></i>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<i data-lucide="eye" class="w-4 h-4"></i>';
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>