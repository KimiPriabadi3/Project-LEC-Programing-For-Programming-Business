<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('user');

$user_id = $_SESSION['user_id'];
$errors = [];
$sukses = '';
$peringatan_baru = '';

$q_user = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id LIMIT 1");
$profil = mysqli_fetch_assoc($q_user);
$usia = hitung_usia($profil['tanggal_lahir']);
$jk = $profil['jenis_kelamin'];
$tinggi_cm = (float) $profil['tinggi_badan'];

function cek_dan_buat_alert($conn, $user_id, $log_id, $metric_id, $nama_metrik, $satuan, $nilai, $usia, $jk) {
    $q_ref = mysqli_query(
        $conn,
        "SELECT range_id, nilai_min, nilai_maks, sumber FROM reference_ranges 
         WHERE metric_id = $metric_id 
           AND $usia BETWEEN usia_min AND usia_maks 
           AND (jenis_kelamin = '$jk' OR jenis_kelamin = 'Semua')
         ORDER BY FIELD(jenis_kelamin, '$jk', 'Semua') LIMIT 1"
    );
    $ref = mysqli_fetch_assoc($q_ref);

    if (!$ref) {
        return '';
    }

    $min = (float) $ref['nilai_min'];
    $max = (float) $ref['nilai_maks'];
    $range_id = (int) $ref['range_id'];
    $kategori = '';
    $pesan = '';

    if ($nilai < $min) {
        $kategori = 'terlalu_rendah';
        $pesan = "$nama_metrik tercatat $nilai $satuan, berada di bawah batas normal ($min - $max $satuan menurut {$ref['sumber']}).";
    } elseif ($nilai > $max) {
        $kategori = 'terlalu_tinggi';
        $pesan = "$nama_metrik tercatat $nilai $satuan, melebihi batas normal ($min - $max $satuan menurut {$ref['sumber']}).";
    }

    if ($kategori !== '') {
        $stmt_al = mysqli_prepare(
            $conn,
            "INSERT INTO alerts (user_id, log_id, range_id, kategori, pesan, is_read) VALUES (?, ?, ?, ?, ?, 0)"
        );
        mysqli_stmt_bind_param($stmt_al, "iiiss", $user_id, $log_id, $range_id, $kategori, $pesan);
        mysqli_stmt_execute($stmt_al);
        mysqli_stmt_close($stmt_al);
    }

    return $pesan;
}

