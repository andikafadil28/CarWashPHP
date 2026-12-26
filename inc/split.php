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

function split_is_enabled(mysqli $conn): bool
{
    try {
        $result = mysqli_query($conn, "SELECT enabled FROM tb_split_setting WHERE id = 1");
    } catch (Throwable $e) {
        return true;
    }
    if (!$result || !$row = mysqli_fetch_assoc($result)) {
        return true;
    }
    return (int) $row['enabled'] === 1;
}

function split_get_history(mysqli $conn): array
{
    $result = mysqli_query($conn, "SELECT h.versi, MIN(h.mulai_berlaku) AS mulai_berlaku, GROUP_CONCAT(CONCAT(h.nama, ' ', CAST(h.persentase AS CHAR), '%') ORDER BY h.id_pihak SEPARATOR ' + ') AS pembagian, (SELECT MIN(next_version.mulai_berlaku) FROM tb_split_history next_version WHERE next_version.versi > h.versi) AS berlaku_sampai FROM tb_split_history h GROUP BY h.versi ORDER BY h.versi DESC");
    if (!$result) {
        throw new RuntimeException('Riwayat pembagian belum tersedia. Jalankan migration terlebih dahulu.');
    }
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function split_allocate(float $amount, array $parties, bool $enabled = true): array
{
    $allocated = [];
    if (!$enabled) {
        foreach ($parties as $index => $party) {
            $allocated[(int) $party['id']] = $index === 0 ? round($amount, 2) : 0.0;
        }
        return $allocated;
    }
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
