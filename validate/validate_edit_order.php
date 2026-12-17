<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
$kodeorder = $_POST["kode_order"] ?? "";
$no_Kendaraan = $_POST["no_Kendaraan"] ?? "";
$pelanggan = $_POST["pelanggan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$catatan = $_POST["catatan"] ?? "";
$message = "";

if (isset($_POST['input_order_edit'])) {
        $stmt = mysqli_prepare($conn, "UPDATE tb_order SET pelanggan = ?, jenis_Kendaraan = ?, ukuran_Kendaraan = ?, no_Kendaraan = ?, catatan = ? WHERE id_order = ?");
        mysqli_stmt_bind_param($stmt, "ssssss", $pelanggan, $jenis_Kendaraan, $ukuran_Kendaraan, $no_Kendaraan, $catatan, $kodeorder);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                $message = '<script>alert("Order berhasil diupdate"); window.location.href="../order";</script>';
        } else {
                echo "<script>alert('Gagal mengupdate order'); window.location.href='../order';</script>";
        }
}
echo $message;


