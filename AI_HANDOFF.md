# CarwashPHP — Panduan Serah-Terima untuk AI

Dokumen ini merangkum aplikasi berdasarkan kode dan skema yang ada di repository. Gunakan sebagai orientasi awal, lalu verifikasi lagi file terkait sebelum mengubah perilaku: beberapa halaman lama masih ada, tetapi tidak semuanya terhubung ke navigasi atau router aktif.

## Ringkasan aplikasi

CarwashPHP adalah aplikasi operasional carwash berbasis PHP procedural, MySQL/MariaDB, dan `mysqli`. Aplikasi menyediakan login pegawai, pencatatan order pencucian kendaraan, daftar layanan/tarif, pembayaran, struk, pengaturan pembagian pendapatan dan PPN, serta laporan pendapatan.

UI utama menggunakan Bootstrap, tema SB Admin 2 yang disesuaikan, DataTables, Select2, Chart.js, dan Bootstrap Icons. Export Excel menggunakan PhpSpreadsheet.

## Menjalankan aplikasi lokal

Repository ini disiapkan untuk lingkungan lokal seperti Laragon:

1. Arahkan Apache document root ke folder repository dan pastikan `mod_rewrite` aktif.
2. Buat database MySQL bernama `carwashapp`.
3. Untuk database baru, impor [`Database/install/001_schema.sql`](Database/install/001_schema.sql).
4. Sesuaikan koneksi database di [`Database/connect.php`](Database/connect.php). Saat ini konfigurasi masih ditulis langsung di file: host `localhost`, user `root`, password kosong, database `carwashapp`.
5. Pasang dependency PHP dengan `composer install` bila dependency belum tersedia. `composer.json` mensyaratkan `phpoffice/phpspreadsheet`.
6. Buka aplikasi melalui URL lokal, misalnya `http://localhost/carwashapp/`.

Seed database membuat user `admin` dengan password awal `admin`. Ganti password tersebut segera setelah instalasi.

### Database lama vs instalasi baru

- SQL install adalah skema awal untuk database baru dan sudah mendefinisikan tabel pengaturan split/PPN serta kolom snapshot pembagian pada item order.
- [`Database/migrations/20261208_create_split_settings.sql`](Database/migrations/20261208_create_split_settings.sql) adalah migrasi untuk database lama. Migrasi ini menambah tabel pengaturan split/PPN dan kolom snapshot pada `tb_list_order`.
- Jangan menjalankan migrasi pada database yang kolom/tabelnya sudah ada tanpa memeriksa skema terlebih dahulu. `ALTER TABLE` di migrasi dapat gagal jika perubahan itu sudah pernah diterapkan.
- SQL install memakai collation `utf8mb4_0900_ai_ci`; bila server lokal bukan MySQL 8, cek dukungan collation tersebut sebelum impor.
- Beberapa halaman/laporan lama merujuk ke tabel `tb_kios`, tetapi tabel itu tidak ada di SQL install saat ini. Pastikan kebutuhan database dari modul lama sebelum mengaktifkan atau memperbaikinya.

## Routing dan halaman aktif

URL bersih ditangani oleh [`.htaccess`](.htaccess), yang meneruskan segmen URL sebagai parameter `x` ke [`index.php`](index.php). Halaman yang dirender setelah login memakai layout [`main.php`](main.php).

| URL / `x` | File | Fungsi |
|---|---|---|
| `/login` | `login.php` | Form login |
| `/home` | `home.php` | Ringkasan/dashboard |
| `/menu` | `menu.php` | Daftar layanan dan tarif kendaraan |
| `/order` | `order.php` | Daftar dan pembuatan order |
| `/orderitem?kode_order=...` | `order_item.php` | Detail order, item layanan, pembayaran, struk |
| `/laporan` | `laporan.php` | Laporan pendapatan detail dan export Excel |
| `/user` | `user.php` | Manajemen user, khusus admin |
| `/split` | `split.php` | Pengaturan pembagian pendapatan dan PPN, khusus admin |
| `/logout` | `validate/validate_logout.php` | Logout |
| `/kios` | `kios.php` | Dibatasi untuk admin di router, tetapi link navigasinya saat ini dikomentari |

Sidebar aktif di [`sidebar.php`](sidebar.php) menampilkan Home, Daftar Layanan, Order Cuci Baru, Pendapatan Detail, Manajemen User, dan Pembagian Pendapatan. Tautan halaman rekap/laporan lama saat ini dikomentari; router juga merespons 404 untuk `history`, `laporanrs`, `laporantoko`, dan sejumlah route rekap. Keberadaan file PHP atau export lama tidak berarti route tersebut aktif.

## Fitur dan alur operasional

### Login dan peran

