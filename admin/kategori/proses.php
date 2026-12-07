<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        $_SESSION['flash_error'] = 'Nama kategori wajib diisi.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (:nama)");
    $stmt->execute(['nama' => $nama]);

    catat_log($pdo, $_SESSION['id_user'], "Menambah kategori: {$nama}");
    $_SESSION['flash_success'] = 'Kategori berhasil ditambahkan.';
}

elseif ($aksi === 'edit') {
    $id   = $_POST['id_kategori'] ?? '';
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($id === '' || $nama === '') {
        $_SESSION['flash_error'] = 'Data tidak lengkap.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = :nama WHERE id_kategori = :id");
    $stmt->execute(['nama' => $nama, 'id' => $id]);

    catat_log($pdo, $_SESSION['id_user'], "Mengubah kategori menjadi: {$nama}");
    $_SESSION['flash_success'] = 'Kategori berhasil diperbarui.';
}

elseif ($aksi === 'hapus') {
    $id = $_POST['id_kategori'] ?? '';

    // Cek dulu apakah kategori masih dipakai produk (mencegah error FK constraint)
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM produk WHERE id_kategori = :id");
    $stmt->execute(['id' => $id]);
    $jumlah = $stmt->fetch()['c'];

    if ($jumlah > 0) {
        $_SESSION['flash_error'] = 'Kategori tidak bisa dihapus karena masih dipakai produk.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT nama_kategori FROM kategori WHERE id_kategori = :id");
    $stmt->execute(['id' => $id]);
    $nama = $stmt->fetch()['nama_kategori'] ?? '';

    $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = :id");
    $stmt->execute(['id' => $id]);

    catat_log($pdo, $_SESSION['id_user'], "Menghapus kategori: {$nama}");
    $_SESSION['flash_success'] = 'Kategori berhasil dihapus.';
}

header('Location: index.php');
exit;
