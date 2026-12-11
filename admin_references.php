<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];
$errors = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $rid = (int) ($_POST['range_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM reference_ranges WHERE range_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $rid);
        if (mysqli_stmt_execute($stmt)) {
            $sukses = "Aturan standar referensi berhasil dihapus.";
        }
        mysqli_stmt_close($stmt);
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $metric_id = (int) ($_POST['metric_id'] ?? 0);
        $jk = $_POST['jenis_kelamin'] ?? 'Semua';
        $usia_min = (int) ($_POST['usia_min'] ?? 18);
        $usia_maks = (int) ($_POST['usia_maks'] ?? 120);
        $min_raw = trim($_POST['nilai_min'] ?? '');
        $max_raw = trim($_POST['nilai_maks'] ?? '');
        $sumber = trim($_POST['sumber'] ?? '');

        if ($metric_id <= 0) {
            $errors[] = "Pilih jenis metrik kesehatan.";
        }
        if (!in_array($jk, ['Semua', 'L', 'P'])) {
            $errors[] = "Pilih kelompok jenis kelamin yang valid.";
        }
        if ($usia_min < 0 || $usia_maks < $usia_min) {
            $errors[] = "Rentang usia minimal dan maksimal tidak valid.";
        }
        if ($min_raw === '' || $max_raw === '' || !is_numeric($min_raw) || !is_numeric($max_raw) || (float) $min_raw >= (float) $max_raw) {
            $errors[] = "Nilai minimal harus lebih kecil daripada nilai maksimal.";
        }
        if ($sumber === '') {
            $errors[] = "Sumber referensi wajib diisi.";
        }

        if (empty($errors)) {
            $min_f = (float) $min_raw;
            $max_f = (float) $max_raw;

            if ($aksi === 'tambah') {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO reference_ranges (metric_id, usia_min, usia_maks, jenis_kelamin, nilai_min, nilai_maks, sumber, updated_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "iiisddsi", $metric_id, $usia_min, $usia_maks, $jk, $min_f, $max_f, $sumber, $admin_id);
                if (mysqli_stmt_execute($stmt)) {
                    $sukses = "Standar referensi kesehatan baru berhasil ditambahkan.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $rid = (int) ($_POST['range_id'] ?? 0);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE reference_ranges SET metric_id=?, usia_min=?, usia_maks=?, jenis_kelamin=?, nilai_min=?, nilai_maks=?, sumber=?, updated_by=?
                     WHERE range_id=?"
                );
                mysqli_stmt_bind_param($stmt, "iiisddsii", $metric_id, $usia_min, $usia_maks, $jk, $min_f, $max_f, $sumber, $admin_id, $rid);
                if (mysqli_stmt_execute($stmt)) {
                    $sukses = "Perubahan standar referensi berhasil disimpan.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$edit_ref = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $stmt_e = mysqli_prepare($conn, "SELECT * FROM reference_ranges WHERE range_id = ?");
    mysqli_stmt_bind_param($stmt_e, "i", $eid);
    mysqli_stmt_execute($stmt_e);
    $edit_ref = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

$q_metrics = mysqli_query($conn, "SELECT * FROM metric_types ORDER BY metric_id ASC");
$daftar_metrik = [];
while ($m = mysqli_fetch_assoc($q_metrics)) {
    $daftar_metrik[] = $m;
}

$q_refs = mysqli_query(
    $conn,
    "SELECT rr.*, mt.nama_metrik, mt.satuan, u.nama_lengkap AS admin_nama
     FROM reference_ranges rr
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     LEFT JOIN users u ON rr.updated_by = u.user_id
     ORDER BY mt.metric_id ASC, rr.usia_min ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Standar Referensi - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_admin.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Parameter Medis</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Manajemen Standar Referensi</h1>
                <p class="text-sm text-slate-500 mt-0.5">Atur ambang batas normal WHO & Kemenkes RI yang digunakan untuk validasi kesehatan pengguna.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="soft-card p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">
                        <?= $edit_ref ? 'Edit Aturan Standar Referensi' : 'Tambah Standar Referensi Baru' ?>
                    </h2>
                    <?php if ($edit_ref): ?>
                        <a href="admin_references.php" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</a>
                    <?php endif; ?>
                </div>

                <form method="POST" action="admin_references.php" class="space-y-4">
                    <input type="hidden" name="aksi" value="<?= $edit_ref ? 'ubah' : 'tambah' ?>">
                    <?php if ($edit_ref): ?>
                        <input type="hidden" name="range_id" value="<?= (int) $edit_ref['range_id'] ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Metrik</label>
                            <select name="metric_id" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="">Pilih metrik</option>
                                <?php foreach ($daftar_metrik as $m): ?>
                                    <option value="<?= (int) $m['metric_id'] ?>" <?= ((int) ($edit_ref['metric_id'] ?? 0) === (int) $m['metric_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($m['nama_metrik']) ?> (<?= htmlspecialchars($m['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <option value="Semua" <?= ($edit_ref['jenis_kelamin'] ?? '') === 'Semua' ? 'selected' : '' ?>>Semua</option>
                                <option value="L" <?= ($edit_ref['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                                <option value="P" <?= ($edit_ref['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Usia Minimal (th)</label>
                            <input type="number" name="usia_min" value="<?= htmlspecialchars($edit_ref['usia_min'] ?? '18') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Usia Maksimal (th)</label>
                            <input type="number" name="usia_maks" value="<?= htmlspecialchars($edit_ref['usia_maks'] ?? '120') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Minimal Normal</label>
                            <input type="number" step="0.01" name="nilai_min" placeholder="Contoh: 18.50" value="<?= htmlspecialchars($edit_ref['nilai_min'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Maksimal Normal</label>
                            <input type="number" step="0.01" name="nilai_maks" placeholder="Contoh: 22.90" value="<?= htmlspecialchars($edit_ref['nilai_maks'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sumber Referensi</label>
                            <input type="text" name="sumber" placeholder="Contoh: WHO Asia-Pacific / Kemenkes RI" value="<?= htmlspecialchars($edit_ref['sumber'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn-smooth inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span><?= $edit_ref ? 'Simpan Perubahan' : 'Simpan Standar Referensi' ?></span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="soft-card p-6">
                <h2 class="font-display text-lg font-bold text-slate-900 mb-4">Daftar Standar Referensi Terdaftar</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-3 px-3">Metrik</th>
                                <th class="py-3 px-3">Gender</th>
                                <th class="py-3 px-3">Rentang Usia</th>
                                <th class="py-3 px-3">Batas Normal</th>
                                <th class="py-3 px-3">Sumber</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php while ($r = mysqli_fetch_assoc($q_refs)): ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-3 font-semibold text-slate-800"><?= htmlspecialchars($r['nama_metrik']) ?></td>
                                    <td class="py-3.5 px-3 text-slate-600"><?= htmlspecialchars($r['jenis_kelamin']) ?></td>
                                    <td class="py-3.5 px-3 text-slate-600"><?= (int) $r['usia_min'] ?> – <?= (int) $r['usia_maks'] ?> th</td>
                                    <td class="py-3.5 px-3 font-semibold text-brand-700"><?= $r['nilai_min'] ?> – <?= $r['nilai_maks'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                    <td class="py-3.5 px-3 text-xs text-slate-500"><?= htmlspecialchars($r['sumber']) ?></td>
                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="admin_references.php?edit=<?= (int) $r['range_id'] ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors" title="Edit">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </a>
                                            <form method="POST" action="admin_references.php" onsubmit="return confirm('Hapus standar referensi ini?')" class="inline">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="range_id" value="<?= (int) $r['range_id'] ?>">
                                                <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>