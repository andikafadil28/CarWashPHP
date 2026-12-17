<?php
function split_get_active(mysqli $conn): array
{
    $result = mysqli_query($conn, "SELECT id, nama, persentase, aktif FROM tb_split_pihak WHERE aktif = 1 ORDER BY id");
    if (!$result) {
        throw new RuntimeException('Konfigurasi pembagian belum tersedia. Jalankan migration terlebih dahulu.');
    }
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function split_get_all(mysqli $conn): array
{
    $result = mysqli_query($conn, "SELECT id, nama, persentase, aktif FROM tb_split_pihak ORDER BY id");
    if (!$result) {
        throw new RuntimeException('Konfigurasi pembagian belum tersedia. Jalankan migration terlebih dahulu.');
    }
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function split_version(mysqli $conn): int
{
    $result = mysqli_query($conn, "SELECT versi FROM tb_split_setting WHERE id = 1");
    if (!$result || !$row = mysqli_fetch_assoc($result)) {
        throw new RuntimeException('Versi konfigurasi pembagian tidak tersedia.');
    }
    return (int) $row['versi'];
}

function split_allocate(float $amount, array $parties): array
{
    $allocated = [];
    $remainingCents = (int) round($amount * 100);
    foreach ($parties as $index => $party) {
        $cents = $index === count($parties) - 1
            ? $remainingCents
            : (int) round($amount * 100 * (float) $party['persentase'] / 100);
        $remainingCents -= $cents;
        $allocated[(int) $party['id']] = $cents / 100;
    }
    return $allocated;
}
