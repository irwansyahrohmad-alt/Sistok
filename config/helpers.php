<?php
/**
 * =====================================================
 * HELPERS
 * Kumpulan fungsi bantu yang dipakai di banyak halaman
 * =====================================================
 */

require_once __DIR__ . '/env.php';
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

/**
 * Apakah request datang lewat HTTPS (termasuk di belakang reverse proxy / hosting
 * yang meneruskan skema lewat header X-Forwarded-Proto).
 */
function is_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    // Di hosting serverless (mis. Vercel) file sesi tidak bertahan antar request,
    // jadi sesi disimpan di database: set SESSION_DRIVER=database di .env
    if (env('SESSION_DRIVER', 'file') === 'database' && isset($pdo) && $pdo instanceof PDO) {
        require_once __DIR__ . '/session_db.php';
        $sesi_lifetime = max(300, (int)env('SESSION_LIFETIME', 7200));
        ini_set('session.gc_maxlifetime', (string)$sesi_lifetime);
        session_set_save_handler(new DbSessionHandler($pdo, $db_driver ?? 'pgsql', $sesi_lifetime), true);
    }

    session_start();
}

/**
 * =====================================================
 * PROTEKSI CSRF
 * Token dibuat per sesi, dipasang di setiap form POST lewat
 * fungsi csrf_field(), dan diperiksa otomatis untuk SETIAP request POST
 * di bagian bawah file ini.
 * =====================================================
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_valid()
{
    $kirim = $_POST['csrf_token'] ?? '';
    return is_string($kirim)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $kirim);
}

/**
 * Mendapatkan base URL proyek SISTOK secara dinamis.
 * Mendukung akses via Virtual Host (http://sistok.test/) maupun subfolder (http://localhost/Sistok/)
 */
function base_url($path = '')
{
    static $base = null;
    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (preg_match('#^(.*?)/(admin|user|scan|config|includes|laporan|assets)/#i', $scriptName, $matches)) {
            $base = rtrim($matches[1], '/') . '/';
        } else {
            $base = rtrim(dirname($scriptName), '/\\') . '/';
            if ($base === '//') {
                $base = '/';
            }
        }
    }
    return $base . ltrim($path, '/');
}

/**
 * Cek apakah user sudah login.
 * Jika belum, redirect ke halaman login.
 */
function cek_login()
{
    if (!isset($_SESSION['id_user'])) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Cek apakah user yang login punya role tertentu.
 * Jika tidak sesuai, tolak akses (redirect + pesan).
 *
 * @param string $role 'admin' atau 'petugas'
 */
function cek_role($role)
{
    cek_login();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . base_url('akses_ditolak.php'));
        exit;
    }
}

/**
 * Bersihkan input dari user (anti XSS dasar) untuk ditampilkan di HTML.
 */
function clean($string)
{
    return htmlspecialchars(trim((string)$string), ENT_QUOTES, 'UTF-8');
}

/**
 * Mendapatkan Last Insert ID yang kompatibel dengan MySQL dan PostgreSQL (Supabase).
 */
function get_last_insert_id($pdo, $sequence_name = '')
{
    try {
        if ($sequence_name && $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            return (int)$pdo->lastInsertId($sequence_name);
        }
        return (int)$pdo->lastInsertId();
    } catch (Exception $e) {
        return (int)$pdo->lastInsertId();
    }
}

/**
 * Generate nomor transaksi otomatis.
 * Contoh hasil: SM-20261107-0001 atau SK-20261107-0001
 *
 * @param PDO    $pdo
 * @param string $prefix 'SM' untuk stok masuk, 'SK' untuk stok keluar
 * @param string $tabel  nama tabel ('stok_masuk' / 'stok_keluar')
 */
function generate_no_transaksi($pdo, $prefix, $tabel)
{
    // Whitelist tabel untuk keamanan
    $tabel = in_array($tabel, ['stok_masuk', 'stok_keluar'], true) ? $tabel : 'stok_masuk';
    $awalan = "{$prefix}-" . date('Ymd') . '-';

    // Ambil nomor terbesar yang sudah dipakai untuk hari ini, lalu tambah 1.
    // (Menghitung jumlah baris tidak aman: bisa menghasilkan nomor kembar
    // bila ada baris yang dihapus atau batas hari database berbeda dengan aplikasi.)
    $stmt = $pdo->prepare("SELECT MAX(no_transaksi) FROM {$tabel} WHERE no_transaksi LIKE :pola");
    $stmt->execute(['pola' => $awalan . '%']);
    $terakhir = $stmt->fetchColumn();

    $urutan = 1;
    if ($terakhir && preg_match('/-(\d+)$/', $terakhir, $m)) {
        $urutan = (int)$m[1] + 1;
    }

    return $awalan . str_pad((string)$urutan, 4, '0', STR_PAD_LEFT);
}

