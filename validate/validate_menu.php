<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
require_once "../inc/audit.php";
$nama_tarif = $_POST["nama_tarif"] ?? "";
$keterangan = $_POST["keterangan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$harga = (float) ($_POST["harga"] ?? 0);
$status = isset($_POST["status_aktif"]) ? 1 : 0;

if (isset($_POST['input_menu_proses'])) {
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
    mysqli_begin_transaction($conn);
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_tarif (nama_tarif, keterangan_tarif, bill_PT, bill_Karyawan, jenis_Kendaraan, ukuran_Kendaraan, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssddssi", $nama_tarif, $keterangan, $harga_PT, $harga_Karyawan, $jenis_Kendaraan, $ukuran_Kendaraan, $status);
    $query = mysqli_stmt_execute($stmt);
    $tarifId = (string) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    if ($query) {
        audit_log($conn, 'create', 'tarif', $tarifId, null, [
            'nama' => $nama_tarif, 'harga' => $harga, 'jenis' => $jenis_Kendaraan,
            'ukuran' => $ukuran_Kendaraan, 'status' => $status,
        ]);
        mysqli_commit($conn);
        echo "<script>alert('Tarif berhasil ditambahkan'); window.location.href='../menu';</script>";
    } else {
        mysqli_rollback($conn);
        echo "<script>alert('Gagal menambahkan Tarif'); window.location.href='../menu';</script>";
    }
}
