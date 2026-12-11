<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$user_id_nav = (int) ($_SESSION['user_id'] ?? 0);
$nama_nav =$_SESSION['nama_lengkap'] ?? 'Pengguna';

$jml_notif_nav = 0;
if (isset($conn) &&$user_id_nav > 0) {
    $q_notif_nav = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM alerts WHERE user_id = $user_id_nav AND status_baca = 'belum_dibaca'");
    if ($q_notif_nav) {
        $jml_notif_nav = (int) mysqli_fetch_assoc($q_notif_nav)['jml'];
    }
}

$menu_user = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard', 'ikon' => 'layout-dashboard'],
    ['file' => 'logs.php', 'label' => 'Log Kesehatan', 'ikon' => 'clipboard-list'],
    ['file' => 'trends.php', 'label' => 'Analisis Tren', 'ikon' => 'trending-up'],
    ['file' => 'goals.php', 'label' => 'Target Kesehatan', 'ikon' => 'target'],
    ['file' => 'alerts.php', 'label' => 'Peringatan', 'ikon' => 'bell', 'badge' => $jml_notif_nav],
    ['file' => 'profile.php', 'label' => 'Profil & Standar', 'ikon' => 'user-cog'],
];
?>
<aside id="sidebarUser" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200/90 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">
    <div>
        <div class="h-16 px-6 flex items-center justify-between border-b border-slate-100">
            <a href="dashboard.php" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-brand-600 text-white flex items-center justify-center shadow-md shadow-brand-600/20">
                    <i data-lucide="activity" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="font-display font-bold text-base text-slate-900 tracking-tight block leading-none">Got’ ur Health!</span>
                    <span class="text-[11px] text-slate-400 font-medium mt-1 block">Wellness Monitor</span>
                </div>
            </a>
            <button type="button" onclick="toggleSidebarUser()" class="lg:hidden text-slate-400 hover:text-slate-700 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <nav class="p-4 space-y-1">
            <?php foreach ($menu_user as$item): ?>
                <?php $aktif = ($halaman_aktif ===$item['file']); ?>
                <a href="<?= $item['file'] ?>"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $aktif ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <span class="flex items-center gap-3">
                        <i data-lucide="<?= $item['ikon'] ?>" class="w-4 h-4 <?= $aktif ? 'text-brand-600' : 'text-slate-400' ?>"></i>
                        <span><?= $item['label'] ?></span>
                    </span>
                    <?php if (!empty($item['badge']) &&$item['badge'] > 0): ?>
                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-rose-500 text-white">
                            <?= $item['badge'] ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="p-4 border-t border-slate-100 space-y-3">
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-100">
            <div class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-display font-bold text-sm flex items-center justify-center shrink-0">
                <?= strtoupper(substr($nama_nav, 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-900 truncate"><?= htmlspecialchars($nama_nav) ?></p>
                <p class="text-[11px] text-slate-400 truncate">Akun Pengguna</p>
            </div>
        </div>
        <a href="logout.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Keluar Sesi</span>
        </a>
    </div>
</aside>

<div id="backdropUser" onclick="toggleSidebarUser()" class="fixed inset-0 bg-slate-900/30 backdrop-blur-xs z-30 hidden lg:hidden"></div>

<header class="lg:hidden sticky top-0 z-20 h-14 bg-white/90 backdrop-blur-md border-b border-slate-200 px-4 flex items-center justify-between">
    <button type="button" onclick="toggleSidebarUser()" class="p-2 -ml-2 text-slate-600 hover:text-slate-900">
        <i data-lucide="menu" class="w-5 h-5"></i>
    </button>
    <span class="font-display font-bold text-sm text-slate-900">Got’ ur Health!</span>
    <a href="alerts.php" class="relative p-2 text-slate-600">
        <i data-lucide="bell" class="w-5 h-5"></i>
        <?php if ($jml_notif_nav > 0): ?>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-rose-500"></span>
        <?php endif; ?>
    </a>
</header>

<script>
function toggleSidebarUser() {
    document.getElementById('sidebarUser').classList.toggle('-translate-x-full');
    document.getElementById('backdropUser').classList.toggle('hidden');
}
</script>