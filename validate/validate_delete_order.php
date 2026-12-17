<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
$id_order = $_POST["id_order"] ?? "";

if (isset($_POST['input_order_delete'])) {
        $stmt_cek = mysqli_prepare($conn, "SELECT kode_order FROM tb_list_order WHERE kode_order = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $id_order);
        mysqli_stmt_execute($stmt_cek);
        $select_query = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($select_query) > 0) {
                mysqli_stmt_close($stmt_cek);
                echo "<script>alert('Order tidak dapat dihapus karena masih ada item terkait'); window.location.href='../order';</script>";
                exit();
        }
        mysqli_stmt_close($stmt_cek);

        $stmt = mysqli_prepare($conn, "DELETE FROM tb_order WHERE id_order = ?");
        mysqli_stmt_bind_param($stmt, "s", $id_order);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('Order berhasil Di Hapus'); window.location.href='../order';</script>";
        } else {
                echo "<script>alert('Gagal menghapus order'); window.location.href='../order';</script>";
        }
}
