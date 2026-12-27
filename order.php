<?php

include "Database/connect.php";
date_default_timezone_set("Asia/Jakarta");
$where_clause = "";
$jenis_filter = "";
// $sel_kategori = mysqli_query($conn, "SELECT id_kategor i,kategori_menu FROM tb_kategori_menu");
$vehicle_types = [];
$vehicle_query = mysqli_query($conn, "SELECT DISTINCT jenis_Kendaraan FROM tb_order WHERE jenis_Kendaraan <> '' ORDER BY jenis_Kendaraan");
if ($vehicle_query) {
    while ($vehicle = mysqli_fetch_assoc($vehicle_query)) $vehicle_types[] = $vehicle['jenis_Kendaraan'];
}


?>

<div class="container-fluid py-3" id="order-page">
    <div class="order-list-panel">
        <header class="order-list-heading">
            <div class="d-flex align-items-center gap-3">
                <span class="order-heading-icon"><i class="bi bi-car-front-fill"></i></span>
                <div><h1 class="h5 fw-bold mb-1">Transaksi Cuci Kendaraan</h1><p class="text-muted small mb-0">Kelola dan pantau semua data transaksi cuci kendaraan.</p></div>
            </div>
            <button class="btn btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalTambah"><i class="bi bi-plus-lg me-1"></i>Buat Order</button>
        </header>
        <div class="order-list-body">
            <div class="d-flex flex-wrap align-items-end gap-2 mb-3 order-filters">
                <div class="order-search-control">
                    <label for="order-search" class="form-label small text-muted mb-1">Cari order</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span><input id="order-search" type="search" class="form-control" placeholder="Kode, pelanggan, atau nomor kendaraan"><button id="order-search-clear" class="btn btn-outline-secondary" type="button" aria-label="Hapus pencarian" title="Hapus pencarian"><i class="bi bi-x-lg"></i></button></div>
                </div>
                <form method="POST" class="d-flex align-items-end gap-2 order-filter-form">
                    <div>
                        <label for="jenis_filter" class="form-label small text-muted mb-1">Jenis kendaraan</label>
                        <select class="form-select" id="jenis_filter" name="jenis_filter">
                            <option value="all" <?php echo (!isset($_POST['jenis_filter']) || $_POST['jenis_filter'] === 'all') ? 'selected' : ''; ?>>Semua jenis</option>
                            <?php foreach ($vehicle_types as $vehicle_type) { ?>
                                <option value="<?php echo htmlspecialchars($vehicle_type, ENT_QUOTES, 'UTF-8') ?>" <?php echo (($_POST['jenis_filter'] ?? '') === $vehicle_type) ? 'selected' : ''; ?>><?php echo htmlspecialchars($vehicle_type, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-primary" name="filter" value="filter"><i class="bi bi-funnel me-1"></i>Filter</button>
                </form>
            <div style="min-width: 180px;">
                <label for="order-status-filter" class="form-label small text-muted mb-1">Status pembayaran</label>
                <select id="order-status-filter" class="form-select">
                    <option value="">Semua status</option>
                    <option value="Belum Dibayar">Belum dibayar</option>
                    <option value="Dibayar">Dibayar</option>
                </select>
            </div>
            <div>
                <label for="order-date-from" class="form-label small text-muted mb-1">Dari tanggal</label>
                <input id="order-date-from" type="date" class="form-control">
            </div>
            <div>
                <label for="order-date-to" class="form-label small text-muted mb-1">Sampai tanggal</label>
                <input id="order-date-to" type="date" class="form-control">
            </div>
            <button id="order-filter-clear" class="btn btn-outline-secondary" type="button">Reset filter</button>
            </div>

            <div class="row">
                <?php
                // Logika Query SQL (TIDAK DIUBAH SAMA SEKALI)
                if (isset($_POST['filter']) && isset($_POST['jenis_filter']) && $_POST['jenis_filter'] === 'all') {
                    // Filter untuk SEMUA kios
                    $query_string = "SELECT *,tb_order.jenis_Kendaraan as jenis_K,tb_order.ukuran_Kendaraan as ukuran_K,
                                             COALESCE(SUM((tb_tarif.bill_PT + tb_tarif.bill_Karyawan) * tb_list_order.jumlah), 0) as harganya from tb_order
                                             LEFT JOIN user ON user.id = tb_order.kasir
                                             LEFT JOIN tb_list_order ON tb_list_order.kode_order = tb_order.id_order
                                             LEFT JOIN tb_tarif ON tb_tarif.id = tb_list_order.tarif
                                             LEFT JOIN tb_bayar ON tb_bayar.id_bayar = tb_list_order.kode_order AND tb_bayar.status_pembayaran = 'Lunas'
                                             GROUP BY tb_order.id_order ORDER BY tb_order.waktu_order DESC
                                             LIMIT 250";
                } else if (isset($_POST['filter']) && isset($_POST['jenis_filter'])) {
                    // Filter untuk kios spesifik
                    $jenis_filter = mysqli_real_escape_string($conn, $_POST['jenis_filter']);
                    $query_string = "SELECT *,tb_order.jenis_Kendaraan as jenis_K,tb_order.ukuran_Kendaraan as ukuran_K,
                                             COALESCE(SUM((tb_tarif.bill_PT + tb_tarif.bill_Karyawan) * tb_list_order.jumlah), 0) as harganya from tb_order
                                             LEFT JOIN user ON user.id = tb_order.kasir
                                             LEFT JOIN tb_list_order ON tb_list_order.kode_order = tb_order.id_order
                                             LEFT JOIN tb_tarif ON tb_tarif.id = tb_list_order.tarif
                                             LEFT JOIN tb_bayar ON tb_bayar.id_bayar = tb_list_order.kode_order AND tb_bayar.status_pembayaran = 'Lunas'
                                             WHERE tb_order.jenis_Kendaraan = '$jenis_filter'
                                             GROUP BY tb_order.id_order ORDER BY tb_order.waktu_order DESC
                                             LIMIT 250";
                } else {
                    // Query default (tampilkan semua data tanpa filter)
                    $query_string = "SELECT *,tb_order.jenis_Kendaraan as jenis_K,tb_order.ukuran_Kendaraan as ukuran_K,
                                             COALESCE(SUM((tb_tarif.bill_PT + tb_tarif.bill_Karyawan) * tb_list_order.jumlah), 0) as harganya from tb_order
                                             LEFT JOIN user ON user.id = tb_order.kasir
                                             LEFT JOIN tb_list_order ON tb_list_order.kode_order = tb_order.id_order
                                             LEFT JOIN tb_tarif ON tb_tarif.id = tb_list_order.tarif
                                             LEFT JOIN tb_bayar ON tb_bayar.id_bayar = tb_list_order.kode_order AND tb_bayar.status_pembayaran = 'Lunas'
                                             GROUP BY tb_order.id_order ORDER BY tb_order.waktu_order DESC
                                             LIMIT 250";
                }

                // Eksekusi Query
                $query = mysqli_query($conn, $query_string);
                if (!$query) {
                    error_log('Order list query failed: ' . mysqli_error($conn));
                    http_response_code(500);
                    die('Daftar order tidak dapat dimuat saat ini. Coba lagi nanti.');
                }

                $result = [];
                while ($record = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
                    $result[] = $record;
                }
                $_SESSION['new_order_code'] = date('ymdHis') . strtoupper(bin2hex(random_bytes(4)));
                ?>
                <?php
                include "inc/modal/modal_order.php"
                ?>
                <?php
                if (empty($result)) {
                    $hasOrderFilters = (isset($_POST['filter']) && ($_POST['jenis_filter'] ?? 'all') !== 'all');
                    if ($hasOrderFilters) {
                        echo '<div class="border rounded p-4 text-center bg-light"><div class="fs-2 text-muted mb-2"><i class="bi bi-search"></i></div><h6 class="fw-bold">Order tidak ditemukan</h6><p class="text-muted mb-3">Belum ada transaksi untuk jenis kendaraan yang dipilih.</p><form method="post"><input type="hidden" name="jenis_filter" value="all"><button class="btn btn-outline-primary" type="submit" name="filter" value="filter">Tampilkan semua order</button></form></div>';
                    } else {
                        echo '<div class="border rounded p-4 text-center bg-light"><div class="fs-2 text-muted mb-2"><i class="bi bi-car-front"></i></div><h6 class="fw-bold">Belum ada order</h6><p class="text-muted mb-3">Mulai transaksi dengan membuat order pertama.</p><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ModalTambah"><i class="bi bi-plus-lg me-1"></i>Buat order</button></div>';
                    }
                } else {
                ?>
                    <div class="table-responsive">
                        <table class="table table-hover caption-top align-middle w-100 order-list-table"
                            id="table_order">
                            <caption class="visually-hidden">Daftar Transaksi Order</caption>
                            <thead>
                                <tr>
                                    <th scope="col" data-priority="2">Kode Order</th>
                                    <th scope="col" data-priority="1">Pelanggan</th>
                                    <th scope="col" data-priority="1">Kendaraan</th>
                                    <th scope="col" class="text-end" data-priority="2">Total</th>
                                    <th scope="col" class="text-center" data-priority="2">Pembayaran</th>
                                    <th scope="col" data-priority="4">Waktu</th>
                                    <th scope="col" class="text-center" data-priority="1">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($result as $row) {
                                    $total_bayar_akhir = $row['harganya'] - $row['diskon'];
                                    $is_paid = !empty($row['id_bayar']);
                                    ?>
                                    <tr>
                                        <td class="fw-bold text-primary"><?php echo $row['id_order'] ?></td>
                                        <td><?php echo htmlspecialchars((string) $row['pelanggan'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><strong><?php echo htmlspecialchars((string) $row['no_Kendaraan'], ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?php echo htmlspecialchars((string) ($row['jenis_K'] . ' · ' . $row['ukuran_K']), ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td class="text-end fw-bold text-success">
                                            <?php echo number_format($total_bayar_akhir, 0, ',', '.') ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $is_paid ? "<span class='badge bg-success'><i class='bi bi-check-circle-fill me-1'></i> Dibayar</span>" : "<span class='badge bg-danger'><i class='bi bi-x-circle-fill me-1'></i> Belum Dibayar</span>"; ?>
                                        </td>
                                        <td data-order="<?php echo htmlspecialchars((string) $row['waktu_order'], ENT_QUOTES, 'UTF-8') ?>"><?php echo date('d-M-Y H:i', strtotime($row['waktu_order'])) ?></td>
                                        
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center">

                                                <?php
                                                if ($_SESSION["level_kantin"] == 1) {

                                                ?>
                                                    <a class="btn btn-info btn-sm me-2"
                                                        href="./?x=orderitem&kode_order=<?php echo urlencode($row['id_order']) . "&no_Kendaraan=" . urlencode($row['no_Kendaraan']) . "&pelanggan=" . urlencode($row['pelanggan']) . "&catatan=" . urlencode($row['catatan']) . "&jenis_Kendaraan=" . urlencode($row['jenis_K']) . "&ukuran_Kendaraan=" . urlencode($row['ukuran_K']); ?>&diskon=<?php echo (empty($row['diskon'])) ? 0 : urlencode($row['diskon']); ?>"><i
                                                            class="bi bi-eye-fill"></i></a>
                                                    <button class="btn btn-warning btn-sm me-2" data-bs-toggle="modal"
                                                        data-bs-target="#ModalEdit<?php echo $row['id_order'] ?>"> <i
                                                            class="bi bi-pencil-fill"></i></button>
                                                    <button class="btn btn-danger btn-sm me-2" data-bs-toggle="modal"
                                                        data-bs-target="#ModalDelete<?php echo $row['id_order'] ?>"> <i
                                                            class="bi bi-trash-fill"></i></button>
                                                <?php
                                                } else {
                                                ?>
                                                    <a class="btn btn-info btn-sm me-2"
                                                        href="./?x=orderitem&kode_order=<?php echo urlencode($row['id_order']) . "&no_Kendaraan=" . urlencode($row['no_Kendaraan']) . "&pelanggan=" . urlencode($row['pelanggan']) . "&catatan=" . urlencode($row['catatan']) . "&jenis_Kendaraan=" . urlencode($row['jenis_K']) . "&ukuran_Kendaraan=" . urlencode($row['ukuran_K']); ?>&diskon=<?php echo (empty($row['diskon'])) ? 0 : urlencode($row['diskon']); ?>"><i
                                                            class="bi bi-eye-fill"></i></a>
                                                    <button
                                                        class="<?php echo (!empty($row['id_bayar'])) ? "btn btn-secondary btn-sm me-2 disabled" : "btn btn-warning btn-sm me-2 "; ?> "
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#ModalEdit<?php echo $row['id_order'] ?>"> <i
                                                            class="bi bi-pencil-fill"></i></button>
                                                    <button
                                                        class="<?php echo (!empty($row['id_bayar'])) ? "btn btn-secondary btn-sm me-2 disabled" : "btn btn-danger btn-sm me-2"; ?> "
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#ModalDelete<?php echo $row['id_order'] ?>"> <i
                                                            class="bi bi-trash-fill"></i></button>
                                                <?php
                                                }
                                                ?>
                                                <!-- <button class="btn btn-info btn-sm me-2" data-bs-toggle="modal" data-bs-target="#ModalView<?php echo $row['id_order'] ?>"> <i class="bi bi-eye-fill"></i></button> -->

                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        'use strict'

        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        const forms = document.querySelectorAll('.needs-validation')

        // Loop over them and prevent submission
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }

                form.classList.add('was-validated')
            }, false)
        })
    })()
</script>
<script>
    // Pastikan DataTables sudah dimuat
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof DataTable !== 'undefined') {
            let table = new DataTable('#table_order', {
                autoWidth: false,
                responsive: true,
                scrollX: false,
                columnDefs: [{
                    targets: -1,
                    responsivePriority: 1
                }],
                order: [[5, 'desc']],
                pageLength: 25,
                language: {
                    // Opsional: ganti ke URL DataTables bahasa Indonesia jika tersedia
                    // url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' 
                }
            });
            const searchInput = document.getElementById('order-search');
            const clearButton = document.getElementById('order-search-clear');
            const statusFilter = document.getElementById('order-status-filter');
            const dateFrom = document.getElementById('order-date-from');
            const dateTo = document.getElementById('order-date-to');
            const resetFilters = document.getElementById('order-filter-clear');
            const statusColumn = 4;
            const dateColumn = 5;
            if (searchInput && clearButton) {
                const searchableColumns = [0, 1, 2];
                searchInput.addEventListener('input', () => {
                    searchableColumns.forEach(index => table.column(index).search(searchInput.value));
                    table.draw();
                });
                clearButton.addEventListener('click', () => {
                    searchInput.value = '';
                    searchableColumns.forEach(index => table.column(index).search(''));
                    table.draw();
                    searchInput.focus();
                });
            }
            if (statusFilter && dateFrom && dateTo && resetFilters) {
                const filterStorageKey = 'carwash.order.filters';
                let savedFilters = {};
                try { savedFilters = JSON.parse(localStorage.getItem(filterStorageKey) || '{}'); } catch (_) {}
                statusFilter.value = savedFilters.paymentStatus || '';
                dateFrom.value = savedFilters.dateFrom || '';
                dateTo.value = savedFilters.dateTo || '';
                const applyFilters = () => {
                    table.column(statusColumn).search(statusFilter.value);
                    const from = dateFrom.value;
                    const to = dateTo.value;
                    table.column(dateColumn).search('', false, false);
                    table.draw();
                    table.rows({ search: 'applied' }).every(function() {
                        const row = this.node();
                        const dateKey = row.cells[dateColumn]?.dataset.order?.slice(0, 10) || '';
                        row.dataset.orderDate = dateKey;
                    });
                    table.draw();
                };
                const dateRangeSearch = (settings, data, dataIndex) => {
                    if (settings.nTable.id !== 'table_order') return true;
                    const row = table.row(dataIndex).node();
                    const dateKey = row?.dataset.orderDate || '';
                    return (!dateFrom.value || dateKey >= dateFrom.value) && (!dateTo.value || dateKey <= dateTo.value);
                };
                DataTable.ext.search.push(dateRangeSearch);
                const saveFilters = () => localStorage.setItem(filterStorageKey, JSON.stringify({
                    paymentStatus: statusFilter.value,
                    dateFrom: dateFrom.value,
                    dateTo: dateTo.value
                }));
                statusFilter.addEventListener('change', applyFilters);
                dateFrom.addEventListener('change', applyFilters);
                dateTo.addEventListener('change', applyFilters);
                resetFilters.addEventListener('click', () => {
                    statusFilter.value = '';
                    dateFrom.value = '';
                    dateTo.value = '';
                    localStorage.removeItem(filterStorageKey);
                    applyFilters();
                });
                applyFilters();
            }
        }
    });
