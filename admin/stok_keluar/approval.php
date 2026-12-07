<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_stok_keluar = (int)($_POST['id_stok_keluar'] ?? 0);
$status         = in_array($_POST['status'] ?? '', ['disetujui', 'ditolak'], true) ? $_POST['status'] : '';
$catatan        = trim($_POST['catatan'] ?? '');

if ($id_stok_keluar <= 0 || empty($status)) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM stok_keluar WHERE id_stok_keluar = :id");
$stmt->execute(['id' => $id_stok_keluar]);
$sk = $stmt->fetch();

if (!$sk || $sk['status'] !== 'pending') {
    $_SESSION['flash_error'] = 'Transaksi ini sudah pernah diproses sebelumnya.';
    header('Location: detail.php?id=' . $id_stok_keluar);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Jika disetujui, validasi ketersediaan stok fisik terlebih dahulu
    if ($status === 'disetujui') {
        $stmt = $pdo->prepare("
            SELECT d.id_produk, d.jumlah, p.nama_produk, p.stok, p.minimum_stok
            FROM detail_stok_keluar d
            JOIN produk p ON p.id_produk = d.id_produk
            WHERE d.id_stok_keluar = :id
        ");
        $stmt->execute(['id' => $id_stok_keluar]);
        $items = $stmt->fetchAll();

        foreach ($items as $item) {
            if ($item['stok'] < $item['jumlah']) {
                throw new Exception("Stok untuk produk \"{$item['nama_produk']}\" tidak mencukupi (sisa: {$item['stok']}, diminta: {$item['jumlah']}).");
            }
        }

        // Potong stok
        $update_stok = $pdo->prepare("UPDATE produk SET stok = stok - :jumlah WHERE id_produk = :id");
        foreach ($items as $item) {
            $update_stok->execute([
                'jumlah' => $item['jumlah'],
                'id'     => $item['id_produk']
            ]);

            // Cek jika setelah dipotong stoknya menipis
            $sisa_stok = $item['stok'] - $item['jumlah'];
            if ($sisa_stok <= $item['minimum_stok']) {
                buat_notifikasi($pdo, $_SESSION['id_user'], 'stok_minim', "Peringatan: Stok \"{$item['nama_produk']}\" tersisa {$sisa_stok} unit setelah transaksi {$sk['no_transaksi']}.");
            }
        }
    }

    // 2. Update status transaksi
    $stmt = $pdo->prepare("UPDATE stok_keluar SET status = :status WHERE id_stok_keluar = :id");
    $stmt->execute(['status' => $status, 'id' => $id_stok_keluar]);

    // 3. Catat di tabel approval
    $stmt = $pdo->prepare("
        INSERT INTO approval (jenis_transaksi, id_transaksi, id_user_admin, status, catatan)
        VALUES ('stok_keluar', :id, :admin, :status, :catatan)
    ");
    $stmt->execute([
        'id'      => $id_stok_keluar,
        'admin'   => $_SESSION['id_user'],
        'status'  => $status,
        'catatan' => $catatan
    ]);

    // 4. Buat notifikasi untuk petugas gudang pembuat
    $pesan_notif = "Transaksi Stok Keluar {$sk['no_transaksi']} telah " . ($status === 'disetujui' ? 'disetujui' : 'ditolak') . " oleh Admin.";
    buat_notifikasi($pdo, $sk['id_user'], 'approval_pending', $pesan_notif);

    // 5. Catat log aktivitas
    catat_log($pdo, $_SESSION['id_user'], "Memproses approval Stok Keluar {$sk['no_transaksi']}: {$status}");

    $pdo->commit();
    $_SESSION['flash_success'] = "Transaksi {$sk['no_transaksi']} berhasil di-" . $status . ".";
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = $e->getMessage();
}

header('Location: detail.php?id=' . $id_stok_keluar);
exit;

