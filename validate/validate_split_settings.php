<?php
session_start();
include_once "../inc/auth.php";
auth_require_admin();
include "../Database/connect.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!isset($_POST['save_split']) && !isset($_POST['save_tax']))) {
    http_response_code(405);
    exit('Method Not Allowed');
}

try {
    csrf_require();
    if (isset($_POST['save_tax'])) {
        $enabled = isset($_POST['tax_enabled']) ? 1 : 0;
        $rateRaw = trim((string) ($_POST['tax_rate'] ?? ''));
        if (!preg_match('/^(?:100(?:\\.0{1,2})?|\\d{1,2}(?:\\.\\d{1,2})?)$/', $rateRaw)) {
            throw new InvalidArgumentException('Tarif PPN harus antara 0 sampai 100%.');
        }
        $rate = (float) $rateRaw;
        $stmt = mysqli_prepare($conn, "INSERT INTO tb_tax_setting (id, enabled, rate) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), rate = VALUES(rate)");
        if (!$stmt) throw new RuntimeException(mysqli_error($conn));
        mysqli_stmt_bind_param($stmt, 'id', $enabled, $rate);
        if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        header('Location: ../?x=split');
        exit;
    }
    $ids = $_POST['id'] ?? [];
    $names = $_POST['nama'] ?? [];
    $percentages = $_POST['persentase'] ?? [];
    if (!is_array($ids) || !is_array($names) || !is_array($percentages) || count($ids) < 2 || count($ids) > 10 || count($ids) !== count($names) || count($ids) !== count($percentages)) {
        throw new InvalidArgumentException('Minimal 2 dan maksimal 10 pihak harus diisi.');
    }

    $clean = [];
    $sum = 0.0;
    foreach ($ids as $i => $idRaw) {
        $id = filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string) $names[$i]);
        $percentRaw = trim((string) $percentages[$i]);
        if (!$id || $name === '' || strlen($name) > 100 || !preg_match('/^(?:100(?:\.0{1,2})?|\d{1,2}(?:\.\d{1,2})?)$/', $percentRaw)) {
            throw new InvalidArgumentException('Nama atau persentase tidak valid.');
        }
        $percent = (float) $percentRaw;
        if (isset($clean[$id])) {
            throw new InvalidArgumentException('Pihak tidak boleh duplikat.');
        }
        $sum += $percent;
        $clean[$id] = ['nama' => $name, 'persentase' => $percent];
    }
    if (abs($sum - 100.0) > 0.001) {
        throw new InvalidArgumentException('Total persentase harus tepat 100%.');
    }
    if (count($clean) !== 2) {
        throw new InvalidArgumentException('Skema pembayaran saat ini hanya mendukung dua pihak; jumlah bebas butuh migrasi tabel pembayaran.');
    }

    mysqli_begin_transaction($conn);
    $transactionStarted = true;
    $settingResult = mysqli_query($conn, "SELECT versi, enabled FROM tb_split_setting WHERE id = 1 FOR UPDATE");
    if (!$settingResult || !$settingRow = mysqli_fetch_assoc($settingResult)) throw new RuntimeException('Versi konfigurasi pembagian tidak tersedia.');
    $currentVersion = (int) $settingRow['versi'];
    $splitEnabled = isset($_POST['split_enabled']) ? 1 : 0;
    $existingResult = mysqli_query($conn, "SELECT id, nama, persentase, aktif FROM tb_split_pihak FOR UPDATE");
    if (!$existingResult) throw new RuntimeException(mysqli_error($conn));
    $existing = [];
    while ($row = mysqli_fetch_assoc($existingResult)) $existing[(int) $row['id']] = $row;
    if (array_diff(array_keys($clean), array_keys($existing))) {
        throw new RuntimeException('Daftar pihak berubah; muat ulang halaman.');
    }
    $splitChanged = false;
    foreach ($clean as $id => $party) {
        $current = $existing[$id];
        if ((int) $current['aktif'] !== 1
            || $current['nama'] !== $party['nama']
            || abs((float) $current['persentase'] - $party['persentase']) >= 0.005) {
            $splitChanged = true;
        }
    }
    foreach ($existing as $id => $party) {
        if ((int) $party['aktif'] === 1 && !isset($clean[$id])) $splitChanged = true;
    }
    $stmt = mysqli_prepare($conn, "UPDATE tb_split_pihak SET nama = ?, persentase = ?, aktif = 1 WHERE id = ?");
    if (!$stmt) throw new RuntimeException(mysqli_error($conn));
    foreach ($clean as $id => $party) {
        mysqli_stmt_bind_param($stmt, 'sdi', $party['nama'], $party['persentase'], $id);
        if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
    $activeIds = array_keys($clean);
    $allIds = array_keys($existing);
    $inactiveIds = array_diff($allIds, $activeIds);
    if ($inactiveIds) {
        $marks = implode(',', array_fill(0, count($inactiveIds), '?'));
        $types = str_repeat('i', count($inactiveIds));
        $stmt = mysqli_prepare($conn, "UPDATE tb_split_pihak SET aktif = 0 WHERE id IN ($marks)");
        if (!$stmt) throw new RuntimeException(mysqli_error($conn));
        mysqli_stmt_bind_param($stmt, $types, ...$inactiveIds);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    $newVersion = $currentVersion + ($splitChanged ? 1 : 0);
    $settingStmt = mysqli_prepare($conn, "UPDATE tb_split_setting SET versi = ?, enabled = ? WHERE id = 1");
    if (!$settingStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($settingStmt, 'ii', $newVersion, $splitEnabled);
    if (!mysqli_stmt_execute($settingStmt)) throw new RuntimeException(mysqli_stmt_error($settingStmt));
    mysqli_stmt_close($settingStmt);

    if ($splitChanged) {
        $actorId = (int) ($_SESSION['id_kantin'] ?? 0);
        $historyStmt = mysqli_prepare($conn, "INSERT INTO tb_split_history (versi, id_pihak, nama, persentase, mulai_berlaku, diubah_oleh) SELECT ?, id, nama, persentase, CURRENT_TIMESTAMP, ? FROM tb_split_pihak WHERE aktif = 1");
        if (!$historyStmt) throw new RuntimeException(mysqli_error($conn));
        mysqli_stmt_bind_param($historyStmt, 'ii', $newVersion, $actorId);
        if (!mysqli_stmt_execute($historyStmt) || mysqli_stmt_affected_rows($historyStmt) !== 2) throw new RuntimeException('Riwayat persentase tidak berhasil disimpan.');
        mysqli_stmt_close($historyStmt);
    }
    mysqli_commit($conn);
    $transactionStarted = false;
    header('Location: ../?x=split');
    exit;
} catch (Throwable $e) {
    if (!empty($transactionStarted)) mysqli_rollback($conn);
    error_log('Split settings update failed: ' . $e->getMessage());
    http_response_code(400);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
