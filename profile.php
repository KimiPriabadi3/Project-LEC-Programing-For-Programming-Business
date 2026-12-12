<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$errors = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $tgl = $_POST['tanggal_lahir'] ?? '';
    $jk = $_POST['jenis_kelamin'] ?? '';
    $tinggi = trim($_POST['tinggi_badan'] ?? '');

    if ($nama === '' || strlen($nama) < 3) {
        $errors[] = "Nama lengkap minimal 3 karakter.";
    }
    if ($tgl === '') {
        $errors[] = "Tanggal lahir wajib diisi.";
    } else {
        $min_tgl = date('Y-m-d', strtotime('-120 years'));
        $max_tgl = date('Y-m-d', strtotime('-10 years'));
        if ($tgl < $min_tgl or $tgl > $max_tgl) {
            $errors[] = "Tanggal lahir harus berada di antara tahun " . date('Y', strtotime($min_tgl)) . " hingga " . date('Y', strtotime($max_tgl)) . ".";
        }
    }
    if ($jk !== 'L' && $jk !== 'P') {
        $errors[] = "Jenis kelamin tidak valid.";
    }
    if ($tinggi === '' || !is_numeric($tinggi) || (float) $tinggi < 100 || (float) $tinggi > 250) {
        $errors[] = "Tinggi badan harus antara 100 cm hingga 250 cm.";
    }

    if (empty($errors)) {
        $tinggi_f = (float) $tinggi;
        $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, tanggal_lahir = ?, jenis_kelamin = ?, tinggi_badan = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "sssdi", $nama, $tgl, $jk, $tinggi_f, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['nama_lengkap'] = $nama;
            $sukses = "Data profil berhasil diperbarui.";
        }
        mysqli_stmt_close($stmt);
    }
}

$stmt_u = mysqli_prepare($conn, "SELECT nama_lengkap, email, tanggal_lahir, jenis_kelamin, tinggi_badan FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
mysqli_stmt_close($stmt_u);

$usia = (new DateTime())->diff(new DateTime($profil['tanggal_lahir']))->y;
$q_ref = mysqli_query(
    $conn,
    "SELECT rr.*, mt.nama_metrik, mt.satuan
     FROM reference_ranges rr
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     ORDER BY mt.metric_id ASC, rr.usia_min ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil & Standar - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Pengaturan Akun</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Profil & Standar Referensi</h1>
                <p class="text-sm text-slate-500 mt-0.5">Perbarui data profil fisik untuk keakuratan perhitungan IMT dan ambang batas medis.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 soft-card p-6 self-start">
                    <div class="flex items-center gap-3.5 pb-5 mb-5 border-b border-slate-100">
                        <div class="w-12 h-12 rounded-2xl bg-brand-600 text-white font-display font-bold text-lg flex items-center justify-center">
                            <?= strtoupper(substr($profil['nama_lengkap'], 0, 1)) ?>
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-slate-900"><?= htmlspecialchars($profil['nama_lengkap']) ?></h2>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($profil['email']) ?> · Usia <?= $usia ?> tahun</p>
                        </div>
                    </div>

                    <form method="POST" action="profile.php" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($profil['nama_lengkap']) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($profil['tanggal_lahir']) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="L" <?= $profil['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= $profil['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tinggi Badan (cm)</label>
                            <input type="number" step="0.1" name="tinggi_badan" value="<?= htmlspecialchars($profil['tinggi_badan']) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <button type="submit" class="btn-smooth w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            Simpan Perubahan Profil
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-7 soft-card p-6">
                    <div class="mb-4">
                        <h2 class="font-display text-lg font-bold text-slate-900">Tabel Referensi Standar Medis</h2>
                        <p class="text-xs text-slate-500">Acuan nilai normal resmi WHO & Kemenkes RI yang terdaftar di sistem.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-3">Metrik</th>
                                    <th class="py-3 px-3">Kelompok</th>
                                    <th class="py-3 px-3">Batas Normal</th>
                                    <th class="py-3 px-3">Sumber</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php while ($r = mysqli_fetch_assoc($q_ref)): ?>
                                    <tr class="hover:bg-slate-50/80">
                                        <td class="py-3 px-3 font-semibold text-slate-800"><?= htmlspecialchars($r['nama_metrik']) ?></td>
                                        <td class="py-3 px-3 text-slate-500"><?= htmlspecialchars($r['jenis_kelamin']) ?> (<?= (int) $r['usia_min'] ?>–<?= (int) $r['usia_maks'] ?> th)</td>
                                        <td class="py-3 px-3 font-semibold text-brand-700"><?= $r['nilai_min'] ?> – <?= $r['nilai_maks'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                        <td class="py-3 px-3 text-slate-600"><?= htmlspecialchars($r['sumber']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>