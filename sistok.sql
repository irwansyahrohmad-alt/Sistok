-- =====================================================
-- DATABASE: sistok
-- Sistem Informasi Stok Toko Elektronik
-- =====================================================

CREATE DATABASE IF NOT EXISTS sistok CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistok;

-- =====================================================
-- TABEL: users
-- =====================================================
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
    foto_profil VARCHAR(255) DEFAULT NULL,
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: kategori
-- =====================================================
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: supplier
-- =====================================================
CREATE TABLE supplier (
    id_supplier INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat TEXT,
    no_telepon VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: produk
-- =====================================================
CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    nama_produk VARCHAR(150) NOT NULL,
    id_kategori INT NOT NULL,
    id_supplier INT NOT NULL,
    harga_beli DECIMAL(15,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(15,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    minimum_stok INT NOT NULL DEFAULT 5,
    gambar VARCHAR(255) DEFAULT NULL,
    qrcode VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_produk_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_produk_supplier FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: stok_masuk (header transaksi)
-- =====================================================
CREATE TABLE stok_masuk (
    id_stok_masuk INT AUTO_INCREMENT PRIMARY KEY,
    no_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_supplier INT NOT NULL,
    id_user INT NOT NULL,
    tanggal DATE NOT NULL,
    file_faktur VARCHAR(255) DEFAULT NULL,
    bukti_data LONGTEXT DEFAULT NULL,
    status ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sm_supplier FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_sm_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: detail_stok_masuk (item per transaksi)
-- =====================================================
CREATE TABLE detail_stok_masuk (
    id_detail_sm INT AUTO_INCREMENT PRIMARY KEY,
    id_stok_masuk INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    CONSTRAINT fk_dsm_stokmasuk FOREIGN KEY (id_stok_masuk) REFERENCES stok_masuk(id_stok_masuk) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dsm_produk FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: stok_keluar (header transaksi)
-- =====================================================
CREATE TABLE stok_keluar (
    id_stok_keluar INT AUTO_INCREMENT PRIMARY KEY,
    no_transaksi VARCHAR(30) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    tanggal DATE NOT NULL,
    keterangan TEXT,
    bukti_data LONGTEXT DEFAULT NULL,
    status ENUM('pending', 'disetujui', 'ditolak') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sk_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: detail_stok_keluar (item per transaksi)
-- =====================================================
CREATE TABLE detail_stok_keluar (
    id_detail_sk INT AUTO_INCREMENT PRIMARY KEY,
    id_stok_keluar INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    CONSTRAINT fk_dsk_stokkeluar FOREIGN KEY (id_stok_keluar) REFERENCES stok_keluar(id_stok_keluar) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dsk_produk FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: approval (histori approval admin)
-- =====================================================
CREATE TABLE approval (
    id_approval INT AUTO_INCREMENT PRIMARY KEY,
    jenis_transaksi ENUM('stok_masuk', 'stok_keluar') NOT NULL,
    id_transaksi INT NOT NULL,
    id_user_admin INT NOT NULL,
    status ENUM('disetujui', 'ditolak') NOT NULL,
    catatan TEXT,
    tanggal_approval TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_approval_admin FOREIGN KEY (id_user_admin) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: notifikasi
-- =====================================================
CREATE TABLE notifikasi (
    id_notifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    jenis ENUM('stok_minim', 'approval_pending', 'faktur_baru') NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL: log_aktivitas
-- =====================================================
CREATE TABLE log_aktivitas (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    aktivitas VARCHAR(255) NOT NULL,
    tanggal DATE NOT NULL,
    jam TIME NOT NULL,
    CONSTRAINT fk_log_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- DATA DUMMY
-- =====================================================

-- USERS
-- Password untuk kedua user di bawah: "password123"
-- Hash dibuat dengan password_hash('password123', PASSWORD_DEFAULT)
INSERT INTO users (nama, username, password, role, status) VALUES
('Administrator', 'admin', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'admin', 'aktif'),
('Budi Santoso', 'budi', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'petugas', 'aktif'),
('Siti Aminah', 'siti', '$2y$10$5wDfzANEurM5QcTstfePsuy.7nDGSaODOvscZafNNfsrCQ8yi5Wuu', 'petugas', 'aktif');

-- KATEGORI
INSERT INTO kategori (nama_kategori) VALUES
('Peripheral'),
('Storage'),
('Audio'),
('Display'),
('Networking');

-- SUPPLIER
INSERT INTO supplier (nama_supplier, alamat, no_telepon, email) VALUES
('PT Sumber Elektronik Jaya', 'Jl. Mangga Dua No. 12, Jakarta', '021-5551234', 'sales@sumberelektronik.co.id'),
('CV Komputer Sejahtera', 'Jl. Diponegoro No. 45, Surabaya', '031-5559876', 'info@komputersejahtera.com'),
('PT Digital Nusantara', 'Jl. Asia Afrika No. 8, Bandung', '022-5552468', 'cs@digitalnusantara.id');

-- PRODUK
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

-- LOG AKTIVITAS (contoh)
INSERT INTO log_aktivitas (id_user, aktivitas, tanggal, jam) VALUES
(1, 'Login ke sistem', CURDATE(), CURTIME()),
(2, 'Login ke sistem', CURDATE(), CURTIME());

-- NOTIFIKASI (contoh stok hampir habis)
INSERT INTO notifikasi (id_user, jenis, pesan, is_read) VALUES
(1, 'stok_minim', 'Stok Mouse Wireless Gaming hampir habis (8 unit)', 0),
(1, 'stok_minim', 'Stok Speaker Bluetooth Portable hampir habis (3 unit)', 0),
(1, 'stok_minim', 'Stok Harddisk Internal 1TB hampir habis (4 unit)', 0);
