<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (isset($_POST['input_kios_delete'])) {
      if (!$id) {
              echo "<script>alert('ID kios tidak valid'); window.location.href='../kios';</script>";
              exit();
      }
      $stmt = mysqli_prepare($conn, "DELETE FROM tb_kios WHERE id = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      $query = mysqli_stmt_execute($stmt);
      mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('User berhasil Di Hapus'); window.location.href='../kios';</script>";
        } else {
                echo "<script>alert('Gagal Menghapus user'); window.location.href='../kios';</script>";
        }
}
?>