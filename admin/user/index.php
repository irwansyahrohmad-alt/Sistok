<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Kelola Pengguna';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$stmt = $pdo->query("SELECT * FROM users ORDER BY id_user ASC");
$daftar_users = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Daftar Pengguna Sistem</h5>
                <small class="text-muted">Kelola akun administrator dan petugas gudang</small>
            </div>
            <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fa-solid fa-user-plus"></i>
                <span>Tambah Pengguna</span>
            </button>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelUsers" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role Akses</th>
                        <th class="text-center">Status Akun</th>
                        <th>Terdaftar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_users as $u): ?>
                        <tr>
                            <td class="text-muted">#<?= $u['id_user'] ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= clean($u['nama']) ?></div>
                            </td>
                            <td><code><?= clean($u['username']) ?></code></td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge-pill info"><i class="fa-solid fa-shield-halved"></i> Administrator</span>
                                <?php else: ?>
                                    <span class="badge-pill secondary"><i class="fa-solid fa-user-tag"></i> Petugas Gudang</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($u['status'] === 'aktif'): ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-circle-check"></i> Aktif</span>
                                <?php else: ?>
                                    <span class="badge-pill danger"><i class="fa-solid fa-circle-xmark"></i> Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-light border text-primary btn-edit me-1"
                                    data-id="<?= $u['id_user'] ?>"
                                    data-nama="<?= clean($u['nama']) ?>"
                                    data-username="<?= clean($u['username']) ?>"
                                    data-role="<?= $u['role'] ?>"
                                    data-status="<?= $u['status'] ?>"
                                    title="Edit Pengguna">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                                    <button class="btn btn-sm btn-light border text-danger btn-hapus"
                                        data-id="<?= $u['id_user'] ?>"
                                        title="Hapus Pengguna">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH USER -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="proses.php" method="POST">
<?= csrf_field() ?>
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Contoh: Ahmad Fauzi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="fauzi123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role Akses</label>
                        <select name="role" class="form-select" required>
                            <option value="petugas">Petugas Gudang (Input Transaksi)</option>
                            <option value="admin">Administrator (Akses Penuh & Approval)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT USER -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="proses.php" method="POST">
<?= csrf_field() ?>
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Edit Data Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_user" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ganti Password (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control" placeholder="Biarkan kosong jika tetap">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role Akses</label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="petugas">Petugas Gudang</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status Akun</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form id="formHapus" action="proses.php" method="POST" class="d-none">
<?= csrf_field() ?>
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_user" id="hapus_id">
</form>

<script>
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_nama').value = this.dataset.nama;
            document.getElementById('edit_username').value = this.dataset.username;
            document.getElementById('edit_role').value = this.dataset.role;
            document.getElementById('edit_status').value = this.dataset.status;
            new bootstrap.Modal(document.getElementById('modalEdit')).show();
        });
    });

    document.querySelectorAll('.btn-hapus').forEach(btn => {
        btn.addEventListener('click', function () {
            Swal.fire({
                icon: 'warning',
                title: 'Hapus Pengguna?',
                text: 'Akun yang dihapus tidak akan dapat mengakses sistem kembali.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('hapus_id').value = this.dataset.id;
                    document.getElementById('formHapus').submit();
                }
            });
        });
    });

    $(document).ready(function () {
        $('#tabelUsers').DataTable({
            language: {
                search: "Cari pengguna:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ user",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>

