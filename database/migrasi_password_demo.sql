-- =====================================================
-- MIGRASI: Perbarui hash password akun demo
-- Jalankan SEKALI di Supabase SQL Editor pada database yang SUDAH berjalan
-- (hash lama ternyata untuk kata sandi "password", bukan "password123").
-- Setelah ini kata sandi akun admin, budi, siti = password123
-- LALU GANTI kata sandi admin lewat menu Kelola User sebelum dipakai publik.
-- =====================================================
UPDATE users
SET password = '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu'
WHERE username IN ('admin', 'budi', 'siti');
