<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");

if (isset($_POST['toggle_kios_status'])) {
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    $status = isset($_POST["status"]) ? (int) $_POST["status"] : 0;
    $new_status = ($status === 1) ? 0 : 1;

    if ($id) {
        $stmt = mysqli_prepare($conn, "UPDATE tb_kios SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $new_status, $id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
            echo "<script>alert('Status kios berhasil diubah'); window.location.href='../kios';</script>";
        } else {
            echo "<script>alert('Gagal mengubah status kios'); window.location.href='../kios';</script>";
        }
    } else {
        echo "<script>alert('ID kios tidak valid'); window.location.href='../kios';</script>";
    }
}
?>
