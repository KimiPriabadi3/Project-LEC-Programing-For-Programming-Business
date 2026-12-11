<?php
require_once 'config/koneksi.php';
require_once 'includes/auth_guard.php';
wajib_login('admin');

$sukses = '';
$errors = [];

if (isset($_GET['toggle'])) {
    $uid = (int) $_GET['toggle'];
    $q_cek = mysqli_query($conn, "SELECT status_akun FROM users WHERE user_id = $uid AND role = 'user' LIMIT 1");
    $u = mysqli_fetch_assoc($q_cek);

    if ($u) {
        $status_baru = $u['status_akun'] === 'aktif' ? 'nonaktif' : 'aktif';
        $stmt = mysqli_prepare($conn, "UPDATE users SET status_akun = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status_baru, $uid);
        if (mysqli_stmt_execute($stmt)) {
            $sukses = "Status akun pengguna berhasil diubah menjadi " . strtoupper($status_baru) . ".";
        }
        mysqli_stmt_close($stmt);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_user_id'])) {
    $uid = (int) $_POST['reset_user_id'];
    $pass_baru = $_POST['password_baru'] ?? '';

    if (strlen($pass_baru) < 8) {
        $errors[] = "Kata sandi baru untuk reset minimal harus 8 karakter.";
    } else {
        $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ? AND role = 'user'");
        mysqli_stmt_bind_param($stmt, "si", $hash, $uid);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            $sukses = "Kata sandi pengguna berhasil direset.";
        } else {
            $errors[] = "Gagal mereset kata sandi pengguna.";
        }
        mysqli_stmt_close($stmt);
    }
}

$q_users = mysqli_query(
    $conn,
    "SELECT user_id, nama_lengkap, email, tanggal_lahir, jenis_kelamin, tinggi_badan, status_akun, created_at 
     FROM users 
     WHERE role = 'user' 
     ORDER BY created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Got’ ur Health!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'includes/sidebar_admin.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Manajemen Akun Pengguna</h1>
                    <p>Kelola status keaktifan akun dan bantuan reset kata sandi pengguna.</p>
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
                <h2>Daftar Pengguna Terdaftar</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Usia / JK</th>
                                <th>Tinggi Badan</th>
                                <th>Status Akun</th>
                                <th>Reset Sandi</th>
                                <th>Aksi Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_users) === 0): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #64748b;">Belum ada pengguna terdaftar.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($u = mysqli_fetch_assoc($q_users)): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td><?= hitung_usia($u['tanggal_lahir']) ?> thn / <?= $u['jenis_kelamin'] ?></td>
                                        <td><?= $u['tinggi_badan'] ?> cm</td>
                                        <td>
                                            <?php if ($u['status_akun'] === 'aktif'): ?>
                                                <span class="badge-status status-normal">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge-status status-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="admin_users.php" style="display: flex; gap: 6px;">
                                                <input type="hidden" name="reset_user_id" value="<?= $u['user_id'] ?>">
                                                <input type="text" name="password_baru" placeholder="Sandi baru (min 8)" style="padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12.5px; width: 135px;" required>
                                                <button type="submit" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Reset</button>
                                            </form>
                                        </td>
                                        <td>
                                            <?php if ($u['status_akun'] === 'aktif'): ?>
                                                <a href="admin_users.php?toggle=<?= $u['user_id'] ?>" class="btn-danger-sm" onclick="return confirm('Nonaktifkan akun pengguna ini?')">Nonaktifkan</a>
                                            <?php else: ?>
                                                <a href="admin_users.php?toggle=<?= $u['user_id'] ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Aktifkan</a>
                                            <?php endif; ?>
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