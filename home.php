<?php
$totalHarian = 0;
$totalMingguan = 0;
$pendapatanMingguan = 0;
$menuPopulerHariIni = "Belum ada data";
$menuPopulerMingguIni = "Belum ada data";
$kendaraanPopulerHariIni = "Belum ada data";
$orderBelumBayar = 0;
$labels = [];
$dataValues = [];
$labelsMingguan = [];
$dataValuesMingguan = [];

if (!isset($conn)) {
    include "Database/connect.php";
}

date_default_timezone_set("Asia/Jakarta");

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
$weekStart = date('Y-m-d 00:00:00', strtotime('-6 days'));
$weekEnd = $tomorrowStart;

function fetchSingleValue($conn, $query, $default = 0)
{
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return $default;
    }

    $row = mysqli_fetch_assoc($result);
    return $row ? ($row['value'] ?? $default) : $default;
}

function fetchPopularVehicle($conn, $startDate, $endDate)
{
    $query = "
        SELECT jenis_Kendaraan, COUNT(*) AS total
        FROM tb_order
        WHERE waktu_order >= '$startDate' AND waktu_order < '$endDate'
        GROUP BY jenis_Kendaraan
        ORDER BY total DESC, jenis_Kendaraan ASC
        LIMIT 1
    ";
    $result = mysqli_query($conn, $query);
    if (!$result || mysqli_num_rows($result) === 0) {
        return "Belum ada data";
    }

    $row = mysqli_fetch_assoc($result);
    return $row['jenis_Kendaraan'] . " (" . number_format((int) $row['total']) . " transaksi)";
}

function fetchPopularService($conn, $startDate, $endDate)
{
    $startDate = mysqli_real_escape_string($conn, $startDate);
    $endDate = mysqli_real_escape_string($conn, $endDate);
    $query = "SELECT t.nama_tarif, SUM(lo.jumlah) AS total
        FROM tb_list_order lo
        INNER JOIN tb_order o ON o.id_order = lo.kode_order
        INNER JOIN tb_tarif t ON t.id = lo.tarif
        WHERE o.waktu_order >= '$startDate' AND o.waktu_order < '$endDate'
        GROUP BY t.id, t.nama_tarif
        ORDER BY total DESC, t.nama_tarif ASC
        LIMIT 1";
    $result = mysqli_query($conn, $query);
    if (!$result || mysqli_num_rows($result) === 0) return 'Belum ada data';
    $row = mysqli_fetch_assoc($result);
    return $row['nama_tarif'] . ' (' . number_format((int) $row['total']) . ' layanan)';
}

