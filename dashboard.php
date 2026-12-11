<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$stmt_u = mysqli_prepare($conn, "SELECT nama_lengkap, tanggal_lahir, jenis_kelamin, tinggi_badan FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
mysqli_stmt_close($stmt_u);

$usia = (new DateTime())->diff(new DateTime($profil['tanggal_lahir']))->y;
$jk = $profil['jenis_kelamin'];
$tinggi_m = ((float) $profil['tinggi_badan']) / 100;

$latest_by_code = [];
$q_latest = mysqli_query(
    $conn,
    "SELECT mt.kode_metrik, hl.nilai, hl.waktu_catat
     FROM health_logs hl
     JOIN metric_types mt ON hl.metric_id = mt.metric_id
     WHERE hl.log_id IN (
         SELECT MAX(log_id) FROM health_logs WHERE user_id = $user_id GROUP BY metric_id
     )"
);
while ($row = mysqli_fetch_assoc($q_latest)) {
    $latest_by_code[$row['kode_metrik']] = $row;
}

$ref_by_code = [];
$q_ref = mysqli_query(
    $conn,
    "SELECT mt.kode_metrik, rr.nilai_min, rr.nilai_maks, rr.sumber
     FROM reference_ranges rr
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     WHERE (rr.jenis_kelamin = 'Semua' OR rr.jenis_kelamin = '$jk')
       AND $usia BETWEEN rr.usia_min AND rr.usia_maks"
);
while ($r = mysqli_fetch_assoc($q_ref)) {
    $ref_by_code[$r['kode_metrik']] = $r;
}

function evaluasiMetrik($nilai, $ref) {
    if ($nilai === null || !$ref) {
        return ['status' => 'Belum Ada Data', 'badge' => 'bg-slate-100 text-slate-600', 'persen' => 0];
    }
    $min = (float) $ref['nilai_min'];
    $max = (float) $ref['nilai_maks'];
    $span = max($max - $min, 1);
    $persen = max(8, min(95, round((($nilai - ($min - $span * 0.4)) / ($span * 1.8)) * 100)));

    if ($nilai < $min) {
        return ['status' => 'Di Bawah Normal', 'badge' => 'bg-amber-50 text-amber-700 border border-amber-200', 'persen' => $persen];
    } elseif ($nilai > $max) {
        return ['status' => 'Melebihi Batas', 'badge' => 'bg-rose-50 text-rose-700 border border-rose-200', 'persen' => $persen];
    }
    return ['status' => 'Normal (' . $ref['sumber'] . ')', 'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200', 'persen' => $persen];
}

$berat_val = isset($latest_by_code['WEIGHT']) ? (float) $latest_by_code['WEIGHT']['nilai'] : null;
$imt_val = ($berat_val !== null && $tinggi_m > 0) ? round($berat_val / ($tinggi_m * $tinggi_m), 1) : null;
$sys_val = isset($latest_by_code['BP_SYS']) ? (int) $latest_by_code['BP_SYS']['nilai'] : null;
$dia_val = isset($latest_by_code['BP_DIA']) ? (int) $latest_by_code['BP_DIA']['nilai'] : null;
$gula_val = isset($latest_by_code['BG_FASTING']) ? (float) $latest_by_code['BG_FASTING']['nilai'] : null;
$tidur_val = isset($latest_by_code['SLEEP']) ? (float) $latest_by_code['SLEEP']['nilai'] : null;
$air_val = isset($latest_by_code['WATER']) ? (float) $latest_by_code['WATER']['nilai'] : null;

$eval_imt = evaluasiMetrik($imt_val, $ref_by_code['BMI'] ?? null);
$eval_sys = evaluasiMetrik($sys_val, $ref_by_code['BP_SYS'] ?? null);
$eval_gula = evaluasiMetrik($gula_val, $ref_by_code['BG_FASTING'] ?? null);
$eval_tidur = evaluasiMetrik($tidur_val, $ref_by_code['SLEEP'] ?? null);
$eval_air = evaluasiMetrik($air_val, $ref_by_code['WATER'] ?? null);

$q_chart = mysqli_query(
    $conn,
    "SELECT DATE(hl.waktu_catat) AS tgl, mt.kode_metrik, AVG(hl.nilai) AS rata
     FROM health_logs hl
     JOIN metric_types mt ON hl.metric_id = mt.metric_id
     WHERE hl.user_id = $user_id AND mt.kode_metrik IN ('WEIGHT', 'BP_SYS', 'BG_FASTING')
     GROUP BY DATE(hl.waktu_catat), mt.kode_metrik
     ORDER BY tgl ASC
     LIMIT 30"
);
$chart_map = [];
while ($c = mysqli_fetch_assoc($q_chart)) {
    $chart_map[$c['tgl']][$c['kode_metrik']] = round((float) $c['rata'], 1);
}
$labels_tgl = [];
$series_berat = [];
$series_sys = [];
$series_gula = [];
foreach ($chart_map as $tgl => $vals) {
    $labels_tgl[] = date('d M', strtotime($tgl));
    $series_berat[] = $vals['WEIGHT'] ?? null;
    $series_sys[] = $vals['BP_SYS'] ?? null;
    $series_gula[] = $vals['BG_FASTING'] ?? null;
}

$q_goals = mysqli_query(
    $conn,
    "SELECT g.*, mt.nama_metrik, mt.satuan
     FROM goals g
     JOIN metric_types mt ON g.metric_id = mt.metric_id
     WHERE g.user_id = $user_id AND g.status = 'aktif'
     ORDER BY g.goal_id DESC LIMIT 3"
);

$q_alerts = mysqli_query($conn, "SELECT * FROM alerts WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-7 animate-page">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Ringkasan Kesehatan Harian</p>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">
                        Halo, <?= htmlspecialchars($profil['nama_lengkap']) ?>
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Usia <?= $usia ?> tahun · <?= $jk === 'L' ? 'Laki-laki' : 'Perempuan' ?> · Tinggi <?= number_format((float) $profil['tinggi_badan'], 1) ?> cm
                    </p>
                </div>
                <a href="logs.php" class="btn-smooth inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-lg shadow-brand-600/20">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Catat Log Hari Ini</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                                <i data-lucide="scale" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Berat Badan & IMT</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_imt['badge'] ?>">
                            <?= htmlspecialchars($eval_imt['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= $berat_val !== null ? number_format($berat_val, 1) . ' kg' : '-' ?>
                        </span>
                        <?php if ($imt_val !== null): ?>
                            <span class="text-xs font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md">
                                IMT <?= $imt_val ?> kg/m²
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Batas Normal IMT</span>
                            <span>18.5 – 22.9 kg/m²</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-brand-500 rounded-full transition-all duration-500" style="width: <?= $eval_imt['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                                <i data-lucide="heart-pulse" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Tekanan Darah</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_sys['badge'] ?>">
                            <?= htmlspecialchars($eval_sys['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= $sys_val !== null ? $sys_val . ($dia_val !== null ? '/' . $dia_val : '') : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">mmHg</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Referensi Sistolik / Diastolik</span>
                            <span>90–120 / 60–80</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-rose-500 rounded-full transition-all duration-500" style="width: <?= $eval_sys['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i data-lucide="droplets" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Gula Darah Puasa</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_gula['badge'] ?>">
                            <?= htmlspecialchars($eval_gula['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= $gula_val !== null ? number_format($gula_val, 0) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">mg/dL</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Referensi Normal WHO</span>
                            <span>70 – 99 mg/dL</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-500 rounded-full transition-all duration-500" style="width: <?= $eval_gula['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i data-lucide="moon" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Durasi Tidur</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_tidur['badge'] ?>">
                            <?= htmlspecialchars($eval_tidur['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= $tidur_val !== null ? number_format($tidur_val, 1) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">jam / hari</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Rekomendasi Kemenkes RI</span>
                            <span>7.0 – 9.0 jam</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-500 rounded-full transition-all duration-500" style="width: <?= $eval_tidur['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                                <i data-lucide="cup-soda" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Konsumsi Air Harian</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_air['badge'] ?>">
                            <?= htmlspecialchars($eval_air['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= $air_val !== null ? number_format($air_val, 2) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">liter / hari</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Anjuran Harian</span>
                            <span><?= $jk === 'L' ? '2.5 – 3.7 liter' : '2.0 – 2.7 liter' ?></span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-sky-500 rounded-full transition-all duration-500" style="width: <?= $eval_air['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5 bg-gradient-to-br from-brand-600 to-emerald-600 text-white border-0 flex flex-col justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/20 text-[11px] font-semibold mb-3">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                            Evaluasi Otomatis
                        </span>
                        <h3 class="font-display text-lg font-bold leading-snug">
                            Standar Referensi Medis Pribadi
                        </h3>
                        <p class="text-xs text-brand-50/90 mt-1.5 leading-relaxed">
                            Lihat seluruh ambang batas usia & jenis kelamin Anda secara transparan di halaman Profil & Standar.
                        </p>
                    </div>
                    <a href="profile.php" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-white hover:underline">
                        <span>Buka Tabel Standar Saya</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 soft-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                        <div>
                            <h2 class="font-display text-lg font-bold text-slate-900">Tren Metrik Terakhir</h2>
                            <p class="text-xs text-slate-500">Perkembangan berat badan, tekanan sistolik, dan gula darah puasa</p>
                        </div>
                        <a href="trends.php" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Analisis Lengkap &rarr;</a>
                    </div>
                    <div class="h-64">
                        <canvas id="chartDashboard"></canvas>
                    </div>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <div class="soft-card p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="font-display text-base font-bold text-slate-900">Target Aktif</h2>
                            <a href="goals.php" class="text-xs font-semibold text-brand-600 hover:underline">Kelola</a>
                        </div>
                        <?php if (mysqli_num_rows($q_goals) > 0): ?>
                            <div class="space-y-3">
                                <?php while ($goal = mysqli_fetch_assoc($q_goals)): ?>
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                                        <div class="flex items-center justify-between text-xs font-semibold text-slate-800">
                                            <span><?= htmlspecialchars($goal['judul_target']) ?></span>
                                            <span class="text-brand-700"><?= $goal['nilai_target'] ?> <?= htmlspecialchars($goal['satuan']) ?></span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-1">Tenggat: <?= date('d M Y', strtotime($goal['tanggal_selesai'])) ?></p>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-slate-400 py-4 text-center">Belum ada target aktif.</p>
                        <?php endif; ?>
                    </div>

                    <div class="soft-card p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="font-display text-base font-bold text-slate-900">Peringatan Terbaru</h2>
                            <a href="alerts.php" class="text-xs font-semibold text-brand-600 hover:underline">Semua</a>
                        </div>
                        <?php if (mysqli_num_rows($q_alerts) > 0): ?>
                            <div class="space-y-2.5">
                                <?php while ($al = mysqli_fetch_assoc($q_alerts)): ?>
                                    <div class="p-3 rounded-xl <?= (int) $al['is_read'] === 0 ? 'bg-rose-50/70 border border-rose-200' : 'bg-slate-50 border border-slate-100' ?>">
                                        <p class="text-xs text-slate-700 leading-relaxed"><?= htmlspecialchars($al['pesan']) ?></p>
                                        <span class="text-[10px] text-slate-400 mt-1 block"><?= date('d M Y, H:i', strtotime($al['created_at'])) ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-slate-400 py-4 text-center">Semua metrik dalam kondisi aman.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
        const ctx = document.getElementById('chartDashboard').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels_tgl) ?>,
                datasets: [
                    {
                        label: 'Berat Badan (kg)',
                        data: <?= json_encode($series_berat) ?>,
                        borderColor: '#0D9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        tension: 0.35,
                        fill: true,
                        spanGaps: true
                    },
                    {
                        label: 'Sistolik (mmHg)',
                        data: <?= json_encode($series_sys) ?>,
                        borderColor: '#F43F5E',
                        backgroundColor: 'transparent',
                        tension: 0.35,
                        spanGaps: true
                    },
                    {
                        label: 'Gula Darah Puasa (mg/dL)',
                        data: <?= json_encode($series_gula) ?>,
                        borderColor: '#F59E0B',
                        backgroundColor: 'transparent',
                        tension: 0.35,
                        spanGaps: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                    y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 } } }
                }
            }
        });
    </script>
</body>
</html>