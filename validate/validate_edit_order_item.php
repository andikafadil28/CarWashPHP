<?php
session_start();
include_once "../inc/auth.php";
auth_require_login();
include "../Database/connect.php";
require_once "../inc/split.php";

$kodeorder = (string) ($_POST['kode_order'] ?? '');
$menu = filter_input(INPUT_POST, 'menu', FILTER_VALIDATE_INT);
$jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
$id_list_order = filter_input(INPUT_POST, 'id_list_order', FILTER_VALIDATE_INT);
$catatan_order = substr(trim((string) ($_POST['catatan_order'] ?? '')), 0, 255);
$redirect = '../?x=orderitem&kode_order=' . urlencode($kodeorder)
    . '&no_Kendaraan=' . urlencode($_POST['no_Kendaraan'] ?? '')
    . '&pelanggan=' . urlencode($_POST['pelanggan'] ?? '')
    . '&catatan=' . urlencode($_POST['catatan'] ?? '')
    . '&jenis_Kendaraan=' . urlencode($_POST['jenis_Kendaraan'] ?? '')
    . '&ukuran_Kendaraan=' . urlencode($_POST['ukuran_Kendaraan'] ?? '');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['edit_order_item']) || !$id_list_order || !$menu || !$jumlah || $jumlah < 1 || $jumlah > 10000) {
        throw new InvalidArgumentException('Data item tidak valid.');
    }
    mysqli_begin_transaction($conn);
    $transactionStarted = true;
    $orderLock = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
    if (!$orderLock) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($orderLock, 's', $kodeorder);
    mysqli_stmt_execute($orderLock);
    if (!mysqli_stmt_get_result($orderLock)->num_rows) throw new InvalidArgumentException('Order tidak ditemukan.');
    mysqli_stmt_close($orderLock);
    $version = split_version($conn);
    $ownerStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_list_order WHERE id_list_order = ? AND kode_order = ?");
    if (!$ownerStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($ownerStmt, 'is', $id_list_order, $kodeorder);
    mysqli_stmt_execute($ownerStmt);
    $ownsItem = mysqli_stmt_get_result($ownerStmt)->num_rows > 0;
    mysqli_stmt_close($ownerStmt);
    if (!$ownsItem) throw new InvalidArgumentException('Item tidak ditemukan pada order tersebut.');
    $paidLocked = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
    mysqli_stmt_bind_param($paidLocked, 's', $kodeorder);
    mysqli_stmt_execute($paidLocked);
    $isPaid = mysqli_stmt_get_result($paidLocked)->num_rows > 0;
    mysqli_stmt_close($paidLocked);
    if ($isPaid) throw new RuntimeException('Order sudah dibayar.');

    $tarifStmt = mysqli_prepare($conn, "SELECT bill_PT + bill_Karyawan AS harga FROM tb_tarif WHERE id = ? AND status = 1");
    if (!$tarifStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($tarifStmt, 'i', $menu);
    mysqli_stmt_execute($tarifStmt);
    $tarif = mysqli_fetch_assoc(mysqli_stmt_get_result($tarifStmt));
    mysqli_stmt_close($tarifStmt);
    if (!$tarif) throw new InvalidArgumentException('Tarif tidak tersedia.');

    $parties = split_get_active($conn);
    if (count($parties) !== 2 || abs(array_sum(array_column($parties, 'persentase')) - 100) > 0.001) {
        throw new RuntimeException('Pengaturan pembagian harus memiliki dua pihak dan berjumlah 100%.');
    }
    $parts = array_values(split_allocate((float) $tarif['harga'], $parties, split_is_enabled($conn)));
    $harga = (float) $tarif['harga'];
    $pt = $parts[0];
    $karyawan = $parts[1];

    $stmt = mysqli_prepare($conn, "UPDATE tb_list_order SET tarif = ?, jumlah = ?, catatan_order = ?, harga_satuan = ?, nominal_pt = ?, nominal_karyawan = ?, versi_split = ? WHERE id_list_order = ? AND kode_order = ?");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($stmt, 'iisdddiis', $menu, $jumlah, $catatan_order, $harga, $pt, $karyawan, $version, $id_list_order, $kodeorder);
    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) < 1) throw new RuntimeException('Gagal memperbarui item.');
    mysqli_stmt_close($stmt);
    mysqli_commit($conn);
    $transactionStarted = false;
    header('Location: ' . $redirect);
    exit;
} catch (Throwable $e) {
    if (!empty($transactionStarted)) mysqli_rollback($conn);
    error_log('Edit order item failed: ' . $e->getMessage());
    $knownMessage = $e instanceof InvalidArgumentException || in_array($e->getMessage(), [
        'Order sudah dibayar.', 'Pengaturan pembagian harus memiliki dua pihak dan berjumlah 100%.',
    ], true);
    http_response_code($knownMessage ? 400 : 500);
    echo $knownMessage ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : 'Layanan tidak dapat diperbarui saat ini. Coba lagi.';
}