- Login memverifikasi hash password dengan `password_verify()`, kemudian menyimpan `username_kantin`, `id_kantin`, dan `level_kantin` di session.
- Level `1` digunakan sebagai Admin. Router membatasi halaman User dan Split untuk admin; endpoint mutasi admin menggunakan guard `auth_require_admin()`.
- User yang sudah login diperlukan untuk endpoint transaksi. Helper otorisasi dan CSRF berada di [`inc/auth.php`](inc/auth.php).
- Pembatasan percobaan login yang terlihat di kode bersifat per-session, bukan pembatas bersama untuk banyak browser/server.

### Layanan dan tarif

Halaman [`menu.php`](menu.php) mengelola tarif berdasarkan nama/keterangan layanan, jenis kendaraan (Mobil/Motor), ukuran kendaraan, dan komponen harga PT serta karyawan. Tarif mempunyai status aktif/nonaktif; order hanya dapat mengambil tarif aktif.

Validasi server-side untuk operasi tarif berada di folder `validate/`, terutama `validate_menu.php`, `validate_menu_edit.php`, `validate_menu_delete.php`, dan `validate_menu_toggle_status.php`.

### Order, item, dan pembayaran

1. Di halaman Order, operator membuat order dengan nomor kendaraan, nama pelanggan, ukuran/jenis kendaraan, dan catatan.
2. Kode order dibuat di session dan dikonsumsi oleh [`validate/validate_input_order.php`](validate/validate_input_order.php) saat header order disimpan. Kode memiliki bagian waktu dan nilai acak.
3. Setelah order dibuat, aplikasi membuka halaman detail order. Operator memilih layanan aktif, jumlah, dan catatan item. Terdapat form item dan addon di `inc/modal/modal_order_item.php`.
4. Harga dan alokasi pendapatan disimpan sebagai snapshot pada baris order. Perubahan harga atau konfigurasi split selanjutnya tidak dimaksudkan mengubah transaksi lama.
5. Pembayaran memeriksa order/item, diskon, dan nominal yang dibayar di [`validate/validate_bayar.php`](validate/validate_bayar.php). Transaksi database dikunci dan dibungkus dalam transaction; pembayaran kurang atau order yang sudah dibayar ditolak.
6. Bila PPN aktif, perhitungan yang diterapkan adalah `subtotal - diskon + PPN`; PPN dihitung dari subtotal sebelum diskon. Uang yang diterima dan total bayar disimpan, lalu kembalian diinformasikan.
7. Halaman detail menyediakan cetak struk. Penambahan item dan pembayaran ditolak untuk order yang sudah dibayar. Catatan: jangan menganggap semua perubahan order pascapembayaran otomatis diblokir di server; misalnya endpoint edit header order saat ini hanya mewajibkan login dan tidak memeriksa status lunas.

Halaman order menggunakan DataTables Responsive. Kolom Aksi diberi prioritas responsif agar tombol aksinya tetap terlihat di baris utama pada layar sempit.

### Pembagian pendapatan dan pajak

Halaman [`split.php`](split.php) mengatur dua pihak aktif (saat ini skema transaksi mendukung dua pihak) dengan persentase yang harus berjumlah tepat 100%. Default skema pada SQL install adalah PT 70.59% dan Karyawan 29.41%.

- Aturan alokasi ada di [`inc/split.php`](inc/split.php).
- Versi konfigurasi disimpan di `tb_split_setting`; order baru menyimpan `versi_split` dan nominal alokasi pada item.
- Perubahan konfigurasi berlaku untuk order/item yang dibuat setelah perubahan, bukan snapshot transaksi lama.
- Pengaturan PPN disimpan di `tb_tax_setting`, dan default-nya nonaktif dengan tarif 11%.
- Endpoint penyimpanan split/PPN: `validate/validate_split_settings.php`.

### Laporan dan export

Halaman [`laporan.php`](laporan.php) memuat tab Ringkasan, Pendapatan Detail, Layanan Terlaris, Pembagian Pendapatan, Performa Kasir, Belum Dibayar, Diskon & PPN, dan Jenis Kendaraan. Semua tab memakai filter tanggal order dan jenis kendaraan yang sama.

- Pendapatan detail menampilkan status order, total, pembagian, diskon, dan PPN; tab ini mempertahankan export Excel melalui `excel_export/export_excel.php`.
- Layanan terlaris hanya menghitung order yang sudah dibayar. Pendapatan layanan adalah subtotal sebelum diskon dan PPN.
- Pembagian pendapatan memakai nominal `tb_bayar.nominal_pt` dan `tb_bayar.nominal_karyawan` yang tersimpan saat pembayaran; jangan menghitung ulang memakai persentase split terbaru.
- Order belum dibayar menampilkan estimasi nilai item dan umur order. Untuk data lama yang belum mempunyai snapshot `harga_satuan`, estimasi memakai tarif yang tersimpan saat ini.
- Subtotal pada rincian pembayaran dihitung dari total bayar + diskon - PPN. Total uang diterima mencakup kembalian.
- Filter rentang di halaman ini mengikuti `tb_order.waktu_order`. Form filter menggunakan POST karena aturan rewrite `.htaccess` saat ini tidak mempertahankan query string GET.

