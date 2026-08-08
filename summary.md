# CURRENT

Fokus aktif: Dokumentasi memory awal project Carwash App (POS cuci mobil/motor). Struktur, arsitektur, dan kondisi codebase sudah dipetakan. Belum ada fitur baru direncanakan - bersihin legacy & hardening jadi kandidat mau dikerjain berikutnya.

# TODO

## Kandidat Perbaikan (belum diprioritaskan formal)

### Security (High)
- [ ] **SQL injection**: banyak query pakai interpolasi langsung (`$_GET`, `$_SESSION`, `$_POST`) tanpa prepared statement - contoh `order.php:8`. Migrate penting ke prepared statement / `mysqli_real_escape_string` konsisten.
- [ ] Raw `$_SESSION["username_kantin"]` dipakai di dalam string query tanpa sanitasi.

### Code Quality (Medium)
- [ ] Hapus file legacy `copy` yang nyangkut: `order copy.php`, `user copy.php`, `login copy.php`, `validate_menu_edit copy.php`.
- [ ] `laporan_keuangan.php`, `laporan_keuangan_menu.php`, `history.php`, `rekapmenurs.php`, `rekaprs.php`, `laporan_toko.php` masih pakai tabel lama `tb_menu`/`tb_kios` yang gak ada di schema - audit & fix biar gak error.
- [ ] README.md masih SB Admin 2 template bawaan - ganti jadi dokumentasi Carwash App.
- [ ] `.travis.yml` nge-jalankan `npm test` padahal gak ada test script - hapus/rapikan.

### Feature (Low - user minta dulu)
- [ ] Belum ada pagination limit di report selain `order.php` (limit 250).

# NOTES

Carwash App adalah aplikasi **POS & manajemen operasional cuci mobil/motor** pakai **PHP procedural + mysqli** (tanpa framework), Bootstrap 5.3, SB Admin 2, jQuery, DataTables, Select2, Chart.js, dan PhpSpreadsheet untuk export Excel. Database `carwashapp`.

## Struktur

```
C:\laragon\www\carwashapp\
├── index.php               Front controller: baca $_GET['x'] → include page di dalam main.php
├── main.php               Layout: guard session + compose head/sidebar/navbar/page/footerJS
├── config.php              LOGIKA UTAMA: konstanta pajak 5%, karyawan 25%, PT 65%, operasional 10%
│                           + helper: carwash_hitung_pembagian, carwash_calculate_order_totals,
│                             carwash_apply_discount_to_breakdown, carwash_sync_schema (auto-migrasi)
├── Database/
│   ├── connect.php        mysqli_connect localhost/root/""/carwashapp + panggil carwash_sync_schema()
│   ├── carwashapp (1).sql  Referensi schema (belum di-track git)
│   └── Query/              SQL fragment reusable (menu_telaris, Rekap_keuangan_*)
├── validate/              22 handler POST → write DB + redirect via JS
├── inc/modal/             modal_order.php, modal_order_item.php (CRUD + bayar + struk)
├── excel_export/          8 exporter PhpSpreadsheet (.xlsx)
├── Page (root .php):      home, menu, order, order_item, user, kios, laporan_*, history,
│                          rekap*, login + sisa file copy
├── assets/ js/ css/ scss/  SB Admin 2
├── vendor/                phpoffice/phpspreadsheet ^4.5
└── composer.json, package.json, gulpfile.js, .htaccess, .travis.yml
```

## Database (5 tabel)

| Tabel | Kolom utama |
|-------|-------------|
| `user` | id, username, password (bcrypt), status, level (1=admin, 0/kasir) |
| `tb_tarif` | id, nama_tarif, keterangan, bill_PT, bill_Karyawan, bill_Operasional, bill_Tarif, jenis_Kendaraan (Mobil/Motor), ukuran_Kendaraan (Besar/Sedang/Kecil), status |
| `tb_order` | id_order (PK = date+rand), kasir, pelanggan, jenis_Kendaraan, ukuran_Kendaraan, no_Kendaraan, waktu_order, catatan |
| `tb_list_order` | id_list_order, tarif (FK tb_tarif), kode_order (FK tb_order), jumlah, catatan_order, status (Lunas) |
| `tb_bayar` | id_bayar, nominal_uang, jumlah_bayar, ppn, nominal_pt, nominal_karyawan, nominal_operasional, diskon, waktu_bayar, kode_order_bayar |

## Perhitungan Bisnis (di config.php)

- Pajak = 5%, Karyawan = 25%, PT = 65%, Operasional = 10%
- `carwash_hitung_pembagian($hargaDasar)` → pecah `hargaDasar` jadi komponen bill sesuai persen.
- `carwash_calculate_order_totals($items, $diskon)` hitung subtotal, PPN, grand total, alokasi diskon.

## Teknologi

- PHP procedural + mysqli (PHP 8.x), MySQL 8, Apache via `.htaccess`
- Bootstrap 5.3 + SB Admin 2 + DataTables + Select2 + Chart.js
- Composer: `phpoffice/phpspreadsheet` ^4.5
- npm (SB Admin tooling): `npm start` = gulp watch
- `.travis.yml` jalankan `npm test` (gak ada test script - berpotensi error)

# CHANGELOG

## Ses 8 Agu 2026 - Setup Memory File

- **AGENTS.md & SUMMARY.md dibuat** pertama kali buat project Carwash App.
- **Behavior rules** disalin dari project Rangkita: bahasa Indonesia, gaya gen-z santai, konfirmasi + jelasin, mentor/guru, no over-engineering, verifikasi dulu, git hygiene, komunikasi berbobot.
- **Audit awal**: project hasil rebrand dari POS food court ("Sakina") ke car wash - masih banyak sisa legacy (`tb_menu`, `tb_kios`, file `copy`).
- **Status**: memory belum di-commit, branch `sakina_idaman`.

# STYLE

Jawab dalam bahasa Indonesia