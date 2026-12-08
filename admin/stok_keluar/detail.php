<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Detail Stok Keluar';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT " . STOK_KELUAR_KOLOM_RINGAN . ", u.nama AS nama_petugas
    FROM stok_keluar sk
    JOIN users u ON u.id_user = sk.id_user
    WHERE sk.id_stok_keluar = :id
");
$stmt->execute(['id' => $id]);
$transaksi = $stmt->fetch();

if (!$transaksi) {
    $_SESSION['flash_error'] = 'Transaksi tidak ditemukan.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT d.*, p.nama_produk, p.harga_jual, p.stok AS stok_sekarang, k.nama_kategori
    FROM detail_stok_keluar d
    JOIN produk p ON p.id_produk = d.id_produk
    JOIN kategori k ON k.id_kategori = p.id_kategori
    WHERE d.id_stok_keluar = :id
");
$stmt->execute(['id' => $id]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT a.*, u.nama AS nama_admin
    FROM approval a
    JOIN users u ON u.id_user = a.id_user_admin
    WHERE a.jenis_transaksi = 'stok_keluar' AND a.id_transaksi = :id
    ORDER BY a.id_approval DESC LIMIT 1
");
$stmt->execute(['id' => $id]);
$approval = $stmt->fetch();

$stok_cukup = true;
foreach ($items as $it) {
    if ($it['stok_sekarang'] < $it['jumlah'] && $transaksi['status'] === 'pending') {
        $stok_cukup = false;
        break;
    }
}

include '../../includes/header.php';
?>

<style>
@media print {
    .sidebar, .topbar, footer, .no-print, .btn, form {
        display: none !important;
    }
    body, .stat-card {
        background: #fff !important;
        box-shadow: none !important;
        border: none !important;
    }
    .print-receipt-header {
        display: block !important;
    }
}
.print-receipt-header {
    display: none;
}
</style>

<div class="print-receipt-header text-center mb-4">
    <h3 class="fw-bold mb-0">SURAT JALAN / PENGELUARAN BARANG (STOK KELUAR)</h3>
    <p class="text-muted mb-1">SISTOK &bull; Sistem Informasi Stok Toko Elektronik</p>
    <div class="small text-muted">No. Transaksi: <strong><?= clean($transaksi['no_transaksi']) ?></strong> | Tanggal: <?= date('d F Y', strtotime($transaksi['tanggal'])) ?></div>
    <hr>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card stat-card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">Daftar Barang yang Dikeluarkan</h5>
                    <span class="badge bg-light text-secondary border"><?= count($items) ?> Macam Item</span>
                </div>

                <?php if (!$stok_cukup && $transaksi['status'] === 'pending'): ?>
                    <div class="alert alert-danger py-2 px-3 small d-flex align-items-center gap-2 mb-3">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>Peringatan: Ada item barang yang jumlah pengeluarannya melebihi sisa stok gudang saat ini.</span>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-center">Stok Gudang</th>
                                <th class="text-center">Jumlah Keluar</th>
                                <th class="text-end">Estimasi Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_qty = 0;
                            $total_nilai = 0;
                            foreach ($items as $item): 
                                $subtotal = $item['jumlah'] * $item['harga_jual'];
                                $total_qty += $item['jumlah'];
                                $total_nilai += $subtotal;
                                $item_kurang = ($item['stok_sekarang'] < $item['jumlah'] && $transaksi['status'] === 'pending');
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= clean($item['nama_produk']) ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-muted border"><?= clean($item['nama_kategori']) ?></span></td>
                                    <td class="text-center <?= $item_kurang ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <?= $item['stok_sekarang'] ?> unit
                                        <?php if ($item_kurang): ?>
                                            <small class="d-block text-danger">(Kurang!)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold text-warning">-<?= $item['jumlah'] ?></td>
                                    <td class="text-end text-dark"><?= rupiah($subtotal) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold border-top">
                                <td colspan="3" class="text-end">Total Pengeluaran:</td>
                                <td class="text-center text-warning fs-6">-<?= $total_qty ?> unit</td>
                                <td class="text-end text-primary fs-6"><?= rupiah($total_nilai) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
<?php tampilkan_bukti_transaksi('keluar', $id, !empty($transaksi['ada_bukti'])); ?>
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
                    <small class="text-muted d-block">Tanggal Transaksi</small>
                    <span class="fw-semibold text-dark"><?= date('d F Y', strtotime($transaksi['tanggal'])) ?></span>
                </div>
                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block">Petugas Pembuat</small>
                    <span class="fw-semibold text-dark"><i class="fa-solid fa-user me-1 text-muted"></i><?= clean($transaksi['nama_petugas']) ?></span>
                </div>
                <div class="mb-3 pb-2 border-bottom">
                    <small class="text-muted d-block">Keterangan / Keperluan</small>
                    <span class="text-dark small"><?= clean($transaksi['keterangan']) ?: '-' ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Status Transaksi</small>
                    <?php if ($transaksi['status'] === 'pending'): ?>
                        <span class="badge-pill warning"><i class="fa-solid fa-hourglass-start"></i> Menunggu Persetujuan Admin</span>
                    <?php elseif ($transaksi['status'] === 'disetujui'): ?>
                        <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                        <?php if ($approval): ?>
                            <small class="text-muted d-block mt-2">Oleh: <?= clean($approval['nama_admin']) ?> (<?= date('d/m/Y H:i', strtotime($approval['tanggal_approval'])) ?>)</small>
                            <?php if ($approval['catatan']): ?><small class="text-muted d-block fst-italic">Catatan: "<?= clean($approval['catatan']) ?>"</small><?php endif; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                        <?php if ($approval): ?>
                            <small class="text-muted d-block mt-2">Alasan: "<?= clean($approval['catatan']) ?>"</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($transaksi['status'] === 'pending'): ?>
                    <hr>
                    <h6 class="fw-bold text-dark mb-2">Tindakan Admin</h6>
                    <form action="approval.php" method="POST">
<?= csrf_field() ?>
                        <input type="hidden" name="id_stok_keluar" value="<?= $transaksi['id_stok_keluar'] ?>">
                        <div class="mb-3">
                            <label class="form-label small">Catatan Approval (Opsional)</label>
                            <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Tulis catatan atau alasan..."></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" name="status" value="disetujui" class="btn btn-success flex-grow-1" <?= !$stok_cukup ? 'disabled title="Stok tidak mencukupi"' : '' ?> onclick="return confirm('Setujui transaksi stok keluar ini? Stok fisik produk akan otomatis berkurang.')">
                                <i class="fa-solid fa-check me-1"></i> Setujui
                            </button>
                            <button type="submit" name="status" value="ditolak" class="btn btn-danger flex-grow-1" onclick="return confirm('Tolak transaksi ini?')">
                                <i class="fa-solid fa-xmark me-1"></i> Tolak
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="mt-4 pt-2 border-top d-flex gap-2">
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark flex-grow-1">
                        <i class="fa-solid fa-print me-1"></i> Cetak Bukti
                    </button>
                    <a href="index.php" class="btn btn-light border flex-grow-1">
                        <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

