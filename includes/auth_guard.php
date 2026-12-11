<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login($role_wajib = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    if ($role_wajib !== null && $_SESSION['role'] !== $role_wajib) {
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit;
    }
}

function hitung_usia($tanggal_lahir) {
    $lahir = new DateTime($tanggal_lahir);
    $sekarang = new DateTime();
    return $sekarang->diff($lahir)->y;
}
?>