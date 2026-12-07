<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = in_array($_POST['role'] ?? '', ['admin', 'petugas'], true) ? $_POST['role'] : 'petugas';

    if ($nama === '' || $username === '' || $password === '') {
        $_SESSION['flash_error'] = 'Lengkapi semua kolom formulir.';
        header('Location: index.php');
        exit;
    }

    // Cek username unik
    $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    if ($stmt->fetch()) {
        $_SESSION['flash_error'] = 'Username sudah dipakai oleh pengguna lain.';
        header('Location: index.php');
        exit;
    }

    $hash_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (nama, username, password, role, status)
        VALUES (:nama, :username, :password, :role, 'aktif')
    ");
    $stmt->execute([
        'nama'     => $nama,
        'username' => $username,
        'password' => $hash_password,
        'role'     => $role,
    ]);

    catat_log($pdo, $_SESSION['id_user'], "Menambah user baru: {$username} ({$role})");
    $_SESSION['flash_success'] = 'Pengguna baru berhasil ditambahkan.';
    header('Location: index.php');
    exit;
}

elseif ($aksi === 'edit') {
    $id_user  = (int)($_POST['id_user'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = in_array($_POST['role'] ?? '', ['admin', 'petugas'], true) ? $_POST['role'] : 'petugas';
    $status   = in_array($_POST['status'] ?? '', ['aktif', 'nonaktif'], true) ? $_POST['status'] : 'aktif';

    if ($id_user <= 0 || $nama === '' || $username === '') {
        $_SESSION['flash_error'] = 'Data tidak lengkap.';
        header('Location: index.php');
        exit;
    }

    // Cek username bentrok
    $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username = :username AND id_user != :id");
    $stmt->execute(['username' => $username, 'id' => $id_user]);
    if ($stmt->fetch()) {
        $_SESSION['flash_error'] = 'Username sudah dipakai oleh akun lain.';
        header('Location: index.php');
        exit;
    }

    if (!empty($password)) {
        $hash_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            UPDATE users
            SET nama = :nama, username = :username, password = :pass, role = :role, status = :status
            WHERE id_user = :id
        ");
        $stmt->execute([
            'nama'     => $nama,
            'username' => $username,
            'pass'     => $hash_password,
            'role'     => $role,
            'status'   => $status,
            'id'       => $id_user,
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE users
            SET nama = :nama, username = :username, role = :role, status = :status
            WHERE id_user = :id
        ");
        $stmt->execute([
            'nama'     => $nama,
            'username' => $username,
            'role'     => $role,
            'status'   => $status,
            'id'       => $id_user,
        ]);
    }

    catat_log($pdo, $_SESSION['id_user'], "Memperbarui user: {$username}");
    $_SESSION['flash_success'] = 'Data pengguna berhasil diperbarui.';
    header('Location: index.php');
    exit;
}

elseif ($aksi === 'hapus') {
    $id_user = (int)($_POST['id_user'] ?? 0);

    // Mencegah menghapus akun sendiri
    if ($id_user === (int)$_SESSION['id_user']) {
        $_SESSION['flash_error'] = 'Anda tidak dapat menghapus akun Anda sendiri.';
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT username FROM users WHERE id_user = :id");
    $stmt->execute(['id' => $id_user]);
    $username = $stmt->fetch()['username'] ?? '';

    $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = :id");
    $stmt->execute(['id' => $id_user]);

    catat_log($pdo, $_SESSION['id_user'], "Menghapus akun user: {$username}");
    $_SESSION['flash_success'] = 'Pengguna berhasil dihapus.';
    header('Location: index.php');
    exit;
}

header('Location: index.php');
exit;

