<?php
/**
 * gambar_produk.php
 * Menyajikan gambar produk yang tersimpan di database (kolom gambar_data).
 * Publik (sama seperti halaman scan QR) dan di-cache browser.
 * Sengaja tidak memulai sesi agar respons bisa di-cache.
 */
require_once __DIR__ . '/config/database.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT gambar_data FROM produk WHERE id_produk = :id');
$stmt->execute(['id' => $id]);
$data = $stmt->fetchColumn();

$biner = false;
$tipe  = '';
if ($data && preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $data, $m)) {
    $tipe  = $m[1];
    $biner = base64_decode($m[2], true);
}

if ($biner === false || $biner === '') {
    http_response_code(404);
    exit;
}

$etag = '"' . md5($biner) . '"';
header('Content-Type: ' . $tipe);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('ETag: ' . $etag);

if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}

header('Content-Length: ' . strlen($biner));
echo $biner;
