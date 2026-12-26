<?php
include "Database/connect.php";
require_once "inc/split.php";
date_default_timezone_set("Asia/Jakarta");

$start_date = trim((string) ($_POST['start_date'] ?? $_GET['start_date'] ?? ''));
$end_date = trim((string) ($_POST['end_date'] ?? $_GET['end_date'] ?? ''));
$vehicle_filter = trim((string) ($_POST['vehicle'] ?? $_GET['vehicle'] ?? 'all'));
$active_tab = (string) ($_POST['tab'] ?? $_GET['tab'] ?? 'ringkasan');
$allowed_tabs = ['ringkasan', 'detail', 'layanan', 'pembagian', 'kasir', 'belum-bayar', 'pajak', 'kendaraan'];
if (!in_array($active_tab, $allowed_tabs, true)) {
    $active_tab = 'ringkasan';
}

$filter_error = '';
$isValidDate = static function (string $value): bool {
    if ($value === '') {
        return true;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    $errors = DateTime::getLastErrors();
    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
};

if (!$isValidDate($start_date) || !$isValidDate($end_date)) {
    $filter_error = 'Format tanggal tidak valid.';
}
if ($filter_error === '' && $start_date !== '' && $end_date !== '' && $start_date > $end_date) {
    $filter_error = 'Tanggal mulai tidak boleh melewati tanggal selesai.';
}
if (!in_array($vehicle_filter, ['all', 'Mobil', 'Motor'], true)) {
    $filter_error = 'Jenis kendaraan tidak valid.';
    $vehicle_filter = 'all';
}

$conditions = [];
if ($start_date !== '') {
    $conditions[] = "o.waktu_order >= '" . mysqli_real_escape_string($conn, $start_date) . " 00:00:00'";
}
if ($end_date !== '') {
    $conditions[] = "o.waktu_order <= '" . mysqli_real_escape_string($conn, $end_date) . " 23:59:59'";
}
if ($vehicle_filter !== 'all') {
    $conditions[] = "o.jenis_Kendaraan = '" . mysqli_real_escape_string($conn, $vehicle_filter) . "'";
}
$where_order = $filter_error !== ''
    ? 'WHERE 1 = 0'
    : 'WHERE 1 = 1' . ($conditions ? ' AND ' . implode(' AND ', $conditions) : '');

$fetchRows = static function (string $sql) use ($conn): array {
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        error_log('Report query failed: ' . mysqli_error($conn));
        http_response_code(500);
        die('Laporan tidak dapat dimuat saat ini. Coba lagi nanti.');
    }
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
};
$fetchOne = static function (string $sql) use ($fetchRows): array {
    $rows = $fetchRows($sql);
    return $rows[0] ?? [];
};
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$rupiah = static function ($value): string {
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
};
$formatDate = static function ($value, bool $withTime = false) use ($escape): string {
    $value = trim((string) $value);
    if ($value === '') {
        return '-';
    }
    try {
        return (new DateTime($value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    } catch (Throwable $error) {
        return $escape($value);
    }
};

$summary = $fetchOne("
    SELECT
        COUNT(o.id_order) AS total_orders,
        COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
        COALESCE(SUM(b.id_bayar IS NULL), 0) AS unpaid_orders,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar + b.diskon - b.ppn ELSE 0 END), 0) AS gross_revenue,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.diskon ELSE 0 END), 0) AS total_discount,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.ppn ELSE 0 END), 0) AS total_tax,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.nominal_uang - b.jumlah_bayar ELSE 0 END), 0) AS total_change,
        COALESCE(SUM(b.nominal_pt), 0) AS total_pt,
        COALESCE(SUM(b.nominal_karyawan), 0) AS total_employee
    FROM tb_order o
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
");

$daily_rows = $fetchRows("
    SELECT
        DATE(o.waktu_order) AS report_date,
        COUNT(o.id_order) AS total_orders,
        COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.diskon ELSE 0 END), 0) AS total_discount
    FROM tb_order o
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
    GROUP BY DATE(o.waktu_order)
    ORDER BY report_date DESC
");

$detail_rows = $fetchRows("
    SELECT
        o.id_order,
        o.pelanggan,
        o.no_Kendaraan,
        o.jenis_Kendaraan,
        o.ukuran_Kendaraan,
        o.waktu_order,
        u.username AS kasir,
        b.id_bayar,
        b.jumlah_bayar,
        b.nominal_uang,
        b.diskon,
        b.ppn,
        b.nominal_pt,
        b.nominal_karyawan,
        b.metode_pembayaran,
        COALESCE(items.subtotal, 0) AS subtotal
    FROM tb_order o
    LEFT JOIN user u ON u.id = o.kasir
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    LEFT JOIN (
        SELECT
            lo.kode_order,
            SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah) AS subtotal
        FROM tb_list_order lo
        INNER JOIN tb_tarif t ON t.id = lo.tarif
        GROUP BY lo.kode_order
    ) items ON items.kode_order = o.id_order
    $where_order
    ORDER BY o.waktu_order DESC
