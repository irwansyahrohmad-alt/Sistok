<?php
/**
 * Impor massal foto produk dari folder foto_produk/ ke database.
 *
 * Cara pakai (di terminal, dari folder proyek):
 *   php database/impor_foto_produk.php --daftar   -> lihat daftar produk & nama file yang dikenali
 *   php database/impor_foto_produk.php            -> impor semua foto di folder foto_produk/
 *
 * Nama file = nama produk (huruf besar/kecil & tanda baca diabaikan), atau cukup id produk.
 *   Contoh: "Keyboard Mechanical RGB.jpg"  atau  "1.jpg"
 * Foto yang cocok akan MENIMPA gambar produk itu (termasuk gambar pengganti).
 * Koneksi database mengikuti file .env.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Jalankan skrip ini lewat terminal.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

function norm_nama($s)
{
    return preg_replace('/[^a-z0-9]/', '', strtolower($s));
}

$folder = __DIR__ . '/../foto_produk';
$produk = $pdo->query("
    SELECT id_produk, nama_produk, CASE WHEN gambar_data IS NOT NULL THEN 1 ELSE 0 END AS ada
    FROM produk ORDER BY id_produk
")->fetchAll();

if (in_array('--daftar', $argv ?? [], true)) {
    echo "Nama file yang dikenali (tanpa ekstensi) - atau cukup pakai id sebagai nama file:\n\n";
    foreach ($produk as $p) {
        printf("  %3d  %s\n", $p['id_produk'], $p['nama_produk']);
    }
    echo "\nTotal " . count($produk) . " produk.\n";
    exit;
}

if (!is_dir($folder)) {
    echo "Folder foto_produk/ tidak ditemukan di folder proyek.\n";
    exit(1);
}

$files = [];
foreach (scandir($folder) as $f) {
    if (preg_match('/\.(jpe?g|png|webp)$/i', $f)) {
        $files[] = $f;
    }
}
if (!$files) {
    echo "Tidak ada file .jpg/.png/.webp di folder foto_produk/.\n";
    exit;
}

$gd_aktif = extension_loaded('gd');
if (!$gd_aktif) {
    echo "PERINGATAN: ekstensi GD tidak aktif, foto tidak bisa diperkecil. File di atas 1 MB akan dilewati.\n";
}

echo count($files) . " file ditemukan.\n";
$ok = 0;

foreach ($files as $f) {
    $path = $folder . '/' . $f;
    $base = pathinfo($f, PATHINFO_FILENAME);
    $target = null;

    if (ctype_digit($base)) {
        foreach ($produk as $p) {
            if ((int)$p['id_produk'] === (int)$base) {
                $target = $p;
            }
        }
    } else {
        $key = norm_nama($base);
        foreach ($produk as $p) {
            if (norm_nama($p['nama_produk']) === $key) {
                $target = $p;
                break;
            }
        }
        // Cocok sebagian hanya diterima bila tepat satu produk yang cocok
        if (!$target && $key !== '') {
            $cocok = [];
            foreach ($produk as $p) {
                $n = norm_nama($p['nama_produk']);
                if (strpos($n, $key) !== false || strpos($key, $n) !== false) {
                    $cocok[] = $p;
                }
            }
            if (count($cocok) === 1) {
                $target = $cocok[0];
            }
        }
    }

    if (!$target) {
        echo "  [LEWAT] {$f}: tidak cocok dengan satu produk pun (cek nama dengan --daftar)\n";
        continue;
    }

    $info = @getimagesize($path);
    if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        echo "  [GAGAL] {$f}: bukan file gambar yang valid\n";
        continue;
    }
    if (!$gd_aktif && filesize($path) > 1024 * 1024) {
        echo "  [LEWAT] {$f}: lebih dari 1 MB dan GD tidak aktif\n";
        continue;
    }

    $data = kompres_gambar_ke_base64($path, $info['mime']);
    if (!$data) {
        echo "  [GAGAL] {$f}: gambar tidak dapat diproses\n";
        continue;
    }

    $stmt = $pdo->prepare('UPDATE produk SET gambar_data = :d, gambar = NULL, updated_at = CURRENT_TIMESTAMP WHERE id_produk = :id');
    $stmt->execute(['d' => $data, 'id' => $target['id_produk']]);
    echo "  [OK]    {$f}  ->  {$target['nama_produk']}\n";
    $ok++;
}

echo "\nSelesai: {$ok} dari " . count($files) . " foto berhasil diimpor.\n";
