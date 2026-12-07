<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$base = '../../';
$page_title = 'Tambah Produk Baru';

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
            <h5 class="fw-bold mb-1 text-dark">Tambah Item Produk Baru</h5>
            <small class="text-muted">Masukkan rincian spesifikasi, harga beli/jual, dan batas minimum stok</small>
        </div>

        <form action="proses.php" method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: Keyboard Mechanical RGB TKL" required autofocus>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="id_kategori" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($daftar_kategori as $k): ?>
                            <option value="<?= $k['id_kategori'] ?>"><?= clean($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Mitra Supplier <span class="text-danger">*</span></label>
                    <select name="id_supplier" class="form-select" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($daftar_supplier as $s): ?>
                            <option value="<?= $s['id_supplier'] ?>"><?= clean($s['nama_supplier']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Foto Produk (Opsional)</label>
                    <input type="file" name="gambar" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                    <small class="text-muted" style="font-size: 0.72rem;">Mendukung format JPG, PNG, WEBP (Maksimal 2MB).</small>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga Beli Modal (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" name="harga_beli" class="form-control" min="0" placeholder="0" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Harga Jual Resmi (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" name="harga_jual" class="form-control" min="0" placeholder="0" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Batas Minimum Stok <span class="text-danger">*</span></label>
                    <input type="number" name="minimum_stok" class="form-control" min="0" value="5" required>
                    <small class="text-muted" style="font-size: 0.72rem;">Sistem akan memicu peringatan jika stok di bawah angka ini.</small>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Stok Awal Fisik <span class="text-danger">*</span></label>
                    <input type="number" name="stok" class="form-control" min="0" value="0" required>
                    <small class="text-muted" style="font-size: 0.72rem;">Stok selanjutnya dapat bertambah melalui modul Stok Masuk.</small>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Produk
                </button>
                <a href="index.php" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
