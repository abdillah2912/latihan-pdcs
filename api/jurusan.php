<?php
require_once "../config.php";

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET': // Mengambil data jurusan
        $q = "SELECT * FROM jurusan ORDER BY id DESC";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        $data = [];
        while ($row = mysqli_fetch_assoc($r)) { $data[] = $row; }
        sendResponse(true, "berhasil", $data, 200);
        break;

    case 'POST': // Tambah jurusan
        $input = json_decode(file_get_contents("php://input"), true);
        if (!$input || empty($input['kode_jurusan']) || empty($input['nama_jurusan']) || empty($input['fakultas'])) {
            sendResponse(false, "kode_jurusan, nama_jurusan, fakultas wajib diisi", null, 400);
        }

        $kode = (string)$input['kode_jurusan'];
        $nama = (string)$input['nama_jurusan'];
        $fakultas = (string)$input['fakultas'];

        $stmt = mysqli_prepare($koneksi, "INSERT INTO jurusan (kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $kode, $nama, $fakultas);
        if (mysqli_stmt_execute($stmt)) sendResponse(true, "jurusan tersimpan", ["id" => mysqli_insert_id($koneksi)], 201);
        else gagalQuery($koneksi);
        break;

    case 'PUT': // Update jurusan
        if (!isset($_GET['id'])) sendResponse(false, "id wajib diisi", null, 400);
        $id = (int)$_GET['id'];
        
        $input = json_decode(file_get_contents("php://input"), true);
        if (!$input || empty($input['kode_jurusan']) || empty($input['nama_jurusan']) || empty($input['fakultas'])) {
            sendResponse(false, "kode_jurusan, nama_jurusan, fakultas wajib diisi", null, 400);
        }

        $stmt = mysqli_prepare($koneksi, "UPDATE jurusan SET kode_jurusan=?, nama_jurusan=?, fakultas=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sssi", $input['kode_jurusan'], $input['nama_jurusan'], $input['fakultas'], $id);
        if (mysqli_stmt_execute($stmt)) sendResponse(true, "jurusan diperbaharui", ["id" => $id], 200);
        else gagalQuery($koneksi);
        break;

    case 'DELETE': // Hapus jurusan
        if (!isset($_GET['id'])) sendResponse(false, "id wajib diisi", null, 400);
        
        $stmt = mysqli_prepare($koneksi, "DELETE FROM jurusan WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $_GET['id']);
        if (mysqli_stmt_execute($stmt)) sendResponse(true, "jurusan dihapus", null, 200);
        else gagalQuery($koneksi);
        break;
}