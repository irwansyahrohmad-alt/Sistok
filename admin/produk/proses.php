<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$aksi = $_POST['aksi'] ?? '';

/**
 * Fungsi bantu: validasi gambar yang diunggah lalu kembalikan sebagai Data URI
 * (JPEG terkompresi, maks. lebar 600px) untuk disimpan di kolom gambar_data.
 * Tidak menulis file ke disk, sehingga aman di hosting serverless.
 */
function upload_gambar_produk($file)
{
    if (!isset($file['gambar']) || $file['gambar']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($file['gambar']['name'], PATHINFO_EXTENSION));

    if (!in_array($ekstensi, $ekstensi_diizinkan, true)) {
        return null;
    }

    // Batas ukuran 2MB
    if ($file['gambar']['size'] > 2 * 1024 * 1024) {
        return null;
    }

    // Validasi isi file benar-benar gambar (bukan sekadar ekstensi)
    $info = @getimagesize($file['gambar']['tmp_name']);
    $mime_diizinkan = ['image/jpeg', 'image/png', 'image/webp'];
    if ($info === false || !in_array($info['mime'], $mime_diizinkan, true)) {
        return null;
    }

    return kompres_gambar_ke_base64($file['gambar']['tmp_name'], $info['mime']);
}

if ($aksi === 'tambah') {
    $nama         = trim($_POST['nama_produk'] ?? '');
    $id_kategori  = $_POST['id_kategori'] ?? '';
    $id_supplier  = $_POST['id_supplier'] ?? '';
    $harga_beli   = (float)($_POST['harga_beli'] ?? 0);
    $harga_jual   = (float)($_POST['harga_jual'] ?? 0);
    $stok         = (int)($_POST['stok'] ?? 0);
    $minimum_stok = (int)($_POST['minimum_stok'] ?? 5);

    if ($nama === '' || $id_kategori === '' || $id_supplier === '') {
        $_SESSION['flash_error'] = 'Lengkapi semua field wajib.';
        header('Location: tambah.php');
        exit;
    }

    $gambar = upload_gambar_produk($_FILES);

    $stmt = $pdo->prepare("
        INSERT INTO produk (nama_produk, id_kategori, id_supplier, harga_beli, harga_jual, stok, minimum_stok, gambar_data)
        VALUES (:nama, :kategori, :supplier, :beli, :jual, :stok, :minstok, :gambar_data)
    ");
    $stmt->execute([
        'nama'     => $nama,
        'kategori' => $id_kategori,
        'supplier' => $id_supplier,
        'beli'     => $harga_beli,
        'jual'     => $harga_jual,
        'stok'     => $stok,
        'minstok'  => $minimum_stok,
        'gambar_data' => $gambar,
    ]);

    $id_produk_baru = get_last_insert_id($pdo, 'produk_id_produk_seq');

    // QR Code dibuat dinamis dari URL (lihat url_qr_produk()), tidak disimpan sebagai file

    catat_log($pdo, $_SESSION['id_user'], "Menambah produk baru: {$nama}");

    if ($stok <= $minimum_stok) {
        buat_notifikasi($pdo, $_SESSION['id_user'], 'stok_minim', "Stok produk baru \"{$nama}\" berada di bawah batas minimum ({$stok} unit)");
    }

    $_SESSION['flash_success'] = 'Produk baru berhasil ditambahkan.';
    header('Location: index.php');
    exit;
}

elseif ($aksi === 'edit') {
    $id           = (int)($_POST['id_produk'] ?? 0);
    $nama         = trim($_POST['nama_produk'] ?? '');
    $id_kategori  = $_POST['id_kategori'] ?? '';
    $id_supplier  = $_POST['id_supplier'] ?? '';
    $harga_beli   = (float)($_POST['harga_beli'] ?? 0);
    $harga_jual   = (float)($_POST['harga_jual'] ?? 0);
    $stok         = (int)($_POST['stok'] ?? 0);
    $minimum_stok = (int)($_POST['minimum_stok'] ?? 5);

    if ($id <= 0 || $nama === '') {
        $_SESSION['flash_error'] = 'Data tidak lengkap.';
        header('Location: index.php');
        exit;
    }

    $gambar_baru = upload_gambar_produk($_FILES);

    if ($gambar_baru) {
        $stmt = $pdo->prepare("SELECT gambar FROM produk WHERE id_produk = :id");
        $stmt->execute(['id' => $id]);
        $gambar_lama = $stmt->fetch()['gambar'] ?? null;

        if ($gambar_lama && file_exists(__DIR__ . '/../../uploads/produk/' . $gambar_lama)) {
            @unlink(__DIR__ . '/../../uploads/produk/' . $gambar_lama);
        }

        $stmt = $pdo->prepare("
            UPDATE produk
            SET nama_produk = :nama, id_kategori = :kategori, id_supplier = :supplier,
                harga_beli = :beli, harga_jual = :jual, stok = :stok, minimum_stok = :minstok,
                gambar_data = :gambar_data, gambar = NULL, updated_at = CURRENT_TIMESTAMP
            WHERE id_produk = :id
        ");
        $stmt->execute([
            'nama' => $nama, 'kategori' => $id_kategori, 'supplier' => $id_supplier,
            'beli' => $harga_beli, 'jual' => $harga_jual, 'stok' => $stok, 'minstok' => $minimum_stok,
            'gambar_data' => $gambar_baru, 'id' => $id,
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE produk
            SET nama_produk = :nama, id_kategori = :kategori, id_supplier = :supplier,
                harga_beli = :beli, harga_jual = :jual, stok = :stok, minimum_stok = :minstok
            WHERE id_produk = :id
        ");
        $stmt->execute([
            'nama' => $nama, 'kategori' => $id_kategori, 'supplier' => $id_supplier,
            'beli' => $harga_beli, 'jual' => $harga_jual, 'stok' => $stok, 'minstok' => $minimum_stok,
            'id' => $id,
        ]);
    }

    catat_log($pdo, $_SESSION['id_user'], "Mengubah data produk: {$nama}");

    $_SESSION['flash_success'] = 'Produk berhasil diperbarui.';
    header('Location: index.php');
    exit;
}

header('Location: index.php');
exit;
