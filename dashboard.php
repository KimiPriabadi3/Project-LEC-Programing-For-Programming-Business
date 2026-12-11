<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('user');

$user_id = $_SESSION['user_id'];

$q_user = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id LIMIT 1");
$profil = mysqli_fetch_assoc($q_user);
$usia = hitung_usia($profil['tanggal_lahir']);
$jk = $profil['jenis_kelamin'];

$daftar_kode = ['BMI', 'BP_SYS', 'BP_DIA', 'BG_FASTING', 'SLEEP', 'WATER'];
$kartu_metrik = [];

foreach ($daftar_kode as $kode) {
    $q_m = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik = '$kode' LIMIT 1");
    $m = mysqli_fetch_assoc($q_m);
    if (!$m) continue;

    $mid = $m['metric_id'];

    $q_log = mysqli_query(
        $conn,
        "SELECT nilai, waktu_catat FROM health_logs 
         WHERE user_id = $user_id AND metric_id = $mid 
         ORDER BY waktu_catat DESC, log_id DESC LIMIT 1"
    );
    $log_terakhir = mysqli_fetch_assoc($q_log);

    $q_ref = mysqli_query(
        $conn,
        "SELECT nilai_min, nilai_maks, sumber FROM reference_ranges 
         WHERE metric_id = $mid 
           AND $usia BETWEEN usia_min AND usia_maks 
           AND (jenis_kelamin = '$jk' OR jenis_kelamin = 'Semua')
         ORDER BY FIELD(jenis_kelamin, '$jk', 'Semua') LIMIT 1"
    );
    $ref = mysqli_fetch_assoc($q_ref);

    $status_teks = "Belum ada data";
    $status_kelas = "status-empty";
    $info_batas = $ref ? "Normal: {$ref['nilai_min']} - {$ref['nilai_maks']} {$m['satuan']}" : "Tidak ada batas baku";

    if ($log_terakhir && $ref) {
        $val = (float) $log_terakhir['nilai'];
        if ($val < (float) $ref['nilai_min']) {
            $status_teks = "Di Bawah Normal";
            $status_kelas = "status-warning";
        } elseif ($val > (float) $ref['nilai_maks']) {
            $status_teks = "Di Atas Normal";
            $status_kelas = "status-danger";
        } else {
            $status_teks = "Normal";
            $status_kelas = "status-normal";
        }
    }

    $kartu_metrik[] = [
        'nama' => $m['nama_metrik'],
        'satuan' => $m['satuan'],
        'nilai' => $log_terakhir ? $log_terakhir['nilai'] : '-',
        'waktu' => $log_terakhir ? date('d M Y, H:i', strtotime($log_terakhir['waktu_catat'])) : 'Belum dicatat',
        'status_teks' => $status_teks,
        'status_kelas' => $status_kelas,
        'info_batas' => $info_batas
    ];
}

$q_goals = mysqli_query(
    $conn,
    "SELECT g.*, m.nama_metrik, m.satuan 
     FROM goals g 
     JOIN metric_types m ON g.metric_id = m.metric_id 
     WHERE g.user_id = $user_id AND g.status = 'aktif' 
     ORDER BY g.tanggal_selesai ASC LIMIT 4"
);

$q_alerts = mysqli_query(
    $conn,
    "SELECT a.*, m.nama_metrik 
     FROM alerts a 
     JOIN health_logs h ON a.log_id = h.log_id 
     JOIN metric_types m ON h.metric_id = m.metric_id 
     WHERE a.user_id = $user_id 
     ORDER BY a.created_at DESC LIMIT 4"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_user.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Halo, <?= htmlspecialchars($profil['nama_lengkap']) ?></h1>
                    <p>Usia <?= $usia ?> tahun • Tinggi Badan <?= $profil['tinggi_badan'] ?> cm • Referensi Standar WHO & Kemenkes RI</p>
                </div>
                <a href="logs.php" class="btn-primary">+ Catat Metrik Hari Ini</a>
            </div>

            <div class="cards-grid">
                <?php foreach ($kartu_metrik as $item): ?>
                    <div class="metric-card">
                        <div class="metric-card-top">
                            <span class="metric-title"><?= htmlspecialchars($item['nama']) ?></span>
                            <span class="badge-status <?= $item['status_kelas'] ?>"><?= $item['status_teks'] ?></span>
                        </div>
                        <div class="metric-value">
                            <?= htmlspecialchars($item['nilai']) ?> <span><?= htmlspecialchars($item['satuan']) ?></span>
                        </div>
                        <div class="metric-meta"><?= htmlspecialchars($item['info_batas']) ?></div>
                        <div class="metric-meta" style="margin-top: 4px;">Update: <?= $item['waktu'] ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="two-col-grid">
                <div class="panel-card">
                    <h2>Target Kesehatan Aktif</h2>
                    <?php if (mysqli_num_rows($q_goals) === 0): ?>
                        <p style="font-size: 13.5px; color: #64748b;">Belum ada target aktif. <a href="goals.php" style="color: #0d9488; font-weight: 600;">Buat target sekarang</a>.</p>
                    <?php else: ?>
                        <?php while ($g = mysqli_fetch_assoc($q_goals)): ?>
                            <div class="progress-item">
                                <div class="progress-head">
                                    <span><?= htmlspecialchars($g['judul_target']) ?> (<?= htmlspecialchars($g['nama_metrik']) ?>)</span>
                                    <span>Target: <?= $g['nilai_target'] ?> <?= htmlspecialchars($g['satuan']) ?></span>
                                </div>
                                <p style="font-size: 12px; color: #64748b;">Batas waktu: <?= date('d M Y', strtotime($g['tanggal_selesai'])) ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>

                <div class="panel-card">
                    <h2>Peringatan Terbaru</h2>
                    <?php if (mysqli_num_rows($q_alerts) === 0): ?>
                        <p style="font-size: 13.5px; color: #64748b;">Semua metrik yang tercatat masih berada dalam batas aman.</p>
                    <?php else: ?>
                        <?php while ($al = mysqli_fetch_assoc($q_alerts)): ?>
                            <div class="progress-item">
                                <div class="progress-head">
                                    <span style="color: #b91c1c;"><?= htmlspecialchars($al['nama_metrik']) ?></span>
                                    <span style="font-size: 11.5px; color: #64748b;"><?= date('d M, H:i', strtotime($al['created_at'])) ?></span>
                                </div>
                                <p style="font-size: 13px; color: #334155;"><?= htmlspecialchars($al['pesan']) ?></p>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="disclaimer-bar">
                Catatan: Got’ ur Health! adalah alat bantu pencatatan mandiri berdasarkan referensi WHO & Kemenkes RI dan bukan pengganti diagnosis tenaga medis.
            </div>
        </main>
    </div>
</body>
</html>
