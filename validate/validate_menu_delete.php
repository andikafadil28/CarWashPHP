<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (isset($_POST['input_menu_delete'])) {
      if (!$id) {
            echo "<script>alert('ID tarif tidak valid'); window.location.href='../menu';</script>";
            exit();
      }
      $stmt = mysqli_prepare($conn, "DELETE FROM tb_tarif WHERE id = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      $query = mysqli_stmt_execute($stmt);
      $dbError = mysqli_error($conn);
      mysqli_stmt_close($stmt);
      if ($query) {
            echo "<script>alert('Menu berhasil Di Hapus'); window.location.href='../menu';</script>";
      } else {
            if (stripos($dbError, 'foreign key') !== false) {
                  echo "<script>alert('Menu tidak bisa dihapus karena masih dipakai pada data order.'); window.location.href='../menu';</script>";
            } else {
                  echo "<script>alert('Gagal Menghapus menu'); window.location.href='../menu';</script>";
            }
      }
}
