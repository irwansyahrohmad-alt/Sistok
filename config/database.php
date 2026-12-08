<?php
/**
 * =====================================================
 * KONEKSI DATABASE (SUPABASE / POSTGRESQL & MYSQL)
 * =====================================================
 * Semua kredensial dibaca dari file .env (lokal) atau
 * environment variable server (produksi). JANGAN menulis
 * password langsung di file ini.
 *
 * Salin .env.example menjadi .env lalu isi nilainya.
 */
require_once __DIR__ . '/env.php';

$db_driver = env('DB_DRIVER', 'pgsql');
$db_host   = env('DB_HOST');
$db_port   = env('DB_PORT', $db_driver === 'pgsql' ? '5432' : '3306');
$db_name   = env('DB_NAME', 'postgres');
$db_user   = env('DB_USER');
$db_pass   = env('DB_PASS');
$app_debug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

try {
    if (!$db_host || !$db_user || $db_pass === null) {
        throw new RuntimeException('Konfigurasi database belum lengkap (DB_HOST, DB_USER, DB_PASS).');
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($db_driver === 'pgsql') {
        $dsn = "pgsql:host={$db_host};port={$db_port};dbname={$db_name};sslmode=require";
    } else {
        $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    }

    $pdo = new PDO($dsn, $db_user, $db_pass, $options);

    // Samakan zona waktu sesi database dengan aplikasi, supaya "hari ini" di database
    // (CURRENT_DATE, created_at) sama dengan date() di PHP.
    try {
        $zona = env('APP_TIMEZONE', 'Asia/Jakarta');
        if (preg_match('#^[A-Za-z_]+(/[A-Za-z_+-]+)*$#', $zona)) {
            if ($db_driver === 'pgsql') {
                $pdo->exec("SET TIME ZONE '" . $zona . "'");
            } else {
                $offset = (new DateTime('now', new DateTimeZone($zona)))->format('P');
                $pdo->exec("SET time_zone = '" . $offset . "'");
            }
        }
    } catch (Throwable $e) {
        error_log('[SISTOK] Gagal mengatur zona waktu database: ' . $e->getMessage());
    }
} catch (Throwable $e) {
    // Detail error hanya masuk log server; ke layar hanya jika APP_DEBUG=true
    error_log('[SISTOK] Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    $detail = $app_debug
        ? '<div style="background:#f8fafc;border:1px solid #e2e8f0;padding:12px;border-radius:6px;font-size:13px;margin-top:12px;"><code>'
            . htmlspecialchars($e->getMessage()) . '</code></div>'
        : '';
    die('<div style="font-family:\'Segoe UI\',sans-serif;max-width:560px;margin:40px auto;padding:24px;background:#fff;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,.1);border-left:5px solid #dc2626;">
        <h4 style="color:#dc2626;margin-top:0;">Sistem sedang tidak dapat terhubung ke database</h4>
        <p style="color:#475569;font-size:14px;line-height:1.6;">Silakan coba beberapa saat lagi atau hubungi administrator.</p>'
        . $detail . '</div>');
}
