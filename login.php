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

                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-sm border border-white/25 text-xs font-semibold mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                    Pemantauan Kesehatan Berbasis Standar Resmi
                </div>

                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight mb-5">
                    Pantau Kesehatan Harian Berdasarkan Standar Resmi.
                </h1>
                <p class="text-brand-50/90 text-base max-w-lg leading-relaxed mb-8">
                    Catat berat badan, tekanan darah, gula darah, durasi tidur, dan konsumsi air. Dapatkan analisis tren serta peringatan otomatis berbasis pedoman <strong>WHO</strong> & <strong>Kemenkes RI</strong>.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-lg">
                    <div class="bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-4 shadow-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-brand-100">Tekanan Darah</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-400/25 text-white border border-emerald-200/30">Optimal WHO</span>
                        </div>
                        <div class="font-display text-2xl font-bold">118/76 <span class="text-xs font-normal text-brand-100">mmHg</span></div>
                        <div class="mt-2.5 h-1.5 w-full bg-white/20 rounded-full overflow-hidden">
                            <div class="h-full w-3/5 bg-emerald-300 rounded-full"></div>
                        </div>
                    </div>

                    <div class="bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-4 shadow-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-brand-100">Indeks Massa Tubuh</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-400/25 text-white border border-emerald-200/30">Normal</span>
                        </div>
                        <div class="font-display text-2xl font-bold">22,8 <span class="text-xs font-normal text-brand-100">kg/m²</span></div>
                        <p class="text-[11px] text-brand-100 mt-1.5">Dihitung otomatis dari tinggi badan</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-8 mt-8 border-t border-white/20 flex flex-wrap items-center justify-between gap-2 text-xs text-brand-100">
                <span>Demo User: rina@email.com (password)</span>
                <span>Demo Admin: admin@goturhealth.id (password)</span>
            </div>
        </div>

        <div class="lg:col-span-6 flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/50 p-7 sm:p-9 animate-page">
                <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-2xl mb-7">
                    <a href="login.php" class="py-2.5 text-sm font-semibold rounded-xl bg-white text-brand-700 shadow-sm text-center transition-all">
                        Masuk
                    </a>
                    <a href="register.php" class="py-2.5 text-sm font-semibold rounded-xl text-slate-600 hover:text-slate-900 text-center transition-all">
                        Daftar Akun
                    </a>
                </div>

                <div class="mb-6">
                    <h2 class="font-display text-2xl font-bold text-slate-900">Selamat Datang Kembali</h2>
                    <p class="text-sm text-slate-500 mt-1">Masuk untuk mencatat log harian dan memantau progres kesehatanmu.</p>
                </div>

                <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses'): ?>
                    <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>Pendaftaran berhasil! Silakan masuk menggunakan akun barumu.</span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['logout']) && $_GET['logout'] === 'sukses'): ?>
                    <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>Anda telah berhasil keluar dari sesi.</span>
                    </div>
                <?php endif; ?>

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

                <form method="POST" action="login.php" class="space-y-4" novalidate>
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>" required class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required class="w-full pl-10 pr-11 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all" />
                            <button type="button" onclick="toggleSandi('password', this)" class="absolute right-3 top-2.5 text-slate-400 hover:text-brand-600 p-0.5 transition-colors" aria-label="Tampilkan sandi">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-0.5">
                        <input type="checkbox" id="remember_me" name="remember_me" <?= $remember_checked ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 cursor-pointer" />
                        <label for="remember_me" class="text-xs font-medium text-slate-600 cursor-pointer select-none">Remember me</label>
                    </div>

                    <button type="submit" class="btn-smooth w-full py-3 px-4 bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm rounded-xl shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
                    Belum punya akun? <a href="register.php" class="text-brand-600 hover:text-brand-700 font-semibold">Daftar sekarang</a>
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