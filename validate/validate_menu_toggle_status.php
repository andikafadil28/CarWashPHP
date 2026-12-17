<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");

if (isset($_POST['toggle_menu_status'])) {
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    $status = isset($_POST["status"]) ? (int) $_POST["status"] : 0;
    $new_status = ($status === 1) ? 0 : 1;

    if ($id) {
        $stmt = mysqli_prepare($conn, "UPDATE tb_tarif SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $new_status, $id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
            echo "<script>alert('Status tarif berhasil diubah'); window.location.href='../menu';</script>";
        } else {
            echo "<script>alert('Gagal mengubah status tarif'); window.location.href='../menu';</script>";
        }
    } else {
        echo "<script>alert('ID tarif tidak valid'); window.location.href='../menu';</script>";
    }
}
