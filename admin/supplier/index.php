<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Kelola Supplier';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$stmt = $pdo->query("
    SELECT s.*, COUNT(p.id_produk) AS jumlah_produk
    FROM supplier s
    LEFT JOIN produk p ON p.id_supplier = s.id_supplier
    GROUP BY s.id_supplier
    ORDER BY s.id_supplier ASC
");
$daftar_supplier = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Daftar Mitra Supplier</h5>
                <small class="text-muted">Kelola informasi kontak vendor dan pemasok inventaris</small>
            </div>
            <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Supplier</span>
            </button>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelSupplier" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Nama Supplier</th>
                        <th>Kontak Telepon</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Produk Terkait</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_supplier as $s): ?>
                        <tr>
                            <td class="text-muted">#<?= $s['id_supplier'] ?></td>
                            <td class="fw-bold text-dark"><?= clean($s['nama_supplier']) ?></td>
                            <td>
                                <?php if ($s['no_telepon']): ?>
                                    <span class="small text-dark"><i class="fa-solid fa-phone text-muted me-1"></i><?= clean($s['no_telepon']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['email']): ?>
                                    <span class="small text-muted"><i class="fa-solid fa-envelope text-muted me-1"></i><?= clean($s['email']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted" style="max-width: 200px;"><?= clean($s['alamat']) ?: '-' ?></td>
                            <td>
                                <span class="badge-pill info">
                                    <i class="fa-solid fa-box"></i> <?= $s['jumlah_produk'] ?> Produk
                                </span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-light border text-primary btn-edit me-1"
                                    data-id="<?= $s['id_supplier'] ?>"
                                    data-nama="<?= clean($s['nama_supplier']) ?>"
                                    data-alamat="<?= clean($s['alamat']) ?>"
                                    data-telepon="<?= clean($s['no_telepon']) ?>"
                                    data-email="<?= clean($s['email']) ?>"
                                    title="Edit Supplier">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button class="btn btn-sm btn-light border text-danger btn-hapus"
                                    data-id="<?= $s['id_supplier'] ?>"
                                    data-jumlah="<?= $s['jumlah_produk'] ?>"
                                    title="Hapus Supplier">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="proses.php" method="POST">
<?= csrf_field() ?>
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Tambah Mitra Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="mb-3">
                        <label class="form-label">Nama Supplier / PT / CV</label>
                        <input type="text" name="nama_supplier" class="form-control" placeholder="Contoh: PT Sumber Elektronik Jaya" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon / WhatsApp</label>
                        <input type="text" name="no_telepon" class="form-control" placeholder="Contoh: 021-5551234">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="sales@perusahaan.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat kantor / gudang supplier"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="proses.php" method="POST">
<?= csrf_field() ?>
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Edit Data Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_supplier" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Supplier</label>
                        <input type="text" name="nama_supplier" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telepon" id="edit_telepon" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="2"></textarea>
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
    <input type="hidden" name="id_supplier" id="hapus_id">
</form>

<script>
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_nama').value = this.dataset.nama;
            document.getElementById('edit_alamat').value = this.dataset.alamat;
            document.getElementById('edit_telepon').value = this.dataset.telepon;
            document.getElementById('edit_email').value = this.dataset.email;
            new bootstrap.Modal(document.getElementById('modalEdit')).show();
        });
    });

    document.querySelectorAll('.btn-hapus').forEach(btn => {
        btn.addEventListener('click', function () {
            const jumlahProduk = parseInt(this.dataset.jumlah);

            if (jumlahProduk > 0) {
                Swal.fire({
                    icon: 'error',
                    title: 'Tidak Bisa Dihapus',
                    text: 'Supplier ini masih terhubung dengan ' + jumlahProduk + ' produk inventaris.'
                });
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Hapus Supplier?',
                text: 'Data yang dihapus tidak dapat dikembalikan.',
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
        $('#tabelSupplier').DataTable({
            language: {
                search: "Cari supplier:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ supplier",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>
