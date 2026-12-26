<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
require_once "../inc/audit.php";
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (isset($_POST['input_menu_delete'])) {
      if (!$id) {
            echo "<script>alert('ID tarif tidak valid'); window.location.href='../menu';</script>";
            exit();
      }
      $snapshotStmt = mysqli_prepare($conn, "SELECT id, nama_tarif, bill_PT + bill_Karyawan AS harga, jenis_Kendaraan, ukuran_Kendaraan, status FROM tb_tarif WHERE id = ?");
      mysqli_stmt_bind_param($snapshotStmt, 'i', $id);
      mysqli_stmt_execute($snapshotStmt);
      $snapshot = mysqli_fetch_assoc(mysqli_stmt_get_result($snapshotStmt));
      mysqli_stmt_close($snapshotStmt);
      mysqli_begin_transaction($conn);
      $stmt = mysqli_prepare($conn, "DELETE FROM tb_tarif WHERE id = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      $query = mysqli_stmt_execute($stmt);
      $dbError = mysqli_error($conn);
      mysqli_stmt_close($stmt);
      if ($query) {
            if ($snapshot) audit_log($conn, 'delete', 'tarif', (string) $id, $snapshot, null);
            mysqli_commit($conn);
            echo "<script>alert('Menu berhasil Di Hapus'); window.location.href='../menu';</script>";
      } else {
            mysqli_rollback($conn);
            if (stripos($dbError, 'foreign key') !== false) {
                  echo "<script>alert('Menu tidak bisa dihapus karena masih dipakai pada data order.'); window.location.href='../menu';</script>";
            } else {
                  echo "<script>alert('Gagal Menghapus menu'); window.location.href='../menu';</script>";
            }
      }
}
