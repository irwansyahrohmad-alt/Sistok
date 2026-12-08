-- =====================================================
-- DATABASE SCHEMA UNTUK SUPABASE (POSTGRESQL)
-- Project: SISTOK (Sistem Informasi Stok Toko Elektronik)
-- =====================================================
-- Jalankan seluruh script SQL ini di:
-- Dashboard Supabase -> SQL Editor -> New Query -> Run
-- (Pastikan TIDAK ADA teks yang terblok/terseleksi agar seluruh script berjalan)
-- =====================================================

-- 0. HAPUS TABEL LAMA JIKA SUDAH ADA (Mencegah struktur bentrok)
DROP TABLE IF EXISTS approval CASCADE;
DROP TABLE IF EXISTS detail_stok_keluar CASCADE;
DROP TABLE IF EXISTS stok_keluar CASCADE;
DROP TABLE IF EXISTS detail_stok_masuk CASCADE;
DROP TABLE IF EXISTS stok_masuk CASCADE;
DROP TABLE IF EXISTS produk CASCADE;
DROP TABLE IF EXISTS supplier CASCADE;
DROP TABLE IF EXISTS kategori CASCADE;
DROP TABLE IF EXISTS log_aktivitas CASCADE;
DROP TABLE IF EXISTS notifikasi CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- 1. TABEL: users
CREATE TABLE users (
    id_user SERIAL PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'petugas' CHECK (role IN ('admin', 'petugas')),
    foto_profil VARCHAR(255) DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'nonaktif')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. TABEL: kategori
