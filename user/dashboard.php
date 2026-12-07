<?php
require_once '../config/database.php';
require_once '../config/helpers.php';
cek_role('petugas');

$base = '../';
$page_title = 'Dashboard Petugas Gudang';

// ===== STATISTIK KARTU (scope petugas) =====
$total_produk = $pdo->query("SELECT COUNT(*) c FROM produk")->fetch()['c'] ?? 0;
$produk_minim = $pdo->query("SELECT COUNT(*) c FROM produk WHERE stok <= minimum_stok")->fetch()['c'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM stok_masuk WHERE id_user = :id");
$stmt->execute(['id' => $_SESSION['id_user']]);
$total_masuk_saya = $stmt->fetch()['c'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM stok_keluar WHERE id_user = :id");
$stmt->execute(['id' => $_SESSION['id_user']]);
$total_keluar_saya = $stmt->fetch()['c'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM stok_masuk WHERE id_user = :id AND status = 'pending'");
$stmt->execute(['id' => $_SESSION['id_user']]);
$pending_masuk = $stmt->fetch()['c'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) c FROM stok_keluar WHERE id_user = :id AND status = 'pending'");
$stmt->execute(['id' => $_SESSION['id_user']]);
$pending_keluar = $stmt->fetch()['c'] ?? 0;

// ===== GRAFIK: TRANSAKSI SAYA PER BULAN (tahun ini) =====
$stmt = $pdo->prepare("
    SELECT EXTRACT(MONTH FROM sm.tanggal) AS bulan, SUM(dsm.jumlah) AS total
    FROM stok_masuk sm
    JOIN detail_stok_masuk dsm ON dsm.id_stok_masuk = sm.id_stok_masuk
    WHERE sm.id_user = :id AND sm.status = 'disetujui' AND EXTRACT(YEAR FROM sm.tanggal) = EXTRACT(YEAR FROM CURRENT_DATE)
    GROUP BY EXTRACT(MONTH FROM sm.tanggal)
");
$stmt->execute(['id' => $_SESSION['id_user']]);
$grafik_masuk = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $row) {
    $grafik_masuk[(int)$row['bulan']] = (int)$row['total'];
}

$stmt = $pdo->prepare("
    SELECT EXTRACT(MONTH FROM sk.tanggal) AS bulan, SUM(dsk.jumlah) AS total
    FROM stok_keluar sk
    JOIN detail_stok_keluar dsk ON dsk.id_stok_keluar = sk.id_stok_keluar
    WHERE sk.id_user = :id AND sk.status = 'disetujui' AND EXTRACT(YEAR FROM sk.tanggal) = EXTRACT(YEAR FROM CURRENT_DATE)
    GROUP BY EXTRACT(MONTH FROM sk.tanggal)
");
$stmt->execute(['id' => $_SESSION['id_user']]);
$grafik_keluar = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $row) {
    $grafik_keluar[(int)$row['bulan']] = (int)$row['total'];
}

// ===== NOTIFIKASI =====
$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

include '../includes/header.php';
?>

<?php if ($produk_minim > 0): ?>
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-3 mb-4" style="border-radius: var(--radius-md); background: #fffbeb;">
    <div class="p-2 rounded-circle bg-warning text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
        <i class="fa-solid fa-triangle-exclamation"></i>
    </div>
    <div>
        <h6 class="mb-0 fw-bold text-dark"><?= $produk_minim ?> Produk Stoknya Menipis</h6>
        <small class="text-muted">Harap berkoordinasi dengan Admin/Supplier sebelum stok habis.</small>
    </div>
</div>
<?php endif; ?>

<!-- KARTU STATISTIK PETUGAS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon primary">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div>
                    <div class="stat-label">Total Produk</div>
                    <div class="stat-value"><?= number_format($total_produk) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon success">
                    <i class="fa-solid fa-dolly"></i>
                </div>
                <div>
                    <div class="stat-label">Stok Masuk Saya</div>
                    <div class="stat-value text-success"><?= number_format($total_masuk_saya) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon warning">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                </div>
                <div>
                    <div class="stat-label">Stok Keluar Saya</div>
                    <div class="stat-value text-warning"><?= number_format($total_keluar_saya) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon danger">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="stat-label">Menunggu Acc</div>
                    <div class="stat-value text-danger"><?= number_format($pending_masuk + $pending_keluar) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AKSI CEPAT PETUGAS -->
<div class="card stat-card mb-4">
    <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h6 class="fw-bold mb-1 text-dark">Aksi Cepat Transaksi Gudang</h6>
            <small class="text-muted">Buat formulir mutasi barang masuk atau pengeluaran barang baru</small>
        </div>
        <div class="d-flex gap-2">
            <a href="stok_masuk/tambah.php" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Input Stok Masuk</span>
            </a>
            <a href="stok_keluar/tambah.php" class="btn btn-outline-primary d-flex align-items-center gap-2">
                <i class="fa-solid fa-arrow-up-from-bracket"></i>
                <span>Input Stok Keluar</span>
            </a>
        </div>
    </div>
</div>

<!-- GRAFIK STATISTIK PETUGAS -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3 text-dark">Aktivitas Stok Masuk Saya (<?= date('Y') ?>)</h6>
                <canvas id="chartMasuk" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3 text-dark">Aktivitas Stok Keluar Saya (<?= date('Y') ?>)</h6>
                <canvas id="chartKeluar" height="220"></canvas>
            </div>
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
                label: 'Unit Masuk Disetujui',
                data: <?= json_encode(array_values($grafik_masuk)) ?>,
                backgroundColor: 'rgba(79, 70, 229, 0.85)',
                hoverBackgroundColor: '#4f46e5',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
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
                label: 'Unit Keluar Disetujui',
                data: <?= json_encode(array_values($grafik_keluar)) ?>,
                backgroundColor: 'rgba(245, 158, 11, 0.85)',
                hoverBackgroundColor: '#f59e0b',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
