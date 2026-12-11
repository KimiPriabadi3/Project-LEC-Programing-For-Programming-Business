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
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $metrik = $_POST['jenis_metrik'] ?? '';
        $target = trim($_POST['nilai_target'] ?? '');
        $tgl_target =$_POST['tanggal_target'] ?? '';
        $catatan = trim($_POST['catatan_target'] ?? '');

        $metrik_valid = ['berat_badan', 'tekanan_sistolik', 'gula_darah', 'durasi_tidur', 'konsumsi_air'];
        if (!in_array($metrik, $metrik_valid)) {$errors[] = "Pilih jenis metrik target yang valid.";
        }
        if ($target === '' || !is_numeric($target) || (float) $target <= 0) {$errors[] = "Nilai target harus berupa angka positif.";
        }
        if ($tgl_target === '') {$errors[] = "Tanggal batas target wajib diisi.";
        }

        if (empty($errors)) {
            $nilai_f = (float)$target;
            $stmt = mysqli_prepare($conn, "INSERT INTO health_goals (user_id, jenis_metrik, nilai_target, tanggal_target, catatan_target, status_target) VALUES (?, ?, ?, ?, ?, 'aktif')");
            mysqli_stmt_bind_param($stmt, "isdss", $user_id, $metrik,$nilai_f, $tgl_target,$catatan);
            if (mysqli_stmt_execute($stmt)) {$sukses = "Target kesehatan baru berhasil ditambahkan.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'selesai') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE health_goals SET status_target = 'tercapai' WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid,$user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);$sukses = "Status target ditandai tercapai.";
    } elseif ($aksi === 'hapus') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM health_goals WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid,$user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);$sukses = "Target berhasil dihapus.";
    }
}

$q_latest = mysqli_query($conn, "SELECT * FROM health_logs WHERE user_id = $user_id ORDER BY tanggal_catat DESC, log_id DESC LIMIT 1");
$latest_log = mysqli_fetch_assoc($q_latest) ?: [];

$q_goals = mysqli_query($conn, "SELECT * FROM health_goals WHERE user_id = $user_id ORDER BY FIELD(status_target, 'aktif', 'tercapai'), tanggal_target ASC");

$satuan_map = [
    'berat_badan' => 'kg',
    'tekanan_sistolik' => 'mmHg',
    'gula_darah' => 'mg/dL',
    'durasi_tidur' => 'jam',
    'konsumsi_air' => 'liter',
];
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
                <p class="text-sm text-slate-500 mt-0.5">Tetapkan sasaran kesehatan terukur dan pantau pencapaiannya berdasarkan log terbaru.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <?php foreach ($errors as$err): ?>
                        <div>• <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="soft-card p-6">
                <h2 class="font-display text-lg font-bold text-slate-900 mb-4">Buat Target Baru</h2>
                <form method="POST" action="goals.php" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <input type="hidden" name="aksi" value="tambah">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metrik Kesehatan</label>
                        <select name="jenis_metrik" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="berat_badan">Berat Badan (kg)</option>
                            <option value="tekanan_sistolik">Tekanan Sistolik (mmHg)</option>
                            <option value="gula_darah">Gula Darah (mg/dL)</option>
                            <option value="durasi_tidur">Durasi Tidur (jam)</option>
                            <option value="konsumsi_air">Konsumsi Air (liter)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Target</label>
                        <input type="number" step="0.1" name="nilai_target" placeholder="Contoh: 60" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Tanggal</label>
                        <input type="date" name="tanggal_target" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Target</label>
                        <input type="text" name="catatan_target" placeholder="Rencana / motivasi" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <button type="submit" class="btn-smooth w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            Tambah Target
                        </button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php if (mysqli_num_rows($q_goals) > 0): ?>
                    <?php while ($g = mysqli_fetch_assoc($q_goals)): ?>
                        <?php
                            $m =$g['jenis_metrik'];
                            $satuan =$satuan_map[$m] ?? '';
                            $saat_ini = isset($latest_log[$m]) && $latest_log[$m] !== null ? (float) $latest_log[$m] : null;
                            $target_v = (float) $g['nilai_target'];$persen = 0;
                            if ($g['status_target'] === 'tercapai') {
                                $persen = 100;
                            } elseif ($saat_ini !== null && $target_v > 0) {$rasio = ($saat_ini <=$target_v) ? ($saat_ini / $target_v) : ($target_v / $saat_ini);
                                $persen = max(10, min(100, round($rasio * 100)));
                            }
                        ?>
                        <div class="soft-card soft-card-hover p-5 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-brand-700 bg-brand-50 px-2.5 py-1 rounded-lg">
                                        <?= str_replace('_', ' ', htmlspecialchars($m)) ?>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $g['status_target'] === 'tercapai' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
                                        <?= $g['status_target'] === 'tercapai' ? 'Tercapai' : 'Aktif' ?>
                                    </span>
                                </div>

                                <div class="flex items-baseline justify-between mt-2">
                                    <div>
                                        <span class="text-xs text-slate-400 block">Target</span>
                                        <span class="font-display text-2xl font-bold text-slate-900"><?= $target_v ?> <?= $satuan ?></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-slate-400 block">Log Terkini</span>
                                        <span class="font-display text-lg font-bold text-slate-700"><?= $saat_ini !== null ? $saat_ini . ' ' .$satuan : '-' ?></span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <div class="flex justify-between text-[11px] text-slate-500 mb-1">
                                        <span>Progres Estimasi</span>
                                        <span class="font-semibold"><?= $persen ?>%</span>
                                    </div>
                                    <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full <?= $g['status_target'] === 'tercapai' ? 'bg-emerald-500' : 'bg-brand-500' ?> rounded-full transition-all duration-500" style="width: <?= $persen ?>%"></div>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500 mt-3"><?= htmlspecialchars($g['catatan_target'] ?: 'Tanpa catatan tambahan.') ?></p>
                                <p class="text-[11px] text-slate-400 mt-1">Batas waktu: <?= date('d M Y', strtotime($g['tanggal_target'])) ?></p>
                            </div>

                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                                <?php if ($g['status_target'] === 'aktif'): ?>
                                    <form method="POST" action="goals.php">
                                        <input type="hidden" name="aksi" value="selesai">
                                        <input type="hidden" name="goal_id" value="<?= (int) $g['goal_id'] ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition-colors cursor-pointer">
                                            Tandai Tercapai
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-emerald-600 flex items-center gap-1">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Selesai
                                    </span>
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