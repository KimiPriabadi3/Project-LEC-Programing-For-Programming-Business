<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$errors = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $metric_id = (int) ($_POST['metric_id'] ?? 0);
        $judul = trim($_POST['judul_target'] ?? '');
        $nilai_raw = trim($_POST['nilai_target'] ?? '');
        $tgl_mulai = $_POST['tanggal_mulai'] ?? '';
        $tgl_selesai = $_POST['tanggal_selesai'] ?? '';

        if ($metric_id <= 0) {
            $errors[] = "Pilih metrik kesehatan target.";
        }
        if ($judul === '' or strlen($judul) < 3) {
            $errors[] = "Judul target minimal 3 karakter.";
        }
        if ($nilai_raw === '' or !is_numeric($nilai_raw) or (float) $nilai_raw <= 0) {
            $errors[] = "Nilai target wajib berupa angka positif.";
        }
        if ($tgl_mulai === '' or $tgl_selesai === '') {
            $errors[] = "Tanggal mulai dan tanggal selesai wajib diisi.";
        } elseif ($tgl_selesai < $tgl_mulai) {
            $errors[] = "Tanggal selesai tidak boleh sebelum tanggal mulai.";
        }

        if (empty($errors)) {
            $nilai_f = (float) $nilai_raw;
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO goals (user_id, metric_id, judul_target, nilai_target, tanggal_mulai, tanggal_selesai, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'aktif')"
            );
            mysqli_stmt_bind_param($stmt, "iisdss", $user_id, $metric_id, $judul, $nilai_f, $tgl_mulai, $tgl_selesai);
            if (mysqli_stmt_execute($stmt)) {
                $sukses = "Target kesehatan baru berhasil ditambahkan.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'selesai') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE goals SET status = 'tercapai' WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $sukses = "Target ditandai tercapai.";
    } elseif ($aksi === 'batal') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE goals SET status = 'dibatalkan' WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $sukses = "Target telah dibatalkan.";
    } elseif ($aksi === 'hapus') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM goals WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $sukses = "Target berhasil dihapus.";
    }
}

$q_metrics = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik != 'BMI' ORDER BY metric_id ASC");
$daftar_metrik = [];
while ($m = mysqli_fetch_assoc($q_metrics)) {
    $daftar_metrik[] = $m;
}

$latest_by_metric = [];
$q_latest = mysqli_query(
    $conn,
    "SELECT metric_id, nilai FROM health_logs
     WHERE log_id IN (SELECT MAX(log_id) FROM health_logs WHERE user_id = $user_id GROUP BY metric_id)"
);
while ($l = mysqli_fetch_assoc($q_latest)) {
    $latest_by_metric[(int) $l['metric_id']] = (float) $l['nilai'];
}

