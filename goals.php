<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('user');

$user_id = $_SESSION['user_id'];
$errors = [];
$sukses = '';

if (isset($_GET['selesai'])) {
    $gid = (int) $_GET['selesai'];
    $stmt = mysqli_prepare($conn, "UPDATE goals SET status = 'tercapai' WHERE goal_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $gid, $user_id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        $sukses = "Selamat! Target kesehatan ditandai sebagai tercapai.";
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['hapus'])) {
    $gid = (int) $_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM goals WHERE goal_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $gid, $user_id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        $sukses = "Target berhasil dihapus.";
    }
    mysqli_stmt_close($stmt);
}

$judul_input = '';
$metric_input = '';
$target_input = '';
$mulai_input = date('Y-m-d');
$selesai_input = date('Y-m-d', strtotime('+30 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_input = trim($_POST['judul_target'] ?? '');
    $metric_input = (int) ($_POST['metric_id'] ?? 0);
    $target_input = trim($_POST['nilai_target'] ?? '');
    $mulai_input = $_POST['tanggal_mulai'] ?? '';
    $selesai_input = $_POST['tanggal_selesai'] ?? '';

    if ($judul_input === '' || strlen($judul_input) < 3) {
        $errors[] = "Judul target wajib diisi minimal 3 karakter.";
    }

    $q_cek_m = mysqli_query($conn, "SELECT metric_id FROM metric_types WHERE metric_id = $metric_input LIMIT 1");
    if (mysqli_num_rows($q_cek_m) === 0) {
        $errors[] = "Silakan pilih metrik target yang valid.";
    }

    if ($target_input === '' || !is_numeric($target_input) || (float) $target_input <= 0) {
        $errors[] = "Nilai target wajib berupa angka lebih dari 0.";
    }

    if ($mulai_input === '' || $selesai_input === '') {
        $errors[] = "Tanggal mulai dan tanggal selesai wajib diisi.";
    } elseif ($selesai_input < $mulai_input) {
        $errors[] = "Tanggal selesai tidak boleh lebih awal dari tanggal mulai.";
    }

    if (empty($errors)) {
        $nilai_float = (float) $target_input;
        $stmt_ins = mysqli_prepare(
            $conn,
            "INSERT INTO goals (user_id, metric_id, judul_target, nilai_target, tanggal_mulai, tanggal_selesai, status)
             VALUES (?, ?, ?, ?, ?, ?, 'aktif')"
        );
        mysqli_stmt_bind_param($stmt_ins, "iisdss", $user_id, $metric_input, $judul_input, $nilai_float, $mulai_input, $selesai_input);

        if (mysqli_stmt_execute($stmt_ins)) {
            $sukses = "Target kesehatan baru berhasil ditambahkan.";
            $judul_input = '';
            $metric_input = '';
            $target_input = '';
        } else {
            $errors[] = "Gagal menyimpan target baru.";
        }
        mysqli_stmt_close($stmt_ins);
    }
}

$q_metrik = mysqli_query($conn, "SELECT * FROM metric_types ORDER BY metric_id ASC");
$q_goals = mysqli_query(
    $conn,
    "SELECT g.*, m.nama_metrik, m.satuan 
     FROM goals g 
     JOIN metric_types m ON g.metric_id = m.metric_id 
     WHERE g.user_id = $user_id 
     ORDER BY FIELD(g.status, 'aktif', 'tercapai', 'dibatalkan'), g.tanggal_selesai ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Kesehatan - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_user.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Target Kesehatan Pribadi</h1>
                    <p>Tetapkan sasaran kesehatan terukur dan pantau pencapaianmu secara berkala.</p>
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
                <h2>Buat Target Baru</h2>
                <form method="POST" action="goals.php" novalidate>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="judul_target">Judul Target</label>
                            <input type="text" id="judul_target" name="judul_target" placeholder="Contoh: Capai berat badan ideal" value="<?= htmlspecialchars($judul_input) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="metric_id">Metrik Acuan</label>
                            <select id="metric_id" name="metric_id" required>
                                <option value="">-- Pilih Metrik --</option>
                                <?php while ($m = mysqli_fetch_assoc($q_metrik)): ?>
                                    <option value="<?= $m['metric_id'] ?>" <?= $metric_input == $m['metric_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($m['nama_metrik']) ?> (<?= htmlspecialchars($m['satuan']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nilai_target">Nilai Target</label>
                            <input type="number" step="0.01" id="nilai_target" name="nilai_target" placeholder="Contoh: 60" value="<?= htmlspecialchars($target_input) ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_mulai">Tanggal Mulai</label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="<?= htmlspecialchars($mulai_input) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_selesai">Batas Waktu Target</label>
                            <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="<?= htmlspecialchars($selesai_input) ?>" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Simpan Target</button>
                </form>
            </div>

            <div class="panel-card">
                <h2>Daftar Target Saya</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Judul Target</th>
                                <th>Metrik</th>
                                <th>Target</th>
                                <th>Catatan Terakhir</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_goals) === 0): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #64748b;">Belum ada target kesehatan yang dibuat.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($g = mysqli_fetch_assoc($q_goals)): ?>
                                    <?php
                                    $mid = (int) $g['metric_id'];
                                    $q_last = mysqli_query($conn, "SELECT nilai FROM health_logs WHERE user_id = $user_id AND metric_id = $mid ORDER BY waktu_catat DESC LIMIT 1");
                                    $last = mysqli_fetch_assoc($q_last);
                                    ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($g['judul_target']) ?></strong></td>
                                        <td><?= htmlspecialchars($g['nama_metrik']) ?></td>
                                        <td><?= $g['nilai_target'] ?> <?= htmlspecialchars($g['satuan']) ?></td>
                                        <td><?= $last ? $last['nilai'] . ' ' . htmlspecialchars($g['satuan']) : 'Belum ada log' ?></td>
                                        <td><?= date('d M Y', strtotime($g['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($g['tanggal_selesai'])) ?></td>
                                        <td>
                                            <?php if ($g['status'] === 'tercapai'): ?>
                                                <span class="badge-status status-normal">Tercapai</span>
                                            <?php elseif ($g['status'] === 'aktif'): ?>
                                                <span class="badge-status status-warning">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge-status status-empty">Dibatalkan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="display: flex; gap: 6px;">
                                            <?php if ($g['status'] === 'aktif'): ?>
                                                <a href="goals.php?selesai=<?= $g['goal_id'] ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Tandai Tercapai</a>
                                            <?php endif; ?>
                                            <a href="goals.php?hapus=<?= $g['goal_id'] ?>" class="btn-danger-sm" onclick="return confirm('Hapus target ini?')">Hapus</a>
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