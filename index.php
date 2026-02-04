<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'jadwal_kegiatan_sekolah';
$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) die("Koneksi gagal: " . mysqli_connect_error());

if (isset($_POST['action'])) {
    $conn_ajax = mysqli_connect($host, $user, $pass, $db);
    if (!$conn_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal.']);
        exit;
    }
    mysqli_close($conn_ajax);
}

$tables = [
    "CREATE TABLE IF NOT EXISTS `pemenang_lomba` (
      `id_pemenang` int(11) NOT NULL AUTO_INCREMENT,
      `id_kegiatan` int(11) NOT NULL,
      `juara_ke` int(11) NOT NULL,
      `id_siswa` int(11) DEFAULT NULL,
      `atau_kelas` varchar(100) DEFAULT NULL,
      PRIMARY KEY (`id_pemenang`),
      UNIQUE KEY `kegiatan_juara` (`id_kegiatan`,`juara_ke`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS `bagan_pertandingan` (
      `id_bagan` int(11) NOT NULL AUTO_INCREMENT,
      `id_kegiatan` int(11) NOT NULL,
      `path_gambar_bagan` varchar(255) NOT NULL,
      `deskripsi_bagan` text DEFAULT NULL,
      `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`id_bagan`),
      UNIQUE KEY `id_kegiatan` (`id_kegiatan`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `agenda_sekolah` (
      `id_agenda` int(11) NOT NULL AUTO_INCREMENT,
      `id_panitia` int(11) NOT NULL,
      `nama_agenda` varchar(255) NOT NULL,
      `tanggal_agenda` date NOT NULL,
      `tanggal_selesai` date DEFAULT NULL, 
      `deskripsi_agenda` text DEFAULT NULL,
      `gambar_agenda` varchar(255) DEFAULT 'uploads/default.jpg',
      PRIMARY KEY (`id_agenda`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `log_aktivitas` (
      `id_log` int(11) NOT NULL AUTO_INCREMENT,
      `id_panitia` int(11) NOT NULL,
      `aksi` varchar(100) NOT NULL,
      `deskripsi_log` text NOT NULL,
      `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id_log`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $sql) {
    mysqli_query($conn, $sql);
}

$query_alter_kegiatan = "ALTER TABLE `kegiatan` ADD COLUMN IF NOT EXISTS `tanggal_selesai` DATE DEFAULT NULL AFTER `tanggal`";
mysqli_query($conn, $query_alter_kegiatan);

$notification = null;
function setNotification($message, $type) {
    global $notification;
    $notification = ['message' => $message, 'type' => $type];
}

function buatLog($id_panitia, $aksi, $deskripsi) {
    global $conn; 
    $query = "INSERT INTO log_aktivitas (id_panitia, aksi, deskripsi_log) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iss", $id_panitia, $aksi, $deskripsi);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function formatTanggalRange($tgl_mulai, $tgl_selesai) {
    if (empty($tgl_mulai)) return "N/A";
    $format_mulai = date("d M Y", strtotime($tgl_mulai));
    if (!empty($tgl_selesai) && $tgl_selesai != $tgl_mulai) {
        $format_selesai = date("d M Y", strtotime($tgl_selesai));
        return $format_mulai . ' s/d ' . $format_selesai;
    }
    return $format_mulai; 
}

function getJurusanColor($kelas) {
    preg_match('/\b(TKJ|RPL|TKR|AKL|DKV|TP|TPFL)\b/i', $kelas, $matches);
    $jurusan = isset($matches[1]) ? strtoupper($matches[1]) : '';
    switch ($jurusan) {
        case 'TKJ': return '#4d53ffff';
        case 'RPL': return '#7f7f7fff';
        case 'TKR': return '#259dffff';
        case 'AKL': return '#9e24cfff';
        case 'DKV': return '#0b0026ff';
        case 'TP': return '#2a95ffff';
        case 'TPFL': return '#000f80ff';
        default: return '#7f8c8d';
    }
}

function getJurusan($kelas) {
    preg_match('/\b(TKJ|RPL|TKR|AKL|DKV|TP|TPFL)\b/i', $kelas, $matches);
    return isset($matches[1]) ? strtoupper($matches[1]) : 'LAINNYA';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'login_panitia') {
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $password = mysqli_real_escape_string($conn, $_POST['password']);
        
        $login_context = $_POST['login_context'] ?? '';

        $query = "SELECT id_panitia, nama_panitia, foto_profil FROM panitia WHERE nama_panitia = ? AND password_panitia = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $nama, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $panitia = mysqli_fetch_assoc($result);
            
            $role = '';
            if ($password === 'pengurussmk1') {
                $role = 'agenda';
            } elseif ($password === 'panitiasmk1') {
                $role = 'classmeet';
            }

            if ($login_context === 'agenda' && $role !== 'agenda') {
                setNotification("Password anda tidak memiliki akses ke Agenda Sekolah!", "error");
            } elseif ($login_context === 'classmeet' && $role !== 'classmeet') {
                setNotification("Password anda tidak memiliki akses ke Classmeet!", "error");
            } elseif ($role === '') {
                setNotification("Password tidak dikenali sebagai role manapun.", "error");
            } else {
                $_SESSION['user_type'] = 'panitia';
                $_SESSION['panitia_role'] = $role; 
                $_SESSION['user_id'] = $panitia['id_panitia'];
                $_SESSION['user_name'] = $panitia['nama_panitia'];
                $_SESSION['user_photo'] = $panitia['foto_profil'];
                setNotification("Login berhasil sebagai " . ucfirst($role), "success");
            }
        } else {
            setNotification("Nama atau password pengurus salah!", "error");
        }
    }

    elseif ($action === 'login_murid') {
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
        $password = mysqli_real_escape_string($conn, $_POST['password']);
        $query = "SELECT id_siswa, nama_siswa, kelas FROM siswa WHERE nama_siswa = ? AND kelas = ? AND password_siswa = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sss", $nama, $kelas, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) > 0) {
            $siswa = mysqli_fetch_assoc($result);
            $_SESSION['user_type'] = 'murid';
            $_SESSION['user_id'] = $siswa['id_siswa'];
            $_SESSION['user_name'] = $siswa['nama_siswa'];
            $_SESSION['user_kelas'] = $siswa['kelas'];
            setNotification("Login murid berhasil!", "success");
        } else setNotification("Data murid tidak ditemukan atau password salah!", "error");
    }

    elseif ($action === 'simpan_classmeet' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $nama_kegiatan = mysqli_real_escape_string($conn, $_POST['namaKegiatan']);
        $tanggal_mulai = mysqli_real_escape_string($conn, $_POST['tanggalMulai']);
        $tanggal_selesai = !empty($_POST['tanggalSelesai']) ? mysqli_real_escape_string($conn, $_POST['tanggalSelesai']) : NULL;
        $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsiKegiatan']);
        $id_panitia = $_SESSION['user_id'];
        $gambar_path = 'uploads/default.jpg';
        if (isset($_FILES['gambarKegiatan']) && $_FILES['gambarKegiatan']['error'] == 0) {
            $target_dir = "uploads/";
            $image_name = time() . '_' . basename($_FILES["gambarKegiatan"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["gambarKegiatan"]["tmp_name"], $target_file)) $gambar_path = $target_file;
            else setNotification("Gagal mengunggah gambar kegiatan.", "error");
        }
        if ($notification === null) {
            $query = "INSERT INTO kegiatan (id_panitia, nama_kegiatan, tanggal, tanggal_selesai, deskripsi, gambar) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "isssss", $id_panitia, $nama_kegiatan, $tanggal_mulai, $tanggal_selesai, $deskripsi, $gambar_path);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Kegiatan classmeet berhasil ditambahkan!", "success");
                buatLog($id_panitia, 'Tambah Classmeet', 'Menambahkan kegiatan: ' . $nama_kegiatan);
            } else setNotification("Gagal menambahkan kegiatan classmeet: " . mysqli_error($conn), "error");
        }
    }

    elseif ($action === 'update_classmeet' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_kegiatan = (int)$_POST['id_kegiatan'];
        $nama_kegiatan = mysqli_real_escape_string($conn, $_POST['namaKegiatan']);
        $tanggal_mulai = mysqli_real_escape_string($conn, $_POST['tanggalMulai']);
        $tanggal_selesai = !empty($_POST['tanggalSelesai']) ? mysqli_real_escape_string($conn, $_POST['tanggalSelesai']) : NULL;
        $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsiKegiatan']);
        $gambar_path = $_POST['currentGambarKegiatan'];
        if (isset($_FILES['gambarKegiatan']) && $_FILES['gambarKegiatan']['error'] == 0) {
            $target_dir = "uploads/";
            $image_name = time() . '_' . basename($_FILES["gambarKegiatan"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["gambarKegiatan"]["tmp_name"], $target_file)) $gambar_path = $target_file;
            else setNotification("Gagal mengunggah gambar baru.", "error");
        }
        if ($notification === null) {
            $query = "UPDATE kegiatan SET nama_kegiatan = ?, tanggal = ?, tanggal_selesai = ?, deskripsi = ?, gambar = ? WHERE id_kegiatan = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssssi", $nama_kegiatan, $tanggal_mulai, $tanggal_selesai, $deskripsi, $gambar_path, $id_kegiatan);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Kegiatan classmeet berhasil diperbarui!", "success");
                buatLog($_SESSION['user_id'], 'Update Classmeet', 'Memperbarui kegiatan: ' . $nama_kegiatan);
            } else setNotification("Gagal memperbarui kegiatan classmeet: " . mysqli_error($conn), "error");
        }
    }

    elseif ($action === 'hapus_classmeet' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_kegiatan = (int)$_POST['id_kegiatan'];
        $query_get_nama = "SELECT nama_kegiatan FROM kegiatan WHERE id_kegiatan = ?";
        $stmt_get_nama = mysqli_prepare($conn, $query_get_nama);
        mysqli_stmt_bind_param($stmt_get_nama, "i", $id_kegiatan);
        mysqli_stmt_execute($stmt_get_nama);
        $result_get_nama = mysqli_stmt_get_result($stmt_get_nama);
        $nama_kegiatan_deleted = "ID " . $id_kegiatan; 
        if ($row_nama = mysqli_fetch_assoc($result_get_nama)) {
            $nama_kegiatan_deleted = $row_nama['nama_kegiatan'];
        }
        mysqli_stmt_close($stmt_get_nama);

        $query_del_pendaftaran = "DELETE FROM pendaftaran WHERE id_kegiatan = ?";
        $stmt_del = mysqli_prepare($conn, $query_del_pendaftaran);
        mysqli_stmt_bind_param($stmt_del, "i", $id_kegiatan);
        mysqli_stmt_execute($stmt_del);
        $query_get_gambar = "SELECT gambar FROM kegiatan WHERE id_kegiatan = ?";
        $stmt_get_gambar = mysqli_prepare($conn, $query_get_gambar);
        mysqli_stmt_bind_param($stmt_get_gambar, "i", $id_kegiatan);
        mysqli_stmt_execute($stmt_get_gambar);
        $result_get_gambar = mysqli_stmt_get_result($stmt_get_gambar);
        $row_gambar = mysqli_fetch_assoc($result_get_gambar);
        $gambar_to_delete = $row_gambar['gambar'] ?? null;
        $query_get_bagan = "SELECT path_gambar_bagan FROM bagan_pertandingan WHERE id_kegiatan = ?";
        $stmt_get_bagan = mysqli_prepare($conn, $query_get_bagan);
        mysqli_stmt_bind_param($stmt_get_bagan, "i", $id_kegiatan);
        mysqli_stmt_execute($stmt_get_bagan);
        $result_get_bagan = mysqli_stmt_get_result($stmt_get_bagan);
        $row_bagan = mysqli_fetch_assoc($result_get_bagan);
        $bagan_to_delete = $row_bagan['path_gambar_bagan'] ?? null;
        $query = "DELETE FROM kegiatan WHERE id_kegiatan = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_kegiatan);
        if (mysqli_stmt_execute($stmt)) {
            $file_path_to_delete = __DIR__ . '/' . $gambar_to_delete;
            if ($gambar_to_delete && file_exists($file_path_to_delete) && $gambar_to_delete !== 'uploads/default.jpg') unlink($file_path_to_delete);
            $file_path_bagan_delete = __DIR__ . '/' . $bagan_to_delete;
            if ($bagan_to_delete && file_exists($file_path_bagan_delete)) unlink($file_path_bagan_delete);
            setNotification("Kegiatan classmeet berhasil dihapus!", "success");
            buatLog($_SESSION['user_id'], 'Hapus Classmeet', 'Menghapus kegiatan: ' . $nama_kegiatan_deleted);
        } else setNotification("Gagal menghapus kegiatan classmeet.", "error");
    }

    elseif ($action === 'join_kegiatan' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'murid') {
        $id_kegiatan = (int)$_POST['id_kegiatan'];
        $id_siswa = $_SESSION['user_id'];
        $tanggal_daftar = date('Y-m-d');
        $cek_query = "SELECT id_pendaftaran FROM pendaftaran WHERE id_siswa = ? AND id_kegiatan = ?";
        $stmt_cek = mysqli_prepare($conn, $cek_query);
        mysqli_stmt_bind_param($stmt_cek, "ii", $id_siswa, $id_kegiatan);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($result_cek) > 0) {
            setNotification("Anda sudah terdaftar di kegiatan ini!", "error");
        } else {
            $query = "INSERT INTO pendaftaran (id_siswa, id_kegiatan, tanggal_daftar) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iis", $id_siswa, $id_kegiatan, $tanggal_daftar);
            if (mysqli_stmt_execute($stmt)) {
                $kegiatan_info_q = mysqli_query($conn, "SELECT nama_kegiatan FROM kegiatan WHERE id_kegiatan = $id_kegiatan");
                $kegiatan_info = mysqli_fetch_assoc($kegiatan_info_q);
                $_SESSION['last_registered_kegiatan'] = $kegiatan_info['nama_kegiatan'];
                header("Location: " . $_SERVER['PHP_SELF'] . "?page=berhasil");
                exit();
            } else setNotification("Gagal mendaftar.", "error");
        }
    }

    elseif ($action === 'simpan_foto_admin' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_panitia = $_SESSION['user_id'];
        $gambar_path = $_SESSION['user_photo'];
        if (isset($_FILES['fotoAdmin']) && $_FILES['fotoAdmin']['error'] == 0) {
            $target_dir = "uploads/";
            $image_name = "profile_" . $id_panitia . '_' . time() . '_' . basename($_FILES["fotoAdmin"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["fotoAdmin"]["tmp_name"], $target_file)) {
                $file_path_to_delete_admin = __DIR__ . '/' . $_SESSION['user_photo'];
                if ($_SESSION['user_photo'] && file_exists($file_path_to_delete_admin) && $_SESSION['user_photo'] !== 'uploads/default.jpg' && $_SESSION['user_photo'] !== 'profile.jpg') {
                    unlink($file_path_to_delete_admin);
                }
                $gambar_path = $target_file;
                $query = "UPDATE panitia SET foto_profil = ? WHERE id_panitia = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "si", $gambar_path, $id_panitia);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['user_photo'] = $gambar_path;
                    setNotification("Foto profil berhasil diubah!", "success");
                } else setNotification("Gagal mengubah foto profil di database.", "error");
            } else setNotification("Gagal mengunggah foto.", "error");
        } else setNotification("Pilih file foto terlebih dahulu!", "error");
    }

    elseif ($action === 'logout') {
        session_unset();
        session_destroy();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    elseif ($action === 'simpan_pemenang' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_kegiatan = (int)$_POST['id_kegiatan'];
        $juara_ke = (int)$_POST['juara_ke'];
        $tipe_pemenang = $_POST['tipe_pemenang'] ?? 'siswa';
        $id_siswa = null;
        $atau_kelas = null;
        if ($tipe_pemenang === 'siswa' && !empty($_POST['id_siswa'])) $id_siswa = (int)$_POST['id_siswa'];
        elseif ($tipe_pemenang === 'kelas' && !empty($_POST['atau_kelas'])) $atau_kelas = mysqli_real_escape_string($conn, $_POST['atau_kelas']);

        if ($id_kegiatan > 0 && $juara_ke > 0 && ($id_siswa !== null || $atau_kelas !== null)) {
            $query = "INSERT INTO pemenang_lomba (id_kegiatan, juara_ke, id_siswa, atau_kelas) VALUES (?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE id_siswa = VALUES(id_siswa), atau_kelas = VALUES(atau_kelas)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iiis", $id_kegiatan, $juara_ke, $id_siswa, $atau_kelas);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Data pemenang berhasil disimpan!", "success");
                buatLog($_SESSION['user_id'], 'Tambah Pemenang', 'Menambahkan juara ke-' . $juara_ke . ' untuk kegiatan ID: ' . $id_kegiatan);
            }
            else setNotification("Gagal menyimpan data pemenang: " . mysqli_error($conn), "error");
        } else setNotification("Data tidak lengkap. Gagal menyimpan pemenang.", "error");
    }

    elseif ($action === 'simpan_bagan' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_kegiatan = (int)$_POST['id_kegiatan'];
        $deskripsi_bagan = mysqli_real_escape_string($conn, $_POST['deskripsi_bagan']);
        $gambar_path = $_POST['currentBaganPath'] ?? '';
        if (isset($_FILES['gambarBagan']) && $_FILES['gambarBagan']['error'] == 0) {
            $target_dir = "uploads/bagan/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $image_name = "bagan_" . $id_kegiatan . '_' . time() . '_' . basename($_FILES["gambarBagan"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["gambarBagan"]["tmp_name"], $target_file)) {
                $file_path_to_delete_bagan = __DIR__ . '/' . $gambar_path;
                if ($gambar_path && file_exists($file_path_to_delete_bagan)) unlink($file_path_to_delete_bagan);
                $gambar_path = $target_file;
            } else setNotification("Gagal mengunggah gambar bagan.", "error");
        }
        if ($id_kegiatan > 0 && !empty($gambar_path) && $notification === null) {
            $query = "INSERT INTO bagan_pertandingan (id_kegiatan, path_gambar_bagan, deskripsi_bagan) 
                      VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE 
                      path_gambar_bagan = VALUES(path_gambar_bagan), deskripsi_bagan = VALUES(deskripsi_bagan)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iss", $id_kegiatan, $gambar_path, $deskripsi_bagan);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Data bagan berhasil disimpan!", "success");
                buatLog($_SESSION['user_id'], 'Update Bagan', 'Memperbarui bagan untuk kegiatan ID: ' . $id_kegiatan);
            }
            else setNotification("Gagal menyimpan data bagan: " . mysqli_error($conn), "error");
        } elseif ($id_kegiatan > 0 && $notification === null) {
            setNotification("Gagal menyimpan. Pastikan Anda mengunggah gambar bagan.", "error");
        }
    }

    elseif ($action === 'hapus_pemenang' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_pemenang = (int)$_POST['id_pemenang'];

        if ($id_pemenang > 0) {
            $query = "DELETE FROM pemenang_lomba WHERE id_pemenang = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $id_pemenang);

            if (mysqli_stmt_execute($stmt)) {
                setNotification("Data pemenang berhasil dihapus!", "success");
            } else {
                setNotification("Gagal menghapus data pemenang: " . mysqli_error($conn), "error");
            }
        } else {
            setNotification("ID Pemenang tidak valid.", "error");
        }
    }

    elseif ($action === 'simpan_agenda_sekolah' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $nama_agenda = mysqli_real_escape_string($conn, $_POST['namaAgenda']);
        $tanggal_agenda = mysqli_real_escape_string($conn, $_POST['tanggalMulaiAgenda']);
        $tanggal_selesai = !empty($_POST['tanggalSelesaiAgenda']) ? mysqli_real_escape_string($conn, $_POST['tanggalSelesaiAgenda']) : NULL;
        $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsiAgenda']);
        $id_panitia = $_SESSION['user_id'];
        $gambar_path = 'uploads/default.jpg';
        if (isset($_FILES['gambarAgenda']) && $_FILES['gambarAgenda']['error'] == 0) {
            $target_dir = "uploads/";
            $image_name = time() . '_' . basename($_FILES["gambarAgenda"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["gambarAgenda"]["tmp_name"], $target_file)) $gambar_path = $target_file;
            else setNotification("Gagal mengunggah gambar agenda.", "error");
        }
        if ($notification === null) {
            $query = "INSERT INTO agenda_sekolah (id_panitia, nama_agenda, tanggal_agenda, tanggal_selesai, deskripsi_agenda, gambar_agenda) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "isssss", $id_panitia, $nama_agenda, $tanggal_agenda, $tanggal_selesai, $deskripsi, $gambar_path);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Agenda sekolah berhasil ditambahkan!", "success");
                buatLog($id_panitia, 'Tambah Agenda', 'Menambahkan agenda: ' . $nama_agenda);
            } else setNotification("Gagal menambahkan agenda sekolah: " . mysqli_error($conn), "error");
        }
    }

    elseif ($action === 'update_agenda_sekolah' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_agenda = (int)$_POST['id_agenda'];
        $nama_agenda = mysqli_real_escape_string($conn, $_POST['namaAgenda']);
        $tanggal_agenda = mysqli_real_escape_string($conn, $_POST['tanggalMulaiAgenda']);
        $tanggal_selesai = !empty($_POST['tanggalSelesaiAgenda']) ? mysqli_real_escape_string($conn, $_POST['tanggalSelesaiAgenda']) : NULL;
        $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsiAgenda']);
        $gambar_path = $_POST['currentGambarAgenda'];
        if (isset($_FILES['gambarAgenda']) && $_FILES['gambarAgenda']['error'] == 0) {
            $target_dir = "uploads/";
            $image_name = time() . '_' . basename($_FILES["gambarAgenda"]["name"]);
            $target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES["gambarAgenda"]["tmp_name"], $target_file)) $gambar_path = $target_file;
            else setNotification("Gagal mengunggah gambar baru.", "error");
        }
        if ($notification === null) {
            $query = "UPDATE agenda_sekolah SET nama_agenda = ?, tanggal_agenda = ?, tanggal_selesai = ?, deskripsi_agenda = ?, gambar_agenda = ? WHERE id_agenda = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssssi", $nama_agenda, $tanggal_agenda, $tanggal_selesai, $deskripsi, $gambar_path, $id_agenda);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Agenda sekolah berhasil diperbarui!", "success");
                buatLog($_SESSION['user_id'], 'Update Agenda', 'Memperbarui agenda: ' . $nama_agenda);
            } else setNotification("Gagal memperbarui agenda sekolah: " . mysqli_error($conn), "error");
        }
    }

    elseif ($action === 'hapus_agenda_sekolah' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_agenda = (int)$_POST['id_agenda'];
        $query_get_nama = "SELECT nama_agenda FROM agenda_sekolah WHERE id_agenda = ?";
        $stmt_get_nama = mysqli_prepare($conn, $query_get_nama);
        mysqli_stmt_bind_param($stmt_get_nama, "i", $id_agenda);
        mysqli_stmt_execute($stmt_get_nama);
        $result_get_nama = mysqli_stmt_get_result($stmt_get_nama);
        $nama_agenda_deleted = "ID " . $id_agenda; 
        if ($row_nama = mysqli_fetch_assoc($result_get_nama)) {
            $nama_agenda_deleted = $row_nama['nama_agenda'];
        }
        mysqli_stmt_close($stmt_get_nama);

        $query_get_gambar = "SELECT gambar_agenda FROM agenda_sekolah WHERE id_agenda = ?";
        $stmt_get_gambar = mysqli_prepare($conn, $query_get_gambar);
        mysqli_stmt_bind_param($stmt_get_gambar, "i", $id_agenda);
        mysqli_stmt_execute($stmt_get_gambar);
        $result_get_gambar = mysqli_stmt_get_result($stmt_get_gambar);
        $row_gambar = mysqli_fetch_assoc($result_get_gambar);
        $gambar_to_delete = $row_gambar['gambar_agenda'] ?? null;
        $query = "DELETE FROM agenda_sekolah WHERE id_agenda = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_agenda);
        if (mysqli_stmt_execute($stmt)) {
            $file_path_to_delete = __DIR__ . '/' . $gambar_to_delete;
            if ($gambar_to_delete && file_exists($file_path_to_delete) && $gambar_to_delete !== 'uploads/default.jpg') unlink($file_path_to_delete);
            setNotification("Agenda sekolah berhasil dihapus!", "success");
            buatLog($_SESSION['user_id'], 'Hapus Agenda', 'Menghapus agenda: ' . $nama_agenda_deleted);
        } else setNotification("Gagal menghapus agenda sekolah.", "error");
    }

    elseif ($action === 'hapus_log' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
        $id_log = (int)$_POST['id_log'];
        if ($id_log > 0) {
            $query = "DELETE FROM log_aktivitas WHERE id_log = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $id_log);
            if (mysqli_stmt_execute($stmt)) {
                setNotification("Log aktivitas berhasil dihapus!", "success");
            } else {
                setNotification("Gagal menghapus log aktivitas.", "error");
            }
        }
    }
}


$page = 'forum';
if (isset($_SESSION['user_type'])) {
    if ($_SESSION['user_type'] === 'panitia') $page = 'homepagePengurus';
    elseif ($_SESSION['user_type'] === 'murid') $page = 'homepageMurid';
}
if (isset($_GET['page'])) {
    $allowed_pages_pengurus = ['homepagePengurus', 'kelolaClassmeet', 'editClassmeet', 'daftarMurid', 'ubahFotoAdmin', 'kelolaPemenang', 'kelolaBagan', 'kelolaAgenda', 'editAgenda', 'historiAktivitas'];
    $allowed_pages_murid = ['homepageMurid', 'pendaftaran', 'berhasil', 'lihatBagan', 'lihatPemenang', 'lihatAgenda'];
    $req_page = $_GET['page'];
    if (isset($_SESSION['user_type'])) {
        if ($_SESSION['user_type'] === 'panitia' && in_array($req_page, $allowed_pages_pengurus)) $page = $req_page;
        elseif ($_SESSION['user_type'] === 'murid' && in_array($req_page, $allowed_pages_murid)) $page = $req_page;
    }
}
$agenda_to_edit = null;
if ($page === 'editClassmeet' && isset($_GET['id_kegiatan']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
    $id_kegiatan_edit = (int)$_GET['id_kegiatan'];
    $query_edit = "SELECT id_kegiatan, nama_kegiatan, tanggal, tanggal_selesai, deskripsi, gambar FROM kegiatan WHERE id_kegiatan = ?";
    $stmt_edit = mysqli_prepare($conn, $query_edit);
    mysqli_stmt_bind_param($stmt_edit, "i", $id_kegiatan_edit);
    mysqli_stmt_execute($stmt_edit);
    $result_edit = mysqli_stmt_get_result($stmt_edit);
    if (mysqli_num_rows($result_edit) > 0) $agenda_to_edit = mysqli_fetch_assoc($result_edit);
}
$agenda_sekolah_to_edit = null;
if ($page === 'editAgenda' && isset($_GET['id_agenda']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'panitia') {
    $id_agenda_edit = (int)$_GET['id_agenda'];
    $query_edit = "SELECT id_agenda, nama_agenda, tanggal_agenda, tanggal_selesai, deskripsi_agenda, gambar_agenda FROM agenda_sekolah WHERE id_agenda = ?";
    $stmt_edit = mysqli_prepare($conn, $query_edit);
    mysqli_stmt_bind_param($stmt_edit, "i", $id_agenda_edit);
    mysqli_stmt_execute($stmt_edit);
    $result_edit = mysqli_stmt_get_result($stmt_edit);
    if (mysqli_num_rows($result_edit) > 0) $agenda_sekolah_to_edit = mysqli_fetch_assoc($result_edit);
}
$semua_kegiatan = [];
$semua_siswa = [];
$daftar_pemenang = [];
$siswa_grouped = []; 

if ($page === 'kelolaPemenang' || $page === 'lihatPemenang') {
    if ($page === 'kelolaPemenang') {
        $res_keg = mysqli_query($conn, "SELECT id_kegiatan, nama_kegiatan FROM kegiatan ORDER BY nama_kegiatan");
        while ($row = mysqli_fetch_assoc($res_keg)) $semua_kegiatan[] = $row;
        
        $res_sis = mysqli_query($conn, "SELECT id_siswa, nama_siswa, kelas FROM siswa ORDER BY kelas, nama_siswa");
        while ($row = mysqli_fetch_assoc($res_sis)) {
            $semua_siswa[] = $row;
            
            $jurusan = getJurusan($row['kelas']);
            $kelas = $row['kelas'];
            
            if (!isset($siswa_grouped[$jurusan])) {
                $siswa_grouped[$jurusan] = [];
            }
            if (!isset($siswa_grouped[$jurusan][$kelas])) {
                $siswa_grouped[$jurusan][$kelas] = [];
            }
            $siswa_grouped[$jurusan][$kelas][] = $row;
        }
    }
    $query_pemenang = "
        SELECT p.*, k.nama_kegiatan, s.nama_siswa, s.kelas 
        FROM pemenang_lomba p
        JOIN kegiatan k ON p.id_kegiatan = k.id_kegiatan
        LEFT JOIN siswa s ON p.id_siswa = s.id_siswa
        ORDER BY k.nama_kegiatan, p.juara_ke";
    $res_pem = mysqli_query($conn, $query_pemenang);
    while ($row = mysqli_fetch_assoc($res_pem)) $daftar_pemenang[$row['nama_kegiatan']][] = $row;
}
$semua_kegiatan_bagan = [];
$daftar_bagan = [];
if ($page === 'kelolaBagan') {
    $res_keg = mysqli_query($conn, "SELECT id_kegiatan, nama_kegiatan FROM kegiatan ORDER BY nama_kegiatan");
    while ($row = mysqli_fetch_assoc($res_keg)) $semua_kegiatan_bagan[] = $row;
    $query_bagan = "
        SELECT b.*, k.nama_kegiatan FROM bagan_pertandingan b
        JOIN kegiatan k ON b.id_kegiatan = k.id_kegiatan ORDER BY k.nama_kegiatan";
    $res_bagan = mysqli_query($conn, $query_bagan);
    while ($row = mysqli_fetch_assoc($res_bagan)) $daftar_bagan[] = $row;
}
$data_bagan_murid = [];
if ($page === 'lihatBagan') {
    $query_bagan_murid = "
        SELECT k.nama_kegiatan, b.path_gambar_bagan, b.deskripsi_bagan
        FROM bagan_pertandingan b
        JOIN kegiatan k ON b.id_kegiatan = k.id_kegiatan ORDER BY k.nama_kegiatan";
    $res_bagan_murid = mysqli_query($conn, $query_bagan_murid);
    while ($row = mysqli_fetch_assoc($res_bagan_murid)) $data_bagan_murid[] = $row;
}
$semua_agenda_sekolah = [];
if ($page === 'lihatAgenda') {
    $query_agenda = "SELECT id_agenda, nama_agenda, tanggal_agenda, tanggal_selesai, deskripsi_agenda, gambar_agenda FROM agenda_sekolah ORDER BY tanggal_agenda ASC";
    $res_agenda = mysqli_query($conn, $query_agenda);
    while ($row = mysqli_fetch_assoc($res_agenda)) $semua_agenda_sekolah[] = $row;
}
$semua_agenda_untuk_panitia = [];
if ($page === 'kelolaAgenda') {
    $query_kegiatan_panitia = "SELECT id_agenda, nama_agenda, tanggal_agenda, tanggal_selesai, deskripsi_agenda FROM agenda_sekolah ORDER BY tanggal_agenda DESC";
    $result_kegiatan_panitia = mysqli_query($conn, $query_kegiatan_panitia);
    while ($k = mysqli_fetch_assoc($result_kegiatan_panitia)) $semua_agenda_untuk_panitia[] = $k;
}

$data_histori = [];
if ($page === 'historiAktivitas') {
    $role_filter = "";
    if (isset($_SESSION['panitia_role'])) {
        if ($_SESSION['panitia_role'] === 'classmeet') {
            $role_filter = "AND (l.aksi LIKE '%Classmeet%' OR l.aksi LIKE '%Bagan%' OR l.aksi LIKE '%Pemenang%')";
        } elseif ($_SESSION['panitia_role'] === 'agenda') {
            $role_filter = "AND (l.aksi LIKE '%Agenda%')";
        }
    }
    
    $query_histori = "SELECT l.*, p.nama_panitia 
                      FROM log_aktivitas l 
                      LEFT JOIN panitia p ON l.id_panitia = p.id_panitia 
                      WHERE 1=1 $role_filter
                      ORDER BY l.timestamp DESC LIMIT 100"; 
    $res_histori = mysqli_query($conn, $query_histori);
    if ($res_histori) {
        while ($row = mysqli_fetch_assoc($res_histori)) {
            $data_histori[] = $row;
        }
    }
}


$murid_per_jurusan = [];
if ($page === 'daftarMurid') {
    $query_pendaftar = "
        SELECT 
            s.nama_siswa, 
            s.kelas, 
            k.nama_kegiatan 
        FROM 
            pendaftaran p
        JOIN 
            siswa s ON p.id_siswa = s.id_siswa
        JOIN 
            kegiatan k ON p.id_kegiatan = k.id_kegiatan
        ORDER BY 
            s.kelas, k.nama_kegiatan, s.nama_siswa
    ";
    $res_pendaftar = mysqli_query($conn, $query_pendaftar);

    if (mysqli_num_rows($res_pendaftar) > 0) {
        while ($pendaftar = mysqli_fetch_assoc($res_pendaftar)) {
            $jurusan = getJurusan($pendaftar['kelas']);
            $kelas = $pendaftar['kelas'];
            if (!isset($murid_per_jurusan[$jurusan])) $murid_per_jurusan[$jurusan] = [];
            if (!isset($murid_per_jurusan[$jurusan][$kelas])) $murid_per_jurusan[$jurusan][$kelas] = [];
            $murid_per_jurusan[$jurusan][$kelas][] = [
                'nama_siswa' => $pendaftar['nama_siswa'],
                'nama_kegiatan' => $pendaftar['nama_kegiatan']
            ];
        }
        ksort($murid_per_jurusan);
        foreach ($murid_per_jurusan as $jurusan => &$data_kelas) {
            ksort($data_kelas);
        }
        unset($data_kelas);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Kegiatan Sekolah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif; 
        }

        body,
        html {
            height: 100%;
            width: 100%;
            overflow-x: hidden; 
            transition: background 0.5s ease, color 0.5s ease;
        }

        body {
            color: #333;
        }

        body.theme-murid-light {
            background: linear-gradient(180deg, #ffffff 0%, #f1c40f 100%);
            color: #333;
        }
        body.theme-murid-dark {
            background: linear-gradient(135deg, #000000 0%, #11998e 100%);
            color: #f0f0f0;
        }

        body.theme-panitia-light {
            background: linear-gradient(180deg, #f1c40f 0%, #ffffff 100%);
            color: #333;
        }
        body.theme-panitia-dark {
            background: linear-gradient(135deg, #000000 0%, #4b6cb7 50%, #182848 100%);
            color: #f0f0f0;
        }

        body.dark-mode h2, 
        body.dark-mode h3, 
        body.dark-mode h4,
        body.dark-mode p,
        body.dark-mode label,
        body.dark-mode .winner-item-admin p {
            color: #ffffff !important;
        }

        body.dark-mode .home-box,
        body.dark-mode .panitia-home-box,
        body.dark-mode .page-container-murid,
        body.dark-mode .kelola-agenda-box,
        body.dark-mode .edit-agenda-box,
        body.dark-mode .kelola-bagan-box,
        body.dark-mode .daftar-murid-container,
        body.dark-mode .kelola-pemenang-box,
        body.dark-mode .ubah-foto-box,
        body.dark-mode .berhasil-box,
        body.dark-mode .histori-container,
        body.dark-mode .item-kegiatan,
        body.dark-mode .bagan-item,
        body.dark-mode .kegiatan-item-panitia,
        body.dark-mode .kelas-group-content,
        body.dark-mode .winner-item-admin,
        body.dark-mode .histori-table th,
        body.dark-mode .histori-table td {
            background: rgba(30, 30, 30, 0.9) !important;
            color: #fff !important;
            border-color: #555 !important;
        }

        body.dark-mode .kelola-agenda-box .right-panel {
            background: rgba(45, 45, 45, 0.95) !important;
            color: #fff !important;
            border-color: #555 !important;
            border-radius: 20px !important; 
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
        }

        body.dark-mode .histori-table th {
            background: #444 !important;
        }

        body.dark-mode .murid-card {
            background: transparent;
            border-bottom: 1px solid #555;
            color: #fff;
        }
        body.dark-mode .murid-card span {
            background: #555;
            color: #fff;
        }

        body.dark-mode input[type="text"],
        body.dark-mode input[type="date"],
        body.dark-mode input[type="password"],
        body.dark-mode select,
        body.dark-mode textarea {
            background: #444;
            color: #fff;
            border: 1px solid #666;
        }

        #notification {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 25px 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            font-size: 18px;
            font-weight: bold;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease, transform 0.3s ease;
            transform: translateY(20px);
            max-width: 90%; 
        }

        #notification.show {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        #notification.success {
            background-color: #f1c40f;
            color: #27ae60;
            border: 2px solid #27ae60;
        }

        #notification.error {
            background-color: #e74c3c;
            color: white;
            border: 2px solid #c0392b;
        }

        .container {
            min-height: 100vh;
            width: 100%; 
            display: none;
            justify-content: center;
            align-items: center;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 0.5s ease;
            position: relative;
            padding: 20px; 
        }

        .active {
            display: flex;
            opacity: 1;
        }

        .login-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 350px;
            max-width: 90%; 
            transform: translateY(20px);
            transition: transform 0.5s ease;
        }

        .active .login-box {
            transform: translateY(0);
        }

        .login-box .logo-pair {
            display: flex;
            justify-content: center;
            gap: 20px;
            align-items: center; 
        }

        .login-box .logo-pair img {
            width: 100px;
            max-width: 40%; 
            margin-bottom: 15px;
            transition: transform 0.3s ease;
        }
        
        .login-box .logo-pair .logo-smk {
            width: 70px !important;
        }

        .login-box .logo-pair img:hover {
            transform: scale(1.1);
        }

        h2 {
            font-size: 26px;
            font-weight: bold;
            color: #e74c3c;
            margin-bottom: 25px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-input {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 30px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: white;
            background: #f08080;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            background: #e06b6b;
            box-shadow: 0 0 10px rgba(240, 128, 128, 0.5);
        }

        .form-input::placeholder {
            color: white;
            opacity: 0.8;
        }

        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            padding-right: 40px; 
        }

        .toggle-password-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: white;
            z-index: 10;
            font-size: 16px; 
        }

        .toggle-password-icon:hover {
            color: #eee;
        }

        .btn {
            display: inline-block;
            width: 45%;
            margin: 10px 5px;
            padding: 12px;
            border: none;
            border-radius: 30px;
            background: #f08080;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .btn:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .btn:active {
            transform: translateY(0);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-batal-login {
            background: #333;
        }
        .btn-batal-login:hover {
            background: #555;
        }

        .home-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            width: 70%;
            max-width: 700px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transform: scale(0.9);
            transition: transform 0.5s ease;
        }

        .active .home-box {
            transform: scale(1);
        }


        .home-logo {
            width: 120px;
            animation: float 3s ease-in-out infinite;
        }

        .home-logo-osis {
            width: 120px;
            animation: float 3s ease-in-out infinite;
        }

        .logo-header-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 50px; 
            margin-bottom: 20px; 
            width: 100%;
            max-width: 700px; 
            padding: 0 20px; 
        }

        #homepageMurid.container {
            flex-direction: column;
        }


        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .home-box h3 {
            font-size: 18px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .homepage-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .home-btn,
        .panitia-home-btn,
        .logout-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 30px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }

        .home-btn,
        .panitia-home-btn {
            background: #f08080;
        }

        .home-btn.agenda-sekolah {
            background: #3498db;
        }
        .home-btn.agenda-sekolah:hover {
            background: #2980b9;
        }

        .home-btn.bagan {
            background: #2ecc71;
        }

        .home-btn.bagan:hover {
            background: #27ae60;
        }

        .home-btn.pemenang {
            background: #f39c12;
        }

        .home-btn.pemenang:hover {
            background: #e67e22;
        }

        .logout-btn {
            background: #333;
        }

        .home-btn:hover,
        .panitia-home-btn:hover,
        .logout-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .home-btn:hover,
        .panitia-home-btn:hover {
            background: #e06b6b;
        }

        .panitia-home-btn.agenda {
            background-color: #2ecc71;
        }
        .panitia-home-btn.agenda:hover {
            background-color: #27ae60;
        }

        .logout-btn:hover {
            background: #555;
        }

        .panitia-home-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px 60px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 800px;
            text-align: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
        }

        .active .panitia-home-box {
            transform: scale(1);
        }

        .panitia-home-box p {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .logo-container {
            position: absolute;
            top: 20px;
            left: 20px;
        }

        .logo-container img {
            width: 150px;
            transition: transform 0.3s ease;
        }

        .logo-container img:hover {
            transform: scale(1.05);
        }

        #pendaftaran,
        #lihatAgenda {
            position: relative;
            flex-direction: column;
            padding: 50px 20px; 
        }

        .header-pendaftaran {
            color: white;
            font-size: 2.5em;
            font-weight: bold;
            text-align: center;
            margin-bottom: 50px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
            background-color: rgba(0, 0, 0, 0.3);
            padding: 10px;
            border-radius: 10px;
        }

        .grid-kegiatan {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 30px;
            width: 100%;
            max-width: 1200px;
        }

        .item-kegiatan {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            transform: translateY(20px);
            opacity: 0;
        }

        .item-kegiatan-inner {
            display: flex;
            align-items: center;
            width: 100%;
        }

        .active .item-kegiatan {
            transform: translateY(0);
            opacity: 1;
        }

        .item-kegiatan:nth-child(1) { transition-delay: 0.1s; }
        .item-kegiatan:nth-child(2) { transition-delay: 0.2s; }
        .item-kegiatan:nth-child(3) { transition-delay: 0.3s; }
        .item-kegiatan:nth-child(4) { transition-delay: 0.4s; }
        .item-kegiatan:nth-child(5) { transition-delay: 0.5s; }
        .item-kegiatan:nth-child(6) { transition-delay: 0.6s; }

        .item-kegiatan:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .item-kegiatan .gambar-lingkaran {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 20px;
            border: 4px solid #f08080;
            transition: transform 0.3s ease;
            flex-shrink: 0;
        }

        .item-kegiatan:hover .gambar-lingkaran {
            transform: scale(1.1);
        }

        .item-kegiatan .info-kegiatan {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            width: 100%; 
            min-width: 0; 
        }

        .item-kegiatan h4 {
            font-size: 1.5em;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
            word-break: break-word; 
        }

        .item-kegiatan p {
            font-size: 1em;
            color: #555;
            margin-bottom: 10px;
            word-break: break-word; 
        }

        #lihatBagan,
        #lihatPemenang {
            flex-direction: column;
            padding: 50px 20px; 
            justify-content: flex-start;
        }

        .page-container-murid {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 1000px;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
            max-height: 90vh;
            overflow-y: auto;
        }

        .active .page-container-murid {
            transform: scale(1);
        }

        .page-container-murid h2 {
            color: #333;
            margin-bottom: 30px;
            border-bottom: 3px solid #f08080;
            padding-bottom: 10px;
            text-align: center; 
        }

        .bagan-item {
            width: 100%;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
        }

        .bagan-item h3 {
            color: #e74c3c;
            margin-bottom: 15px;
            font-size: 1.8em;
        }

        .bagan-item p {
            font-size: 1.1em;
            color: #555;
            margin-bottom: 20px;
        }

        .bagan-item .gambar-bagan {
            width: 100%;
            max-width: 800px;
            height: auto;
            border-radius: 8px;
            border: 2px solid #eee;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .bagan-item .gambar-bagan:hover {
            transform: scale(1.02);
        }

        .winner-group {
            width: 100%;
            margin-bottom: 20px;
        }

        .winner-group h3 {
            color: #f08080;
            border-bottom: 2px solid #f08080;
            padding-bottom: 5px;
            margin-bottom: 10px;
            font-size: 1.6em;
        }

        .winner-item-admin {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 8px;
            border-left: 5px solid #f39c12;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap; 
            gap: 10px; 
        }

        .winner-info {
            flex-grow: 1;
            min-width: 200px; 
        }

        .winner-item-admin p {
            margin: 0;
            font-size: 1.2em;
            color: #333;
        }

        .winner-item-admin span {
            font-size: 1em;
            color: #555;
        }

        .form-delete-winner {
            margin-left: 10px;
            flex-shrink: 0; 
        }

        .btn-delete-winner {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .btn-delete-winner:hover {
            background: #c82333;
        }

        .btn-join {
            padding: 10px 25px;
            border: none;
            border-radius: 20px;
            background: #f08080;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-join:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-kembali-homepage {
            margin-top: 40px;
            padding: 15px 30px;
            border: none;
            border-radius: 30px;
            background: #f08080;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }

        .btn-kembali-homepage:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        #berhasil {
            position: relative;
        }

        .berhasil-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 60px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 60%;
            max-width: 700px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
        }

        .active .berhasil-box {
            transform: scale(1);
        }

        .berhasil-box p {
            font-size: 20px;
            font-style: italic;
            color: #333;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .berhasil-btn {
            padding: 15px 30px;
            border: none;
            border-radius: 30px;
            background: #f08080;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .berhasil-btn:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .kelola-agenda-box {
            background: rgba(255, 255, 255, 0.9);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 80%;
            max-width: 1000px;
            display: flex;
            align-items: flex-start;
            gap: 30px;
            transform: scale(0.9);
            transition: transform 0.5s ease;
            flex-direction: row-reverse;
        }

        .active .kelola-agenda-box {
            transform: scale(1);
        }

        .kelola-agenda-box .left-panel {
            flex: 2;
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0; 
        }

        .kelola-agenda-box .right-panel {
            flex: 1;
            text-align: center;
            min-width: 200px; 
            padding: 20px;
            border-radius: 20px; 
        }

        .btn-tambah-kegiatan {
            background: #f08080;
            color: white;
            padding: 20px;
            border: none;
            border-radius: 30px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            text-align: center;
        }

        .btn-tambah-kegiatan:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .kelola-agenda-box h2 {
            font-size: 32px;
            color: black;
            margin-bottom: 20px;
        }

        .kelola-agenda-box .profile {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .kelola-agenda-box .profile-pic {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 4px solid #f08080;
            margin-bottom: 10px;
            transition: transform 0.3s ease;
            object-fit: cover;
        }

        .kelola-agenda-box .profile-pic:hover {
            transform: scale(1.1);
        }

        .kelola-agenda-box .profile h3 {
            font-size: 24px;
            color: black;
            margin-bottom: 20px;
            word-break: break-word; 
        }

        #editClassmeet,
        #editAgenda,
        #kelolaBagan {
            background-color: transparent; 
            background-image: none; 
            padding: 50px 20px; 
            flex-direction: column;
        }

        .edit-agenda-box,
        .kelola-bagan-box {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 80%;
            max-width: 700px;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
        }

        .active .edit-agenda-box,
        .active .kelola-bagan-box {
            transform: scale(1);
        }

        .edit-agenda-box h2,
        .kelola-bagan-box h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center; 
        }

        .form-edit-agenda,
        .form-kelola-bagan {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-edit-agenda label,
        .form-kelola-bagan label {
            font-weight: bold;
            color: #555;
        }

        .form-edit-agenda input[type="text"],
        .form-edit-agenda input[type="date"],
        .form-edit-agenda input[type="file"],
        .form-edit-agenda textarea,
        .form-edit-agenda select,
        .form-kelola-bagan input[type="file"],
        .form-kelola-bagan textarea,
        .form-kelola-bagan select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s;
            background-color: #fff;
        }

        .form-edit-agenda input[type="text"]:focus,
        .form-edit-agenda input[type="date"]:focus,
        .form-edit-agenda input[type="file"]:focus,
        .form-edit-agenda textarea:focus,
        .form-edit-agenda select:focus,
        .form-kelola-bagan input[type="file"]:focus,
        .form-kelola-bagan textarea:focus,
        .form-kelola-bagan select:focus {
            border-color: #f08080;
            outline: none;
            box-shadow: 0 0 10px rgba(240, 128, 128, 0.5);
        }

        .preview-gambar-bagan {
            max-width: 200px;
            height: auto;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin-top: 10px;
            display: none;
        }

        .btn-group-edit {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            width: 100%;
            gap: 15px; 
        }

        .btn-edit-agenda {
            width: 48%;
            padding: 15px;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            text-align: center;
        }

        .btn-simpan {
            background: #f08080;
            color: white;
        }

        .btn-simpan:hover {
            background: #e06b6b;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-batal {
            background: #ccc;
            color: black;
        }

        .btn-batal:hover {
            background: #bbb;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        #daftarMurid {
            background-size: cover;
            background-position: center;
            flex-direction: column;
            padding: 20px;
            position: relative;
        }

        .daftar-murid-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 900px;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
            max-height: 90vh;
        }

        .active .daftar-murid-container {
            transform: scale(1);
        }

        .daftar-murid-container .header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f08080;
            padding-bottom: 15px;
            flex-wrap: wrap; 
        }

        .daftar-murid-container .header .profile-header {
            display: flex;
            align-items: center;
            flex-grow: 1; 
            min-width: 250px; 
        }

        .daftar-murid-container .header .profile-header h2 {
            color: #333;
            margin-bottom: 0;
            font-size: 1.5em; 
        }

        .daftar-murid-container .header .profile-pic {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 3px solid #f08080;
            margin-right: 15px;
            transition: transform 0.3s ease;
            object-fit: cover;
        }

        .daftar-murid-container .header .profile-pic:hover {
            transform: scale(1.1);
        }

        .daftar-murid-container .header .smk-logo {
            width: 60px;
            transition: transform 0.3s ease;
            flex-shrink: 0; 
        }

        .daftar-murid-container .header .smk-logo:hover {
            transform: scale(1.1);
        }

        .tab-navigation {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }

        .tab-button {
            padding: 10px 18px;
            border: none;
            background-color: #f0f0f0;
            color: #555;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px 8px 0 0;
        }

        .tab-button:hover {
            background-color: #e0e0e0;
        }

        .tab-button.active {
            background-color: var(--jurusan-color, #f08080);
            color: white;
        }
        
        .tab-button-histori {
            background-color: #ddd;
            color: #333;
        }
        .tab-button-histori.active {
            background-color: #9b59b6;
            color: white;
        }

        .tab-content-container {
            width: 100%;
            overflow-y: auto;
            max-height: 55vh;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 8px;
        }

        .tab-pane {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .kelas-group-box {
            margin-bottom: 20px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #ddd;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .kelas-group-header {
            padding: 12px 15px;
            color: white;
            font-size: 1.1em;
        }

        .kelas-group-content {
            padding: 15px;
            background: #fff;
        }

        .murid-card {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 16px;
            display: flex; 
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap; 
        }
        .murid-card strong {
            flex-grow: 1; 
            min-width: 150px; 
            word-break: break-word; 
        }
        .murid-card span {
            font-size: 0.9em;
            color: #555;
            background: #f0f0f0;
            padding: 3px 8px;
            border-radius: 10px;
            text-align: right;
            flex-shrink: 0; 
        }

        .murid-card:last-child {
            border-bottom: none;
        }

        .btn-kembali-kelola-agenda {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            background: #333;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .button-container-kelola {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            width: 100%;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-cek-murid,
        .btn-kelola-pemenang,
        .btn-kelola-bagan,
        .btn-kembali-homepage-kelola {
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            text-align: center;
            flex-grow: 1; 
            flex-basis: 200px; 
        }

        .btn-cek-murid { background: #ff6b6b; }
        .btn-cek-murid:hover { background: #ff5252; transform: translateY(-3px); }
        .btn-kelola-pemenang { background: #f39c12; }
        .btn-kelola-pemenang:hover { background: #e67e22; transform: translateY(-3px); }
        .btn-kelola-bagan { background: #2ecc71; }
        .btn-kelola-bagan:hover { background: #27ae60; transform: translateY(-3px); }
        .btn-kembali-homepage-kelola { background: #4a00e0; }
        .btn-kembali-homepage-kelola:hover { background: #3a00b0; transform: translateY(-3px); }

        #ubahFotoAdmin {
            background-size: cover;
            background-position: center;
            padding: 50px 20px; 
            flex-direction: column;
        }

        .ubah-foto-box {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 80%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            align-items: center;
            transform: scale(0.9);
            transition: transform 0.5s ease;
        }

        .active .ubah-foto-box {
            transform: scale(1);
        }

        .ubah-foto-box h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center; 
        }

        .preview-foto {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 4px solid #f08080;
            margin-bottom: 20px;
            object-fit: cover;
            display: block;
        }

        .form-ubah-foto {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-ubah-foto label {
            font-weight: bold;
            color: #555;
        }

        .form-ubah-foto input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #ddd;
            border-radius: 10px;
            font-size: 16px;
            background-color: #f9f9f9;
            transition: border-color 0.3s;
        }

        .form-ubah-foto input[type="file"]:focus {
            border-color: #f08080;
            outline: none;
        }

        .btn-group-foto {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            width: 100%;
            gap: 15px; 
        }

        .btn-ubah-foto {
            width: 48%;
            padding: 15px;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            text-align: center;
        }

        .btn-simpan-foto { background: #f08080; color: white; }
        .btn-simpan-foto:hover { background: #e06b6b; transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2); }
        .btn-batal-foto { background: #ccc; color: black; }
        .btn-batal-foto:hover { background: #bbb; transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2); }
        .btn-ubah-foto-profil {
            background: #4a90e2;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }

        .btn-ubah-foto-profil:hover {
            background: #357ae8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        #kelolaPemenang {
            flex-direction: column;
            padding: 40px 20px; 
            background-size: cover;
            background-position: center;
        }

        .kelola-pemenang-box {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 900px;
            display: flex;
            gap: 30px;
        }

        .kelola-pemenang-box .form-panel {
            flex: 1;
            min-width: 250px; 
        }

        .kelola-pemenang-box .list-panel {
            flex: 1.5;
            max-height: 60vh;
            overflow-y: auto;
            min-width: 250px; 
        }

        .kelola-pemenang-box h2 {
            color: #333;
            margin-bottom: 20px;
        }

        .form-pemenang {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-pemenang label {
            font-weight: bold;
            color: #555;
        }

        .form-pemenang select,
        .form-pemenang input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
        }

        .radio-group label {
            font-weight: normal;
            margin-right: 15px;
            display: inline-block; 
            margin-bottom: 5px; 
        }

        #input_siswa,
        #input_kelas {
            display: none;
            margin-top: 10px;
        }

        .winner-list-admin {
            margin-top: 15px;
        }
        
        #forum,
        #murid,
        #pengurus,
        #pengurus_choice {
            background-image: url('smk_logo.jpg');
        }

        @media (max-width: 1200px) and (min-width: 769px) {
            .grid-kegiatan {
                grid-template-columns: 1fr 1fr;
                max-width: 900px;
            }
        }

        @media (max-width: 768px) {
            .container { padding: 15px; }
            .grid-kegiatan { grid-template-columns: 1fr; gap: 20px; }
            .home-box, .panitia-home-box, .kelola-agenda-box, .ubah-foto-box, .daftar-murid-container, .kelola-pemenang-box, .kelola-bagan-box, .page-container-murid, .berhasil-box, .edit-agenda-box, .histori-container {
                width: 95%; padding: 20px; max-height: none; margin: 0; 
            }
            .kelola-agenda-box { flex-direction: column; gap: 20px; }
            .kelola-agenda-box .left-panel, .kelola-agenda-box .right-panel { width: 100%; }
            .kelola-agenda-box .right-panel { border-bottom: 2px solid #f08080; padding-bottom: 20px; margin-bottom: 20px; }
            .button-container-kelola { flex-direction: column; gap: 15px; }
            .btn-cek-murid, .btn-kelola-pemenang, .btn-kelola-bagan, .btn-kembali-homepage-kelola { width: 100%; margin: 5px 0; flex-basis: auto; }
            .btn, .btn-ubah-foto { width: 100%; margin: 5px 0; }
            .btn-group-foto { flex-direction: column; gap: 15px; }
            .logo-header-container { gap: 20px; }
            .home-logo, .home-logo-osis { width: 80px; }
            .kelola-pemenang-box { flex-direction: column; }
            .login-box { width: 90%; max-width: 350px; padding: 25px; }
            #pendaftaran, #lihatAgenda, #lihatBagan, #lihatPemenang, #kelolaPemenang, #editClassmeet, #editAgenda, #kelolaBagan, #ubahFotoAdmin, #daftarMurid, #historiAktivitas { padding: 20px; }
            .btn-group-edit { flex-direction: column; gap: 10px; }
            .btn-edit-agenda { width: 100%; }
            .item-kegiatan-inner { flex-direction: column; align-items: center; text-align: center; }
            .item-kegiatan .gambar-lingkaran { margin-right: 0; margin-bottom: 15px; }
            .item-kegiatan .info-kegiatan { align-items: center; }
            .daftar-murid-container .header { flex-direction: column; align-items: center; gap: 10px; text-align: center; }
            .daftar-murid-container .header .profile-header { flex-direction: column; }
            .daftar-murid-container .header .profile-pic { margin-right: 0; margin-bottom: 10px; }
            .tab-button { padding: 8px 12px; font-size: 14px; }
            h2, .header-pendaftaran { font-size: 1.8em; }
            .panitia-home-box p { font-size: 20px; }
            .histori-table { display: block; overflow-x: auto; }
        }

        @media (max-width: 480px) {
            .container { padding: 10px; }
            .login-box { padding: 20px; }
            .home-box, .panitia-home-box, .kelola-agenda-box, .ubah-foto-box, .daftar-murid-container, .kelola-pemenang-box, .kelola-bagan-box, .page-container-murid, .berhasil-box, .edit-agenda-box, .histori-container { padding: 15px; }
            h2, .header-pendaftaran { font-size: 1.5em; margin-bottom: 20px; }
            .home-box h3 { font-size: 16px; }
            .panitia-home-box p { font-size: 18px; }
            .item-kegiatan h4 { font-size: 1.2em; }
            .homepage-btn-group { flex-direction: column; gap: 10px; width: 100%; }
            .home-btn, .panitia-home-btn, .logout-btn, .panitia-home-btn-group form, .homepage-btn-group form { width: 100%; margin: 0; }
            .logout-btn { width: 100%; }
            .btn { width: 90%; }
            .kegiatan-item-panitia { flex-direction: column; align-items: flex-start; gap: 10px; }
            .kegiatan-actions-panitia { flex-direction: column; width: 100%; margin-top: 10px; gap: 8px; }
            .kegiatan-actions-panitia form, .kegiatan-actions-panitia .btn-edit-kegiatan { width: 100%; margin: 0; }
            .btn-edit-kegiatan, .btn-hapus-kegiatan { width: 100%; justify-content: center; }
            .btn-group-edit, .btn-group-foto { gap: 10px; }
            .btn-edit-agenda, .btn-ubah-foto { width: 100%; padding: 12px; }
        }

        .daftar-kegiatan-panitia {
            width: 100%;
            overflow-y: auto;
            margin-top: 20px;
            padding-right: 10px;
        }

        .kegiatan-item-panitia {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            flex-wrap: wrap; 
            gap: 10px;
        }

        .kegiatan-item-panitia:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .kegiatan-info-panitia {
            flex: 1;
            text-align: left;
            min-width: 200px; 
            word-break: break-word; 
        }

        .kegiatan-info-panitia h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .kegiatan-info-panitia p {
            color: #666;
            font-size: 0.9em;
            margin: 0;
        }

        .kegiatan-actions-panitia {
            display: flex;
            gap: 10px;
            flex-wrap: wrap; 
            flex-shrink: 0; 
        }

        .btn-edit-kegiatan,
        .btn-hapus-kegiatan {
            color: white;
            border: none;
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-edit-kegiatan { background: #007bff; }
        .btn-edit-kegiatan:hover { background: #0056b3; transform: scale(1.05); }
        .btn-hapus-kegiatan { background: #dc3545; }
        .btn-hapus-kegiatan:hover { background: #c82333; transform: scale(1.05); }

        #historiAktivitas {
            flex-direction: column;
            padding: 50px 20px;
            justify-content: flex-start;
            align-items: center;
        }

        .histori-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 1000px;
            display: flex;
            flex-direction: column;
            align-items: center;
            max-height: 90vh;
        }

        .histori-container h2 {
            color: #333;
            margin-bottom: 30px;
            border-bottom: 3px solid #f08080;
            padding-bottom: 10px;
            text-align: center;
        }

        .histori-table-wrapper {
            width: 100%;
            overflow-y: auto; 
            max-height: 60vh; 
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .histori-table {
            width: 100%;
            border-collapse: collapse;
        }

        .histori-table th,
        .histori-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
            border-left: none;
            border-right: none;
        }

        .histori-table th {
            background-color: #f2f2f2;
            color: #333;
            font-size: 1.1em;
            position: sticky; 
            top: 0;
            z-index: 1;
        }
        
        .histori-table tr:hover {
            background-color: #f9f9f9;
        }

        .histori-table td {
            font-size: 1em;
            color: #555;
            word-break: break-word;
        }
         .histori-table .col-timestamp { width: 180px; min-width: 180px; }
         .histori-table .col-panitia { width: 150px; min-width: 150px; }
         .histori-table .col-aksi { width: 130px; min-width: 130px; }
         .histori-table .col-deskripsi { min-width: 250px; }
         .histori-table .col-opsi { width: 80px; min-width: 80px; text-align: center; }

        .btn-hapus-log {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-hapus-log:hover {
            background: #c82333;
        }

        #theme-toggle {
            position: fixed;
            bottom: 30px;
            left: 30px; 
            right: auto;
            background-color: #000;
            color: #fff;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: none; 
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
            transition: transform 0.3s ease, background 0.3s;
            z-index: 9999;
        }
        #theme-toggle:hover {
            transform: scale(1.1);
            background-color: #333;
        }
        #theme-toggle i {
            font-size: 24px;
        }
        
    </style>
</head>

<body>
    <div id="notification"></div>
    
    <div id="theme-toggle" onclick="toggleTheme()">
        <i class="fas fa-moon"></i>
    </div>

    
    <div id="forum" class="container <?php echo ($page === 'forum') ? 'active' : ''; ?>">
        <div class="login-box">
            <div class="logo-pair">
                <img src="osissmk1.jpg" alt="Logo OSIS" class="logo-osis">
                <img src="logosmk1.png" alt="Logo SMK 1" class="logo-smk">
            </div>
            <h2>FORUM LOGIN</h2>
            <button class="btn" style="width:100%;" onclick="toggleLogin('murid')">LOGIN MURID</button>
            <button class="btn" style="width:100%;" onclick="toggleLogin('pengurus_choice')">LOGIN PENGURUS</button>
        </div>
    </div>

    
    <div id="murid" class="container">
        <div class="login-box">
            <h2>FORUM MURID</h2>
            <form id="loginFormMurid" method="POST" action="">
                <input type="hidden" name="action" value="login_murid">
                <div class="form-group"><input type="text" id="nama_murid_login" name="nama" class="form-input" placeholder="NAMA" required></div>
                <div class="form-group"><input type="text" id="kelas_murid_login" name="kelas" class="form-input" placeholder="KELAS DAN JURUSAN" required></div>
                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="password_murid_login" name="password" class="form-input" placeholder="PASSWORD" required>
                        <i class="fas fa-eye toggle-password-icon" onclick="togglePasswordVisibility('password_murid_login', this)"></i>
                    </div>
                </div>
                <button type="submit" class="btn">LOGIN</button>
                <button type="button" class="btn btn-batal-login" onclick="toggleLogin('forum')">BATAL</button>
            </form>
        </div>
    </div>
    
    <div id="pengurus_choice" class="container">
        <div class="login-box">
            <div class="logo-pair">
                <img src="osissmk1.jpg" alt="Logo OSIS" class="logo-osis">
                <img src="logosmk1.png" alt="Logo SMK 1" class="logo-smk">
            </div>
            <h2>PILIH LOGIN</h2>
            <button class="btn" style="width:100%; margin-bottom: 10px; background-color: #2ecc71;" onclick="openPanitiaLogin('agenda')">LOGIN AGENDA SEKOLAH</button>
            <button class="btn" style="width:100%; margin-bottom: 10px; background-color: #f39c12;" onclick="openPanitiaLogin('classmeet')">LOGIN LOMBA CLASSMEET</button>
            <button type="button" class="btn btn-batal-login" style="width:100%;" onclick="toggleLogin('forum')">KEMBALI</button>
        </div>
    </div>

    
    <div id="pengurus" class="container">
        <div class="login-box">
            <h2 id="panitiaLoginTitle">LOGIN PENGURUS</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="login_panitia">
                <input type="hidden" name="login_context" id="loginContext" value="">
                <div class="form-group"><input type="text" id="nama_panitia_login" name="nama" class="form-input" placeholder="NAMA" required></div>
                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="password_panitia_login" name="password" class="form-input" placeholder="PASSWORD" required>
                        <i class="fas fa-eye toggle-password-icon" onclick="togglePasswordVisibility('password_panitia_login', this)"></i>
                    </div>
                </div>
                <button type="submit" class="btn">LOGIN</button>
                <button type="button" class="btn btn-batal-login" onclick="toggleLogin('pengurus_choice')">BATAL</button>
            </form>
        </div>
    </div>

    
    <div id="homepageMurid" class="container <?php echo ($page === 'homepageMurid') ? 'active' : ''; ?>">
        <div class="logo-header-container">
            <img src="osissmk1.jpg" alt="Logo OSIS" class="home-logo-osis">
            <img src="logosmk1.png" alt="Logo SMK 1" class="home-logo">
        </div>

        <div class="home-box">
            <h3>HOREYY!!! Selamat datang di website agenda kegiatan SMKN 1 Kota Bekasi.<br>
                Anda diharapkan untuk mengikuti kegiatan yang kami selenggarakan.</h3>
            <div class="homepage-btn-group">
                <a href="?page=pendaftaran" class="home-btn">LIHAT JADWAL CLASSMEET</a>
                <a href="?page=lihatAgenda" class="home-btn agenda-sekolah">LIHAT AGENDA SEKOLAH</a>
                <a href="?page=lihatBagan" class="home-btn bagan">LIHAT BAGAN</a>
                <a href="?page=lihatPemenang" class="home-btn pemenang">LIHAT PEMENANG</a>
                <form method="POST" style="margin:0;"><input type="hidden" name="action" value="logout"><button type="submit" class="logout-btn">LOGOUT</button></form>
            </div>
        </div>
    </div>

    
    <div id="homepagePengurus" class="container <?php echo ($page === 'homepagePengurus') ? 'active' : ''; ?>">
        <div class="logo-container"><img src="logosmk1.png" alt="Logo SMK 1"></div>
        <div class="panitia-home-box">
            <p>SELAMAT DATANG <br>
                <?php 
                if (isset($_SESSION['panitia_role'])) {
                    echo strtoupper($_SESSION['panitia_role'] === 'classmeet' ? 'PANITIA CLASSMEET' : 'PENGURUS AGENDA');
                } else {
                    echo 'PENGURUS';
                }
                ?>
                <br>SILAHKAN KELOLA KEGIATAN ANDA
            </p>
            <div class="homepage-btn-group">
                <?php if (isset($_SESSION['panitia_role']) && $_SESSION['panitia_role'] === 'classmeet'): ?>
                    <a href="?page=kelolaClassmeet" class="panitia-home-btn">KELOLA CLASSMEET</a>
                <?php endif; ?>

                <?php if (isset($_SESSION['panitia_role']) && $_SESSION['panitia_role'] === 'agenda'): ?>
                    <a href="?page=kelolaAgenda" class="panitia-home-btn agenda">KELOLA AGENDA SEKOLAH</a>
                <?php endif; ?>

                <a href="?page=historiAktivitas" class="panitia-home-btn" style="background-color: #9b59b6; width: 100%;">LIHAT HISTORI AKTIVITAS</a>
                <form method="POST" style="margin:0; width: 100%;"><input type="hidden" name="action" value="logout"><button type="submit" class="logout-btn" style="width: 100%;">LOGOUT</button></form>
            </div>
        </div>
    </div>

    

    <div id="pendaftaran" class="container <?php echo ($page === 'pendaftaran') ? 'active' : ''; ?>">
        <h2 class="header-pendaftaran">SILAHKAN PILIH KEGIATAN CLASSMEET YANG INGIN ANDA IKUTI!</h2>
        <div id="gridKegiatan" class="grid-kegiatan">
            <?php
            $query_kegiatan = "SELECT id_kegiatan, nama_kegiatan, tanggal, tanggal_selesai, deskripsi, gambar FROM kegiatan ORDER BY tanggal ASC";
            $result_kegiatan = mysqli_query($conn, $query_kegiatan);
            if (mysqli_num_rows($result_kegiatan) > 0) {
                $delay_counter = 1;
                while ($kegiatan = mysqli_fetch_assoc($result_kegiatan)) {
                    $tanggal_formatted = formatTanggalRange($kegiatan['tanggal'], $kegiatan['tanggal_selesai']);
                    $gambar_path_on_server = __DIR__ . '/' . $kegiatan['gambar'];
                    $gambar_src = (!empty($kegiatan['gambar']) && file_exists($gambar_path_on_server)) ? $kegiatan['gambar'] : 'uploads/default.jpg';
                    echo '
                <div class="item-kegiatan" style="transition-delay: ' . ($delay_counter * 0.1) . 's;">
                  <div class="item-kegiatan-inner">
                      <img src="' . htmlspecialchars($gambar_src) . '" alt="' . htmlspecialchars($kegiatan['nama_kegiatan']) . '" class="gambar-lingkaran">
                      <div class="info-kegiatan">
                        <h4>' . htmlspecialchars($kegiatan['nama_kegiatan']) . '</h4>
                        <p>Dilaksanakan: ' . $tanggal_formatted . '</p> 
                        <p style="font-size: 0.9em; margin-bottom: 10px;">' . htmlspecialchars($kegiatan['deskripsi']) . '</p>
                        <form method="POST"><input type="hidden" name="action" value="join_kegiatan"><input type="hidden" name="id_kegiatan" value="' . $kegiatan['id_kegiatan'] . '"><button type="submit" class="btn-join">JOIN</button></form>
                      </div>
                  </div>
                </div>';
                    $delay_counter++;
                }
            } else echo '<p style="color: white; text-align: center; font-weight: bold; width: 100%; grid-column: 1 / -1;">Belum ada kegiatan classmeet yang tersedia.</p>';
            ?>
        </div>
        <a href="?page=homepageMurid" class="btn-kembali-homepage">KEMBALI KE HOMEPAGE</a>
    </div>

    <div id="lihatAgenda" class="container <?php echo ($page === 'lihatAgenda') ? 'active' : ''; ?>">
        <h2 class="header-pendaftaran">AGENDA KEGIATAN SEKOLAH</h2>
        <div class="grid-kegiatan">
            <?php
            if (!empty($semua_agenda_sekolah)) {
                $delay_counter = 1;
                foreach ($semua_agenda_sekolah as $agenda) {
                    $tanggal_formatted = formatTanggalRange($agenda['tanggal_agenda'], $agenda['tanggal_selesai']);
                    $gambar_path_on_server = __DIR__ . '/' . $agenda['gambar_agenda'];
                    $gambar_src = (!empty($agenda['gambar_agenda']) && file_exists($gambar_path_on_server)) ? $agenda['gambar_agenda'] : 'uploads/default.jpg';
                    echo '
                <div class="item-kegiatan" style="transition-delay: ' . ($delay_counter * 0.1) . 's;">
                  <div class="item-kegiatan-inner">
                      <img src="' . htmlspecialchars($gambar_src) . '" alt="' . htmlspecialchars($agenda['nama_agenda']) . '" class="gambar-lingkaran" style="border-color: #3498db;">
                      <div class="info-kegiatan">
                        <h4>' . htmlspecialchars($agenda['nama_agenda']) . '</h4>
                        <p>Dilaksanakan: ' . $tanggal_formatted . '</p>
                        <p style="font-size: 0.9em; margin-bottom: 10px;">' . htmlspecialchars($agenda['deskripsi_agenda']) . '</p>
                      </div>
                  </div>
                </div>';
                    $delay_counter++;
                }
            } else echo '<p style="color: white; text-align: center; font-weight: bold; width: 100%; grid-column: 1 / -1;">Belum ada agenda sekolah yang diumumkan.</p>';
            ?>
        </div>
        <a href="?page=homepageMurid" class="btn-kembali-homepage">KEMBALI KE HOMEPAGE</a>
    </div>

    <div id="lihatBagan" class="container <?php echo ($page === 'lihatBagan') ? 'active' : ''; ?>">
        <div class="page-container-murid">
            <h2>BAGAN PERTANDINGAN</h2>
            <?php if (empty($data_bagan_murid)): ?>
                <p style="color: #333; text-align: center; font-weight: bold; font-size: 1.2em;">Belum ada bagan pertandingan yang diunggah oleh pengurus.</p>
            <?php else: ?>
                <?php foreach ($data_bagan_murid as $bagan): ?>
                    <div class="bagan-item">
                        <h3><?= htmlspecialchars($bagan['nama_kegiatan']) ?></h3>
                        <?php if (!empty($bagan['deskripsi_bagan'])): ?><p><?= htmlspecialchars($bagan['deskripsi_bagan']) ?></p><?php endif; ?>
                        <?php
                        $bagan_path_on_server = __DIR__ . '/' . $bagan['path_gambar_bagan'];
                        $bagan_src = (!empty($bagan['path_gambar_bagan']) && file_exists($bagan_path_on_server)) ? $bagan['path_gambar_bagan'] : 'uploads/default.jpg';
                        ?>
                        <img src="<?= htmlspecialchars($bagan_src) ?>" alt="Bagan <?= htmlspecialchars($bagan['nama_kegiatan']) ?>" class="gambar-bagan">
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="?page=homepageMurid" class="btn-kembali-homepage">KEMBALI</a>
        </div>
    </div>

    <div id="lihatPemenang" class="container <?php echo ($page === 'lihatPemenang') ? 'active' : ''; ?>">
        <div class="page-container-murid">
            <h2>DAFTAR PEMENANG LOMBA</h2>
            <div class="winner-list-admin" style="width: 100%;">
                <?php if (empty($daftar_pemenang)): ?>
                    <p style="color: #333; text-align: center; font-weight: bold; font-size: 1.2em;">Belum ada data pemenang yang diumumkan.</p>
                <?php else: ?>
                    <?php foreach ($daftar_pemenang as $nama_kegiatan => $pemenang_list): ?>
                        <div class="winner-group">
                            <h3><?= htmlspecialchars($nama_kegiatan) ?></h3>
                            <?php foreach ($pemenang_list as $p): ?>
                                <div class="winner-item-admin">
                                    <div class="winner-info">
                                        <p><strong>Juara <?= $p['juara_ke'] ?>:</strong>
                                            <?= !empty($p['id_siswa']) ? htmlspecialchars($p['nama_siswa']) : htmlspecialchars(strtoupper($p['atau_kelas'])); ?>
                                        </p>
                                        <?php if (!empty($p['id_siswa'])): ?><span>(<?= htmlspecialchars($p['kelas']) ?>)</span><?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <a href="?page=homepageMurid" class="btn-kembali-homepage">KEMBALI</a>
        </div>
    </div>

    <div id="berhasil" class="container <?php echo ($page === 'berhasil') ? 'active' : ''; ?>">
        <div class="logo-container" style="top: 20px; left: 20px;"><img src="logosmk1.png" alt="Logo SMK 1"></div>
        <div class="berhasil-box">
            <?php if (isset($_SESSION['last_registered_kegiatan'])): ?>
                <p>
                    SELAMAT <?= htmlspecialchars(strtoupper($_SESSION['user_name'])) ?>!!<br>
                    Kamu sudah terdaftar dalam kegiatan <?= htmlspecialchars($_SESSION['last_registered_kegiatan']) ?><br>
                    Jangan lupa datang pada tanggal yang telah ditentukan.
                </p>
            <?php unset($_SESSION['last_registered_kegiatan']);
            endif; ?>
            <form method="POST"><input type="hidden" name="action" value="logout"><button type="submit" class="berhasil-btn">KEMBALI DAN SELESAI</button></form>
        </div>
    </div>

    <div id="kelolaClassmeet" class="container <?php echo ($page === 'kelolaClassmeet') ? 'active' : ''; ?>">
        <div class="kelola-agenda-box">
            <div class="right-panel">
                <h2>HALO</h2>
                <div class="profile">
                    <img id="adminProfilePic" src="<?= htmlspecialchars($_SESSION['user_photo'] ?? 'uploads/default.jpg') ?>" alt="Admin" class="profile-pic">
                    <h3 id="panitiaNameKelola"><?= htmlspecialchars(strtoupper($_SESSION['user_name'] ?? 'NAMA PENGURUS')) ?></h3>
                    <a href="?page=ubahFotoAdmin" class="btn-ubah-foto-profil"><i class="fas fa-camera" style="margin-right: 5px;"></i>UBAH FOTO</a>
                </div>
            </div>
            
            <div class="left-panel">
                <a href="?page=editClassmeet" class="btn-tambah-kegiatan">+ TAMBAH KEGIATAN CLASSMEET</a>
                <div class="daftar-kegiatan-panitia">
                    <h3 style="margin-bottom: 15px;">Daftar Kegiatan Classmeet</h3>
                    <div id="daftarKegiatanPanitia">
                        <?php
                        $query_kegiatan_panitia = "SELECT id_kegiatan, nama_kegiatan, tanggal, tanggal_selesai, deskripsi FROM kegiatan ORDER BY tanggal DESC";
                        $result_kegiatan_panitia = mysqli_query($conn, $query_kegiatan_panitia);
                        if (mysqli_num_rows($result_kegiatan_panitia) > 0) {
                            while ($k = mysqli_fetch_assoc($result_kegiatan_panitia)) {
                                $tanggal_kegiatan = formatTanggalRange($k['tanggal'], $k['tanggal_selesai']);
                                echo '
                                <div class="kegiatan-item-panitia">
                                  <div class="kegiatan-info-panitia">
                                    <h4>' . htmlspecialchars($k['nama_kegiatan']) . '</h4>
                                    <p>Tanggal: ' . $tanggal_kegiatan . '</p> 
                                    <p>' . htmlspecialchars(substr($k['deskripsi'], 0, 50)) . '...</p>
                                  </div>
                                  <div class="kegiatan-actions-panitia">
                                    <a href="?page=editClassmeet&id_kegiatan=' . $k['id_kegiatan'] . '" class="btn-edit-kegiatan"><i class="fas fa-edit" style="margin-right: 5px;"></i>Edit</a>
                                    <form method="POST" onsubmit="return confirm(\'Anda yakin ingin menghapus kegiatan classmeet ini?\');"> 
                                      <input type="hidden" name="action" value="hapus_classmeet">
                                      <input type="hidden" name="id_kegiatan" value="' . $k['id_kegiatan'] . '">
                                      <button type="submit" class="btn-hapus-kegiatan"><i class="fas fa-trash" style="margin-right: 5px;"></i>Hapus</button>
                                    </form>
                                  </div>
                                </div>';
                            }
                        } else echo '<p style="text-align: center; font-style: italic;">Belum ada kegiatan classmeet yang tersedia.</p>';
                        ?>
                    </div>
                </div>
                <div class="button-container-kelola">
                    <a href="?page=daftarMurid" class="btn-cek-murid">CEK DAFTAR MURID</a>
                    <a href="?page=kelolaPemenang" class="btn-kelola-pemenang">KELOLA PEMENANG</a>
                    <a href="?page=kelolaBagan" class="btn-kelola-bagan">KELOLA BAGAN</a>
                    <a href="?page=homepagePengurus" class="btn-kembali-homepage-kelola">KEMBALI KE HOMEPAGE</a>
                </div>
            </div>
        </div>
    </div>
    
    <div id="kelolaAgenda" class="container <?php echo ($page === 'kelolaAgenda') ? 'active' : ''; ?>">
        <div class="kelola-agenda-box">
            <div class="right-panel">
                <h2>HALO</h2>
                <div class="profile">
                    <img src="<?= htmlspecialchars($_SESSION['user_photo'] ?? 'uploads/default.jpg') ?>" alt="Admin" class="profile-pic">
                    <h3><?= htmlspecialchars(strtoupper($_SESSION['user_name'] ?? 'NAMA PENGURUS')) ?></h3>
                    <a href="?page=ubahFotoAdmin" class="btn-ubah-foto-profil"><i class="fas fa-camera" style="margin-right: 5px;"></i>UBAH FOTO</a>
                </div>
            </div>

            <div class="left-panel">
                <a href="?page=editAgenda" class="btn-tambah-kegiatan" style="background-color: #2ecc71;">+ TAMBAH AGENDA SEKOLAH BARU</a>
                <div class="daftar-kegiatan-panitia">
                    <h3 style="margin-bottom: 15px;">Daftar Agenda Sekolah</h3>
                    <div id="daftarAgendaPanitia">
                        <?php
                        if (!empty($semua_agenda_untuk_panitia)) {
                            foreach ($semua_agenda_untuk_panitia as $k) {
                                $tanggal_kegiatan = formatTanggalRange($k['tanggal_agenda'], $k['tanggal_selesai']);
                                echo '
                                <div class="kegiatan-item-panitia">
                                  <div class="kegiatan-info-panitia">
                                    <h4>' . htmlspecialchars($k['nama_agenda']) . '</h4>
                                    <p>Tanggal: ' . $tanggal_kegiatan . '</p> 
                                    <p>' . htmlspecialchars(substr($k['deskripsi_agenda'], 0, 50)) . '...</p>
                                  </div>
                                  <div class="kegiatan-actions-panitia">
                                    <a href="?page=editAgenda&id_agenda=' . $k['id_agenda'] . '" class="btn-edit-kegiatan"><i class="fas fa-edit" style="margin-right: 5px;"></i>Edit</a>
                                    <form method="POST" onsubmit="return confirm(\'Anda yakin ingin menghapus agenda sekolah ini?\');"> 
                                      <input type="hidden" name="action" value="hapus_agenda_sekolah">
                                      <input type="hidden" name="id_agenda" value="' . $k['id_agenda'] . '">
                                      <button type="submit" class="btn-hapus-kegiatan"><i class="fas fa-trash" style="margin-right: 5px;"></i>Hapus</button>
                                    </form>
                                  </div>
                                </div>';
                            }
                        } else echo '<p style="text-align: center; font-style: italic;">Belum ada agenda sekolah yang tersedia.</p>';
                        ?>
                    </div>
                </div>
                <div class="button-container-kelola">
                    <a href="?page=homepagePengurus" class="btn-kembali-homepage-kelola">KEMBALI KE HOMEPAGE</a>
                </div>
            </div>
        </div>
    </div>

    <div id="ubahFotoAdmin" class="container <?php echo ($page === 'ubahFotoAdmin') ? 'active' : ''; ?>">
        <div class="ubah-foto-box">
            <h2>UBAH FOTO PROFIL</h2>
            <img id="previewFoto" src="<?= htmlspecialchars($_SESSION['user_photo'] ?? 'uploads/default.jpg') ?>" alt="Preview Foto" class="preview-foto">
            <form id="formUbahFoto" class="form-ubah-foto" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="simpan_foto_admin">
                <div class="form-group">
                    <label for="fotoAdmin">Pilih Foto Baru (Max 10MB)</label>
                    <input type="file" id="fotoAdmin" name="fotoAdmin" accept="image/*" onchange="previewImage(event)" required>
                </div>
                <div class="btn-group-foto">
                    <button type="submit" class="btn-ubah-foto btn-simpan-foto">SIMPAN FOTO</button>
                    <a href="?page=homepagePengurus" class="btn-ubah-foto btn-batal-foto">BATAL</a>
                </div>
            </form>
        </div>
    </div>

    <div id="editClassmeet" class="container <?php echo ($page === 'editClassmeet') ? 'active' : ''; ?>">
        <div class="edit-agenda-box">
            <h2><?= $agenda_to_edit ? 'EDIT KEGIATAN CLASSMEET' : 'TAMBAH KEGIATAN CLASSMEET BARU' ?></h2>
            <form id="agendaForm" class="form-edit-agenda" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?= $agenda_to_edit ? 'update_classmeet' : 'simpan_classmeet' ?>">
                <?php if ($agenda_to_edit): ?>
                    <input type="hidden" name="id_kegiatan" value="<?= htmlspecialchars($agenda_to_edit['id_kegiatan']) ?>">
                    <input type="hidden" name="currentGambarKegiatan" value="<?= htmlspecialchars($agenda_to_edit['gambar']) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="namaKegiatan">Nama Kegiatan Classmeet</label>
                    <input type="text" id="namaKegiatan" name="namaKegiatan" placeholder="Contoh: Lomba Futsal" value="<?= htmlspecialchars($agenda_to_edit['nama_kegiatan'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="tanggalMulai">Tanggal Mulai</label>
                    <input type="date" id="tanggalMulai" name="tanggalMulai" value="<?= htmlspecialchars($agenda_to_edit['tanggal'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="tanggalSelesai">Tanggal Selesai (Opsional)</label>
                    <input type="date" id="tanggalSelesai" name="tanggalSelesai" value="<?= htmlspecialchars($agenda_to_edit['tanggal_selesai'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="deskripsiKegiatan">Deskripsi Kegiatan</label>
                    <textarea id="deskripsiKegiatan" name="deskripsiKegiatan" rows="4" placeholder="Deskripsi singkat kegiatan..."><?= htmlspecialchars($agenda_to_edit['deskripsi'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="gambarKegiatan">Pilih Gambar Kegiatan (Max 10MB)</label>
                    <input type="file" id="gambarKegiatan" name="gambarKegiatan" accept="image/*" onchange="previewAgendaImage(event, 'currentAgendaImage')">
                    <?php if ($agenda_to_edit && !empty($agenda_to_edit['gambar']) && file_exists(__DIR__ . '/' . $agenda_to_edit['gambar'])): ?>
                        <img id="currentAgendaImage" src="<?= htmlspecialchars($agenda_to_edit['gambar']) ?>" alt="Gambar Kegiatan Saat Ini" style="max-width: 150px; max-height: 150px; margin-top: 10px; border-radius: 10px; border: 1px solid #ddd; object-fit: cover;">
                        <small style="display: block; margin-top: 5px;">Gambar saat ini. Pilih file baru untuk mengganti.</small>
                    <?php elseif ($agenda_to_edit): ?>
                        <small style="display: block; margin-top: 5px;">Belum ada gambar untuk kegiatan ini (atau file hilang). Silakan unggah.</small>
                    <?php else: ?>
                        <img id="currentAgendaImage" src="uploads/default.jpg" alt="Preview Gambar" style="max-width: 150px; max-height: 150px; margin-top: 10px; border-radius: 10px; border: 1px solid #ddd; object-fit: cover; display: none;">
                    <?php endif; ?>
                </div>
                <div class="btn-group-edit">
                    <button type="submit" class="btn-edit-agenda btn-simpan">SIMPAN</button>
                    <a href="?page=kelolaClassmeet" class="btn-edit-agenda btn-batal">BATAL</a>
                </div>
            </form>
        </div>
    </div>

    <div id="editAgenda" class="container <?php echo ($page === 'editAgenda') ? 'active' : ''; ?>">
        <div class="edit-agenda-box">
            <h2><?= $agenda_sekolah_to_edit ? 'EDIT AGENDA SEKOLAH' : 'TAMBAH AGENDA SEKOLAH BARU' ?></h2>
            <form id="agendaSekolahForm" class="form-edit-agenda" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?= $agenda_sekolah_to_edit ? 'update_agenda_sekolah' : 'simpan_agenda_sekolah' ?>">
                <?php if ($agenda_sekolah_to_edit): ?>
                    <input type="hidden" name="id_agenda" value="<?= htmlspecialchars($agenda_sekolah_to_edit['id_agenda']) ?>">
                    <input type="hidden" name="currentGambarAgenda" value="<?= htmlspecialchars($agenda_sekolah_to_edit['gambar_agenda']) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="namaAgenda">Nama Agenda Sekolah</label>
                    <input type="text" id="namaAgenda" name="namaAgenda" placeholder="Contoh: Upacara Hari Pahlawan" value="<?= htmlspecialchars($agenda_sekolah_to_edit['nama_agenda'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="tanggalMulaiAgenda">Tanggal Pelaksanaan</label>
                    <input type="date" id="tanggalMulaiAgenda" name="tanggalMulaiAgenda" value="<?= htmlspecialchars($agenda_sekolah_to_edit['tanggal_agenda'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="tanggalSelesaiAgenda">Tanggal Selesai (Opsional)</label>
                    <input type="date" id="tanggalSelesaiAgenda" name="tanggalSelesaiAgenda" value="<?= htmlspecialchars($agenda_sekolah_to_edit['tanggal_selesai'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="deskripsiAgenda">Deskripsi Agenda</label>
                    <textarea id="deskripsiAgenda" name="deskripsiAgenda" rows="4" placeholder="Deskripsi singkat agenda..."><?= htmlspecialchars($agenda_sekolah_to_edit['deskripsi_agenda'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="gambarAgenda">Pilih Gambar Agenda (Max 10MB)</label>
                    <input type="file" id="gambarAgenda" name="gambarAgenda" accept="image/*" onchange="previewAgendaImage(event, 'currentAgendaSekolahImage')">
                    <?php if ($agenda_sekolah_to_edit && !empty($agenda_sekolah_to_edit['gambar_agenda']) && file_exists(__DIR__ . '/' . $agenda_sekolah_to_edit['gambar_agenda'])): ?>
                        <img id="currentAgendaSekolahImage" src="<?= htmlspecialchars($agenda_sekolah_to_edit['gambar_agenda']) ?>" alt="Gambar Agenda Saat Ini" style="max-width: 150px; max-height: 150px; margin-top: 10px; border-radius: 10px; border: 1px solid #ddd; object-fit: cover;">
                        <small style="display: block; margin-top: 5px;">Gambar saat ini. Pilih file baru untuk mengganti.</small>
                    <?php elseif ($agenda_sekolah_to_edit): ?>
                        <small style="display: block; margin-top: 5px;">Belum ada gambar untuk agenda ini (atau file hilang). Silakan unggah.</small>
                    <?php else: ?>
                        <img id="currentAgendaSekolahImage" src="uploads/default.jpg" alt="Preview Gambar" style="max-width: 150px; max-height: 150px; margin-top: 10px; border-radius: 10px; border: 1px solid #ddd; object-fit: cover; display: none;">
                    <?php endif; ?>
                </div>
                <div class="btn-group-edit">
                    <button type="submit" class="btn-edit-agenda btn-simpan">SIMPAN</button>
                    <a href="?page=kelolaAgenda" class="btn-edit-agenda btn-batal">BATAL</a>
                </div>
            </form>
        </div>
    </div>

    <div id="daftarMurid" class="container <?php echo ($page === 'daftarMurid') ? 'active' : ''; ?>">
        <div class="daftar-murid-container">
            <div class="header">
                <div class="profile-header"><img src="<?= htmlspecialchars($_SESSION['user_photo'] ?? 'uploads/default.jpg') ?>" alt="Admin" class="profile-pic">
                    <h2>DIREKTORI SISWA (CLASSMEET)</h2>
                </div>
                <img src="logosmk1.png" alt="Logo SMK" class="smk-logo">
            </div>
            <?php if (empty($murid_per_jurusan)): ?>
                <p style="text-align: center; font-weight: bold;">Belum ada data siswa yang mendaftar kegiatan classmeet.</p>
            <?php else: ?>
                <div class="tab-navigation" id="tabNavigation">
                    <?php $first_jurusan = true;
                    foreach ($murid_per_jurusan as $jurusan => $data_kelas): $color = getJurusanColor("X " . $jurusan . " 1"); ?>
                        <button class="tab-button<?= ($first_jurusan ? ' active' : '') ?>" data-target="tab-<?= htmlspecialchars($jurusan) ?>" style="--jurusan-color: <?= $color ?>;"><?= htmlspecialchars($jurusan) ?></button>
                    <?php $first_jurusan = false;
                    endforeach; ?>
                </div>
                <div class="tab-content-container" id="tabContentContainer">

                    <?php $first_content = true;
                    foreach ($murid_per_jurusan as $jurusan => $data_kelas): ?>
                        <div class="tab-pane<?= ($first_content ? ' active' : '') ?>" id="tab-<?= htmlspecialchars($jurusan) ?>">

                            <?php foreach ($data_kelas as $kelas => $pendaftar_list):
                                $color = getJurusanColor($kelas);
                            ?>
                                <div class="kelas-group-box">
                                    <h4 class="kelas-group-header" style="background-color: <?= $color ?>;">
                                        <?= htmlspecialchars($kelas); ?> (<?= count($pendaftar_list); ?> Pendaftar)
                                    </h4>
                                    <div class="kelas-group-content">
                                        <?php if (empty($pendaftar_list)): ?>
                                            <div class="murid-card" style="font-style: italic; color: #777;">Tidak ada pendaftar di kelas ini.</div>
                                        <?php else: ?>
                                            <?php foreach ($pendaftar_list as $pendaftar): ?>
                                                <div class="murid-card">
                                                    <strong><?= htmlspecialchars($pendaftar['nama_siswa']); ?></strong>
                                                    <span>
                                                        <?= htmlspecialchars($pendaftar['nama_kegiatan']); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                        </div>
                    <?php $first_content = false;
                    endforeach; ?>

                </div>
            <?php endif; ?>
            <a href="?page=kelolaClassmeet" class="btn-kembali-kelola-agenda">KEMBALI KE KELOLA CLASSMEET</a>
        </div>
    </div>

    <div id="kelolaPemenang" class="container <?php echo ($page === 'kelolaPemenang') ? 'active' : ''; ?>">
        <div class="kelola-pemenang-box">
            <div class="form-panel">
                <h2>KELOLA PEMENANG CLASSMEET</h2>
                <form id="formPemenang" class="form-pemenang" method="POST">
                    <input type="hidden" name="action" value="simpan_pemenang">
                    <div class="form-group">
                        <label for="id_kegiatan_pemenang">Pilih Kegiatan</label>
                        <select id="id_kegiatan_pemenang" name="id_kegiatan" required>
                            <option value="">-- Pilih Kegiatan --</option>
                            <?php foreach ($semua_kegiatan as $keg): ?><option value="<?= $keg['id_kegiatan'] ?>"><?= htmlspecialchars($keg['nama_kegiatan']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="juara_ke">Juara Ke</label>
                        <select id="juara_ke" name="juara_ke" required>
                            <option value="">-- Pilih Juara --</option>
                            <option value="1">Juara 1</option>
                            <option value="2">Juara 2</option>
                            <option value="3">Juara 3</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tipe Pemenang</label>
                        <div class="radio-group">
                            <label><input type="radio" name="tipe_pemenang" value="siswa" checked> Siswa Individu</label>
                            <label><input type="radio" name="tipe_pemenang" value="kelas"> Kelas / Grup</label>
                        </div>
                    </div>
                    
                    <div id="input_siswa_wrapper">
                        <div class="form-group">
                            <label for="select_jurusan">Pilih Jurusan</label>
                            <select id="select_jurusan" onchange="loadKelas(this.value)">
                                <option value="">-- Pilih Jurusan --</option>
                                <?php foreach (array_keys($siswa_grouped) as $jurusan): ?>
                                    <option value="<?= htmlspecialchars($jurusan) ?>"><?= htmlspecialchars($jurusan) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="select_kelas">Pilih Kelas</label>
                            <select id="select_kelas" onchange="loadSiswa(this.value)" disabled>
                                <option value="">-- Pilih Kelas --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="id_siswa">Pilih Siswa</label>
                            <select id="id_siswa" name="id_siswa" disabled>
                                <option value="">-- Pilih Siswa --</option>
                            </select>
                        </div>
                    </div>

                    <div id="input_kelas" class="form-group">
                        <label for="atau_kelas">Nama Kelas / Grup</label>
                        <input type="text" id="atau_kelas" name="atau_kelas" placeholder="Contoh: XII RPL 1">
                    </div>
                    <div class="btn-group-edit">
                        <button type="submit" class="btn-edit-agenda btn-simpan">SIMPAN PEMENANG</button>
                        <a href="?page=kelolaClassmeet" class="btn-edit-agenda btn-batal">BATAL</a>
                    </div>
                </form>
            </div>
            <div class="list-panel">
                <h2>DAFTAR PEMENANG SAAT INI</h2>
                <div class="winner-list-admin">
                    <?php if (empty($daftar_pemenang)): ?>
                        <p>Belum ada data pemenang yang disimpan.</p>
                    <?php else: ?>
                        <?php foreach ($daftar_pemenang as $nama_kegiatan => $pemenang_list): ?>
                            <div class="winner-group">
                                <h3><?= htmlspecialchars($nama_kegiatan) ?></h3>
                                <?php foreach ($pemenang_list as $p): ?>
                                    <div class="winner-item-admin">
                                        <div class="winner-info">
                                            <p><strong>Juara <?= $p['juara_ke'] ?>:</strong>
                                                <?= !empty($p['id_siswa']) ? htmlspecialchars($p['nama_siswa']) : htmlspecialchars(strtoupper($p['atau_kelas'])); ?>
                                            </p>
                                            <?php if (!empty($p['id_siswa'])): ?><span>(<?= htmlspecialchars($p['kelas']) ?>)</span><?php endif; ?>
                                        </div>
                                        <form method="POST" class="form-delete-winner" onsubmit="return confirm('Anda yakin ingin menghapus data pemenang ini?');">
                                            <input type="hidden" name="action" value="hapus_pemenang">
                                            <input type="hidden" name="id_pemenang" value="<?= $p['id_pemenang'] ?>">
                                            <button type="submit" class="btn-delete-winner"><i class="fas fa-trash" style="margin-right: 5px;"></i>Hapus</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="kelolaBagan" class="container <?php echo ($page === 'kelolaBagan') ? 'active' : ''; ?>">
        <div class="kelola-bagan-box">
            <h2>KELOLA BAGAN PERTANDINGAN</h2>
            <form id="formKelolaBagan" class="form-kelola-bagan" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="simpan_bagan">
                <input type="hidden" id="currentBaganPath" name="currentBaganPath" value="">
                <div class="form-group">
                    <label for="id_kegiatan_bagan">Pilih Kegiatan</label>
                    <select id="id_kegiatan_bagan" name="id_kegiatan" required onchange="loadBagan(this.value)">
                        <option value="">-- Pilih Kegiatan --</option>
                        <?php foreach ($semua_kegiatan_bagan as $keg): ?><option value="<?= $keg['id_kegiatan'] ?>"><?= htmlspecialchars($keg['nama_kegiatan']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="gambarBagan">Unggah Gambar Bagan (Max 10MB)</label>
                    <input type="file" id="gambarBagan" name="gambarBagan" accept="image/*" onchange="previewBaganImage(event)">
                    <img id="previewBagan" src="" alt="Preview Gambar Bagan" class="preview-gambar-bagan">
                    <small id="baganInfo" style="display: block; margin-top: 5px;"></small>
                </div>
                <div class="form-group">
                    <label for="deskripsi_bagan">Deskripsi Bagan (Opsional)</label>
                    <textarea id="deskripsi_bagan" name="deskripsi_bagan" rows="3" placeholder="Contoh: Bagan perempat final..."></textarea>
                </div>
                <div class="btn-group-edit">
                    <button type="submit" class="btn-edit-agenda btn-simpan">SIMPAN BAGAN</button>
                    <a href="?page=kelolaClassmeet" class="btn-edit-agenda btn-batal">BATAL</a>
                </div>
            </form>
            <div class="list-panel" style="width:100%; margin-top: 30px; max-height: 300px; overflow-y: auto;">
                <h2>BAGAN TERSIMPAN</h2>
                <?php if (empty($daftar_bagan)): ?>
                    <p>Belum ada data bagan yang disimpan.</p>
                <?php else: ?>
                    <?php foreach ($daftar_bagan as $bagan): ?>
                        <div class="winner-item-admin" style="border-left-color: #2ecc71;">
                            <div class="winner-info">
                                <p><strong><?= htmlspecialchars($bagan['nama_kegiatan']) ?></strong></p>
                                <span><?= !empty($bagan['deskripsi_bagan']) ? htmlspecialchars($bagan['deskripsi_bagan']) : 'Bagan telah diunggah.' ?></span><br>
                                <small>Path: <?= htmlspecialchars($bagan['path_gambar_bagan']) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="historiAktivitas" class="container <?php echo ($page === 'historiAktivitas') ? 'active' : ''; ?>">
        <div class="histori-container">
            <h2>
                HISTORI AKTIVITAS 
                <?php 
                if (isset($_SESSION['panitia_role'])) {
                    echo ($_SESSION['panitia_role'] === 'classmeet') ? 'PANITIA CLASSMEET' : 'PENGURUS AGENDA';
                }
                ?>
            </h2>
            
            <?php if (empty($data_histori)): ?>
                <p style="text-align: center; font-weight: bold; font-size: 1.2em;">Belum ada aktivitas yang tercatat untuk role ini.</p>
            <?php else: ?>
                <div class="histori-table-wrapper"> 
                    <table class="histori-table" id="tabelHistori">
                        <thead>
                            <tr>
                                <th class="col-timestamp">Timestamp</th>
                                <th class="col-panitia">Nama Panitia</th>
                                <th class="col-aksi">Aksi</th>
                                <th class="col-deskripsi">Deskripsi</th>
                                <th class="col-opsi">Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data_histori as $log): ?>
                                <tr>
                                    <td class="col-timestamp"><?= htmlspecialchars(date("d M Y, H:i:s", strtotime($log['timestamp']))) ?></td>
                                    <td class="col-panitia"><?= htmlspecialchars($log['nama_panitia'] ?? 'N/A (ID: ' . $log['id_panitia'] . ')') ?></td>
                                    <td class="col-aksi"><?= htmlspecialchars($log['aksi']) ?></td>
                                    <td class="col-deskripsi"><?= htmlspecialchars($log['deskripsi_log']) ?></td>
                                    <td class="col-opsi">
                                        <form method="POST" onsubmit="return confirm('Anda yakin ingin menghapus log ini?');" style="margin:0;">
                                            <input type="hidden" name="action" value="hapus_log">
                                            <input type="hidden" name="id_log" value="<?= $log['id_log'] ?>">
                                            <button type="submit" class="btn-hapus-log" title="Hapus Log"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <a href="?page=homepagePengurus" class="btn-kembali-homepage">KEMBALI KE HOMEPAGE</a>
        </div>
    </div>


    <script>
        const baganData = <?php echo json_encode(array_column($daftar_bagan, null, 'id_kegiatan')); ?>;
        
        const userType = "<?php echo isset($_SESSION['user_type']) ? $_SESSION['user_type'] : ''; ?>";
        const panitiaRole = "<?php echo isset($_SESSION['panitia_role']) ? $_SESSION['panitia_role'] : ''; ?>";
        
        const siswaData = <?php echo json_encode($siswa_grouped); ?>;
        let selectedJurusan = '';
        let selectedKelas = '';

        function loadKelas(jurusan) {
            selectedJurusan = jurusan;
            const kelasSelect = document.getElementById('select_kelas');
            const siswaSelect = document.getElementById('id_siswa');
            
            kelasSelect.innerHTML = '<option value="">-- Pilih Kelas --</option>';
            siswaSelect.innerHTML = '<option value="">-- Pilih Siswa --</option>';
            siswaSelect.disabled = true;

            if (jurusan && siswaData[jurusan]) {
                kelasSelect.disabled = false;
                Object.keys(siswaData[jurusan]).forEach(kelas => {
                    const option = document.createElement('option');
                    option.value = kelas;
                    option.textContent = kelas;
                    kelasSelect.appendChild(option);
                });
            } else {
                kelasSelect.disabled = true;
            }
        }

        function loadSiswa(kelas) {
            selectedKelas = kelas;
            const siswaSelect = document.getElementById('id_siswa');
            siswaSelect.innerHTML = '<option value="">-- Pilih Siswa --</option>';

            if (kelas && selectedJurusan && siswaData[selectedJurusan][kelas]) {
                siswaSelect.disabled = false;
                siswaData[selectedJurusan][kelas].forEach(siswa => {
                    const option = document.createElement('option');
                    option.value = siswa.id_siswa;
                    option.textContent = siswa.nama_siswa;
                    siswaSelect.appendChild(option);
                });
            } else {
                siswaSelect.disabled = true;
            }
        }
        
        function toggleTheme() {
            const body = document.body;
            const icon = document.querySelector('#theme-toggle i');
            let isDark = body.classList.contains('dark-mode');
            
            if (isDark) {
                body.classList.remove('dark-mode');
                body.classList.remove('theme-murid-dark');
                body.classList.remove('theme-panitia-dark');
                
                if (userType === 'murid') body.classList.add('theme-murid-light');
                else if (userType === 'panitia') body.classList.add('theme-panitia-light');
                
                icon.className = 'fas fa-moon'; 
                localStorage.setItem('theme', 'light');
            } else {
                body.classList.add('dark-mode');
                body.classList.remove('theme-murid-light');
                body.classList.remove('theme-panitia-light');
                
                if (userType === 'murid') body.classList.add('theme-murid-dark');
                else if (userType === 'panitia') body.classList.add('theme-panitia-dark');
                
                icon.className = 'fas fa-sun'; 
                localStorage.setItem('theme', 'dark');
            }
        }

        function initTheme() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            const body = document.body;
            const toggleBtn = document.getElementById('theme-toggle');
            const icon = document.querySelector('#theme-toggle i');
            
            if (userType) {
                toggleBtn.style.display = 'flex';
                
                if (savedTheme === 'dark') {
                    body.classList.add('dark-mode');
                    if (userType === 'murid') body.classList.add('theme-murid-dark');
                    else if (userType === 'panitia') body.classList.add('theme-panitia-dark');
                    icon.className = 'fas fa-sun';
                } else {
                    if (userType === 'murid') body.classList.add('theme-murid-light');
                    else if (userType === 'panitia') body.classList.add('theme-panitia-light');
                    icon.className = 'fas fa-moon';
                }
            }
        }

        function togglePasswordVisibility(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        function previewBaganImage(event) {
            const input = event.target;
            const preview = document.getElementById('previewBagan');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function loadBagan(id_kegiatan) {
            const preview = document.getElementById('previewBagan');
            const info = document.getElementById('baganInfo');
            const deskripsiInput = document.getElementById('deskripsi_bagan');
            const currentPathInput = document.getElementById('currentBaganPath');
            const fileInput = document.getElementById('gambarBagan');
            if (baganData[id_kegiatan]) {
                const data = baganData[id_kegiatan];
                deskripsiInput.value = data.deskripsi_bagan || '';
                currentPathInput.value = data.path_gambar_bagan;
                if (data.path_gambar_bagan) {
                    preview.src = data.path_gambar_bagan;
                    preview.style.display = 'block';
                    info.textContent = 'Gambar bagan saat ini. Unggah file baru untuk mengganti.';
                } else {
                    preview.src = '';
                    preview.style.display = 'none';
                    info.textContent = 'Belum ada gambar bagan untuk kegiatan ini.';
                }
            } else {
                deskripsiInput.value = '';
                currentPathInput.value = '';
                preview.src = '';
                preview.style.display = 'none';
                info.textContent = 'Silakan unggah gambar bagan.';
            }
            fileInput.value = null;
        }

        function toggleLogin(type) {
            document.querySelectorAll('.container').forEach(el => el.classList.remove('active'));
            if (type === 'forum') document.getElementById('forum').classList.add('active');
            else if (type === 'murid') document.getElementById('murid').classList.add('active');
            else if (type === 'pengurus_choice') document.getElementById('pengurus_choice').classList.add('active');
            else document.getElementById('pengurus').classList.add('active');
        }

        function openPanitiaLogin(context) {
            document.getElementById('pengurus_choice').classList.remove('active');
            document.getElementById('pengurus').classList.add('active');
            document.getElementById('loginContext').value = context;
            
            const title = document.getElementById('panitiaLoginTitle');
            if(context === 'agenda') {
                title.innerText = "LOGIN AGENDA SEKOLAH";
            } else {
                title.innerText = "LOGIN LOMBA CLASSMEET";
            }
        }

        function showNotification(message, type) {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.textContent = message;
                notification.className = 'notification ' + type + ' show';
                setTimeout(() => {
                    notification.classList.remove('show');
                }, 3000);
            }
        }

        function previewImage(event) {
            const input = event.target;
            const preview = document.getElementById('previewFoto');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewAgendaImage(event, previewElementId) {
            const input = event.target;
            let preview = document.getElementById(previewElementId);
            if (!preview) {
                preview = document.createElement('img');
                preview.id = previewElementId;
                preview.style.maxWidth = '150px';
                preview.style.maxHeight = '150px';
                preview.style.marginTop = '10px';
                preview.style.borderRadius = '10px';
                preview.style.border = '1px solid #ddd';
                preview.style.objectFit = 'cover';
                input.parentNode.appendChild(preview);
            }
            preview.style.display = 'block';
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initTheme(); 
            
            <?php if ($notification) echo "showNotification('{$notification['message']}', '{$notification['type']}');"; ?>
            
            const agendaFormImg = document.getElementById('currentAgendaImage');
            if (agendaFormImg && !agendaFormImg.getAttribute('src')) agendaFormImg.style.display = 'none';
            
            const agendaSekolahFormImg = document.getElementById('currentAgendaSekolahImage');
            if (agendaSekolahFormImg && !agendaSekolahFormImg.getAttribute('src')) agendaSekolahFormImg.style.display = 'none';

            const tabContainer = document.getElementById('tabNavigation');
            if (tabContainer) {
                tabContainer.addEventListener('click', function(e) {
                    const clickedButton = e.target.closest('.tab-button:not(.tab-button-histori)'); 
                    if (!clickedButton) return;
                    
                    const parent = clickedButton.parentElement;
                    parent.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
                    clickedButton.classList.add('active');
                    const targetId = clickedButton.dataset.target;
                    const contentContainer = document.getElementById('tabContentContainer');
                    contentContainer.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
                    const targetPane = document.getElementById(targetId);
                    if (targetPane) targetPane.classList.add('active');
                });
            }

            const radios = document.querySelectorAll('input[name="tipe_pemenang"]');
            if (radios.length > 0) {
                const inputSiswaWrapper = document.getElementById('input_siswa_wrapper');
                const inputKelas = document.getElementById('input_kelas');
                radios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.value === 'siswa') {
                            inputSiswaWrapper.style.display = 'block';
                            inputKelas.style.display = 'none';
                        } else {
                            inputSiswaWrapper.style.display = 'none';
                            inputKelas.style.display = 'block';
                        }
                    });
                });
                document.querySelector('input[name="tipe_pemenang"]:checked').dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>

</html>