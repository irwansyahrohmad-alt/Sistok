<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_stok_masuk = (int)($_POST['id_stok_masuk'] ?? 0);
$status        = in_array($_POST['status'] ?? '', ['disetujui', 'ditolak'], true) ? $_POST['status'] : '';
$catatan       = trim($_POST['catatan'] ?? '');

if ($id_stok_masuk <= 0 || empty($status)) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    header('Location: index.php');
    exit;
}

// Cek status saat ini
$stmt = $pdo->prepare("SELECT * FROM stok_masuk WHERE id_stok_masuk = :id");
$stmt->execute(['id' => $id_stok_masuk]);
$sm = $stmt->fetch();

if (!$sm || $sm['status'] !== 'pending') {
    $_SESSION['flash_error'] = 'Transaksi ini sudah pernah diproses sebelumnya.';
    header('Location: detail.php?id=' . $id_stok_masuk);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Update status transaksi
    $stmt = $pdo->prepare("UPDATE stok_masuk SET status = :status WHERE id_stok_masuk = :id");
    $stmt->execute(['status' => $status, 'id' => $id_stok_masuk]);

    // 2. Jika disetujui, tambahkan stok ke masing-masing produk
    if ($status === 'disetujui') {
        $stmt = $pdo->prepare("SELECT id_produk, jumlah FROM detail_stok_masuk WHERE id_stok_masuk = :id");
        $stmt->execute(['id' => $id_stok_masuk]);
        $items = $stmt->fetchAll();

        $update_stok = $pdo->prepare("UPDATE produk SET stok = stok + :jumlah WHERE id_produk = :id");
        foreach ($items as $item) {
            $update_stok->execute([
                'jumlah' => $item['jumlah'],
                'id'     => $item['id_produk']
            ]);
        }
    }

    // 3. Catat di tabel approval
    $stmt = $pdo->prepare("
        INSERT INTO approval (jenis_transaksi, id_transaksi, id_user_admin, status, catatan)
        VALUES ('stok_masuk', :id, :admin, :status, :catatan)
    ");
    $stmt->execute([
        'id'      => $id_stok_masuk,
        'admin'   => $_SESSION['id_user'],
        'status'  => $status,
        'catatan' => $catatan
    ]);

    // 4. Buat notifikasi untuk petugas gudang yang menginput transaksi ini
    $pesan_notif = "Transaksi Stok Masuk {$sm['no_transaksi']} telah " . ($status === 'disetujui' ? 'disetujui' : 'ditolak') . " oleh Admin.";
    buat_notifikasi($pdo, $sm['id_user'], 'approval_pending', $pesan_notif);

    // 5. Catat log aktivitas
    catat_log($pdo, $_SESSION['id_user'], "Memproses approval Stok Masuk {$sm['no_transaksi']}: {$status}");

    $pdo->commit();
    $_SESSION['flash_success'] = "Transaksi {$sm['no_transaksi']} berhasil di-" . $status . ".";
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
}

header('Location: detail.php?id=' . $id_stok_masuk);
exit;

