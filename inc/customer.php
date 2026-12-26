<?php

function customer_save_vehicle(mysqli $conn, string $name, string $plate, string $type, string $size): int
{
    $customerStmt = mysqli_prepare($conn, "SELECT id FROM tb_pelanggan WHERE nama = ? ORDER BY id LIMIT 1");
    if (!$customerStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($customerStmt, 's', $name);
    mysqli_stmt_execute($customerStmt);
    $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($customerStmt));
    mysqli_stmt_close($customerStmt);

    if ($customer) {
        $customerId = (int) $customer['id'];
    } else {
        $insertCustomer = mysqli_prepare($conn, "INSERT INTO tb_pelanggan (nama) VALUES (?)");
        if (!$insertCustomer) throw new RuntimeException(mysqli_error($conn));
        mysqli_stmt_bind_param($insertCustomer, 's', $name);
        if (!mysqli_stmt_execute($insertCustomer)) throw new RuntimeException(mysqli_stmt_error($insertCustomer));
        $customerId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($insertCustomer);
    }

    $vehicleStmt = mysqli_prepare($conn, "INSERT INTO tb_kendaraan (id_pelanggan, no_kendaraan, jenis_kendaraan, ukuran_kendaraan) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), id_pelanggan = VALUES(id_pelanggan), jenis_kendaraan = VALUES(jenis_kendaraan), ukuran_kendaraan = VALUES(ukuran_kendaraan)");
    if (!$vehicleStmt) throw new RuntimeException(mysqli_error($conn));
    mysqli_stmt_bind_param($vehicleStmt, 'isss', $customerId, $plate, $type, $size);
    if (!mysqli_stmt_execute($vehicleStmt)) throw new RuntimeException(mysqli_stmt_error($vehicleStmt));
    $vehicleId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($vehicleStmt);
    return $vehicleId;
}
