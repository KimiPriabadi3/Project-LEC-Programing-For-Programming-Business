<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) \vert{}\vert{}$_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$hari = isset($_GET['hari']) && in_array((int) $_GET['hari'], [7, 14, 30, 90]) ? (int)$_GET['hari'] : 30;
$metrik_aktif =$_GET['metrik'] ?? 'berat_badan';

$daftar_metrik = [
    'berat_badan' => ['label' => 'Berat Badan', 'satuan' => 'kg', 'warna' => '#0D9488'],
    'tekanan_sistolik' => ['label' => 'Tekanan Sistolik', 'satuan' => 'mmHg', 'warna' => '#F43F5E'],
    'tekanan_diastolik' => ['label' => 'Tekanan Diastolik', 'satuan' => 'mmHg', 'warna' => '#FB7185'],
    'gula_darah' => ['label' => 'Gula Darah', 'satuan' => 'mg/dL', 'warna' => '#F59E0B'],
    'durasi_tidur' => ['label' => 'Durasi Tidur', 'satuan' => 'jam', 'warna' => '#6366F1'],
    'konsumsi_air' => ['label' => 'Konsumsi Air', 'satuan' => 'liter', 'warna' => '#0EA5E9'],
];

if (!array_key_exists($metrik_aktif, $daftar_metrik)) {$metrik_aktif = 'berat_badan';
}

$stmt = mysqli_prepare($conn,
    "SELECT tanggal_catat, berat_badan, tekanan_sistolik, tekanan_diastolik, gula_darah, durasi_tidur, konsumsi_air
     FROM health_logs
     WHERE user_id = ? AND tanggal_catat >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
     ORDER BY tanggal_catat ASC"
);
mysqli_stmt_bind_param($stmt, "ii", $user_id,$hari);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$labels = [];
$nilai_series = [];$nilai_valid = [];

while ($row = mysqli_fetch_assoc($res)) {$labels[] = date('d M', strtotime($row['tanggal_catat']));$val = $row[$metrik_aktif] !== null ? (float) $row[$metrik_aktif] : null;
    $nilai_series[] =$val;
    if ($val !== null) {
        $nilai_valid[] =$val;
    }
}
mysqli_stmt_close($stmt);

$rata = !empty($nilai_valid) ? round(array_sum($nilai_valid) / count($nilai_valid), 1) : null;
$min_val = !empty($nilai_valid) ? min($nilai_valid) : null;
$max_val = !empty($nilai_valid) ? max($nilai_valid) : null;
$info = $daftar_metrik[$metrik_aktif];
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
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Analisis Tren Kesehatan</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Pantau pergerakan indikator kesehatanmu dalam rentang waktu tertentu.</p>
                </div>

                <div class="inline-flex bg-white p-1 rounded-xl border border-slate-200 shadow-2xs self-start">
                    <?php foreach ([7, 14, 30, 90] as $opt_h): ?>
                        <a href="trends.php?metrik=<?= urlencode($metrik_aktif) ?>&hari=<?=$opt_h ?>"
                           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all <?= $hari ===$opt_h ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                            <?= $opt_h ?> Hari
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <?php foreach ($daftar_metrik as $kode =>$meta): ?>
                    <a href="trends.php?metrik=<?= $kode ?>&hari=<?= $hari ?>"
                       class="px-4 py-2 rounded-xl text-xs font-semibold border transition-all <?= $metrik_aktif ===$kode ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:border-brand-300' ?>">
                        <?= $meta['label'] ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Rata-rata (<?= $hari ?> Hari)</span>
                    <div class="font-display text-2xl font-bold text-slate-900 mt-1">
                        <?= $rata !== null ? $rata . ' <span class="text-xs font-normal text-slate-400">' . $info['satuan'] . '</span>' : '-' ?>
                    </div>
                </div>
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Nilai Terendah</span>
                    <div class="font-display text-2xl font-bold text-emerald-600 mt-1">
                        <?= $min_val !== null ? $min_val . ' <span class="text-xs font-normal text-slate-400">' . $info['satuan'] . '</span>' : '-' ?>
                    </div>
                </div>
                <div class="soft-card p-5">
                    <span class="text-xs font-semibold text-slate-400">Nilai Tertinggi</span>
                    <div class="font-display text-2xl font-bold text-rose-600 mt-1">
                        <?= $max_val !== null ? $max_val . ' <span class="text-xs font-normal text-slate-400">' . $info['satuan'] . '</span>' : '-' ?>
                    </div>
                </div>
            </div>

            <div class="soft-card p-6">
                <div class="mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">Grafik <?= htmlspecialchars($info['label']) ?></h2>
                    <p class="text-xs text-slate-500">Data tercatat dalam <?= $hari ?> hari terakhir</p>
                </div>
                <?php if (!empty($nilai_valid)): ?>
                    <div class="h-80">
                        <canvas id="chartTren"></canvas>
                    </div>
                <?php else: ?>
                    <div class="py-16 text-center text-sm text-slate-400">
                        Belum ada data <strong><?= htmlspecialchars($info['label']) ?></strong> pada rentang <?=$hari ?> hari terakhir.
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