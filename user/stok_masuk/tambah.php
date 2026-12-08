<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

$base = '../../';
$page_title = 'Input Stok Masuk';

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE id_user = :id AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['id' => $_SESSION['id_user']]);
$daftar_notif = $stmt->fetchAll();
$jumlah_notif = count($daftar_notif);

$daftar_supplier = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();
$daftar_produk   = $pdo->query("SELECT id_produk, nama_produk, stok, id_supplier FROM produk ORDER BY nama_produk ASC")->fetchAll();

include '../../includes/header.php';
?>

<div class="card stat-card">
    <div class="card-body">
        <div class="mb-4">
            <h5 class="fw-bold mb-1 text-dark">Formulir Penerimaan Barang Masuk</h5>
            <small class="text-muted">Catat barang inventaris baru yang tiba dari supplier</small>
        </div>

        <form action="proses.php" method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Mitra Supplier <span class="text-danger">*</span></label>
                    <select name="id_supplier" id="selectSupplier" class="form-select" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($daftar_supplier as $s): ?>
                            <option value="<?= $s['id_supplier'] ?>"><?= clean($s['nama_supplier']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tanggal Penerimaan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <div class="border rounded-3 p-3 bg-light mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">Daftar Item Barang Masuk</h6>
                    <button type="button" class="btn btn-sm btn-primary" id="btnTambahBaris">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Item
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered bg-white align-middle" id="tabelItem">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th style="width: 200px;">Jumlah Masuk (Unit)</th>
                                <th style="width: 80px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="barisItemContainer">
                            <tr>
                                <td>
                                    <select name="produk_id[]" class="form-select select-produk" required>
                                        <option value="">-- Pilih Produk --</option>
                                        <?php foreach ($daftar_produk as $p): ?>
                                            <option value="<?= $p['id_produk'] ?>" data-supplier="<?= $p['id_supplier'] ?>">
                                                <?= clean($p['nama_produk']) ?> (Sisa Stok: <?= $p['stok'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="jumlah[]" class="form-control" min="1" value="1" required>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-baris" disabled>
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Bukti Barang (Foto) <span class="text-danger">*</span></label>
                <input type="file" name="bukti" id="inputBukti" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                <div class="form-text">Lampirkan foto barang, nota, atau surat jalan agar Admin dapat memeriksa sebelum menyetujui. Format JPG, PNG, atau WEBP.</div>
                <img id="previewBukti" class="mt-2 rounded border d-none" style="max-height:180px;" alt="Pratinjau bukti">
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fa-solid fa-paper-plane me-1"></i> Kirim untuk Disetujui Admin
                </button>
                <a href="index.php" class="btn btn-light border">Batal</a>
            </div>
        </form>
<script src="<?= $base ?>assets/bukti_upload.js"></script>
    </div>
</div>

<template id="templateBaris">
    <tr>
        <td>
            <select name="produk_id[]" class="form-select select-produk" required>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($daftar_produk as $p): ?>
                    <option value="<?= $p['id_produk'] ?>" data-supplier="<?= $p['id_supplier'] ?>">
                        <?= clean($p['nama_produk']) ?> (Sisa Stok: <?= $p['stok'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" name="jumlah[]" class="form-control" min="1" value="1" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-baris">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<script>
    const container = document.getElementById('barisItemContainer');
    const template = document.getElementById('templateBaris');
    const btnTambah = document.getElementById('btnTambahBaris');

    btnTambah.addEventListener('click', () => {
        const clone = template.content.cloneNode(true);
        container.appendChild(clone);
        updateHapusButtons();
    });

    container.addEventListener('click', (e) => {
        if (e.target.closest('.btn-hapus-baris')) {
            const row = e.target.closest('tr');
            if (container.querySelectorAll('tr').length > 1) {
                row.remove();
                updateHapusButtons();
            }
        }
    });

    function updateHapusButtons() {
        const rows = container.querySelectorAll('tr');
        rows.forEach((r, idx) => {
            const btn = r.querySelector('.btn-hapus-baris');
            if (btn) {
                btn.disabled = (rows.length === 1);
            }
        });
    }
</script>

<?php include '../../includes/footer.php'; ?>

