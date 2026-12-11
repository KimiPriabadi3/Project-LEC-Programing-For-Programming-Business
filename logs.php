<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$errors = [];
$sukses = '';

$stmt_u = mysqli_prepare($conn, "SELECT tanggal_lahir, jenis_kelamin, tinggi_badan FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
mysqli_stmt_close($stmt_u);

$usia = (new DateTime())->diff(new DateTime($profil['tanggal_lahir']))->y;
$tinggi_m = ((float) $profil['tinggi_badan']) / 100;

function periksaDanBuatPeringatan($conn, $user_id, $log_id, $usia, $jk, $tinggi_m, $berat, $sistolik, $diastolik, $gula, $tidur, $air) {
    mysqli_query($conn, "DELETE FROM alerts WHERE log_id = " . (int) $log_id);

    $metrik_nilai = [
        'berat_badan' => $berat,
        'tekanan_sistolik' => $sistolik,
        'tekanan_diastolik' => $diastolik,
        'gula_darah' => $gula,
        'durasi_tidur' => $tidur,
        'konsumsi_air' => $air,
        'imt' => ($berat !== null && $tinggi_m > 0) ? round($berat / ($tinggi_m * $tinggi_m), 1) : null,
    ];

    $label_metrik = [
        'berat_badan' => 'Berat Badan',
        'tekanan_sistolik' => 'Tekanan Darah Sistolik',
        'tekanan_diastolik' => 'Tekanan Darah Diastolik',
        'gula_darah' => 'Gula Darah Sewaktu',
        'durasi_tidur' => 'Durasi Tidur',
        'konsumsi_air' => 'Konsumsi Air Harian',
        'imt' => 'Indeks Massa Tubuh (IMT)',
    ];

    $q_ref = mysqli_query($conn, "SELECT * FROM health_references");
    while ($ref = mysqli_fetch_assoc($q_ref)) {
        $m = $ref['jenis_metrik'];
        if (!isset($metrik_nilai[$m]) || $metrik_nilai[$m] === null) {
            continue;
        }
        if ($ref['jenis_kelamin'] !== 'Semua' && $ref['jenis_kelamin'] !== $jk) {
            continue;
        }
        if ($usia < (int) $ref['usia_minimal'] || $usia > (int) $ref['usia_maksimal']) {
            continue;
        }

        $val = (float) $metrik_nilai[$m];
        $min = (float) $ref['batas_bawah'];
        $max = (float) $ref['batas_atas'];

        if ($val < $min || $val > $max) {
            $arah = ($val < $min) ? "di bawah batas minimal" : "melebihi batas maksimal";
            $pesan = $label_metrik[$m] . " tercatat " . $val . " " . $ref['satuan'] . " (" . $arah . " standar " . $ref['sumber_referensi'] . ": " . $min . "–" . $max . " " . $ref['satuan'] . ").";
            $stmt_al = mysqli_prepare($conn, "INSERT INTO alerts (user_id, log_id, jenis_metrik, pesan_peringatan, status_baca) VALUES (?, ?, ?, ?, 'belum_dibaca')");
            mysqli_stmt_bind_param($stmt_al, "iiss", $user_id, $log_id, $m, $pesan);
            mysqli_stmt_execute($stmt_al);
            mysqli_stmt_close($stmt_al);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $hapus_id = (int) ($_POST['log_id'] ?? 0);
        $stmt_del = mysqli_prepare($conn, "DELETE FROM health_logs WHERE log_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt_del, "ii", $hapus_id, $user_id);
        if (mysqli_stmt_execute($stmt_del)) {
            $sukses = "Catatan log kesehatan berhasil dihapus.";
        }
        mysqli_stmt_close($stmt_del);
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $tanggal = $_POST['tanggal_catat'] ?? '';
        $berat = $_POST['berat_badan'] !== '' ? (float) $_POST['berat_badan'] : null;
        $sistolik = $_POST['tekanan_sistolik'] !== '' ? (int) $_POST['tekanan_sistolik'] : null;
        $diastolik = $_POST['tekanan_diastolik'] !== '' ? (int) $_POST['tekanan_diastolik'] : null;
        $gula = $_POST['gula_darah'] !== '' ? (float) $_POST['gula_darah'] : null;
        $tidur = $_POST['durasi_tidur'] !== '' ? (float) $_POST['durasi_tidur'] : null;
        $air = $_POST['konsumsi_air'] !== '' ? (float) $_POST['konsumsi_air'] : null;
        $catatan = trim($_POST['catatan_harian'] ?? '');

        if ($tanggal === '') {
            $errors[] = "Tanggal pencatatan wajib diisi.";
        }
        if ($berat === null && $sistolik === null && $diastolik === null && $gula === null && $tidur === null && $air === null) {
            $errors[] = "Isi minimal satu metrik kesehatan sebelum menyimpan.";
        }
        if ($berat !== null && ($berat < 25 || $berat > 300)) {
            $errors[] = "Berat badan harus antara 25 kg hingga 300 kg.";
        }
        if ($sistolik !== null && ($sistolik < 60 || $sistolik > 260)) {
            $errors[] = "Tekanan sistolik harus antara 60 hingga 260 mmHg.";
        }
        if ($diastolik !== null && ($diastolik < 40 || $diastolik > 160)) {
            $errors[] = "Tekanan diastolik harus antara 40 hingga 160 mmHg.";
        }
        if ($gula !== null && ($gula < 30 || $gula > 600)) {
            $errors[] = "Gula darah harus antara 30 hingga 600 mg/dL.";
        }
        if ($tidur !== null && ($tidur < 0 || $tidur > 24)) {
            $errors[] = "Durasi tidur harus antara 0 hingga 24 jam.";
        }
        if ($air !== null && ($air < 0 || $air > 15)) {
            $errors[] = "Konsumsi air harus antara 0 hingga 15 liter.";
        }

        if (empty($errors)) {
            if ($aksi === 'tambah') {
                $stmt_in = mysqli_prepare(
                    $conn,
                    "INSERT INTO health_logs (user_id, tanggal_catat, berat_badan, tekanan_sistolik, tekanan_diastolik, gula_darah, durasi_tidur, konsumsi_air, catatan_harian)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt_in, "isdiiddds", $user_id, $tanggal, $berat, $sistolik, $diastolik, $gula, $tidur, $air, $catatan);
                if (mysqli_stmt_execute($stmt_in)) {
                    $new_id = mysqli_insert_id($conn);
                    periksaDanBuatPeringatan($conn, $user_id, $new_id, $usia, $profil['jenis_kelamin'], $tinggi_m, $berat, $sistolik, $diastolik, $gula, $tidur, $air);
                    $sukses = "Log kesehatan baru berhasil disimpan dan dievaluasi.";
                }
                mysqli_stmt_close($stmt_in);
            } else {
                $edit_id = (int) ($_POST['log_id'] ?? 0);
                $stmt_up = mysqli_prepare(
                    $conn,
                    "UPDATE health_logs SET tanggal_catat=?, berat_badan=?, tekanan_sistolik=?, tekanan_diastolik=?, gula_darah=?, durasi_tidur=?, konsumsi_air=?, catatan_harian=?
                     WHERE log_id=? AND user_id=?"
                );
                mysqli_stmt_bind_param($stmt_up, "sdiidddsii", $tanggal, $berat, $sistolik, $diastolik, $gula, $tidur, $air, $catatan, $edit_id, $user_id);
                if (mysqli_stmt_execute($stmt_up)) {
                    periksaDanBuatPeringatan($conn, $user_id, $edit_id, $usia, $profil['jenis_kelamin'], $tinggi_m, $berat, $sistolik, $diastolik, $gula, $tidur, $air);
                    $sukses = "Perubahan log kesehatan berhasil diperbarui.";
                }
                mysqli_stmt_close($stmt_up);
            }
        }
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $stmt_e = mysqli_prepare($conn, "SELECT * FROM health_logs WHERE log_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt_e, "ii", $eid, $user_id);
    mysqli_stmt_execute($stmt_e);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

$filter_mulai = $_GET['mulai'] ?? '';
$filter_selesai = $_GET['selesai'] ?? '';
$where_filter = "WHERE user_id = $user_id";
if ($filter_mulai !== '') {
    $where_filter .= " AND tanggal_catat >= '" . mysqli_real_escape_string($conn, $filter_mulai) . "'";
}
if ($filter_selesai !== '') {
    $where_filter .= " AND tanggal_catat <= '" . mysqli_real_escape_string($conn, $filter_selesai) . "'";
}
$q_logs = mysqli_query($conn, "SELECT * FROM health_logs $where_filter ORDER BY tanggal_catat DESC, log_id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Kesehatan - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Pencatatan Harian</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Log Kesehatan</h1>
                <p class="text-sm text-slate-500 mt-0.5">Input metrik harian untuk mendapatkan evaluasi otomatis sesuai standar referensi.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                            <span><?= htmlspecialchars($err) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="soft-card p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">
                        <?= $edit_data ? 'Edit Catatan Kesehatan' : 'Tambah Catatan Baru' ?>
                    </h2>
                    <?php if ($edit_data): ?>
                        <a href="logs.php" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</a>
                    <?php endif; ?>
                </div>

                <form method="POST" action="logs.php" class="space-y-4">
                    <input type="hidden" name="aksi" value="<?= $edit_data ? 'ubah' : 'tambah' ?>">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="log_id" value="<?= (int) $edit_data['log_id'] ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Pencatatan</label>
                            <input type="date" name="tanggal_catat" value="<?= htmlspecialchars($edit_data['tanggal_catat'] ?? date('Y-m-d')) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Berat Badan (kg)</label>
                            <input type="number" step="0.1" name="berat_badan" placeholder="Contoh: 62.5" value="<?= htmlspecialchars($edit_data['berat_badan'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tekanan Sistolik (mmHg)</label>
                            <input type="number" name="tekanan_sistolik" placeholder="Contoh: 118" value="<?= htmlspecialchars($edit_data['tekanan_sistolik'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tekanan Diastolik (mmHg)</label>
                            <input type="number" name="tekanan_diastolik" placeholder="Contoh: 76" value="<?= htmlspecialchars($edit_data['tekanan_diastolik'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Gula Darah (mg/dL)</label>
                            <input type="number" step="0.1" name="gula_darah" placeholder="Contoh: 98" value="<?= htmlspecialchars($edit_data['gula_darah'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Durasi Tidur (jam)</label>
                            <input type="number" step="0.1" name="durasi_tidur" placeholder="Contoh: 7.5" value="<?= htmlspecialchars($edit_data['durasi_tidur'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Konsumsi Air (liter)</label>
                            <input type="number" step="0.1" name="konsumsi_air" placeholder="Contoh: 2.2" value="<?= htmlspecialchars($edit_data['konsumsi_air'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Harian</label>
                            <input type="text" name="catatan_harian" placeholder="Aktivitas / kondisi hari ini" value="<?= htmlspecialchars($edit_data['catatan_harian'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn-smooth inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span><?= $edit_data ? 'Simpan Perubahan' : 'Simpan Catatan' ?></span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="soft-card p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">Riwayat Catatan Kesehatan</h2>
                    <form method="GET" action="logs.php" class="flex flex-wrap items-center gap-2">
                        <input type="date" name="mulai" value="<?= htmlspecialchars($filter_mulai) ?>" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg">
                        <span class="text-xs text-slate-400">s/d</span>
                        <input type="date" name="selesai" value="<?= htmlspecialchars($filter_selesai) ?>" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg">
                        <button type="submit" class="px-3.5 py-1.5 bg-slate-800 text-white text-xs font-semibold rounded-lg hover:bg-slate-900 cursor-pointer">Filter</button>
                        <?php if ($filter_mulai !== '' || $filter_selesai !== ''): ?>
                            <a href="logs.php" class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-800">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-3 px-3">Tanggal</th>
                                <th class="py-3 px-3">Berat / IMT</th>
                                <th class="py-3 px-3">Tekanan Darah</th>
                                <th class="py-3 px-3">Gula Darah</th>
                                <th class="py-3 px-3">Tidur</th>
                                <th class="py-3 px-3">Air</th>
                                <th class="py-3 px-3">Catatan</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if (mysqli_num_rows($q_logs) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($q_logs)): ?>
                                    <?php $imt_row = ($row['berat_badan'] !== null && $tinggi_m > 0) ? round((float) $row['berat_badan'] / ($tinggi_m * $tinggi_m), 1) : null; ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3.5 px-3 font-semibold text-slate-800 whitespace-nowrap"><?= date('d M Y', strtotime($row['tanggal_catat'])) ?></td>
                                        <td class="py-3.5 px-3 whitespace-nowrap">
                                            <?= $row['berat_badan'] !== null ? number_format((float) $row['berat_badan'], 1) . ' kg' : '-' ?>
                                            <?= $imt_row !== null ? '<span class="ml-1 text-xs text-brand-700 font-semibold">(' . $imt_row . ')</span>' : '' ?>
                                        </td>
                                        <td class="py-3.5 px-3 whitespace-nowrap"><?= $row['tekanan_sistolik'] !== null ? $row['tekanan_sistolik'] . '/' . $row['tekanan_diastolik'] . ' mmHg' : '-' ?></td>
                                        <td class="py-3.5 px-3 whitespace-nowrap"><?= $row['gula_darah'] !== null ? number_format((float) $row['gula_darah'], 0) . ' mg/dL' : '-' ?></td>
                                        <td class="py-3.5 px-3 whitespace-nowrap"><?= $row['durasi_tidur'] !== null ? number_format((float) $row['durasi_tidur'], 1) . ' jam' : '-' ?></td>
                                        <td class="py-3.5 px-3 whitespace-nowrap"><?= $row['konsumsi_air'] !== null ? number_format((float) $row['konsumsi_air'], 1) . ' L' : '-' ?></td>
                                        <td class="py-3.5 px-3 text-xs text-slate-500 max-w-xs truncate"><?= htmlspecialchars($row['catatan_harian'] ?: '-') ?></td>
                                        <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="logs.php?edit=<?= (int) $row['log_id'] ?>" class="p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors" title="Edit">
                                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                                </a>
                                                <form method="POST" action="logs.php" onsubmit="return confirm('Hapus catatan kesehatan ini?')" class="inline">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="log_id" value="<?= (int) $row['log_id'] ?>">
                                                    <button type="submit" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-xs text-slate-400">Belum ada catatan log kesehatan yang sesuai.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
