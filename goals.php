<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user_id']) \vert{}\vert{}$_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$errors = [];$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi =$_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $metric_id = (int) ($_POST['metric_id'] ?? 0);
        $judul = trim($_POST['judul_target'] ?? '');
        $nilai_raw = trim($_POST['nilai_target'] ?? '');
        $tgl_mulai =$_POST['tanggal_mulai'] ?? '';
        $tgl_selesai =$_POST['tanggal_selesai'] ?? '';

        if ($metric_id <= 0) {$errors[] = "Pilih metrik kesehatan target.";
        }
        if ($judul === '' || strlen($judul) < 3) {$errors[] = "Judul target minimal 3 karakter.";
        }
        if ($nilai_raw === '' \vert{}\vert{} !is_numeric($nilai_raw) || (float) $nilai_raw <= 0) {$errors[] = "Nilai target wajib berupa angka positif.";
        }
        if ($tgl_mulai === '' || $tgl_selesai === '') {$errors[] = "Tanggal mulai dan tanggal selesai wajib diisi.";
        } elseif ($tgl_selesai < $tgl_mulai) {$errors[] = "Tanggal selesai tidak boleh sebelum tanggal mulai.";
        }

        if (empty($errors)) {
            $nilai_f = (float)$nilai_raw;
            $stmt = mysqli_prepare($conn,
                "INSERT INTO goals (user_id, metric_id, judul_target, nilai_target, tanggal_mulai, tanggal_selesai, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'aktif')"
            );
            mysqli_stmt_bind_param($stmt, "iisdss", $user_id,$metric_id, $judul,$nilai_f, $tgl_mulai,$tgl_selesai);
            if (mysqli_stmt_execute($stmt)) {$sukses = "Target kesehatan baru berhasil ditambahkan.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'selesai') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE goals SET status = 'tercapai' WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid,$user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);$sukses = "Target ditandai tercapai.";
    } elseif ($aksi === 'batal') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE goals SET status = 'dibatalkan' WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid,$user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);$sukses = "Target telah dibatalkan.";
    } elseif ($aksi === 'hapus') {
        $gid = (int) ($_POST['goal_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM goals WHERE goal_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $gid,$user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);$sukses = "Target berhasil dihapus.";
    }
}

$q_metrics = mysqli_query($conn, "SELECT * FROM metric_types WHERE kode_metrik != 'BMI' ORDER BY metric_id ASC");
$daftar_metrik = [];
while ($m = mysqli_fetch_assoc($q_metrics)) {
    $daftar_metrik[] =$m;
}

$latest_by_metric = [];
$q_latest = mysqli_query($conn,
    "SELECT metric_id, nilai FROM health_logs
     WHERE log_id IN (SELECT MAX(log_id) FROM health_logs WHERE user_id = $user_id GROUP BY metric_id)"
);
while ($l = mysqli_fetch_assoc($q_latest)) {$latest_by_metric[(int) $l['metric_id']] = (float)$l['nilai'];
}

$q_goals = mysqli_query($conn,
    "SELECT g.*, mt.nama_metrik, mt.satuan
     FROM goals g
     JOIN metric_types mt ON g.metric_id = mt.metric_id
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
    <?php include 'includes/ui_head.php'; ?>
</head>
<body class="antialiased bg-slate-50 text-slate-900">
    <?php include 'includes/sidebar_user.php'; ?>

    <main class="lg:pl-64 min-h-screen">
        <div class="max-w-7xl mx-auto p-5 sm:p-8 space-y-6 animate-page">
            <div>
                <p class="text-xs font-semibold text-brand-600 uppercase tracking-wider">Perencanaan & Progres</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Target Kesehatan Pribadi</h1>
                <p class="text-sm text-slate-500 mt-0.5">Tetapkan sasaran kesehatan terukur dan pantau pencapaiannya berdasarkan catatan terbaru.</p>
            </div>

            <?php if ($sukses !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                    <span><?= htmlspecialchars($sukses) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    <?php foreach ($errors as$err): ?>
                        <div>• <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="soft-card p-6">
                <h2 class="font-display text-lg font-bold text-slate-900 mb-4">Buat Target Baru</h2>
                <form method="POST" action="goals.php" class="space-y-4">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="grid grid-cols-1 sm:grid-cols-2