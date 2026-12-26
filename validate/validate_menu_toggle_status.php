<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
require_once "../inc/audit.php";

if (isset($_POST['toggle_menu_status'])) {
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    $status = isset($_POST["status"]) ? (int) $_POST["status"] : 0;
    $new_status = ($status === 1) ? 0 : 1;

    if ($id) {
        $oldStmt = mysqli_prepare($conn, "SELECT status, nama_tarif FROM tb_tarif WHERE id = ?");
        mysqli_stmt_bind_param($oldStmt, 'i', $id);
        mysqli_stmt_execute($oldStmt);
        $oldTarif = mysqli_fetch_assoc(mysqli_stmt_get_result($oldStmt));
        mysqli_stmt_close($oldStmt);
        if (!$oldTarif) { http_response_code(404); exit('Tarif tidak ditemukan.'); }
        $new_status = (int) $oldTarif['status'] === 1 ? 0 : 1;
        mysqli_begin_transaction($conn);
        $stmt = mysqli_prepare($conn, "UPDATE tb_tarif SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $new_status, $id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
            audit_log($conn, 'status_change', 'tarif', (string) $id, $oldTarif, ['status' => $new_status]);
            mysqli_commit($conn);
            echo "<script>alert('Status tarif berhasil diubah'); window.location.href='../menu';</script>";
        } else {
            mysqli_rollback($conn);
            echo "<script>alert('Gagal mengubah status tarif'); window.location.href='../menu';</script>";
        }
    } else {
        echo "<script>alert('ID tarif tidak valid'); window.location.href='../menu';</script>";
    }
}
