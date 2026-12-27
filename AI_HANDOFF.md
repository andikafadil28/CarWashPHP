# CarwashApp — AI Handoff

Dokumen ini adalah orientasi singkat untuk AI/engineer yang melanjutkan repository. Baca kode yang sedang berlaku sebelum mengubah alur; file lama di repo tidak selalu terhubung ke router aktif.

## Tujuan dan Stack

CarwashApp adalah aplikasi operasional pencucian kendaraan: order, layanan/tarif, pembayaran, struk thermal, pelanggan/kendaraan, pembagian pendapatan, PPN, dan laporan.

- Backend: PHP procedural, `mysqli`, session login, MySQL 8.
- UI: Bootstrap, tema SB Admin 2 yang disesuaikan, Bootstrap Icons, DataTables/Select2 pada halaman tertentu.
- Export: PhpSpreadsheet.
- Local development: Laragon, document root di repository, Apache `mod_rewrite` aktif.
- `README.md` masih README template SB Admin 2; gunakan dokumen ini dan `docs/TODO_UI_UX_FITUR.md` untuk konteks aplikasi.

## Menjalankan Lokal

1. Buat/pilih database `carwashapp`.
2. Instalasi baru: impor `Database/install/001_schema.sql`.
3. Database lama: cek struktur aktual lalu jalankan migrasi yang belum diterapkan. Jangan menjalankan `ALTER TABLE` berulang tanpa inspeksi.
4. Koneksi ditulis langsung di `Database/connect.php` (saat ini localhost/root/password kosong).
5. Buka `/login` melalui Apache/Laragon.

Akun awal instalasi: `admin` / `admin`. Seed demo: `demo_kasir` / `demo123` setelah skema/migrasi tersedia. `Database/seed_dummy_data.sql` membuat sekitar 40 pelanggan/kendaraan, 120 order, 18 tarif demo dan beragam keadaan pembayaran; ID demo berada di rentang `991000000001` sampai `991000000120`. Seed dirancang aman dijalankan ulang dan tidak menghapus data asli.

## Routing Aktif

`.htaccess` meneruskan satu segmen path ke `index.php?x=...`. `main.php` adalah layout setelah login.

| Route | File | Fungsi |
|---|---|---|
| `/login` | `login.php` | Login |
| `/home` | `home.php` | Dashboard |
| `/menu` | `menu.php` | Tarif/layanan |
| `/order` | `order.php` | Daftar dan pembuatan order |
| `/orderitem?kode_order=...` | `order_item.php` | Detail order, layanan, pembayaran, struk |
| `/pelanggan` | `pelanggan.php` | Pencarian kendaraan dan riwayat kunjungan |
| `/laporan` | `laporan.php` | Laporan dan export detail Excel |
| `/split` | `split.php` | Pengaturan pembagian/PPN, admin |
| `/user` | `user.php` | User, admin |

**Rewrite penting:** query string pada URL bersih bisa hilang karena rule rewrite tidak memakai `QSA`. Untuk link/form yang membawa parameter, arahkan eksplisit ke `index.php?x=route&...`; form filter laporan memakai POST. Jangan membuat tautan seperti `/pelanggan?kendaraan=...` tanpa menguji rewrite.

## Alur Bisnis

1. Kasir membuat order berisi nomor kendaraan, pelanggan, jenis/ukuran, dan catatan.
2. `validate/validate_input_order.php` membuat header order dan menyimpan/memperbarui profil pelanggan/kendaraan melalui `inc/customer.php`.
3. Layanan aktif dimasukkan ke `tb_list_order`; snapshot harga, alokasi dua pihak, dan versi split tersimpan di tiap item.
4. `validate/validate_bayar.php` menghitung pembayaran dalam transaksi terkunci. Rumus: `subtotal - diskon + PPN`; PPN dihitung dari subtotal sebelum diskon. Metode: Tunai, Transfer, QRIS, Kartu (QRIS hanya dicatat, tidak ada gateway).
5. Order lunas tidak boleh tambah/edit/hapus item atau edit/hapus header lewat endpoint. Admin dapat membatalkan pembayaran dengan alasan; status payment menjadi `Dibatalkan`, item dibuka lagi, dan pembayaran ulang dapat dilakukan. Pembayaran tidak dihapus.
6. Struk thermal dapat dicetak dari detail order. Cetak fisik belum diverifikasi.

