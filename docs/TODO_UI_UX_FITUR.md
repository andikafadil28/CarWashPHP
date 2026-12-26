# TODO UI/UX dan Fitur Carwash

Checklist kerja bertahap. Centang hanya setelah implementasi dan pemeriksaan alur terkait selesai.

> Sebelum memakai fitur pelanggan, metode pembayaran, audit, pembatalan, dan riwayat persentase split pada database lama, jalankan migrasi yang belum diterapkan: `Database/migrations/20260629_add_customers_payments_audit.sql` dan `Database/migrations/20261225_add_split_history.sql`. Periksa dulu struktur DB karena migrasi terdahulu mungkin sudah dijalankan.

## P0 — Alur kasir inti

- [x] Ringkas modal buat order dan kelompokkan field kendaraan/pelanggan.
- [x] Gabungkan input Item dan Add-on ke satu modal tambah layanan.
- [x] Izinkan beberapa layanan disimpan dalam satu submit.
- [x] Letakkan tombol tambah layanan dekat daftar layanan pada detail order.
- [x] Ringkas informasi order pada halaman detail.
- [x] Atur fokus otomatis ke nomor kendaraan saat modal buat order dibuka.
- [x] Validasi dan normalisasi nomor kendaraan sebelum order disimpan.
- [x] Tampilkan preview subtotal/total pada form tambah beberapa layanan.
- [x] Rapikan modal buat order dan sediakan pilihan layanan utama opsional sesuai kendaraan.
- [x] Buat panel pembayaran yang menonjolkan total, uang diterima, dan kembalian.
- [x] Tampilkan hasil pembayaran sukses dengan aksi cetak struk yang jelas.
- [x] Rapikan format struk untuk printer thermal 58 mm.
- [ ] Cek hasil struk pada printer thermal fisik dan kertas umum.
- [ ] Uji alur penuh: order baru → layanan → bayar → struk.

## P1 — Daftar dan status order

- [x] Buat opsi filter jenis kendaraan unik di daftar order.
- [x] Dekatkan tombol Buat Order ke toolbar filter.
- [x] Tambahkan pencarian berdasarkan kode order, pelanggan, dan nomor kendaraan.
- [x] Tambahkan filter status pembayaran dan rentang tanggal.
- [x] Pertahankan status proses cuci otomatis; jangan tambahkan pergantian status manual untuk kasir.
- [x] Pertahankan filter status dan tanggal saat berpindah halaman serta memuat ulang daftar.
- [x] Rapikan prioritas kolom responsif agar identitas order dan aksi didahulukan.
- [x] Tampilkan empty state yang memberi aksi lanjut (buat order atau reset filter).

## P1 — Daftar tarif

- [x] Gunakan satu kolom harga total pada form dan tabel tarif.
- [x] Satukan filter status dan tombol tambah tarif dalam satu toolbar.
- [x] Rapikan judul dan pilihan modal edit tarif agar jelas membedakan tambah/edit.
- [x] Tambahkan pencarian tarif dan filter jenis/ukuran kendaraan.
- [x] Tampilkan harga dalam format Rupiah yang konsisten.
- [x] Konfirmasi aktif/nonaktif tarif dengan dampak yang jelas.

## P1 — Dashboard dan laporan

- [x] Tambahkan ringkasan order belum dibayar dan tautan cepat ke daftar order.
- [x] Pastikan kartu dan grafik dashboard menjelaskan periode serta arti angka yang ditampilkan.
- [x] Samakan format tanggal di tabel laporan menjadi format Indonesia.
- [x] Tinjau konsistensi mata uang, label status, dan nama kolom di semua tab laporan.
- [x] Tampilkan kondisi tanpa data secara konsisten pada setiap tab laporan.
- [x] Selaraskan query, kolom, filter, status, dan perhitungan detail export dengan halaman laporan.
- [x] Sediakan export Excel dan lembar siap-cetak PDF untuk tiap tab laporan, mengikuti filter tanggal dan kendaraan aktif.

## P2 — Pelanggan dan kunjungan ulang

- [x] Rancang tabel pelanggan/kendaraan dengan nomor kendaraan sebagai pencarian utama.
- [x] Buat pencarian pelanggan saat modal order, tanpa menghalangi input manual.
- [x] Tampilkan riwayat kunjungan dan transaksi pelanggan.
- [x] Isi otomatis data yang dipilih ke order baru dan izinkan koreksi.

## P2 — Pembayaran dan audit

- [x] Gunakan metode Tunai, Transfer, QRIS, dan Kartu tanpa integrasi payment gateway.
- [x] Simpan metode pembayaran pada transaksi dan tampilkan di struk, detail laporan, dan rekap pajak.
- [x] Batalkan pembayaran dengan alasan wajib, identitas operator, dan status historis yang dipertahankan.
- [x] Tambahkan audit log untuk perubahan tarif dan transaksi sensitif.
- [x] Pastikan order lunas tidak bisa diedit/dihapus lewat endpoint, bukan hanya UI.
- [x] Simpan riwayat persentase pembagian beserta tanggal mulai/akhir efektif dan tampilkan di pengaturan serta laporan.
- [x] Tambahkan toggle pembagian pendapatan; saat nonaktif, alokasi transaksi baru 100% ke PT tanpa mengubah snapshot lama.

## P3 — Tambahan sesuai kebutuhan

- [ ] Validasi kebutuhan multi cabang sebelum menambah struktur cabang.
- [ ] Validasi kebutuhan inventori bahan dan aturan stok minimum.
- [ ] Evaluasi integrasi QRIS/payment gateway jika pembeli memerlukan.
- [ ] Evaluasi notifikasi WhatsApp/SMS berdasarkan biaya dan persetujuan pelanggan.

## Pemeriksaan Setiap Rilis

- [ ] Uji sebagai admin dan kasir.
- [ ] Uji layar desktop dan tablet/ponsel.
- [ ] Uji input kosong, nilai batas, dan submit ganda.
- [ ] Uji order dengan beberapa layanan, diskon, dan PPN aktif/nonaktif.
- [ ] Pastikan data transaksi lama dan laporan tidak berubah setelah update tarif/pembagian.
- [ ] Periksa error log dan pastikan pesan teknis tidak ditampilkan ke pengguna.
