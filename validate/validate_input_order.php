<?php
session_start();
include("../inc/auth.php");
auth_require_login();

include("../Database/connect.php");
require_once "../inc/customer.php";
require_once "../inc/audit.php";
require_once "../inc/split.php";
$kodeorder = $_SESSION['new_order_code'] ?? "";
unset($_SESSION['new_order_code']);
$no_Kendaraan = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($_POST["no_Kendaraan"] ?? ""))));
$pelanggan = trim((string) ($_POST["pelanggan"] ?? ""));
$ukuran_Kendaraan = $_POST["ukuran_Kendaraan"] ?? "";
$jenis_Kendaraan = $_POST["jenis_Kendaraan"] ?? "";
$catatan = $_POST["catatan"] ?? "";
$mainServiceRaw = trim((string) ($_POST['layanan_utama'] ?? ''));
$mainServiceId = $mainServiceRaw === '' ? null : filter_var($mainServiceRaw, FILTER_VALIDATE_INT);
$message = "";

if (isset($_POST['input_order_proses'])) {
        if ($no_Kendaraan === '' || strlen($no_Kendaraan) > 50 || !preg_match('/^[A-Z0-9 -]+$/', $no_Kendaraan)) {
                echo "<script>alert('Nomor kendaraan wajib diisi dan hanya boleh berisi huruf, angka, spasi, atau tanda hubung'); window.location.href='../order';</script>";
                exit();
        }
        if ($pelanggan === '' || strlen($pelanggan) > 50) {
                echo "<script>alert('Nama pelanggan wajib diisi maksimal 50 karakter'); window.location.href='../order';</script>";
                exit();
        }
        if ($kodeorder === "") {
                echo "<script>alert('Form order tidak valid atau sudah dipakai'); window.location.href='../order';</script>";
                exit();
        }
        if ($mainServiceRaw !== '' && (!$mainServiceId || $mainServiceId < 1)) {
                echo "<script>alert('Layanan utama tidak valid'); window.location.href='../order';</script>";
                exit();
        }

        if (!in_array($jenis_Kendaraan, ['Mobil', 'Motor'], true) || !in_array($ukuran_Kendaraan, ['Besar', 'Sedang', 'Kecil'], true)) {
                echo "<script>alert('Jenis atau ukuran kendaraan tidak valid'); window.location.href='../order';</script>";
                exit();
        }
        $catatan = substr(trim((string) $catatan), 0, 250);

        $kasir_id = (int) ($_SESSION['id_kantin'] ?? 0);
        try {
                mysqli_begin_transaction($conn);
                $vehicleId = customer_save_vehicle($conn, $pelanggan, $no_Kendaraan, $jenis_Kendaraan, $ukuran_Kendaraan);
                $stmt = mysqli_prepare($conn, "INSERT INTO tb_order (id_order, pelanggan, jenis_Kendaraan, ukuran_Kendaraan, no_Kendaraan, catatan, kasir, id_kendaraan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt) throw new RuntimeException(mysqli_error($conn));
                mysqli_stmt_bind_param($stmt, "ssssssii", $kodeorder, $pelanggan, $jenis_Kendaraan, $ukuran_Kendaraan, $no_Kendaraan, $catatan, $kasir_id, $vehicleId);
                if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                if ($mainServiceId !== null) {
                        $tariffStmt = mysqli_prepare($conn, "SELECT bill_PT + bill_Karyawan AS harga, jenis_Kendaraan, ukuran_Kendaraan FROM tb_tarif WHERE id = ? AND status = 1 LIMIT 1");
                        if (!$tariffStmt) throw new RuntimeException(mysqli_error($conn));
                        mysqli_stmt_bind_param($tariffStmt, 'i', $mainServiceId);
                        mysqli_stmt_execute($tariffStmt);
                        $tariff = mysqli_fetch_assoc(mysqli_stmt_get_result($tariffStmt));
                        mysqli_stmt_close($tariffStmt);
                        if (!$tariff || $tariff['jenis_Kendaraan'] !== $jenis_Kendaraan || $tariff['ukuran_Kendaraan'] !== $ukuran_Kendaraan) {
                                throw new InvalidArgumentException('Layanan utama tidak tersedia untuk jenis dan ukuran kendaraan ini.');
                        }
                        $parties = split_get_active($conn);
                        if (count($parties) !== 2 || abs(array_sum(array_column($parties, 'persentase')) - 100) > 0.001) {
                                throw new RuntimeException('Pengaturan pembagian harus memiliki dua pihak dan berjumlah 100%.');
                        }
                        $shares = array_values(split_allocate((float) $tariff['harga'], $parties, split_is_enabled($conn)));
                        if (count($shares) !== 2) throw new RuntimeException('Skema saat ini hanya mendukung dua pihak.');
                        $splitVersion = split_version($conn);
                        $serviceStmt = mysqli_prepare($conn, "INSERT INTO tb_list_order (kode_order, tarif, jumlah, catatan_order, status, harga_satuan, nominal_pt, nominal_karyawan, versi_split) VALUES (?, ?, 1, '', '0', ?, ?, ?, ?)");
                        if (!$serviceStmt) throw new RuntimeException(mysqli_error($conn));
                        $servicePrice = (float) $tariff['harga'];
                        mysqli_stmt_bind_param($serviceStmt, 'sidddi', $kodeorder, $mainServiceId, $servicePrice, $shares[0], $shares[1], $splitVersion);
                        if (!mysqli_stmt_execute($serviceStmt)) throw new RuntimeException(mysqli_stmt_error($serviceStmt));
                        mysqli_stmt_close($serviceStmt);
                }
                audit_log($conn, 'create', 'order', (string) $kodeorder, null, [
                        'pelanggan' => $pelanggan, 'no_kendaraan' => $no_Kendaraan,
                        'jenis_kendaraan' => $jenis_Kendaraan, 'ukuran_kendaraan' => $ukuran_Kendaraan,
                        'layanan_utama' => $mainServiceId,
                ]);
                mysqli_commit($conn);
                $query = true;
        } catch (Throwable $error) {
                mysqli_rollback($conn);
                error_log('Create order failed: ' . $error->getMessage());
                $query = false;
        }

        if ($query) {
                $message = '<script> window.location.href="../?x=orderitem&kode_order=' . urlencode($kodeorder) .
                        '&no_Kendaraan=' . urlencode($no_Kendaraan) .
                        '&pelanggan=' . urlencode($pelanggan) .
                        '&ukuran_Kendaraan=' . urlencode($ukuran_Kendaraan) .
                        '&jenis_Kendaraan=' . urlencode($jenis_Kendaraan) .
                        '&catatan=' . urlencode($catatan) . '";</script>';
        } else {
                echo "<script>alert('Gagal menambahkan order'); window.location.href='../order';</script>";
        }
}
echo $message;
