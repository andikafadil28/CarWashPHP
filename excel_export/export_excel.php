<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

include "../Database/connect.php";
session_start();
include_once '../inc/auth.php';
auth_require_login();
require '../vendor/autoload.php';
date_default_timezone_set('Asia/Jakarta');

// Inisialisasi variabel filter dari POST
$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';
$kios_filter = isset($_POST['kios_filter']) ? $_POST['kios_filter'] : '';
$where_clause = "";

$validDate = static function (string $value): bool {
    if ($value === '') return true;
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    $errors = DateTime::getLastErrors();
    return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format('Y-m-d') === $value;
};
if (!$validDate($start_date) || !$validDate($end_date) || ($start_date !== '' && $end_date !== '' && $start_date > $end_date)
    || !in_array($kios_filter, ['', 'all', 'Mobil', 'Motor'], true)) {
    http_response_code(400);
    exit('Filter laporan tidak valid.');
}

// 1. Sanitasi input filter
$start_date_esc = $conn->real_escape_string($start_date);
$end_date_esc = $conn->real_escape_string($end_date);
$kios_filter_esc = $conn->real_escape_string($kios_filter);

// Logika penentuan klausa WHERE (Disamakan dengan laporan.php)
$where_parts = [];

// 1. Filter Kios
if (!empty($kios_filter_esc) && $kios_filter_esc != 'all') {
    $where_parts[] = "tb_order.jenis_Kendaraan = '$kios_filter_esc'";
}

// 2. Filter Tanggal
if (!empty($start_date_esc) && !empty($end_date_esc)) {
    $start_date_with_time = $start_date_esc . " 00:00:00";
    $end_date_with_time = $end_date_esc . " 23:59:59";
    $where_parts[] = "tb_order.waktu_order BETWEEN '$start_date_with_time' AND '$end_date_with_time'";
} else if (!empty($start_date_esc)) {
    $start_date_with_time = $start_date_esc . " 00:00:00";
    $where_parts[] = "tb_order.waktu_order >= '$start_date_with_time'";
} else if (!empty($end_date_esc)) {
    $end_date_with_time = $end_date_esc . " 23:59:59";
    $where_parts[] = "tb_order.waktu_order <= '$end_date_with_time'";
}

if (!empty($where_parts)) {
    $where_clause = " WHERE " . implode(" AND ", $where_parts);
}

// 2. Query Data dari Database (Disamakan dengan laporan.php)
$query_string = "SELECT
                        tb_order.*,
                        user.username AS kasir,
                        tb_bayar.id_bayar, tb_bayar.jumlah_bayar, tb_bayar.diskon, tb_bayar.ppn,
                        tb_bayar.nominal_pt, tb_bayar.nominal_karyawan, tb_bayar.metode_pembayaran,
                        COALESCE(items.subtotal, 0) AS subtotal
                    FROM tb_order
                    LEFT JOIN user ON user.id = tb_order.kasir
                    LEFT JOIN tb_bayar ON tb_bayar.id_bayar = tb_order.id_order AND tb_bayar.status_pembayaran = 'Lunas'
                    LEFT JOIN (
                        SELECT lo.kode_order, SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah) AS subtotal
                        FROM tb_list_order lo INNER JOIN tb_tarif t ON t.id = lo.tarif GROUP BY lo.kode_order
                    ) items ON items.kode_order = tb_order.id_order
                    $where_clause
                    GROUP BY tb_order.id_order 
                    ORDER BY tb_order.waktu_order DESC";


$result = $conn->query($query_string);
if (!$result) {
    error_log('Report export query failed: ' . $conn->error);
    http_response_code(500);
    die('Export laporan tidak dapat dibuat saat ini. Coba lagi nanti.');
}

// Hitung total penjualan
$total_karyawan = 0;
$total_pt = 0;
$total_diskon = 0;
$total_bayar = 0;
$data = [];
while ($row = $result->fetch_assoc()) {
    $total_karyawan += $row['nominal_karyawan'] ?? 0;
    $total_pt += $row['nominal_pt'] ?? 0;
    $total_diskon += $row['diskon'] ?? 0;
    $total_bayar += !empty($row['id_bayar']) ? (float) $row['jumlah_bayar'] : (float) $row['subtotal'];
    $data[] = $row;
}

