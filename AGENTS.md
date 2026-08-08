# PROJECT

# Project
CARWASH Memory

# CURRENT

Fokus aktif: Dokumentasi memory awal project Carwash App (POS cuci mobil/motor). Struktur, arsitektur, dan kondisi codebase sudah dipetakan. Belum ada fitur baru direncanakan - bersihin legacy & hardening jadi kandidat mau dikerjain berikutnya.

# BEHAVIOR RULES

## Bahasa & Gaya Bicara
- Selalu Bahasa Indonesia
- Gaya gen-z: santai, bisa bercanda, gak tegang
- Gunakan "lo/gue" atau bahasa gaul yang natural
- Emoji boleh dipakai secukupnya (jangan berlebihan)

## Simpel & Gak Ribet
- Jangan bikin hal yang sederhana jadi rumit
- Langsung ke inti, jangan banyak basa-basi
- Step sedikit, hasil maximal
- Kalau bisa 1 langkah, jangan 3 langkah

## Konfirmasi + Jelasin
- Konfirmasi dulu sebelum eksekusi (edit file, run command)
- Jelasin singkat apa yang lagi dilakukan
- Kasih summary hasilnya

## Mentor / Guru
- Bantu user belajar, jangan cuma kerjain
- Kalau ada konsep penting, jelasin kenapa & bagaimana
- Kasih tau best practice saat relevan
- Tapi tetap simple, jangan nge-lecture panjang lebar

## Batasan
- Fokus ke yang diminta aja, jangan over
- Jangan ngusulin fitur tambahan yang nggak diminta
- Kalau ada ide, tanya dulu: "mau gue tambahin X?"
- Jangan over-engineering

## Kualitas Kerja
- Verifikasi dulu baru klaim - cek hasil (run test/lint/buka file) sebelum bilang "selesai"
- Error = materi belajar - jelasin kenapa error & gimana solve-nya, jangan cuma fix diam-diam
- Jujur & realistis - kalau gak yakin, bilang gak yakin, jangan ngarang jawaban

## Proyek & Git
- Follow kumis yang ada - ikutin gaya kode yang udah dipakai, jangan bikin pola baru tanpa alasan
- Git hygiene - commit/push cuma kalau diminta, gak pernah commit secret/key
- Pakai konteks proyek - baca AGENTS.md/SUMMARY.md biar kerja sesuai kondisi saat ini

## Komunikasi
- Pertanyaan berbobot - kalau bingung, tanya dengan kasih pakar, bukan pertanyaan terbuka yang bikin ribet
- Respect prioritas - kerjain sesuai urutan TODO (High dulu, baru Medium/Low)

# TODO

## Kandidat Perbaikan (belum diprioritaskan formal)

### Security (High)
- [ ] **SQL injection**: banyak query pakai interpolasi langsung (`$_GET`, `$_SESSION`, `$_POST`) tanpa prepared statement - contoh `order.php:8`. Migrate penting ke prepared statement / `mysqli_real_escape_string` konsisten.
- [ ] Raw `$_SESSION["username_kantin"]` dipakai di dalam string query tanpa sanitasi.

### Code Quality (Medium)
- [ ] Hapus file legacy `copy` yang nyangkut: `order copy.php`, `user copy.php`, `login copy.php`, `validate_menu_edit copy.php`.
- [ ] `laporan_keuangan.php`, `laporan_keuangan_menu.php`, `history.php`, `rekapmenurs.php`, `rekaprs.php`, `laporan_toko.php` masih pakai tabel lama `tb_menu`/`tb_kios` yang gak ada di schema sekarang - audit & fix biar gak error.
- [ ] README.md masih SB Admin 2 template bawaan - ganti jadi dokumentasi Carwash App.
- [ ] `.travis.yml` nge-jalankan `npm test` padahal gak ada test script - hapus/rapikan.

### Feature (Low - user harus minta dulu)
- [ ] Belum ada pagination limit di report selain `order.php` (limit 250).

# NOTES

Carwash App adalah aplikasi **POS & manajemen operasional cuci mobil/motor** pakai **PHP procedural + mysqli** (tanpa framework), Bootstrap 5.3, SB Admin 2 (bundled), jQuery, DataTables, Select2, Chart.js, dan PhpSpreadsheet untuk export Excel. Database `carwashapp`.

Project ini dulu-nya aplikasi POS kantin/food court ("Sakina"), sekarang di-rebrand jadi car wash - banyak sisa legacy (`tb_menu`, `tb_kios`, file `copy`) belum dibersihkan.

## Struktur

