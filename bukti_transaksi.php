<?php
/**
 * bukti_transaksi.php
 * Menyajikan foto bukti barang pada transaksi stok masuk/keluar.
 * Hanya untuk pengguna yang sudah login: admin boleh melihat semua,
 * petugas hanya bukti dari transaksi miliknya sendiri.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
cek_login();

$jenis = $_GET['jenis'] ?? '';
$id    = (int)($_GET['id'] ?? 0);

if ($jenis === 'masuk') {
    $tabel = 'stok_masuk';
    $kunci = 'id_stok_masuk';
} elseif ($jenis === 'keluar') {
    $tabel = 'stok_keluar';
    $kunci = 'id_stok_keluar';
} else {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare("SELECT bukti_data, id_user FROM {$tabel} WHERE {$kunci} = :id");
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row || empty($row['bukti_data'])) {
    http_response_code(404);
    exit;
}

if ($_SESSION['role'] !== 'admin' && (int)$row['id_user'] !== (int)$_SESSION['id_user']) {
    http_response_code(403);
    exit;
}

$biner = false;
$tipe  = '';
if (preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $row['bukti_data'], $m)) {
    $tipe  = $m[1];
    $biner = base64_decode($m[2], true);
}

if ($biner === false || $biner === '') {
    http_response_code(404);
    exit;
}

session_write_close();
header('Content-Type: ' . $tipe);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
header('Content-Length: ' . strlen($biner));
echo $biner;
