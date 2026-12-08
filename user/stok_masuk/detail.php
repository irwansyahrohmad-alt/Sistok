<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

$base = '../../';
$page_title = 'Detail Stok Masuk';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT " . STOK_MASUK_KOLOM_RINGAN . ", s.nama_supplier, s.no_telepon, s.alamat, u.nama AS nama_petugas
    FROM stok_masuk sm
    JOIN supplier s ON s.id_supplier = sm.id_supplier
    JOIN users u ON u.id_user = sm.id_user
    WHERE sm.id_stok_masuk = :id AND sm.id_user = :uid
");
$stmt->execute(['id' => $id, 'uid' => $_SESSION['id_user']]);
$transaksi = $stmt->fetch();

if (!$transaksi) {
    $_SESSION['flash_error'] = 'Transaksi tidak ditemukan.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT d.*, p.nama_produk, k.nama_kategori
    FROM detail_stok_masuk d
    JOIN produk p ON p.id_produk = d.id_produk
    JOIN kategori k ON k.id_kategori = p.id_kategori
    WHERE d.id_stok_masuk = :id
");
$stmt->execute(['id' => $id]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

include '../../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card stat-card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">Rincian Barang yang Masuk</h5>
                    <span class="badge bg-light text-secondary border"><?= count($items) ?> Macam Item</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-center">Jumlah Diterima</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_qty = 0;
                            foreach ($items as $item): 
                                $total_qty += $item['jumlah'];
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= clean($item['nama_produk']) ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-muted border"><?= clean($item['nama_kategori']) ?></span></td>
                                    <td class="text-center fw-bold text-success">+<?= $item['jumlah'] ?> unit</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold border-top">
                                <td colspan="2" class="text-end">Total Seluruh Unit:</td>
                                <td class="text-center text-success fs-6">+<?= $total_qty ?> unit</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
<?php tampilkan_bukti_transaksi('masuk', $id, !empty($transaksi['ada_bukti'])); ?>
    </div>

    <div class="col-lg-4">
        <div class="card stat-card mb-4">
            <div class="card-body">
                <h6 class="fw-bold text-dark mb-3">Informasi Transaksi</h6>

                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block">Nomor Transaksi</small>
                    <span class="fw-bold text-dark font-monospace"><?= clean($transaksi['no_transaksi']) ?></span>
                </div>
                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block">Tanggal Dibuat</small>
                    <span class="fw-semibold text-dark"><?= date('d F Y', strtotime($transaksi['tanggal'])) ?></span>
                </div>
                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block">Mitra Supplier</small>
                    <span class="fw-semibold text-dark"><?= clean($transaksi['nama_supplier']) ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Status Persetujuan</small>
                    <?php if ($transaksi['status'] === 'pending'): ?>
                        <span class="badge-pill warning"><i class="fa-solid fa-hourglass-start"></i> Menunggu Persetujuan Admin</span>
                    <?php elseif ($transaksi['status'] === 'disetujui'): ?>
                        <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Telah Disetujui</span>
                    <?php else: ?>
                        <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                    <?php endif; ?>
                </div>

                <div class="mt-4 pt-2 border-top">
                    <a href="index.php" class="btn btn-light border w-100">
                        <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