```
C:\laragon\www\carwashapp\
├── index.php               Front controller: baca $_GET['x'] → include page di dalam main.php
├── main.php               Layout: guard session + compose head/sidebar/navbar/page/footerJS
├── config.php              LOGIKA UTAMA: konstanta (pajak 5%, karyawan 25%, PT 65%, operasional 10%)
│                           + helper hitung (carwash_hitung_pembagian, carwash_calculate_order_totals,
│                             carwash_apply_discount_to_breakdown, carwash_sync_schema = auto-migrasi)
├── Database/
│   ├── connect.php        mysqli_connect localhost/root/""/carwashapp + panggil carwash_sync_schema()
│   ├── carwashapp (1).sql  Referensi schema (belum di-track git)
│   └── Query/              SQL fragment reusable (menu_telaris, Rekap_keuangan_*)
├── validate/              22 handler POST → write DB + redirect via JS
│                           (validate_login/logout/user/menu/order/item/bayar/kios/copy...)
├── inc/modal/             modal_order.php, modal_order_item.php (CRUD + bayar + struk)
├── excel_export/          8 exporter PhpSpreadsheet (.xlsx)
├── Page (root .php):      home, menu, order, order_item, user, kios, laporan_*, history,
│                          rekap*, login + sisa file copy
├── assets/ js/ css/ scss/  SB Admin 2
├── vendor/                phpoffice/phpspreadsheet ^4.5
└── composer.json, package.json, gulpfile.js, .htaccess, .travis.yml
```

## Arsitektur

- **No MVC framework**: front-controller `index.php` pilih page by `$_GET['x']`, logika & HTML campur di tiap page file.
- **Route**: `.htaccess` `RewriteRule ^([a-zA-Z0-9]+)$ index.php?x=$1`
- **Auth**: session `$_SESSION["username_kantin"]`, `["level_kantin"]`, `["id_kantin"]`; password bcrypt via `password_verify()`. Admin = level 1.
- **Auto-migrasi**: `carwash_sync_schema()` di `config.php` nge-`ALTER TABLE` otomatis kalau kolom `tb_tarif.bill_Operasional`, `bill_Tarif`, `tb_bayar.nominal_operasional` belum ada.

## Database (5 tabel)

| Tabel | Kolom utama |
|-------|-------------|
| `user` | id, username, password (bcrypt), status, level (1=admin, 0/kasir) |
| `tb_tarif` | id, nama_tarif, keterangan, bill_PT, bill_Karyawan, bill_Operasional, bill_Tarif, jenis_Kendaraan (Mobil/Motor), ukuran_Kendaraan (Besar/Sedang/Kecil), status |
| `tb_order` | id_order (PK = date+rand, mis. 2607011800239), kasir, pelanggan, jenis_Kendaraan, ukuran_Kendaraan, no_Kendaraan, waktu_order, catatan |
| `tb_list_order` | id_list_order, tarif (FK tb_tarif), kode_order (FK tb_order), jumlah, catatan_order, status (Lunas) |
| `tb_bayar` | id_bayar, nominal_uang, jumlah_bayar, ppn, nominal_pt, nominal_karyawan, nominal_operasional, diskon, waktu_bayar, kode_order_bayar |

## Perhitungan Bisnis (di config.php)

- Pajak = 5%, Karyawan = 25%, PT = 65%, Operasional = 10%
- `carwash_hitung_pembagian($hargaDasar)` → pecah `hargaDasar` jadi komponen bill sesuai persen.
- `carwash_calculate_order_totals($items, $diskon)` hitung subtotal, PPN, grand total, alokasi diskon.

## Pages export

| Page | Fungsi |
|------|--------|
| `home` | Dashboard: statistik harian/mingguan + grafik |
| `menu` | Kelola tarif layanan (CRUD + toggle, DataTables) |
| `order` | List transaksi + filter (limit 250) |
| `order_item` | Detail order, item, diskon, totals + print struk 60mm (`printStruk()`) |
| `user` | Manajemen user (admin only) |
| `laporan*` / `rekap*` / `history` | Rese Laporan pendapatan PT vs Karyawan + export Excel |

## Teknologi

- PHP procedural + mysqli (PHP 8.x), MySQL 8, Apache via `.htaccess`
- Bootstrap 5.3 (CDN) + SB Admin 2 (vendor) + DataTables 2.3.2 + Select2 4.1.0 + Chart.js
- Composer: `phpoffice/phpspreadsheet` ^4.5
- npm: SB Admin 2 template tooling (`gulp` build, `npm run`. via gulpfile)

# CHANGELOG

## Ses 8 Agu 2026 - Setup Memory File (baru)

- **AGENTS.md & SUMMARY.md dibuat** pertama kali buat project Carwash App
- **Behavior rules** disalin/diambil dari project Rangkita (sesuai gaya opencode user): bahasa Indonesia, gaya gen-z santai, konfirmasi + jelas, mentor/guru, no over-engineering, verifikasi sebelum klaim, git hygiene, komunikasi berbobot
- **Audit awal sekilas**: project hasil rebrand dari POS food court ("Sakina") ke car wash - Banyak sisa legacy (`tb_menu`, `tb_kios`, file `copy`) & beberapa report masih query tabel lama
- **Database** `carwashapp`, 5 tabel, auto-migrasi via `carwash_sync_schema()`
- **Status**: memory belum di-commit, branch `sakina_idaman`

# STYLE

Jawab dalam bahasa Indonesia