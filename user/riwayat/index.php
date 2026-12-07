<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

$base = '../../';
$page_title = 'Riwayat Transaksi Saya';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

// Gabungan riwayat stok masuk & stok keluar dari petugas saat ini
$stmt = $pdo->prepare("
    SELECT 'Stok Masuk' AS tipe, sm.no_transaksi, sm.tanggal, sm.status, sm.created_at,
           s.nama_supplier AS pihak,
           (SELECT SUM(jumlah) FROM detail_stok_masuk d WHERE d.id_stok_masuk = sm.id_stok_masuk) AS total_qty
    FROM stok_masuk sm
    JOIN supplier s ON s.id_supplier = sm.id_supplier
    WHERE sm.id_user = :id1

    UNION ALL

    SELECT 'Stok Keluar' AS tipe, sk.no_transaksi, sk.tanggal, sk.status, sk.created_at,
           sk.keterangan AS pihak,
           (SELECT SUM(jumlah) FROM detail_stok_keluar d WHERE d.id_stok_keluar = sk.id_stok_keluar) AS total_qty
    FROM stok_keluar sk
    WHERE sk.id_user = :id2

    ORDER BY created_at DESC
");
$stmt->execute([
    'id1' => $_SESSION['id_user'],
    'id2' => $_SESSION['id_user']
]);
$riwayat = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Log Riwayat Seluruh Transaksi Anda</h5>
                <small class="text-muted">Daftar mutasi masuk dan keluar yang pernah Anda buat</small>
            </div>
            <div class="d-flex gap-2">
                <a href="../stok_masuk/tambah.php" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> Stok Masuk
                </a>
                <a href="../stok_keluar/tambah.php" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-arrow-up-from-bracket me-1"></i> Stok Keluar
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelRiwayat" style="width:100%">
                <thead>
                    <tr>
                        <th>Tipe Mutasi</th>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Keterangan / Supplier</th>
                        <th class="text-center">Jumlah Barang</th>
                        <th class="text-center">Status Approval</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td>
                                <?php if ($r['tipe'] === 'Stok Masuk'): ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-dolly"></i> Stok Masuk</span>
                                <?php else: ?>
                                    <span class="badge-pill warning"><i class="fa-solid fa-truck-ramp-box"></i> Stok Keluar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold font-monospace text-dark"><?= clean($r['no_transaksi']) ?></span>
                            </td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                            <td class="small text-muted"><?= clean($r['pihak']) ?: '-' ?></td>
                            <td class="text-center fw-bold <?= ($r['tipe'] === 'Stok Masuk') ? 'text-success' : 'text-warning' ?>">
                                <?= ($r['tipe'] === 'Stok Masuk' ? '+' : '-') . ($r['total_qty'] ?? 0) ?> unit
                            </td>
                            <td class="text-center">
                                <?php if ($r['status'] === 'pending'): ?>
                                    <span class="badge-pill warning"><i class="fa-solid fa-hourglass-start"></i> Menunggu Acc</span>
                                <?php elseif ($r['status'] === 'disetujui'): ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                <?php else: ?>
                                    <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php endif; ?>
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
        $('#tabelRiwayat').DataTable({
            order: [[2, 'desc']],
            language: {
                search: "Cari riwayat:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ transaksi",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>