Status proses cuci tetap otomatis. Jangan menambah perpindahan status manual yang membebani kasir tanpa kebutuhan eksplisit. Ada migration lama untuk tambah lalu hapus kolom proses; keadaan final yang dikehendaki adalah tanpa status proses manual.

## Tabel Inti

Definisi instalasi baru: `Database/install/001_schema.sql`.

- `user`: akun dan level (1 = admin).
- `tb_tarif`: nama/keterangan, jenis/ukuran kendaraan, harga total yang disimpan di dua kolom alokasi lama.
- `tb_order`: header/order, kasir, data pelanggan/kendaraan snapshot; `id_kendaraan` link ke profil.
- `tb_pelanggan`, `tb_kendaraan`: profil pencarian/kunjungan.
- `tb_list_order`: layanan per order, jumlah, status, snapshot harga/alokasi/split.
- `tb_bayar`: satu row per order; nominal bayar, PPN, diskon, metode, `status_pembayaran`, alasan koreksi/operator.
- `tb_split_pihak`, `tb_split_setting`: persentase dan versi split (alur saat ini mendukung dua pihak).
- `tb_split_history`: snapshot nama pihak/persentase tiap versi beserta tanggal mulai berlaku dan operator.
- `tb_tax_setting`: PPN, default nonaktif.
- `tb_audit_log`: actor, aksi, entity, old/new JSON, waktu.

Relasi: `tb_order.kasir -> user.id`; `tb_order.id_kendaraan -> tb_kendaraan.id`; `tb_list_order.kode_order -> tb_order.id_order`; `tb_list_order.tarif -> tb_tarif.id`; `tb_bayar.kode_order_bayar -> tb_order.id_order`.

Migrasi penting:

- `Database/migrations/20261208_create_split_settings.sql`: split dan pajak untuk DB lama.
- `Database/migrations/20260628_add_order_process_status.sql` dan `...remove_order_process_status.sql`: histori perubahan status proses; jangan mempertahankan kolom itu sebagai langkah kasir.
- `Database/migrations/20260629_add_customers_payments_audit.sql`: pelanggan/kendaraan, link order, metode/status pembayaran, koreksi, audit. Collation tabel baru disamakan dengan schema install (`utf8mb4_0900_ai_ci`).
- `Database/migrations/20261225_add_split_history.sql`: versi persentase split dan tanggal efektif. Untuk database lama, versi yang berlalu sebelum migrasi tidak dapat direkonstruksi; migrasi mencatat konfigurasi saat ini sebagai baseline mulai waktu migrasi.
- `Database/migrations/20261226_add_split_enabled.sql`: toggle pembagian pendapatan, default aktif agar perilaku lama tetap sama. Saat nonaktif, alokasi baru 100% ke pihak pertama (PT); snapshot item dan pembayaran lama tidak diubah.

Tanggal nama migrasi tidak sepenuhnya berurutan. Periksa database sebelum menjalankan, terutama karena migrasi berisi `ALTER TABLE` yang bukan idempotent. Jika mendapat error collation, identifikasi kolom/tabel yang berbeda; jangan menghapus data sebagai workaround.

## Struktur Kode

```text
index.php                    router
main.php                     layout authenticated
sidebar.php, navbar.php      navigasi
Database/connect.php         koneksi mysqli
Database/install/            schema instalasi baru
Database/migrations/         perubahan schema database lama
Database/seed_dummy_data.sql seed demo
inc/auth.php                 login guard, role, CSRF
inc/split.php                split pendapatan
inc/customer.php             simpan profil kendaraan/pelanggan
inc/audit.php                tulis audit log
inc/modal/                   form modal order/item/payment
validate/                    endpoint mutasi dan validasi
laporan.php                  laporan aktif
pelanggan.php                pencarian kendaraan/riwayat
excel_export/export_excel.php export laporan detail aktif
tests/                       tes PHP sederhana
```

Folder `excel_export/` dan beberapa halaman laporan berisi modul lama. Cek `index.php`, `sidebar.php`, dan pemanggil form sebelum menganggap file lama aktif.

## Perilaku UI Saat Ini

