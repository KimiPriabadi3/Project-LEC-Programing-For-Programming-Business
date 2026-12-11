<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$total_user = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM users WHERE role = 'user'"))['jml'];
$user_aktif = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM users WHERE role = 'user' AND status_akun = 'aktif'"))['jml'];
$user_nonaktif = $total_user - $user_aktif;
$total_logs = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM health_logs"))['jml'];
$total_refs = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM reference_ranges"))['jml'];
$total_alerts = (int) mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM alerts"))['jml'];

$q_recent_users = mysqli_query($conn, "SELECT nama_lengkap, email, jenis_kelamin, status_akun, created_at FROM users WHERE role = 'user' ORDER BY user_id DESC LIMIT 5");
$q_recent_refs = mysqli_query(
    $conn,
    "SELECT rr.nilai_min, rr.nilai_maks, rr.sumber, mt.nama_metrik, mt.satuan
     FROM reference_ranges rr
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     ORDER BY rr.range_id DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_admin.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-7 animate-page">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Ikhtisar Platform</p>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Ringkasan Sistem</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Statistik pengguna, standar referensi kesehatan, dan aktivitas log sistem.</p>
                </div>
                <a href="admin_references.php" class="btn-smooth inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-lg shadow-brand-600/20">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Kelola Standar Referensi</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-500">Total Pengguna</span>
                        <div class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </div>
                    </div>
                    <div class="font-display text-3xl font-bold text-slate-900"><?= $total_user ?></div>
                    <p class="text-xs text-slate-500 mt-1.5">
                        <span class="text-emerald-600 font-semibold"><?= $user_aktif ?> aktif</span> · <?= $user_nonaktif ?> nonaktif
                    </p>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-500">Standar Referensi</span>
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <i data-lucide="book-open-check" class="w-4 h-4"></i>
                        </div>
                    </div>
                    <div class="font-display text-3xl font-bold text-slate-900"><?= $total_refs ?></div>
                    <p class="text-xs text-slate-500 mt-1.5">Parameter WHO & Kemenkes RI</p>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-500">Total Log Tercatat</span>
                        <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                        </div>
                    </div>
                    <div class="font-display text-3xl font-bold text-slate-900"><?= $total_logs ?></div>
                    <p class="text-xs text-slate-500 mt-1.5">Akumulasi catatan kesehatan</p>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-slate-500">Peringatan Terpicu</span>
                        <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                            <i data-lucide="bell-ring" class="w-4 h-4"></i>
                        </div>
                    </div>
                    <div class="font-display text-3xl font-bold text-slate-900"><?= $total_alerts ?></div>
                    <p class="text-xs text-slate-500 mt-1.5">Notifikasi anomali otomatis</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 soft-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display text-lg font-bold text-slate-900">Pengguna Terbaru</h2>
                        <a href="admin_users.php" class="text-xs font-semibold text-brand-600 hover:underline">Lihat Semua &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-3">Nama</th>
                                    <th class="py-3 px-3">Gender</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3 text-right">Terdaftar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php if (mysqli_num_rows($q_recent_users) > 0): ?>
                                    <?php while ($u = mysqli_fetch_assoc($q_recent_users)): ?>
                                        <tr class="hover:bg-slate-50/80">
                                            <td class="py-3 px-3">
                                                <span class="font-semibold text-slate-800 block"><?= htmlspecialchars($u['nama_lengkap']) ?></span>
                                                <span class="text-slate-400"><?= htmlspecialchars($u['email']) ?></span>
                                            </td>
                                            <td class="py-3 px-3 text-slate-600"><?= $u['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                                            <td class="py-3 px-3">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $u['status_akun'] === 'aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                                    <?= ucfirst($u['status_akun']) ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-right text-slate-500"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="py-6 text-center text-slate-400">Belum ada pengguna terdaftar.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="lg:col-span-5 soft-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display text-lg font-bold text-slate-900">Standar Referensi Aktif</h2>
                        <a href="admin_references.php" class="text-xs font-semibold text-brand-600 hover:underline">Kelola &rarr;</a>
                    </div>
                    <div class="space-y-3">
                        <?php while ($r = mysqli_fetch_assoc($q_recent_refs)): ?>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs font-bold text-slate-800 block"><?= htmlspecialchars($r['nama_metrik']) ?></span>
                                    <span class="text-[11px] text-slate-500"><?= htmlspecialchars($r['sumber']) ?></span>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-brand-700 whitespace-nowrap">
                                    <?= $r['nilai_min'] ?>–<?= $r['nilai_maks'] ?> <?= htmlspecialchars($r['satuan']) ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>