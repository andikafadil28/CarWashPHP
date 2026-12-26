<?php
function report_export_data(mysqli $conn, array $input): array
{
    $start = trim((string) ($input['start_date'] ?? ''));
    $end = trim((string) ($input['end_date'] ?? ''));
    $vehicle = trim((string) ($input['vehicle'] ?? 'all'));
    $tab = trim((string) ($input['report_tab'] ?? 'ringkasan'));
    $tabs = [
        'ringkasan' => 'Ringkasan', 'detail' => 'Pendapatan Detail', 'layanan' => 'Layanan Terlaris',
        'pembagian' => 'Pembagian Pendapatan', 'kasir' => 'Performa Kasir',
        'belum-bayar' => 'Order Belum Dibayar', 'pajak' => 'Diskon dan PPN', 'kendaraan' => 'Jenis Kendaraan',
    ];
    $validDate = static function (string $value): bool {
        if ($value === '') return true;
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    };
    if (!$validDate($start) || !$validDate($end) || ($start !== '' && $end !== '' && $start > $end)
        || !in_array($vehicle, ['all', 'Mobil', 'Motor'], true) || !isset($tabs[$tab])) {
        throw new InvalidArgumentException('Filter laporan tidak valid.');
    }
    $conditions = [];
    if ($start !== '') $conditions[] = "o.waktu_order >= '" . mysqli_real_escape_string($conn, $start) . " 00:00:00'";
    if ($end !== '') $conditions[] = "o.waktu_order <= '" . mysqli_real_escape_string($conn, $end) . " 23:59:59'";
    if ($vehicle !== 'all') $conditions[] = "o.jenis_Kendaraan = '" . mysqli_real_escape_string($conn, $vehicle) . "'";
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $queryRows = static function (string $sql) use ($conn): array {
        $result = mysqli_query($conn, $sql);
        if (!$result) throw new RuntimeException('Laporan export tidak dapat dimuat.');
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    };
    $money = static fn($value): string => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $date = static function ($value, bool $time = false): string {
        if (!$value) return '-';
        return date($time ? 'd/m/Y H:i' : 'd/m/Y', strtotime((string) $value));
    };
    $sections = [];
    $add = static function (string $title, array $headers, array $rows) use (&$sections): void {
        $sections[] = ['title' => $title, 'headers' => $headers, 'rows' => $rows];
    };

    if ($tab === 'ringkasan') {
        $s = $queryRows("SELECT COUNT(o.id_order) AS total_orders,
            COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
            COALESCE(SUM(b.id_bayar IS NULL), 0) AS unpaid_orders,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar + b.diskon - b.ppn ELSE 0 END), 0) AS gross_revenue,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.diskon ELSE 0 END), 0) AS total_discount,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.ppn ELSE 0 END), 0) AS total_tax,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.nominal_uang - b.jumlah_bayar ELSE 0 END), 0) AS total_change,
            COALESCE(SUM(b.nominal_pt), 0) AS total_pt, COALESCE(SUM(b.nominal_karyawan), 0) AS total_employee
            FROM tb_order o LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas' $where");
        $s = $s[0] ?? [];
        $add('Ringkasan', ['Indikator', 'Nilai'], [
            ['Total order', (int) ($s['total_orders'] ?? 0)], ['Order dibayar', (int) ($s['paid_orders'] ?? 0)],
            ['Belum dibayar', (int) ($s['unpaid_orders'] ?? 0)], ['Omzet kotor', $money($s['gross_revenue'] ?? 0)],
            ['Diskon', $money($s['total_discount'] ?? 0)], ['PPN', $money($s['total_tax'] ?? 0)],
            ['Total dibayar', $money($s['net_revenue'] ?? 0)], ['Kembalian', $money($s['total_change'] ?? 0)],
            ['PT', $money($s['total_pt'] ?? 0)], ['Karyawan', $money($s['total_employee'] ?? 0)],
        ]);
        $daily = $queryRows("SELECT DATE(o.waktu_order) AS report_date, COUNT(o.id_order) AS total_orders,
            COALESCE(SUM(b.id_bayar IS NOT NULL), 0) AS paid_orders,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END), 0) AS net_revenue,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.diskon ELSE 0 END), 0) AS total_discount
            FROM tb_order o LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            $where GROUP BY DATE(o.waktu_order) ORDER BY report_date DESC");
        $add('Ringkasan Harian', ['Tanggal', 'Total Order', 'Dibayar', 'Total Dibayar', 'Diskon'], array_map(static fn($r) => [$date($r['report_date']), (int) $r['total_orders'], (int) $r['paid_orders'], $money($r['net_revenue']), $money($r['total_discount'])], $daily));
    } elseif ($tab === 'detail') {
        $rows = $queryRows("SELECT o.id_order,o.pelanggan,o.no_Kendaraan,o.jenis_Kendaraan,o.ukuran_Kendaraan,o.waktu_order,
            u.username AS kasir,b.id_bayar,b.jumlah_bayar,b.diskon,b.ppn,b.nominal_pt,b.nominal_karyawan,b.metode_pembayaran,
            COALESCE(items.subtotal,0) AS subtotal FROM tb_order o LEFT JOIN user u ON u.id=o.kasir
            LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            LEFT JOIN (SELECT lo.kode_order,SUM(COALESCE(lo.harga_satuan,t.bill_PT+t.bill_Karyawan)*lo.jumlah) AS subtotal
                FROM tb_list_order lo INNER JOIN tb_tarif t ON t.id=lo.tarif GROUP BY lo.kode_order) items ON items.kode_order=o.id_order
            $where ORDER BY o.waktu_order DESC");
        $add($tabs[$tab], ['Kode Order','Pelanggan','No. Kendaraan','Kendaraan','Kasir','PT','Karyawan','Diskon','PPN','Total','Status','Metode Bayar','Waktu'], array_map(static function($r) use ($money,$date) { $paid = !empty($r['id_bayar']); return [$r['id_order'],$r['pelanggan'],$r['no_Kendaraan'],$r['jenis_Kendaraan'].' / '.$r['ukuran_Kendaraan'],$r['kasir'] ?? '-', $paid ? $money($r['nominal_pt']) : '-', $paid ? $money($r['nominal_karyawan']) : '-', $paid ? $money($r['diskon']) : '-', $paid ? $money($r['ppn']) : '-', $money($paid ? $r['jumlah_bayar'] : $r['subtotal']), $paid ? 'Dibayar' : 'Belum dibayar', $paid ? ($r['metode_pembayaran'] ?? 'Tunai') : '-', $date($r['waktu_order'], true)]; }, $rows));
    } elseif ($tab === 'layanan') {
        $rows = $queryRows("SELECT t.nama_tarif,o.jenis_Kendaraan,o.ukuran_Kendaraan,COUNT(DISTINCT o.id_order) AS order_count,
            SUM(lo.jumlah) AS quantity,SUM(COALESCE(lo.harga_satuan,t.bill_PT+t.bill_Karyawan)*lo.jumlah) AS gross_revenue
            FROM tb_list_order lo INNER JOIN tb_order o ON o.id_order=lo.kode_order INNER JOIN tb_tarif t ON t.id=lo.tarif
            INNER JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas' $where
            GROUP BY t.id,t.nama_tarif,o.jenis_Kendaraan,o.ukuran_Kendaraan ORDER BY quantity DESC,gross_revenue DESC");
        $grossTotal = array_sum(array_map(static fn($r) => (float) $r['gross_revenue'], $rows));
        $exportRows = [];
        foreach ($rows as $rank => $r) $exportRows[] = [$rank + 1,$r['nama_tarif'],$r['jenis_Kendaraan'].' / '.$r['ukuran_Kendaraan'],(int)$r['order_count'],(int)$r['quantity'],$money($r['gross_revenue']),number_format($grossTotal > 0 ? (float)$r['gross_revenue']/$grossTotal*100 : 0,1,',','.').'%'];
        $add($tabs[$tab], ['Peringkat','Layanan','Jenis & Ukuran Kendaraan','Jumlah Order','Jumlah Layanan','Pendapatan Kotor','Kontribusi'], $exportRows);
    } elseif ($tab === 'pembagian') {
        $rows = $queryRows("SELECT COALESCE(SUM(b.nominal_pt),0) AS total_pt,COALESCE(SUM(b.nominal_karyawan),0) AS total_employee,
            COALESCE(SUM(b.jumlah_bayar),0) AS net_revenue,COUNT(b.id_bayar) AS paid_orders FROM tb_order o
            INNER JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas' $where");
        $r = $rows[0] ?? []; $total = (float)($r['total_pt'] ?? 0) + (float)($r['total_employee'] ?? 0);
        $labelsResult = mysqli_query($conn, 'SELECT nama FROM tb_split_pihak WHERE aktif=1 ORDER BY id');
        $labels = $labelsResult ? mysqli_fetch_all($labelsResult, MYSQLI_ASSOC) : [];
        $pt = $labels[0]['nama'] ?? 'PT'; $employee = $labels[1]['nama'] ?? 'Karyawan';
        $add('Pembagian Pendapatan', ['Pihak','Total Pendapatan','Persentase'], (int)($r['paid_orders'] ?? 0) ? [[$pt,$money($r['total_pt'] ?? 0),$total > 0 ? number_format((float)$r['total_pt']/$total*100,2,',','.').'%' : '0,00%'],[$employee,$money($r['total_employee'] ?? 0),$total > 0 ? number_format((float)$r['total_employee']/$total*100,2,',','.').'%' : '0,00%'],['Total',$money($total),$total > 0 ? '100,00%' : '0,00%']] : []);
        $history = $queryRows("SELECT h.versi,MIN(h.mulai_berlaku) AS mulai_berlaku,GROUP_CONCAT(CONCAT(h.nama,' ',CAST(h.persentase AS CHAR),'%') ORDER BY h.id_pihak SEPARATOR ' + ') AS pembagian,
            (SELECT MIN(n.mulai_berlaku) FROM tb_split_history n WHERE n.versi>h.versi) AS berlaku_sampai
            FROM tb_split_history h GROUP BY h.versi ORDER BY h.versi DESC");
        $add('Riwayat Persentase', ['Versi','Pembagian','Berlaku Sejak','Berlaku Sampai'], array_map(static fn($r) => [(int)$r['versi'],$r['pembagian'],$date($r['mulai_berlaku'],true),$r['berlaku_sampai'] ? $date($r['berlaku_sampai'],true) : 'Sekarang'], $history));
    } elseif ($tab === 'kasir') {
        $rows = $queryRows("SELECT u.username AS kasir,COUNT(o.id_order) AS total_orders,COALESCE(SUM(b.id_bayar IS NOT NULL),0) AS paid_orders,
            COALESCE(SUM(b.id_bayar IS NULL),0) AS unpaid_orders,COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END),0) AS net_revenue
            FROM tb_order o LEFT JOIN user u ON u.id=o.kasir LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            $where GROUP BY u.id,u.username ORDER BY net_revenue DESC,total_orders DESC");
        $revenueTotal = array_sum(array_map(static fn($r) => (float) $r['net_revenue'], $rows));
        $orderTotal = array_sum(array_map(static fn($r) => (int) $r['total_orders'], $rows));
        $paidTotal = array_sum(array_map(static fn($r) => (int) $r['paid_orders'], $rows));
        $unpaidTotal = array_sum(array_map(static fn($r) => (int) $r['unpaid_orders'], $rows));
        $exportRows = array_map(static fn($r) => [$r['kasir'] ?? 'Tidak diketahui',(int)$r['total_orders'],(int)$r['paid_orders'],(int)$r['unpaid_orders'],$money($r['net_revenue']),number_format($revenueTotal > 0 ? (float)$r['net_revenue']/$revenueTotal*100 : 0,1,',','.').'%'], $rows);
        $exportRows[] = ['Total Keseluruhan',$orderTotal,$paidTotal,$unpaidTotal,$money($revenueTotal),$revenueTotal > 0 ? '100%' : '0%'];
        $add($tabs[$tab], ['Kasir','Total Order','Dibayar','Belum Dibayar','Total Dibayar','Kontribusi'], $exportRows);
    } elseif ($tab === 'belum-bayar') {
        $rows = $queryRows("SELECT o.id_order,o.pelanggan,o.no_Kendaraan,o.jenis_Kendaraan,o.ukuran_Kendaraan,o.waktu_order,u.username AS kasir,
            DATEDIFF(CURDATE(),DATE(o.waktu_order)) AS age_days,COALESCE(items.subtotal,0) AS subtotal FROM tb_order o LEFT JOIN user u ON u.id=o.kasir
            LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            LEFT JOIN (SELECT lo.kode_order,SUM(COALESCE(lo.harga_satuan,t.bill_PT+t.bill_Karyawan)*lo.jumlah) AS subtotal FROM tb_list_order lo INNER JOIN tb_tarif t ON t.id=lo.tarif GROUP BY lo.kode_order) items ON items.kode_order=o.id_order
            $where " . ($where ? 'AND' : 'WHERE') . " b.id_bayar IS NULL ORDER BY o.waktu_order ASC");
        $add($tabs[$tab], ['Kode Order','Pelanggan','No. Kendaraan','Kendaraan','Kasir','Estimasi Tagihan','Waktu Order','Umur (hari)'], array_map(static fn($r) => [$r['id_order'],$r['pelanggan'],$r['no_Kendaraan'],$r['jenis_Kendaraan'].' / '.$r['ukuran_Kendaraan'],$r['kasir'] ?? '-', $money($r['subtotal']),$date($r['waktu_order'],true),(int)$r['age_days']], $rows));
    } elseif ($tab === 'pajak') {
        $rows = $queryRows("SELECT o.id_order,o.pelanggan,o.waktu_order,b.jumlah_bayar,b.nominal_uang,b.diskon,b.ppn,b.metode_pembayaran,
            b.jumlah_bayar+b.diskon-b.ppn AS subtotal FROM tb_order o INNER JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            $where ORDER BY o.waktu_order DESC");
        $add($tabs[$tab], ['Kode Order','Pelanggan','Subtotal','Diskon','PPN','Total Dibayar','Uang Diterima','Kembalian','Metode Bayar'], array_map(static fn($r) => [$r['id_order'],$r['pelanggan'],$money($r['subtotal']),$money($r['diskon']),$money($r['ppn']),$money($r['jumlah_bayar']),$money($r['nominal_uang']),$money(max(0,(float)$r['nominal_uang']-(float)$r['jumlah_bayar'])),$r['metode_pembayaran'] ?? 'Tunai'], $rows));
    } else {
        $rows = $queryRows("SELECT o.jenis_Kendaraan,o.ukuran_Kendaraan,COUNT(o.id_order) AS total_orders,
            COALESCE(SUM(b.id_bayar IS NOT NULL),0) AS paid_orders,COALESCE(SUM(b.id_bayar IS NULL),0) AS unpaid_orders,
            COALESCE(SUM(CASE WHEN b.id_bayar IS NOT NULL THEN b.jumlah_bayar ELSE 0 END),0) AS net_revenue
            FROM tb_order o LEFT JOIN tb_bayar b ON b.id_bayar=o.id_order AND b.status_pembayaran='Lunas'
            $where GROUP BY o.jenis_Kendaraan,o.ukuran_Kendaraan ORDER BY o.jenis_Kendaraan,o.ukuran_Kendaraan");
        $revenueTotal = array_sum(array_map(static fn($r) => (float) $r['net_revenue'], $rows));
        $orderTotal = array_sum(array_map(static fn($r) => (int) $r['total_orders'], $rows));
        $paidTotal = array_sum(array_map(static fn($r) => (int) $r['paid_orders'], $rows));
        $unpaidTotal = array_sum(array_map(static fn($r) => (int) $r['unpaid_orders'], $rows));
        $exportRows = array_map(static fn($r) => [$r['jenis_Kendaraan'],$r['ukuran_Kendaraan'],(int)$r['total_orders'],(int)$r['paid_orders'],(int)$r['unpaid_orders'],$money($r['net_revenue']),number_format($revenueTotal > 0 ? (float)$r['net_revenue']/$revenueTotal*100 : 0,1,',','.').'%'], $rows);
        $exportRows[] = ['Total Keseluruhan','',$orderTotal,$paidTotal,$unpaidTotal,$money($revenueTotal),$revenueTotal > 0 ? '100%' : '0%'];
        $add($tabs[$tab], ['Jenis Kendaraan','Ukuran','Total Order','Dibayar','Belum Dibayar','Total Dibayar','Kontribusi'], $exportRows);
    }
    return ['tab' => $tab, 'title' => $tabs[$tab], 'start_date' => $start, 'end_date' => $end, 'vehicle' => $vehicle, 'sections' => $sections];
}
