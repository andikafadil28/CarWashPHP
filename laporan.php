<?php
include "Database/connect.php";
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
        die('Query Error: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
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
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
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
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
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
        COALESCE(items.subtotal, 0) AS subtotal
    FROM tb_order o
    LEFT JOIN user u ON u.id = o.kasir
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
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
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order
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
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order
    $where_order
");
$split_totals = $split_rows[0] ?? [];
$split_labels = $fetchRows("SELECT nama FROM tb_split_pihak WHERE aktif = 1 ORDER BY id");
$pt_label = $split_labels[0]['nama'] ?? 'PT';
$employee_label = $split_labels[1]['nama'] ?? 'Karyawan';
$split_config_warning = count($split_labels) !== 2;

$cashier_rows = $fetchRows("
    SELECT
        u.username AS kasir,
        COUNT(o.id_order) AS total_orders,
        COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
        COALESCE(SUM(b.id_bayar IS NULL), 0) AS unpaid_orders,
        COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue
    FROM tb_order o
    LEFT JOIN user u ON u.id = o.kasir
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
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
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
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
        b.jumlah_bayar + b.diskon - b.ppn AS subtotal
    FROM tb_order o
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order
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
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order
    $where_order
    GROUP BY o.jenis_Kendaraan, o.ukuran_Kendaraan
    ORDER BY o.jenis_Kendaraan, o.ukuran_Kendaraan
");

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

<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white">
            <h4 class="mb-0"><i class="bi bi-graph-up-arrow me-2"></i>Laporan Carwash</h4>
        </div>
        <div class="card-body">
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

            <ul class="nav nav-pills flex-wrap gap-2 mb-4" id="reportTabs" role="tablist">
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
                            ['Total Pembayaran', $rupiah($summary['net_revenue'] ?? 0), 'bi-wallet2'],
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
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Tanggal Order</th><th>Total Order</th><th>Dibayar</th><th>Pendapatan Bersih</th><th>Diskon</th></tr></thead>
                            <tbody>
                                <?php if (!$daily_rows): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
                                <?php else: foreach ($daily_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['report_date']); ?></td>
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
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">Pendapatan Detail</h5>
                            <p class="text-muted small mb-0">Order lunas menampilkan nilai pembayaran final; order belum dibayar menampilkan estimasi subtotal layanan.</p>
                        </div>
                        <form method="post" action="excel_export/export_excel.php" target="_blank">
                            <input type="hidden" name="start_date" value="<?php echo $escape($start_date); ?>">
                            <input type="hidden" name="end_date" value="<?php echo $escape($end_date); ?>">
                            <input type="hidden" name="kios_filter" value="<?php echo $escape($vehicle_filter); ?>">
                            <button type="submit" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i>Export Detail Excel</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered align-middle">
                            <thead class="table-dark">
                                <tr><th>Kode Order</th><th>Pelanggan</th><th>No. Kendaraan</th><th>Jenis / Ukuran</th><th>Kasir</th><th><?php echo $escape($pt_label); ?></th><th><?php echo $escape($employee_label); ?></th><th>Diskon</th><th>PPN</th><th>Total</th><th>Status</th><th>Waktu Order</th></tr>
                            </thead>
                            <tbody>
                                <?php if (!$detail_rows): ?>
                                    <tr><td colspan="12" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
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
                                        <td><?php echo $escape($row['waktu_order']); ?></td>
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
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Layanan</th><th>Jenis Kendaraan</th><th>Ukuran</th><th>Jumlah Order</th><th>Jumlah Layanan</th><th>Pendapatan Kotor</th></tr></thead>
                            <tbody>
                                <?php if (!$service_rows): ?>
                                    <tr><td colspan="6" class="text-center text-muted">Belum ada layanan yang dibayar pada periode ini.</td></tr>
                                <?php else: foreach ($service_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['nama_tarif']); ?></td>
                                        <td><?php echo $escape($row['jenis_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo number_format((int) $row['order_count']); ?></td>
                                        <td><?php echo number_format((int) $row['quantity']); ?></td>
                                        <td><?php echo $rupiah($row['gross_revenue']); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'pembagian' ? 'show active' : ''; ?>" id="tab-pembagian" role="tabpanel" aria-labelledby="tab-button-pembagian" tabindex="0">
                    <h5 class="fw-bold mb-3">Pembagian Pendapatan</h5>
                    <?php if ($split_config_warning): ?>
                        <div class="alert alert-warning">Konfigurasi pihak aktif saat ini tidak berjumlah dua. Nilai transaksi tetap ditampilkan menurut kolom pembayaran yang tersimpan.</div>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle w-100">
                            <thead class="table-light"><tr><th>Pihak</th><th>Total Pendapatan</th><th>Persentase dari Pembayaran Bersih</th></tr></thead>
                            <tbody>
                                <?php
                                $split_total = (float) ($split_totals['total_pt'] ?? 0) + (float) ($split_totals['total_employee'] ?? 0);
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
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small">Menggunakan nominal pembagian yang tersimpan saat pembayaran, bukan persentase pengaturan saat ini.</p>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'kasir' ? 'show active' : ''; ?>" id="tab-kasir" role="tabpanel" aria-labelledby="tab-button-kasir" tabindex="0">
                    <h5 class="fw-bold mb-3">Performa Kasir</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Kasir</th><th>Total Order</th><th>Dibayar</th><th>Belum Dibayar</th><th>Total Pembayaran</th></tr></thead>
                            <tbody>
                                <?php if (!$cashier_rows): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Tidak ada data kasir pada periode ini.</td></tr>
                                <?php else: foreach ($cashier_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['kasir'] ?? 'Tidak diketahui'); ?></td>
                                        <td><?php echo number_format((int) $row['total_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['paid_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['unpaid_orders']); ?></td>
                                        <td><?php echo $rupiah($row['net_revenue']); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="tab-pane fade <?php echo $active_tab === 'belum-bayar' ? 'show active' : ''; ?>" id="tab-belum-bayar" role="tabpanel" aria-labelledby="tab-button-belum-bayar" tabindex="0">
                    <h5 class="fw-bold mb-3">Order Belum Dibayar</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Kode Order</th><th>Pelanggan</th><th>No. Kendaraan</th><th>Kendaraan</th><th>Kasir</th><th>Estimasi Tagihan</th><th>Waktu Order</th><th>Umur (hari)</th></tr></thead>
                            <tbody>
                                <?php if (!$unpaid_rows): ?>
                                    <tr><td colspan="8" class="text-center text-muted">Tidak ada order belum dibayar pada periode ini.</td></tr>
                                <?php else: foreach ($unpaid_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['id_order']); ?></td>
                                        <td><?php echo $escape($row['pelanggan']); ?></td>
                                        <td><?php echo $escape($row['no_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['jenis_Kendaraan'] . ' / ' . $row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['kasir'] ?? '-'); ?></td>
                                        <td><?php echo $rupiah($row['subtotal']); ?></td>
                                        <td><?php echo $escape($row['waktu_order']); ?></td>
                                        <td><?php echo number_format((int) $row['age_days']); ?></td>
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
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Kode Order</th><th>Pelanggan</th><th>Subtotal</th><th>Diskon</th><th>PPN</th><th>Total Dibayar</th><th>Uang Diterima</th><th>Kembalian</th></tr></thead>
                            <tbody>
                                <?php if (!$tax_rows): ?>
                                    <tr><td colspan="8" class="text-center text-muted">Tidak ada pembayaran pada periode ini.</td></tr>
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
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-light"><tr><th>Jenis Kendaraan</th><th>Ukuran</th><th>Total Order</th><th>Dibayar</th><th>Belum Dibayar</th><th>Total Pembayaran</th></tr></thead>
                            <tbody>
                                <?php if (!$vehicle_rows): ?>
                                    <tr><td colspan="6" class="text-center text-muted">Tidak ada data kendaraan pada periode ini.</td></tr>
                                <?php else: foreach ($vehicle_rows as $row): ?>
                                    <tr>
                                        <td><?php echo $escape($row['jenis_Kendaraan']); ?></td>
                                        <td><?php echo $escape($row['ukuran_Kendaraan']); ?></td>
                                        <td><?php echo number_format((int) $row['total_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['paid_orders']); ?></td>
                                        <td><?php echo number_format((int) $row['unpaid_orders']); ?></td>
                                        <td><?php echo $rupiah($row['net_revenue']); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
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
                activeTabInput.value = event.target.id.replace('tab-button-', '');
            });
        });
    });
</script>
