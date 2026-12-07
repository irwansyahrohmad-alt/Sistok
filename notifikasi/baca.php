<?php
require_once '../config/database.php';
require_once '../config/helpers.php';
cek_login();

$id_user = (int)$_SESSION['id_user'];
$id_notif = (int)($_GET['id'] ?? 0);

if ($id_notif > 0) {
    // Tandai satu notifikasi
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE id_notifikasi = :id AND id_user = :uid");
    $stmt->execute(['id' => $id_notif, 'uid' => $id_user]);
} else {
    // Tandai semua notifikasi milik user ini sebagai sudah dibaca
    $stmt = $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE id_user = :uid");
    $stmt->execute(['uid' => $id_user]);
}

// Redirect kembali ke halaman sebelumnya
$referer = $_SERVER['HTTP_REFERER'] ?? base_url();
header('Location: ' . $referer);
exit;

