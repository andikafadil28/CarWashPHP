<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
require_once "../inc/customer.php";
$kodeorder = $_POST["kode_order"] ?? "";
$no_Kendaraan = $_POST["no_Kendaraan"] ?? "";
$pelanggan = $_POST["pelanggan"] ?? "";
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$catatan = $_POST["catatan"] ?? "";
$message = "";

if (isset($_POST['input_order_edit'])) {
        $no_Kendaraan = strtoupper(preg_replace('/\s+/', ' ', trim((string) $no_Kendaraan)));
        $pelanggan = trim((string) $pelanggan);
        $catatan = substr(trim((string) $catatan), 0, 250);
        if ($kodeorder === '' || $no_Kendaraan === '' || $pelanggan === '' || strlen($pelanggan) > 100
            || !preg_match('/^[A-Z0-9 -]+$/', $no_Kendaraan)
            || !in_array($jenis_Kendaraan, ['Mobil', 'Motor'], true)
            || !in_array($ukuran_Kendaraan, ['Besar', 'Sedang', 'Kecil'], true)) {
                http_response_code(400);
                exit('Data order tidak valid.');
        }
        $query = false;
        try {
                mysqli_begin_transaction($conn);
                $lock = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
                mysqli_stmt_bind_param($lock, 's', $kodeorder);
                mysqli_stmt_execute($lock);
                $exists = mysqli_stmt_get_result($lock)->num_rows > 0;
                mysqli_stmt_close($lock);
                $paid = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
                mysqli_stmt_bind_param($paid, 's', $kodeorder);
                mysqli_stmt_execute($paid);
                $isPaid = mysqli_stmt_get_result($paid)->num_rows > 0;
                mysqli_stmt_close($paid);
                if (!$exists) throw new RuntimeException('Order tidak ditemukan.');
                if ($isPaid) throw new RuntimeException('Order lunas tidak dapat diubah.');
                $oldStmt = mysqli_prepare($conn, "SELECT pelanggan, no_Kendaraan, jenis_Kendaraan, ukuran_Kendaraan, catatan FROM tb_order WHERE id_order = ?");
                mysqli_stmt_bind_param($oldStmt, 's', $kodeorder);
                mysqli_stmt_execute($oldStmt);
                $oldOrder = mysqli_fetch_assoc(mysqli_stmt_get_result($oldStmt));
                mysqli_stmt_close($oldStmt);
                $vehicleId = customer_save_vehicle($conn, $pelanggan, $no_Kendaraan, $jenis_Kendaraan, $ukuran_Kendaraan);
                $stmt = mysqli_prepare($conn, "UPDATE tb_order SET pelanggan = ?, jenis_Kendaraan = ?, ukuran_Kendaraan = ?, no_Kendaraan = ?, catatan = ?, id_kendaraan = ? WHERE id_order = ?");
                mysqli_stmt_bind_param($stmt, "sssssis", $pelanggan, $jenis_Kendaraan, $ukuran_Kendaraan, $no_Kendaraan, $catatan, $vehicleId, $kodeorder);
                if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                audit_log($conn, 'update', 'order', (string) $kodeorder, $oldOrder, [
                        'pelanggan' => $pelanggan, 'no_Kendaraan' => $no_Kendaraan,
                        'jenis_Kendaraan' => $jenis_Kendaraan, 'ukuran_Kendaraan' => $ukuran_Kendaraan,
                        'catatan' => $catatan,
                ]);
                mysqli_commit($conn);
                $query = true;
        } catch (Throwable $error) {
                mysqli_rollback($conn);
                error_log('Edit order failed: ' . $error->getMessage());
                if ($error->getMessage() === 'Order lunas tidak dapat diubah.') {
                        http_response_code(409);
                        exit($error->getMessage());
                }
        }
        if ($query) {
                $message = '<script>alert("Order berhasil diupdate"); window.location.href="../order";</script>';
        } else {
                echo "<script>alert('Gagal mengupdate order'); window.location.href='../order';</script>";
        }
}
echo $message;