/**
 * Catat aktivitas user ke tabel log_aktivitas.
 *
 * @param PDO    $pdo
 * @param int    $id_user
 * @param string $aktivitas deskripsi aktivitas, contoh: "Menambah produk Mouse Wireless"
 */
function catat_log($pdo, $id_user, $aktivitas)
{
    $stmt = $pdo->prepare(
        "INSERT INTO log_aktivitas (id_user, aktivitas, tanggal, jam) 
         VALUES (:id_user, :aktivitas, CURRENT_DATE, CURRENT_TIME)"
    );
    $stmt->execute([
        'id_user'   => $id_user,
        'aktivitas' => $aktivitas,
    ]);
}

/**
 * Buat notifikasi baru untuk seorang user.
 *
 * @param PDO    $pdo
 * @param int    $id_user
 * @param string $jenis 'stok_minim' | 'approval_pending' | 'faktur_baru'
 * @param string $pesan
 */
function buat_notifikasi($pdo, $id_user, $jenis, $pesan)
{
    $stmt = $pdo->prepare(
        "INSERT INTO notifikasi (id_user, jenis, pesan) VALUES (:id_user, :jenis, :pesan)"
    );
    $stmt->execute([
        'id_user' => $id_user,
        'jenis'   => $jenis,
        'pesan'   => $pesan,
    ]);
}

/**
 * Format angka ke format Rupiah, contoh: 150000 -> "Rp 150.000"
 */
function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Buat URL gambar QR code produk secara dinamis tanpa menyimpan ke file disk.
 *
 * @param int $id_produk
 * @param int $ukuran
 * @return string
 */
function url_qr_produk($id_produk, $ukuran = 200)
{
    $protocol = is_https() ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $url_scan = $protocol . $host . base_url('scan/qr.php?id=' . (int)$id_produk);

    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . (int)$ukuran . 'x' . (int)$ukuran . '&data=' . urlencode($url_scan);
}

/**
 * Kompres dan perkecil gambar menjadi Data URI base64.
 * - Maksimal lebar 600px (menjaga aspek rasio, tidak diperbesar jika lebih kecil)
 * - Output format JPEG kualitas ~80
 * - Latar belakang putih untuk gambar transparan (PNG/WEBP)
 * - Fallback ke base64 asli jika ekstensi GD tidak aktif
 *
 * @param string $path Path file fisik atau temporary file
 * @param string|null $mime MIME type jika sudah divalidasi
 * @return string|null
 */
