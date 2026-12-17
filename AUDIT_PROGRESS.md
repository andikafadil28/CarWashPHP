# Audit & Progress Perbaikan CarwashPHP

Dokumen ini jadi pegangan progres perbaikan bertahap supaya gampang dilanjutkan dari sesi/AI mana pun.

## Konteks Singkat Aplikasi
- **Stack:** PHP native prosedural + MySQL (`mysqli`), template SB Admin 2 (Bootstrap 5).
- **Routing:** `.htaccess` -> `index.php?x=...` -> `main.php` -> `include $page`.
- **Role Session:** `$_SESSION['level_kantin']` (`1` = Admin, `2` = Kasir).
- **Guard & CSRF:** `inc/auth.php` (`auth_require_login()`, `auth_require_admin()`, `csrf_token()`, `csrf_field()`, `csrf_require()`).
  - `auth_require_login()` otomatis memanggil `csrf_require()` pada request `POST`.
  - `main.php` sudah me-load `inc/auth.php`, jadi semua halaman yang dirender via `main.php` bisa langsung memakai `<?= csrf_field() ?>`.

---

## Checklist Perbaikan (Urut Prioritas)

### Fitur baru: Pembagian pendapatan dinamis
- Skema lokal diverifikasi: `tb_tarif` menyimpan nominal dua pihak; `tb_list_order` hanya simpan tarif/qty/status; `tb_bayar` punya nominal dua kolom yang dipakai untuk histori.
- Implementasi kode siap dites: halaman admin atur nama dan persen tepat dua pihak (total wajib 100%), nominal split disnapshot per item baru/edit.
- Pembayaran sekarang menghitung ulang subtotal/split dari DB, bukan hidden input nominal; item lunas dikunci dari ubah/hapus/tambah.
- Migration `Database/migrations/20261208_create_split_settings.sql` membuat tabel pengaturan dan kolom snapshot. Wajib backup DB lalu jalankan via phpMyAdmin sebelum buka halaman.
- Batas scope: tepat dua pihak karena `tb_bayar` menyimpan dua kolom nominal; jumlah pihak lebih dari dua perlu rombak skema pembayaran.

- [x] **#1 Privilege Escalation (Authorization Guard)**
  - Dibuat `inc/auth.php`.
  - Endpoint admin di `validate/` (`validate_user`, `validate_edit`, `validate_delete`, `validate_menu*`, `validate_kios*`, `validate_menu_edit copy.php`) dikunci dengan `auth_require_admin()`.
  - Endpoint transaksi (`validate_input_order`, `validate_edit_order`, `validate_delete_order`, `validate_order_item`, `validate_edit_order_item`, `validate_delete_order_item`, `validate_bayar`) dikunci dengan `auth_require_login()`.
  - *Catatan sisa:* Pembatasan Kasir agar tidak bisa edit/hapus order/item yang sudah lunas baru ada di UI, belum dicek di server.

- [x] **#2 SQL Injection (Prepared Statements)**
  - Semua 19 file aktif di `validate/` + `validate_login.php` + `main.php` (query session user) sudah diubah ke `mysqli_prepare` + `mysqli_stmt_bind_param` dan validasi tipe ID/angka (`FILTER_VALIDATE_INT` / `(float)`).
  - *Catatan bonus:* `validate_login.php` cek `$hasil` sebelum `password_verify()`, `validate_delete.php` hapus baris `password_hash($password, ...)` yang undefined, `validate_menu.php` hapus dead code `INSERT INTO user` setelah `exit()`.
  - *Catatan sisa:* `order.php`, `order_item.php`, `laporan.php`, `excel_export/export_excel.php` masih pakai `real_escape_string` (aman dari SQLi dasar, tapi belum prepared statement). File legacy (`history.php`, `rekap*`, `* copy.php`) belum disentuh.

- [x] **#3 CSRF Protection**
  - Ditambahkan `csrf_token()`, `csrf_field()`, `csrf_require()` (pakai `random_bytes(32)` + `hash_equals()`) di `inc/auth.php`.
  - `csrf_require()` dipanggil otomatis lewat `auth_require_login()` dan langsung di `validate/validate_login.php`.
  - `<?= csrf_field() ?>` dipasang di seluruh form POST mutasi: `inc/modal/modal_order.php`, `inc/modal/modal_order_item.php`, `menu.php`, `user.php`, `kios.php`, dan `login.php`.

- [x] **#4 Password Hash Ditampilkan di Tabel User (`user.php`)**
  - Hilangkan kolom password dari tabel dan modal view.
  - Query halaman user dibatasi ke `id, username, level, status`; hash password tidak lagi diambil / dirender.
  - Username di output HTML di-escape dengan `htmlspecialchars()`.

