-- =====================================================
-- DATA CONTOH untuk demo/presentasi (grafik dashboard terisi)
-- Jalankan di Supabase SQL Editor. Aman dijalankan ulang:
-- data contoh lama (no_transaksi berawalan "DEMO-") dihapus lalu dibuat lagi.
--
-- Isi: transaksi stok masuk & keluar berstatus DISETUJUI untuk tiap bulan
-- pada tahun berjalan sampai bulan ini, ditambah 1 stok masuk dan 1 stok
-- keluar berstatus PENDING agar halaman approval ada isinya.
-- Stok produk TIDAK diubah (dianggap sudah tercermin di stok saat ini).
-- Untuk menghapus data contoh: jalankan hapus_data_contoh.sql
-- =====================================================

DO $$
DECLARE
    v_admin   INT;
    v_budi    INT;
    v_siti    INT;
    v_sup     INT[];
    v_prod    INT[];
    n_sup     INT;
    n_prod    INT;
    tahun     INT := EXTRACT(YEAR  FROM CURRENT_DATE)::INT;
    bulan_ini INT := EXTRACT(MONTH FROM CURRENT_DATE)::INT;
    hari_ini  INT := EXTRACT(DAY   FROM CURRENT_DATE)::INT;
    m         INT;
    tgl       DATE;
    v_id      INT;
BEGIN
    SELECT id_user INTO v_admin FROM users WHERE username = 'admin';
    SELECT id_user INTO v_budi  FROM users WHERE username = 'budi';
    SELECT id_user INTO v_siti  FROM users WHERE username = 'siti';
    SELECT array_agg(id_supplier ORDER BY id_supplier) INTO v_sup  FROM supplier;
    SELECT array_agg(id_produk   ORDER BY id_produk)   INTO v_prod FROM produk;
    n_sup  := COALESCE(array_length(v_sup, 1), 0);
    n_prod := COALESCE(array_length(v_prod, 1), 0);

    IF v_admin IS NULL OR v_budi IS NULL OR v_siti IS NULL OR n_sup = 0 OR n_prod = 0 THEN
        RAISE EXCEPTION 'Data dasar belum lengkap (users admin/budi/siti, supplier, produk).';
    END IF;

    -- Bersihkan data contoh sebelumnya
    DELETE FROM approval
    WHERE (jenis_transaksi = 'stok_masuk'  AND id_transaksi IN (SELECT id_stok_masuk  FROM stok_masuk  WHERE no_transaksi LIKE 'DEMO-%'))
       OR (jenis_transaksi = 'stok_keluar' AND id_transaksi IN (SELECT id_stok_keluar FROM stok_keluar WHERE no_transaksi LIKE 'DEMO-%'));
    DELETE FROM stok_masuk  WHERE no_transaksi LIKE 'DEMO-%';   -- detail ikut terhapus (CASCADE)
    DELETE FROM stok_keluar WHERE no_transaksi LIKE 'DEMO-%';

    FOR m IN 1..bulan_ini LOOP
        -- ---------- STOK MASUK (disetujui) ----------
        IF m = bulan_ini THEN
            tgl := make_date(tahun, m, GREATEST(1, hari_ini - 4));
        ELSE
            tgl := make_date(tahun, m, 10);
        END IF;

        INSERT INTO stok_masuk (no_transaksi, id_supplier, id_user, tanggal, status, created_at)
        VALUES ('DEMO-SM-' || to_char(tgl, 'YYYYMMDD') || '-9001',
                v_sup[((m - 1) % n_sup) + 1],
                CASE WHEN m % 2 = 1 THEN v_budi ELSE v_siti END,
                tgl, 'disetujui', tgl + TIME '09:00')
        RETURNING id_stok_masuk INTO v_id;

        INSERT INTO detail_stok_masuk (id_stok_masuk, id_produk, jumlah)
        VALUES (v_id, v_prod[((m - 1) % n_prod) + 1], 30 + ((m * 17) % 60));

        INSERT INTO approval (jenis_transaksi, id_transaksi, id_user_admin, status, catatan, tanggal_approval)
        VALUES ('stok_masuk', v_id, v_admin, 'disetujui', 'Data contoh', tgl + TIME '10:00');

        -- ---------- STOK KELUAR (disetujui) ----------
        IF m = bulan_ini THEN
            tgl := make_date(tahun, m, hari_ini);
        ELSE
            tgl := make_date(tahun, m, 20);
        END IF;

        INSERT INTO stok_keluar (no_transaksi, id_user, tanggal, keterangan, status, created_at)
        VALUES ('DEMO-SK-' || to_char(tgl, 'YYYYMMDD') || '-9001',
                CASE WHEN m % 2 = 1 THEN v_siti ELSE v_budi END,
                tgl, 'Penjualan toko (data contoh)', 'disetujui', tgl + TIME '13:00')
        RETURNING id_stok_keluar INTO v_id;

        INSERT INTO detail_stok_keluar (id_stok_keluar, id_produk, jumlah)
        VALUES (v_id, v_prod[((m * 2) % n_prod) + 1], 8 + ((m * 11) % 25));

        INSERT INTO approval (jenis_transaksi, id_transaksi, id_user_admin, status, catatan, tanggal_approval)
        VALUES ('stok_keluar', v_id, v_admin, 'disetujui', 'Data contoh', tgl + TIME '14:00');
    END LOOP;

    -- ---------- 1 STOK MASUK PENDING ----------
    INSERT INTO stok_masuk (no_transaksi, id_supplier, id_user, tanggal, status)
    VALUES ('DEMO-SM-' || to_char(CURRENT_DATE, 'YYYYMMDD') || '-9901',
            v_sup[1], v_budi, CURRENT_DATE, 'pending')
    RETURNING id_stok_masuk INTO v_id;
    INSERT INTO detail_stok_masuk (id_stok_masuk, id_produk, jumlah) VALUES (v_id, v_prod[1], 20);

    -- ---------- 1 STOK KELUAR PENDING ----------
    INSERT INTO stok_keluar (no_transaksi, id_user, tanggal, keterangan, status)
    VALUES ('DEMO-SK-' || to_char(CURRENT_DATE, 'YYYYMMDD') || '-9902',
            v_siti, CURRENT_DATE, 'Pengajuan contoh menunggu persetujuan', 'pending')
    RETURNING id_stok_keluar INTO v_id;
    INSERT INTO detail_stok_keluar (id_stok_keluar, id_produk, jumlah) VALUES (v_id, v_prod[1], 1);
END $$;
