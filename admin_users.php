<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $status_baru = $_POST['status_baru'] ?? '';
    if ($uid > 0 && in_array($status_baru, ['aktif', 'nonaktif'])) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status_akun = ? WHERE user_id = ? AND role = 'user'");
        mysqli_stmt_bind_param($stmt, "si", $status_baru, $uid);
        if (mysqli_stmt_execute($stmt)) {
            $sukses = "Status akun pengguna berhasil diperbarui menjadi " . $status_baru . ".";
        }
        mysqli_stmt_close($stmt);
    }
}

$cari = trim($_GET['cari'] ?? '');
$status_filter = $_GET['status'] ?? '';

$where = "WHERE role = 'user'";
if ($cari !== '') {
    $esc = mysqli_real_escape_string($conn, $cari);
    $where .= " AND (nama_lengkap LIKE '%$esc%' OR email LIKE '%$esc%')";
}
if ($status_filter === 'aktif' || $status_filter === 'nonaktif') {
    $where .= " AND status_akun = '$status_filter'";
}

$q_users = mysqli_query(
    $conn,
    "SELECT u.*, (SELECT COUNT(*) FROM health_logs hl WHERE hl.user_id = u.user_id) AS jml_log
     FROM users u $where ORDER BY u.user_id DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_admin.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Kontrol Akses</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Manajemen Pengguna</h1>
                <p class="text-sm text-slate-500 mt-0.5">Kelola status aktivasi akun pengguna yang terdaftar pada sistem.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <div class="soft-card p-6">
                <form method="GET" action="admin_users.php" class="flex flex-col sm:flex-row gap-3 mb-6">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari nama lengkap atau email..." class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                    </div>
                    <select name="status" class="px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= $status_filter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $status_filter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                    <button type="submit" class="btn-smooth px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl cursor-pointer">
                        Terapkan
                    </button>
                    <?php if ($cari !== '' || $status_filter !== ''): ?>
                        <a href="admin_users.php" class="px-4 py-2.5 text-sm text-slate-500 hover:text-slate-800 flex items-center justify-center">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-3 px-3">Pengguna</th>
                                <th class="py-3 px-3">Profil Fisik</th>
                                <th class="py-3 px-3">Total Log</th>
                                <th class="py-3 px-3">Status Akun</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if (mysqli_num_rows($q_users) > 0): ?>
                                <?php while ($u = mysqli_fetch_assoc($q_users)): ?>
                                    <?php
                                        $usia_u = (new DateTime())->diff(new DateTime($u['tanggal_lahir']))->y;
                                        $aktif = ($u['status_akun'] === 'aktif');
                                    ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3.5 px-3">
                                            <span class="font-semibold text-slate-900 block"><?= htmlspecialchars($u['nama_lengkap']) ?></span>
                                            <span class="text-xs text-slate-400"><?= htmlspecialchars($u['email']) ?></span>
                                        </td>
                                        <td class="py-3.5 px-3 text-xs text-slate-600">
                                            <?= $u['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> · <?= $usia_u ?> th · <?= number_format((float) $u['tinggi_badan'], 1) ?> cm
                                        </td>
                                        <td class="py-3.5 px-3 text-xs font-semibold text-slate-700">
                                            <?= (int) $u['jml_log'] ?> catatan
                                        </td>
                                        <td class="py-3.5 px-3">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $aktif ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                                <?= ucfirst($u['status_akun']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3 text-right">
                                            <form method="POST" action="admin_users.php" class="inline">
                                                <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                                <?php if ($aktif): ?>
                                                    <input type="hidden" name="status_baru" value="nonaktif">
                                                    <button type="submit" onclick="return confirm('Nonaktifkan akun pengguna ini?')" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors cursor-pointer">
                                                        Nonaktifkan
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="status_baru" value="aktif">
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition-colors cursor-pointer">
                                                        Aktifkan
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-xs text-slate-400">Tidak ada pengguna yang sesuai kriteria pencarian.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>