<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Kelola Kategori';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

// Ambil semua kategori beserta jumlah produk yang memakainya
$stmt = $pdo->query("
    SELECT k.*, COUNT(p.id_produk) AS jumlah_produk
    FROM kategori k
    LEFT JOIN produk p ON p.id_kategori = k.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
");
$daftar_kategori = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Daftar Kategori Produk</h5>
                <small class="text-muted">Kelompokkan produk berdasarkan jenis atau kategori barang</small>
            </div>
            <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Kategori</span>
            </button>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelKategori" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Produk Terkait</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_kategori as $k): ?>
                        <tr>
                            <td class="text-muted">#<?= $k['id_kategori'] ?></td>
                            <td class="fw-bold text-dark"><?= clean($k['nama_kategori']) ?></td>
                            <td>
                                <span class="badge-pill info">
                                    <i class="fa-solid fa-boxes-stacked"></i> <?= $k['jumlah_produk'] ?> Produk
                                </span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-light border text-primary btn-edit me-1"
                                    data-id="<?= $k['id_kategori'] ?>"
                                    data-nama="<?= clean($k['nama_kategori']) ?>"
                                    title="Edit Kategori">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button class="btn btn-sm btn-light border text-danger btn-hapus"
                                    data-id="<?= $k['id_kategori'] ?>"
                                    data-jumlah="<?= $k['jumlah_produk'] ?>"
                                    title="Hapus Kategori">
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
                    <h5 class="modal-title fw-bold text-dark">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Peripheral, Audio, Komponen" required autofocus>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Kategori</button>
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
                    <h5 class="modal-title fw-bold text-dark">Edit Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_kategori" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" id="edit_nama" class="form-control" required>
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
    <input type="hidden" name="id_kategori" id="hapus_id">
</form>

<script>
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_nama').value = this.dataset.nama;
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
                    text: 'Kategori ini masih dipakai oleh ' + jumlahProduk + ' produk. Pindahkan produk ke kategori lain terlebih dahulu.'
                });
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Hapus Kategori?',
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
        $('#tabelKategori').DataTable({
            language: {
                search: "Cari kategori:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ kategori",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>
