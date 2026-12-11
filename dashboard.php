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
$tinggi_m = ((float) $profil['tinggi_badan']) / 100;

$stmt_log = mysqli_prepare($conn, "SELECT * FROM health_logs WHERE user_id = ? ORDER BY tanggal_catat DESC, log_id DESC LIMIT 1");
mysqli_stmt_bind_param($stmt_log, "i", $user_id);
mysqli_stmt_execute($stmt_log);
$log_terbaru = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_log));
mysqli_stmt_close($stmt_log);

$q_ref = mysqli_query($conn, "SELECT * FROM health_references");
$ref_map = [];
while ($r = mysqli_fetch_assoc($q_ref)) {
    if ($r['jenis_kelamin'] === 'Semua' || $r['jenis_kelamin'] === $profil['jenis_kelamin']) {
        $ref_map[$r['jenis_metrik']] = $r;
    }
}

function evaluasiNilai($nilai, $ref) {
    if ($nilai === null || !$ref) {
        return ['status' => 'Belum Ada Data', 'badge' => 'bg-slate-100 text-slate-600', 'persen' => 0];
    }
    $min = (float) $ref['batas_bawah'];
    $max = (float) $ref['batas_atas'];
    $span = max($max - $min, 1);
    $persen = max(8, min(95, round((($nilai - ($min - $span * 0.4)) / ($span * 1.8)) * 100)));

    if ($nilai < $min) {
        return ['status' => 'Di Bawah Normal', 'badge' => 'bg-amber-50 text-amber-700 border border-amber-200', 'persen' => $persen];
    } elseif ($nilai > $max) {
        return ['status' => 'Melebihi Batas', 'badge' => 'bg-rose-50 text-rose-700 border border-rose-200', 'persen' => $persen];
    }
    return ['status' => 'Normal (' . $ref['sumber_referensi'] . ')', 'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200', 'persen' => $persen];
}

$imt = null;
if ($log_terbaru && $log_terbaru['berat_badan'] !== null && $tinggi_m > 0) {
    $imt = round((float) $log_terbaru['berat_badan'] / ($tinggi_m * $tinggi_m), 1);
}

$eval_imt = evaluasiNilai($imt, $ref_map['imt'] ?? null);
$eval_sistolik = evaluasiNilai($log_terbaru['tekanan_sistolik'] ?? null, $ref_map['tekanan_sistolik'] ?? null);
$eval_gula = evaluasiNilai($log_terbaru['gula_darah'] ?? null, $ref_map['gula_darah'] ?? null);
$eval_tidur = evaluasiNilai($log_terbaru['durasi_tidur'] ?? null, $ref_map['durasi_tidur'] ?? null);
$eval_air = evaluasiNilai($log_terbaru['konsumsi_air'] ?? null, $ref_map['konsumsi_air'] ?? null);

$q_grafik = mysqli_query($conn, "SELECT tanggal_catat, berat_badan, tekanan_sistolik, gula_darah FROM health_logs WHERE user_id = $user_id ORDER BY tanggal_catat ASC LIMIT 14");
$labels_tgl = [];
$data_berat = [];
$data_sistolik = [];
$data_gula = [];
while ($g = mysqli_fetch_assoc($q_grafik)) {
    $labels_tgl[] = date('d M', strtotime($g['tanggal_catat']));
    $data_berat[] = $g['berat_badan'] !== null ? (float) $g['berat_badan'] : null;
    $data_sistolik[] = $g['tekanan_sistolik'] !== null ? (int) $g['tekanan_sistolik'] : null;
    $data_gula[] = $g['gula_darah'] !== null ? (float) $g['gula_darah'] : null;
}

