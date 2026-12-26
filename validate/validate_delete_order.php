<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
require_once "../inc/audit.php";
$id_order = $_POST["id_order"] ?? "";

if (isset($_POST['input_order_delete'])) {
        mysqli_begin_transaction($conn);
        $orderLock = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
        mysqli_stmt_bind_param($orderLock, 's', $id_order);
        mysqli_stmt_execute($orderLock);
        $orderExists = mysqli_stmt_get_result($orderLock)->num_rows > 0;
        mysqli_stmt_close($orderLock);
        if (!$orderExists) { mysqli_rollback($conn); http_response_code(404); exit('Order tidak ditemukan.'); }
        $paidStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
        mysqli_stmt_bind_param($paidStmt, 's', $id_order);
        mysqli_stmt_execute($paidStmt);
        $isPaid = mysqli_stmt_get_result($paidStmt)->num_rows > 0;
        mysqli_stmt_close($paidStmt);
        if ($isPaid) { mysqli_rollback($conn); http_response_code(409); exit('Order lunas tidak dapat dihapus.'); }
        $historyStmt = mysqli_prepare($conn, "SELECT status_pembayaran FROM tb_bayar WHERE id_bayar = ? LIMIT 1");
        mysqli_stmt_bind_param($historyStmt, 's', $id_order);
        mysqli_stmt_execute($historyStmt);
        $hasPaymentHistory = mysqli_stmt_get_result($historyStmt)->num_rows > 0;
        mysqli_stmt_close($historyStmt);
        if ($hasPaymentHistory) { mysqli_rollback($conn); http_response_code(409); exit('Order yang pernah dibayar tidak dapat dihapus; batalkan pembayaran dengan alasan.'); }
        $snapshotStmt = mysqli_prepare($conn, "SELECT pelanggan, no_Kendaraan, jenis_Kendaraan, ukuran_Kendaraan, catatan FROM tb_order WHERE id_order = ?");
        mysqli_stmt_bind_param($snapshotStmt, 's', $id_order);
        mysqli_stmt_execute($snapshotStmt);
        $orderSnapshot = mysqli_fetch_assoc(mysqli_stmt_get_result($snapshotStmt));
        mysqli_stmt_close($snapshotStmt);
        $stmt_cek = mysqli_prepare($conn, "SELECT kode_order FROM tb_list_order WHERE kode_order = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $id_order);
        mysqli_stmt_execute($stmt_cek);
        $select_query = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($select_query) > 0) {
                mysqli_stmt_close($stmt_cek);
                mysqli_rollback($conn);
                echo "<script>alert('Order tidak dapat dihapus karena masih ada item terkait'); window.location.href='../order';</script>";
                exit();
        }
        mysqli_stmt_close($stmt_cek);

        $stmt = mysqli_prepare($conn, "DELETE FROM tb_order WHERE id_order = ?");
        mysqli_stmt_bind_param($stmt, "s", $id_order);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                audit_log($conn, 'delete', 'order', (string) $id_order, $orderSnapshot, null);
                mysqli_commit($conn);
                echo "<script>alert('Order berhasil Di Hapus'); window.location.href='../order';</script>";
        } else {
                mysqli_rollback($conn);
                echo "<script>alert('Gagal menghapus order'); window.location.href='../order';</script>";
        }
}
