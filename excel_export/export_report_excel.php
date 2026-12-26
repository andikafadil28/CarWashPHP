<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../inc/auth.php';
auth_require_login();
require_once __DIR__ . '/../Database/connect.php';
require_once __DIR__ . '/../inc/report_export_data.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

try {
    $report = report_export_data($conn, $_POST);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $e) {
    error_log('Report Excel export failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Export Excel tidak dapat dibuat saat ini.');
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle(substr($report['title'], 0, 31));
$lastColumn = 'A';
$row = 1;
$sheet->setCellValue('A' . $row, 'LAPORAN CARWASH - ' . strtoupper($report['title']));
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(16);
$row++;
$sheet->setCellValue('A' . $row, 'Periode: ' . ($report['start_date'] ?: 'Awal data') . ' s/d ' . ($report['end_date'] ?: date('Y-m-d')) . ' | Kendaraan: ' . ($report['vehicle'] === 'all' ? 'Semua' : $report['vehicle']));
$row += 2;

foreach ($report['sections'] as $section) {
    $sheet->setCellValue('A' . $row, $section['title']);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $row++;
    $column = 1;
    foreach ($section['headers'] as $header) {
        $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column++) . $row;
        $sheet->setCellValue($coordinate, $header);
    }
    $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($section['headers']));
    $sheet->getStyle('A' . $row . ':' . $lastColumn . $row)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle('A' . $row . ':' . $lastColumn . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F4E78');
    $sheet->getStyle('A' . $row . ':' . $lastColumn . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $row++;
    foreach ($section['rows'] as $dataRow) {
        foreach (array_values($dataRow) as $index => $value) {
            $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $row;
            $sheet->setCellValue($coordinate, $value);
        }
        $row++;
    }
    if (!$section['rows']) {
        $sheet->setCellValue('A' . $row, 'Tidak ada data pada filter ini.');
        $row++;
    }
    $row++;
}
foreach (range('A', $lastColumn) as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
$filename = 'laporan-' . $report['tab'] . '-' . date('Ymd-His') . '.xlsx';
if (ob_get_length()) ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
(new Xlsx($spreadsheet))->save('php://output');
exit;
