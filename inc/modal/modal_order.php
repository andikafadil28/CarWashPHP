<!-- Modal tambah order -->
<?php
$newOrderTariffs = [];
$newOrderTariffQuery = mysqli_query($conn, "SELECT id, nama_tarif, jenis_Kendaraan, ukuran_Kendaraan, bill_PT + bill_Karyawan AS harga FROM tb_tarif WHERE status = 1 ORDER BY nama_tarif, jenis_Kendaraan, ukuran_Kendaraan");
if ($newOrderTariffQuery) {
    while ($tariff = mysqli_fetch_assoc($newOrderTariffQuery)) $newOrderTariffs[] = $tariff;
}
?>
<div class="modal fade" id="ModalTambah" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header align-items-start">
                <div class="d-flex align-items-center gap-3"><span class="new-order-icon"><i class="bi bi-car-front"></i><i class="bi bi-plus-lg"></i></span><div><h1 class="modal-title fs-5 fw-bold" id="staticBackdropLabel">Buat Transaksi Cuci Kendaraan</h1><p class="small text-muted mb-0 mt-1">Formulir pendaftaran antrian cuci baru · Otomatis terdaftar di antrian</p></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body new-order-body">
                <form class="needs-validation" novalidate action="validate/validate_input_order.php" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="noKendaraanBaru">No. Kendaraan (Plat Nomor)</label>
                            <div class="new-order-field position-relative"><div class="input-group new-order-input">
                                <span class="input-group-text"><i class="bi bi-car-front"></i></span><input type="text" class="form-control" id="noKendaraanBaru" placeholder="Contoh: B 1029 VMO" name="no_Kendaraan" autocomplete="off" maxlength="50" required><span class="input-group-text required-chip">Wajib</span>
                                <div id="customerSuggestions" class="list-group position-absolute start-0 end-0 shadow-sm" style="z-index: 10; top: calc(100% + 2px); display: none;"></div>
                            </div><div class="invalid-feedback">Nomor kendaraan wajib diisi.</div></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="floatingpelanggan">Nama Pelanggan</label>
                            <div class="new-order-field"><div class="input-group new-order-input"><span class="input-group-text"><i class="bi bi-person"></i></span><input type="text" class="form-control" id="floatingpelanggan" placeholder="Contoh: Pelanggan atau Umum" name="pelanggan" maxlength="50" required></div><div class="invalid-feedback">Nama pelanggan wajib diisi.</div></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="floatingkodeorder">Kode Order</label>
                            <div class="input-group new-order-input"><input type="text" class="form-control bg-light" id="floatingkodeorder" name="kode_order" value="<?php echo htmlspecialchars((string) ($_SESSION['new_order_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly><span class="input-group-text auto-chip">Otomatis</span></div>
                        </div>
                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold" for="jenisKendaraanBaru">Jenis Kendaraan</label>
                            <div class="new-order-field"><div class="input-group new-order-input"><span class="input-group-text"><i class="bi bi-bicycle"></i></span><select class="form-select" name="jenis_Kendaraan" id="jenisKendaraanBaru" required><option selected value="">Pilih Jenis Kendaraan</option><option value="Mobil">Mobil</option><option value="Motor">Motor</option></select></div><div class="invalid-feedback">Pilih jenis kendaraan.</div></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold" for="ukuranKendaraanBaru">Ukuran Kendaraan</label>
                            <div class="new-order-field"><div class="input-group new-order-input"><span class="input-group-text"><i class="bi bi-aspect-ratio"></i></span><select class="form-select" name="ukuran_Kendaraan" id="ukuranKendaraanBaru" required><option selected value="">Pilih Ukuran Kendaraan</option><option value="Besar">Besar</option><option value="Sedang">Sedang</option><option value="Kecil">Kecil</option></select></div><div class="invalid-feedback">Pilih ukuran kendaraan.</div></div>
                        </div>
                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="layananUtamaBaru">Layanan Utama <span class="text-muted fw-normal">(Opsional)</span></label>
                            <div class="input-group new-order-input"><span class="input-group-text"><i class="bi bi-tag"></i></span><select class="form-select" id="layananUtamaBaru" name="layanan_utama" disabled><option value="">Pilih jenis dan ukuran kendaraan dahulu</option><?php foreach ($newOrderTariffs as $tariff): ?><option value="<?php echo (int) $tariff['id'] ?>" data-vehicle-type="<?php echo htmlspecialchars((string) $tariff['jenis_Kendaraan'], ENT_QUOTES, 'UTF-8') ?>" data-vehicle-size="<?php echo htmlspecialchars((string) $tariff['ukuran_Kendaraan'], ENT_QUOTES, 'UTF-8') ?>"><?php echo htmlspecialchars((string) $tariff['nama_tarif'], ENT_QUOTES, 'UTF-8') ?> · Rp <?php echo number_format((float) $tariff['harga'], 0, ',', '.') ?></option><?php endforeach; ?></select></div>
                        </div>
                    </div>
                    <div class="row g-3 mt-0"><div class="col-12"><label class="form-label fw-semibold" for="catatanOrderBaru">Catatan <span class="text-muted fw-normal">(Opsional)</span></label><textarea class="form-control" id="catatanOrderBaru" rows="2" maxlength="250" placeholder="Contoh: prioritaskan bagian kaca dan spion, semir ban, cuci mesin..." name="catatan"></textarea></div></div>
                    <div class="modal-footer px-0 pb-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success px-4" name="input_order_proses"><i class="bi bi-plus-lg me-1"></i>Buat Order Baru</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<style>
    #ModalTambah .modal-dialog { max-width: 1120px; }
    #ModalTambah .modal-header { padding: 18px 24px; }
    #ModalTambah .new-order-body { padding: 22px 24px; }
    #ModalTambah .new-order-icon { position: relative; width: 52px; height: 52px; display: grid; place-items: center; border-radius: 9px; background: #e2f6ed; color: #25865c; font-size: 1.45rem; }
    #ModalTambah .new-order-icon .bi-plus-lg { position: absolute; right: 3px; top: 2px; padding: 1px; background: #e2f6ed; font-size: .8rem; }
    #ModalTambah .new-order-input { min-height: 48px; }
    #ModalTambah .new-order-input > .form-control, #ModalTambah .new-order-input > .form-select, #ModalTambah .new-order-input > .input-group-text { min-height: 48px; border-color: #cfd6de; }
    #ModalTambah .new-order-field:has(.form-control:invalid) > .invalid-feedback, #ModalTambah .new-order-field:has(.form-select:invalid) > .invalid-feedback { display: none; }
    #ModalTambah form.was-validated .new-order-field:has(.form-control:invalid) > .invalid-feedback, #ModalTambah form.was-validated .new-order-field:has(.form-select:invalid) > .invalid-feedback { display: block; }
    #ModalTambah .new-order-input > .input-group-text { background: #fff; color: #657181; }
    #ModalTambah .required-chip { background: #f1f4f7; color: #485361; font-size: .75rem; }
    #ModalTambah .auto-chip { border-radius: 0 7px 7px 0; background: #e1f7ea; color: #246b43; font-size: .75rem; }
    #ModalTambah .modal-footer { margin-top: 18px; border-top: 0; }
    @media (max-width: 767.98px) { #ModalTambah .modal-header, #ModalTambah .new-order-body { padding: 16px; } #ModalTambah .modal-footer button { flex: 1; } }
</style>
<script>
    (() => {
        const orderModal = document.getElementById('ModalTambah');
        const vehicleInput = document.getElementById('noKendaraanBaru');
        const customerInput = document.getElementById('floatingpelanggan');
        const suggestions = document.getElementById('customerSuggestions');
        const vehicleType = document.getElementById('jenisKendaraanBaru');
        const vehicleSize = document.getElementById('ukuranKendaraanBaru');
        const mainService = document.getElementById('layananUtamaBaru');
        if (!orderModal || !vehicleInput || !customerInput || !suggestions) return;

        let searchTimer;
        const filterMainServices = () => {
            const type = vehicleType.value;
            const size = vehicleSize.value;
            const previousValue = mainService.value;
            mainService.disabled = !type || !size;
            mainService.querySelectorAll('option[data-vehicle-type]').forEach(option => {
                const matches = option.dataset.vehicleType === type && option.dataset.vehicleSize === size;
                option.hidden = !matches;
                option.disabled = !matches;
            });
            if (previousValue && mainService.selectedOptions[0]?.disabled) mainService.value = '';
            mainService.options[0].textContent = type && size ? 'Pilih layanan utama (opsional)' : 'Pilih jenis dan ukuran kendaraan dahulu';
        };
        vehicleType.addEventListener('change', filterMainServices);
        vehicleSize.addEventListener('change', filterMainServices);
        vehicleInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const query = vehicleInput.value.trim();
            if (query.length < 2) {
                suggestions.replaceChildren();
                suggestions.style.display = 'none';
                return;
            }
            searchTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`validate/lookup_customer.php?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
                    if (!response.ok) return;
                    const records = await response.json();
                    suggestions.replaceChildren();
                    records.forEach(record => {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.className = 'list-group-item list-group-item-action text-start';
                        option.textContent = `${record.no_kendaraan} · ${record.nama} · ${record.jenis_kendaraan}/${record.ukuran_kendaraan}`;
                        option.addEventListener('click', () => {
                            vehicleInput.value = record.no_kendaraan;
                            customerInput.value = record.nama;
                            document.getElementById('jenisKendaraanBaru').value = record.jenis_kendaraan;
                            document.getElementById('ukuranKendaraanBaru').value = record.ukuran_kendaraan;
                            filterMainServices();
                            suggestions.style.display = 'none';
                        });
                        suggestions.append(option);
                    });
                    suggestions.style.display = records.length ? 'block' : 'none';
                } catch (error) {
                    suggestions.style.display = 'none';
                }
            }, 180);
        });

        orderModal.addEventListener('shown.bs.modal', () => vehicleInput.focus());
        orderModal.addEventListener('hidden.bs.modal', () => { suggestions.style.display = 'none'; });
        orderModal.addEventListener('hidden.bs.modal', () => {
            orderModal.querySelector('form').reset();
            filterMainServices();
        });
        filterMainServices();
    })();
</script>
<?php
if (empty($result)) {
    echo "<div class='alert alert-warning'>Data tidak ditemukan</div>";
} else {
    foreach ($result as $row) {
?>
        <!-- Modal edit -->
        <div class="modal fade" id="ModalEdit<?php echo $row['id_order'] ?>" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Edit Order</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_edit_order.php" method="post">
                            <?= csrf_field() ?>
                            <div class="row mt-3">
                                <div class="col-lg-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingkodeorder" placeholder="" name="kode_order" value="<?php echo $row['id_order'] ?>" readonly>
                                        <label for="floatingkodeorder">Kode Order</label>
                                        <div class="invalid-feedback">
                                            Masukan Kode Order
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingNoKendaraan" placeholder="no kendaraan" name="no_Kendaraan" value="<?php echo $row['no_Kendaraan'] ?>" required>
                                        <label for="floatingNoKendaraan">No Kendaraan</label>
                                        <div class="invalid-feedback">
                                            Nomor Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingpelanggan" placeholder="nama pelanggan" name="pelanggan" value="<?php echo $row['pelanggan'] ?>" required>
                                        <label for="floatingpelanggan">Pelanggan</label>
                                        <div class="invalid-feedback">
                                            Nama Pelanggan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-floating">
                                        <select class="form-select" aria-label="Default select example" name="ukuran_Kendaraan" required>
                                            <option value="Besar" <?php echo ($row['ukuran_K'] == 'Besar') ? 'selected' : ''; ?>>Besar</option>
                                            <option value="Sedang" <?php echo ($row['ukuran_K'] == 'Sedang') ? 'selected' : ''; ?>>Sedang</option>
                                            <option value="Kecil" <?php echo ($row['ukuran_K'] == 'Kecil') ? 'selected' : ''; ?>>Kecil</option>
                                        </select>
                                        <label for="floatingUkuran">Kategori Ukuran</label>
                                        <div class="invalid-feedback">
                                            Ukuran Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-lg-6">
                                    <div class="form-floating">
                                        <select class="form-select" aria-label="Default select example" name="jenis_Kendaraan" required>
                                            <option value="Mobil" <?php echo ($row['jenis_K'] == 'Mobil') ? 'selected' : ''; ?>>Mobil</option>
                                            <option value="Motor" <?php echo ($row['jenis_K'] == 'Motor') ? 'selected' : ''; ?>>Motor</option>
                                        </select>
                                        <label for="floatingJenis">Kategori Kendaraan</label>
                                        <div class="invalid-feedback">
                                            Jenis Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="catatan" placeholder="Masukan Catatan Jika Ada" name="catatan" value="<?php echo $row['catatan'] ?>">
                                        <label for="catatan">Catatan</label>
                                    </div>
                                </div>
                            </div>


                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary" name="input_order_edit">Update Order</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal delete -->
        <div class="modal fade" id="ModalDelete<?php echo $row['id_order'] ?>" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Delete</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_delete_order.php" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_order" value="<?php echo $row['id_order'] ?>">

                            <div class="col-lg-12">

                                <h5>Apakah anda yakin ingin menghapus order atas nama <b><?php echo $row['pelanggan'] ?> dengan kode order <?php echo $row['id_order'] ?> ?</b></h5>


                            </div>


                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-danger" name="input_order_delete">Hapus Data</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
        <!-- End Modal delete -->
<?php
    }
}
?>
