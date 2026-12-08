<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id_supplier = (int)($_POST['id_supplier'] ?? 0);
$tanggal     = $_POST['tanggal'] ?? date('Y-m-d');
$produk_ids  = $_POST['produk_id'] ?? [];
$jumlahs     = $_POST['jumlah'] ?? [];

if ($id_supplier <= 0 || empty($produk_ids)) {
    $_SESSION['flash_error'] = 'Lengkapi data supplier dan minimal satu item barang.';
    header('Location: tambah.php');
    exit;
}

$bukti = ambil_bukti_upload('bukti');
if ($bukti['error']) {
    $_SESSION['flash_error'] = $bukti['error'];
    header('Location: tambah.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $no_transaksi = generate_no_transaksi($pdo, 'SM', 'stok_masuk');

    // Insert header
    $stmt = $pdo->prepare("
        INSERT INTO stok_masuk (no_transaksi, id_supplier, id_user, tanggal, status, bukti_data)
        VALUES (:nota, :supplier, :user, :tanggal, 'pending', :bukti)
    ");
    $stmt->execute([
        'nota'     => $no_transaksi,
        'supplier' => $id_supplier,
        'user'     => $_SESSION['id_user'],
        'tanggal'  => $tanggal,
        'bukti'    => $bukti['data']
    ]);

    $id_stok_masuk = get_last_insert_id($pdo, 'stok_masuk_id_stok_masuk_seq');

    // Insert detail items
    $stmt_detail = $pdo->prepare("
        INSERT INTO detail_stok_masuk (id_stok_masuk, id_produk, jumlah)
        VALUES (:id_sm, :id_produk, :jumlah)
    ");

    $total_item_count = 0;
    foreach ($produk_ids as $idx => $pid) {
        $id_produk = (int)$pid;
        $qty = (int)($jumlahs[$idx] ?? 0);

        if ($id_produk > 0 && $qty > 0) {
            $stmt_detail->execute([
                'id_sm'     => $id_stok_masuk,
                'id_produk' => $id_produk,
                'jumlah'    => $qty
            ]);
            $total_item_count++;
        }
    }

    if ($total_item_count === 0) {
        throw new Exception('Jumlah barang tidak boleh kosong.');
    }

    // Buat notifikasi untuk semua admin
    $stmt_admin = $pdo->query("SELECT id_user FROM users WHERE role = 'admin'");
    $admins = $stmt_admin->fetchAll();
    foreach ($admins as $adm) {
        buat_notifikasi($pdo, $adm['id_user'], 'approval_pending', "Pengajuan Stok Masuk baru {$no_transaksi} dari {$_SESSION['nama']} menunggu persetujuan.");
    }

    catat_log($pdo, $_SESSION['id_user'], "Membuat pengajuan Stok Masuk: {$no_transaksi}");

    $pdo->commit();
    $_SESSION['flash_success'] = "Pengajuan Stok Masuk {$no_transaksi} berhasil dikirim dan menunggu persetujuan Admin.";
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
    header('Location: tambah.php');
    exit;
}

