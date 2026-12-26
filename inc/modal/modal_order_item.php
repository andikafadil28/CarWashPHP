<!-- Modal tambah item -->
<div class="modal fade" id="tambahItem" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addServicesTitle" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
            <div class="modal-content">
                  <div class="modal-header align-items-start">
                        <div>
                              <h1 class="modal-title fs-5 fw-bold" id="addServicesTitle"><i class="bi bi-pencil-square me-2"></i>Tambah Layanan</h1>
                              <p class="text-muted small mb-0 mt-1">Order #<?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string) $no_Kendaraan, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                  </div>
                  <form class="needs-validation" novalidate action="validate/validate_order_item.php" method="post">
                        <input type="hidden" name="input_order_item_proses" value="1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="kode_order" value="<?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="no_Kendaraan" value="<?php echo htmlspecialchars((string) $no_Kendaraan, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="pelanggan" value="<?php echo htmlspecialchars((string) $customer, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="catatan" value="<?php echo htmlspecialchars((string) $catatan, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="jenis_Kendaraan" value="<?php echo htmlspecialchars((string) $jenis_Kendaraan, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="ukuran_Kendaraan" value="<?php echo htmlspecialchars((string) $ukuran_Kendaraan, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="modal-body pt-3">
                              <div class="order-service-grid-head" aria-hidden="true"><span>Layanan</span><span>Harga</span><span>Jumlah</span><span>Total</span><span>Aksi</span></div>
                              <div id="order-item-rows" class="order-service-rows">
                                    <div class="order-service-row">
                                          <div class="service-picker">
                                                <label class="visually-hidden" for="order-service-0">Pilih layanan</label>
                                                <select class="form-select" id="order-service-0" name="items[0][menu]" required>
                                                      <option value="">Pilih layanan...</option>
                                                      <?php foreach ($menu_options as $value) { ?>
                                                            <option value="<?php echo (int) $value['id'] ?>" data-price="<?php echo (float) $value['harga'] ?>"><?php echo htmlspecialchars($value['nama'], ENT_QUOTES, 'UTF-8') ?></option>
                                                      <?php } ?>
                                                </select>
                                          </div>
                                          <div class="service-price"><span class="service-mobile-label">Harga satuan</span><span class="service-unit-value">Rp 0</span></div>
                                          <div class="service-quantity"><span class="service-mobile-label">Jumlah</span><div class="input-group input-group-sm">
                                                <button type="button" class="btn btn-outline-secondary quantity-step" data-step="-1" aria-label="Kurangi jumlah">−</button>
                                                <input type="number" class="form-control text-center service-quantity-input" name="items[0][jumlah]" min="1" max="10000" step="1" value="1" aria-label="Jumlah layanan" required>
                                                <button type="button" class="btn btn-outline-secondary quantity-step" data-step="1" aria-label="Tambah jumlah">+</button>
                                          </div></div>
                                          <div class="service-line-total"><span class="service-mobile-label">Total</span><strong>Rp 0</strong></div>
                                          <button type="button" class="btn btn-sm btn-outline-danger remove-order-item" aria-label="Hapus baris layanan" title="Hapus baris" disabled><i class="bi bi-trash3"></i></button>
                                    </div>
                              </div>
                              <button type="button" class="btn btn-sm btn-outline-success mt-3" id="add-order-item"><i class="bi bi-plus-lg me-1"></i>Tambah baris layanan</button>
                              <div class="mt-4">
                                    <label for="catatan_order" class="form-label">Catatan (opsional)</label>
                                    <textarea class="form-control" id="catatan_order" name="catatan_order" rows="2" maxlength="255" placeholder="Contoh: bersihkan bagian velg lebih teliti"></textarea>
                              </div>
                        </div>
                        <div class="modal-footer order-service-footer justify-content-between">
                              <div><div class="small text-muted">Estimasi total layanan <span id="order-items-count">(0 item)</span></div><strong id="order-items-preview" class="fs-5 text-success">Rp 0</strong></div>
                              <div class="d-flex gap-2"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success px-4">Simpan Layanan</button></div>
                        </div>
                  </form>
            </div>
      </div>
</div>
<style>
      #tambahItem .modal-dialog { max-width: 1120px; }
      #tambahItem .order-service-grid-head,
      #tambahItem .order-service-row { display: grid; grid-template-columns: minmax(220px, 2.7fr) minmax(90px, 1fr) minmax(145px, 1.5fr) minmax(105px, 1.1fr) 42px; gap: 14px; align-items: center; }
      #tambahItem .order-service-grid-head { padding: 0 12px 10px; color: #5c6470; font-size: .75rem; font-weight: 700; text-transform: uppercase; }
      #tambahItem .order-service-row { padding: 12px; border-top: 1px solid #e5e7eb; }
      #tambahItem .service-price, #tambahItem .service-line-total { white-space: nowrap; }
      #tambahItem .service-line-total strong { color: #202833; }
      #tambahItem .service-mobile-label { display: none; }
      #tambahItem .order-service-footer { position: sticky; bottom: 0; z-index: 2; background: #f8f9fa; border-top: 1px solid #dee2e6; }
      @media (max-width: 767.98px) {
            #tambahItem .order-service-grid-head { display: none; }
            #tambahItem .order-service-row { grid-template-columns: minmax(0, 1fr) 42px; grid-template-areas: "service remove" "price price" "quantity total"; gap: 10px; padding: 12px 0; }
            #tambahItem .service-picker { grid-area: service; }
            #tambahItem .service-price { grid-area: price; display: flex; justify-content: space-between; color: #5c6470; font-size: .875rem; }
            #tambahItem .service-quantity { grid-area: quantity; }
            #tambahItem .service-line-total { grid-area: total; text-align: right; }
            #tambahItem .service-mobile-label { display: block; color: #6c757d; font-size: .75rem; margin-bottom: 4px; }
            #tambahItem .order-service-footer { align-items: stretch; }
            #tambahItem .order-service-footer > div:last-child { width: 100%; }
            #tambahItem .order-service-footer button { flex: 1; }
      }
</style>
<template id="order-item-row-template">
      <div class="order-service-row">
            <div class="service-picker"><label class="visually-hidden">Pilih layanan</label><select class="form-select" required><option value="">Pilih layanan...</option><?php foreach ($menu_options as $value) { ?><option value="<?php echo (int) $value['id'] ?>" data-price="<?php echo (float) $value['harga'] ?>"><?php echo htmlspecialchars($value['nama'], ENT_QUOTES, 'UTF-8') ?></option><?php } ?></select></div>
            <div class="service-price"><span class="service-mobile-label">Harga satuan</span><span class="service-unit-value">Rp 0</span></div>
            <div class="service-quantity"><span class="service-mobile-label">Jumlah</span><div class="input-group input-group-sm"><button type="button" class="btn btn-outline-secondary quantity-step" data-step="-1" aria-label="Kurangi jumlah">−</button><input type="number" class="form-control text-center service-quantity-input" min="1" max="10000" step="1" value="1" aria-label="Jumlah layanan" required><button type="button" class="btn btn-outline-secondary quantity-step" data-step="1" aria-label="Tambah jumlah">+</button></div></div>
            <div class="service-line-total"><span class="service-mobile-label">Total</span><strong>Rp 0</strong></div>
            <button type="button" class="btn btn-sm btn-outline-danger remove-order-item" aria-label="Hapus baris layanan" title="Hapus baris"><i class="bi bi-trash3"></i></button>
      </div>
</template>
<script>
      (() => {
            const modal = document.getElementById('tambahItem');
            const rows = document.getElementById('order-item-rows');
            const template = document.getElementById('order-item-row-template');
            const preview = document.getElementById('order-items-preview');
            const countLabel = document.getElementById('order-items-count');
            const formatter = new Intl.NumberFormat('id-ID');
            let nextIndex = 1;

            function updatePreview() {
                  let total = 0;
                  let selectedCount = 0;
                  rows.querySelectorAll('.order-service-row').forEach(row => {
                        const select = row.querySelector('select');
                        const price = Number(select.selectedOptions[0]?.dataset.price || 0);
                        const quantityInput = row.querySelector('.service-quantity-input');
                        const quantity = Math.max(1, Number(quantityInput.value || 1));
                        const lineTotal = price * quantity;
                        row.querySelector('.service-unit-value').textContent = `Rp ${formatter.format(price)}`;
                        row.querySelector('.service-line-total strong').textContent = `Rp ${formatter.format(lineTotal)}`;
                        if (select.value) {
                              selectedCount++;
                              total += lineTotal;
                        }
                  });
                  preview.textContent = `Rp ${formatter.format(total)}`;
                  countLabel.textContent = `(${selectedCount} ${selectedCount === 1 ? 'item' : 'item'})`;
            }

            function syncDuplicateOptions() {
                  const selects = Array.from(rows.querySelectorAll('select'));
                  const selectedValues = selects.map(select => select.value).filter(Boolean);
                  selects.forEach(select => {
                        Array.from(select.options).forEach(option => {
                              option.disabled = option.value !== '' && option.value !== select.value && selectedValues.includes(option.value);
                        });
                  });
            }

            function updateRemoveButtons() {
                  rows.querySelectorAll('.remove-order-item').forEach(button => button.disabled = rows.children.length === 1);
            }

            document.getElementById('add-order-item').addEventListener('click', () => {
                  const row = template.content.firstElementChild.cloneNode(true);
                  const select = row.querySelector('select');
                  const quantity = row.querySelector('.service-quantity-input');
                  select.id = `order-service-${nextIndex}`;
                  row.querySelector('label').htmlFor = select.id;
                  select.name = `items[${nextIndex}][menu]`;
                  quantity.name = `items[${nextIndex}][jumlah]`;
                  nextIndex++;
                  rows.appendChild(row);
                  updateRemoveButtons();
                  updatePreview();
                  syncDuplicateOptions();
                  select.focus();
            });

            rows.addEventListener('input', updatePreview);
            rows.addEventListener('change', () => { syncDuplicateOptions(); updatePreview(); });
            rows.addEventListener('click', event => {
                  const stepButton = event.target.closest('.quantity-step');
                  if (stepButton) {
                        const input = stepButton.closest('.input-group').querySelector('input');
                        const step = Number(stepButton.dataset.step);
                        input.value = String(Math.min(10000, Math.max(1, Number(input.value || 1) + step)));
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                  }
                  if (event.target.closest('.remove-order-item')) {
                        event.target.closest('.order-service-row').remove();
                        updateRemoveButtons();
                        syncDuplicateOptions();
                        updatePreview();
                  }
            });

            modal.addEventListener('hidden.bs.modal', () => {
                  while (rows.children.length > 1) rows.lastElementChild.remove();
                  const firstRow = rows.querySelector('.order-service-row');
                  firstRow.querySelector('select').value = '';
                  firstRow.querySelector('.service-quantity-input').value = '1';
                  modal.querySelector('textarea[name="catatan_order"]').value = '';
                  nextIndex = 1;
                  updateRemoveButtons();
                  syncDuplicateOptions();
                  updatePreview();
            });
      })();
</script>
<!-- Modal tambah addon -->
<div class="modal fade" id="tambahAddon" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
      aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-fullscreen-md-down">
            <div class="modal-content">
                  <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Tambah Layanan Tambahan</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_order_item.php"
                              method="post">
                              <input type="hidden" name="input_addon_proses" value="1">
                              <?= csrf_field() ?>
                              <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                              <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                              <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                              <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                              <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                              <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                              <div class="row mt-3">
                                    <div class="col-lg-6">
                                          <div class="form-floating mb-3">
                                                <select class="form-select select2" name="menu" id="menu-pilihan-addon"
                                                      data-placeholder="Pilih Layanan" style="width:100%">
                                                      <option value=""></option>
                                                      <?php
                                                      foreach ($menu_options as $value) {
                                                      ?>
                                                            <option value="<?php echo $value['id'] ?>">
                                                                  <?php echo $value['nama'] ?>
                                                            </option>
                                                      <?php
                                                      }
                                                      ?>
                                                </select>

                                          </div>
                                    </div>
                              </div>

                              <div class="row mb-3">
                                    <div class="col-lg-4">
                                          <div class="form-floating">
                                                <input type="number" class="form-control" id="floatingJumlahAddon"
                                                      placeholder="Masukan Jumlah" name="jumlah" required>
                                                <label for="floatingJumlahAddon">Jumlah Layanan</label>
                                                <div class="invalid-feedback">
                                                      Jumlah tidak boleh kosong
                                                </div>
                                          </div>
                                    </div>
                              </div>

                              <script>
                                    (function($) {
                                          $(function() {
                                                function initAddonSelect($modal) {
                                                      var $sel = $modal.find('#menu-pilihan-addon');
                                                      if ($sel.length && !$sel.hasClass('select2-initialized')) {
                                                            $sel.select2({
                                                                  placeholder: $sel.data('placeholder') || 'Pilih Layanan',
                                                                  allowClear: true,
                                                                  width: '100%',
                                                                  dropdownParent: $modal.find('.modal-content')
                                                            });
                                                            $sel.addClass('select2-initialized');
                                                      }
                                                }

                                                $('#tambahAddon').on('shown.bs.modal', function() {
                                                      initAddonSelect($(this));
                                                });

                                                initAddonSelect($('#tambahAddon'));
                                          });
                                    })(jQuery);
                              </script>
                              <div class="row mb-3">
                                    <div class="col">
                                          <div class="form-floating">
                                                <input type="text" class="form-control" id="catatan_order_addon"
                                                      placeholder="Masukan Keterangan" name="catatan_order">
                                                <label for="catatan_order_addon">Catatan</label>
                                          </div>
                                    </div>
                              </div>

                              <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                          data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary"
                                          name="input_addon_proses">Simpan</button>
                              </div>
                        </form>
                  </div>
            </div>
      </div>
</div>
<!-- Modal bayar -->

<?php
if (empty($result)) {
      echo "<div class='alert alert-warning'>Data tidak ditemukan</div>";
} else {
      foreach ($result as $row) {
?>
            <!-- Modal edit -->
            <div class="modal fade" id="ModalEdit<?php echo $row['id_list_order'] ?>" tabindex="-1"
                  aria-labelledby="staticBackdropLabel" aria-hidden="true">
                  <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                        <div class="modal-content">
                              <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="staticBackdropLabel">Edit Item</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                    <form class="needs-validation" novalidate action="validate/validate_edit_order_item.php"
                                          method="post">
                                          <?= csrf_field() ?>
                                          <input type="hidden" name="id_list_order" value="<?php echo $row['id_list_order'] ?>">
                                          <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                          <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                          <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                          <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                          <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                          <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                          <div class="row mt-3">
                                                <div class="col-lg-6">
                                                      <div class="form-floating mb-3">
                                                            <select class="form-select" name="menu" id="">
                                                                  <option selected hidden value="">Pilih Layanan</option>
                                                                  <?php
                                                                  foreach ($menu_options as $value) {
                                                                        if ($row['menu'] == $value['id']) {
                                                                              echo "<option selected value='" . $value['id'] . "'>" . $value['nama'] . "</option>";
                                                                        } else {
                                                                              echo "<option value='" . $value['id'] . "'>" . $value['nama'] . "</option>";
                                                                        }
                                                                  ?>
                                                                  <?php
                                                                  }
                                                                  ?>
                                                            </select>
                                                            <label for="menu">Menu Makanan/Minuman</label>
                                                            <div class="invalid-feedback">
                                                                  Pilih Layanan
                                                            </div>
                                                      </div>
                                                </div>
                                                <div class="col-lg-4">
                                                      <div class="form-floating">
                                                            <input type="number" class="form-control" id="floatingJumlahEdit"
                                                                  placeholder="Masukan Jumlah" name="jumlah"
                                                                  value="<?php echo $row['jumlah'] ?>" required>
                                                            <label for="floatingJumlahEdit">Jumlah Porsi</label>
                                                            <div class="invalid-feedback">
                                                                  Jumlah tidak boleh kosong
                                                            </div>
                                                      </div>
                                                </div>
                                          </div>
                                          <div class="row mb-3">
                                                <div class="col">
                                                      <div class="form-floating">
                                                            <input type="text" class="form-control" id="catatan_order"
                                                                  placeholder="Masukan Keterangan" name="catatan_order"
                                                                  value="<?php echo $row['catatan_order'] ?>">
                                                            <label for="catatan_order_edit">Catatan</label>
                                                      </div>
                                                </div>

                                          </div>
                                          <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                      data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-primary" name="edit_order_item">Simpan</button>
                                          </div>
                                    </form>
                              </div>
                        </div>
                  </div>
            </div>



            <!-- Modal delete -->
            <?php if (!$order_is_paid): ?>
            <div class="modal fade" id="ModalDelete<?php echo $row['id_list_order'] ?>" tabindex="-1"
                  aria-labelledby="staticBackdropLabel" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                              <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="staticBackdropLabel">Hapus Item</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                    <p>Apakah Anda yakin ingin menghapus item ini?</p>
                                    <form action="validate/validate_delete_order_item.php" method="post">
                                          <?= csrf_field() ?>
                                          <input type="hidden" name="id_list_order" value="<?php echo $row['id_list_order'] ?>">
                                          <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                          <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                          <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                          <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                          <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                          <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                          <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                      data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-danger" name="delete_order_item">Hapus</button>
                                          </div>
                                    </form>
                              </div>
                        </div>
                  </div>
            </div>




<?php endif; ?>
<?php
      }
      ?>
      <?php if (!$order_is_paid): ?>
      <!-- Modal bayar -->
      <div class="modal fade" id="bayar" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
                  <div class="modal-content">
                        <div class="modal-header align-items-start">
                              <div><h1 class="modal-title fs-4 fw-bold" id="staticBackdropLabel"><i class="bi bi-wallet2 me-2"></i>Pembayaran Layanan Cuci</h1><p class="text-muted mb-0 mt-1">Order #<?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?> · <?php echo htmlspecialchars((string) $no_Kendaraan, ENT_QUOTES, 'UTF-8') ?></p></div>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body payment-modal-body">
                              <div class="table-responsive payment-items-wrap">
                                    <table class="table align-middle mb-0 payment-items-table">
                                          <thead>
                                                <tr>
                                                      <th scope="col">Layanan</th>
                                                      <th scope="col" class="text-end">Harga</th>
                                                      <th scope="col">Qty</th>
                                                      <th scope="col" class="text-end">Total</th>
                                                </tr>
                                          </thead>
                                          <tbody>
                                                <?php

                                                foreach ($result as $row) {
                                                ?>
                                                      <tr>
                                                            <td><strong><?php echo htmlspecialchars((string) $row['nama'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                            <td class="text-end text-nowrap">
                                                                  <?php
                                                                  if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                                        echo number_format(($row['harga'] + $row['pajak']), 0, ',', '.');
                                                                  } else {
                                                                        echo number_format($row['harga_jual'], 0, ',', '.');
                                                                  }
                                                                  ?>
                                                            </td>
                                                            <td><?php echo (int) $row['jumlah'] ?></td>
                                                            <td class="text-end text-nowrap fw-semibold">
                                                                  <?php
                                                                  if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                                        echo number_format($row['harganyanon'], 0, ',', '.');
                                                                  } else {
                                                                        echo number_format($row['harganya'], 0, ',', '.');
                                                                  }
                                                                  ?>
                                                            </td>
                                                      </tr>
                                                <?php
                                                }
                                                ?>
                                          </tbody>
                                    </table>
                              </div>
                              <?php
                              $total2 = 0;
                              foreach ($result as $row) $total2 += (float) $row['harganya_toko'];
                              ?>
                              <div class="payment-totals">
                                    <div class="payment-totals-inner">
                                          <div class="payment-total-line"><span>Subtotal</span><strong>Rp <?php echo number_format($total, 0, ',', '.') ?></strong></div>
                                          <div class="payment-total-line"><span>Diskon</span><strong>- Rp <?php echo number_format($diskon_nominal, 0, ',', '.') ?></strong></div>
                                          <?php if ($ppn > 0): ?><div class="payment-total-line"><span>PPN (<?= htmlspecialchars((string) $taxSetting['rate'], ENT_QUOTES, 'UTF-8') ?>%)</span><strong>Rp <?= number_format($ppn, 0, ',', '.') ?></strong></div><?php endif; ?>
                                          <div class="payment-grand-total"><span>Grand Total</span><strong>Rp <?php echo number_format($grand_total, 0, ',', '.') ?></strong></div>
                                    </div>
                              </div>
                              <form class="needs-validation" novalidate action="validate/validate_bayar.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                    <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                    <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                    <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                    <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                    <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                    <input type="hidden" name="total_bayar" value="<?php echo $total ?>">
                                    <input type="hidden" name="grand_total" value="<?php echo $grand_total ?>">
                                    <input type="hidden" name="diskon" value="<?php echo $diskon_nominal ?>">
                                    <input type="hidden" name="harga_toko" value="<?php echo $total2 ?>">
                                    <input type="hidden" name="ppn" value="<?php echo $ppn ?>">
                                    <div class="row g-3 mt-2 align-items-stretch payment-inputs">
                                          <div class="col-12 col-md-4">
                                                <label for="metodePembayaran" class="form-label fw-semibold"><i class="bi bi-cash-coin me-1"></i>Metode Pembayaran</label>
                                                <select class="form-select form-select-lg" id="metodePembayaran" name="metode_pembayaran" required>
                                                      <option value="Tunai">Tunai (Cash)</option>
                                                      <option value="Transfer">Transfer</option>
                                                      <option value="QRIS">QRIS</option>
                                                      <option value="Kartu">Kartu</option>
                                                </select>
                                          </div>
                                          <div class="col-12 col-md-5">
                                                <label for="paymentAmountReceived" class="form-label fw-semibold">Uang Diterima (Rp)</label>
                                                <div class="input-group input-group-lg"><span class="input-group-text">Rp</span><input type="number" class="form-control" id="paymentAmountReceived" min="<?php echo $grand_total ?>" step="1" value="<?php echo $grand_total ?>" name="bayar" required></div>
                                                <div class="invalid-feedback">Nominal harus sama atau lebih besar dari total tagihan.</div>
                                                <div class="d-flex flex-wrap gap-2 mt-2 payment-quick-amounts">
                                                      <button type="button" class="btn btn-sm btn-outline-secondary payment-amount" data-amount="exact">Uang Pas</button>
                                                      <button type="button" class="btn btn-sm btn-outline-secondary payment-amount" data-amount="20000">Rp 20.000</button>
                                                      <button type="button" class="btn btn-sm btn-outline-secondary payment-amount" data-amount="50000">Rp 50.000</button>
                                                      <button type="button" class="btn btn-sm btn-outline-secondary payment-amount" data-amount="100000">Rp 100.000</button>
                                                </div>
                                          </div>
                                          <div class="col-12 col-md-3">
                                                <div class="payment-change-box">
                                                      <div class="small">Kembalian</div>
                                                      <strong class="fs-5" id="payment-change-preview">Rp 0</strong>
                                                </div>
                                          </div>
                                    </div>
                                    <div class="modal-footer payment-modal-footer">
                                          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                          <button type="submit" class="btn btn-success px-4" name="proses_bayar"><i class="bi bi-check2-circle me-1"></i>Konfirmasi Bayar · Rp <?php echo number_format($grand_total, 0, ',', '.') ?></button>
                                    </div>
                              </form>
                        </div>
                  </div>
            </div>
      </div>
      <style>
            #bayar .modal-dialog { max-width: 1050px; }
            #bayar .payment-modal-body { padding: 20px 24px; }
            #bayar .payment-items-wrap { border: 1px solid #dfe4e8; border-radius: 8px; }
            #bayar .payment-items-table th { padding: 12px 14px; background: #f7f8fa; color: #5e6874; font-size: .76rem; text-transform: uppercase; white-space: nowrap; }
            #bayar .payment-items-table td { padding: 12px 14px; }
            #bayar .payment-totals { padding: 12px 14px; border-top: 1px solid #e1e5e9; background: #fbfcfd; }
            #bayar .payment-totals-inner { width: min(100%, 440px); margin-left: auto; }
            #bayar .payment-total-line, #bayar .payment-grand-total { display: flex; justify-content: space-between; gap: 16px; padding: 5px 0; }
            #bayar .payment-grand-total { margin-top: 5px; padding-top: 10px; border-top: 1px solid #dfe4e8; font-size: 1.15rem; font-weight: 700; }
            #bayar .payment-inputs { margin-top: 18px !important; }
            #bayar .payment-change-box { height: 100%; min-height: 98px; display: flex; flex-direction: column; justify-content: center; padding: 14px 18px; border: 1px solid #b8e2c7; border-radius: 8px; background: #effaf3; color: #245b37; }
            #bayar .payment-change-box strong { font-size: 1.4rem; }
            #bayar .payment-modal-footer { margin: 20px -24px -20px; padding: 14px 24px; border-top: 1px solid #e1e5e9; background: #f8f9fa; }
            @media (max-width: 767.98px) { #bayar .payment-modal-body { padding: 14px; } #bayar .payment-items-table th, #bayar .payment-items-table td { padding: 10px 8px; font-size: .85rem; } #bayar .payment-modal-footer { margin: 18px -14px -14px; padding: 12px 14px; } #bayar .payment-modal-footer button { flex: 1; } #bayar .payment-quick-amounts button { flex: 1 1 auto; } }
      </style>
      <script>
            (() => {
                  const input = document.getElementById('paymentAmountReceived');
                  const preview = document.getElementById('payment-change-preview');
                  const total = <?php echo json_encode((float) $grand_total) ?>;
                  if (!input || !preview) return;
                  const rupiah = new Intl.NumberFormat('id-ID');
                  const updateChange = () => preview.textContent = `Rp ${rupiah.format(Math.max(0, Number(input.value || 0) - total))}`;
                  input.addEventListener('input', updateChange);
                  document.querySelectorAll('#bayar .payment-amount').forEach(button => {
                        button.addEventListener('click', () => {
                              const amount = button.dataset.amount === 'exact' ? total : Math.max(total, Number(button.dataset.amount));
                              input.value = String(amount);
                              input.dispatchEvent(new Event('input', { bubbles: true }));
                        });
                  });
                  updateChange();
                  input.closest('.modal').addEventListener('shown.bs.modal', () => input.select());
            })();
      </script>
<?php endif; ?>

<?php
}
?>