CREATE TABLE kategori (
    id_kategori SERIAL PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. TABEL: supplier
CREATE TABLE supplier (
    id_supplier SERIAL PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat TEXT,
    no_telepon VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. TABEL: produk
CREATE TABLE produk (
    id_produk SERIAL PRIMARY KEY,
    nama_produk VARCHAR(150) NOT NULL,
    id_kategori INT NOT NULL REFERENCES kategori(id_kategori) ON DELETE RESTRICT ON UPDATE CASCADE,
    id_supplier INT NOT NULL REFERENCES supplier(id_supplier) ON DELETE RESTRICT ON UPDATE CASCADE,
    harga_beli NUMERIC(15,2) NOT NULL DEFAULT 0,
    harga_jual NUMERIC(15,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    minimum_stok INT NOT NULL DEFAULT 5,
    gambar VARCHAR(255) DEFAULT NULL,
    qrcode VARCHAR(255) DEFAULT NULL,
    gambar_data TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. TABEL: stok_masuk (header transaksi)
CREATE TABLE stok_masuk (
    id_stok_masuk SERIAL PRIMARY KEY,
    no_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_supplier INT NOT NULL REFERENCES supplier(id_supplier) ON DELETE RESTRICT ON UPDATE CASCADE,
    id_user INT NOT NULL REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
    tanggal DATE NOT NULL DEFAULT CURRENT_DATE,
    file_faktur VARCHAR(255) DEFAULT NULL,
    bukti_data TEXT DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'disetujui', 'ditolak')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. TABEL: detail_stok_masuk (item barang)
CREATE TABLE detail_stok_masuk (
    id_detail_sm SERIAL PRIMARY KEY,
    id_stok_masuk INT NOT NULL REFERENCES stok_masuk(id_stok_masuk) ON DELETE CASCADE ON UPDATE CASCADE,
    id_produk INT NOT NULL REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE,
    jumlah INT NOT NULL CHECK (jumlah > 0)
);

-- 7. TABEL: stok_keluar (header transaksi)
CREATE TABLE stok_keluar (
    id_stok_keluar SERIAL PRIMARY KEY,
    no_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_user INT NOT NULL REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
    tanggal DATE NOT NULL DEFAULT CURRENT_DATE,
    keterangan TEXT,
    bukti_data TEXT DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'disetujui', 'ditolak')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 8. TABEL: detail_stok_keluar (item barang)
CREATE TABLE detail_stok_keluar (
    id_detail_sk SERIAL PRIMARY KEY,
    id_stok_keluar INT NOT NULL REFERENCES stok_keluar(id_stok_keluar) ON DELETE CASCADE ON UPDATE CASCADE,
    id_produk INT NOT NULL REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE,
    jumlah INT NOT NULL CHECK (jumlah > 0)
);

-- 9. TABEL: approval (riwayat persetujuan)
CREATE TABLE approval (
    id_approval SERIAL PRIMARY KEY,
    jenis_transaksi VARCHAR(20) NOT NULL CHECK (jenis_transaksi IN ('stok_masuk', 'stok_keluar')),
    id_transaksi INT NOT NULL,
    id_user_admin INT NOT NULL REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
    status VARCHAR(20) NOT NULL CHECK (status IN ('disetujui', 'ditolak')),
    catatan TEXT,
    tanggal_approval TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 10. TABEL: notifikasi
CREATE TABLE notifikasi (
    id_notifikasi SERIAL PRIMARY KEY,
    id_user INT NOT NULL REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    jenis VARCHAR(50) NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    is_read SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 11. TABEL: log_aktivitas
CREATE TABLE log_aktivitas (
    id_log SERIAL PRIMARY KEY,
    id_user INT NOT NULL REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    aktivitas VARCHAR(255) NOT NULL,
    tanggal DATE NOT NULL DEFAULT CURRENT_DATE,
    jam TIME NOT NULL DEFAULT CURRENT_TIME
);

-- =====================================================
-- DATA DUMMY AWAL (SEED DATA)
-- Password untuk admin, budi, siti: "password123"
-- =====================================================

-- Akun Pengguna
INSERT INTO users (nama, username, password, role, status) VALUES
('Administrator', 'admin', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'admin', 'aktif'),
('Budi Santoso', 'budi', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'petugas', 'aktif'),
('Siti Aminah', 'siti', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'petugas', 'aktif');

-- Kategori
INSERT INTO kategori (nama_kategori) VALUES
('Peripheral'),
('Storage'),
('Audio'),
('Display'),
('Networking');

-- Supplier
INSERT INTO supplier (nama_supplier, alamat, no_telepon, email) VALUES
('PT Sumber Elektronik Jaya', 'Jl. Mangga Dua No. 12, Jakarta', '021-5551234', 'sales@sumberelektronik.co.id'),
('CV Komputer Sejahtera', 'Jl. Diponegoro No. 45, Surabaya', '031-5559876', 'info@komputersejahtera.com'),
('PT Digital Nusantara', 'Jl. Asia Afrika No. 8, Bandung', '022-5552468', 'cs@digitalnusantara.id');

-- Produk
INSERT INTO produk (nama_produk, id_kategori, id_supplier, harga_beli, harga_jual, stok, minimum_stok) VALUES
('Keyboard Mechanical RGB', 1, 1, 250000, 350000, 25, 10),
('Mouse Wireless Gaming', 1, 1, 120000, 180000, 8, 10),
('Headset Gaming Surround', 3, 2, 300000, 450000, 15, 5),
('Monitor LED 24 Inch', 4, 3, 1500000, 1950000, 12, 5),
('Flashdisk 64GB', 2, 2, 60000, 95000, 50, 15),
('Speaker Bluetooth Portable', 3, 1, 200000, 280000, 3, 8),
('Webcam Full HD 1080p', 1, 2, 350000, 480000, 20, 8),
('SSD 512GB SATA', 2, 3, 600000, 800000, 18, 6),
('Harddisk Internal 1TB', 2, 3, 700000, 900000, 4, 10);

-- =====================================================
-- TAMBAHAN: tabel sesi + RLS (lihat migrasi_serverless.sql)
-- =====================================================
-- 1) Tabel sesi login (dipakai bila SESSION_DRIVER=database)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    data TEXT NOT NULL,
    last_activity BIGINT NOT NULL
);

-- 2) Aktifkan Row Level Security di semua tabel aplikasi.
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
