<?php
/**
 * includes/header.php
 * Dipanggil dari admin/*.php dan user/*.php
 * Variabel $base harus didefinisikan di file pemanggil, contoh: $base = '../';
 */
$nama_user = $_SESSION['nama'] ?? 'User';
$role_user = $_SESSION['role'] ?? 'petugas';
$inisial = strtoupper(substr($nama_user, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? clean($page_title) . ' - SISTOK' : 'SISTOK - Manajemen Stok' ?></title>

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <!-- CSS Frameworks -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= $base ?>assets/style.css" rel="stylesheet">

    <!-- Essential JS Libraries Loaded Early (jQuery, Chart.js, SweetAlert2, DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="d-flex">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="flex-grow-1 d-flex flex-column min-vh-100">
        <!-- TOPBAR -->
        <nav class="topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="btn btn-sm btn-light border d-lg-none" type="button" aria-label="Toggle sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold text-dark"><?= isset($page_title) ? clean($page_title) : 'Dashboard' ?></h5>
                    <small class="text-muted d-none d-sm-inline"><?= date('l, d F Y') ?></small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <!-- Notifikasi Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" style="width: 40px; height: 40px;">
                        <i class="fa-solid fa-bell text-secondary"></i>
                        <?php if (($jumlah_notif ?? 0) > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                <?= $jumlah_notif ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2" style="width: 320px; border-radius: var(--radius-md);">
                        <li class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold small text-dark">Notifikasi</span>
                            <?php if (($jumlah_notif ?? 0) > 0): ?>
                                <a href="<?= $base ?>notifikasi/baca.php" class="text-decoration-none small text-primary fw-medium" style="font-size: 0.75rem;">
                                    Tandai Semua Dibaca
                                </a>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">0 Baru</span>
                            <?php endif; ?>
                        </li>
                        <div style="max-height: 280px; overflow-y: auto;">
                            <?php if (empty($daftar_notif)): ?>
                                <li class="text-center py-4 text-muted small">
                                    <i class="fa-solid fa-check-double d-block mb-1 fs-5 text-secondary"></i>
                                    Tidak ada notifikasi baru
                                </li>
                            <?php else: ?>
                                <?php foreach ($daftar_notif as $n): ?>
                                    <li class="px-3 py-2 border-bottom">
                                        <a href="<?= $base ?>notifikasi/baca.php?id=<?= $n['id_notifikasi'] ?>" class="text-decoration-none text-dark d-block">
                                            <div class="d-flex gap-2">
                                                <i class="fa-solid fa-circle-exclamation text-warning mt-1"></i>
                                                <div>
                                                    <p class="mb-0 small text-dark fw-medium"><?= clean($n['pesan']) ?></p>
                                                    <small class="text-muted" style="font-size: 0.7rem;"><?= $n['created_at'] ?? '' ?></small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </ul>
                </div>

                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 p-1 pe-2 rounded-pill border" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar-badge">
                            <?= $inisial ?>
                        </div>
                        <div class="text-start d-none d-md-block pe-1">
                            <div class="fw-bold small text-dark" style="line-height: 1.1;"><?= clean($nama_user) ?></div>
                            <small class="text-muted text-capitalize" style="font-size: 0.72rem;"><?= clean($role_user) ?></small>
                        </div>
                        <i class="fa-solid fa-chevron-down text-muted small ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="border-radius: var(--radius-md); min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <p class="mb-0 small fw-bold text-dark"><?= clean($nama_user) ?></p>
                            <small class="text-muted d-block"><?= clean($_SESSION['username'] ?? '') ?> &bull; <?= strtoupper($role_user) ?></small>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 text-danger small mt-1" href="<?= $base ?>logout.php">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Keluar
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <main class="p-3 p-md-4 flex-grow-1">
