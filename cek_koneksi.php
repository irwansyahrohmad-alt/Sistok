<?php
/**
 * SISTOK - Tes Koneksi Database Supabase
 * Akses file ini di browser: http://sistok.test/cek_koneksi.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$status_pdo_pgsql = extension_loaded('pdo_pgsql');
$status_pgsql     = extension_loaded('pgsql');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Uji Koneksi Database - SISTOK</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', sans-serif; padding: 40px 15px; }
        .card-test { max-width: 600px; margin: 0 auto; border-radius: 16px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="card card-test shadow-sm p-4 bg-white">
    <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
        <div class="p-3 rounded-circle bg-primary bg-opacity-10 text-primary fs-3">
            <i class="fa-solid fa-database"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0 text-dark">Status Koneksi Supabase</h4>
            <small class="text-muted">SISTOK &bull; Diagnostik Driver & Database</small>
        </div>
    </div>

    <!-- 1. Cek Ekstensi PHP -->
    <h6 class="fw-bold text-dark mb-2">1. Ekstensi PHP di Laragon:</h6>
    <ul class="list-group mb-4">
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>Ekstensi <code>pdo_pgsql</code></span>
            <?php if ($status_pdo_pgsql): ?>
                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Aktif</span>
            <?php else: ?>
                <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i> Belum Aktif</span>
            <?php endif; ?>
        </li>
        <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>Ekstensi <code>pgsql</code></span>
            <?php if ($status_pgsql): ?>
                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Aktif</span>
            <?php else: ?>
                <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i> Belum Aktif</span>
            <?php endif; ?>
        </li>
    </ul>

    <!-- 2. Cek Koneksi ke Supabase -->
    <h6 class="fw-bold text-dark mb-2">2. Percobaan Koneksi ke Supabase:</h6>
    <?php
    if (!$status_pdo_pgsql) {
        echo '<div class="alert alert-warning mb-3">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                Ekstensi <code>pdo_pgsql</code> belum aktif di Laragon. Klik kanan Laragon > PHP > Extensions > centang <code>pdo_pgsql</code> lalu Restart Laragon.
              </div>';
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            
            // Tes query sederhana
            $stmt = $pdo->query("SELECT COUNT(*) AS total_produk FROM produk");
            $total_produk = $stmt->fetch()['total_produk'] ?? 0;

            $stmt_user = $pdo->query("SELECT COUNT(*) AS total_user FROM users");
            $total_user = $stmt_user->fetch()['total_user'] ?? 0;

            echo '<div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                    <i class="fa-solid fa-circle-check fs-4"></i>
                    <div>
                        <strong>Koneksi Berhasil Terhubung ke Supabase!</strong><br>
                        Database online siap digunakan. Terbaca <strong>' . $total_produk . ' produk</strong> dan <strong>' . $total_user . ' pengguna</strong>.
                    </div>
                  </div>';
            echo '<a href="login.php" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Buka Halaman Login SISTOK
                  </a>';
        } catch (Exception $e) {
            echo '<div class="alert alert-danger mb-3">
                    <strong>Gagal Terhubung:</strong><br>
                    <small>' . htmlspecialchars($e->getMessage()) . '</small>
                  </div>';
            echo '<p class="small text-muted mb-0">Pastikan password database di <code>config/database.php</code> sudah benar.</p>';
        }
    }
    ?>

    <div class="mt-4 pt-3 border-top text-center">
        <small class="text-muted">&copy; <?= date('Y') ?> SISTOK &bull; Enterprise Inventory System</small>
    </div>
</div>
</body>
</html>

