<?php
/**
 * scan/qr.php
 * Halaman informasi publik saat QR Code produk dipindai via kamera smartphone
 */
require_once '../config/database.php';
require_once '../config/helpers.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT " . PRODUK_KOLOM_RINGAN . ", k.nama_kategori, s.nama_supplier
    FROM produk p
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN supplier s ON s.id_supplier = p.id_supplier
    WHERE p.id_produk = :id
");
$stmt->execute(['id' => $id]);
$produk = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $produk ? clean($produk['nama_produk']) : 'Produk Tidak Ditemukan' ?> - SISTOK</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .scan-card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
        }
        .scan-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            color: #ffffff;
            padding: 1.75rem 1.5rem;
            text-align: center;
        }
        .info-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="scan-card">
        <div class="scan-header">
            <div class="d-inline-flex p-3 rounded-circle bg-white bg-opacity-10 text-white mb-2 fs-3">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h5 class="fw-bold mb-0">Verifikasi Produk Inventaris</h5>
            <small class="text-white-50">SISTOK &bull; Manajemen Gudang</small>
        </div>

        <div class="p-4">
            <?php if (!$produk): ?>
                <div class="text-center py-4">
                    <i class="fa-solid fa-circle-xmark text-danger fs-1 mb-3"></i>
                    <h5 class="fw-bold text-dark">Data Produk Tidak Ditemukan</h5>
                    <p class="text-muted small">Barcode atau kode QR mungkin sudah kedaluwarsa atau belum terdaftar dalam sistem.</p>
                </div>
            <?php else: ?>
                <?php if ($url_gambar = gambar_produk_url($produk)): ?>
                    <img src="<?= clean($url_gambar) ?>" class="w-100 rounded-3 mb-3 border" style="max-height: 220px; object-fit: cover;">
                <?php endif; ?>

                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="info-pill bg-light text-secondary border">
                        <i class="fa-solid fa-tag"></i> <?= clean($produk['nama_kategori']) ?>
                    </span>
                    <?php if ($produk['stok'] <= $produk['minimum_stok']): ?>
                        <span class="info-pill bg-danger-subtle text-danger">
                            <i class="fa-solid fa-triangle-exclamation"></i> Stok Kritis
                        </span>
                    <?php else: ?>
                        <span class="info-pill bg-success-subtle text-success">
                            <i class="fa-solid fa-check"></i> Stok Aman
                        </span>
                    <?php endif; ?>
                </div>

                <h4 class="fw-bold text-dark mb-3"><?= clean($produk['nama_produk']) ?></h4>

                <div class="bg-light p-3 rounded-3 border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="text-muted small">Sisa Stok Gudang</span>
                        <span class="fw-bold fs-5 <?= ($produk['stok'] <= $produk['minimum_stok']) ? 'text-danger' : 'text-dark' ?>">
                            <?= $produk['stok'] ?> <small class="fw-normal text-muted" style="font-size: 0.8rem;">unit</small>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="text-muted small">Harga Jual Resmi</span>
                        <span class="fw-bold text-primary"><?= rupiah($produk['harga_jual']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Mitra Supplier</span>
                        <span class="fw-semibold text-dark small"><?= clean($produk['nama_supplier']) ?></span>
                    </div>
                </div>

                <div class="text-center text-muted" style="font-size: 0.75rem;">
                    Dipindai secara resmi melalui sistem otentikasi SISTOK
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
