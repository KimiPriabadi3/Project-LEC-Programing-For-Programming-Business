<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$errors = [];
$sukses = '';
$peringatan_langsung = '';

$stmt_u = mysqli_prepare($conn, "SELECT tanggal_lahir, jenis_kelamin, tinggi_badan FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt_u, "i", $user_id);
mysqli_stmt_execute($stmt_u);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
mysqli_stmt_close($stmt_u);

$usia = (new DateTime())->diff(new DateTime($profil['tanggal_lahir']))->y;
$jk = $profil['jenis_kelamin'];
$tinggi_m = ((float) $profil['tinggi_badan']) / 100;

function evaluasiLogOtomatis($conn, $user_id, $log_id, $metric_id, $nilai, $usia, $jk, $tinggi_m) {
    mysqli_query($conn, "DELETE FROM alerts WHERE log_id = " . (int) $log_id);

    $q_mt = mysqli_query($conn, "SELECT kode_metrik, nama_metrik, satuan FROM metric_types WHERE metric_id = " . (int) $metric_id);
    $mt = mysqli_fetch_assoc($q_mt);
    if (!$mt) {
        return '';
    }

    $target_metric_id = (int) $metric_id;
    $nilai_cek = (float) $nilai;
    $label_cek = $mt['nama_metrik'];
    $satuan_cek = $mt['satuan'];

    if ($mt['kode_metrik'] === 'WEIGHT' and $tinggi_m > 0) {
        $q_bmi = mysqli_query($conn, "SELECT metric_id, nama_metrik, satuan FROM metric_types WHERE kode_metrik = 'BMI' LIMIT 1");
        if ($bmi_mt = mysqli_fetch_assoc($q_bmi)) {
            $target_metric_id = (int) $bmi_mt['metric_id'];
            $nilai_cek = round($nilai_cek / ($tinggi_m * $tinggi_m), 1);
            $label_cek = $bmi_mt['nama_metrik'];
            $satuan_cek = $bmi_mt['satuan'];
        }
    }

    $q_ref = mysqli_query(
        $conn,
        "SELECT range_id, nilai_min, nilai_maks, sumber
         FROM reference_ranges
         WHERE metric_id = $target_metric_id
           AND (jenis_kelamin = 'Semua' OR jenis_kelamin = '$jk')
           AND $usia BETWEEN usia_min AND usia_maks
         LIMIT 1"
    );

    if ($ref = mysqli_fetch_assoc($q_ref)) {
        $min = (float) $ref['nilai_min'];
        $max = (float) $ref['nilai_maks'];
        $range_id = (int) $ref['range_id'];

        if ($nilai_cek < $min or $nilai_cek > $max) {
            $kategori = ($nilai_cek < $min) ? 'terlalu_rendah' : 'terlalu_tinggi';
            $arah = ($nilai_cek < $min) ? 'di bawah batas minimal' : 'melebihi batas maksimal';
            $pesan = "$label_cek tercatat $nilai_cek $satuan_cek ($arah standar {$ref['sumber']}: $min – $max $satuan_cek).";

            $stmt_al = mysqli_prepare($conn, "INSERT INTO alerts (user_id, log_id, range_id, kategori, pesan, is_read) VALUES (?, ?, ?, ?, ?, 0)");
            mysqli_stmt_bind_param($stmt_al, "iiiss", $user_id, $log_id, $range_id, $kategori, $pesan);
            mysqli_stmt_execute($stmt_al);
            mysqli_stmt_close($stmt_al);

            return $pesan;
        }
    }

    return '';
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
    } elseif ($aksi === 'tambah' or $aksi === 'ubah') {
        $metric_id = (int) ($_POST['metric_id'] ?? 0);
        $nilai_raw = trim($_POST['nilai'] ?? '');
        $waktu_raw = trim($_POST['waktu_catat'] ?? '');
        $catatan = trim($_POST['catatan'] ?? '');

        if ($metric_id <= 0) {
            $errors[] = "Silakan pilih jenis metrik kesehatan.";
        }
        if ($nilai_raw === '' or !is_numeric($nilai_raw) or (float) $nilai_raw <= 0) {
            $errors[] = "Nilai pengukuran wajib diisi dengan angka positif.";
        }
        if ($waktu_raw === '') {
            $errors[] = "Waktu pengukuran wajib diisi.";
        }

        if (empty($errors)) {
            $nilai_f = (float) $nilai_raw;
            $waktu_sql = str_replace('T', ' ', $waktu_raw);
            if (strlen($waktu_sql) === 16) {
                $waktu_sql .= ':00';
            }

            if ($aksi === 'tambah') {
                $stmt_in = mysqli_prepare($conn, "INSERT INTO health_logs (user_id, metric_id, nilai, waktu_catat, catatan) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_in, "iidss", $user_id, $metric_id, $nilai_f, $waktu_sql, $catatan);
                if (mysqli_stmt_execute($stmt_in)) {
                    $new_id = mysqli_insert_id($conn);
                    $peringatan_langsung = evaluasiLogOtomatis($conn, $user_id, $new_id, $metric_id, $nilai_f, $usia, $jk, $tinggi_m);
                    $sukses = "Catatan kesehatan baru berhasil disimpan.";
                }
                mysqli_stmt_close($stmt_in);
            } else {
                $edit_id = (int) ($_POST['log_id'] ?? 0);
                $stmt_up = mysqli_prepare($conn, "UPDATE health_logs SET metric_id = ?, nilai = ?, waktu_catat = ?, catatan = ? WHERE log_id = ? AND user_id = ?");
                mysqli_stmt_bind_param($stmt_up, "idssii", $metric_id, $nilai_f, $waktu_sql, $catatan, $edit_id, $user_id);
                if (mysqli_stmt_execute($stmt_up)) {
                    $peringatan_langsung = evaluasiLogOtomatis($conn, $user_id, $edit_id, $metric_id, $nilai_f, $usia, $jk, $tinggi_m);
                    $sukses = "Perubahan catatan kesehatan berhasil diperbarui.";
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

$ref_info_map = [];
$q_ref_all = mysqli_query(
    $conn,
    "SELECT mt.kode_metrik, rr.nilai_min, rr.nilai_maks, rr.sumber, mt.satuan
     FROM reference_ranges rr
     JOIN metric_types mt ON rr.metric_id = mt.metric_id
     WHERE (rr.jenis_kelamin = 'Semua' OR rr.jenis_kelamin = '$jk')
       AND $usia BETWEEN rr.usia_min AND rr.usia_maks"
);
while ($r = mysqli_fetch_assoc($q_ref_all)) {
    $ref_info_map[$r['kode_metrik']] = $r;
}

$contoh_map = [
    'WEIGHT' => '60.5',
    'BP_SYS' => '115',
    'BP_DIA' => '75',
    'BG_FASTING' => '88',
    'SLEEP' => '7.5',
    'WATER' => '2.2'
];

$q_metrics = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik != 'BMI' ORDER BY metric_id ASC");
$daftar_metrik = [];
while ($m = mysqli_fetch_assoc($q_metrics)) {
    $kode = $m['kode_metrik'];
    $hint_normal = '';
    if ($kode === 'WEIGHT' and isset($ref_info_map['BMI']) and $tinggi_m > 0) {
        $b_min = round($ref_info_map['BMI']['nilai_min'] * $tinggi_m * $tinggi_m, 1);
        $b_max = round($ref_info_map['BMI']['nilai_maks'] * $tinggi_m * $tinggi_m, 1);
        $hint_normal = "Kisaran ideal untuk tinggi " . number_format((float) $profil['tinggi_badan'], 0) . " cm: $b_min – $b_max kg (IMT {$ref_info_map['BMI']['nilai_min']}–{$ref_info_map['BMI']['nilai_maks']})";
    } elseif (isset($ref_info_map[$kode])) {
        $rf = $ref_info_map[$kode];
        $hint_normal = "Batas normal ({$rf['sumber']}): {$rf['nilai_min']} – {$rf['nilai_maks']} {$rf['satuan']}";
    }
    $m['contoh'] = $contoh_map[$kode] ?? '0';
    $m['hint_normal'] = $hint_normal;
    $daftar_metrik[] = $m;
}

$filter_metric = (int) ($_GET['metric_id'] ?? 0);
$where = "WHERE hl.user_id = $user_id";
if ($filter_metric > 0) {
    $where .= " AND hl.metric_id = $filter_metric";
}

$q_logs = mysqli_query(
    $conn,
    "SELECT hl.*, mt.kode_metrik, mt.nama_metrik, mt.satuan
     FROM health_logs hl
     JOIN metric_types mt ON hl.metric_id = mt.metric_id
     $where
     ORDER BY hl.waktu_catat DESC, hl.log_id DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat & Riwayat Metrik Kesehatan - Got’ ur Health!</title>
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Pencatatan Harian</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Catat & Riwayat Metrik Kesehatan</h1>
                <p class="text-sm text-slate-500 mt-0.5">Input pengukuran harian untuk evaluasi otomatis berdasarkan standar WHO & Kemenkes RI.</p>
            </div>

            <?php if ($peringatan_langsung !== ''): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
                        <div>
                            <span class="font-bold block text-rose-900 mb-0.5">Peringatan Kesehatan Terdeteksi!</span>
                            <span><?= htmlspecialchars($peringatan_langsung) ?></span>
                        </div>
                    </div>
                    <a href="alerts.php" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold whitespace-nowrap self-start sm:self-center">
                        Lihat Pusat Peringatan
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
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

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Metrik</label>
                            <select id="selectMetrik" name="metric_id" onchange="perbaruiSatuanInput()" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                                <option value="" data-satuan="-" data-contoh="Pilih metrik terlebih dahulu" data-hint="Pilih jenis metrik untuk melihat satuan & batas normal.">Pilih metrik</option>
                                <?php foreach ($daftar_metrik as $m): ?>
                                    <option value="<?= (int) $m['metric_id'] ?>"
                                            data-satuan="<?= htmlspecialchars($m['satuan']) ?>"
                                            data-contoh="Contoh: <?= htmlspecialchars($m['contoh']) ?>"
                                            data-hint="<?= htmlspecialchars($m['hint_normal']) ?>"
                                            <?= ((int) ($edit_data['metric_id'] ?? 0) === (int) $m['metric_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($m['nama_metrik']) ?> (<?= htmlspecialchars($m['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label id="labelNilai" class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai Pengukuran</label>
                            <div class="relative flex items-center">
                                <input id="inputNilai" type="number" step="0.01" name="nilai" placeholder="Pilih metrik terlebih dahulu" value="<?= htmlspecialchars($edit_data['nilai'] ?? '') ?>" required class="w-full pl-3.5 pr-20 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                                <span id="badgeSatuan" class="absolute right-2.5 px-2.5 py-1 rounded-lg bg-slate-200/80 text-slate-700 text-xs font-bold pointer-events-none">
                                    -
                                </span>
                            </div>
                            <p id="hintStandar" class="text-[11px] text-slate-500 mt-1.5">Pilih jenis metrik untuk melihat satuan & batas normal.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Waktu Pengukuran</label>
                            <?php
                            $default_dt = $edit_data ? date('Y-m-d\TH:i', strtotime($edit_data['waktu_catat'])) : date('Y-m-d\TH:i');
                            ?>
                            <input type="datetime-local" name="waktu_catat" value="<?= htmlspecialchars($default_dt) ?>" required class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Tambahan (Opsional)</label>
                        <input type="text" name="catatan" placeholder="Contoh: Sebelum sarapan, setelah olahraga ringan" value="<?= htmlspecialchars($edit_data['catatan'] ?? '') ?>" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white">
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="btn-smooth inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-brand-600/20 cursor-pointer">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span><?= $edit_data ? 'Simpan Perubahan' : 'Simpan Catatan' ?></span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="soft-card p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                    <h2 class="font-display text-lg font-bold text-slate-900">Riwayat Pengukuran</h2>
                    <form method="GET" action="logs.php" class="flex items-center gap-2">
                        <select name="metric_id" onchange="this.form.submit()" class="px-3.5 py-2 text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="0">Semua Metrik</option>
                            <?php foreach ($daftar_metrik as $m): ?>
                                <option value="<?= (int) $m['metric_id'] ?>" <?= $filter_metric === (int) $m['metric_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nama_metrik']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-3 px-3">Waktu Catat</th>
                                <th class="py-3 px-3">Metrik</th>
                                <th class="py-3 px-3">Nilai</th>
                                <th class="py-3 px-3">Catatan</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if (mysqli_num_rows($q_logs) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($q_logs)): ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="py-3.5 px-3 font-medium text-slate-700 whitespace-nowrap">
                                            <?= date('d M Y, H:i', strtotime($row['waktu_catat'])) ?>
                                        </td>
                                        <td class="py-3.5 px-3 font-semibold text-slate-900">
                                            <?= htmlspecialchars($row['nama_metrik']) ?>
                                        </td>
                                        <td class="py-3.5 px-3 whitespace-nowrap">
                                            <span class="font-bold text-brand-700"><?= (float) $row['nilai'] ?></span>
                                            <span class="text-xs text-slate-400"><?= htmlspecialchars($row['satuan']) ?></span>
                                            <?php if ($row['kode_metrik'] === 'WEIGHT' and $tinggi_m > 0): ?>
                                                <?php $imt_r = round((float) $row['nilai'] / ($tinggi_m * $tinggi_m), 1); ?>
                                                <span class="ml-1.5 px-2 py-0.5 rounded-md bg-brand-50 text-brand-700 text-[11px] font-semibold">IMT <?= $imt_r ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-3 text-xs text-slate-500 max-w-xs truncate">
                                            <?= htmlspecialchars($row['catatan'] ?: '-') ?>
                                        </td>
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
                                    <td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat catatan kesehatan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        function perbaruiSatuanInput() {
            const select = document.getElementById('selectMetrik');
            const opt = select.options[select.selectedIndex];
            const satuan = opt.getAttribute('data-satuan') || '-';
            const contoh = opt.getAttribute('data-contoh') || '';
            const hint = opt.getAttribute('data-hint') || '';

            const badge = document.getElementById('badgeSatuan');
            const input = document.getElementById('inputNilai');
            const label = document.getElementById('labelNilai');
            const hintEl = document.getElementById('hintStandar');

            badge.textContent = satuan;
            input.placeholder = contoh;
            hintEl.textContent = hint;

            if (satuan !== '-') {
                badge.className = 'absolute right-2.5 px-2.5 py-1 rounded-lg bg-brand-50 border border-brand-200 text-brand-700 text-xs font-bold pointer-events-none';
                label.textContent = 'Nilai Pengukuran (' + satuan + ')';
            } else {
                badge.className = 'absolute right-2.5 px-2.5 py-1 rounded-lg bg-slate-200/80 text-slate-700 text-xs font-bold pointer-events-none';
                label.textContent = 'Nilai Pengukuran';
            }
        }

        perbaruiSatuanInput();
    </script>
</body>
</html>