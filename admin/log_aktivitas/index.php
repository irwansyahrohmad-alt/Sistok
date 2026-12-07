<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Log Aktivitas Pengguna';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$stmt = $pdo->query("
    SELECT l.*, u.nama, u.username, u.role
    FROM log_aktivitas l
    JOIN users u ON u.id_user = l.id_user
    ORDER BY l.id_log DESC
    LIMIT 200
");
$daftar_log = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Audit Trail & Log Aktivitas</h5>
                <small class="text-muted">Pencatatan riwayat setiap aksi dan transaksi pengguna dalam sistem</small>
            </div>
            <span class="badge bg-light text-muted border px-3 py-2">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> 200 Catatan Terakhir
            </span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelLog" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Waktu Kejadian</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_log as $log): ?>
                        <tr>
                            <td class="text-muted">#<?= $log['id_log'] ?></td>
                            <td class="small text-nowrap">
                                <span class="fw-semibold text-dark"><?= date('d M Y', strtotime($log['tanggal'])) ?></span>
                                <span class="text-muted ms-1"><?= $log['jam'] ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= clean($log['nama']) ?></div>
                                <small class="text-muted">@<?= clean($log['username']) ?></small>
                            </td>
                            <td>
                                <span class="text-dark"><?= clean($log['aktivitas']) ?></span>
                            </td>
                            <td>
                                <?php if ($log['role'] === 'admin'): ?>
                                    <span class="badge-pill info">Admin</span>
                                <?php else: ?>
                                    <span class="badge-pill secondary">Petugas</span>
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
        $('#tabelLog').DataTable({
            order: [[0, 'desc']],
            language: {
                search: "Cari riwayat log:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ log aktivitas",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>

