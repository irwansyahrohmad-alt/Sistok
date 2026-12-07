<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$id = $_POST['id_produk'] ?? 0;

// Cek apakah produk sudah pernah dipakai di transaksi (tidak boleh dihapus jika sudah)
$stmt = $pdo->prepare("SELECT COUNT(*) c FROM detail_stok_masuk WHERE id_produk = :id");
$stmt->execute(['id' => $id]);
$dipakai_masuk = $stmt->fetch()['c'];

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM detail_stok_keluar WHERE id_produk = :id");
$stmt->execute(['id' => $id]);
$dipakai_keluar = $stmt->fetch()['c'];

if ($dipakai_masuk > 0 || $dipakai_keluar > 0) {
    $_SESSION['flash_error'] = 'Produk tidak bisa dihapus karena sudah memiliki riwayat transaksi.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nama_produk, gambar, qrcode FROM produk WHERE id_produk = :id");
$stmt->execute(['id' => $id]);
$produk = $stmt->fetch();

if ($produk) {
    // Hapus file gambar & QR code dari server jika ada
    if ($produk['gambar'] && file_exists(__DIR__ . '/../../uploads/produk/' . $produk['gambar'])) {
        @unlink(__DIR__ . '/../../uploads/produk/' . $produk['gambar']);
    }
    if ($produk['qrcode'] && file_exists(__DIR__ . '/../../uploads/qrcode/' . $produk['qrcode'])) {
        @unlink(__DIR__ . '/../../uploads/qrcode/' . $produk['qrcode']);
    }

    $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = :id");
    $stmt->execute(['id' => $id]);

    catat_log($pdo, $_SESSION['id_user'], "Menghapus produk: {$produk['nama_produk']}");
    $_SESSION['flash_success'] = 'Produk berhasil dihapus.';
}

header('Location: index.php');
exit;
