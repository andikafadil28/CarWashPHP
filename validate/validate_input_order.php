<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
$kodeorder = $_SESSION['new_order_code'] ?? "";
unset($_SESSION['new_order_code']);
$no_Kendaraan = $_POST["no_Kendaraan"] ?? "";
$pelanggan = $_POST["pelanggan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$catatan = $_POST["catatan"] ?? "";
$message = "";

if (isset($_POST['input_order_proses'])) {
        if ($kodeorder === "") {
                echo "<script>alert('Form order tidak valid atau sudah dipakai'); window.location.href='../order';</script>";
                exit();
        }

        $kasir_id = (int) ($_SESSION['id_kantin'] ?? 0);
        $stmt = mysqli_prepare($conn, "INSERT INTO tb_order (id_order, pelanggan, jenis_Kendaraan, ukuran_Kendaraan, no_Kendaraan, catatan, kasir) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssi", $kodeorder, $pelanggan, $jenis_Kendaraan, $ukuran_Kendaraan, $no_Kendaraan, $catatan, $kasir_id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($query) {
                $message = '<script> window.location.href="../?x=orderitem&kode_order=' . urlencode($kodeorder) .
                        '&no_Kendaraan=' . urlencode($no_Kendaraan) .
                        '&pelanggan=' . urlencode($pelanggan) .
                        '&ukuran_Kendaraan=' . urlencode($ukuran_Kendaraan) .
                        '&jenis_Kendaraan=' . urlencode($jenis_Kendaraan) .
                        '&catatan=' . urlencode($catatan) . '";</script>';
        } else {
                echo "<script>alert('Gagal menambahkan order'); window.location.href='../order';</script>";
        }
}
echo $message;
