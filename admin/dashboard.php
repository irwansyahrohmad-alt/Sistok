<?php
require_once '../config/database.php';
require_once '../config/helpers.php';
cek_role('admin');

$base = '../';
$page_title = 'Dashboard Admin';

// ===== STATISTIK KARTU =====
$total_produk   = $pdo->query("SELECT COUNT(*) c FROM produk")->fetch()['c'] ?? 0;
$total_supplier = $pdo->query("SELECT COUNT(*) c FROM supplier")->fetch()['c'] ?? 0;
$total_kategori = $pdo->query("SELECT COUNT(*) c FROM kategori")->fetch()['c'] ?? 0;
$total_user     = $pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'] ?? 0;
$total_masuk    = $pdo->query("SELECT COUNT(*) c FROM stok_masuk WHERE status='disetujui'")->fetch()['c'] ?? 0;
$total_keluar   = $pdo->query("SELECT COUNT(*) c FROM stok_keluar WHERE status='disetujui'")->fetch()['c'] ?? 0;
$pending_masuk  = $pdo->query("SELECT COUNT(*) c FROM stok_masuk WHERE status='pending'")->fetch()['c'] ?? 0;
$pending_keluar = $pdo->query("SELECT COUNT(*) c FROM stok_keluar WHERE status='pending'")->fetch()['c'] ?? 0;
$produk_minim   = $pdo->query("SELECT COUNT(*) c FROM produk WHERE stok <= minimum_stok")->fetch()['c'] ?? 0;