// --- Bagian Styling dan Excel Generation ---
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Pembayaran Detail');

// Tentukan Nama Kolom Terakhir (K)
$last_col = 'N';

// Tentukan Jenis Kendaraan untuk Judul Laporan dan Nama File
$jenis_kendaraan_judul = ($kios_filter && $kios_filter != 'all') ? strtoupper($kios_filter) : 'SEMUA JENIS KENDARAAN';
$splitLabelsResult = $conn->query("SELECT nama FROM tb_split_pihak WHERE aktif = 1 ORDER BY id");
$splitLabels = $splitLabelsResult ? $splitLabelsResult->fetch_all(MYSQLI_ASSOC) : [];
$ptLabel = $splitLabels[0]['nama'] ?? 'PT';
$employeeLabel = $splitLabels[1]['nama'] ?? 'Karyawan';

// 1. JUDUL LAPORAN (Baris 1 & 2)
$sheet->mergeCells('A1:' . $last_col . '1');
$sheet->setCellValue('A1', 'LAPORAN DETAIL PEMBAYARAN');
$sheet->getStyle('A1')->getFont()->setSize(18)->setBold(true);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('A2:' . $last_col . '2');
// Tambahkan informasi rentang tanggal pada judul jika ada filter tanggal
$tanggal_info_judul = "";
if (!empty($start_date) && !empty($end_date)) {
    $tanggal_info_judul = " | TANGGAL: " . $start_date . " s/d " . $end_date;
} else if (!empty($start_date)) {
    $tanggal_info_judul = " | MULAI TANGGAL: " . $start_date;
} else if (!empty($end_date)) {
    $tanggal_info_judul = " | SAMPAI TANGGAL: " . $end_date;
}
$sheet->setCellValue('A2', 'JENIS KENDARAAN: ' . $jenis_kendaraan_judul . $tanggal_info_judul);
$sheet->getStyle('A2')->getFont()->setSize(14)->setBold(true);
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Tentukan baris awal untuk Header Tabel
$header_row = 4; // Dimulai di baris 4 karena baris 1-3 untuk Judul/Info
$data_start_row = 5;

// 2. HEADER TABEL (Baris 4)
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'], // Teks Putih
        'size' => 12,
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '0070C0'], // Background Biru
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
];
// Styling untuk baris 4 (Header)
$sheet->getStyle('A' . $header_row . ':' . $last_col . $header_row)->applyFromArray($headerStyle);

// Tulis Header di baris 4 (Disamakan dengan kolom di laporan.php)
$sheet->setCellValue('A' . $header_row, 'No');
$sheet->setCellValue('B' . $header_row, 'Kode Order');
$sheet->setCellValue('C' . $header_row, 'Pelanggan');
$sheet->setCellValue('D' . $header_row, 'No. Kendaraan');
$sheet->setCellValue('E' . $header_row, 'Jenis / Ukuran');
$sheet->setCellValue('F' . $header_row, 'Kasir');
$sheet->setCellValue('G' . $header_row, $ptLabel);
$sheet->setCellValue('H' . $header_row, $employeeLabel);
$sheet->setCellValue('I' . $header_row, 'Diskon');
$sheet->setCellValue('J' . $header_row, 'PPN');
$sheet->setCellValue('K' . $header_row, 'Total');
$sheet->setCellValue('L' . $header_row, 'Status');
$sheet->setCellValue('M' . $header_row, 'Metode Bayar');
$sheet->setCellValue('N' . $header_row, 'Waktu Order');

// 3. DATA ROWS (Mulai Baris 5)
$rowNum = $data_start_row;
$id_nomor = 1;
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'DDDDDD'],
        ],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
    ],
];

