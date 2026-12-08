<?php
require_once '../../config/database.php';
require_once '../../config/helpers.php';
cek_role('petugas');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$tanggal    = $_POST['tanggal'] ?? date('Y-m-d');
$keterangan = trim($_POST['keterangan'] ?? '');
$produk_ids = $_POST['produk_id'] ?? [];
$jumlahs    = $_POST['jumlah'] ?? [];

if (empty($produk_ids) || empty($keterangan)) {
    $_SESSION['flash_error'] = 'Lengkapi keterangan dan minimal satu item barang.';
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

    $no_transaksi = generate_no_transaksi($pdo, 'SK', 'stok_keluar');

    // Validasi stok awal
    foreach ($produk_ids as $idx => $pid) {
        $id_produk = (int)$pid;
        $qty = (int)($jumlahs[$idx] ?? 0);

        if ($id_produk > 0 && $qty > 0) {
            $stmt = $pdo->prepare("SELECT stok, nama_produk FROM produk WHERE id_produk = :id");
            $stmt->execute(['id' => $id_produk]);
            $p = $stmt->fetch();
            if ($p && $p['stok'] < $qty) {
                throw new Exception("Jumlah pengeluaran untuk {$p['nama_produk']} melebihi stok yang ada (stok: {$p['stok']}).");
            }
        }
    }

    // Insert header
    $stmt = $pdo->prepare("
        INSERT INTO stok_keluar (no_transaksi, id_user, tanggal, keterangan, status, bukti_data)
        VALUES (:nota, :user, :tanggal, :ket, 'pending', :bukti)
    ");
    $stmt->execute([
        'nota'    => $no_transaksi,
        'user'    => $_SESSION['id_user'],
        'tanggal' => $tanggal,
        'ket'     => $keterangan,
        'bukti'   => $bukti['data']
    ]);

    $id_stok_keluar = get_last_insert_id($pdo, 'stok_keluar_id_stok_keluar_seq');

    // Insert detail items
    $stmt_detail = $pdo->prepare("
        INSERT INTO detail_stok_keluar (id_stok_keluar, id_produk, jumlah)
        VALUES (:id_sk, :id_produk, :jumlah)
    ");

    $count = 0;
    foreach ($produk_ids as $idx => $pid) {
        $id_produk = (int)$pid;
        $qty = (int)($jumlahs[$idx] ?? 0);

        if ($id_produk > 0 && $qty > 0) {
            $stmt_detail->execute([
                'id_sk'     => $id_stok_keluar,
                'id_produk' => $id_produk,
                'jumlah'    => $qty
            ]);
            $count++;
        }
    }

    if ($count === 0) {
        throw new Exception('Barang yang diajukan tidak valid.');
    }

    // Notifikasi untuk Admin
    $stmt_admin = $pdo->query("SELECT id_user FROM users WHERE role = 'admin'");
    foreach ($stmt_admin->fetchAll() as $adm) {
        buat_notifikasi($pdo, $adm['id_user'], 'approval_pending', "Pengajuan Stok Keluar baru {$no_transaksi} dari {$_SESSION['nama']} menunggu persetujuan.");
    }

    catat_log($pdo, $_SESSION['id_user'], "Membuat pengajuan Stok Keluar: {$no_transaksi}");

    $pdo->commit();
    $_SESSION['flash_success'] = "Pengajuan Stok Keluar {$no_transaksi} berhasil diajukan.";
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = 'Gagal menyimpan: ' . $e->getMessage();
    header('Location: tambah.php');
    exit;
}

