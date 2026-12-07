<?php
/**
 * Pindahkan gambar produk lama (file di uploads/produk) ke kolom gambar_data.
 *
 * Jalankan SEKALI dari terminal di komputer yang masih punya folder uploads/:
 *     php database/migrasi_gambar_ke_db.php
 * Koneksi database mengikuti file .env (isi dengan database tujuan).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Jalankan skrip ini lewat terminal.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$daftar = $pdo->query("
    SELECT id_produk, nama_produk, gambar
    FROM produk
    WHERE gambar_data IS NULL AND gambar IS NOT NULL AND gambar <> ''
")->fetchAll();

echo count($daftar) . " produk dengan gambar file ditemukan.\n";
$ok = 0;

foreach ($daftar as $p) {
    $path = __DIR__ . '/../uploads/produk/' . $p['gambar'];
    if (!is_file($path)) {
        echo "  [LEWAT] {$p['nama_produk']}: file {$p['gambar']} tidak ada\n";
        continue;
    }
    $data = kompres_gambar_ke_base64($path);
    if (!$data) {
        echo "  [GAGAL] {$p['nama_produk']}: gambar tidak dapat diproses\n";
        continue;
    }
    $stmt = $pdo->prepare('UPDATE produk SET gambar_data = :d, updated_at = CURRENT_TIMESTAMP WHERE id_produk = :id');
    $stmt->execute(['d' => $data, 'id' => $p['id_produk']]);
    echo "  [OK]    {$p['nama_produk']}\n";
    $ok++;
}

echo "Selesai: {$ok} dari " . count($daftar) . " gambar dipindahkan.\n";
