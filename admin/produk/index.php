<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Kelola Produk';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$stmt = $pdo->query("
    SELECT " . PRODUK_KOLOM_RINGAN . ", k.nama_kategori, s.nama_supplier
    FROM produk p
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN supplier s ON s.id_supplier = p.id_supplier
    ORDER BY p.id_produk DESC
");
$daftar_produk = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Katalog Produk Inventaris</h5>
                <small class="text-muted">Kelola data item barang, batas minimum stok, dan kode QR</small>
            </div>
            <a href="tambah.php" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Produk</span>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle" id="tabelProduk" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 60px;">Foto</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">QR Code</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_produk as $p): ?>
                        <tr>
                            <td>
                                <?php if ($url_gambar = gambar_produk_url($p)): ?>
                                    <img src="<?= clean($url_gambar) ?>" width="44" height="44" class="rounded border object-fit-cover" loading="lazy">
                                <?php else: ?>
                                    <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width:44px; height:44px;">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= clean($p['nama_produk']) ?></div>
                                <small class="text-muted">ID: #<?= $p['id_produk'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border"><?= clean($p['nama_kategori']) ?></span>
                            </td>
                            <td class="text-muted small"><?= clean($p['nama_supplier']) ?></td>
                            <td class="small text-muted"><?= rupiah($p['harga_beli']) ?></td>
                            <td class="small fw-semibold text-dark"><?= rupiah($p['harga_jual']) ?></td>
                            <td class="text-center">
                                <span class="fw-bold <?= ($p['stok'] <= $p['minimum_stok']) ? 'text-danger' : 'text-dark' ?>">
                                    <?= $p['stok'] ?>
                                </span>
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Min: <?= $p['minimum_stok'] ?></small>
                            </td>
                            <td class="text-center">
                                <a href="<?= clean(url_qr_produk($p['id_produk'], 400)) ?>" target="_blank" title="Buka QR Code">
                                    <img src="<?= clean(url_qr_produk($p['id_produk'], 64)) ?>" width="32" height="32" class="p-1 border rounded bg-white" loading="lazy">
                                </a>
                            </td>
                            <td class="text-center">
                                <?php if ($p['stok'] <= $p['minimum_stok']): ?>
                                    <span class="badge-pill danger"><i class="fa-solid fa-circle-exclamation"></i> Menipis</span>
                                <?php else: ?>
                                    <span class="badge-pill success"><i class="fa-solid fa-check"></i> Normal</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="edit.php?id=<?= $p['id_produk'] ?>" class="btn btn-sm btn-light border text-primary me-1" title="Edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <button class="btn btn-sm btn-light border text-danger btn-hapus" data-id="<?= $p['id_produk'] ?>" title="Hapus">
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

<form id="formHapus" action="hapus.php" method="POST" class="d-none">
<?= csrf_field() ?>
    <input type="hidden" name="id_produk" id="hapus_id">
</form>

<script>
    document.querySelectorAll('.btn-hapus').forEach(btn => {
        btn.addEventListener('click', function () {
            Swal.fire({
                icon: 'warning',
                title: 'Hapus Produk?',
                text: 'Produk yang memiliki riwayat transaksi tidak dapat dihapus.',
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
        $('#tabelProduk').DataTable({
            language: {
                search: "Cari produk:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ produk",
                paginate: { previous: "Prev", next: "Next" }
            }
        });
    });
</script>

<?php include '../../includes/footer.php'; ?>