$totalHarian = (int) fetchSingleValue($conn, "
    SELECT COUNT(*) AS value
    FROM tb_order
    WHERE waktu_order >= '$todayStart' AND waktu_order < '$tomorrowStart'
");

$totalMingguan = (int) fetchSingleValue($conn, "
    SELECT COUNT(*) AS value
    FROM tb_order
    WHERE waktu_order >= '$weekStart' AND waktu_order < '$weekEnd'
");

$pendapatanMingguan = (float) fetchSingleValue($conn, "
    SELECT COALESCE(SUM(tb_bayar.jumlah_bayar), 0) AS value
    FROM tb_order
    INNER JOIN tb_bayar ON tb_bayar.id_bayar = tb_order.id_order AND tb_bayar.status_pembayaran = 'Lunas'
    WHERE tb_order.waktu_order >= '$weekStart' AND tb_order.waktu_order < '$weekEnd'
");
$pendapatanHarian = (float) fetchSingleValue($conn, "
    SELECT COALESCE(SUM(b.jumlah_bayar), 0) AS value
    FROM tb_order o
    INNER JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    WHERE o.waktu_order >= '$todayStart' AND o.waktu_order < '$tomorrowStart'
");

$menuPopulerHariIni = fetchPopularService($conn, $todayStart, $tomorrowStart);
$menuPopulerMingguIni = fetchPopularService($conn, $weekStart, $weekEnd);
$kendaraanPopulerHariIni = fetchPopularVehicle($conn, $todayStart, $tomorrowStart);
$orderBelumBayar = (int) fetchSingleValue($conn, "SELECT COUNT(*) AS value FROM tb_order o WHERE NOT EXISTS (SELECT 1 FROM tb_bayar b WHERE b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas')");

$recentOrders = [];
$recentOrdersQuery = mysqli_query($conn, "
    SELECT o.id_order, o.no_Kendaraan, o.pelanggan, o.jenis_Kendaraan, o.ukuran_Kendaraan, o.waktu_order,
           COALESCE(SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah), 0) AS total,
           COALESCE(MAX(b.diskon), 0) AS diskon,
           MAX(CASE WHEN b.status_pembayaran = 'Lunas' THEN 1 ELSE 0 END) AS is_paid,
           GROUP_CONCAT(DISTINCT t.nama_tarif ORDER BY t.nama_tarif SEPARATOR ', ') AS services
    FROM tb_order o
    LEFT JOIN tb_list_order lo ON lo.kode_order = o.id_order
    LEFT JOIN tb_tarif t ON t.id = lo.tarif
    LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas'
    GROUP BY o.id_order, o.no_Kendaraan, o.pelanggan, o.jenis_Kendaraan, o.ukuran_Kendaraan, o.waktu_order
    ORDER BY o.waktu_order DESC
    LIMIT 5
");
if ($recentOrdersQuery) {
    while ($recentOrder = mysqli_fetch_assoc($recentOrdersQuery)) $recentOrders[] = $recentOrder;
}

$dailyChartQuery = mysqli_query($conn, "
    SELECT jenis_Kendaraan, COUNT(*) AS total
    FROM tb_order
    WHERE waktu_order >= '$todayStart' AND waktu_order < '$tomorrowStart'
    GROUP BY jenis_Kendaraan
    ORDER BY total DESC, jenis_Kendaraan ASC
");
if ($dailyChartQuery) {
    while ($row = mysqli_fetch_assoc($dailyChartQuery)) {
        $labels[] = $row['jenis_Kendaraan'];
        $dataValues[] = (int) $row['total'];
    }
}

$weeklyData = [];
$weeklyChartQuery = mysqli_query($conn, "
    SELECT DATE(waktu_order) AS tanggal, COUNT(*) AS total
    FROM tb_order
    WHERE waktu_order >= '$weekStart' AND waktu_order < '$weekEnd'
    GROUP BY DATE(waktu_order)
    ORDER BY tanggal ASC
");
if ($weeklyChartQuery) {
    while ($row = mysqli_fetch_assoc($weeklyChartQuery)) {
        $weeklyData[$row['tanggal']] = (int) $row['total'];
    }
}

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labelsMingguan[] = date('d M', strtotime($date));
    $dataValuesMingguan[] = $weeklyData[$date] ?? 0;
}

if (array_sum($dataValuesMingguan) === 0) {
    $labelsMingguan = [];
    $dataValuesMingguan = [];
}
?>

<style>
    .home-dashboard {
        background:
            linear-gradient(180deg, #e7f6ff 0%, #f5fbff 48%, #ffffff 100%);
    }

    .home-hero {
        position: relative;
        overflow: hidden;
        padding: 2.75rem;
        border-radius: 14px;
        background: linear-gradient(135deg, #063a7a 0%, #0b5ed7 54%, #0dcaf0 100%);
        color: #fff;
        box-shadow: 0 20px 50px rgba(8, 66, 152, 0.18);
    }

    .home-hero::before {
        content: "";
        position: absolute;
        inset: auto 0 0 0;
        height: 8px;
        background: linear-gradient(90deg, #9ee7ff 0%, #ffffff 50%, #9ee7ff 100%);
        opacity: .75;
    }

    .home-hero-content,
    .home-hero-panel {
        position: relative;
        z-index: 1;
    }

    .home-kicker {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        padding: .45rem .85rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        font-size: .85rem;
        letter-spacing: .04em;
    }

    .home-title {
        max-width: 680px;
        font-size: clamp(2rem, 4vw, 3.35rem);
        line-height: 1.1;
    }

    .home-subtitle {
        max-width: 600px;
        color: rgba(255, 255, 255, 0.84);
        font-size: 1rem;
    }

    .home-hero-panel {
        padding: 1.5rem;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.14);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
    }

    .home-stat-card,
    .home-chart-card,
    .home-feature-card {
        border: 0;
        border-radius: 8px;
        box-shadow: 0 16px 38px rgba(8, 66, 152, 0.08);
    }

    .home-stat-card {
        background: #fff;
    }

    .home-stat-icon {
        width: 52px;
        height: 52px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 1.2rem;
    }

    .home-chart-card {
        background: linear-gradient(180deg, #ffffff 0%, #f5fbff 100%);
    }

    .home-chart-wrap {
        position: relative;
        height: 320px;
    }

    .home-feature-card {
        height: 100%;
        background: #fff;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .home-feature-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 46px rgba(8, 66, 152, 0.12);
    }

        .home-feature-icon {
        width: 64px;
        height: 64px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 1.4rem;
        background: linear-gradient(135deg, #e7f6ff 0%, #9ee7ff 100%);
        color: #084298;
    }

    .home-footer {
        color: #6c757d;
        font-size: .95rem;
    }

    @media (max-width: 767.98px) {
        .home-hero {
            padding: 2rem;
            border-radius: 12px;
        }
    }
    .home-dashboard { background: #f6f8fa; color: #202833; }
    .home-welcome { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 8px 0 18px; border-bottom: 1px solid #e3e7eb; }
    .home-welcome-kicker { display: inline-block; padding: 4px 9px; border: 1px solid #e1e6eb; border-radius: 999px; background: #fff; color: #495565; font-size: .75rem; }
    .home-unpaid-alert { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid #f1dfaf; border-radius: 8px; background: #fff9e9; }
    .home-alert-icon { width: 40px; height: 40px; display: grid; place-items: center; border-radius: 8px; background: #fff0c4; color: #946200; font-size: 1.1rem; }
    .home-unpaid-alert strong { color: #75500b; }
    .home-stat-card { min-height: 160px; padding: 16px; border: 1px solid #e0e5e9; border-radius: 8px; box-shadow: 0 1px 3px rgba(20,35,50,.05); }
    .home-stat-icon { width: 38px; height: 38px; border-radius: 7px; font-size: 1rem; }
    .home-icon-blue { background: #e8f1ff; color: #2866b1; }
    .home-icon-amber { background: #fff1c9; color: #9b6a00; }
    .home-icon-green { background: #dff7ea; color: #16794a; }
    .home-icon-violet { background: #f1e8ff; color: #7444aa; }
    .home-stat-value { display: block; margin: 2px 0; color: #202833; font-size: 1.45rem; line-height: 1.25; }
    .home-stat-service { font-size: 1.1rem; }
    .home-chart-card, .home-latest-card { border: 1px solid #e0e5e9; border-radius: 8px; background: #fff; box-shadow: 0 1px 3px rgba(20,35,50,.05); }
    .home-chart-card .card-body, .home-latest-card .card-body { padding: 16px !important; }
    .home-chart-wrap { height: 270px; }
    .home-latest-table th { padding: 10px; background: #f7f8fa; color: #59616d; font-size: .68rem; text-transform: uppercase; white-space: nowrap; }
    .home-latest-table td { padding: 10px; vertical-align: middle; border-color: #edf0f2; }
    .home-footer { padding-bottom: 0 !important; font-size: .75rem; }
    @media (max-width: 767.98px) { .home-welcome { align-items: flex-start; flex-direction: column; } .home-welcome > div:last-child { width: 100%; } .home-welcome > div:last-child .btn { flex: 1; } .home-unpaid-alert { flex-wrap: wrap; } .home-unpaid-alert .btn { width: 100%; } .home-stat-card { min-height: 145px; padding: 12px; } .home-stat-value { font-size: 1.1rem; overflow-wrap: anywhere; } .home-chart-wrap { height: 230px; } }
</style>

<div class="container-fluid home-dashboard min-vh-100 py-3 px-3 px-md-4">
    <section class="home-welcome mb-3">
        <div><span class="home-welcome-kicker"><i class="bi bi-speedometer2 me-1"></i>Dashboard Carwash</span><h1 class="h3 fw-bold mt-3 mb-1">Halo, <?php echo htmlspecialchars((string) ($_SESSION['username_kantin'] ?? '')); ?>! Selamat Datang</h1><p class="text-muted mb-0">Pantau antrian cuci, transaksi, dan performa operasional hari ini.</p></div>
        <div class="d-flex flex-wrap gap-2"><a href="order" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>Buat Order Baru</a><a href="menu" class="btn btn-outline-secondary"><i class="bi bi-list-ul me-1"></i>Lihat Layanan</a></div>
    </section>

    <section class="home-unpaid-alert mb-3" role="status">
        <span class="home-alert-icon"><i class="bi bi-receipt"></i></span><div class="flex-grow-1"><strong><?php echo number_format($orderBelumBayar) ?> Order Belum Dibayar</strong><p class="small mb-0">Selesaikan proses pembayaran untuk order yang masih menunggu.</p></div><a href="order" class="btn btn-sm btn-warning">Buka Daftar Order <i class="bi bi-arrow-right ms-1"></i></a>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><article class="home-stat-card"><span class="home-stat-icon home-icon-blue"><i class="bi bi-car-front"></i></span><div class="small text-muted mt-3">Order Hari Ini</div><strong class="home-stat-value"><?php echo number_format($totalHarian) ?></strong><small class="text-muted">Transaksi sejak pukul 00.00</small></article></div>
        <div class="col-6 col-xl-3"><article class="home-stat-card"><span class="home-stat-icon home-icon-amber"><i class="bi bi-exclamation-triangle"></i></span><div class="small text-muted mt-3">Belum Dibayar</div><strong class="home-stat-value"><?php echo number_format($orderBelumBayar) ?></strong><small class="text-muted">Perlu ditindaklanjuti</small></article></div>
        <div class="col-6 col-xl-3"><article class="home-stat-card"><span class="home-stat-icon home-icon-green"><i class="bi bi-cash-stack"></i></span><div class="small text-muted mt-3">Pendapatan Hari Ini</div><strong class="home-stat-value">Rp <?php echo number_format($pendapatanHarian, 0, ',', '.') ?></strong><small class="text-muted">Minggu ini Rp <?php echo number_format($pendapatanMingguan, 0, ',', '.') ?></small></article></div>
        <div class="col-6 col-xl-3"><article class="home-stat-card"><span class="home-stat-icon home-icon-violet"><i class="bi bi-droplet"></i></span><div class="small text-muted mt-3">Layanan Terpopuler</div><strong class="home-stat-value home-stat-service"><?php echo htmlspecialchars(explode(' (', $menuPopulerMingguIni)[0], ENT_QUOTES, 'UTF-8') ?></strong><small class="text-muted">7 hari terakhir</small></article></div>
    </section>

    <section class="row g-3 mb-3">
        <div class="col-xl-6">
            <div class="card home-chart-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <div class="small text-uppercase text-muted mb-1">Hari ini · sampai sekarang</div>
                            <h5 class="fw-bold mb-0">Order menurut jenis kendaraan</h5>
                        </div>
                        <span class="small text-muted">Jumlah order</span>
                    </div>
                    <div class="home-chart-wrap">
                        <canvas id="menuTerlarisChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card home-chart-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <div class="small text-uppercase text-muted mb-1">7 hari terakhir · termasuk hari ini</div>
                            <h5 class="fw-bold mb-0">Order per hari</h5>
                        </div>
                        <span class="small text-muted">Jumlah order</span>
                    </div>
                    <div class="home-chart-wrap">
                        <canvas id="menuTerlarisMingguanChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="card home-latest-card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2"><h2 class="h6 fw-bold mb-0">Transaksi Terbaru & Antrean Cuci</h2><a href="order" class="small">Lihat Semua</a></div>
            <?php if (empty($recentOrders)): ?><div class="text-center text-muted py-4">Belum ada transaksi terbaru.</div><?php else: ?>
            <div class="table-responsive"><table class="table table-sm home-latest-table mb-0"><thead><tr><th>Kode Order</th><th>No. Kendaraan</th><th>Pelanggan</th><th>Layanan</th><th class="text-end">Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                <?php foreach ($recentOrders as $recent): $detailUrl = './?x=orderitem&kode_order=' . urlencode((string) $recent['id_order']); ?>
                <tr><td class="fw-semibold"><?php echo htmlspecialchars((string) $recent['id_order'], ENT_QUOTES, 'UTF-8') ?></td><td><strong><?php echo htmlspecialchars((string) $recent['no_Kendaraan'], ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?php echo htmlspecialchars((string) ($recent['jenis_Kendaraan'] . ' · ' . $recent['ukuran_Kendaraan']), ENT_QUOTES, 'UTF-8') ?></small></td><td><?php echo htmlspecialchars((string) $recent['pelanggan'], ENT_QUOTES, 'UTF-8') ?></td><td><?php echo htmlspecialchars((string) ($recent['services'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></td><td class="text-end text-nowrap fw-semibold">Rp <?php echo number_format((float) $recent['total'] - (float) ($recent['diskon'] ?? 0), 0, ',', '.') ?></td><td><?php echo (int) $recent['is_paid'] === 1 ? '<span class="badge bg-success-subtle text-success">Dibayar</span>' : '<span class="badge bg-danger-subtle text-danger">Belum Dibayar</span>' ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Lihat detail order <?php echo htmlspecialchars((string) $recent['id_order'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-eye"></i></a></td></tr>
                <?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </div>
    </section>

    <footer class="home-footer text-center py-3">
        &copy; 2026 Carwash App. Semua hak dilindungi.
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const labels = <?= json_encode($labels) ?>;
    const dataValues = <?= json_encode($dataValues) ?>;
    const labelsMingguan = <?= json_encode($labelsMingguan) ?>;
    const dataValuesMingguan = <?= json_encode($dataValuesMingguan) ?>;
    const colors = ['#0b5ed7', '#0dcaf0', '#084298', '#38bdf8', '#60a5fa'];

    function renderMenuChart(canvasId, labelsData, valuesData, emptyMessage) {
        if (labelsData.length === 0) {
            document.getElementById(canvasId).outerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bar-chart-line fs-1 d-block mb-3"></i>
                    <p class="mb-0">${emptyMessage}</p>
                </div>
            `;
            return;
        }

        const ctx = document.getElementById(canvasId);

        const isVehicleChart = canvasId === 'menuTerlarisChart';
        new Chart(ctx, {
            type: isVehicleChart ? 'doughnut' : 'bar',
            data: {
                labels: labelsData,
                datasets: [{
                    data: valuesData,
                    backgroundColor: labelsData.map((_, index) => colors[index % colors.length]),
                    borderRadius: isVehicleChart ? 0 : 5,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: isVehicleChart,
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 8, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw + ' transaksi';
                            }
                        }
                    }
                },
                scales: isVehicleChart ? {} : {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 5
                        },
                        grid: {
                            color: 'rgba(8, 66, 152, 0.08)',
                            drawBorder: false
                        }
                    }
                }
            }
        });
    }

    renderMenuChart('menuTerlarisChart', labels, dataValues, 'Belum ada data dashboard hari ini');
    renderMenuChart('menuTerlarisMingguanChart', labelsMingguan, dataValuesMingguan, 'Belum ada data dashboard minggu ini');
</script>