function kompres_gambar_ke_base64($path, $mime = null, $lebar_maks = 600)
{
    if (!file_exists($path)) {
        return null;
    }

    if (empty($mime)) {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mime = mime_content_type($path);
        } else {
            $info = @getimagesize($path);
            $mime = $info['mime'] ?? 'image/jpeg';
        }
    }

    // Jika ekstensi GD tidak aktif, fallback ke base64 asli
    if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
        $data = file_get_contents($path);
        if ($data === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    $src = null;
    if ($mime === 'image/jpeg' || $mime === 'image/jpg' || $mime === 'image/pjpeg') {
        $src = @imagecreatefromjpeg($path);
    } elseif ($mime === 'image/png') {
        $src = @imagecreatefrompng($path);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($path);
    }

    // Jika gagal dibaca oleh GD, fallback ke raw base64
    if (!$src) {
        $data = file_get_contents($path);
        if ($data === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    $orig_w = imagesx($src);
    $orig_h = imagesy($src);

    if ($orig_w <= 0 || $orig_h <= 0) {
        imagedestroy($src);
        return null;
    }

    // Maksimal lebar $lebar_maks px (jaga rasio, jangan diperbesar jika gambar lebih kecil)
    if ($orig_w > $lebar_maks) {
        $new_w = (int)$lebar_maks;
        $new_h = (int)round(($orig_h / $orig_w) * $lebar_maks);
    } else {
        $new_w = $orig_w;
        $new_h = $orig_h;
    }

    $dst = imagecreatetruecolor($new_w, $new_h);

    // Untuk PNG/transparan, isi latar putih sebelum konversi ke JPEG
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefilledrectangle($dst, 0, 0, $new_w, $new_h, $white);

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);

    ob_start();
    imagejpeg($dst, null, 80);
    $jpeg_data = ob_get_clean();

    imagedestroy($src);
    imagedestroy($dst);

    if (empty($jpeg_data)) {
        return null;
    }

    return 'data:image/jpeg;base64,' . base64_encode($jpeg_data);
}

/**
 * Daftar kolom produk TANPA isi gambar_data (yang besar). Pakai ini pada query
 * daftar produk agar halaman cepat. Alias tabel harus "p".
 */
define('PRODUK_KOLOM_RINGAN',
    'p.id_produk, p.nama_produk, p.id_kategori, p.id_supplier, p.harga_beli, p.harga_jual, '
    . 'p.stok, p.minimum_stok, p.gambar, p.qrcode, p.created_at, p.updated_at, '
    . 'CASE WHEN p.gambar_data IS NOT NULL THEN 1 ELSE 0 END AS ada_gambar_data');

/**
 * URL gambar produk, atau null jika produk tidak punya gambar.
 * Prioritas: gambar di database (gambar_data) -> file lama di uploads/produk.
 * Baris produk harus memuat kolom dari PRODUK_KOLOM_RINGAN.
 */
function gambar_produk_url($produk)
{
    if (!empty($produk['ada_gambar_data'])) {
        $versi = substr(md5((string)($produk['updated_at'] ?? '')), 0, 8);
        return base_url('gambar_produk.php?id=' . (int)$produk['id_produk'] . '&v=' . $versi);
    }
    if (!empty($produk['gambar']) && file_exists(__DIR__ . '/../uploads/produk/' . $produk['gambar'])) {
        return base_url('uploads/produk/' . rawurlencode($produk['gambar']));
    }
    return null;
}

/**
 * Kolom header transaksi TANPA isi bukti_data (besar). Pakai pada query daftar/detail;
 * keberadaan bukti cukup dibaca dari kolom ada_bukti.
 */
define('STOK_MASUK_KOLOM_RINGAN',
    'sm.id_stok_masuk, sm.no_transaksi, sm.id_supplier, sm.id_user, sm.tanggal, sm.file_faktur, '
    . 'sm.status, sm.created_at, CASE WHEN sm.bukti_data IS NOT NULL THEN 1 ELSE 0 END AS ada_bukti');
define('STOK_KELUAR_KOLOM_RINGAN',
    'sk.id_stok_keluar, sk.no_transaksi, sk.id_user, sk.tanggal, sk.keterangan, '
    . 'sk.status, sk.created_at, CASE WHEN sk.bukti_data IS NOT NULL THEN 1 ELSE 0 END AS ada_bukti');

/**
 * Validasi & olah foto bukti barang yang diunggah petugas (wajib).
 * Hasil: ['data' => Data URI JPEG atau null, 'error' => pesan atau null]
 */
function ambil_bukti_upload($field = 'bukti')
{
    $gagal = function ($pesan) {
        return ['data' => null, 'error' => $pesan];
    };

    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $gagal('Bukti barang wajib dilampirkan (foto barang, nota, atau surat jalan).');
    }

    $f = $_FILES[$field];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 3 * 1024 * 1024) {
        return $gagal('Ukuran bukti terlalu besar (maksimal 3 MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return $gagal('Bukti gagal diunggah, silakan coba lagi.');
    }

    $ekstensi = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return $gagal('Bukti harus berupa gambar JPG, PNG, atau WEBP.');
    }

    $info = @getimagesize($f['tmp_name']);
    if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return $gagal('File bukti bukan gambar yang valid.');
    }

    $data = kompres_gambar_ke_base64($f['tmp_name'], $info['mime'], 1280);
    if (!$data) {
        return $gagal('Gambar bukti tidak dapat diproses.');
    }

    return ['data' => $data, 'error' => null];
}

/**
 * Tampilkan kartu "Bukti Barang" di halaman detail transaksi.
 * $jenis: 'masuk' | 'keluar'
 */
function tampilkan_bukti_transaksi($jenis, $id, $ada_bukti)
{
    $jenis = ($jenis === 'keluar') ? 'keluar' : 'masuk';

    echo '<div class="card stat-card mb-4"><div class="card-body">';
    echo '<h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-image me-2 text-muted"></i>Bukti Barang dari Petugas</h5>';
    if ($ada_bukti) {
        $url = clean(base_url('bukti_transaksi.php?jenis=' . $jenis . '&id=' . (int)$id));
        echo '<a href="' . $url . '" target="_blank" rel="noopener" title="Buka ukuran penuh">';
        echo '<img src="' . $url . '" alt="Bukti barang" class="img-fluid rounded border" style="max-height:420px;"></a>';
        echo '<div class="small text-muted mt-2">Klik gambar untuk membuka ukuran penuh.</div>';
    } else {
        echo '<div class="alert alert-warning mb-0 small">Petugas tidak melampirkan bukti pada transaksi ini.</div>';
    }
    echo '</div></div>';
}

// -----------------------------------------------------
// Pemeriksaan CSRF otomatis untuk semua request POST
// -----------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_valid()) {
    http_response_code(419);
    $kembali = htmlspecialchars($_SERVER['HTTP_REFERER'] ?? base_url('login.php'), ENT_QUOTES, 'UTF-8');
    die('<div style="font-family:\'Segoe UI\',sans-serif;max-width:520px;margin:60px auto;padding:24px;background:#fff;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.1);border-left:5px solid #f59e0b;">
        <h4 style="margin-top:0;color:#b45309;">Sesi formulir kedaluwarsa</h4>
        <p style="color:#475569;font-size:14px;line-height:1.6;">Permintaan tidak dapat diverifikasi. Muat ulang halaman sebelumnya lalu kirim formulir sekali lagi.</p>
        <a href="' . $kembali . '">&larr; Kembali</a></div>');
}
