<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Edit Produk';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT " . PRODUK_KOLOM_RINGAN . " FROM produk p WHERE p.id_produk = :id");
$stmt->execute(['id' => $id]);
$produk = $stmt->fetch();

if (!$produk) {
    $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$daftar_kategori = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$daftar_supplier = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="mb-4">
            <h5 class="fw-bold mb-1 text-dark">Edit Produk: <?= clean($produk['nama_produk']) ?></h5>
            <small class="text-muted">Perbarui data informasi harga, kategori, supplier, atau gambar produk</small>
        </div>

        <form action="proses.php" method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id_produk" value="<?= $produk['id_produk'] ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" name="nama_produk" class="form-control" value="<?= clean($produk['nama_produk']) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="id_kategori" class="form-select" required>
                        <?php foreach ($daftar_kategori as $k): ?>
                            <option value="<?= $k['id_kategori'] ?>" <?= $k['id_kategori'] == $produk['id_kategori'] ? 'selected' : '' ?>>
                                <?= clean($k['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Mitra Supplier <span class="text-danger">*</span></label>
                    <select name="id_supplier" class="form-select" required>
                        <?php foreach ($daftar_supplier as $s): ?>
                            <option value="<?= $s['id_supplier'] ?>" <?= $s['id_supplier'] == $produk['id_supplier'] ? 'selected' : '' ?>>
                                <?= clean($s['nama_supplier']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Ganti Foto Produk</label>
                    <input type="file" name="gambar" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <?php if ($url_gambar = gambar_produk_url($produk)): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= clean($url_gambar) ?>" width="44" height="44" class="rounded border object-fit-cover">
                            <small class="text-muted">Foto aktif saat ini. Biarkan kosong jika tidak ingin mengubah.</small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga Beli Modal (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" name="harga_beli" class="form-control" min="0" value="<?= $produk['harga_beli'] ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga Jual Resmi (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" name="harga_jual" class="form-control" min="0" value="<?= $produk['harga_jual'] ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Batas Minimum Stok <span class="text-danger">*</span></label>
                    <input type="number" name="minimum_stok" class="form-control" min="0" value="<?= $produk['minimum_stok'] ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Koreksi Stok Fisik</label>
                    <input type="number" name="stok" class="form-control" min="0" value="<?= $produk['stok'] ?>" required>
                    <small class="text-muted" style="font-size: 0.72rem;">Perubahan stok normal disarankan dicatat melalui mutasi Stok Masuk/Keluar.</small>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
                </button>
                <a href="index.php" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
