<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div>
        <div class="sidebar-brand">
            <h2>Got’ ur Health!</h2>
            <span>Panel Administrator</span>
        </div>

        <ul class="nav-menu">
            <li><a href="admin_dashboard.php" class="<?= $halaman_aktif === 'admin_dashboard.php' ? 'active' : '' ?>">Ringkasan Sistem</a></li>
            <li><a href="admin_references.php" class="<?= $halaman_aktif === 'admin_references.php' ? 'active' : '' ?>">Batas Referensi</a></li>
            <li><a href="admin_users.php" class="<?= $halaman_aktif === 'admin_users.php' ? 'active' : '' ?>">Manajemen Pengguna</a></li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="user-mini">
            <p><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></p>
            <small>Administrator</small>
        </div>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</aside>