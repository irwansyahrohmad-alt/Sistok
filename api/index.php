<?php
/**
 * api/index.php
 * Pintu masuk tunggal untuk Vercel (runtime vercel-php).
 *
 * Semua request diarahkan ke file ini oleh vercel.json. File ini memetakan URL
 * ke halaman PHP aplikasi (admin/, user/, scan/, laporan/, notifikasi/, dan
 * file di root) lalu menjalankannya seperti di server biasa. Folder config/,
 * includes/, database/ dan api/ TIDAK bisa diakses langsung dari URL.
 */

function sistok_tolak()
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 - Halaman tidak ditemukan';
    exit;
}

function sistok_resolve()
{
    $root = dirname(__DIR__);

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = rawurldecode(is_string($path) ? $path : '/');

    if (strpos($path, "\0") !== false || strpos($path, '..') !== false || strpos($path, '\\') !== false) {
        return ['tipe' => 'tolak'];
    }

    $path = '/' . ltrim($path, '/');
    if (substr($path, -1) === '/') {
        $path .= 'index.php';
    }
    $rel = ltrim($path, '/');

    // 1) Halaman PHP aplikasi (daftar putih)
    $pola_php = '#^(?:[A-Za-z0-9_]+\.php|(?:admin|user|scan|laporan|notifikasi)(?:/[A-Za-z0-9_]+)*/[A-Za-z0-9_]+\.php)$#';
    if (preg_match($pola_php, $rel)) {
        $file = $root . '/' . $rel;
        return is_file($file) ? ['tipe' => 'php', 'file' => $file, 'path' => $path] : ['tipe' => 'tolak'];
    }

    // 2) Asset statis (css/js/gambar/font) hanya dari folder assets/
    if (preg_match('#^assets/[A-Za-z0-9_./-]+\.(css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf)$#i', $rel)) {
        $file = $root . '/' . $rel;
        return is_file($file) ? ['tipe' => 'asset', 'file' => $file] : ['tipe' => 'tolak'];
    }

    return ['tipe' => 'tolak'];
}

$__sistok = sistok_resolve();

if ($__sistok['tipe'] === 'asset') {
    $mime = [
        'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'ico' => 'image/x-icon',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
    ];
    $ext = strtolower(pathinfo($__sistok['file'], PATHINFO_EXTENSION));
    header('Content-Type: ' . ($mime[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($__sistok['file']));
    readfile($__sistok['file']);
    exit;
}

if ($__sistok['tipe'] !== 'php') {
    sistok_tolak();
}

// Samakan lingkungan dengan server biasa: base_url() dan sidebar membaca nilai ini,
// dan require relatif ('../../config/...') dihitung dari folder skrip yang dijalankan.
$_SERVER['SCRIPT_NAME']     = $__sistok['path'];
$_SERVER['PHP_SELF']        = $__sistok['path'];
$_SERVER['SCRIPT_FILENAME'] = $__sistok['file'];
// Server bawaan PHP (php -S) adalah satu proses yang melayani banyak request,
// jadi folder kerja harus dikembalikan agar request berikutnya tetap menemukan api/index.php.
$__awal = getcwd();
register_shutdown_function(function () use ($__awal) {
    if ($__awal !== false) {
        @chdir($__awal);
    }
});
chdir(dirname($__sistok['file']));

require $__sistok['file'];
