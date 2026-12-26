<?php
session_start();
include_once "../inc/auth.php";
auth_require_login();
include "../Database/connect.php";
require_once "../inc/audit.php";

$kodeorder = (string) ($_POST['kode_order'] ?? '');
$no_Kendaraan = (string) ($_POST['no_Kendaraan'] ?? '');
$pelanggan = (string) ($_POST['pelanggan'] ?? '');
$catatan = (string) ($_POST['catatan'] ?? '');
$jenis_Kendaraan = (string) ($_POST['jenis_Kendaraan'] ?? '');
$ukuran_Kendaraan = (string) ($_POST['ukuran_Kendaraan'] ?? '');
$bayar = filter_var($_POST['bayar'] ?? null, FILTER_VALIDATE_FLOAT);
$diskon = filter_var($_POST['diskon'] ?? null, FILTER_VALIDATE_FLOAT);
$metodePembayaran = (string) ($_POST['metode_pembayaran'] ?? '');
$redirect = '../?x=orderitem&kode_order=' . urlencode($kodeorder)
    . '&no_Kendaraan=' . urlencode($no_Kendaraan)
    . '&pelanggan=' . urlencode($pelanggan)
    . '&catatan=' . urlencode($catatan)
    . '&jenis_Kendaraan=' . urlencode($jenis_Kendaraan)
    . '&ukuran_Kendaraan=' . urlencode($ukuran_Kendaraan)
    . '&diskon=' . urlencode((string) ($diskon ?: 0));

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['proses_bayar'])) {
    http_response_code(405);
    exit('Method Not Allowed');
}
if ($bayar === false || $diskon === false || $bayar < 0 || $diskon < 0 || $kodeorder === '' || !in_array($metodePembayaran, ['Tunai', 'Transfer', 'QRIS', 'Kartu'], true)) {
    http_response_code(400);
    exit('Nominal pembayaran tidak valid.');
}

