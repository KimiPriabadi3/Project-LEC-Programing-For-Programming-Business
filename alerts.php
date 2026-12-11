<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'baca_satu') {
        $aid = (int) ($_POST['alert_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE alerts SET is_read = 1 WHERE alert_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $aid, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $sukses = "Peringatan ditandai sudah dibaca.";
    } elseif ($aksi === 'baca_semua') {
        mysqli_query($conn, "UPDATE alerts SET is_read = 1 WHERE user_id = $user_id");
        $sukses = "Seluruh peringatan ditandai sudah dibaca.";
    }
}

$q_alerts = mysqli_query(
    $conn,
    "SELECT a.*, mt.nama_metrik, rr.sumber
     FROM alerts a
     JOIN reference_ranges rr ON a.range_id = rr.range_id
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     WHERE a.user_id = $user_id
     ORDER BY a.is_read ASC, a.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peringatan Kesehatan - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-5xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Pemantauan Otomatis</p>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Pusat Peringatan Kesehatan</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Notifikasi otomatis saat nilai log berada di luar rentang normal WHO & Kemenkes RI.</p>
                </div>

                <form method="POST" action="alerts.php">
                    <input type="hidden" name="aksi" value="baca_semua">
                    <button type="submit" class="btn-smooth px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 rounded-xl shadow-2xs cursor-pointer">
                        Tandai Semua Sudah Dibaca
                    </button>
                </form>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <div class="space-y-3">
                <?php if (mysqli_num_rows($q_alerts) > 0): ?>
                    <?php while ($al = mysqli_fetch_assoc($q_alerts)): ?>
                        <?php $baru = ((int) $al['is_read'] === 0); ?>
                        <div class="soft-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= $baru ? 'border-l-4 border-l-rose-500 bg-rose-50/30' : 'opacity-80' ?>">
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl <?= $baru ? 'bg-rose-100 text-rose-600' : 'bg-slate-100 text-slate-500' ?> flex items-center justify-center shrink-0 mt-0.5">
                                    <i data-lucide="<?= $baru ? 'alert-triangle' : 'bell-ring' ?>" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="text-xs font-bold text-slate-800"><?= htmlspecialchars($al['nama_metrik']) ?></span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold <?= $al['kategori'] === 'terlalu_tinggi' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' ?>">
                                            <?= $al['kategori'] === 'terlalu_tinggi' ? 'Terlalu Tinggi' : 'Terlalu Rendah' ?>
                                        </span>
                                        <?php if ($baru): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white">Baru</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-sm text-slate-800 leading-relaxed"><?= htmlspecialchars($al['pesan']) ?></p>
                                    <span class="text-[11px] text-slate-400 mt-1.5 block"><?= date('d M Y, H:i', strtotime($al['created_at'])) ?> WIB</span>
                                </div>
                            </div>

                            <?php if ($baru): ?>
                                <form method="POST" action="alerts.php" class="shrink-0">
                                    <input type="hidden" name="aksi" value="baca_satu">
                                    <input type="hidden" name="alert_id" value="<?= (int) $al['alert_id'] ?>">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                                        Tandai Dibaca
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="soft-card p-12 text-center space-y-2">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                            <i data-lucide="shield-check" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-display font-bold text-slate-800">Tidak Ada Peringatan Aktif</h3>
                        <p class="text-xs text-slate-500">Seluruh catatan metrik kesehatanmu berada di dalam batas normal.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>