</script>
<style>
    #order-page .order-list-panel { overflow: hidden; border: 1px solid #e0e5e9; border-radius: 10px; background: #fff; box-shadow: 0 2px 8px rgba(20, 35, 50, .06); }
    #order-page .order-list-heading { min-height: 78px; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-bottom: 1px solid #e6e9ed; }
    #order-page .order-heading-icon { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 9px; background: #edf4ff; color: #285c9e; font-size: 1.15rem; }
    #order-page .order-list-body { padding: 18px 20px 12px; }
    #order-page .order-filters { gap: 10px 12px !important; }
    #order-page .order-search-control { flex: 1 1 260px; min-width: 220px; }
    #order-page .order-filter-form { flex: 0 1 auto; }
    #order-page .order-filters > div:not(.order-search-control) { min-width: 150px !important; }
    #order-page .order-list-table thead th { padding: 12px 10px; background: #f6f8fa; color: #57616d; font-size: .73rem; text-transform: uppercase; border-bottom: 1px solid #e2e6ea; white-space: nowrap; }
    #order-page .order-list-table tbody td { padding: 12px 10px; border-color: #edf0f2; vertical-align: middle; }
    #order-page .order-list-table tbody tr:hover { background: #f8fafc; }
    #order-page .order-list-table .badge { border-radius: 999px; font-weight: 500; }
    @media (max-width: 767.98px) {
        #order-page { padding-right: .5rem; padding-left: .5rem; }
        #order-page .order-list-heading { align-items: stretch; flex-direction: column; padding: 12px; }
        #order-page .order-list-heading > .d-flex { align-items: flex-start !important; gap: 10px !important; }
        #order-page .order-heading-icon { flex: 0 0 38px; width: 38px; height: 38px; }
        #order-page .order-list-heading h1 { font-size: 1.05rem; }
        #order-page .order-list-heading > .btn { width: 100%; min-height: 44px; }
        #order-page .order-list-body { padding: 12px; }
        #order-page .order-filters > *, #order-page .order-filter-form > div { flex: 1 1 100%; min-width: 0 !important; width: 100%; }
        #order-page .order-filter-form { width: 100%; flex-wrap: wrap; }
        #order-page .order-filter-form button { flex: 1 1 100%; min-height: 42px; }
        #order-page .order-filters .form-control, #order-page .order-filters .form-select { min-height: 42px; }
        #order-page .order-list-body > .row { margin-right: 0; margin-left: 0; }
        #order-page .order-list-table { min-width: 680px; }
        #order-page .dataTables_wrapper { max-width: 100%; overflow-x: hidden; }
    }
    /* Styling Kustom Minimal */
    .card-body-scrollable {
        /* Dihapus karena digantikan oleh .table-responsive */
        padding: 15px;
    }

    .card {
        /* Menghapus CSS kustom lama yang bertabrakan dengan Bootstrap */
        width: 100%;
        margin: 0;
    }

    /* Memastikan tombol aksi berjarak */
    .d-flex.justify-content-center>* {
        margin-right: 5px;
    }
</style>