$q_goals = mysqli_query(
    $conn,
    "SELECT g.*, mt.nama_metrik, mt.satuan
     FROM goals g
     JOIN metric_types mt ON g.metric_id = mt.metric_id
     WHERE g.user_id = $user_id
     ORDER BY FIELD(g.status, 'aktif', 'tercapai', 'dibatalkan'), g.tanggal_selesai ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Kesehatan - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Perencanaan & Progres</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Target Kesehatan Pribadi</h1>
                <p class="text-sm text-slate-500 mt-0.5">Tetapkan sasaran kesehatan terukur dan pantau pencapaiannya berdasarkan catatan terbaru.</p>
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

            <div class="soft-card p-6">
                <h2 class="font-display text-lg font-bold text-slate-900 mb-4">Buat Target Baru</h2>
                <form method="POST" action="goals.php" class="space-y-4">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metrik Kesehatan</label>
                            <select name="metric_id" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="">Pilih metrik</option>
                                <?php foreach ($daftar_metrik as $m): ?>
                                    <option value="<?= (int) $m['metric_id'] ?>"><?= htmlspecialchars($m['nama_metrik']) ?> (<?= htmlspecialchars($m['satuan']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Target</label>
                            <input type="text" name="judul_target" placeholder="Contoh: Berat Ideal" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Target</label>
                            <input type="number" step="0.01" name="nilai_target" placeholder="Contoh: 58.0" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" value="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn-smooth inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Tambah Target</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php if (mysqli_num_rows($q_goals) > 0): ?>
                    <?php while ($g = mysqli_fetch_assoc($q_goals)): ?>
                        <?php
                            $mid = (int) $g['metric_id'];
                            $saat_ini = $latest_by_metric[$mid] ?? null;
                            $target_v = (float) $g['nilai_target'];
                            $persen = 0;
                            if ($g['status'] === 'tercapai') {
                                $persen = 100;
                            } elseif ($saat_ini !== null and $target_v > 0) {
                                $rasio = ($saat_ini <= $target_v) ? ($saat_ini / $target_v) : ($target_v / $saat_ini);
                                $persen = max(10, min(100, round($rasio * 100)));
                            }
                            $badge_cls = 'bg-amber-50 text-amber-700 border border-amber-200';
                            if ($g['status'] === 'tercapai') {
                                $badge_cls = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                            } elseif ($g['status'] === 'dibatalkan') {
                                $badge_cls = 'bg-slate-100 text-slate-500 border border-slate-200';
                            }
                        ?>
                        <div class="soft-card soft-card-hover p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700 bg-brand-50 px-2.5 py-1 rounded-lg">
                                        <?= htmlspecialchars($g['nama_metrik']) ?>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $badge_cls ?>">
                                        <?= ucfirst($g['status']) ?>
                                    </span>
                                </div>

                                <h3 class="font-display text-base font-bold text-slate-900 mt-2"><?= htmlspecialchars($g['judul_target']) ?></h3>

                                <div class="flex items-baseline justify-between mt-3">
                                    <div>
                                        <span class="text-[11px] text-slate-400 block">Sasaran</span>
                                        <span class="font-display text-2xl font-bold text-slate-900"><?= $target_v ?> <span class="text-xs font-normal text-slate-400"><?= htmlspecialchars($g['satuan']) ?></span></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[11px] text-slate-400 block">Log Terkini</span>
                                        <span class="font-display text-lg font-bold text-slate-700"><?= $saat_ini !== null ? $saat_ini . ' ' . htmlspecialchars($g['satuan']) : '-' ?></span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <div class="flex justify-between text-[11px] text-slate-500 mb-1">
                                        <span>Progres Estimasi</span>
                                        <span class="font-semibold"><?= $persen ?>%</span>
                                    </div>
                                    <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full <?= $g['status'] === 'tercapai' ? 'bg-emerald-500' : 'bg-brand-500' ?> rounded-full transition-all duration-500" style="width: <?= $persen ?>%"></div>
                                    </div>
                                </div>

                                <p class="text-[11px] text-slate-400 mt-3">
                                    Periode: <?= date('d M Y', strtotime($g['tanggal_mulai'])) ?> – <?= date('d M Y', strtotime($g['tanggal_selesai'])) ?>
                                </p>
                            </div>

                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                                <?php if ($g['status'] === 'aktif'): ?>
                                    <div class="flex items-center gap-1.5">
                                        <form method="POST" action="goals.php">
                                            <input type="hidden" name="aksi" value="selesai">
                                            <input type="hidden" name="goal_id" value="<?= (int) $g['goal_id'] ?>">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition-colors cursor-pointer">
                                                Tercapai
                                            </button>
                                        </form>
                                        <form method="POST" action="goals.php">
                                            <input type="hidden" name="aksi" value="batal">
                                            <input type="hidden" name="goal_id" value="<?= (int) $g['goal_id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition-colors cursor-pointer">
                                                Batal
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-slate-400"><?= ucfirst($g['status']) ?></span>
                                <?php endif; ?>

                                <form method="POST" action="goals.php" onsubmit="return confirm('Hapus target ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="goal_id" value="<?= (int) $g['goal_id'] ?>">
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full soft-card p-10 text-center text-sm text-slate-400">
                        Belum ada target kesehatan yang ditetapkan.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>