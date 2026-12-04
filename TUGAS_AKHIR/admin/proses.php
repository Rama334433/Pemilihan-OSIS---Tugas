<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
csrf_check();

$aksi = post('aksi');

function back(string $path): void
{
    redirect($path);
}

switch ($aksi) {

    case 'simpan_siswa':
        $id     = (int)post('id_pemilih');
        $nisn   = post('NISN');
        $nama   = post('Nama_siswa');
        $kelas  = post('Kelas');
        $jurusan = post('Jurusan');
        $errors = [];

        if (!preg_match('/^[0-9]{5,10}$/', $nisn)) {
            $errors[] = 'NISN harus 5-10 digit angka.';
        }
        if (mb_strlen($nama) < 3) {
            $errors[] = 'Nama siswa minimal 3 karakter.';
        }
        if (!in_array($kelas, ['X', 'XI', 'XII'], true)) {
            $errors[] = 'Kelas harus X, XI, atau XII.';
        }
        if ($jurusan === '') {
            $errors[] = 'Jurusan wajib diisi.';
        }

        if (!$errors) {
            $sql = 'SELECT id_pemilih FROM siswa WHERE NISN = ?';
            $types = 's';
            $bind = [$nisn];
            if ($id > 0) {
                $sql .= ' AND id_pemilih <> ?';
                $types .= 'i';
                $bind[] = $id;
            }
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$bind);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'NISN ' . $nisn . ' sudah terdaftar pada siswa lain.';
            }
            $stmt->close();
        }

        if ($errors) {
            foreach ($errors as $err) {
                flash('error', $err);
            }
            back($id > 0 ? 'admin/siswa.php?edit=' . $id : 'admin/siswa.php?tambah=1');
        }

        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE siswa SET NISN = ?, Nama_siswa = ?, Kelas = ?, Jurusan = ? WHERE id_pemilih = ?');
            $stmt->bind_param('ssssi', $nisn, $nama, $kelas, $jurusan, $id);
            $stmt->execute();
            $stmt->close();
            flash('success', 'Data siswa "' . $nama . '" berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO siswa (NISN, Nama_siswa, Kelas, Jurusan) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $nisn, $nama, $kelas, $jurusan);
            $stmt->execute();
            $stmt->close();
            flash('success', 'Siswa "' . $nama . '" berhasil ditambahkan.');
        }
        back('admin/siswa.php');

    case 'hapus_siswa':
        $id = (int)post('id_pemilih');
        if ($id <= 0) {
            flash('error', 'Data siswa tidak valid.');
            back('admin/siswa.php');
        }
        try {
            $stmt = $conn->prepare('DELETE FROM siswa WHERE id_pemilih = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            flash('success', 'Data siswa berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1451) {
                flash('error', 'Gagal menghapus: siswa sudah memberikan suara (dilindungi foreign key tabel suara).');
            } else {
                flash('error', 'Gagal menghapus data siswa.');
            }
        }
        back('admin/siswa.php');

    case 'simpan_paslon':
        $id     = (int)post('id_paslon');
        $nomor  = post('nomor_urut');
        $ketua  = post('nama_ketua');
        $wakil  = post('nama_wakil');
        $visi   = post('visi');
        $misi   = post('misi');
        $errors = [];

        if (!in_array($nomor, ['1', '2', '3'], true)) {
            $errors[] = 'Nomor urut harus 1, 2, atau 3.';
        }
        if (mb_strlen($ketua) < 3) {
            $errors[] = 'Nama ketua minimal 3 karakter.';
        }
        if (mb_strlen($wakil) < 3) {
            $errors[] = 'Nama wakil minimal 3 karakter.';
        }
        if (mb_strlen($visi) > 500) {
            $errors[] = 'Visi maksimal 500 karakter.';
        }
        if (mb_strlen($misi) > 1000) {
            $errors[] = 'Misi maksimal 1000 karakter.';
        }

        $fotoBaru = null;
        $hapusFoto = post('hapus_foto') === '1';
        $file = $_FILES['foto'] ?? null;
        if ($file && (int)$file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ((int)$file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Upload foto gagal. Pastikan ukuran file di bawah batas server PHP.';
            } elseif ((int)$file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Foto maksimal 2 MB.';
            } else {
                $info = @getimagesize($file['tmp_name']);
                $mime = is_array($info) ? (string)$info['mime'] : '';
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extMap[$mime])) {
                    $errors[] = 'Foto harus berupa gambar JPG, PNG, atau WebP.';
                } else {
                    $namaFile = 'paslon_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
                    $tujuan = dirname(__DIR__) . '/uploads/paslon/' . $namaFile;
                    if (!is_dir(dirname($tujuan))) {
                        mkdir(dirname($tujuan), 0755, true);
                    }
                    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
                        $errors[] = 'Gagal menyimpan foto ke folder uploads/paslon.';
                    } else {
                        $fotoBaru = 'uploads/paslon/' . $namaFile;
                    }
                }
            }
        }

        if (!$errors) {
            $sql = 'SELECT id_paslon FROM paslon WHERE nomor_urut = ?';
            $types = 's';
            $bind = [$nomor];
            if ($id > 0) {
                $sql .= ' AND id_paslon <> ?';
                $types .= 'i';
                $bind[] = $id;
            }
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$bind);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Nomor urut ' . $nomor . ' sudah dipakai paslon lain.';
            }
            $stmt->close();
        }

        if ($errors) {
            if ($fotoBaru) {
                @unlink(dirname(__DIR__) . '/' . $fotoBaru);
            }
            foreach ($errors as $err) {
                flash('error', $err);
            }
            back($id > 0 ? 'admin/paslon.php?edit=' . $id : 'admin/paslon.php?tambah=1');
        }

        $fotoLama = null;
        if ($id > 0) {
            $stmt = $conn->prepare('SELECT foto FROM paslon WHERE id_paslon = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $fotoLama = $row['foto'] ?? null;
        }

        $fotoAkhir = $fotoBaru;
        if ($id > 0 && $hapusFoto && !$fotoBaru) {
            $fotoAkhir = null;
        } elseif ($id > 0 && !$fotoBaru && !$hapusFoto) {
            $fotoAkhir = $fotoLama;
        }

        try {
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE paslon SET nomor_urut = ?, nama_ketua = ?, nama_wakil = ?, foto = ?, visi = ?, misi = ? WHERE id_paslon = ?');
                $stmt->bind_param('ssssssi', $nomor, $ketua, $wakil, $fotoAkhir, $visi, $misi, $id);
                $stmt->execute();
                $stmt->close();
                flash('success', 'Paslon nomor ' . $nomor . ' berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare('INSERT INTO paslon (nomor_urut, nama_ketua, nama_wakil, foto, visi, misi) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ssssss', $nomor, $ketua, $wakil, $fotoAkhir, $visi, $misi);
                $stmt->execute();
                $stmt->close();
                flash('success', 'Paslon nomor ' . $nomor . ' berhasil ditambahkan.');
            }
        } catch (mysqli_sql_exception $e) {
            if ($fotoBaru) {
                @unlink(dirname(__DIR__) . '/' . $fotoBaru);
            }
            flash('error', 'Gagal menyimpan paslon. Pastikan database sudah dimigrasi (database/migrasi_fitur.sql).');
            back($id > 0 ? 'admin/paslon.php?edit=' . $id : 'admin/paslon.php?tambah=1');
        }

        $buang = null;
        if ($fotoLama && $fotoLama !== $fotoAkhir) {
            $buang = $fotoLama;
        }
        if ($buang) {
            @unlink(dirname(__DIR__) . '/' . $buang);
        }
        back('admin/paslon.php');

    case 'hapus_paslon':
        $id = (int)post('id_paslon');
        if ($id <= 0) {
            flash('error', 'Data paslon tidak valid.');
            back('admin/paslon.php');
        }
        $foto = null;
        $stmt = $conn->prepare('SELECT foto FROM paslon WHERE id_paslon = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $foto = $row['foto'];
        }
        try {
            $stmt = $conn->prepare('DELETE FROM paslon WHERE id_paslon = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            if ($foto) {
                @unlink(dirname(__DIR__) . '/' . $foto);
            }
            flash('success', 'Data paslon berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1451) {
                flash('error', 'Gagal menghapus: paslon masih memiliki suara (dilindungi foreign key tabel suara).');
            } else {
                flash('error', 'Gagal menghapus data paslon.');
            }
        }
        back('admin/paslon.php');

    case 'set_status':
        $key = post('key');
        $val = post('val') === '1' ? 1 : 0;
        if (!in_array($key, ['voting_buka', 'hasil_final'], true)) {
            flash('error', 'Pengaturan tidak valid.');
            back('admin/index.php');
        }
        if ($key === 'hasil_final' && $val === 1 && voting_buka()) {
            flash('error', 'Tutup terlebih dahulu voting sebelum mengunci hasil resmi.');
            back('admin/index.php');
        }
        try {
            $stmt = $conn->prepare('INSERT IGNORE INTO pengaturan (id, voting_buka, hasil_final) VALUES (1, 1, 0)');
            $stmt->execute();
            $stmt->close();
            $sql = 'UPDATE pengaturan SET `' . $key . '` = ?, diperbarui = NOW() WHERE id = 1';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $val);
            $stmt->execute();
            $stmt->close();
            $label = $key === 'voting_buka'
                ? ($val ? 'Voting DIBUKA.' : 'Voting DITUTUP.')
                : ($val ? 'Hasil resmi DIKUNCI.' : 'Hasil kembali ke status sementara.');
            flash('success', $label);
        } catch (mysqli_sql_exception $e) {
            flash('error', 'Gagal memperbarui status. Jalankan database/migrasi_fitur.sql terlebih dahulu.');
        }
        back('admin/index.php');

    default:
        flash('error', 'Aksi tidak dikenal.');
        back('admin/index.php');
}
