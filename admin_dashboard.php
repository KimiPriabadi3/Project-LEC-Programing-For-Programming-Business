<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('admin');

$q_total_user = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'user'");
$total_user = mysqli_fetch_assoc($q_total_user)['total'] ?? 0;

$q_aktif_user = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'user' AND status_akun = 'aktif'");
$user_aktif = mysqli_fetch_assoc($q_aktif_user)['total'] ?? 0;

$q_total_log = mysqli_query($conn, "SELECT COUNT(*) AS total FROM health_logs");
$total_log = mysqli_fetch_assoc($q_total_log)['total'] ?? 0;

$q_total_alert = mysqli_query($conn, "SELECT COUNT(*) AS total FROM alerts");
$total_alert = mysqli_fetch_assoc($q_total_alert)['total'] ?? 0;

$q_agregat = mysqli_query(
    $conn,
    "SELECT m.nama_metrik, m.satuan, COUNT(h.log_id) AS jumlah_catat, ROUND(AVG(h.nilai), 2) AS rata_nilai
     FROM metric_types m
     LEFT JOIN health_logs h ON m.metric_id = h.metric_id
     GROUP BY m.metric_id
     ORDER BY m.metric_id ASC"
);

$q_ref_ringkas = mysqli_query(
    $conn,
    "SELECT r.*, m.nama_metrik, m.satuan, u.nama_lengkap AS admin_nama
     FROM reference_ranges r
     JOIN metric_types m ON r.metric_id = m.metric_id
     LEFT JOIN users u ON r.updated_by = u.user_id
     ORDER BY r.updated_at DESC LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_admin.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Ringkasan Sistem & Statistik Agregat</h1>
                    <p>Pantau aktivitas pemantauan kesehatan secara agregat dan standar referensi aktif.</p>
                </div>
                <a href="admin_references.php" class="btn-primary">Kelola Batas Referensi</a>
            </div>

            <div class="cards-grid">
                <div class="metric-card">
                    <div class="metric-title">Total Pengguna Terdaftar</div>
                    <div class="metric-value"><?= $total_user ?> <span>akun</span></div>
                    <div class="metric-meta"><?= $user_aktif ?> akun berstatus aktif</div>
                </div>

                <div class="metric-card">
                    <div class="metric-title">Total Pencatatan Metrik</div>
                    <div class="metric-value"><?= $total_log ?> <span>log</span></div>
                    <div class="metric-meta">Seluruh riwayat pengukuran masuk</div>
                </div>

                <div class="metric-card">
                    <div class="metric-title">Total Peringatan Terpicu</div>
                    <div class="metric-value"><?= $total_alert ?> <span>alert</span></div>
                    <div class="metric-meta">Deteksi otomatis di luar batas normal</div>
                </div>
            </div>

            <div class="two-col-grid">
                <div class="panel-card">
                    <h2>Statistik Agregat per Jenis Metrik</h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Metrik Kesehatan</th>
                                    <th>Jumlah Log</th>
                                    <th>Rata-rata Agregat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($ag = mysqli_fetch_assoc($q_agregat)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($ag['nama_metrik']) ?></strong></td>
                                        <td><?= $ag['jumlah_catat'] ?> catatan</td>
                                        <td><?= $ag['rata_nilai'] !== null ? $ag['rata_nilai'] . ' ' . htmlspecialchars($ag['satuan']) : '-' ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel-card">
                    <h2>Pembaruan Batas Referensi Terakhir</h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Metrik</th>
                                    <th>Rentang Normal</th>
                                    <th>Sumber</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($rf = mysqli_fetch_assoc($q_ref_ringkas)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($rf['nama_metrik']) ?></strong> (<?= $rf['jenis_kelamin'] ?>)</td>
                                        <td><?= $rf['nilai_min'] ?> - <?= $rf['nilai_maks'] ?> <?= htmlspecialchars($rf['satuan']) ?></td>
                                        <td><?= htmlspecialchars($rf['sumber']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>