PhpSpreadsheet adalah dependency PHP yang dipakai untuk export.

Folder `excel_export/` juga menyimpan exporter untuk laporan/re kap lama. Sebelum menggunakannya, cek route, form pemanggil, tabel database yang dibutuhkan, dan query ekspornya; beberapa halaman tersebut tidak ada pada navigasi aktif.

## Struktur file penting

```text
index.php                    Router URL
main.php                     Layout halaman setelah login
head.php, footerJS.php       Asset CSS/JS
sidebar.php, navbar.php      Navigasi dan profil user
Database/connect.php         Koneksi MySQL
Database/install/            SQL skema untuk instalasi baru
Database/migrations/         Migrasi database existing
inc/auth.php                 Guard login/admin dan helper CSRF
inc/split.php                Perhitungan dan pembacaan alokasi
inc/modal/                   Form modal order dan item
validate/                    Endpoint perubahan data/transaksi
excel_export/                Endpoint export Excel
tests/                       Tes PHP sederhana
assets/, css/, js/, vendor/  Asset tampilan dan library
```

## Skema database inti

Skema lengkap yang menjadi acuan instalasi baru berada di `Database/install/001_schema.sql`.

| Tabel | Tujuan |
|---|---|
| `user` | Akun, hash password, status, dan level |
| `tb_tarif` | Layanan/tarif menurut jenis dan ukuran kendaraan; menyimpan bagian harga PT/karyawan |
| `tb_order` | Header transaksi, kasir, pelanggan, kendaraan, waktu, catatan |
| `tb_list_order` | Layanan dan jumlah per order; juga menyimpan snapshot harga, alokasi, versi split, dan status |
| `tb_bayar` | Pembayaran order, uang diterima, total, PPN, diskon, dan pembagian nominal |
| `tb_split_pihak` | Nama dan persentase pihak penerima pendapatan |
| `tb_split_setting` | Versi konfigurasi split |
| `tb_tax_setting` | Status aktif dan tarif PPN |

Relasi utama: `tb_order.kasir` → `user.id`; `tb_list_order.kode_order` → `tb_order.id_order`; `tb_list_order.tarif` → `tb_tarif.id`; `tb_bayar.kode_order_bayar` → `tb_order.id_order`.

## Security dan hal yang perlu diperhatikan

- Koneksi database saat ini hard-coded, bukan dibaca dari environment/config terpisah. Jangan menaruh credential produksi di repository; pindahkan ke konfigurasi lokal yang tidak dilacak sebelum deployment.
- Form mutasi memakai token CSRF melalui `csrf_field()` dan `csrf_require()`. Pertahankan perlindungan ini saat membuat form atau endpoint baru.
- Gunakan prepared statements untuk query yang menerima input. Jangan menganggap escaping HTML sebagai pengganti parameterisasi SQL.
- Validasi otorisasi harus ada di endpoint `validate/`, bukan hanya dengan menyembunyikan tombol/menu.
- Pastikan semua output input pengguna di-escape saat dirender HTML.
- Jangan mengubah data transaksi lama dengan membaca tarif/split saat ini bila nilai snapshot historis tersedia.
- Belum ada petunjuk deployment produksi lengkap, konfigurasi HTTPS, backup/restore, atau konfigurasi environment di repository; semuanya perlu ditentukan sebelum deployment.

## Test dan pemeriksaan

Tes PHP sederhana yang tersedia:

```powershell
php tests\split_test.php
php tests\verify_admin_hash.php
```

Pemeriksaan sintaks file PHP:

```powershell
php -l order.php
```

Belum terlihat konfigurasi test runner atau suite integrasi database di root repository. Tes yang menyentuh database perlu koneksi lokal dan skema terpasang.

## Konteks perubahan terakhir dan petunjuk untuk AI berikutnya

- Perubahan terakhir yang diminta adalah memastikan tombol Aksi di tabel Order langsung tampak tanpa membuka baris detail. Konfigurasi `responsivePriority: 1` untuk kolom terakhir ada di `order.php`.
- Saat dokumen ini dibuat, worktree sudah memiliki banyak perubahan lokal yang belum di-commit (termasuk file yang diubah, dihapus, dan ditambahkan). Jalankan `git status --short` sebelum bekerja, jangan mengembalikan atau menimpa perubahan yang bukan bagian tugas.
- `README.md` saat ini masih README template SB Admin 2, bukan dokumentasi aplikasi. Dokumen serah-terima ini melengkapi konteks aplikasi, bukan mengganti README.
- Untuk tugas berikutnya, tentukan dahulu apakah fitur terkait aktif dari router/sidebar atau hanya file lama. Baca file halaman, endpoint validasi, dan skema database bersama-sama sebelum mengubah alur.