if (isset($_GET['hapus'])) {
    $hapus_id = (int) $_GET['hapus'];
    $stmt_del = mysqli_prepare($conn, "DELETE FROM health_logs WHERE log_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt_del, "ii", $hapus_id, $user_id);
    if (mysqli_stmt_execute($stmt_del) && mysqli_stmt_affected_rows($stmt_del) > 0) {
        $sukses = "Catatan log berhasil dihapus.";
    }
    mysqli_stmt_close($stmt_del);
}

$metric_id_input = '';
$nilai_input = '';
$waktu_input = date('Y-m-d\TH:i');
$catatan_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metric_id_input = (int) ($_POST['metric_id'] ?? 0);
    $nilai_input = trim($_POST['nilai'] ?? '');
    $waktu_input = trim($_POST['waktu_catat'] ?? '');
    $catatan_input = trim($_POST['catatan'] ?? '');

    $q_m = mysqli_query($conn, "SELECT * FROM metric_types WHERE metric_id = $metric_id_input AND kode_metrik != 'BMI' LIMIT 1");
    $metrik_dipilih = mysqli_fetch_assoc($q_m);

    if (!$metrik_dipilih) {
        $errors[] = "Silakan pilih jenis metrik kesehatan yang valid.";
    }

    if ($nilai_input === '' || !is_numeric($nilai_input)) {
        $errors[] = "Nilai pengukuran wajib diisi dengan angka.";
    } else {
        $nilai_num = (float) $nilai_input;
        if ($metrik_dipilih) {
            $kode = $metrik_dipilih['kode_metrik'];
            if ($kode === 'WEIGHT' && ($nilai_num < 25 || $nilai_num > 300)) {
                $errors[] = "Berat badan harus antara 25 kg sampai 300 kg.";
            } elseif ($kode === 'BP_SYS' && ($nilai_num < 50 || $nilai_num > 260)) {
                $errors[] = "Tekanan darah sistolik harus antara 50 sampai 260 mmHg.";
            } elseif ($kode === 'BP_DIA' && ($nilai_num < 30 || $nilai_num > 180)) {
                $errors[] = "Tekanan darah diastolik harus antara 30 sampai 180 mmHg.";
            } elseif ($kode === 'BG_FASTING' && ($nilai_num < 30 || $nilai_num > 600)) {
                $errors[] = "Gula darah puasa harus antara 30 sampai 600 mg/dL.";
            } elseif ($kode === 'SLEEP' && ($nilai_num < 0 || $nilai_num > 24)) {
                $errors[] = "Durasi tidur harus antara 0 sampai 24 jam.";
            } elseif ($kode === 'WATER' && ($nilai_num < 0 || $nilai_num > 15)) {
                $errors[] = "Konsumsi air harus antara 0 sampai 15 liter.";
            }
        }
    }

    if ($waktu_input === '') {
        $errors[] = "Waktu pencatatan wajib diisi.";
    } else {
        $waktu_sql = date('Y-m-d H:i:s', strtotime($waktu_input));
    }

    if (strlen($catatan_input) > 255) {
        $errors[] = "Catatan maksimal 255 karakter.";
    }

    if (empty($errors)) {
        $nilai_float = (float) $nilai_input;
        $stmt_ins = mysqli_prepare(
            $conn,
            "INSERT INTO health_logs (user_id, metric_id, nilai, waktu_catat, catatan) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt_ins, "iidss", $user_id, $metric_id_input, $nilai_float, $waktu_sql, $catatan_input);

        if (mysqli_stmt_execute($stmt_ins)) {
            $log_baru_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_ins);

            $peringatan_baru = cek_dan_buat_alert(
                $conn,
                $user_id,
                $log_baru_id,
                $metric_id_input,
                $metrik_dipilih['nama_metrik'],
                $metrik_dipilih['satuan'],
                $nilai_float,
                $usia,
                $jk
            );

            if ($metrik_dipilih['kode_metrik'] === 'WEIGHT' && $tinggi_cm > 0) {
                $tinggi_m = $tinggi_cm / 100;
                $imt = round($nilai_float / ($tinggi_m * $tinggi_m), 2);

                $q_bmi = mysqli_query($conn, "SELECT metric_id FROM metric_types WHERE kode_metrik = 'BMI' LIMIT 1");
                $row_bmi = mysqli_fetch_assoc($q_bmi);

                if ($row_bmi) {
                    $bmi_id = (int) $row_bmi['metric_id'];
                    $catatan_imt = "Kalkulasi otomatis dari berat badan {$nilai_float} kg (tinggi {$tinggi_cm} cm)";
                    $stmt_imt = mysqli_prepare(
                        $conn,
                        "INSERT INTO health_logs (user_id, metric_id, nilai, waktu_catat, catatan) VALUES (?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($stmt_imt, "iidss", $user_id, $bmi_id, $imt, $waktu_sql, $catatan_imt);
                    mysqli_stmt_execute($stmt_imt);
                    $log_imt_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt_imt);

                    $pesan_imt = cek_dan_buat_alert(
                        $conn,
                        $user_id,
                        $log_imt_id,
                        $bmi_id,
                        'Indeks Massa Tubuh (IMT)',
                        'kg/m2',
                        $imt,
                        $usia,
                        $jk
                    );
                    if ($pesan_imt !== '') {
                        $peringatan_baru = $pesan_imt;
                    }
                }
            }

            $sukses = "Data {$metrik_dipilih['nama_metrik']} berhasil dicatat.";
            $metric_id_input = '';
            $nilai_input = '';
            $catatan_input = '';
            $waktu_input = date('Y-m-d\TH:i');
        } else {
            $errors[] = "Gagal menyimpan catatan log.";
            mysqli_stmt_close($stmt_ins);
        }
    }
}

