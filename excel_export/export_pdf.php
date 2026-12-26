<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../inc/auth.php';
auth_require_login();
require_once __DIR__ . '/../Database/connect.php';
require_once __DIR__ . '/../inc/report_export_data.php';

try {
    $report = report_export_data($conn, $_POST);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $e) {
    error_log('Report PDF export failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Export PDF tidak dapat dibuat saat ini.');
}
$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$period = ($report['start_date'] ?: 'Awal data') . ' s/d ' . ($report['end_date'] ?: date('Y-m-d'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan <?php echo $escape($report['title']); ?> - <?php echo date('Y-m-d'); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 24px; color: #17212b; font: 12px Arial, sans-serif; }
        h1 { margin: 0 0 5px; font-size: 20px; }
        h2 { margin: 20px 0 8px; font-size: 14px; }
        .meta { color: #4b5563; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { padding: 7px 6px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
        th { background: #edf2f7; font-size: 10px; }
        .actions { margin-bottom: 14px; }
        .actions button { padding: 8px 12px; cursor: pointer; }
        .empty { color: #64748b; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print { body { margin: 0; } .actions { display: none; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <h1>Laporan Carwash - <?php echo $escape($report['title']); ?></h1>
    <div class="meta">Periode: <?php echo $escape($period); ?> | Kendaraan: <?php echo $escape($report['vehicle'] === 'all' ? 'Semua' : $report['vehicle']); ?> | Dicetak: <?php echo date('d/m/Y H:i'); ?></div>
    <?php foreach ($report['sections'] as $section): ?>
        <h2><?php echo $escape($section['title']); ?></h2>
        <table>
            <thead><tr><?php foreach ($section['headers'] as $header): ?><th><?php echo $escape($header); ?></th><?php endforeach; ?></tr></thead>
            <tbody>
                <?php if (!$section['rows']): ?><tr><td colspan="<?php echo count($section['headers']); ?>" class="empty">Tidak ada data pada filter ini.</td></tr>
                <?php else: foreach ($section['rows'] as $dataRow): ?><tr><?php foreach ($dataRow as $value): ?><td><?php echo $escape($value); ?></td><?php endforeach; ?></tr><?php endforeach; endif; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
