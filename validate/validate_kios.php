<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$nama = $_POST["nama"] ?? "";
$status = isset($_POST["status"]) ? (int) $_POST["status"] : 0;

if (isset($_POST['input_kios_proses'])) {
        $stmt_cek = mysqli_prepare($conn, "SELECT 1 FROM tb_kios WHERE nama = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $nama);
        mysqli_stmt_execute($stmt_cek);
        $select_query = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($select_query) > 0) {
                mysqli_stmt_close($stmt_cek);
                echo "<script>alert('ID sudah terdaftar'); window.location.href='../kios';</script>";
                exit();
        }
        mysqli_stmt_close($stmt_cek);

        $stmt = mysqli_prepare($conn, "INSERT INTO tb_kios (nama, status) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "si", $nama, $status);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('Kios berhasil ditambahkan'); window.location.href='../kios';</script>";
        } else {
                echo "<script>alert('Gagal menambahkan Kios'); window.location.href='../kios';</script>";
        }
}