");

$service_rows = $fetchRows("
    SELECT
        t.nama_tarif,
        o.jenis_Kendaraan,
        o.ukuran_Kendaraan,
        COUNT(DISTINCT o.id_order) AS order_count,
        SUM(lo.jumlah) AS quantity,
        SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah) AS gross_revenue
    FROM tb_list_order lo
    INNER JOIN tb_order o ON o.id_order = lo.kode_order
    INNER JOIN tb_tarif t ON t.id = lo.tarif
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
    GROUP BY t.id, t.nama_tarif, o.jenis_Kendaraan, o.ukuran_Kendaraan
    ORDER BY quantity DESC, gross_revenue DESC
");

$split_rows = $fetchRows("
    SELECT
        COALESCE(SUM(b.nominal_pt), 0) AS total_pt,
        COALESCE(SUM(b.nominal_karyawan), 0) AS total_employee,
        COALESCE(SUM(b.jumlah_bayar), 0) AS net_revenue,
        COUNT(b.id_bayar) AS paid_orders
    FROM tb_order o
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
");
$split_totals = $split_rows[0] ?? [];
$split_labels = $fetchRows("SELECT nama FROM tb_split_pihak WHERE aktif = 1 ORDER BY id");
$pt_label = $split_labels[0]['nama'] ?? 'PT';
$employee_label = $split_labels[1]['nama'] ?? 'Karyawan';
$split_config_warning = count($split_labels) !== 2;
$split_history_rows = [];
try {
    $split_history_rows = split_get_history($conn);
} catch (Throwable $error) {
    error_log('Split history unavailable in report: ' . $error->getMessage());
}

$cashier_rows = $fetchRows("
    SELECT
        u.username AS kasir,
        COUNT(o.id_order) AS total_orders,
        COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
        COALESCE(SUM(b.id_bayar IS NULL), 0) AS unpaid_orders,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue
    FROM tb_order o
    LEFT JOIN user u ON u.id = o.kasir
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
    GROUP BY u.id, u.username
    ORDER BY net_revenue DESC, total_orders DESC
");

$unpaid_rows = $fetchRows("
    SELECT
        o.id_order,
        o.pelanggan,
        o.no_Kendaraan,
        o.jenis_Kendaraan,
        o.ukuran_Kendaraan,
        o.waktu_order,
        u.username AS kasir,
        DATEDIFF(CURDATE(), DATE(o.waktu_order)) AS age_days,
        COALESCE(items.subtotal, 0) AS subtotal
    FROM tb_order o
    LEFT JOIN user u ON u.id = o.kasir
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    LEFT JOIN (
        SELECT
            lo.kode_order,
            SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah) AS subtotal
        FROM tb_list_order lo
        INNER JOIN tb_tarif t ON t.id = lo.tarif
        GROUP BY lo.kode_order
    ) items ON items.kode_order = o.id_order
    $where_order
      AND b.id_bayar IS NULL
    ORDER BY o.waktu_order ASC
");

$tax_rows = $fetchRows("
    SELECT
        o.id_order,
        o.pelanggan,
        o.waktu_order,
        o.jenis_Kendaraan,
        b.jumlah_bayar,
        b.nominal_uang,
        b.diskon,
        b.ppn,
        b.metode_pembayaran,
        b.jumlah_bayar + b.diskon - b.ppn AS subtotal
    FROM tb_order o
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
    ORDER BY o.waktu_order DESC
");

$vehicle_rows = $fetchRows("
    SELECT
        o.jenis_Kendaraan,
        o.ukuran_Kendaraan,
        COUNT(o.id_order) AS total_orders,
        COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
        COALESCE(SUM(b.id_bayar IS NULL), 0) AS unpaid_orders,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue
    FROM tb_order o
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    $where_order
    GROUP BY o.jenis_Kendaraan, o.ukuran_Kendaraan
    ORDER BY o.jenis_Kendaraan, o.ukuran_Kendaraan
");

$service_revenue_total = array_sum(array_map(static fn($row) => (float) $row['gross_revenue'], $service_rows));
$cashier_revenue_total = array_sum(array_map(static fn($row) => (float) $row['net_revenue'], $cashier_rows));
$vehicle_revenue_total = array_sum(array_map(static fn($row) => (float) $row['net_revenue'], $vehicle_rows));

$tabs = [
    'ringkasan' => 'Ringkasan',
    'detail' => 'Pendapatan Detail',
    'layanan' => 'Layanan Terlaris',
    'pembagian' => 'Pembagian Pendapatan',
    'kasir' => 'Performa Kasir',
    'belum-bayar' => 'Belum Dibayar',
    'pajak' => 'Diskon & PPN',
    'kendaraan' => 'Jenis Kendaraan',
];
?>

<style>
    #report-page .report-heading { display:flex; align-items:center; gap:12px; padding:4px 0 18px; }
    #report-page .report-heading-icon { display:grid; place-items:center; width:42px; height:42px; border-radius:9px; color:#fff; background:#2454a6; font-size:20px; }
    #report-page .report-stat { height:100%; border:1px solid #e1e6ec; border-left:3px solid #2c8c67; border-radius:7px; background:#fff; padding:12px 14px; }
    #report-page .report-stat-label { color:#647184; font-size:12px; }
    #report-page .report-stat-value { color:#17212b; font-size:18px; font-weight:700; }
    #report-page .report-tabs { overflow-x:auto; flex-wrap:nowrap!important; white-space:nowrap; padding-bottom:3px; }
    #report-page .report-tabs .nav-link { padding:.55rem .8rem; }
    #report-page .report-table th { color:#46515f; background:#f6f8fa; font-size:11px; text-transform:uppercase; white-space:nowrap; }
    #report-page .split-card { border:1px solid #e1e6ec; border-radius:7px; padding:12px; height:100%; }
    #report-page .split-meter { display:flex; overflow:hidden; height:9px; border-radius:8px; background:#e7edf3; }
    #report-page .split-meter-pt { background:#3675df; }
    #report-page .split-meter-employee { background:#2aa77d; }
    @media (max-width: 767.98px) { #report-page .report-heading { align-items:flex-start; } #report-page .report-tabs .nav-link { font-size:13px; } }
</style>
<div class="container-fluid py-4" id="report-page">
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <header class="report-heading">
                <span class="report-heading-icon"><i class="bi bi-graph-up-arrow"></i></span>
                <div><h4 class="mb-1 fw-bold">Laporan Carwash</h4><div class="small text-muted">Ringkasan data operasional dan analisis keuangan</div></div>
            </header>
            <form method="post" action="laporan" class="row g-3 align-items-end mb-4">
                <input type="hidden" name="tab" id="activeReportTab" value="<?php echo $escape($active_tab); ?>">
                <div class="col-12 col-md-3">
                    <label for="start_date" class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $escape($start_date); ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label for="end_date" class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $escape($end_date); ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label for="vehicle" class="form-label">Jenis Kendaraan</label>
                    <select class="form-select" id="vehicle" name="vehicle">
                        <option value="all" <?php echo $vehicle_filter === 'all' ? 'selected' : ''; ?>>Semua Kendaraan</option>
                        <option value="Mobil" <?php echo $vehicle_filter === 'Mobil' ? 'selected' : ''; ?>>Mobil</option>
                        <option value="Motor" <?php echo $vehicle_filter === 'Motor' ? 'selected' : ''; ?>>Motor</option>
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill me-1"></i>Terapkan</button>
                    <a href="laporan" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>

            <?php if ($filter_error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?php echo $escape($filter_error); ?> Data laporan tidak ditampilkan sampai filter diperbaiki.</div>
            <?php endif; ?>
            <div class="alert alert-info py-2">
                Filter tanggal mengikuti waktu order. Rentang:
                <strong><?php echo $start_date !== '' ? $escape($start_date) : 'awal data'; ?></strong>
                sampai
                <strong><?php echo $end_date !== '' ? $escape($end_date) : 'hari ini'; ?></strong>;
                <strong><?php echo $vehicle_filter === 'all' ? 'semua jenis kendaraan' : $escape($vehicle_filter); ?></strong>.
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 mb-4">
                <form method="post" action="excel_export/export_report_excel.php" target="_blank">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="start_date" value="<?php echo $escape($start_date); ?>">
                    <input type="hidden" name="end_date" value="<?php echo $escape($end_date); ?>">
                    <input type="hidden" name="kios_filter" value="<?php echo $escape($vehicle_filter); ?>">
                    <input type="hidden" name="report_tab" value="<?php echo $escape($active_tab); ?>">
                    <button type="submit" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</button>
                </form>
                <form method="post" action="excel_export/export_pdf.php" target="_blank">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="start_date" value="<?php echo $escape($start_date); ?>">
                    <input type="hidden" name="end_date" value="<?php echo $escape($end_date); ?>">
                    <input type="hidden" name="vehicle" value="<?php echo $escape($vehicle_filter); ?>">
                    <input type="hidden" name="report_tab" value="<?php echo $escape($active_tab); ?>">
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Export PDF</button>
                </form>
            </div>

            <div class="row g-3 mb-4" aria-label="Ringkasan sesuai filter">
                <?php foreach ([
                    ['Total Order', number_format((int) ($summary['total_orders'] ?? 0)), 'bi-car-front', '#2454a6'],
                    ['Sudah Dibayar', number_format((int) ($summary['paid_orders'] ?? 0)), 'bi-check-circle', '#2c8c67'],
                    ['Belum Dibayar', number_format((int) ($summary['unpaid_orders'] ?? 0)), 'bi-exclamation-triangle', '#d0902e'],
                    ['Total Pendapatan', $rupiah($summary['net_revenue'] ?? 0), 'bi-cash-coin', '#276348'],
                ] as $quickSummary): ?>
                    <div class="col-6 col-xl-3"><div class="report-stat" style="border-left-color:<?php echo $escape($quickSummary[3]); ?>"><div class="d-flex justify-content-between align-items-center"><div><div class="report-stat-label"><?php echo $escape($quickSummary[0]); ?></div><div class="report-stat-value"><?php echo $escape($quickSummary[1]); ?></div></div><i class="bi <?php echo $escape($quickSummary[2]); ?> fs-4" style="color:<?php echo $escape($quickSummary[3]); ?>"></i></div></div></div>
                <?php endforeach; ?>
            </div>

            <ul class="nav nav-pills report-tabs gap-2 mb-4" id="reportTabs" role="tablist">
                <?php foreach ($tabs as $tab_id => $tab_label): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?php echo $active_tab === $tab_id ? 'active' : ''; ?>"
                            id="tab-button-<?php echo $escape($tab_id); ?>"
                            data-bs-toggle="pill"
                            data-bs-target="#tab-<?php echo $escape($tab_id); ?>"
                            type="button" role="tab"
                            aria-controls="tab-<?php echo $escape($tab_id); ?>"
                            aria-selected="<?php echo $active_tab === $tab_id ? 'true' : 'false'; ?>">
                            <?php echo $escape($tab_label); ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="tab-content" id="reportTabContent">
                <section class="tab-pane fade <?php echo $active_tab === 'ringkasan' ? 'show active' : ''; ?>" id="tab-ringkasan" role="tabpanel" aria-labelledby="tab-button-ringkasan" tabindex="0">
                    <h5 class="fw-bold mb-3">Ringkasan Pendapatan</h5>
                    <div class="row g-3 mb-4">
                        <?php
                        $summary_cards = [
                            ['Total Order', $summary['total_orders'] ?? 0, 'bi-receipt'],
                            ['Order Dibayar', $summary['paid_orders'] ?? 0, 'bi-check-circle'],
                            ['Belum Dibayar', $summary['unpaid_orders'] ?? 0, 'bi-hourglass-split'],
                            ['Omzet Kotor', $rupiah($summary['gross_revenue'] ?? 0), 'bi-cash-stack'],
                            ['Diskon', $rupiah($summary['total_discount'] ?? 0), 'bi-tag'],
                            ['PPN', $rupiah($summary['total_tax'] ?? 0), 'bi-percent'],
                            ['Total Dibayar', $rupiah($summary['net_revenue'] ?? 0), 'bi-wallet2'],
                            ['Kembalian', $rupiah($summary['total_change'] ?? 0), 'bi-arrow-return-left'],
                        ];
                        foreach ($summary_cards as $card):
                        ?>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="card h-100 border-start border-4 border-primary shadow-sm">
                                    <div class="card-body d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="small text-muted"><?php echo $escape($card[0]); ?></div>
                                            <div class="h5 mb-0 fw-bold"><?php echo $escape($card[1]); ?></div>
                                        </div>
                                        <i class="bi <?php echo $escape($card[2]); ?> fs-3 text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <span><strong><?php echo $escape($pt_label); ?>:</strong> <?php echo $rupiah($summary['total_pt'] ?? 0); ?></span>
                        <span><strong><?php echo $escape($employee_label); ?>:</strong> <?php echo $rupiah($summary['total_employee'] ?? 0); ?></span>
                    </div>
                    <h6 class="fw-bold">Ringkasan Harian</h6>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Tanggal Order</th><th>Total Order</th><th>Order Dibayar</th><th>Total Dibayar</th><th>Diskon</th></tr></thead>
                            <tbody>
                                <?php if (!$daily_rows): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
                                <?php else: foreach ($daily_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $formatDate($row['report_date']); ?></td>
                                        <td><?php echo number_format((int) $row['total_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['paid_orders']); ?></td>
                                        <td><?php echo $rupiah($row['net_revenue']); ?></td>
                                        <td><?php echo $rupiah($row['total_discount']); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'detail' ? 'show active' : ''; ?>" id="tab-detail" role="tabpanel" aria-labelledby="tab-button-detail" tabindex="0">
                    <div class="mb-3">
                        <h5 class="fw-bold mb-1">Pendapatan Detail</h5>
                        <p class="text-muted small mb-0">Order lunas menampilkan nilai pembayaran final; order belum dibayar menampilkan estimasi subtotal layanan.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered align-middle report-table">
                            <thead class="table-dark">
                                <tr><th>Kode Order</th><th>Pelanggan</th><th>No. Kendaraan</th><th>Jenis / Ukuran</th><th>Kasir</th><th><?php echo $escape($pt_label); ?></th><th><?php echo $escape($employee_label); ?></th><th>Diskon</th><th>PPN</th><th>Total</th><th>Status</th><th>Metode Bayar</th><th>Waktu Order</th></tr>
                            </thead>
                            <tbody>
                                <?php if (!$detail_rows): ?>
                                    <tr><td colspan="13" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
                                <?php else: foreach ($detail_rows as $row):
                                    $is_paid = !empty($row['id_bayar']);
                                    $display_total = $is_paid ? (float) $row['jumlah_bayar'] : (float) $row['subtotal'];
                                ?>
                                    <tr>
                                        <td><?php echo $escape($row['id_order']); ?></td>
                                        <td><?php echo $escape($row['pelanggan']); ?></td>
                                        <td><?php echo $escape($row['no_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['jenis_Kendaraan'] . ' / ' . $row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['kasir'] ?? '-'); ?></td>
                                        <td><?php echo $is_paid ? $rupiah($row['nominal_pt']) : '-'; ?></td>
                                        <td><?php echo $is_paid ? $rupiah($row['nominal_karyawan']) : '-'; ?></td>
                                        <td><?php echo $is_paid ? $rupiah($row['diskon']) : '-'; ?></td>
                                        <td><?php echo $is_paid ? $rupiah($row['ppn']) : '-'; ?></td>
                                        <td><?php echo $rupiah($display_total); ?></td>
                                        <td><span class="badge <?php echo $is_paid ? 'text-bg-success' : 'text-bg-warning'; ?>"><?php echo $is_paid ? 'Dibayar' : 'Belum Dibayar'; ?></span></td>
                                        <td><?php echo $is_paid ? $escape($row['metode_pembayaran'] ?? 'Tunai') : '-'; ?></td>
                                        <td><?php echo $formatDate($row['waktu_order'], true); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'layanan' ? 'show active' : ''; ?>" id="tab-layanan" role="tabpanel" aria-labelledby="tab-button-layanan" tabindex="0">
                    <h5 class="fw-bold mb-1">Layanan Terlaris</h5>
                    <p class="text-muted small">Hanya layanan dari order yang sudah dibayar. Pendapatan dihitung sebelum diskon dan PPN.</p>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Peringkat</th><th>Nama Layanan</th><th>Jenis & Ukuran Kendaraan</th><th>Jumlah Order</th><th>Jumlah Layanan</th><th>Pendapatan Kotor</th><th>Kontribusi</th></tr></thead>
                            <tbody>
                                <?php if (!$service_rows): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Belum ada layanan yang dibayar pada periode ini.</td></tr>
                                <?php else: foreach ($service_rows as $rank => $row): ?>
                                    <tr>
                                        <td>#<?php echo $rank + 1; ?></td>
                                        <td><?php echo $escape($row['nama_tarif']); ?></td>
                                        <td><?php echo $escape($row['jenis_Kendaraan'] . ' / ' . $row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo number_format((int) $row['order_count']); ?></td>
                                        <td><?php echo number_format((int) $row['quantity']); ?></td>
                                        <td><?php echo $rupiah($row['gross_revenue']); ?></td>
                                        <td><?php echo number_format($service_revenue_total > 0 ? (float) $row['gross_revenue'] / $service_revenue_total * 100 : 0, 1, ',', '.'); ?>%</td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'pembagian' ? 'show active' : ''; ?>" id="tab-pembagian" role="tabpanel" aria-labelledby="tab-button-pembagian" tabindex="0">
                    <h5 class="fw-bold mb-3">Pembagian Pendapatan</h5>
                    <?php
                    $split_total = (float) ($split_totals['total_pt'] ?? 0) + (float) ($split_totals['total_employee'] ?? 0);
                    $pt_share = $split_total > 0 ? (float) ($split_totals['total_pt'] ?? 0) / $split_total * 100 : 0;
                    $employee_share = $split_total > 0 ? (float) ($split_totals['total_employee'] ?? 0) / $split_total * 100 : 0;
                    ?>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4"><div class="split-card"><div class="small text-muted">Pihak <?php echo $escape($pt_label); ?></div><div class="d-flex justify-content-between align-items-end"><strong><?php echo $rupiah($split_totals['total_pt'] ?? 0); ?></strong><span class="small fw-semibold text-primary"><?php echo number_format($pt_share, 2, ',', '.'); ?>%</span></div></div></div>
                        <div class="col-12 col-md-4"><div class="split-card"><div class="small text-muted">Pihak <?php echo $escape($employee_label); ?></div><div class="d-flex justify-content-between align-items-end"><strong><?php echo $rupiah($split_totals['total_employee'] ?? 0); ?></strong><span class="small fw-semibold text-success"><?php echo number_format($employee_share, 2, ',', '.'); ?>%</span></div></div></div>
                        <div class="col-12 col-md-4"><div class="split-card"><div class="small text-muted">Total Pembagian</div><strong><?php echo $rupiah($split_total); ?></strong></div></div>
                    </div>
                    <div class="split-meter mb-1" role="img" aria-label="Pembagian pendapatan: <?php echo number_format($pt_share, 2, ',', '.'); ?> persen untuk <?php echo $escape($pt_label); ?> dan <?php echo number_format($employee_share, 2, ',', '.'); ?> persen untuk <?php echo $escape($employee_label); ?>">
                        <span class="split-meter-pt" style="width:<?php echo $pt_share; ?>%"></span><span class="split-meter-employee" style="width:<?php echo $employee_share; ?>%"></span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mb-3"><span><?php echo $escape($pt_label); ?> <?php echo number_format($pt_share, 2, ',', '.'); ?>%</span><span><?php echo $escape($employee_label); ?> <?php echo number_format($employee_share, 2, ',', '.'); ?>%</span></div>
                    <?php if ($split_config_warning): ?>
                        <div class="alert alert-warning">Konfigurasi pihak aktif saat ini tidak berjumlah dua. Nilai transaksi tetap ditampilkan menurut kolom pembayaran yang tersimpan.</div>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle w-100 report-table">
                            <thead class="table-light"><tr><th>Pihak</th><th>Total Pendapatan</th><th>Persentase dari Pembayaran Bersih</th></tr></thead>
                            <tbody>
                                <?php if ((int) ($split_totals['paid_orders'] ?? 0) === 0): ?>
                                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada pembayaran untuk dibagi pada periode ini.</td></tr>
                                <?php else: ?>
                                <?php
                                $party_totals = [
                                    [$pt_label, (float) ($split_totals['total_pt'] ?? 0)],
                                    [$employee_label, (float) ($split_totals['total_employee'] ?? 0)],
                                ];
                                foreach ($party_totals as $party):
                                    $party_percent = $split_total > 0 ? ($party[1] / $split_total) * 100 : 0;
                                ?>
                                    <tr><td><?php echo $escape($party[0]); ?></td><td><?php echo $rupiah($party[1]); ?></td><td><?php echo number_format($party_percent, 2, ',', '.'); ?>%</td></tr>
                                <?php endforeach; ?>
                                <tr class="table-primary fw-bold"><td>Total Pembagian</td><td><?php echo $rupiah($split_total); ?></td><td><?php echo $split_total > 0 ? '100,00%' : '0,00%'; ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small">Menggunakan nominal pembagian yang tersimpan saat pembayaran, bukan persentase pengaturan saat ini.</p>
                    <h6 class="fw-bold mt-4">Riwayat Persentase Berlaku</h6>
                    <?php if (!$split_history_rows): ?>
                        <div class="alert alert-warning">Riwayat tanggal efektif belum tersedia pada database ini.</div>
                    <?php else: ?>
                        <div class="table-responsive"><table class="table table-sm table-striped align-middle">
                            <thead class="table-light"><tr><th>Versi</th><th>Pembagian</th><th>Berlaku sejak</th><th>Berlaku sampai</th></tr></thead>
                            <tbody><?php foreach ($split_history_rows as $history): ?>
                                <tr>
                                    <td><?php echo (int) $history['versi']; ?></td>
                                    <td><?php echo $escape($history['pembagian']); ?></td>
                                    <td><?php echo $formatDate($history['mulai_berlaku'], true); ?></td>
                                    <td><?php echo $history['berlaku_sampai'] ? $formatDate($history['berlaku_sampai'], true) : 'Sekarang'; ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                        </table></div>
                    <?php endif; ?>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'kasir' ? 'show active' : ''; ?>" id="tab-kasir" role="tabpanel" aria-labelledby="tab-button-kasir" tabindex="0">
                    <h5 class="fw-bold mb-3">Performa Kasir</h5>
                    <p class="text-muted small">Analisis kontribusi jumlah order dan total penerimaan per kasir.</p>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Kasir</th><th>Total Order</th><th>Order Dibayar</th><th>Order Belum Dibayar</th><th>Total Dibayar</th><th>Kontribusi</th></tr></thead>
                            <tbody>
                                <?php if (!$cashier_rows): ?>
                                    <tr><td colspan="6" class="text-center text-muted">Tidak ada data kasir pada periode ini.</td></tr>
                                <?php else: foreach ($cashier_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['kasir'] ?? 'Tidak diketahui'); ?></td>
                                        <td><?php echo number_format((int) $row['total_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['paid_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['unpaid_orders']); ?></td>
                                        <td><?php echo $rupiah($row['net_revenue']); ?></td>
                                        <td><?php echo number_format($cashier_revenue_total > 0 ? (float) $row['net_revenue'] / $cashier_revenue_total * 100 : 0, 1, ',', '.'); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                                    <tr class="table-primary fw-bold"><td>Total Keseluruhan</td><td><?php echo number_format((int) ($summary['total_orders'] ?? 0)); ?></td><td><?php echo number_format((int) ($summary['paid_orders'] ?? 0)); ?></td><td><?php echo number_format((int) ($summary['unpaid_orders'] ?? 0)); ?></td><td><?php echo $rupiah($cashier_revenue_total); ?></td><td><?php echo $cashier_revenue_total > 0 ? '100%' : '0%'; ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted">Menampilkan <?php echo count($cashier_rows); ?> kasir.</div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'belum-bayar' ? 'show active' : ''; ?>" id="tab-belum-bayar" role="tabpanel" aria-labelledby="tab-button-belum-bayar" tabindex="0">
                    <h5 class="fw-bold mb-3">Order Belum Dibayar</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Kode Order</th><th>Pelanggan</th><th>No. Kendaraan</th><th>Kendaraan</th><th>Kasir</th><th>Estimasi Tagihan</th><th>Waktu Order</th><th>Umur</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php if (!$unpaid_rows): ?>
                                    <tr><td colspan="9" class="text-center text-muted">Tidak ada order belum dibayar pada periode ini.</td></tr>
                                <?php else: foreach ($unpaid_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['id_order']); ?></td>
                                        <td><?php echo $escape($row['pelanggan']); ?></td>
                                        <td><?php echo $escape($row['no_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['jenis_Kendaraan'] . ' / ' . $row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['kasir'] ?? '-'); ?></td>
                                        <td><?php echo $rupiah($row['subtotal']); ?></td>
                                        <td><?php echo $formatDate($row['waktu_order'], true); ?></td>
                                        <td><span class="badge <?php echo (int) $row['age_days'] >= 90 ? 'bg-danger' : ((int) $row['age_days'] >= 30 ? 'bg-warning text-dark' : 'bg-success'); ?>"><?php echo number_format((int) $row['age_days']); ?> hari</span></td>
                                        <td><a class="btn btn-sm btn-warning" href="index.php?x=orderitem&amp;kode_order=<?php echo rawurlencode((string) $row['id_order']); ?>">Bayar</a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'pajak' ? 'show active' : ''; ?>" id="tab-pajak" role="tabpanel" aria-labelledby="tab-button-pajak" tabindex="0">
                    <h5 class="fw-bold mb-3">Rekap Diskon, PPN, dan Pembayaran</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Subtotal sebelum diskon/PPN</div><strong><?php echo $rupiah($summary['gross_revenue'] ?? 0); ?></strong></div></div>
                        <div class="col-12 col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Total Diskon</div><strong><?php echo $rupiah($summary['total_discount'] ?? 0); ?></strong></div></div>
                        <div class="col-12 col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Total PPN</div><strong><?php echo $rupiah($summary['total_tax'] ?? 0); ?></strong></div></div>
                        <div class="col-12 col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Uang diterima kasir</div><strong><?php echo $rupiah(($summary['net_revenue'] ?? 0) + ($summary['total_change'] ?? 0)); ?></strong></div></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Kode Order</th><th>Pelanggan</th><th>Subtotal</th><th>Diskon</th><th>PPN</th><th>Total Dibayar</th><th>Uang Diterima</th><th>Kembalian</th><th>Metode Bayar</th></tr></thead>
                            <tbody>
                                <?php if (!$tax_rows): ?>
                                    <tr><td colspan="9" class="text-center text-muted">Tidak ada pembayaran pada periode ini.</td></tr>
                                <?php else: foreach ($tax_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['id_order']); ?></td>
                                        <td><?php echo $escape($row['pelanggan']); ?></td>
                                        <td><?php echo $rupiah($row['subtotal']); ?></td>
                                        <td><?php echo $rupiah($row['diskon']); ?></td>
                                        <td><?php echo $rupiah($row['ppn']); ?></td>
                                        <td><?php echo $rupiah($row['jumlah_bayar']); ?></td>
                                        <td><?php echo $rupiah($row['nominal_uang']); ?></td>
                                        <td><?php echo $rupiah(max(0, (float) $row['nominal_uang'] - (float) $row['jumlah_bayar'])); ?></td>
                                        <td><?php echo $escape($row['metode_pembayaran'] ?? 'Tunai'); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small">PPN mengikuti nilai yang tersimpan saat pembayaran. Subtotal dipulihkan dari total bayar + diskon - PPN.</p>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'kendaraan' ? 'show active' : ''; ?>" id="tab-kendaraan" role="tabpanel" aria-labelledby="tab-button-kendaraan" tabindex="0">
                    <h5 class="fw-bold mb-3">Ringkasan Jenis dan Ukuran Kendaraan</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle report-table">
                            <thead class="table-light"><tr><th>Jenis Kendaraan</th><th>Ukuran</th><th>Total Order</th><th>Order Dibayar</th><th>Order Belum Dibayar</th><th>Total Dibayar</th><th>Kontribusi</th></tr></thead>
                            <tbody>
                                <?php if (!$vehicle_rows): ?>
                                    <tr><td colspan="7" class="text-center text-muted">Tidak ada data kendaraan pada periode ini.</td></tr>
                                <?php else: foreach ($vehicle_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['jenis_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo number_format((int) $row['total_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['paid_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['unpaid_orders']); ?></td>
                                        <td><?php echo $rupiah($row['net_revenue']); ?></td>
                                        <td><?php echo number_format($vehicle_revenue_total > 0 ? (float) $row['net_revenue'] / $vehicle_revenue_total * 100 : 0, 1, ',', '.'); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                                    <tr class="table-primary fw-bold"><td colspan="2">Total Keseluruhan</td><td><?php echo number_format((int) ($summary['total_orders'] ?? 0)); ?></td><td><?php echo number_format((int) ($summary['paid_orders'] ?? 0)); ?></td><td><?php echo number_format((int) ($summary['unpaid_orders'] ?? 0)); ?></td><td><?php echo $rupiah($vehicle_revenue_total); ?></td><td><?php echo $vehicle_revenue_total > 0 ? '100%' : '0%'; ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('#reportTabs [data-bs-toggle="pill"]');
        const activeTabInput = document.getElementById('activeReportTab');

        tabButtons.forEach(function(button) {
            button.addEventListener('shown.bs.tab', function(event) {
                const selectedTab = event.target.id.replace('tab-button-', '');
                activeTabInput.value = selectedTab;
                document.querySelectorAll('input[name="report_tab"]').forEach(input => input.value = selectedTab);
            });
        });

        document.querySelectorAll('#reportTabContent table').forEach(function(table, tableIndex) {
            const body = table.tBodies[0];
            if (!body) return;
            const rows = Array.from(body.rows);
            if (rows.length <= 10 || rows.some(row => row.cells.length === 1 && row.cells[0].colSpan > 1)) return;

            let page = 1;
            let pageSize = 10;
            const pager = document.createElement('div');
            pager.className = 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-2';
            pager.setAttribute('aria-label', 'Navigasi halaman tabel laporan');

            const info = document.createElement('small');
            info.className = 'text-muted';
            info.setAttribute('aria-live', 'polite');

            const actions = document.createElement('div');
            actions.className = 'd-flex align-items-center gap-2';

            const sizeLabel = document.createElement('label');
            sizeLabel.className = 'visually-hidden';
            sizeLabel.htmlFor = `report-page-size-${tableIndex}`;
            sizeLabel.textContent = 'Jumlah baris per halaman';
            const size = document.createElement('select');
            size.id = `report-page-size-${tableIndex}`;
            size.className = 'form-select form-select-sm';
            size.style.width = 'auto';
            [10, 25, 50].forEach(value => {
                const option = document.createElement('option');
                option.value = String(value);
                option.textContent = `${value} baris`;
                size.append(option);
            });

            const previous = document.createElement('button');
            previous.type = 'button';
            previous.className = 'btn btn-sm btn-outline-secondary';
            previous.textContent = 'Sebelumnya';
            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-sm btn-outline-secondary';
            next.textContent = 'Berikutnya';
            actions.append(sizeLabel, size, previous, next);
            pager.append(info, actions);
            table.closest('.table-responsive')?.before(pager);

            function renderPage() {
                const pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
                page = Math.min(page, pageCount);
                const first = (page - 1) * pageSize;
                rows.forEach((row, index) => { row.hidden = index < first || index >= first + pageSize; });
                info.textContent = `Menampilkan ${first + 1}-${Math.min(first + pageSize, rows.length)} dari ${rows.length} baris`;
                previous.disabled = page <= 1;
                next.disabled = page >= pageCount;
            }

            size.addEventListener('change', function() {
                pageSize = Number(size.value);
                page = 1;
                renderPage();
            });
            previous.addEventListener('click', function() { page -= 1; renderPage(); });
            next.addEventListener('click', function() { page += 1; renderPage(); });
            renderPage();
        });
    });
</script>
