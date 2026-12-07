<?php
require_once '../config/database.php';
require_once '../config/helpers.php';
cek_role('admin');

$base = '../';
$page_title = 'Laporan Stok Inventaris';

$kategori_filter = (int)($_GET['kategori'] ?? 0);
$supplier_filter = (int)($_GET['supplier'] ?? 0);
$status_filter   = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($kategori_filter > 0) {
    $where[] = "p.id_kategori = :kategori";
    $params['kategori'] = $kategori_filter;
}

if ($supplier_filter > 0) {
    $where[] = "p.id_supplier = :supplier";
    $params['supplier'] = $supplier_filter;
}

if ($status_filter === 'menipis') {
    $where[] = "p.stok <= p.minimum_stok";
} elseif ($status_filter === 'aman') {
    $where[] = "p.stok > p.minimum_stok";
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT " . PRODUK_KOLOM_RINGAN . ", k.nama_kategori, s.nama_supplier
    FROM produk p
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN supplier s ON s.id_supplier = p.id_supplier
    {$where_clause}
    ORDER BY p.nama_produk ASC
");
$stmt->execute($params);
$daftar_produk = $stmt->fetchAll();

$daftar_kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$daftar_supplier = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();

// Hitung total ringkasan
$total_unit = 0;
$total_aset_beli = 0;
$total_aset_jual = 0;
foreach ($daftar_produk as $p) {
    $total_unit += $p['stok'];
    $total_aset_beli += ($p['stok'] * $p['harga_beli']);
    $total_aset_jual += ($p['stok'] * $p['harga_jual']);
}

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

include '../includes/header.php';
?>

<style>
@media print {
    .sidebar, .topbar, footer, .no-print {
        display: none !important;
    }
    body, .stat-card {
        background: #fff !important;
        box-shadow: none !important;
        border: none !important;
    }
    .print-header {
        display: block !important;
    }
}
.print-header {
    display: none;
}
</style>

<div class="print-header text-center mb-4">
    <h3 class="fw-bold mb-0">LAPORAN DATA STOK INVENTARIS</h3>
    <p class="text-muted mb-1">SISTOK &bull; Sistem Informasi Stok Toko Elektronik</p>
    <small class="text-muted">Tanggal Cetak: <?= date('d F Y H:i') ?></small>
    <hr>
</div>

<!-- FILTER CARD (NO-PRINT) -->
<div class="card stat-card mb-4 no-print">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($daftar_kategori as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>" <?= $kategori_filter == $k['id_kategori'] ? 'selected' : '' ?>>
                            <?= clean($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Mitra Supplier</label>
                <select name="supplier" class="form-select form-select-sm">
                    <option value="">-- Semua Supplier --</option>
                    <?php foreach ($daftar_supplier as $s): ?>
                        <option value="<?= $s['id_supplier'] ?>" <?= $supplier_filter == $s['id_supplier'] ? 'selected' : '' ?>>
                            <?= clean($s['nama_supplier']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status Stok</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Semua Status --</option>
                    <option value="menipis" <?= $status_filter === 'menipis' ? 'selected' : '' ?>>Stok Menipis / Kritis</option>
                    <option value="aman" <?= $status_filter === 'aman' ? 'selected' : '' ?>>Stok Aman</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="laporan_produk.php" class="btn btn-sm btn-light border">Reset</a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark">
                    <i class="fa-solid fa-print"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- RINGKASAN ASET INVENTARIS -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Total Unit Tersedia</div>
                <div class="stat-value text-dark"><?= number_format($total_unit) ?> <small class="fs-6 fw-normal text-muted">unit</small></div>
                <small class="text-muted"><?= count($daftar_produk) ?> jenis produk terpilih</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Valuasi Modal (Harga Beli)</div>
                <div class="stat-value text-primary"><?= rupiah($total_aset_beli) ?></div>
                <small class="text-muted">Total nilai modal stok gudang</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-label">Estimasi Omset (Harga Jual)</div>
                <div class="stat-value text-success"><?= rupiah($total_aset_jual) ?></div>
                <small class="text-muted">Estimasi nilai jika seluruh stok terjual</small>
            </div>
        </div>
    </div>
</div>

<!-- TABEL LAPORAN -->
<div class="card stat-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="tabelLaporan">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Batas Min</th>
                        <th class="text-end">Subtotal Modal</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftar_produk)): ?>
                        <tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada data produk yang sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($daftar_produk as $p): ?>
                            <tr>
                                <td class="text-center text-muted"><?= $no++ ?></td>
                                <td class="fw-bold text-dark"><?= clean($p['nama_produk']) ?></td>
                                <td><?= clean($p['nama_kategori']) ?></td>
                                <td class="small text-muted"><?= clean($p['nama_supplier']) ?></td>
                                <td class="text-end"><?= rupiah($p['harga_beli']) ?></td>
                                <td class="text-end"><?= rupiah($p['harga_jual']) ?></td>
                                <td class="text-center fw-bold <?= ($p['stok'] <= $p['minimum_stok']) ? 'text-danger' : 'text-dark' ?>">
                                    <?= $p['stok'] ?>
                                </td>
                                <td class="text-center text-muted"><?= $p['minimum_stok'] ?></td>
                                <td class="text-end text-dark fw-semibold"><?= rupiah($p['stok'] * $p['harga_beli']) ?></td>
                                <td class="text-center">
                                    <?php if ($p['stok'] <= $p['minimum_stok']): ?>
                                        <span class="badge bg-danger">Menipis</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Aman</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

