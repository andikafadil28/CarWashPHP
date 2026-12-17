<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$nama_tarif = $_POST["nama_tarif"] ?? "";
$keterangan = $_POST["keterangan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$harga_PT = (float) ($_POST["harga_PT"] ?? 0);
$harga_Karyawan = (float) ($_POST["harga_Karyawan"] ?? 0);
$status = isset($_POST["status_aktif"]) ? 1 : 0;

if (isset($_POST['input_menu_proses'])) {
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_tarif (nama_tarif, keterangan_tarif, bill_PT, bill_Karyawan, jenis_Kendaraan, ukuran_Kendaraan, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssddssi", $nama_tarif, $keterangan, $harga_PT, $harga_Karyawan, $jenis_Kendaraan, $ukuran_Kendaraan, $status);
    $query = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($query) {
        echo "<script>alert('Tarif berhasil ditambahkan'); window.location.href='../menu';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan Tarif'); window.location.href='../menu';</script>";
    }
}
