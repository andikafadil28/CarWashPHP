<?php
include "Database/connect.php";
require_once "inc/split.php";
try {
    $parties = split_get_all($conn);
} catch (Throwable $e) {
    $parties = [];
}
$splitEnabled = split_is_enabled($conn);
$splitHistory = [];
try {
    $splitHistory = split_get_history($conn);
} catch (Throwable $e) {
    error_log('Split history unavailable: ' . $e->getMessage());
}
$total_percent = array_sum(array_column(array_filter($parties, static fn($p) => (int) $p['aktif'] === 1), 'persentase'));
try {
    $taxStmt = mysqli_query($conn, "SELECT enabled, rate FROM tb_tax_setting WHERE id = 1");
    $taxSetting = $taxStmt ? mysqli_fetch_assoc($taxStmt) : null;
} catch (Throwable $e) {
    $taxSetting = null;
    error_log('Tax settings unavailable: ' . $e->getMessage());
}
?>
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white"><h5 class="mb-0">Pengaturan Pembagian Pendapatan</h5></div>
        <div class="card-body">
            <div class="alert alert-info">Persentase berlaku saat layanan ditambahkan ke order. Snapshot transaksi lama tidak berubah. <?php echo $splitEnabled ? 'Total persentase wajib 100%.' : 'Pembagian sedang nonaktif; transaksi baru 100% untuk PT.' ?>
                <?php if ($splitHistory): ?><br><strong>Pengaturan aktif sejak:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($splitHistory[0]['mulai_berlaku'])), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
            </div>
            <?php if (!$parties): ?>
                <div class="alert alert-warning">Tabel pengaturan belum tersedia atau belum ada pihak aktif. Jalankan migration dan cek error koneksi/schema.</div>
            <?php else: ?>
                <form method="post" action="validate/validate_split_settings.php">
                    <?= csrf_field() ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 p-3 border rounded bg-light">
                        <div><strong>Gunakan pembagian pendapatan</strong><div class="small text-muted">Jika nonaktif, seluruh pendapatan transaksi baru dialokasikan ke PT.</div></div>
                        <div class="form-check form-switch fs-5 mb-0"><input class="form-check-input" type="checkbox" role="switch" id="split_enabled" name="split_enabled" value="1" <?php echo $splitEnabled ? 'checked' : '' ?>><label class="form-check-label fs-6" for="split_enabled"><?php echo $splitEnabled ? 'Aktif' : 'Nonaktif' ?></label></div>
                    </div>
                    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama pihak</th><th style="width:200px">Persentase</th></tr></thead><tbody>
                    <?php foreach ($parties as $party): if (!(int) ($party['aktif'] ?? 1)) continue; ?>
                        <tr>
                            <td><input class="form-control" name="nama[]" maxlength="100" required value="<?= htmlspecialchars($party['nama'], ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td><div class="input-group"><input class="form-control split-percent-input" type="number" name="persentase[]" min="0" max="100" step="0.01" required value="<?= htmlspecialchars((string) $party['persentase'], ENT_QUOTES, 'UTF-8') ?>" <?php echo $splitEnabled ? '' : 'readonly' ?>><span class="input-group-text">%</span></div><input type="hidden" name="id[]" value="<?= (int) $party['id'] ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <p class="fw-semibold">Total saat ini: <?= number_format((float) $total_percent, 2) ?>%</p>
                    <button class="btn btn-primary" type="submit" name="save_split" value="1">Simpan Pembagian</button>
                </form>
                <div class="text-muted small mt-3">Skema transaksi saat ini mendukung dua pihak. Mengganti nama aman; menambah pihak memerlukan migrasi pembayaran yang lebih luas.</div>
                <hr class="my-4">
                <h6 class="fw-bold">Riwayat Persentase</h6>
                <?php if (!$splitHistory): ?>
                    <div class="alert alert-warning mb-0">Riwayat belum tersedia. Jalankan migrasi riwayat pembagian untuk mencatat tanggal efektif.</div>
                <?php else: ?>
                    <div class="table-responsive"><table class="table table-sm table-striped align-middle mb-0">
                        <thead><tr><th>Versi</th><th>Pembagian</th><th>Berlaku sejak</th><th>Berlaku sampai</th></tr></thead>
                        <tbody><?php foreach ($splitHistory as $history): ?>
                            <tr>
                                <td><?php echo (int) $history['versi']; ?></td>
                                <td><?php echo htmlspecialchars((string) $history['pembagian'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($history['mulai_berlaku'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $history['berlaku_sampai'] ? htmlspecialchars(date('d/m/Y H:i', strtotime($history['berlaku_sampai'])), ENT_QUOTES, 'UTF-8') : 'Sekarang'; ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!$taxSetting): ?>
                <div class="alert alert-warning">Pengaturan PPN belum tersedia. Jalankan migration terbaru untuk membuat <code>tb_tax_setting</code>.</div>
            <?php else: ?>
                <hr class="my-4">
                <h6 class="fw-bold">Pengaturan PPN</h6>
                <form method="post" action="validate/validate_split_settings.php" class="row g-3 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="save_tax" value="1">
                    <div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="tax_enabled" <?= (int) $taxSetting['enabled'] ? 'checked' : '' ?>><label class="form-check-label" for="tax_enabled">Gunakan PPN</label></div></div>
                    <div class="col-auto"><label for="tax_rate" class="form-label">Tarif PPN</label><div class="input-group"><input class="form-control" type="number" id="tax_rate" name="tax_rate" min="0" max="100" step="0.01" value="<?= htmlspecialchars((string) $taxSetting['rate'], ENT_QUOTES, 'UTF-8') ?>"><span class="input-group-text">%</span></div></div>
                    <div class="col-auto"><button class="btn btn-primary" type="submit">Simpan PPN</button></div>
                </form>
                <div class="text-muted small mt-2">PPN dihitung dari subtotal sebelum diskon. Pembayaran lama tidak berubah.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    (() => {
        const toggle = document.getElementById('split_enabled');
        if (!toggle) return;
        const label = toggle.parentElement.querySelector('.form-check-label');
        toggle.addEventListener('change', () => {
            document.querySelectorAll('.split-percent-input').forEach(input => input.readOnly = !toggle.checked);
            label.textContent = toggle.checked ? 'Aktif' : 'Nonaktif';
        });
    })();
</script>
