<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

$base = '../../';
$page_title = 'Stok Masuk Saya';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$stmt = $pdo->prepare("
    SELECT " . STOK_MASUK_KOLOM_RINGAN . ", s.nama_supplier,
           (SELECT COUNT(*) FROM detail_stok_masuk d WHERE d.id_stok_masuk = sm.id_stok_masuk) AS total_item,
           (SELECT SUM(jumlah) FROM detail_stok_masuk d WHERE d.id_stok_masuk = sm.id_stok_masuk) AS total_qty
    FROM stok_masuk sm
    JOIN supplier s ON s.id_supplier = sm.id_supplier
    WHERE sm.id_user = :id
    ORDER BY sm.id_stok_masuk DESC
");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_masuk = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Daftar Pengajuan Stok Masuk</h5>
                <small class="text-muted">Riwayat barang masuk dari supplier yang Anda catat</small>
            </div>
            <a href="tambah.php" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Input Stok Masuk Baru</span>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelStokMasukUser" style="width:100%">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th class="text-center">Total Item</th>
                        <th class="text-center">Total Qty</th>
                        <th class="text-center">Status Approval</th>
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
                            <td class="fw-semibold text-dark"><?= clean($row['nama_supplier']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-muted border"><?= $row['total_item'] ?> Item</span>
                            </td>
                            <td class="text-center fw-bold text-success">+<?= $row['total_qty'] ?? 0 ?> unit</td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'pending'): ?>
                                    <span class="badge-pill warning"><i class="fa-solid fa-hourglass-start"></i> Menunggu Acc</span>
                                <?php elseif ($row['status'] === 'disetujui'): ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                <?php else: ?>
                                    <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="detail.php?id=<?= $row['id_stok_masuk'] ?>" class="btn btn-sm btn-light border text-primary">
                                    <i class="fa-solid fa-eye me-1"></i> Rincian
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
        $('#tabelStokMasukUser').DataTable({
            order: [[0, 'desc']],
            language: {
                search: "Cari riwayat:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>

