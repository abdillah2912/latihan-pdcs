<?php
require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// 1. GET: Ambil Semua Data, Search, & Detail
// ==========================================
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        // Detail 1 data (?id=...)
        $id = mysqli_real_escape_string($koneksi, $_GET['id']);
        $q = "SELECT m.id, m.nama, m.nim, m.jurusan_id, j.nama_jurusan AS jurusan
              FROM mahasiswa m
              LEFT JOIN jurusan j ON m.jurusan_id = j.id
              WHERE m.id = '$id'";
        $r = mysqli_query($koneksi, $q);
        $row = mysqli_fetch_assoc($r);

        if ($row) {
            sendResponse(true, "Detail ditemukan", $row, 200);
        } else {
            sendResponse(false, "Data tidak ditemukan", null, 404);
        }
    } elseif (isset($_GET['search'])) {
        // Pencarian (?search=...)
        $keyword = mysqli_real_escape_string($koneksi, $_GET['search']);
        $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan
              FROM mahasiswa m
              LEFT JOIN jurusan j ON m.jurusan_id = j.id
              WHERE m.nama LIKE '%$keyword%' OR m.nim LIKE '%$keyword%'
              ORDER BY m.id DESC";
        $r = mysqli_query($koneksi, $q);
        $data = [];
        while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        }
        sendResponse(true, "Hasil pencarian", $data, 200);
    } else {
        // Semua data
        $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan
              FROM mahasiswa m
              LEFT JOIN jurusan j ON m.jurusan_id = j.id
              ORDER BY m.id DESC";
        $r = mysqli_query($koneksi, $q);
        $data = [];
        while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row;
        }
        sendResponse(true, "Berhasil", $data, 200);
    }
}

// ==========================================
// 2. POST: Tambah Data Baru
// ==========================================
elseif ($method === 'POST') {
    // Membaca raw JSON dari Android (@Body) maupun form biasa ($_POST)
    $input = json_decode(file_get_contents("php://input"), true);
    $nama = $input['nama'] ?? $_POST['nama'] ?? '';
    $nim = $input['nim'] ?? $_POST['nim'] ?? '';
    $jurusan_id = $input['jurusan_id'] ?? $_POST['jurusan_id'] ?? '';

    if (empty($nama) || empty($nim) || empty($jurusan_id)) {
        sendResponse(false, "Semua field (nama, nim, jurusan_id) wajib diisi", null, 400);
    }

    $nama = mysqli_real_escape_string($koneksi, $nama);
    $nim = mysqli_real_escape_string($koneksi, $nim);
    $jurusan_id = mysqli_real_escape_string($koneksi, $jurusan_id);

    $q = "INSERT INTO mahasiswa (nama, nim, jurusan_id) VALUES ('$nama', '$nim', '$jurusan_id')";
    if (mysqli_query($koneksi, $q)) {
        sendResponse(true, "Data mahasiswa berhasil ditambahkan", null, 201);
    } else {
        sendResponse(false, "Gagal menyimpan: " . mysqli_error($koneksi), null, 500);
    }
}

// ==========================================
// 3. PUT: Edit / Update Data (?id=...)
// ==========================================
elseif ($method === 'PUT') {
    $id = $_GET['id'] ?? '';
    $input = json_decode(file_get_contents("php://input"), true);
    $nama = $input['nama'] ?? '';
    $nim = $input['nim'] ?? '';
    $jurusan_id = $input['jurusan_id'] ?? '';

    if (empty($id) || empty($nama) || empty($nim) || empty($jurusan_id)) {
        sendResponse(false, "ID, nama, nim, dan jurusan_id wajib diisi", null, 400);
    }

    $id = mysqli_real_escape_string($koneksi, $id);
    $nama = mysqli_real_escape_string($koneksi, $nama);
    $nim = mysqli_real_escape_string($koneksi, $nim);
    $jurusan_id = mysqli_real_escape_string($koneksi, $jurusan_id);

    $q = "UPDATE mahasiswa SET nama='$nama', nim='$nim', jurusan_id='$jurusan_id' WHERE id='$id'";
    if (mysqli_query($koneksi, $q)) {
        sendResponse(true, "Data mahasiswa berhasil diperbarui", null, 200);
    } else {
        sendResponse(false, "Gagal memperbarui: " . mysqli_error($koneksi), null, 500);
    }
}

// ==========================================
// 4. DELETE: Hapus Data (?id=...)
// ==========================================
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? '';
    if (empty($id)) {
        sendResponse(false, "ID wajib disertakan", null, 400);
    }

    $id = mysqli_real_escape_string($koneksi, $id);
    $q = "DELETE FROM mahasiswa WHERE id='$id'";
    if (mysqli_query($koneksi, $q)) {
        sendResponse(true, "Data mahasiswa berhasil dihapus", null, 200);
    } else {
        sendResponse(false, "Gagal menghapus: " . mysqli_error($koneksi), null, 500);
    }
}

// Cek NIM duplikat (HTTP 409)
$cekNim = mysqli_query($koneksi, "SELECT id FROM mahasiswa WHERE nim='$nim'");
if (mysqli_num_rows($cekNim) > 0) {
    sendResponse(false, "nim sudah terdaftar", null, 409);
}

// Cek Jurusan ID valid (HTTP 404)
$cekJurusan = mysqli_query($koneksi, "SELECT id FROM jurusan WHERE id='$jurusan_id'");
if (mysqli_num_rows($cekJurusan) === 0) {
    sendResponse(false, "jurusan_id tidak ditemukan", null, 404);
}
?>