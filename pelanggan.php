<?php
include 'Database/connect.php';
$escapeCustomer = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$search = trim((string) ($_GET['q'] ?? ''));
$selectedVehicle = filter_var($_GET['kendaraan'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$params = [];
$types = '';
$searchSql = '';
if ($search !== '') {
    $searchSql = 'WHERE v.no_kendaraan LIKE ? OR p.nama LIKE ?';
    $needle = '%' . $search . '%';
    $params = [$needle, $needle];
    $types = 'ss';
}
$stmt = mysqli_prepare($conn, "SELECT v.id, v.no_kendaraan, v.jenis_kendaraan, v.ukuran_kendaraan, p.nama, COUNT(o.id_order) AS total_kunjungan, MAX(o.waktu_order) AS kunjungan_terakhir FROM tb_kendaraan v INNER JOIN tb_pelanggan p ON p.id = v.id_pelanggan LEFT JOIN tb_order o ON o.id_kendaraan = v.id $searchSql GROUP BY v.id, v.no_kendaraan, v.jenis_kendaraan, v.ukuran_kendaraan, p.nama ORDER BY kunjungan_terakhir DESC, v.no_kendaraan ASC LIMIT 250");
if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$vehicles = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$history = [];
$selected = null;
if ($selectedVehicle > 0) {
    $stmt = mysqli_prepare($conn, "SELECT v.id, v.no_kendaraan, v.jenis_kendaraan, v.ukuran_kendaraan, p.nama FROM tb_kendaraan v JOIN tb_pelanggan p ON p.id = v.id_pelanggan WHERE v.id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $selectedVehicle);
    mysqli_stmt_execute($stmt);
    $selected = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($selected) {
        $stmt = mysqli_prepare($conn, "SELECT o.id_order, o.waktu_order, o.catatan, COALESCE(SUM(COALESCE(lo.harga_satuan, t.bill_PT + t.bill_Karyawan) * lo.jumlah), 0) AS subtotal, b.jumlah_bayar, b.metode_pembayaran FROM tb_order o LEFT JOIN tb_list_order lo ON lo.kode_order = o.id_order LEFT JOIN tb_tarif t ON t.id = lo.tarif LEFT JOIN tb_bayar b ON b.id_bayar = o.id_order AND b.status_pembayaran = 'Lunas' WHERE o.id_kendaraan = ? GROUP BY o.id_order, o.waktu_order, o.catatan, b.jumlah_bayar, b.metode_pembayaran ORDER BY o.waktu_order DESC LIMIT 100");
        mysqli_stmt_bind_param($stmt, 'i', $selectedVehicle);
        mysqli_stmt_execute($stmt);
        $history = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    }
}
?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h1 class="h4 fw-bold mb-1">Pelanggan & Kendaraan</h1><p class="text-muted mb-0">Cari dengan nomor kendaraan atau nama pelanggan, lalu lihat riwayat kunjungan.</p></div>
        <a class="btn btn-outline-secondary" href="order"><i class="bi bi-arrow-left me-1"></i>Ke transaksi</a>
    </div>
    <form method="get" action="index.php" class="row g-2 mb-3">
        <input type="hidden" name="x" value="pelanggan">
        <div class="col-12 col-md-8"><label class="visually-hidden" for="customer-search">Cari pelanggan atau kendaraan</label><input id="customer-search" name="q" class="form-control" value="<?php echo $escapeCustomer($search); ?>" placeholder="Cari nomor kendaraan atau nama pelanggan"></div>
        <div class="col-6 col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Cari</button></div>
        <div class="col-6 col-md-2"><a class="btn btn-outline-secondary w-100" href="index.php?x=pelanggan">Reset</a></div>
    </form>
    <div class="row g-3">
        <div class="col-12 <?php echo $selected ? 'col-xl-5' : ''; ?>">
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0" data-paginated-table>
                    <thead class="table-light"><tr><th>No. Kendaraan</th><th>Pelanggan</th><th>Kendaraan</th><th>Kunjungan</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$vehicles): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada data pelanggan/kendaraan yang cocok.</td></tr><?php endif; ?>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo $escapeCustomer($vehicle['no_kendaraan']); ?></td>
                                <td><?php echo $escapeCustomer($vehicle['nama']); ?></td>
                                <td><?php echo $escapeCustomer($vehicle['jenis_kendaraan'] . ' / ' . $vehicle['ukuran_kendaraan']); ?></td>
                                <td><?php echo (int) $vehicle['total_kunjungan']; ?></td>
                                <td><a class="btn btn-sm btn-outline-primary" href="index.php?x=pelanggan&amp;kendaraan=<?php echo (int) $vehicle['id']; ?>&amp;q=<?php echo urlencode($search); ?>">Lihat riwayat</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($selected): ?>
        <div class="col-12 col-xl-7">
            <section class="border rounded p-3 h-100">
                <h2 class="h6 fw-bold mb-1">Riwayat Kunjungan</h2>
                <p class="text-muted small mb-3"><?php echo $escapeCustomer($selected['nama']); ?> · <?php echo $escapeCustomer($selected['no_kendaraan']); ?> · <?php echo $escapeCustomer($selected['jenis_kendaraan'] . ' / ' . $selected['ukuran_kendaraan']); ?></p>
                <div class="table-responsive"><table class="table table-sm table-striped align-middle" data-paginated-table>
                    <thead><tr><th>Waktu</th><th>Order</th><th>Status</th><th>Metode</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$history): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat kunjungan.</td></tr><?php endif; ?>
                        <?php foreach ($history as $visit): $paid = $visit['jumlah_bayar'] !== null; ?>
                            <tr>
                                <td><?php echo $escapeCustomer(date('d/m/Y H:i', strtotime($visit['waktu_order']))); ?></td>
                                <td><?php echo $escapeCustomer($visit['id_order']); ?></td>
                                <td><span class="badge <?php echo $paid ? 'text-bg-success' : 'text-bg-warning'; ?>"><?php echo $paid ? 'Dibayar' : 'Belum Dibayar'; ?></span></td>
                                <td><?php echo $paid ? $escapeCustomer($visit['metode_pembayaran'] ?? 'Tunai') : '-'; ?></td>
                                <td>Rp <?php echo number_format((float) ($paid ? $visit['jumlah_bayar'] : $visit['subtotal']), 0, ',', '.'); ?></td>
                                <td><a class="btn btn-sm btn-outline-secondary" href="index.php?x=orderitem&amp;kode_order=<?php echo urlencode((string) $visit['id_order']); ?>">Buka order</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
        </div>
        <?php elseif ($selectedVehicle > 0): ?>
        <div class="col-12"><div class="alert alert-warning mb-0" role="status">Kendaraan tidak ditemukan. Muat ulang daftar atau cari nomor kendaraan lainnya.</div></div>
        <?php endif; ?>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-paginated-table]').forEach(function(table, tableIndex) {
            const body = table.tBodies[0];
            if (!body) return;
            const rows = Array.from(body.rows);
            if (rows.length <= 10 || rows.some(row => row.cells.length === 1 && row.cells[0].colSpan > 1)) return;

            let page = 1;
            let pageSize = 10;
            const pager = document.createElement('div');
            pager.className = 'd-flex flex-wrap justify-content-between align-items-center gap-2 my-2';
            const info = document.createElement('small');
            info.className = 'text-muted';
            info.setAttribute('aria-live', 'polite');
            const controls = document.createElement('div');
            controls.className = 'd-flex align-items-center gap-2';
            const size = document.createElement('select');
            size.className = 'form-select form-select-sm';
            size.setAttribute('aria-label', 'Jumlah baris per halaman');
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
            controls.append(size, previous, next);
            pager.append(info, controls);
            table.closest('.table-responsive')?.before(pager);

            function renderPage() {
                const pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
                page = Math.min(page, pageCount);
                const first = (page - 1) * pageSize;
                rows.forEach((row, index) => { row.hidden = index < first || index >= first + pageSize; });
                info.textContent = `Menampilkan ${first + 1}-${Math.min(first + pageSize, rows.length)} dari ${rows.length}`;
                previous.disabled = page <= 1;
                next.disabled = page >= pageCount;
            }

            size.addEventListener('change', function() { pageSize = Number(size.value); page = 1; renderPage(); });
            previous.addEventListener('click', function() { page -= 1; renderPage(); });
            next.addEventListener('click', function() { page += 1; renderPage(); });
            renderPage();
        });
    });
</script>
