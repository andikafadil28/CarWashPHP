<?php
session_start();
include_once '../inc/auth.php';
auth_require_login();
include '../Database/connect.php';

header('Content-Type: application/json; charset=utf-8');
$term = strtoupper(trim((string) ($_GET['q'] ?? '')));
if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}
$like = '%' . $term . '%';
$stmt = mysqli_prepare($conn, "SELECT v.no_kendaraan, p.nama, v.jenis_kendaraan, v.ukuran_kendaraan FROM tb_kendaraan v INNER JOIN tb_pelanggan p ON p.id = v.id_pelanggan WHERE v.no_kendaraan LIKE ? OR p.nama LIKE ? ORDER BY (v.no_kendaraan = ?) DESC, v.updated_at DESC LIMIT 8");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Pencarian pelanggan gagal.']);
    exit;
}
mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $term);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