// ===== DATA UNTUK GRAFIK: STOK MASUK PER BULAN (tahun ini) =====
$stmt = $pdo->prepare("
    SELECT EXTRACT(MONTH FROM sm.tanggal) AS bulan, SUM(dsm.jumlah) AS total
    FROM stok_masuk sm
    JOIN detail_stok_masuk dsm ON dsm.id_stok_masuk = sm.id_stok_masuk
    WHERE sm.status = 'disetujui' AND EXTRACT(YEAR FROM sm.tanggal) = EXTRACT(YEAR FROM CURRENT_DATE)
    GROUP BY EXTRACT(MONTH FROM sm.tanggal)
");
$stmt->execute();
$data_masuk_raw = $stmt->fetchAll();

$grafik_masuk = array_fill(1, 12, 0);
foreach ($data_masuk_raw as $row) {
    $grafik_masuk[(int)$row['bulan']] = (int)$row['total'];
}

// ===== DATA UNTUK GRAFIK: STOK KELUAR PER BULAN (tahun ini) =====
$stmt = $pdo->prepare("
    SELECT EXTRACT(MONTH FROM sk.tanggal) AS bulan, SUM(dsk.jumlah) AS total
    FROM stok_keluar sk
    JOIN detail_stok_keluar dsk ON dsk.id_stok_keluar = sk.id_stok_keluar
    WHERE sk.status = 'disetujui' AND EXTRACT(YEAR FROM sk.tanggal) = EXTRACT(YEAR FROM CURRENT_DATE)
    GROUP BY EXTRACT(MONTH FROM sk.tanggal)
");
$stmt->execute();
$data_keluar_raw = $stmt->fetchAll();

$grafik_keluar = array_fill(1, 12, 0);
foreach ($data_keluar_raw as $row) {
    $grafik_keluar[(int)$row['bulan']] = (int)$row['total'];
}

// ===== NOTIFIKASI UNTUK TOPBAR =====
$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

// ===== PRODUK DENGAN STOK HAMPIR HABIS =====
$stmt = $pdo->query("
    SELECT p.nama_produk, p.stok, p.minimum_stok, k.nama_kategori, s.nama_supplier 
    FROM produk p 
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN supplier s ON s.id_supplier = p.id_supplier
    WHERE p.stok <= p.minimum_stok 
    ORDER BY p.stok ASC 
    LIMIT 6
");
$produk_habis = $stmt->fetchAll();

include '../includes/header.php';
?>

<!-- ALERT JIKA ADA TRANSAKSI PENDING ATAU STOK MINIM -->
<?php if (($pending_masuk + $pending_keluar) > 0): ?>
<div class="alert alert-info border-0 shadow-sm d-flex align-items-center justify-content-between mb-4" style="border-radius: var(--radius-md); background: #eff6ff;">
    <div class="d-flex align-items-center gap-3">
        <div class="p-2 rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div>
            <h6 class="mb-0 fw-bold text-dark">Ada Permintaan Transaksi Baru</h6>
            <small class="text-muted">Terdapat <strong><?= $pending_masuk ?> Stok Masuk</strong> dan <strong><?= $pending_keluar ?> Stok Keluar</strong> menunggu persetujuan Anda.</small>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if ($pending_masuk > 0): ?>
            <a href="stok_masuk/index.php" class="btn btn-sm btn-primary">Review Masuk</a>
        <?php endif; ?>
        <?php if ($pending_keluar > 0): ?>
            <a href="stok_keluar/index.php" class="btn btn-sm btn-outline-primary">Review Keluar</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- KARTU STATISTIK UTAMA -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon primary">
                    <i class="fa-solid fa-box-archive"></i>
                </div>
                <div>
                    <div class="stat-label">Total Produk</div>
                    <div class="stat-value"><?= number_format($total_produk) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon success">
                    <i class="fa-solid fa-dolly"></i>
                </div>
                <div>
                    <div class="stat-label">Stok Masuk (Acc)</div>
                    <div class="stat-value text-success"><?= number_format($total_masuk) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon warning">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                </div>
                <div>
                    <div class="stat-label">Stok Keluar (Acc)</div>
                    <div class="stat-value text-warning"><?= number_format($total_keluar) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <div class="stat-label">Stok Menipis</div>
                    <div class="stat-value text-danger"><?= number_format($produk_minim) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon info">
                    <i class="fa-solid fa-truck-field"></i>
                </div>
                <div>
                    <div class="stat-label">Total Supplier</div>
                    <div class="stat-value"><?= number_format($total_supplier) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon secondary">
                    <i class="fa-solid fa-tags"></i>
                </div>
                <div>
                    <div class="stat-label">Total Kategori</div>
                    <div class="stat-value"><?= number_format($total_kategori) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon primary">
                    <i class="fa-solid fa-users-gear"></i>
                </div>
                <div>
                    <div class="stat-label">Total Pengguna</div>
                    <div class="stat-value"><?= number_format($total_user) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon warning">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="stat-label">Pending Approval</div>
                    <div class="stat-value text-warning"><?= number_format($pending_masuk + $pending_keluar) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- GRAFIK STATISTIK TREN -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Tren Stok Masuk (<?= date('Y') ?>)</h6>
                        <small class="text-muted">Total unit barang masuk yang telah disetujui</small>
                    </div>
                    <span class="badge-pill success"><i class="fa-solid fa-arrow-trend-up"></i> Disetujui</span>
                </div>
                <canvas id="chartMasuk" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Tren Stok Keluar (<?= date('Y') ?>)</h6>
                        <small class="text-muted">Total unit barang keluar yang telah disetujui</small>
                    </div>
                    <span class="badge-pill warning"><i class="fa-solid fa-arrow-trend-down"></i> Keluar</span>
                </div>
                <canvas id="chartKeluar" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- TABEL PRODUK HAMPIR HABIS -->
<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">Peringatan: Stok Produk Menipis</h6>
                <small class="text-muted">Produk yang stok fisiknya sudah berada pada atau di bawah batas minimum</small>
            </div>
            <a href="produk/index.php" class="btn btn-sm btn-outline-primary">Lihat Semua Produk</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th class="text-center">Sisa Stok</th>
                        <th class="text-center">Batas Minimum</th>
                        <th class="text-end">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produk_habis)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-circle-check text-success fs-4 d-block mb-2"></i>
                                Semua stok produk berada dalam batas aman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produk_habis as $p): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= clean($p['nama_produk']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= clean($p['nama_kategori']) ?></span></td>
                                <td class="text-muted small"><?= clean($p['nama_supplier']) ?></td>
                                <td class="text-center fw-bold text-danger"><?= $p['stok'] ?> unit</td>
                                <td class="text-center text-muted"><?= $p['minimum_stok'] ?> unit</td>
                                <td class="text-end">
                                    <span class="badge-pill danger">
                                        <i class="fa-solid fa-circle-exclamation"></i> Kritis
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const bulanLabel = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    new Chart(document.getElementById('chartMasuk'), {
        type: 'bar',
        data: {
            labels: bulanLabel,
            datasets: [{
                label: 'Unit Stok Masuk',
                data: <?= json_encode(array_values($grafik_masuk)) ?>,
                backgroundColor: 'rgba(79, 70, 229, 0.85)',
                hoverBackgroundColor: '#4f46e5',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chartKeluar'), {
        type: 'bar',
        data: {
            labels: bulanLabel,
            datasets: [{
                label: 'Unit Stok Keluar',
                data: <?= json_encode(array_values($grafik_keluar)) ?>,
                backgroundColor: 'rgba(245, 158, 11, 0.85)',
                hoverBackgroundColor: '#f59e0b',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
