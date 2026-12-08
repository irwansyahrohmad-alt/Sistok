-- =====================================================
-- DATA CONTOH TAMBAHAN: kategori, supplier, dan produk
-- Menambah 3 kategori, 2 supplier, dan 36 produk (total jadi 45 produk).
-- Aman dijalankan ulang: data yang namanya sudah ada tidak diduplikasi.
-- Beberapa produk sengaja bestok rendah agar kartu "Stok Menipis" terisi.
-- Urutan disarankan: jalankan file ini DULU, lalu data_contoh.sql
-- (transaksi) agar transaksi contoh memakai lebih banyak produk.
-- =====================================================

-- Kategori baru
INSERT INTO kategori (nama_kategori)
SELECT v.nama
FROM (VALUES ('Printer & Scanner'), ('Aksesoris'), ('Komponen PC')) AS v(nama)
WHERE NOT EXISTS (SELECT 1 FROM kategori k WHERE k.nama_kategori = v.nama);

-- Supplier baru
INSERT INTO supplier (nama_supplier, alamat, no_telepon, email)
SELECT v.nama, v.alamat, v.telp, v.email
FROM (VALUES
    ('PT Mega Teknologi Indonesia', 'Jl. Gajah Mada No. 101, Jakarta', '021-5557788', 'order@megateknologi.co.id'),
    ('UD Berkah Gadget',            'Jl. Soekarno Hatta No. 27, Malang', '0341-555321', 'berkahgadget@gmail.com')
) AS v(nama, alamat, telp, email)
WHERE NOT EXISTS (SELECT 1 FROM supplier s WHERE s.nama_supplier = v.nama);

-- Produk baru
INSERT INTO produk (nama_produk, id_kategori, id_supplier, harga_beli, harga_jual, stok, minimum_stok)
SELECT v.nama, k.id_kategori, s.id_supplier, v.beli, v.jual, v.stok, v.minstok
FROM (VALUES
    -- Peripheral
    ('Mouse Wireless Office',          'Peripheral',        'PT Sumber Elektronik Jaya',   60000,   95000, 40, 10),
    ('Keyboard Wireless Slim',         'Peripheral',        'CV Komputer Sejahtera',      150000,  220000, 30, 10),
    ('Mousepad Gaming XL',             'Peripheral',        'UD Berkah Gadget',            45000,   75000, 35, 10),
    ('Numpad USB',                     'Peripheral',        'UD Berkah Gadget',            70000,  110000, 14,  6),
    -- Storage
    ('Flashdisk 32GB',                 'Storage',           'CV Komputer Sejahtera',       45000,   70000, 60, 15),
    ('Flashdisk 128GB',                'Storage',           'CV Komputer Sejahtera',      100000,  150000, 25, 10),
    ('SSD NVMe 1TB',                   'Storage',           'PT Digital Nusantara',      1100000, 1450000,  9,  5),
    ('MicroSD 128GB',                  'Storage',           'PT Mega Teknologi Indonesia',110000,  160000, 22,  8),
    ('Harddisk Eksternal 2TB',         'Storage',           'PT Digital Nusantara',       900000, 1200000,  7,  5),
    -- Audio
    ('Earphone Bluetooth TWS',         'Audio',             'UD Berkah Gadget',           120000,  190000, 28, 10),
    ('Headphone Studio',               'Audio',             'PT Mega Teknologi Indonesia',450000,  620000,  6,  5),
    ('Microphone USB Condenser',       'Audio',             'PT Mega Teknologi Indonesia',350000,  490000, 11,  5),
    ('Speaker Desktop 2.1',            'Audio',             'PT Sumber Elektronik Jaya',  250000,  350000,  5,  8),
    -- Display
    ('Monitor LED 27 Inch',            'Display',           'PT Digital Nusantara',      2200000, 2750000,  8,  4),
    ('Monitor Gaming 144Hz',           'Display',           'PT Digital Nusantara',      2800000, 3450000,  5,  3),
    ('Monitor LED 19 Inch',            'Display',           'PT Digital Nusantara',       900000, 1250000,  3,  5),
    -- Networking
    ('Router WiFi Dual Band',          'Networking',        'PT Mega Teknologi Indonesia',280000,  380000, 17,  6),
    ('Access Point Ceiling',           'Networking',        'PT Mega Teknologi Indonesia',450000,  600000,  9,  4),
    ('Kabel LAN Cat6 305m',            'Networking',        'CV Komputer Sejahtera',      900000, 1150000,  6,  3),
    ('Switch 8 Port Gigabit',          'Networking',        'PT Mega Teknologi Indonesia',220000,  310000, 13,  5),
    ('USB WiFi Adapter',               'Networking',        'UD Berkah Gadget',            65000,  100000, 45, 15),
    -- Printer & Scanner
    ('Printer Inkjet All-in-One',      'Printer & Scanner', 'PT Sumber Elektronik Jaya', 1300000, 1650000, 10,  4),
    ('Printer Thermal Kasir 58mm',     'Printer & Scanner', 'PT Sumber Elektronik Jaya',  450000,  600000, 14,  5),
    ('Scanner Barcode USB',            'Printer & Scanner', 'CV Komputer Sejahtera',      300000,  420000, 16,  6),
    ('Tinta Printer Hitam',            'Printer & Scanner', 'UD Berkah Gadget',            55000,   85000, 40, 15),
    ('Kertas Label Thermal Roll',      'Printer & Scanner', 'UD Berkah Gadget',            20000,   35000, 80, 20),
    -- Aksesoris
    ('Kabel HDMI 2 Meter',             'Aksesoris',         'UD Berkah Gadget',            35000,   60000, 55, 15),
    ('Hub USB-C 7in1',                 'Aksesoris',         'PT Mega Teknologi Indonesia',200000,  290000, 18,  6),
    ('Tas Laptop 15 Inch',             'Aksesoris',         'CV Komputer Sejahtera',      130000,  195000, 21,  8),
    ('Stand Laptop Aluminium',         'Aksesoris',         'UD Berkah Gadget',            90000,  145000, 26,  8),
    ('Cleaning Kit Laptop',            'Aksesoris',         'UD Berkah Gadget',            25000,   45000,  4, 10),
    -- Komponen PC
    ('RAM DDR4 8GB',                   'Komponen PC',       'PT Digital Nusantara',       320000,  430000, 24,  8),
    ('RAM DDR4 16GB',                  'Komponen PC',       'PT Digital Nusantara',       580000,  760000, 12,  6),
    ('Power Supply 550W',              'Komponen PC',       'PT Sumber Elektronik Jaya',  450000,  600000,  7,  4),
    ('Fan Casing 12cm',                'Komponen PC',       'CV Komputer Sejahtera',       35000,   60000, 38, 12),
    ('Pasta Thermal',                  'Komponen PC',       'UD Berkah Gadget',            25000,   45000, 33, 10)
) AS v(nama, kategori, supplier, beli, jual, stok, minstok)
JOIN kategori k ON k.nama_kategori = v.kategori
JOIN supplier s ON s.nama_supplier = v.supplier
WHERE NOT EXISTS (SELECT 1 FROM produk p WHERE p.nama_produk = v.nama);