mysqli_begin_transaction($conn);
try {
    $orderLock = mysqli_prepare($conn, "SELECT id_order FROM tb_order WHERE id_order = ? FOR UPDATE");
    if (!$orderLock) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($orderLock, 's', $kodeorder);
    mysqli_stmt_execute($orderLock);
    if (!mysqli_stmt_get_result($orderLock)->num_rows) throw new RuntimeException('Order tidak ditemukan.');
    mysqli_stmt_close($orderLock);
    $stmtItems = mysqli_prepare($conn, "SELECT lo.jumlah, COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) AS harga_satuan, COALESCE(lo.nominal_pt, t.bill_PT) AS nominal_pt, COALESCE(lo.nominal_karyawan, t.bill_Karyawan) AS nominal_karyawan FROM tb_list_order lo JOIN tb_tarif t ON t.id = lo.tarif WHERE lo.kode_order = ? FOR UPDATE");
    if (!$stmtItems) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($stmtItems, 's', $kodeorder);
    mysqli_stmt_execute($stmtItems);
    $items = mysqli_stmt_get_result($stmtItems);
    $itemCount = mysqli_num_rows($items);
    $subtotal = $ptTotal = $employeeTotal = 0.0;
    while ($item = mysqli_fetch_assoc($items)) {
        $subtotal += (float) $item['harga_satuan'] * (int) $item['jumlah'];
        $ptTotal += (float) $item['nominal_pt'] * (int) $item['jumlah'];
        $employeeTotal += (float) $item['nominal_karyawan'] * (int) $item['jumlah'];
    }
    mysqli_stmt_close($stmtItems);
    if ($itemCount < 1 || $subtotal <= 0 || $diskon > $subtotal) throw new RuntimeException('Order kosong atau diskon tidak valid.');
    if ($employeeTotal < 0 || $ptTotal < 0 || abs(($employeeTotal + $ptTotal) - $subtotal) > 0.01) {
        throw new RuntimeException('Snapshot pembagian order tidak valid; jangan proses pembayaran.');
    }

    $taxResult = mysqli_query($conn, "SELECT enabled, rate FROM tb_tax_setting WHERE id = 1");
    if (!$taxResult || !$taxSetting = mysqli_fetch_assoc($taxResult)) throw new RuntimeException('Pengaturan PPN belum tersedia.');
    $ppn = (int) $taxSetting['enabled'] === 1 ? round($subtotal * (float) $taxSetting['rate'] / 100, 2) : 0.0;
    $grand_total = $subtotal - $diskon + $ppn;
    if ($bayar < $grand_total) throw new RuntimeException('Jumlah bayar tidak cukup.');
    $ratio = ($subtotal - $diskon) / $subtotal;
    $nominal_pt = round($ptTotal * $ratio, 2);
    $netAllocation = round(($employeeTotal + $ptTotal) * $ratio, 2);
    $nominal_karyawan = $netAllocation - $nominal_pt;

    $paidStmt = mysqli_prepare($conn, "SELECT status_pembayaran FROM tb_bayar WHERE id_bayar = ? FOR UPDATE");
    if (!$paidStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($paidStmt, 's', $kodeorder);
    mysqli_stmt_execute($paidStmt);
    $paymentRecord = mysqli_fetch_assoc(mysqli_stmt_get_result($paidStmt));
    mysqli_stmt_close($paidStmt);
    if ($paymentRecord && $paymentRecord['status_pembayaran'] === 'Lunas') throw new RuntimeException('Order sudah dibayar.');
    $stmtItemsCheck = mysqli_prepare($conn, "SELECT 1 FROM tb_list_order WHERE kode_order = ? AND status <> 'Lunas' LIMIT 1");
    mysqli_stmt_bind_param($stmtItemsCheck, 's', $kodeorder);
    mysqli_stmt_execute($stmtItemsCheck);
    $unpaidItemsExist = mysqli_stmt_get_result($stmtItemsCheck)->num_rows > 0;
    mysqli_stmt_close($stmtItemsCheck);
    if (!$unpaidItemsExist) throw new RuntimeException('Tidak ada item order yang menunggu pembayaran.');

    $stmt = $paymentRecord
        ? mysqli_prepare($conn, "UPDATE tb_bayar SET nominal_uang = ?, jumlah_bayar = ?, ppn = ?, nominal_pt = ?, nominal_karyawan = ?, diskon = ?, waktu_bayar = NOW(), metode_pembayaran = ?, status_pembayaran = 'Lunas', alasan_koreksi = NULL, dikoreksi_oleh = NULL WHERE id_bayar = ?")
        : mysqli_prepare($conn, "INSERT INTO tb_bayar (id_bayar, nominal_uang, jumlah_bayar, ppn, nominal_pt, nominal_karyawan, diskon, waktu_bayar, kode_order_bayar, metode_pembayaran) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    if ($paymentRecord) {
        mysqli_stmt_bind_param($stmt, 'ddddddss', $bayar, $grand_total, $ppn, $nominal_pt, $nominal_karyawan, $diskon, $metodePembayaran, $kodeorder);
    } else {
        mysqli_stmt_bind_param($stmt, 'sddddddss', $kodeorder, $bayar, $grand_total, $ppn, $nominal_pt, $nominal_karyawan, $diskon, $kodeorder, $metodePembayaran);
    }
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);

    audit_log($conn, 'payment', 'order', $kodeorder, null, [
        'metode_pembayaran' => $metodePembayaran,
        'jumlah_bayar' => $grand_total,
        'diskon' => $diskon,
        'ppn' => $ppn,
    ]);

    $stmt = mysqli_prepare($conn, "UPDATE tb_list_order SET status = 'Lunas' WHERE kode_order = ?");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($stmt, 's', $kodeorder);
    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) < 1) throw new RuntimeException('Order tidak memiliki item yang dapat dibayar.');
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    $change = $bayar - $grand_total;
    $redirect .= '&paid=1&change=' . urlencode((string) round($change, 2));
    header('Location: ' . $redirect);
    exit();
} catch (Throwable $error) {
    mysqli_rollback($conn);
    error_log('Payment transaction failed: ' . $error->getMessage());
    $knownMessage = in_array($error->getMessage(), [
        'Order tidak ditemukan.', 'Order kosong atau diskon tidak valid.',
        'Jumlah bayar tidak cukup.', 'Order sudah dibayar.',
        'Tidak ada item order yang menunggu pembayaran.',
        'Pengaturan PPN belum tersedia.',
        'Snapshot pembagian order tidak valid; jangan proses pembayaran.',
    ], true);
    http_response_code($knownMessage ? 400 : 500);
    echo $knownMessage
        ? htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8')
        : 'Pembayaran gagal diproses. Periksa koneksi dan coba lagi.';
}
