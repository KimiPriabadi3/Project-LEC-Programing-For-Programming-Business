<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$uid_sidebar = $_SESSION['user_id'];

$q_unread = mysqli_query($conn, "SELECT COUNT(*) AS total FROM alerts WHERE user_id = $uid_sidebar AND is_read = 0");
$data_unread = mysqli_fetch_assoc($q_unread);
$jumlah_alert = $data_unread['total'] ?? 0;
?>
<aside class="sidebar">
    <div>
        <div class="sidebar-brand">
            <h2>Got’ ur Health!</h2>
            <span>Pemantauan Kesehatan Pribadi</span>
        </div>

        <ul class="nav-menu">
            <li><a href="dashboard.php" class="<?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="logs.php" class="<?= $halaman_aktif === 'logs.php' ? 'active' : '' ?>">Catat & Riwayat Log</a></li>
            <li><a href="trends.php" class="<?= $halaman_aktif === 'trends.php' ? 'active' : '' ?>">Grafik Tren</a></li>
            <li><a href="goals.php" class="<?= $halaman_aktif === 'goals.php' ? 'active' : '' ?>">Target Kesehatan</a></li>
            <li>
                <a href="alerts.php" class="<?= $halaman_aktif === 'alerts.php' ? 'active' : '' ?>">
                    <span>Peringatan</span>
                    <?php if ($jumlah_alert > 0): ?>
                        <span class="badge-count"><?= $jumlah_alert ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="profile.php" class="<?= $halaman_aktif === 'profile.php' ? 'active' : '' ?>">Profil Saya</a></li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="user-mini">
            <p><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></p>
            <small><?= htmlspecialchars($_SESSION['email']) ?></small>
        </div>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</aside>