-- =====================================================
-- MIGRASI: Tambah Kolom gambar_data ke Tabel produk
-- Eksekusi di Supabase SQL Editor
-- =====================================================

ALTER TABLE produk ADD COLUMN IF NOT EXISTS gambar_data TEXT DEFAULT NULL;

