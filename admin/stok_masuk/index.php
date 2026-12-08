<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Persetujuan Stok Masuk';

$filter_status = $_GET['status'] ?? '';
$where = '';
$params = [];

if (in_array($filter_status, ['pending', 'disetujui', 'ditolak'], true)) {
    $where = "WHERE sm.status = :status";
    $params['status'] = $filter_status;
}

$stmt = $pdo->prepare("
    SELECT " . STOK_MASUK_KOLOM_RINGAN . ", s.nama_supplier, u.nama AS nama_petugas,
           (SELECT COUNT(*) FROM detail_stok_masuk d WHERE d.id_stok_masuk = sm.id_stok_masuk) AS total_item,
           (SELECT SUM(jumlah) FROM detail_stok_masuk d WHERE d.id_stok_masuk = sm.id_stok_masuk) AS total_qty
    FROM stok_masuk sm
    JOIN supplier s ON s.id_supplier = sm.id_supplier
    JOIN users u ON u.id_user = sm.id_user
    {$where}
    ORDER BY sm.id_stok_masuk DESC
");
$stmt->execute($params);
$daftar_masuk = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

include '../../includes/header.php';
?>

<div class="card stat-card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Daftar Transaksi Stok Masuk</h5>
                <small class="text-muted">Review dan beri persetujuan untuk penambahan stok dari supplier</small>
            </div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-sm <?= empty($filter_status) ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
                <a href="index.php?status=pending" class="btn btn-sm <?= $filter_status === 'pending' ? 'btn-warning text-dark fw-bold' : 'btn-light border' ?>">
                    <i class="fa-solid fa-clock"></i> Pending
                </a>
                <a href="index.php?status=disetujui" class="btn btn-sm <?= $filter_status === 'disetujui' ? 'btn-success' : 'btn-light border' ?>">
                    <i class="fa-solid fa-check"></i> Disetujui
                </a>
                <a href="index.php?status=ditolak" class="btn btn-sm <?= $filter_status === 'ditolak' ? 'btn-danger' : 'btn-light border' ?>">
                    <i class="fa-solid fa-xmark"></i> Ditolak
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelStokMasuk" style="width:100%">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Petugas Input</th>
                        <th class="text-center">Total Item</th>
                        <th class="text-center">Total Qty</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_masuk as $row): ?>
                        <tr>
                            <td>
                                <span class="fw-bold text-dark font-monospace"><?= clean($row['no_transaksi']) ?></span>
                            </td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= clean($row['nama_supplier']) ?></div>
                            </td>
                            <td class="small text-muted">
                                <i class="fa-solid fa-user-circle me-1"></i><?= clean($row['nama_petugas']) ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= $row['total_item'] ?> Item</span>
                            </td>
                            <td class="text-center fw-bold text-success">+<?= $row['total_qty'] ?? 0 ?> unit</td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'pending'): ?>
                                    <span class="badge-pill warning"><i class="fa-solid fa-hourglass-start"></i> Pending</span>
                                <?php elseif ($row['status'] === 'disetujui'): ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                <?php else: ?>
                                    <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="detail.php?id=<?= $row['id_stok_masuk'] ?>" class="btn btn-sm btn-light border text-primary">
                                    <i class="fa-solid fa-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        $('#tabelStokMasuk').DataTable({
            order: [[0, 'desc']],
            language: {
                search: "Cari transaksi:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ transaksi",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>