$q_goals = mysqli_query($conn, "SELECT * FROM health_goals WHERE user_id = $user_id AND status_target = 'aktif' ORDER BY goal_id DESC LIMIT 3");
$q_alerts = mysqli_query($conn, "SELECT * FROM alerts WHERE user_id = $user_id ORDER BY waktu_dibuat DESC LIMIT 3");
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
                        Usia <?= $usia ?> tahun · Tinggi <?= number_format((float) $profil['tinggi_badan'], 1) ?> cm
                        <?= $log_terbaru ? '· Catatan terakhir ' . date('d M Y', strtotime($log_terbaru['tanggal_catat'])) : '· Belum ada catatan kesehatan' ?>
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
                            <?= $log_terbaru && $log_terbaru['berat_badan'] !== null ? number_format((float) $log_terbaru['berat_badan'], 1) . ' kg' : '-' ?>
                        </span>
                        <?php if ($imt !== null): ?>
                            <span class="text-xs font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md">
                                IMT <?= $imt ?> kg/m²
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Batas Normal IMT</span>
                            <span>18.5 – 25.0 kg/m²</span>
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
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_sistolik['badge'] ?>">
                            <?= htmlspecialchars($eval_sistolik['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= ($log_terbaru && $log_terbaru['tekanan_sistolik'] !== null) ? $log_terbaru['tekanan_sistolik'] . '/' . $log_terbaru['tekanan_diastolik'] : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">mmHg</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Referensi Sistolik</span>
                            <span>90 – 120 mmHg</span>
                        </div>
                        <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-rose-500 rounded-full transition-all duration-500" style="width: <?= $eval_sistolik['persen'] ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="soft-card soft-card-hover p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i data-lucide="droplets" class="w-4 h-4"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">Gula Darah Sewaktu</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $eval_gula['badge'] ?>">
                            <?= htmlspecialchars($eval_gula['status']) ?>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold text-slate-900">
                            <?= ($log_terbaru && $log_terbaru['gula_darah'] !== null) ? number_format((float) $log_terbaru['gula_darah'], 0) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">mg/dL</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Referensi Normal</span>
                            <span>70 – 140 mg/dL</span>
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
                            <?= ($log_terbaru && $log_terbaru['durasi_tidur'] !== null) ? number_format((float) $log_terbaru['durasi_tidur'], 1) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">jam / hari</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Rekomendasi Dewasa</span>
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
                            <?= ($log_terbaru && $log_terbaru['konsumsi_air'] !== null) ? number_format((float) $log_terbaru['konsumsi_air'], 2) : '-' ?>
                        </span>
                        <span class="text-xs text-slate-400">liter / hari</span>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-[11px] text-slate-400 mb-1">
                            <span>Anjuran Kemenkes</span>
                            <span>2.0 – 3.5 liter</span>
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
                            Cek Kelengkapan Standar Referensi Medis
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
                            <p class="text-xs text-slate-500">Perkembangan berat badan, tekanan sistolik, dan gula darah</p>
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
                                            <span class="capitalize"><?= str_replace('_', ' ', htmlspecialchars($goal['jenis_metrik'])) ?></span>
                                            <span class="text-brand-700">Target: <?= htmlspecialchars($goal['nilai_target']) ?></span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-1">Tenggat: <?= date('d M Y', strtotime($goal['tanggal_target'])) ?></p>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-slate-400 py-4 text-center">Belum ada target aktif. Tetapkan target kesehatanmu sekarang.</p>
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
                                    <div class="p-3 rounded-xl <?= $al['status_baca'] === 'belum_dibaca' ? 'bg-rose-50/70 border border-rose-200' : 'bg-slate-50 border border-slate-100' ?>">
                                        <p class="text-xs text-slate-700 leading-relaxed"><?= htmlspecialchars($al['pesan_peringatan']) ?></p>
                                        <span class="text-[10px] text-slate-400 mt-1 block"><?= date('d M Y, H:i', strtotime($al['waktu_dibuat'])) ?></span>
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
                        data: <?= json_encode($data_berat) ?>,
                        borderColor: '#0D9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        tension: 0.35,
                        fill: true,
                        spanGaps: true
                    },
                    {
                        label: 'Sistolik (mmHg)',
                        data: <?= json_encode($data_sistolik) ?>,
                        borderColor: '#F43F5E',
                        backgroundColor: 'transparent',
                        tension: 0.35,
                        spanGaps: true
                    },
                    {
                        label: 'Gula Darah (mg/dL)',
                        data: <?= json_encode($data_gula) ?>,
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