-- ============================================================
-- DATA UJI / SEED DATA  (Proyek Pemilihan OSIS)
-- Database : pemilihan_osis
-- Jalankan : mysql -u root pemilihan_osis < database/data_uji.sql
-- Catatan : struktur tabel ada di pemilihan_osis.sql
-- ============================================================

USE pemilihan_osis;

-- ------------------------------------------------------------
-- 1. Data siswa tambahan (id 2 - 30), id 1 sudah ada: JULTO
-- ------------------------------------------------------------
INSERT INTO siswa (id_pemilih, NISN, Nama_siswa, Kelas, Jurusan) VALUES
(2,  '0081234501', 'Andi Wijaya',        'X',   'PPLG'),
(3,  '0081234502', 'Bella Safitri',      'X',   'PPLG'),
(4,  '0081234503', 'Citra Dewi',         'XI',  'PPLG'),
(5,  '0081234504', 'Dimas Prasetyo',     'XI',  'PPLG'),
(6,  '0081234505', 'Eko Susanto',        'XII', 'PPLG'),
(7,  '0081234506', 'Fitri Handayani',    'XII', 'PPLG'),
(8,  '0081234507', 'Gilang Ramadhan',    'X',   'TKJ'),
(9,  '0081234508', 'Hana Pertiwi',       'X',   'TKJ'),
(10, '0081234509', 'Ivan Gunawan',       'XI',  'TKJ'),
(11, '0081234510', 'Jihan Maulida',      'XI',  'TKJ'),
(12, '0081234511', 'Kartika Sari',       'XII', 'TKJ'),
(13, '0081234512', 'Lukman Hakim',       'XII', 'TKJ'),
(14, '0081234513', 'Maya Anjani',        'X',   'AKL'),
(15, '0081234514', 'Naufal Akbar',       'X',   'AKL'),
(16, '0081234515', 'Olivia Putri',       'XI',  'AKL'),
(17, '0081234516', 'Pandu Wicaksono',    'XI',  'AKL'),
(18, '0081234517', 'Queen Azalia',       'XII', 'AKL'),
(19, '0081234518', 'Rangga Aditya',      'XII', 'AKL'),
(20, '0081234519', 'Salma Nabila',       'X',   'DKV'),
(21, '0081234520', 'Teguh Iman',         'X',   'DKV'),
(22, '0081234521', 'Ulfa Nuraini',       'XI',  'DKV'),
(23, '0081234522', 'Yusuf Abdillah',     'XI',  'DKV'),
(24, '0081234523', 'Zahra Amelia',       'XII', 'DKV'),
(25, '0081234524', 'Adelia Puspita',     'XII', 'DKV'),
(26, '0081234525', 'Bima Arya',          'X',   'PPLG'),
(27, '0081234526', 'Cindy Larasati',     'XI',  'TKJ'),
(28, '0081234527', 'Daffa Rizky',        'XII', 'AKL'),
(29, '0081234528', 'Elang Permana',      'X',   'DKV'),
(30, '0081234529', 'Fajar Nugroho',      'XI',  'PPLG');

-- ------------------------------------------------------------
-- 2. Paslon tambahan (id 1 sudah ada: nomor 1 - LIon / Rama)
--    nomor_urut hanya boleh enum '1','2','3'
-- ------------------------------------------------------------
INSERT INTO paslon (id_paslon, nomor_urut, nama_ketua, nama_wakil) VALUES
(2, '2', 'Ahmad Fauzi',   'Siti Rahma'),
(3, '3', 'Rizky Pratama', 'Dinda Ayu');

-- ------------------------------------------------------------
-- 3. Data suara uji (id_pemilih UNIQUE = 1 siswa 1 suara)
--    id_pemilih 1 sudah memilih paslon 1 pada dump asal
--    id_pemilih 2 (NISN 0081234501) dan 26 (NISN 0081234525)
--    sengaja dibiarkan belum memilih agar sesuai README
-- ------------------------------------------------------------
INSERT INTO suara (id_pemilih, id_paslon) VALUES
(3, 2), (4, 1), (5, 3), (6, 2),
(7, 1), (8, 3), (9, 2), (10, 1), (11, 3),
(12, 2), (13, 1), (14, 3), (15, 2), (16, 1),
(17, 3), (18, 2), (19, 1), (20, 3), (21, 2),
(22, 1), (23, 3), (24, 2);

-- ============================================================
-- 4. QUERY UJI (untuk dokumentasi / demonstrasi)
-- ============================================================

-- (a) SELECT sederhana
-- SELECT * FROM siswa ORDER BY Nama_siswa;

-- (b) JOIN 3 tabel: rekap suara per paslon beserta pemilihnya
-- SELECT p.nomor_urut, p.nama_ketua, p.nama_wakil,
--        s.NISN, s.Nama_siswa, s.Kelas, s.Jurusan
-- FROM suara v
-- JOIN siswa s ON s.id_pemilih = v.id_pemilih
-- JOIN paslon p ON p.id_paslon = v.id_paslon
-- ORDER BY p.nomor_urut;

-- (c) Agregasi: perolehan suara + persentase
-- SELECT p.nomor_urut, p.nama_ketua, p.nama_wakil,
--        COUNT(v.id_suara) AS total_suara,
--        ROUND(COUNT(v.id_suara) * 100 / (SELECT COUNT(*) FROM suara), 1) AS persen
-- FROM paslon p
-- LEFT JOIN suara v ON v.id_paslon = p.id_paslon
-- GROUP BY p.id_paslon
-- ORDER BY total_suara DESC;

-- (d) Partisipasi per kelas
-- SELECT s.Kelas,
--        COUNT(s.id_pemilih) AS jumlah_pemilih,
--        COUNT(v.id_suara)   AS sudah_memilih
-- FROM siswa s
-- LEFT JOIN suara v ON v.id_pemilih = s.id_pemilih
-- GROUP BY s.Kelas
-- ORDER BY FIELD(s.Kelas,'X','XI','XII');

-- (e) Partisipasi per jurusan
-- SELECT s.Jurusan,
--        COUNT(s.id_pemilih) AS jumlah_pemilih,
--        COUNT(v.id_suara)   AS sudah_memilih
-- FROM siswa s
-- LEFT JOIN suara v ON v.id_pemilih = s.id_pemilih
-- GROUP BY s.Jurusan;

-- (f) Cek siswa yang belum memilih (anti join)
-- SELECT * FROM siswa s
-- WHERE NOT EXISTS (SELECT 1 FROM suara v WHERE v.id_pemilih = s.id_pemilih);

-- (g) UPDATE contoh
-- UPDATE siswa SET Kelas = 'XI' WHERE id_pemilih = 2;

-- (h) DELETE contoh (akan DITOLAK jika siswa sudah memilih - aturan FK)
-- DELETE FROM siswa WHERE id_pemilih = 1;
