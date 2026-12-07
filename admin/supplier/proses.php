<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama    = trim($_POST['nama_supplier'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $telepon = trim($_POST['no_telepon'] ?? '');
    $email   = trim($_POST['email'] ?? '');

    if ($nama === '') {
        $_SESSION['flash_error'] = 'Nama supplier wajib diisi.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO supplier (nama_supplier, alamat, no_telepon, email)
        VALUES (:nama, :alamat, :telepon, :email)
    ");
    $stmt->execute([
        'nama'    => $nama,
        'alamat'  => $alamat,
        'telepon' => $telepon,
        'email'   => $email,
    ]);

    catat_log($pdo, $_SESSION['id_user'], "Menambah supplier: {$nama}");
    $_SESSION['flash_success'] = 'Supplier berhasil ditambahkan.';
}

elseif ($aksi === 'edit') {
    $id      = $_POST['id_supplier'] ?? '';
    $nama    = trim($_POST['nama_supplier'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $telepon = trim($_POST['no_telepon'] ?? '');
    $email   = trim($_POST['email'] ?? '');

    if ($id === '' || $nama === '') {
        $_SESSION['flash_error'] = 'Data tidak lengkap.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE supplier
        SET nama_supplier = :nama, alamat = :alamat, no_telepon = :telepon, email = :email
        WHERE id_supplier = :id
    ");
    $stmt->execute([
        'nama'    => $nama,
        'alamat'  => $alamat,
        'telepon' => $telepon,
        'email'   => $email,
        'id'      => $id,
    ]);

    catat_log($pdo, $_SESSION['id_user'], "Mengubah data supplier: {$nama}");
    $_SESSION['flash_success'] = 'Supplier berhasil diperbarui.';
}

elseif ($aksi === 'hapus') {
    $id = $_POST['id_supplier'] ?? '';

    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM produk WHERE id_supplier = :id");
    $stmt->execute(['id' => $id]);
    $jumlah = $stmt->fetch()['c'];

    if ($jumlah > 0) {
        $_SESSION['flash_error'] = 'Supplier tidak bisa dihapus karena masih dipakai produk.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT nama_supplier FROM supplier WHERE id_supplier = :id");
    $stmt->execute(['id' => $id]);
    $nama = $stmt->fetch()['nama_supplier'] ?? '';

    $stmt = $pdo->prepare("DELETE FROM supplier WHERE id_supplier = :id");
    $stmt->execute(['id' => $id]);

    catat_log($pdo, $_SESSION['id_user'], "Menghapus supplier: {$nama}");
    $_SESSION['flash_success'] = 'Supplier berhasil dihapus.';
}

header('Location: index.php');
exit;
