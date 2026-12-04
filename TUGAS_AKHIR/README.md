# Pemilihan OSIS

Aplikasi pemilihan Ketua dan Wakil Ketua OSIS berbasis PHP Native dan MariaDB/MySQL. Aplikasi mendukung pemilihan dengan NISN, pengelolaan data siswa dan paslon oleh admin, rekap suara, filter rekapitulasi, serta penguncian hasil resmi.

Tugas Akhir semester pelajaran BASIS DATA oleh ibu Reza

Kelompok 8
- Rama
- Lion
- Arpin

## Fitur

### Pemilih
- Memasukkan identitas menggunakan NISN, nama, kelas, dan jurusan.
- Memilih satu dari paslon yang tersedia.
- Mencegah siswa memilih lebih dari satu kali.
- Menampilkan bukti bahwa suara sudah tercatat.
- Menampilkan hasil sementara dan hasil resmi.

### Admin
- Login melalui panel admin.
- Menambah, mengubah, mencari, dan menghapus data siswa.
- Menambah, mengubah, menghapus, dan mengunggah foto paslon.
- Mengatur visi dan misi paslon.
- Membuka atau menutup periode voting.
- Mengunci atau membuka kunci hasil resmi.
- Melihat partisipasi berdasarkan siswa, kelas, dan jurusan.
- Melihat detail suara serta mengekspor rekap menjadi CSV.

## Kebutuhan Sistem

- PHP 8.0 atau lebih baru
- MariaDB 10.x atau MySQL 8.x
- Apache Web Server
- Ekstensi PHP:
  - `mysqli`
  - `mbstring`
  - `gd` atau kemampuan lain untuk membaca metadata gambar

Disarankan menggunakan XAMPP versi yang menyediakan PHP dan MariaDB.

## Instalasi dengan XAMPP

### 1. Pindahkan proyek

Salin folder proyek ke folder `htdocs`, misalnya:

```text
C:\xampp\htdocs\TUGAS_AKHIR
```

Nama folder dapat disesuaikan, tetapi seluruh folder proyek harus tetap utuh.

### 2. Jalankan layanan

Buka XAMPP Control Panel, kemudian start:

- Apache
- MySQL

### 3. Buat dan isi database

Buka phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Kemudian pilih menu **Import**:

1. Buat atau impor database `pemilihan_osis` menggunakan file:
   - `database/pemilihan_osis.sql`
2. Jalankan file migrasi tambahan:
   - `database/migrasi_fitur.sql`
3. Opsional: untuk mengisi data demonstrasi, impor:
   - `database/data_uji.sql`

Urutan yang disarankan:

```text
pemilihan_osis.sql
migrasi_fitur.sql
data_uji.sql
```

Catatan: `data_uji.sql` berisi data contoh dan dapat membuat duplikasi apabila dijalankan ulang atau database sudah memiliki data yang sama.

### 4. Periksa konfigurasi database

Konfigurasi berada pada `config/database.php`:

```php
DB_HOST = '127.0.0.1'
DB_USER = 'root'
DB_PASS = ''
DB_NAME = 'pemilihan_osis'
DB_PORT = 3306
```

Sesuaikan nilai tersebut jika konfigurasi MariaDB/MySQL pada komputer berbeda.

### 5. Buka aplikasi

Dengan folder proyek `TUGAS_AKHIR`, buka:

```text
http://localhost/TUGAS_AKHIR/
```

Halaman utama otomatis membuka formulir voting.

## Akun Demo Admin

Halaman login:

```text
http://localhost/TUGAS_AKHIR/admin/login.php
```

Gunakan akun:

```text
Username : admin
Password : admin123
```

## Cara Menggunakan

### A. Untuk Pemilih

1. Buka halaman utama voting.
2. Pastikan status menunjukkan **Voting Dibuka**.
3. Isi NISN 5–10 digit angka.
4. Isi nama lengkap, kelas, dan jurusan.
5. Pilih **Buka Surat Suara**.
6. Pilih salah satu paslon.
7. Konfirmasi pilihan pada dialog yang muncul.
8. Setelah suara tersimpan, satu NISN tidak dapat memberikan suara kembali.

Jika data identitas sudah pernah memberikan suara, aplikasi menampilkan informasi bahwa hak pilih sudah digunakan.

### B. Untuk Admin atau Panitia

1. Buka `/admin/login.php`.
2. Masuk menggunakan akun admin.
3. Kelola siswa dan paslon dari dashboard.
4. Gunakan **Tutup Voting** setelah periode pemungutan suara selesai.
5. Periksa rekap suara pada **Rekap Lengkap**.
6. Setelah yakin rekap sudah final, pilih **Kunci Hasil Resmi**.
7. Pilih **Logout** untuk mengakhiri sesi admin.

Hasil resmi hanya dapat dikunci setelah voting ditutup.

## Data Uji

`database/data_uji.sql` menyediakan contoh siswa, paslon, dan suara. Contoh NISN yang dapat digunakan untuk pemilihan:

```text
0081234501
0081234525
```

Nama, kelas, dan jurusan dapat disesuaikan pada formulir pemilih.

Catatan: semua NISN yang sudah tercantum pada tabel `suara` tidak dapat memilih lagi.

## Struktur Database

Tabel utama:

| Tabel | Fungsi |
|---|---|
| `siswa` | Data pemilih beserta NISN, nama, kelas, dan jurusan |
| `paslon` | Data pasangan calon, nomor urut, foto, visi, dan misi |
| `suara` | Relasi pemilih dengan pilihan paslon; satu pemilih hanya satu suara |
| `pengaturan` | Status periode voting dan status hasil resmi |

## Struktur Folder Penting

```text
TUGAS_AKHIR/
├── admin/             # Login dan halaman pengelolaan admin
├── assets/            # CSS dan JavaScript
├── config/            # Konfigurasi aplikasi dan database
├── database/          # Dump dan migrasi database
├── includes/          # Autentikasi, header, dan footer
├── uploads/paslon/    # Tempat penyimpanan foto paslon
├── hasil.php          # Halaman hasil publik
├── voting.php         # Formulir pemilih dan surat suara
└── proses_voting.php  # Penyimpanan suara
```

## Publikasi Hasil

Halaman hasil dapat dibuka melalui:

```text
http://localhost/TUGAS_AKHIR/hasil.php
```

Hasil dapat difilter berdasarkan kelas dan jurusan. Rekap diperbarui secara berkala dari API hasil aplikasi.

## Pemecahan Masalah

### Koneksi database gagal

Periksa:

- Apache dan MySQL sudah aktif.
- Database `pemilihan_osis` sudah diimpor.
- Username dan password pada `config/database.php` sesuai.
- Port MySQL adalah `3306`.

### Halaman tampil tetapi admin tidak dapat menyimpan paslon

Jalankan `database/migrasi_fitur.sql` agar kolom foto, visi, misi, dan tabel pengaturan tersedia.

### Foto paslon gagal diunggah

Pastikan:

- File berformat JPG, PNG, atau WebP.
- Ukuran file tidak lebih dari 2 MB.
- Folder `uploads/paslon/` dapat ditulis oleh Apache.

### Siswa tidak dapat memilih

Satu NISN hanya memiliki satu suara. Siswa akan ditolak jika NISN-nya sudah tercatat pada tabel `suara`, meskipun siswa mengubah identitas pada formulir.
