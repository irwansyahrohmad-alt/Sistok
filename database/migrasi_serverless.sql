-- =====================================================
-- MIGRASI: Persiapan hosting serverless (mis. Vercel) + keamanan Supabase
-- Jalankan SEKALI di Supabase SQL Editor (aman diulang).
-- =====================================================

-- 1) Tabel sesi login (dipakai bila SESSION_DRIVER=database)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    data TEXT NOT NULL,
    last_activity BIGINT NOT NULL
);

-- 2) Kolom gambar di database (jika belum ada)
ALTER TABLE produk ADD COLUMN IF NOT EXISTS gambar_data TEXT DEFAULT NULL;

-- 3) Aktifkan Row Level Security di semua tabel aplikasi.
--    Tabel di schema "public" Supabase otomatis bisa diakses lewat Data API
--    (REST) dengan anon key. Tanpa RLS, siapa pun yang punya anon key bisa
--    membaca/mengubah tabel users (termasuk hash password).
--    Aplikasi PHP ini tetap berjalan normal karena terhubung langsung sebagai
--    role "postgres" yang melewati RLS. Tidak ada policy = Data API ditutup.
ALTER TABLE users              ENABLE ROW LEVEL SECURITY;
ALTER TABLE kategori           ENABLE ROW LEVEL SECURITY;
ALTER TABLE supplier           ENABLE ROW LEVEL SECURITY;
ALTER TABLE produk             ENABLE ROW LEVEL SECURITY;
ALTER TABLE stok_masuk         ENABLE ROW LEVEL SECURITY;
ALTER TABLE detail_stok_masuk  ENABLE ROW LEVEL SECURITY;
ALTER TABLE stok_keluar        ENABLE ROW LEVEL SECURITY;
ALTER TABLE detail_stok_keluar ENABLE ROW LEVEL SECURITY;
ALTER TABLE approval           ENABLE ROW LEVEL SECURITY;
ALTER TABLE notifikasi         ENABLE ROW LEVEL SECURITY;
ALTER TABLE log_aktivitas      ENABLE ROW LEVEL SECURITY;
ALTER TABLE sessions           ENABLE ROW LEVEL SECURITY;
