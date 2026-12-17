<?php
session_start();
include_once "../inc/auth.php";
auth_require_login();
include "../Database/connect.php";
require_once "../inc/split.php";

$kodeorder = $_POST['kode_order'] ?? '';
$menu = filter_input(INPUT_POST, 'menu', FILTER_VALIDATE_INT);
$jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
$catatan_order = substr(trim((string) ($_POST['catatan_order'] ?? '')), 0, 255);
$is_addon = isset($_POST['input_addon_proses']);
$redirect = '../?x=orderitem&kode_order=' . urlencode($kodeorder)
    . '&no_Kendaraan=' . urlencode($_POST['no_Kendaraan'] ?? '')
    . '&pelanggan=' . urlencode($_POST['pelanggan'] ?? '')
    . '&catatan=' . urlencode($_POST['catatan'] ?? '')
    . '&jenis_Kendaraan=' . urlencode($_POST['jenis_Kendaraan'] ?? '')
    . '&ukuran_Kendaraan=' . urlencode($_POST['ukuran_Kendaraan'] ?? '');

try {
    if ((!isset($_POST['input_order_item_proses']) && !$is_addon) || !$menu || !$jumlah || $jumlah < 1 || $jumlah > 10000) {
        throw new InvalidArgumentException('Item atau jumlah tidak valid.');
    }
    mysqli_begin_transaction($conn);
    $transactionStarted = true;
    $orderStmt = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
    if (!$orderStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($orderStmt, 's', $kodeorder);
    mysqli_stmt_execute($orderStmt);
    $orderExists = mysqli_stmt_get_result($orderStmt)->num_rows > 0;
    mysqli_stmt_close($orderStmt);
    if (!$orderExists) throw new InvalidArgumentException('Order tidak ditemukan.');
    $version = split_version($conn);
    $parties = split_get_active($conn);
    if (count($parties) !== 2 || abs(array_sum(array_column($parties, 'persentase')) - 100) > 0.001) {
        throw new RuntimeException('Pengaturan pembagian harus berjumlah 100% dan dua pihak aktif.');
    }
    $paidStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? LIMIT 1");
    mysqli_stmt_bind_param($paidStmt, 's', $kodeorder);
    mysqli_stmt_execute($paidStmt);
    $isPaid = mysqli_stmt_get_result($paidStmt)->num_rows > 0;
    mysqli_stmt_close($paidStmt);
    if ($isPaid) throw new InvalidArgumentException('Order sudah dibayar dan tidak bisa ditambah item.');

    $tarifStmt = mysqli_prepare($conn, "SELECT bill_PT + bill_Karyawan AS harga FROM tb_tarif WHERE id = ? AND status = 1");
    if (!$tarifStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($tarifStmt, 'i', $menu);
    mysqli_stmt_execute($tarifStmt);
    $tarif = mysqli_fetch_assoc(mysqli_stmt_get_result($tarifStmt));
    mysqli_stmt_close($tarifStmt);
    if (!$tarif) throw new InvalidArgumentException('Tarif tidak tersedia.');

    $allocations = split_allocate((float) $tarif['harga'], $parties);
    $shareAmounts = array_values($allocations);
    if (count($shareAmounts) !== 2) throw new RuntimeException('Skema saat ini hanya mendukung dua pihak.');
    $harga_satuan = (float) $tarif['harga'];
    $nominal_pt = $shareAmounts[0];
    $nominal_karyawan = $shareAmounts[1];
    $version = split_version($conn);
    $duplicateStmt = mysqli_prepare($conn, "SELECT 1 FROM tb_list_order WHERE kode_order = ? AND tarif = ? FOR UPDATE");
    if (!$duplicateStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($duplicateStmt, 'si', $kodeorder, $menu);
    mysqli_stmt_execute($duplicateStmt);
    if (mysqli_stmt_get_result($duplicateStmt)->num_rows > 0) throw new InvalidArgumentException('Item sudah terdaftar dalam order ini.');
    mysqli_stmt_close($duplicateStmt);

    $stmt = mysqli_prepare($conn, "INSERT INTO tb_list_order (kode_order, tarif, jumlah, catatan_order, status, harga_satuan, nominal_pt, nominal_karyawan, versi_split) VALUES (?, ?, ?, ?, '0', ?, ?, ?, ?)");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($stmt, 'sisddddi', $kodeorder, $menu, $jumlah, $catatan_order, $harga_satuan, $nominal_pt, $nominal_karyawan, $version);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    mysqli_commit($conn);
    $transactionStarted = false;
    header('Location: ' . $redirect);
    exit;
} catch (Throwable $e) {
    if (!empty($transactionStarted)) mysqli_rollback($conn);
    error_log('Add order item failed: ' . $e->getMessage());
    http_response_code(400);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
