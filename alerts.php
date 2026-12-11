<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('user');

$user_id = $_SESSION['user_id'];
$sukses = '';

if (isset($_GET['baca'])) {
    $aid = (int) $_GET['baca'];
    $stmt = mysqli_prepare($conn, "UPDATE alerts SET is_read = 1 WHERE alert_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $aid, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $sukses = "Peringatan ditandai sudah dibaca.";
}

if (isset($_GET['baca_semua'])) {
    mysqli_query($conn, "UPDATE alerts SET is_read = 1 WHERE user_id = $user_id AND is_read = 0");
    $sukses = "Semua peringatan telah ditandai sudah dibaca.";
}

$q_alerts = mysqli_query(
    $conn,
    "SELECT a.*, m.nama_metrik, h.nilai, m.satuan 
     FROM alerts a 
     JOIN health_logs h ON a.log_id = h.log_id 
     JOIN metric_types m ON h.metric_id = m.metric_id 
     WHERE a.user_id = $user_id 
     ORDER BY a.is_read ASC, a.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Peringatan - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_user.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Pusat Peringatan Kesehatan</h1>
                    <p>Notifikasi otomatis saat hasil pengukuran berada di luar batas referensi WHO / Kemenkes RI.</p>
                </div>
                <a href="alerts.php?baca_semua=1" class="btn-primary">Tandai Semua Dibaca</a>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="alert-success"><?= htmlspecialchars($sukses) ?></div>
            <?php endif; ?>

            <div class="panel-card">
                <h2>Riwayat Peringatan</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Metrik</th>
                                <th>Kategori</th>
                                <th>Pesan Peringatan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_alerts) === 0): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #64748b;">Tidak ada peringatan. Semua catatan metrik berada dalam rentang normal.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($al = mysqli_fetch_assoc($q_alerts)): ?>
                                    <tr>
                                        <td><?= date('d M Y, H:i', strtotime($al['created_at'])) ?></td>
                                        <td><strong><?= htmlspecialchars($al['nama_metrik']) ?></strong></td>
                                        <td>
                                            <?php if ($al['kategori'] === 'terlalu_tinggi'): ?>
                                                <span class="badge-status status-danger">Terlalu Tinggi</span>
                                            <?php else: ?>
                                                <span class="badge-status status-warning">Terlalu Rendah</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($al['pesan']) ?></td>
                                        <td>
                                            <?php if ((int) $al['is_read'] === 0): ?>
                                                <span class="badge-status status-danger">Belum Dibaca</span>
                                            <?php else: ?>
                                                <span class="badge-status status-empty">Sudah Dibaca</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int) $al['is_read'] === 0): ?>
                                                <a href="alerts.php?baca=<?= $al['alert_id'] ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Tandai Dibaca</a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>