<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
$kodeorder = $_POST["kode_order"] ?? "";
$no_Kendaraan = $_POST["no_Kendaraan"] ?? "";
$pelanggan = $_POST["pelanggan"] ?? "";
$catatan = $_POST["catatan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$redirect = "../?x=orderitem&kode_order=" . urlencode($kodeorder) .
        "&no_Kendaraan=" . urlencode($no_Kendaraan) .
        "&pelanggan=" . urlencode($pelanggan) .
        "&catatan=" . urlencode($catatan) .
        "&jenis_Kendaraan=" . urlencode($jenis_Kendaraan) .
        "&ukuran_Kendaraan=" . urlencode($ukuran_Kendaraan);

if (isset($_POST['delete_order_item'])) {
        $id_list_order = filter_input(INPUT_POST, "id_list_order", FILTER_VALIDATE_INT);
        if (!$id_list_order) {
                echo "<script>alert('ID item tidak valid'); window.location.href='" . $redirect . "';</script>";
                exit();
        }
        mysqli_begin_transaction($conn);
        $orderLock = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
        mysqli_stmt_bind_param($orderLock, 's', $kodeorder);
        mysqli_stmt_execute($orderLock);
        if (!mysqli_stmt_get_result($orderLock)->num_rows) { mysqli_rollback($conn); http_response_code(404); exit('Order tidak ditemukan.'); }
        mysqli_stmt_close($orderLock);
        $ownerStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_list_order WHERE id_list_order = ? AND kode_order = ?");
        mysqli_stmt_bind_param($ownerStmt, 'is', $id_list_order, $kodeorder);
        mysqli_stmt_execute($ownerStmt);
        $ownsItem = mysqli_stmt_get_result($ownerStmt)->num_rows > 0;
        mysqli_stmt_close($ownerStmt);
        if (!$ownsItem) { mysqli_rollback($conn); http_response_code(404); exit('Item tidak ditemukan.'); }
        $paidStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
        mysqli_stmt_bind_param($paidStmt, 's', $kodeorder);
        mysqli_stmt_execute($paidStmt);
        $isPaid = mysqli_stmt_get_result($paidStmt)->num_rows > 0;
        mysqli_stmt_close($paidStmt);
        if ($isPaid) {
                mysqli_rollback($conn);
                http_response_code(409);
                exit('Order sudah dibayar.');
        }
        $stmt = mysqli_prepare($conn, "DELETE FROM tb_list_order WHERE id_list_order = ? AND kode_order = ?");
        mysqli_stmt_bind_param($stmt, "is", $id_list_order, $kodeorder);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                mysqli_commit($conn);
                echo "<script>window.location.href='" . $redirect . "';</script>";
        } else {
                mysqli_rollback($conn);
                echo "<script>alert('Gagal menghapus item'); window.location.href='" . $redirect . "';</script>";
        }
}
?>