foreach ($data as $row) {
    // Terapkan warna selang-seling (Zebra Stripes)
    if ($rowNum % 2 != 0) { // Ganti ke ganjil/odd untuk menyesuaikan hitungan baris Excel
        $sheet->getStyle('A' . $rowNum . ':' . $last_col . $rowNum)
            ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
    }

    $status = !empty($row['id_bayar']) ? 'Dibayar' : 'Belum Dibayar';

    $sheet->setCellValue('A' . $rowNum, $id_nomor++);
    $sheet->setCellValue('B' . $rowNum, $row['id_order']);
    $sheet->setCellValue('C' . $rowNum, $row['pelanggan']);
    $sheet->setCellValue('D' . $rowNum, $row['no_Kendaraan']);
    $sheet->setCellValue('E' . $rowNum, $row['jenis_Kendaraan'] . ' / ' . $row['ukuran_Kendaraan']);
    $sheet->setCellValue('F' . $rowNum, $row['kasir'] ?? '-');
    $sheet->setCellValue('G' . $rowNum, $row['nominal_pt'] ?? 0);
    $sheet->setCellValue('H' . $rowNum, $row['nominal_karyawan'] ?? 0);
    $sheet->setCellValue('I' . $rowNum, $row['diskon'] ?? 0);
    $sheet->setCellValue('J' . $rowNum, $row['ppn'] ?? 0);
    $sheet->setCellValue('K' . $rowNum, !empty($row['id_bayar']) ? $row['jumlah_bayar'] : $row['subtotal']);
    $sheet->setCellValue('L' . $rowNum, $status);
    $sheet->setCellValue('M' . $rowNum, !empty($row['id_bayar']) ? ($row['metode_pembayaran'] ?? 'Tunai') : '-');
    $sheet->setCellValue('N' . $rowNum, date('d/m/Y H:i', strtotime($row['waktu_order'])));

    // Terapkan border dan alignment untuk baris data
    $sheet->getStyle('A' . $rowNum . ':' . $last_col . $rowNum)->applyFromArray($dataStyle);

    foreach (['G', 'H', 'I', 'J', 'K'] as $moneyColumn) {
        $sheet->getStyle($moneyColumn . $rowNum)->getNumberFormat()->setFormatCode('"Rp "#,##0');
    }

    // Rata kiri untuk teks (Kolom C, D, K)
    foreach (['C', 'D', 'E', 'F', 'M', 'N'] as $textColumn) {
        $sheet->getStyle($textColumn . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    $rowNum++;
}

// 4. TOTAL ROW (Baris terakhir data + 1)
$totalRowStyle1 = [
    'font' => [
        'bold' => true,
        'size' => 13,
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'DDEBF7'],
    ],
    'borders' => [
        'top' => ['borderStyle' => Border::BORDER_THICK],
        'bottom' => ['borderStyle' => Border::BORDER_THIN],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
    ],
];

// Baris Ringkasan Total
$sheet->getStyle('A' . $rowNum . ':' . $last_col . $rowNum)->applyFromArray($totalRowStyle1);

// Rekap mengikuti angka pada tab detail laporan.
$sheet->mergeCells('A' . $rowNum . ':J' . $rowNum);
$sheet->setCellValue('A' . $rowNum, 'TOTAL ESTIMASI ORDER (PAID + BELUM DIBAYAR)');
$sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->setCellValue('K' . $rowNum, $total_bayar);
$sheet->getStyle('K' . $rowNum)->getNumberFormat()->setFormatCode('"Rp "#,##0');
$sheet->mergeCells('L' . $rowNum . ':N' . $rowNum);


// 5. Set Lebar Kolom Otomatis
foreach (range('A', $last_col) as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}


// --- Pengaturan Download File Excel ---
// 1. Ambil Tanggal Hari Ini
$tanggal_hari_ini = date('Y-m-d');

// 2. Ambil Jenis Kendaraan (dibersihkan dari spasi/karakter khusus)
$jenis_kendaraan_file = str_replace([' ', '/', '\\'], '-', $jenis_kendaraan_judul);

// 3. Buat Nama File Akhir
$filename = "laporan-detail-pembayaran-" . strtolower($jenis_kendaraan_file) . "-" . $tanggal_hari_ini . ".xlsx";


// Set header untuk download file excel
if (ob_get_length()) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Expires: 0');
header('Pragma: public');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
