<?php
/**
 * includes/sidebar.php
 * Menu sidebar dinamis dengan styling modern Slate & Indigo
 */
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>
        <div>
            <h5 class="brand-title">SISTOK</h5>
            <p class="brand-subtitle">Inventory System</p>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <!-- ADMIN MENU -->
            <div class="sidebar-heading">Menu Utama</div>
            <a class="nav-link <?= ($current_page === 'dashboard.php' && $current_dir === 'admin') ? 'active' : '' ?>" href="<?= $base ?>admin/dashboard.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>

            <div class="sidebar-heading">Master Data</div>
            <a class="nav-link <?= $current_dir === 'produk' ? 'active' : '' ?>" href="<?= $base ?>admin/produk/index.php">
                <i class="fa-solid fa-box-archive"></i> Kelola Produk
            </a>
            <a class="nav-link <?= $current_dir === 'kategori' ? 'active' : '' ?>" href="<?= $base ?>admin/kategori/index.php">
                <i class="fa-solid fa-tags"></i> Kelola Kategori
            </a>
            <a class="nav-link <?= $current_dir === 'supplier' ? 'active' : '' ?>" href="<?= $base ?>admin/supplier/index.php">
                <i class="fa-solid fa-truck-field"></i> Kelola Supplier
            </a>
            <a class="nav-link <?= $current_dir === 'user' ? 'active' : '' ?>" href="<?= $base ?>admin/user/index.php">
                <i class="fa-solid fa-users-gear"></i> Kelola User
            </a>

            <div class="sidebar-heading">Transaksi Stok</div>
            <a class="nav-link <?= $current_dir === 'stok_masuk' ? 'active' : '' ?>" href="<?= $base ?>admin/stok_masuk/index.php">
                <i class="fa-solid fa-dolly text-success"></i> Stok Masuk
            </a>
            <a class="nav-link <?= $current_dir === 'stok_keluar' ? 'active' : '' ?>" href="<?= $base ?>admin/stok_keluar/index.php">
                <i class="fa-solid fa-truck-ramp-box text-warning"></i> Stok Keluar
            </a>

            <div class="sidebar-heading">Laporan & Audit</div>
            <a class="nav-link <?= ($current_dir === 'laporan' || $current_page === 'laporan_produk.php') ? 'active' : '' ?>" href="<?= $base ?>laporan/laporan_produk.php">
                <i class="fa-solid fa-chart-pie"></i> Laporan Stok
            </a>
            <a class="nav-link <?= $current_dir === 'log_aktivitas' ? 'active' : '' ?>" href="<?= $base ?>admin/log_aktivitas/index.php">
                <i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas
            </a>

        <?php else: ?>
            <!-- PETUGAS GUDANG MENU -->
            <div class="sidebar-heading">Menu Utama</div>
            <a class="nav-link <?= ($current_page === 'dashboard.php' && $current_dir === 'user') ? 'active' : '' ?>" href="<?= $base ?>user/dashboard.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>

            <div class="sidebar-heading">Transaksi Petugas</div>
            <a class="nav-link <?= $current_dir === 'stok_masuk' ? 'active' : '' ?>" href="<?= $base ?>user/stok_masuk/index.php">
                <i class="fa-solid fa-dolly text-success"></i> Input Stok Masuk
            </a>
            <a class="nav-link <?= $current_dir === 'stok_keluar' ? 'active' : '' ?>" href="<?= $base ?>user/stok_keluar/index.php">
                <i class="fa-solid fa-truck-ramp-box text-warning"></i> Input Stok Keluar
            </a>
            <a class="nav-link <?= $current_dir === 'riwayat' ? 'active' : '' ?>" href="<?= $base ?>user/riwayat/index.php">
                <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi
            </a>
        <?php endif; ?>
    </nav>
</aside>
