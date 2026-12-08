-- =====================================================
-- MIGRASI: Bukti barang pada transaksi stok masuk & stok keluar
-- Jalankan SEKALI di Supabase SQL Editor (aman diulang).
-- Foto bukti disimpan sebagai Data URI di kolom bukti_data.
-- (MySQL: ganti TEXT dengan LONGTEXT dan hapus "IF NOT EXISTS".)
-- =====================================================
ALTER TABLE stok_masuk  ADD COLUMN IF NOT EXISTS bukti_data TEXT DEFAULT NULL;
ALTER TABLE stok_keluar ADD COLUMN IF NOT EXISTS bukti_data TEXT DEFAULT NULL;
