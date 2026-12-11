<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$nama_admin =$_SESSION['nama_lengkap'] ?? 'Administrator';

$menu_admin = [
    ['file' => 'admin_dashboard.php', 'label' => 'Ringkasan Sistem', 'ikon' => 'layout-dashboard'],
    ['file' => 'admin_references.php', 'label' => 'Standar Referensi', 'ikon' => 'book-open-check'],
    ['file' => 'admin_users.php', 'label' => 'Manajemen Pengguna', 'ikon' => 'users'],
];
?>
<aside id="sidebarAdmin" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200/90 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">
    <div>
        <div class="h-16 px-6 flex items-center justify-between border-b border-slate-100">
            <a href="admin_dashboard.php" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-md shadow-slate-900/15">
                    <i data-lucide="shield-check" class="w-5 h-5 text-brand-400"></i>
                </div>
                <div>
                    <span class="font-display font-bold text-base text-slate-900 tracking-tight block leading-none">Got’ ur Health!</span>
                    <span class="text-[11px] text-brand-600 font-semibold mt-1 block">Admin Control Panel</span>
                </div>
            </a>
            <button type="button" onclick="toggleSidebarAdmin()" class="lg:hidden text-slate-400 hover:text-slate-700 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <nav class="p-4 space-y-1">
            <?php foreach ($menu_admin as$item): ?>
                <?php $aktif = ($halaman_aktif ===$item['file']); ?>
                <a href="<?= $item['file'] ?>"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $aktif ? 'bg-brand-50 text-brand-700 font-semibold shadow-2xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>">
                    <i data-lucide="<?= $item['ikon'] ?>" class="w-4 h-4 <?= $aktif ? 'text-brand-600' : 'text-slate-400' ?>"></i>
                    <span><?= $item['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="p-4 border-t border-slate-100 space-y-3">
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-100">
            <div class="w-9 h-9 rounded-full bg-slate-900 text-white font-display font-bold text-sm flex items-center justify-center shrink-0">
                <?= strtoupper(substr($nama_admin, 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-900 truncate"><?= htmlspecialchars($nama_admin) ?></p>
                <p class="text-[11px] text-brand-600 font-medium truncate">Administrator</p>
            </div>
        </div>
        <a href="logout.php" class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Keluar Sesi</span>
        </a>
    </div>
</aside>

<div id="backdropAdmin" onclick="toggleSidebarAdmin()" class="fixed inset-0 bg-slate-900/30 backdrop-blur-xs z-30 hidden lg:hidden"></div>

<header class="lg:hidden sticky top-0 z-20 h-14 bg-white/90 backdrop-blur-md border-b border-slate-200 px-4 flex items-center justify-between">
    <button type="button" onclick="toggleSidebarAdmin()" class="p-2 -ml-2 text-slate-600 hover:text-slate-900">
        <i data-lucide="menu" class="w-5 h-5"></i>
    </button>
    <span class="font-display font-bold text-sm text-slate-900">Admin Panel · Got’ ur Health!</span>
    <span class="w-6"></span>
</header>

<script>
function toggleSidebarAdmin() {
    document.getElementById('sidebarAdmin').classList.toggle('-translate-x-full');
    document.getElementById('backdropAdmin').classList.toggle('hidden');
}
</script>