$q_opsi_metrik = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik != 'BMI' ORDER BY metric_id ASC");

$filter_metrik = (int) ($_GET['filter'] ?? 0);
$sql_riwayat = "SELECT h.*, m.nama_metrik, m.satuan 
                FROM health_logs h 
                JOIN metric_types m ON h.metric_id = m.metric_id 
                WHERE h.user_id = $user_id";
if ($filter_metrik > 0) {
    $sql_riwayat .= " AND h.metric_id = $filter_metrik";
}
$sql_riwayat .= " ORDER BY h.waktu_catat DESC, h.log_id DESC LIMIT 50";
$q_riwayat = mysqli_query($conn, $sql_riwayat);
$q_filter_list = mysqli_query($conn, "SELECT * FROM metric_types ORDER BY metric_id ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat & Riwayat Log - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_user.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Catat & Riwayat Metrik Kesehatan</h1>
                    <p>Input pengukuran harian untuk evaluasi otomatis berdasarkan standar WHO & Kemenkes RI.</p>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($sukses !== ''): ?>
                <div class="alert-success"><?= htmlspecialchars($sukses) ?></div>
            <?php endif; ?>

            <?php if ($peringatan_baru !== ''): ?>
                <div class="alert-warning-box">
                    <strong>Peringatan Otomatis:</strong> <?= htmlspecialchars($peringatan_baru) ?>
                </div>
            <?php endif; ?>

            <div class="panel-card">
                <h2>Tambah Catatan Baru</h2>
                <form method="POST" action="logs.php" novalidate>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="metric_id">Jenis Metrik</label>
                            <select id="metric_id" name="metric_id" required>
                                <option value="">-- Pilih Metrik --</option>
                                <?php while ($op = mysqli_fetch_assoc($q_opsi_metrik)): ?>
                                    <option value="<?= $op['metric_id'] ?>" <?= $metric_id_input == $op['metric_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($op['nama_metrik']) ?> (<?= htmlspecialchars($op['satuan']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nilai">Nilai Pengukuran</label>
                            <input type="number" step="0.01" id="nilai" name="nilai" placeholder="Contoh: 62.5 atau 118" value="<?= htmlspecialchars($nilai_input) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="waktu_catat">Waktu Pengukuran</label>
                            <input type="datetime-local" id="waktu_catat" name="waktu_catat" value="<?= htmlspecialchars($waktu_input) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Tambahan (Opsional)</label>
                        <input type="text" id="catatan" name="catatan" placeholder="Contoh: Sebelum sarapan, setelah olahraga ringan" value="<?= htmlspecialchars($catatan_input) ?>">
                    </div>

                    <button type="submit" class="btn-primary">Simpan Catatan</button>
                </form>
            </div>

            <div class="panel-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                    <h2 style="margin-bottom: 0;">Riwayat Pengukuran</h2>
                    <form method="GET" action="logs.php" style="display: flex; gap: 8px; align-items: center;">
                        <select name="filter" onchange="this.form.submit()" style="padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13.5px;">
                            <option value="0">Semua Metrik</option>
                            <?php while ($fl = mysqli_fetch_assoc($q_filter_list)): ?>
                                <option value="<?= $fl['metric_id'] ?>" <?= $filter_metrik == $fl['metric_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fl['nama_metrik']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu Catat</th>
                                <th>Metrik</th>
                                <th>Nilai</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_riwayat) === 0): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #64748b;">Belum ada riwayat catatan kesehatan.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($q_riwayat)): ?>
                                    <tr>
                                        <td><?= date('d M Y, H:i', strtotime($row['waktu_catat'])) ?></td>
                                        <td><strong><?= htmlspecialchars($row['nama_metrik']) ?></strong></td>
                                        <td><?= $row['nilai'] ?> <?= htmlspecialchars($row['satuan']) ?></td>
                                        <td><?= $row['catatan'] ? htmlspecialchars($row['catatan']) : '-' ?></td>
                                        <td>
                                            <a href="logs.php?hapus=<?= $row['log_id'] ?>" class="btn-danger-sm" onclick="return confirm('Hapus catatan ini?')">Hapus</a>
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
