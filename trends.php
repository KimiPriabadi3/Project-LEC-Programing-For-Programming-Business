<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$hari = isset($_GET['hari']) && in_array((int) $_GET['hari'], [7, 14, 30, 90]) ? (int) $_GET['hari'] : 30;

$q_metrics = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik != 'BMI' ORDER BY metric_id ASC");
$daftar_metrik = [];
while ($m = mysqli_fetch_assoc($q_metrics)) {
    $daftar_metrik[(int) $m['metric_id']] = $m;
}

$metric_id = isset($_GET['metric_id']) && isset($daftar_metrik[(int) $_GET['metric_id']])
    ? (int) $_GET['metric_id']
    : (int) array_key_first($daftar_metrik);

$info = $daftar_metrik[$metric_id];

$stmt = mysqli_prepare(
    $conn,
    "SELECT waktu_catat, nilai
     FROM health_logs
     WHERE user_id = ? AND metric_id = ? AND waktu_catat >= DATE_SUB(NOW(), INTERVAL ? DAY)
     ORDER BY waktu_catat ASC"
);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $metric_id, $hari);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$labels = [];
$nilai_series = [];
while ($row = mysqli_fetch_assoc($res)) {
    $labels[] = date('d M H:i', strtotime($row['waktu_catat']));
    $nilai_series[] = (float) $row['nilai'];
}
mysqli_stmt_close($stmt);

$rata = !empty($nilai_series) ? round(array_sum($nilai_series) / count($nilai_series), 1) : null;
$min_val = !empty($nilai_series) ? min($nilai_series) : null;
$max_val = !empty($nilai_series) ? max($nilai_series) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analisis Tren - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Visualisasi Data</p>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Grafik Tren Kesehatan</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Pantau pergerakan indikator kesehatanmu dalam rentang waktu tertentu.</p>
                </div>

                <div class="inline-flex bg-white p-1 rounded-xl border border-slate-200 shadow-2xs self-start">
                    <?php foreach ([7, 14, 30, 90] as $opt_h): ?>
                        <a href="trends.php?metric_id=<?= $metric_id ?>&hari=<?= $opt_h ?>"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all <?= $hari === $opt_h ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                            <?= $opt_h ?> Hari
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <?php foreach ($daftar_metrik as $mid => $meta): ?>
                    <a href="trends.php?metric_id=<?= $mid ?>&hari=<?= $hari ?>"
                       class="px-4 py-2 rounded-xl text-xs font-semibold border transition-all <?= $metric_id === $mid ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:border-brand-300' ?>">
                        <?= htmlspecialchars($meta['nama_metrik']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Rata-rata (<?= $hari ?> Hari)</span>
                    <div class="font-display text-2xl font-bold text-slate-900 mt-1">
                        <?= $rata !== null ? $rata . ' <span class="text-xs font-normal text-slate-400">' . htmlspecialchars($info['satuan']) . '</span>' : '-' ?>
                    </div>
                </div>
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Nilai Terendah</span>
                    <div class="font-display text-2xl font-bold text-emerald-600 mt-1">
                        <?= $min_val !== null ? $min_val . ' <span class="text-xs font-normal text-slate-400">' . htmlspecialchars($info['satuan']) . '</span>' : '-' ?>
                    </div>
                </div>
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Nilai Tertinggi</span>
                    <div class="font-display text-2xl font-bold text-rose-600 mt-1">
                        <?= $max_val !== null ? $max_val . ' <span class="text-xs font-normal text-slate-400">' . htmlspecialchars($info['satuan']) . '</span>' : '-' ?>
                    </div>
                </div>
            </div>

            <div class="soft-card p-6">
                <div class="mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">Grafik <?= htmlspecialchars($info['nama_metrik']) ?></h2>
                    <p class="text-xs text-slate-500">Data tercatat dalam <?= $hari ?> hari terakhir</p>
                </div>
                <?php if (!empty($nilai_series)): ?>
                    <div class="h-80">
                        <canvas id="chartTren"></canvas>
                    </div>
                <?php else: ?>
                    <div class="py-16 text-center text-sm text-slate-400">
                        Belum ada data <strong><?= htmlspecialchars($info['nama_metrik']) ?></strong> pada rentang <?= $hari ?> hari terakhir.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
        const canvasEl = document.getElementById('chartTren');
        if (canvasEl) {
            new Chart(canvasEl.getContext('2d'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels) ?>,
                    datasets: [{
                        label: '<?= htmlspecialchars($info['nama_metrik']) ?> (<?= htmlspecialchars($info['satuan']) ?>)',
                        data: <?= json_encode($nilai_series) ?>,
                        borderColor: '#0D9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        tension: 0.35,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                        y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 } } }
                    }
                }
            });
        }
    </script>
</body>
</html>