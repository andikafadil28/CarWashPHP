<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nama = $_POST["nama"] ?? "";
$status = isset($_POST["status"]) ? (int) $_POST["status"] : 0;

if (isset($_POST['input_kios_edit'])) {
        if (!$id) {
                echo "<script>alert('ID kios tidak valid'); window.location.href='../kios';</script>";
                exit();
        }
        $stmt_cek = mysqli_prepare($conn, "SELECT 1 FROM tb_kios WHERE nama = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $nama);
        mysqli_stmt_execute($stmt_cek);
        $select_query = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($select_query) > 0) {
                mysqli_stmt_close($stmt_cek);
                echo "<script>alert('Username sudah terdaftar'); window.location.href='../user';</script>";
                exit();
        }
        mysqli_stmt_close($stmt_cek);

        $stmt = mysqli_prepare($conn, "UPDATE tb_kios SET nama = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $nama, $status, $id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('User berhasil Di Update'); window.location.href='../kios';</script>";
        } else {
                echo "<script>alert('Gagal Mengupdate user'); window.location.href='../kios';</script>";
        }
}