- [x] **#5 Hardening Login (`login.php`, `validate_login.php`, `validate_logout.php`)**
  - Ditambahkan `session_regenerate_id(true)` saat login berhasil (anti session fixation).
  - Fix login fatal error: query tidak lagi memilih kolom `Kios` yang tidak ada di tabel `user`; sesi kios legacy dihapus karena hanya dipakai file `order copy.php`.
  - Ditambahkan rate-limit sederhana per session (maks 5 kali gagal per 15 menit -> HTTP 429).
  - Dihapus `htmlentities()` pada password di `validate_user.php` & `validate_edit.php` (dengan fallback verifikasi di `validate_login.php` supaya hash lama tetap valid).
  - Dihapus checkbox palsu "Ingat saya" di `login.php`.
  - Logout dipindah ke POST dengan CSRF token di `navbar.php`; `validate_logout.php` menolak GET, lalu clear `$_SESSION` + cookie dan redirect dinamis (tidak hardcode `/carwashApp/login`).

- [x] **#6 Bug Diskon Dobel (`order_item.php`, `inc/modal/modal_order_item.php`)**
  - Diskon dihitung satu kali sebagai nilai aktif: POST `diskon_nominal`, fallback ke diskon tersimpan di GET, lalu clamp antara 0 dan total.
  - Struk, ringkasan pembayaran, hidden field bayar, serta total bayar sekarang konsisten memakai diskon yang sama; hapus pengurangan diskon kedua.

- [x] **#7 DB Transaction di Pembayaran (`validate/validate_bayar.php`)**
  - `INSERT tb_bayar` + `UPDATE tb_list_order` dibungkus transaksi; commit hanya jika kedua query sukses dan item benar-benar ter-update.
  - Kegagalan / order tanpa item memicu rollback; error teknis dicatat ke PHP error log, pesan umum ditampilkan ke pengguna.

- [x] **#8 Kode Order Berpotensi Collision (`order.php`, `inc/modal/modal_order.php`, `validate/validate_input_order.php`)**
  - Kode dibuat di server untuk form order, memakai waktu hingga detik + 8 hex acak kriptografis; ID tidak lagi dipercaya dari POST.
  - *Catatan batasan:* Skema SQL tidak tersedia di repo, jadi belum bisa menambahkan unique constraint pada `tb_order.id_order`. Untuk perlindungan absolut terhadap race/collision, pasang UNIQUE index setelah cek tipe/duplikat di database.

- [x] **#9 Duplikasi Query (`order.php`)**
  - Gabungkan 3 query order menjadi satu query, filter kendaraan memakai klausa `WHERE` dinamis + prepared statement.
  - Output dan limit 250 baris tetap dipertahankan.

- [x] **#10 Cleanup File Sampah (`* copy.php` & `proses/proses_input_user.php`)**
  - Dihapus file tak terpakai/tidak direferensikan: `login copy.php`, `order copy.php`, `user copy.php`, `validate/validate_login copy.php`, `validate/validate_menu_edit copy.php`, `proses/proses_input_user.php`.
  - Pencarian referensi di file PHP tidak menemukan penggunaan file-file tersebut; file utama tetap dipertahankan.
  - *Koreksi catatan #5:* Password disimpan apa adanya di `validate_user.php`/`validate_edit.php`; fallback login tetap menerima hash lama dari input ter-`htmlentities()`.

- [x] **#11 Halaman & Query Legacy Kantin (`tb_menu`)**
  - Sesuai keputusan, halaman legacy dimatikan sementara (HTTP 404) karena masih pakai `tb_menu` dan skema migrasi `tb_tarif` belum tersedia: `history`, `laporanrs`, `laporantoko`, `rekapmenurs`, `rekaprs`, `rekapkeuangan`, `rekapkeuanganmenu`.
  - Endpoint export langsung terkait laporan legacy juga diblokir (HTTP 404); file dipertahankan untuk migrasi.
  - Route login/logout tetap tersedia; menu laporan Carwash `laporan` tetap aktif.

- [x] **#12 Pagination / Batas `LIMIT 250` di `order.php`**
  - Daftar order memakai pagination server-side 50 baris per halaman; total dihitung sesuai filter kendaraan, `page` divalidasi/dibatasi, query memakai prepared `LIMIT`/`OFFSET`.
  - Navigasi mempertahankan filter, nomor baris berkelanjutan, DataTables client-side pagination dimatikan agar tak bentrok dengan server-side pagination.
