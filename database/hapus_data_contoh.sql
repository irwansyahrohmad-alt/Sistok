-- =====================================================
-- Hapus DATA CONTOH (semua transaksi ber-no_transaksi "DEMO-...")
-- Jalankan di Supabase SQL Editor sebelum dipakai sungguhan.
-- Transaksi asli buatan Anda tidak tersentuh.
-- =====================================================
DELETE FROM approval
WHERE (jenis_transaksi = 'stok_masuk'  AND id_transaksi IN (SELECT id_stok_masuk  FROM stok_masuk  WHERE no_transaksi LIKE 'DEMO-%'))
   OR (jenis_transaksi = 'stok_keluar' AND id_transaksi IN (SELECT id_stok_keluar FROM stok_keluar WHERE no_transaksi LIKE 'DEMO-%'));
DELETE FROM stok_masuk  WHERE no_transaksi LIKE 'DEMO-%';
DELETE FROM stok_keluar WHERE no_transaksi LIKE 'DEMO-%';
