<?php
session_start();
include_once '../inc/auth.php';
auth_require_admin();
include '../Database/connect.php';
require_once '../inc/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}
$orderId = trim((string) ($_POST['kode_order'] ?? ''));
$reason = trim((string) ($_POST['alasan_koreksi'] ?? ''));
if ($orderId === '' || $reason === '' || strlen($reason) > 500) {
    http_response_code(400);
    exit('Alasan pembatalan wajib diisi (maksimal 500 karakter).');
}

mysqli_begin_transaction($conn);
try {
    $orderLock = mysqli_prepare($conn, 'SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE');
    mysqli_stmt_bind_param($orderLock, 's', $orderId);
    mysqli_stmt_execute($orderLock);
    if (!mysqli_stmt_get_result($orderLock)->num_rows) throw new RuntimeException('Order tidak ditemukan.');
    mysqli_stmt_close($orderLock);

    $paymentStmt = mysqli_prepare($conn, "SELECT nominal_uang, jumlah_bayar, ppn, nominal_pt, nominal_karyawan, diskon, metode_pembayaran, status_pembayaran FROM tb_bayar WHERE id_bayar = ? FOR UPDATE");
    mysqli_stmt_bind_param($paymentStmt, 's', $orderId);
    mysqli_stmt_execute($paymentStmt);
    $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($paymentStmt));
    mysqli_stmt_close($paymentStmt);
    if (!$payment || $payment['status_pembayaran'] !== 'Lunas') throw new RuntimeException('Pembayaran aktif tidak ditemukan.');

    $update = mysqli_prepare($conn, "UPDATE tb_bayar SET status_pembayaran = 'Dibatalkan', alasan_koreksi = ?, dikoreksi_oleh = ? WHERE id_bayar = ?");
    $actorId = (int) $_SESSION['id_kantin'];
    mysqli_stmt_bind_param($update, 'sis', $reason, $actorId, $orderId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException(mysqli_stmt_error($update));
    mysqli_stmt_close($update);

    $items = mysqli_prepare($conn, "UPDATE tb_list_order SET status = '0' WHERE kode_order = ?");
    mysqli_stmt_bind_param($items, 's', $orderId);
    if (!mysqli_stmt_execute($items)) throw new RuntimeException(mysqli_stmt_error($items));
    mysqli_stmt_close($items);
    audit_log($conn, 'payment_cancel', 'order', $orderId, $payment, ['status_pembayaran' => 'Dibatalkan', 'alasan' => $reason]);
    mysqli_commit($conn);
    header('Location: ../?x=orderitem&kode_order=' . urlencode($orderId) . '&payment_cancelled=1');
    exit;
} catch (Throwable $error) {
    mysqli_rollback($conn);
    error_log('Cancel payment failed: ' . $error->getMessage());
    $known = in_array($error->getMessage(), ['Order tidak ditemukan.', 'Pembayaran aktif tidak ditemukan.'], true);
    http_response_code($known ? 409 : 500);
    exit($known ? htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') : 'Pembayaran tidak dapat dibatalkan saat ini.');
}