- `home.php`: dashboard operasional dengan ringkasan order harian, order belum lunas, pendapatan, layanan populer, grafik donut jenis kendaraan dan order tujuh hari, serta lima transaksi terbaru. Angka dirender dari query aktual; total order belum dibayar mencakup semua tanggal.
- Query transaksi terbaru mengambil nominal diskon dari `tb_bayar.diskon` (bukan `tb_order`); query telah diuji pada database lokal.
- `sidebar.php`: navigasi memakai submenu Transaksi & Layanan, Laporan, dan Pengaturan admin. Sidebar tersembunyi secara default dan dibuka/tutup dari tombol hamburger di kiri navbar; palet warna dipertahankan.
- Label submenu sidebar yang panjang boleh membungkus ke baris berikutnya agar tetap berada di dalam panel putih dan tidak terpotong pada lebar sidebar.
- Pada layar ponsel, sidebar tampil sebagai drawer yang dibuka dari hamburger, dengan backdrop untuk menutup; lebar konten utama dibatasi agar tabel/halaman tidak memperlebar viewport.
- Navbar dan sidebar tetap menempel selama halaman digulir: navbar menggunakan posisi sticky di atas. `overflow-x: hidden` bawaan pada `#content-wrapper` membuat area scroll sticky keliru; aturan itu diganti menjadi `overflow-x: clip` agar konten horizontal tetap terpotong tanpa menghalangi sticky. Sidebar memiliki tinggi satu viewport dan dapat digulir sendiri jika daftar menu melebihi ruang layar.
- `login.php`: login dua panel yang responsif dengan rasio panel brand/form dan tinggi lebih dekat ke referensi, username/password, toggle visibilitas password dengan tinggi tombol yang sejajar input, dan bantuan admin. Tidak ada register, ingat saya, atau lupa password karena alur tersebut tidak disediakan aplikasi.
- Branding aktif memakai logo SVG carwash pada login, sidebar, dan profil; favicon halaman juga memakai aset yang sama. Footer aplikasi, modal logout, label layanan, dan struk memakai bahasa Indonesia serta istilah carwash.
- `order.php`: daftar transaksi dengan pencarian, filter jenis/status/tanggal, pagination DataTables, empty state, dan layout tabel ringkas mengikuti referensi UI terbaru. Kolom utama menampilkan kode, pelanggan, kendaraan (jenis/ukuran), total, pembayaran, waktu, dan aksi.
- `inc/modal/modal_order.php`: pencarian kendaraan/pelanggan mengisi otomatis field, input masih bisa dikoreksi. Endpoint lookup: `validate/lookup_customer.php`.
- Modal buat order di `inc/modal/modal_order.php` mengikuti layout referensi, menampilkan kode otomatis dan tarif utama opsional yang difilter berdasarkan jenis/ukuran. `validate/validate_input_order.php` menyimpan pilihan itu dalam transaksi yang sama dengan order, dengan snapshot harga/split; tanpa pilihan, order tetap dibuat tanpa item.
- `pelanggan.php`: daftar kendaraan dan panel riwayat. Link parameter harus memakai `index.php?x=...` karena aturan rewrite. Kedua tabel memakai pagination client-side 10/25/50; query saat ini membatasi daftar ke 250 kendaraan dan riwayat per kendaraan ke 100 order.
- `split.php`: pengaturan split menunjukkan toggle pembagian, tanggal efektif versi aktif, dan riwayat versi. Saat toggle mati, transaksi baru dialokasikan penuh ke PT. Perubahan nilai/nama membuat versi baru; simpan nilai yang sama atau mengubah toggle saja tidak membuat versi persentase tambahan. Tab Pembagian di laporan juga menampilkan riwayat efektif.
- `order_item.php`: detail layanan, metadata order, ringkasan pembayaran, payment/cancellation admin, cetak struk 58 mm. Total, diskon, dan PPN dihitung sebelum modal pembayaran dirender agar nilai modal tidak bergantung pada urutan markup.
- `inc/modal/modal_order_item.php`: modal tambah layanan multi-baris dengan harga dan total per baris, stepper jumlah, subtotal estimasi, dan tampilan responsif.
- Modal pembayaran di `inc/modal/modal_order_item.php` merangkum layanan, subtotal, diskon, PPN, grand total, metode bayar, preset uang diterima, dan preview kembalian. Input uang diterima memakai ID unik (`paymentAmountReceived`) agar tidak bentrok dengan ID modal `bayar`; endpoint dan field POST tidak berubah.
- `laporan.php`: filter tanggal/jenis kendaraan untuk semua tab, ringkasan filter tampil lintas tab, pagination client-side per tabel 10/25/50. UI laporan menampilkan kartu ringkasan, kontribusi layanan/kasir/kendaraan, progress pembagian, riwayat split, dan umur order belum bayar mengikuti referensi visual.
- Export laporan tersedia di toolbar halaman untuk tab aktif: Ringkasan, Pendapatan Detail, Layanan Terlaris, Pembagian Pendapatan (termasuk riwayat), Performa Kasir, Belum Dibayar, Diskon & PPN, dan Jenis Kendaraan. Excel dan lembar PDF memakai filter tanggal/jenis kendaraan yang sama; PDF memakai layout A4 landscape dan dialog cetak browser (pilih Save as PDF), tanpa dependency Composer tambahan.
- Pagination laporan/pelanggan sekarang client-side: seluruh row hasil query masih diambil sebelum dipotong tampilan. Pertimbangkan server-side pagination jika volume data besar.

