<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
require_once "../inc/audit.php";
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nama_tarif = $_POST["nama_tarif"] ?? "";
$keterangan = $_POST["keterangan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$harga = (float) ($_POST["harga"] ?? 0);
$status = isset($_POST["status_aktif"]) ? 1 : 0;

if (isset($_POST['input_menu_edit_proses'])) {
    if (!$id) {
        echo "<script>alert('ID tarif tidak valid'); window.location.href='../menu';</script>";
        exit();
    }
    require_once "../inc/split.php";
    $parties = split_get_active($conn);
    $total_percent = array_sum(array_column($parties, 'persentase'));
    if ($harga < 0 || !$parties || abs((float) $total_percent - 100) > 0.001) {
        echo "<script>alert('Harga atau pengaturan pembagian tidak valid'); window.location.href='../menu';</script>";
        exit();
    }
    $split = split_allocate($harga, $parties, split_is_enabled($conn));
    $amounts = array_values($split);
    $harga_PT = $amounts[0] ?? 0;
    $harga_Karyawan = $amounts[1] ?? 0;
    $oldStmt = mysqli_prepare($conn, "SELECT nama_tarif, keterangan_tarif, bill_PT + bill_Karyawan AS harga, jenis_Kendaraan, ukuran_Kendaraan, status FROM tb_tarif WHERE id = ?");
    mysqli_stmt_bind_param($oldStmt, 'i', $id);
    mysqli_stmt_execute($oldStmt);
    $oldTarif = mysqli_fetch_assoc(mysqli_stmt_get_result($oldStmt));
    mysqli_stmt_close($oldStmt);
    if (!$oldTarif) { http_response_code(404); exit('Tarif tidak ditemukan.'); }
    mysqli_begin_transaction($conn);
    $stmt = mysqli_prepare($conn, "UPDATE tb_tarif SET nama_tarif = ?, keterangan_tarif = ?, ukuran_Kendaraan = ?, jenis_Kendaraan = ?, bill_PT = ?, bill_Karyawan = ?, status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssssddii", $nama_tarif, $keterangan, $ukuran_Kendaraan, $jenis_Kendaraan, $harga_PT, $harga_Karyawan, $status, $id);
    $query = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($query) {
        audit_log($conn, 'update', 'tarif', (string) $id, $oldTarif, [
            'nama_tarif' => $nama_tarif, 'keterangan_tarif' => $keterangan,
            'harga' => $harga, 'jenis_Kendaraan' => $jenis_Kendaraan,
            'ukuran_Kendaraan' => $ukuran_Kendaraan, 'status' => $status,
        ]);
        mysqli_commit($conn);
        echo "<script>alert('Tarif berhasil Di Update'); window.location.href='../menu';</script>";
    } else {
        mysqli_rollback($conn);
        echo "<script>alert('Gagal Mengupdate Tarif'); window.location.href='../menu';</script>";
    }
}
