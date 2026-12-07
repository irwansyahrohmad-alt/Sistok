<?php
require_once 'config/database.php';
require_once 'config/helpers.php';
cek_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Akses Ditolak - SISTOK</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh; background: #0f172a;">
    <div class="card stat-card text-center p-5 shadow-lg border-0" style="max-width: 480px; border-radius: var(--radius-lg);">
        <div class="mb-3">
            <span class="d-inline-flex p-3 rounded-circle bg-danger-subtle text-danger fs-1">
                <i class="fa-solid fa-ban"></i>
            </span>
        </div>
        <h2 class="fw-bold text-dark mb-1">Akses Ditolak (403)</h2>
        <p class="text-muted small mb-4">
            Akun Anda (Role: <strong><?= strtoupper(clean($_SESSION['role'] ?? 'User')) ?></strong>) tidak memiliki hak akses untuk membuka halaman ini.
        </p>
        <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php' ?>" class="btn btn-primary w-100 py-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>
</body>
</html>
