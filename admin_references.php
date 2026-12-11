<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$errors = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $rid = (int) ($_POST['reference_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM health_references WHERE reference_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $rid);
        if (mysqli_stmt_execute($stmt)) {
            $sukses = "Aturan standar referensi berhasil dihapus.";
        }
        mysqli_stmt_close($stmt);
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $metrik = $_POST['jenis_metrik'] ?? '';
        $jk = $_POST['jenis_kelamin'] ?? 'Semua';
        $usia_min = (int) ($_POST['usia_minimal'] ?? 18);
        $usia_max = (int) ($_POST['usia_maksimal'] ?? 100);
        $bawah = trim($_POST['batas_bawah'] ?? '');
        $atas = trim($_POST['batas_atas'] ?? '');
        $satuan = trim($_POST['satuan'] ?? '');
        $sumber = trim($_POST['sumber_referensi'] ?? '');

        $metrik_valid = ['berat_badan', 'imt', 'tekanan_sistolik', 'tekanan_diastolik', 'gula_darah', 'durasi_tidur', 'konsumsi_air'];
        if (!in_array($metrik, $metrik_valid)) {
            $errors[] = "Pilih jenis metrik kesehatan yang valid.";
        }
        if (!in_array($jk, ['Semua', 'L', 'P'])) {
            $errors[] = "Pilih kelompok jenis kelamin yang valid.";
        }
        if ($usia_min < 0 || $usia_max < $usia_min) {
            $errors[] = "Rentang usia minimal dan maksimal tidak valid.";
        }
        if ($bawah === '' || $atas === '' || !is_numeric($bawah) || !is_numeric($atas) || (float) $bawah >= (float) $atas) {
            $errors[] = "Batas bawah harus lebih kecil daripada batas atas.";
        }
        if ($satuan === '' || $sumber === '') {
            $errors[] = "Satuan dan sumber referensi wajib diisi.";
        }

        if (empty($errors)) {
            $bawah_f = (float) $bawah;
            $atas_f = (float) $atas;

            if ($aksi === 'tambah') {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO health_references (jenis_metrik, jenis_kelamin, usia_minimal, usia_maksimal, batas_bawah, batas_atas, satuan, sumber_referensi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "ssiiddss", $metrik, $jk, $usia_min, $usia_max, $bawah_f, $atas_f, $satuan, $sumber);
                if (mysqli_stmt_execute($stmt)) {
                    $sukses = "Standar referensi kesehatan baru berhasil ditambahkan.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $rid = (int) ($_POST['reference_id'] ?? 0);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE health_references SET jenis_metrik=?, jenis_kelamin=?, usia_minimal=?, usia_maksimal=?, batas_bawah=?, batas_atas=?, satuan=?, sumber_referensi=?
                     WHERE reference_id=?"
                );
                mysqli_stmt_bind_param($stmt, "ssiiddssi", $metrik, $jk, $usia_min, $usia_max, $bawah_f, $atas_f, $satuan, $sumber, $rid);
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
    $stmt_e = mysqli_prepare($conn, "SELECT * FROM health_references WHERE reference_id = ?");
    mysqli_stmt_bind_param($stmt_e, "i", $eid);
    mysqli_stmt_execute($stmt_e);
    $edit_ref = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

$q_refs = mysqli_query($conn, "SELECT * FROM health_references ORDER BY jenis_metrik ASC, usia_minimal ASC");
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
                        <input type="hidden" name="reference_id" value="<?= (int) $edit_ref['reference_id'] ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Metrik</label>
                            <select name="jenis_metrik" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <?php
                                $opsi_m = [
                                    'imt' => 'Indeks Massa Tubuh (IMT)',
                                    'berat_badan' => 'Berat Badan',
                                    'tekanan_sistolik' => 'Tekanan Sistolik',
                                    'tekanan_diastolik' => 'Tekanan Diastolik',
                                    'gula_darah' => 'Gula Darah Sewaktu',
                                    'durasi_tidur' => 'Durasi Tidur',
                                    'konsumsi_air' => 'Konsumsi Air',
                                ];
                                foreach ($opsi_m as $k => $v):
                                ?>
                                    <option value="<?= $k ?>" <?= ($edit_ref['jenis_metrik'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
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
                            <input type="number" name="usia_minimal" value="<?= htmlspecialchars($edit_ref['usia_minimal'] ?? '18') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Usia Maksimal (th)</label>
                            <input type="number" name="usia_maksimal" value="<?= htmlspecialchars($edit_ref['usia_maksimal'] ?? '100') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Bawah Normal</label>
                            <input type="number" step="0.01" name="batas_bawah" placeholder="Contoh: 18.5" value="<?= htmlspecialchars($edit_ref['batas_bawah'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Batas Atas Normal</label>
                            <input type="number" step="0.01" name="batas_atas" placeholder="Contoh: 25.0" value="<?= htmlspecialchars($edit_ref['batas_atas'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Satuan</label>
                            <input type="text" name="satuan" placeholder="kg/m², mmHg, mg/dL" value="<?= htmlspecialchars($edit_ref['satuan'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sumber Referensi</label>
                            <input type="text" name="sumber_referensi" placeholder="Contoh: WHO / Kemenkes RI" value="<?= htmlspecialchars($edit_ref['sumber_referensi'] ?? '') ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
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
                                    <td class="py-3.5 px-3 font-semibold text-slate-800 capitalize"><?= str_replace('_', ' ', htmlspecialchars($r['jenis_metrik'])) ?></td>
                                    <td class="py-3.5 px-3 text-slate-600"><?= htmlspecialchars($r['jenis_kelamin']) ?></td>
                                    <td class="py-3.5 px-3 text-slate-600"><?= (int) $r['usia_minimal'] ?> – <?= (int) $r['usia_maksimal'] ?> th</td>
                                    <td class="py-3.5 px-3 font-semibold text-brand-700"><?= $r['batas_bawah'] ?> – <?= $r['batas_atas'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                    <td class="py-3.5 px-3 text-xs text-slate-500"><?= htmlspecialchars($r['sumber_referensi']) ?></td>
                                    <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="admin_references.php?edit=<?= (int) $r['reference_id'] ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors" title="Edit">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </a>
                                            <form method="POST" action="admin_references.php" onsubmit="return confirm('Hapus standar referensi ini?')" class="inline">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="reference_id" value="<?= (int) $r['reference_id'] ?>">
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