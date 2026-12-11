<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('admin');

$admin_id = $_SESSION['user_id'];
$errors = [];
$sukses = '';

if (isset($_GET['hapus'])) {
    $rid = (int) $_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM reference_ranges WHERE range_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $rid);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        $sukses = "Batas referensi berhasil dihapus.";
    }
    mysqli_stmt_close($stmt);
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $q_edit = mysqli_query($conn, "SELECT * FROM reference_ranges WHERE range_id = $eid LIMIT 1");
    $edit_data = mysqli_fetch_assoc($q_edit);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $range_id = (int) ($_POST['range_id'] ?? 0);
    $metric_id = (int) ($_POST['metric_id'] ?? 0);
    $usia_min = trim($_POST['usia_min'] ?? '');
    $usia_maks = trim($_POST['usia_maks'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $nilai_min = trim($_POST['nilai_min'] ?? '');
    $nilai_maks = trim($_POST['nilai_maks'] ?? '');
    $sumber = trim($_POST['sumber'] ?? '');

    $q_m = mysqli_query($conn, "SELECT metric_id FROM metric_types WHERE metric_id = $metric_id LIMIT 1");
    if (mysqli_num_rows($q_m) === 0) {
        $errors[] = "Pilih jenis metrik kesehatan yang valid.";
    }

    if (!ctype_digit($usia_min) || !ctype_digit($usia_maks) || (int) $usia_min < 18 || (int) $usia_maks < (int) $usia_min) {
        $errors[] = "Rentang usia tidak valid (minimal 18 tahun dan usia maks tidak boleh lebih kecil dari usia min).";
    }

    if (!in_array($jenis_kelamin, ['L', 'P', 'Semua'], true)) {
        $errors[] = "Pilihan jenis kelamin tidak valid.";
    }

    if ($nilai_min === '' || $nilai_maks === '' || !is_numeric($nilai_min) || !is_numeric($nilai_maks) || (float) $nilai_maks <= (float) $nilai_min) {
        $errors[] = "Nilai batas atas harus lebih besar dari nilai batas bawah.";
    }

    if ($sumber === '' || strlen($sumber) < 3) {
        $errors[] = "Sumber referensi (contoh: WHO atau Kemenkes RI) wajib diisi.";
    }

    if (empty($errors)) {
        $u_min_int = (int) $usia_min;
        $u_maks_int = (int) $usia_maks;
        $n_min_flt = (float) $nilai_min;
        $n_maks_flt = (float) $nilai_maks;

        if ($range_id > 0) {
            $stmt_upd = mysqli_prepare(
                $conn,
                "UPDATE reference_ranges 
                 SET metric_id = ?, usia_min = ?, usia_maks = ?, jenis_kelamin = ?, nilai_min = ?, nilai_maks = ?, sumber = ?, updated_by = ?
                 WHERE range_id = ?"
            );
            mysqli_stmt_bind_param($stmt_upd, "iiisddsii", $metric_id, $u_min_int, $u_maks_int, $jenis_kelamin, $n_min_flt, $n_maks_flt, $sumber, $admin_id, $range_id);
            if (mysqli_stmt_execute($stmt_upd)) {
                $sukses = "Batas referensi berhasil diperbarui.";
                $edit_data = null;
            } else {
                $errors[] = "Gagal memperbarui data batas referensi.";
            }
            mysqli_stmt_close($stmt_upd);
        } else {
            $stmt_ins = mysqli_prepare(
                $conn,
                "INSERT INTO reference_ranges (metric_id, usia_min, usia_maks, jenis_kelamin, nilai_min, nilai_maks, sumber, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt_ins, "iiisddsi", $metric_id, $u_min_int, $u_maks_int, $jenis_kelamin, $n_min_flt, $n_maks_flt, $sumber, $admin_id);
            if (mysqli_stmt_execute($stmt_ins)) {
                $sukses = "Standar batas referensi baru berhasil ditambahkan.";
            } else {
                $errors[] = "Gagal menambahkan data batas referensi.";
            }
            mysqli_stmt_close($stmt_ins);
        }
    }
}

$q_metrik = mysqli_query($conn, "SELECT * FROM metric_types ORDER BY metric_id ASC");
$q_ranges = mysqli_query(
    $conn,
    "SELECT r.*, m.nama_metrik, m.satuan, u.nama_lengkap AS admin_nama
     FROM reference_ranges r
     JOIN metric_types m ON r.metric_id = m.metric_id
     LEFT JOIN users u ON r.updated_by = u.user_id
     ORDER BY m.metric_id ASC, r.jenis_kelamin ASC, r.usia_min ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Batas Referensi - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_admin.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Manajemen Batas Referensi Kesehatan</h1>
                    <p>Kelola parameter nilai normal berdasarkan pedoman resmi WHO dan Kemenkes RI.</p>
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

            <div class="panel-card">
                <h2><?= $edit_data ? 'Edit Batas Referensi' : 'Tambah Batas Referensi Baru' ?></h2>
                <form method="POST" action="admin_references.php" novalidate>
                    <input type="hidden" name="range_id" value="<?= $edit_data ? $edit_data['range_id'] : 0 ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="metric_id">Metrik Kesehatan</label>
                            <select id="metric_id" name="metric_id" required>
                                <option value="">-- Pilih Metrik --</option>
                                <?php while ($m = mysqli_fetch_assoc($q_metrik)): ?>
                                    <option value="<?= $m['metric_id'] ?>" <?= ($edit_data && $edit_data['metric_id'] == $m['metric_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($m['nama_metrik']) ?> (<?= htmlspecialchars($m['satuan']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" required>
                                <option value="Semua" <?= ($edit_data && $edit_data['jenis_kelamin'] === 'Semua') ? 'selected' : '' ?>>Semua (Laki-laki & Perempuan)</option>
                                <option value="L" <?= ($edit_data && $edit_data['jenis_kelamin'] === 'L') ? 'selected' : '' ?>>Laki-laki (L)</option>
                                <option value="P" <?= ($edit_data && $edit_data['jenis_kelamin'] === 'P') ? 'selected' : '' ?>>Perempuan (P)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="usia_min">Usia Minimal (Tahun)</label>
                            <input type="number" id="usia_min" name="usia_min" value="<?= $edit_data ? $edit_data['usia_min'] : 18 ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="usia_maks">Usia Maksimal (Tahun)</label>
                            <input type="number" id="usia_maks" name="usia_maks" value="<?= $edit_data ? $edit_data['usia_maks'] : 120 ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nilai_min">Batas Bawah Normal</label>
                            <input type="number" step="0.01" id="nilai_min" name="nilai_min" placeholder="Contoh: 70" value="<?= $edit_data ? $edit_data['nilai_min'] : '' ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="nilai_maks">Batas Atas Normal</label>
                            <input type="number" step="0.01" id="nilai_maks" name="nilai_maks" placeholder="Contoh: 99" value="<?= $edit_data ? $edit_data['nilai_maks'] : '' ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="sumber">Sumber Pedoman</label>
                            <input type="text" id="sumber" name="sumber" placeholder="Contoh: WHO / Kemenkes RI" value="<?= $edit_data ? htmlspecialchars($edit_data['sumber']) : '' ?>" required>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn-primary"><?= $edit_data ? 'Simpan Perubahan' : 'Tambah Batas Referensi' ?></button>
                        <?php if ($edit_data): ?>
                            <a href="admin_references.php" class="btn-danger-sm" style="padding: 10px 16px; font-size: 14px;">Batal Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="panel-card">
                <h2>Daftar Standar Referensi Aktif</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Metrik</th>
                                <th>Kelompok Usia</th>
                                <th>Jenis Kelamin</th>
                                <th>Batas Normal</th>
                                <th>Sumber</th>
                                <th>Diperbarui Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($q_ranges)): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['nama_metrik']) ?></strong></td>
                                    <td><?= $r['usia_min'] ?> - <?= $r['usia_maks'] ?> thn</td>
                                    <td><?= $r['jenis_kelamin'] === 'Semua' ? 'Semua' : ($r['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan') ?></td>
                                    <td><?= $r['nilai_min'] ?> - <?= $r['nilai_maks'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                    <td><?= htmlspecialchars($r['sumber']) ?></td>
                                    <td><?= $r['admin_nama'] ? htmlspecialchars($r['admin_nama']) : 'Sistem' ?></td>
                                    <td style="display: flex; gap: 6px;">
                                        <a href="admin_references.php?edit=<?= $r['range_id'] ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Edit</a>
                                        <a href="admin_references.php?hapus=<?= $r['range_id'] ?>" class="btn-danger-sm" onclick="return confirm('Hapus standar referensi ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>