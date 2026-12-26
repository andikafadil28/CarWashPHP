# Roadmap Pembaruan UI/UX dan Fitur Carwash

## Tujuan

Membuat aplikasi lebih cepat dipakai kasir, lebih mudah dipahami pemilik, dan lebih siap dipakai operasional harian. Prioritasnya alur transaksi yang ringkas, status yang jelas, serta data pembayaran yang mudah ditelusuri.

## Kondisi Saat Ini

- Aplikasi memakai PHP native, MySQL, Bootstrap/SB Admin 2, dan routing melalui `index.php`.
- Fitur aktif mencakup daftar tarif, order, item layanan, pembayaran, struk, laporan, user, serta pengaturan pembagian dan PPN.
- Form tambah order dan form multi layanan sudah mulai diringkas.
- Beberapa halaman masih memakai layout dan istilah yang berbeda; alur kasir masih bergantung pada perpindahan halaman dan modal.

## Prinsip Desain

- Kasir menyelesaikan pekerjaan umum dengan sedikit klik dan tanpa mengisi data berulang.
- Informasi penting seperti pelanggan, nomor kendaraan, status, dan total selalu mudah ditemukan.
- Gunakan Bahasa Indonesia yang konsisten, format Rupiah yang konsisten, serta status dengan teks dan warna.
- Layout harus nyaman di desktop kasir dan tetap bisa digunakan di tablet/ponsel.
- Aksi yang mengubah atau membatalkan transaksi harus jelas dan dapat ditelusuri.

## Prioritas

### P0 — Alur kasir inti

1. Buat order dengan fokus awal di nomor kendaraan, lalu pelanggan dan tipe kendaraan.
2. Setelah order dibuat, langsung masuk ke detail order dan tampilkan identitas kendaraan dalam ringkasan ringkas.
3. Tambah beberapa layanan dalam satu form dan simpan sekaligus.
4. Tampilkan subtotal dan total terbaru sebelum pembayaran.
5. Buat pembayaran dengan input uang diterima, total tagihan, dan kembalian yang jelas.
6. Setelah pembayaran berhasil, sediakan aksi cetak struk yang mudah ditemukan.

### P1 — Menemukan dan memantau order

1. Cari order berdasarkan kode, nama pelanggan, atau nomor kendaraan.
2. Filter daftar berdasarkan rentang tanggal, status pembayaran, dan jenis kendaraan.
3. Jika pemilik membutuhkan, tampilkan status proses cuci dengan cara yang tidak menambah langkah kasir.
4. Tampilkan detail order tanpa tabel melebar; pertahankan layout responsif dan aksi yang mudah dijangkau.

### P1 — Ringkasan pemilik dan laporan

1. Ringkas omzet, jumlah kendaraan, transaksi belum lunas, dan layanan populer pada dashboard.
2. Pastikan filter periode berlaku konsisten di ringkasan dan tabel laporan.
3. Rapikan ekspor laporan agar nama kolom dan nilai sama dengan tampilan aplikasi.

### P2 — Pelanggan dan kunjungan berulang

1. Simpan identitas pelanggan/kendaraan yang bisa dicari saat membuat order.
2. Tampilkan kunjungan sebelumnya dan ringkasan layanan terakhir.
3. Izinkan operator memakai data lama sebagai dasar order baru.

### P2 — Operasional dan akuntabilitas

1. Catat metode pembayaran jika dibutuhkan operasional (tunai, transfer, QRIS, dan lainnya).
2. Tambahkan pembatalan/koreksi dengan alasan dan catatan siapa yang melakukan.
3. Tampilkan riwayat perubahan penting untuk tarif, order, dan pembayaran.

### P3 — Fitur tambahan sesuai kebutuhan pembeli

- Multi cabang dan rekap per cabang.
- Inventori bahan cuci.
- Integrasi pembayaran online.
- Notifikasi pelanggan.

## Kriteria Selesai Minimum

- Kasir baru dapat membuat order, memasukkan beberapa layanan, menerima pembayaran, dan mencetak struk tanpa bantuan pengembang.
- Tidak ada order atau pembayaran yang tersimpan setengah saat satu langkah gagal.
- Status dan jumlah tagihan konsisten di daftar order, detail order, pembayaran, struk, dan laporan.
- Alur utama dapat digunakan di ukuran layar desktop dan tablet tanpa scroll horizontal yang tidak perlu.
- Setiap fitur baru punya validasi server-side dan pemeriksaan akses yang sesuai.

## Catatan Implementasi

- Pertahankan struktur PHP saat ini selama perubahan UI/UX; perubahan framework bukan bagian dari roadmap ini.
- Pertahankan snapshot harga dan pembagian untuk transaksi lama.
- Perubahan database harus disertai migration yang dapat ditinjau dan langkah backup.
- Hindari menghapus transaksi pembayaran; koreksi harus meninggalkan jejak.