## Keamanan dan Integritas

- Mutasi harus menggunakan `auth_require_login()` atau `auth_require_admin()` dan token CSRF dari `inc/auth.php`.
- Pakai prepared statements untuk input SQL dan escape output HTML.
- Order/payment mengunci order selama perubahan penting. Pertahankan guard lunas di endpoint, bukan hanya sembunyikan tombol.
- Pembagian historis dibaca dari nominal snapshot di pembayaran/item; jangan hitung ulang memakai persentase terbaru.
- Error teknis masuk `error_log`; tampilkan pesan generik yang ramah pengguna.
- Jangan mengubah/menghapus perubahan lokal yang sudah ada tanpa permintaan eksplisit. Mulai pekerjaan dengan `git status --short`.

## Verifikasi dan Hal Tertunda

Tes yang tersedia:

```powershell
php tests\split_test.php
php tests\verify_admin_hash.php
```

Pemeriksaan terakhir pada sesi pengerjaan: seluruh 68 file PHP lolos `php -l`, dua tes di atas lolos. Query riwayat split dan baseline migrasi diuji pada MySQL 8.0.30 di database sementara; seed demo juga diuji di database sementara dan database uji sudah dihapus. Pada 2026-06-28, migrasi `20261226_add_split_enabled.sql` diterapkan pada database lokal `carwashapp` setelah endpoint simpan split menampilkan `Unknown column 'enabled'`; kolom baru terverifikasi bernilai default `1` untuk setting aktif.

Masih perlu dilakukan dengan environment/perangkat yang sesuai:

- Cek migrasi lain yang belum terpasang pada database aplikasi sebelum menjalankan alur fitur.
- Uji penuh sebagai admin dan kasir: order, beberapa layanan, diskon, PPN, pembayaran, pembatalan, pembayaran ulang, export.
- Uji desktop/tablet/ponsel serta cetak thermal fisik dan kertas umum.
- UI daftar order dan detail transaksi mengikuti referensi visual terbaru; PHP lint sudah diperiksa, tetapi inspeksi visual browser lintas ukuran layar masih perlu dilakukan.
- Modal pembayaran mengikuti referensi UI terbaru dan PHP lint lolos; uji interaksi visual dan alur bayar end-to-end tetap perlu dilakukan di browser.
- Dashboard home dan sidebar mengikuti referensi UI terbaru, dengan data dashboard dari query aktual; pemeriksaan visual browser desktop/mobile masih perlu dilakukan.
- Tinjau log setelah alur tes dan pastikan data transaksi lama tidak berubah.

Fitur opsional yang sengaja belum dikerjakan: multi-cabang, inventori, integrasi payment gateway/QRIS, notifikasi WhatsApp/SMS.

## Saat Melanjutkan

1. Baca `git status --short`; worktree dapat berisi banyak perubahan lokal belum commit.
2. Pastikan database mana yang aktif dan migrasi apa yang sudah diterapkan sebelum menyentuh data.
3. Baca file halaman, endpoint terkait, dan schema/migration bersama-sama.
4. Jalankan tes PHP dan `git diff --check`; untuk perubahan DB/UI, tambahkan verifikasi alur yang sesuai.
5. Setelah setiap perubahan fitur, alur, atau schema, perbarui `AI_HANDOFF.md` dengan perilaku terkini, migrasi terkait, dan hasil verifikasi; perbarui `docs/TODO_UI_UX_FITUR.md` setelah item benar-benar diperiksa selesai.
