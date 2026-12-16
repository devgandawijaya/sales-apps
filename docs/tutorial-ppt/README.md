# Dokumentasi Alur Modul & Materi Presentasi Tutorial Klien (PPT per Modul)

Dokumentasi ini memetakan seluruh alur operasional aplikasi **Enterprise Multi-Branch Sales & Distribution SaaS** menjadi **8 Modul Terpisah** (**1 Modul = 1 Deck PPTX**). Setiap deck diawali dengan **Slide 1: Cover Modul** dan **Slide 2: Fungsi & Isi Modul**, diikuti langkah-langkah operasional atomik (**1 langkah = 1 aksi spesifik**) lengkap dengan referensi screenshot, panduan panah/sorotan UI, contoh input, validasi bisnis, dan respons sistem.

- **Total Modul / Deck PPT:** 8 Deck
- **Total Langkah Operasional:** 62 Langkah
- **Total Slide Keseluruhan:** 78 Slide (Format Widescreen 16:9)

---

## Pemetaan Daftar Modul & File Hasil

| No | Nama Modul | Target Role Utama | Langkah | Total Slide | Panduan Markdown | File Presentasi (.pptx) |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- |
| **01** | Modul 01: Akses Akun, Registrasi Perusahaan & Profil Pribadi | Semua Pengguna (Pemilik Perusahaan, Manajer Cabang, Admin Sales, Salesman, Gudang, Keuangan) | 9 | 11 | [`modul-01-akses-akun-registrasi-profil.md`](./modul-01-akses-akun-registrasi-profil.md) | [`Modul_01_Akses_Akun_Registrasi_dan_Profil.pptx`](./pptx/Modul_01_Akses_Akun_Registrasi_dan_Profil.pptx) |
| **02** | Modul 02: Dashboard Eksekutif & Pemantauan Operasional | Pemilik Perusahaan, Direktur, Manajer Cabang, Supervisor Sales, Keuangan, Kepala Gudang | 6 | 8 | [`modul-02-dashboard-eksekutif-operasional.md`](./modul-02-dashboard-eksekutif-operasional.md) | [`Modul_02_Dashboard_Eksekutif_dan_Operasional.pptx`](./pptx/Modul_02_Dashboard_Eksekutif_dan_Operasional.pptx) |
| **03** | Modul 03: Katalog Produk, Kategori, Daftar Harga & Jadwal Kunjungan Toko | Admin Master Data, Manajer Produk, Supervisor Sales, Admin Sales, Salesman GT | 8 | 10 | [`modul-03-katalog-produk-harga-rute.md`](./modul-03-katalog-produk-harga-rute.md) | [`Modul_03_Katalog_Produk_Harga_dan_Rute_Kunjungan.pptx`](./pptx/Modul_03_Katalog_Produk_Harga_dan_Rute_Kunjungan.pptx) |
| **04** | Modul 04: Data Pelanggan, Plafon Kredit & Kontrak Modern Trade (MTA) | Admin Sales, Salesman GT, Key Account Manager (MT), Manajer Cabang, Tim Keuangan | 6 | 8 | [`modul-04-pelanggan-kredit-kontrak-mt.md`](./modul-04-pelanggan-kredit-kontrak-mt.md) | [`Modul_04_Data_Pelanggan_Kredit_dan_Kontrak_MT.pptx`](./pptx/Modul_04_Data_Pelanggan_Kredit_dan_Kontrak_MT.pptx) |
| **05** | Modul 05: Penjualan & Distribusi (Order-to-Cash) | Salesman GT, Key Account Manager (MT), Admin Sales, Manajer Cabang, Dispatcher Gudang | 9 | 11 | [`modul-05-penjualan-dan-distribusi-o2c.md`](./modul-05-penjualan-dan-distribusi-o2c.md) | [`Modul_05_Penjualan_dan_Distribusi_O2C.pptx`](./pptx/Modul_05_Penjualan_dan_Distribusi_O2C.pptx) |
| **06** | Modul 06: Logistik & Pergudangan (WMS & FEFO) | Kepala Gudang, Staf Gudang, Admin Logistik, Manajer Cabang, Auditor Internal | 9 | 11 | [`modul-06-logistik-dan-pergudangan-wms.md`](./modul-06-logistik-dan-pergudangan-wms.md) | [`Modul_06_Logistik_dan_Pergudangan_WMS.pptx`](./pptx/Modul_06_Logistik_dan_Pergudangan_WMS.pptx) |
| **07** | Modul 07: Keuangan & Piutang Usaha (Finance & AR) | Staf Billing & Faktur, Staf Piutang (AR), Debt Collector, Finance Controller, Pemilik Perusahaan | 8 | 10 | [`modul-07-keuangan-dan-piutang-ar.md`](./modul-07-keuangan-dan-piutang-ar.md) | [`Modul_07_Keuangan_dan_Piutang_AR.pptx`](./pptx/Modul_07_Keuangan_dan_Piutang_AR.pptx) |
| **08** | Modul 08: Keamanan, Organisasi Perusahaan, Hak Akses & Pengaturan Platform | Pemilik Perusahaan (Company Owner), Administrator Perusahaan, Auditor Internal, Super Admin SaaS | 7 | 9 | [`modul-08-keamanan-organisasi-rbac-platform.md`](./modul-08-keamanan-organisasi-rbac-platform.md) | [`Modul_08_Keamanan_Organisasi_RBAC_dan_Platform.pptx`](./pptx/Modul_08_Keamanan_Organisasi_RBAC_dan_Platform.pptx) |

---

## Cara Regenerasi Otomatis Deck `.pptx` (Dengan atau Tanpa Screenshot Asli)

Seluruh deck `.pptx` dan dokumentasi Markdown dibuat dari sumber data tunggal JSON pada `docs/tutorial-ppt/modules/modul-01.json` s/d `modul-08.json`.

### Opsi A — Menggunakan Node.js (Tersedia Langsung di Proyek Ini)
```bash
npm run generate:ppt
```

### Opsi B — Menggunakan Python (`python-pptx`)
```bash
pip install python-pptx
python scripts/generate_tutorial_pptx.py
```

### Menyisipkan Screenshot Asli Secara Otomatis
1. Ambil tangkapan layar aplikasi sesuai daftar nama file di bawah ini dan simpan ke folder `docs/tutorial-ppt/screenshots/`.
2. Jalankan kembali salah satu perintah generator di atas (`npm run generate:ppt` atau `python scripts/generate_tutorial_pptx.py`).
3. Generator otomatis mengganti bingkai placeholder `[SCREENSHOT: ...]` dengan gambar PNG asli pada slide yang sesuai.

---

## Daftar Lengkap Referensi Screenshot (62 Layar)

### Modul 01: Akses Akun, Registrasi Perusahaan & Profil Pribadi

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-01-langkah-1.png` | Halaman Beranda Utama (Landing Page) (`/`) | Tombol 'Masuk ke Sistem' (biru) dan 'Daftar Perusahaan' (putih bergaris) di pojok kanan atas bilah navigasi |
| 2 | `modul-01-langkah-2.png` | Halaman Registrasi Perusahaan Baru (`/register-tenant`) | Kolom 'Nama Perusahaan', 'Subdomain', 'Alamat', 'Provinsi', dan 'Kota' |
| 3 | `modul-01-langkah-3.png` | Halaman Registrasi Perusahaan Baru (Bagian Akun Admin) (`/register-tenant`) | Kolom 'Nama Lengkap Admin', 'Email Admin', 'Kata Sandi', 'Konfirmasi Kata Sandi', dan tombol kirim di bagian bawah |
| 4 | `modul-01-langkah-4.png` | Halaman Login (`/login`) | Kolom 'Alamat Email', 'Kata Sandi', centang 'Ingat saya di perangkat ini', dan tombol biru 'Masuk ke Sistem →' |
| 5 | `modul-01-langkah-5.png` | Halaman Lupa Kata Sandi (`/forgot-password`) | Tautan 'Lupa kata sandi?' di atas kolom kata sandi Login, lalu kolom 'Alamat Email' & tombol 'Kirim Tautan Reset →' |
| 6 | `modul-01-langkah-6.png` | Halaman Buat Kata Sandi Baru (`/reset-password/{token}`) | Kolom 'Kata Sandi Baru', 'Konfirmasi Kata Sandi Baru', dan tombol 'Simpan Kata Sandi Baru' |
| 7 | `modul-01-langkah-7.png` | Halaman Profil & Pengaturan Kata Sandi (`/profile`) | Nama pengguna di pojok kiri bawah sidebar, lalu kartu 'Informasi Profil Pribadi' & kartu 'Ubah Kata Sandi' |
| 8 | `modul-01-langkah-8.png` | Halaman Profil — Seksi Token Akses Aplikasi Mobile (`/profile`) | Kolom 'Nama Perangkat / Token', 'Masa Berlaku (Hari)', tombol '+ Buat Token', serta tombol merah 'Cabut' pada daftar token |
| 9 | `modul-01-langkah-9.png` | Bilah Menu Samping (Sidebar Bawah) (`/logout`) | Ikon pintu keluar (Logout) di sebelah kanan nama pengguna pada pojok kiri bawah sidebar |

### Modul 02: Dashboard Eksekutif & Pemantauan Operasional

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-02-langkah-1.png` | Halaman Dashboard Eksekutif (`/dashboard`) | Banner biru muda 'Panduan Setup Awal Perusahaan' di bagian paling atas halaman (jika setup belum 100%) |
| 2 | `modul-02-langkah-2.png` | Dashboard — Baris Filter Global (`/dashboard?branch_id=&period=`) | Dropdown 'Cabang Distribusi', dropdown 'Periode Analisis', tombol biru 'Terapkan Filter', 'Reset', dan 'Segarkan Data' |
| 3 | `modul-02-langkah-3.png` | Dashboard — Banner GT/MT & 5 Kartu KPI (`/dashboard`) | Banner hijau 'Saluran General Trade (GT)', banner biru 'Saluran Modern Trade (MT)', serta kartu 'Omset Terverifikasi' dan 'Pipeline Approval' |
| 4 | `modul-02-langkah-4.png` | Dashboard — Panel Tindakan Diperlukan & Peringatan Operasional (`/dashboard`) | 6 kartu antrean berwarna (Approval Sales Order, Bilyet Giro Pending Kliring, Override Plafon Kredit, Peringatan Kedaluwarsa FEFO, Stok Di Bawah Minimum, Transfer Antar-Gudang) |
| 5 | `modul-02-langkah-5.png` | Dashboard — Seksi Grafik Interaktif (`/dashboard`) | Grafik Batang 'Tren Omset Terverifikasi 6 Bulan Terakhir' (kiri) dan Grafik Donat 'Komposisi Umur Piutang' (kanan) |
| 6 | `modul-02-langkah-6.png` | Dashboard — Aksi Cepat, Jadwal AR Aging & Tabel Pesanan Terbaru (`/dashboard`) | Tombol biru '+ Buat Sales Order Baru', pintasan Data Pelanggan/Stok/Piutang, serta tautan 'Detail →' di tabel Pesanan Penjualan Terbaru |

### Modul 03: Katalog Produk, Kategori, Daftar Harga & Jadwal Kunjungan Toko

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-03-langkah-1.png` | Halaman Master Kategori Produk (`/categories`) | Menu 'Kategori Produk' di sidebar, tombol biru '+ Tambah Kategori', lalu kolom 'Nama Kategori' & tombol 'Simpan' |
| 2 | `modul-03-langkah-2.png` | Formulir Pendaftaran Produk Baru (`/products/create`) | Tombol '↻ Auto-Generate' pada SKU, tombol '↻ Generate EAN-13' pada Barcode, dropdown Satuan Dasar, Kategori Pajak & upload Foto Utama |
| 3 | `modul-03-langkah-3.png` | Formulir Produk — Seksi Satuan Bertingkat Tambahan (`/products/create`) | Seksi 'Satuan Bertingkat Tambahan (Multi-UOM)', tombol '+ Tambah Satuan', dan tombol biru 'Simpan Produk' di bawah |
| 4 | `modul-03-langkah-4.png` | Halaman Katalog Produk & Satuan (`/products`) | Tombol 'Unduh Template Excel', tombol 'Import Excel', dan panel/modal 'Promo & Bonus Barang (Free Goods)' |
| 5 | `modul-03-langkah-5.png` | Formulir Buat Daftar Harga Baru (`/price-lists/create`) | Kolom 'Nama Daftar Harga', tombol 'Generate Otomatis' pada Kode Daftar Harga, dropdown 'Saluran Distribusi', dan tanggal berlaku |
| 6 | `modul-03-langkah-6.png` | Halaman Detail Daftar Harga (`/price-lists/{id}`) | Form 'Tambah Item Harga' (Produk, Satuan, Min Qty, Harga Satuan, Diskon %1, Diskon %2, Diskon Nominal), tombol 'Import Excel', tombol 'Duplikat / Clone', dan tombol 'Ajukan / Setujui' |
| 7 | `modul-03-langkah-7.png` | Halaman Jadwal Kunjungan Toko (Beat Plan) (`/routes`) | Tombol '+ Buat Rute Baru', modal 'Tambah Rute' (tautan 'Auto' Kode Rute, Cabang, Salesman, Hari, Frekuensi), dan tombol '+ Tambah Toko ke Rute' |
| 8 | `modul-03-langkah-8.png` | Halaman Jadwal Kunjungan Toko — Optimasi GPS & Form Check-In (`/routes`) | Tombol 'Optimasi Urutan GPS' di kartu rute dan tombol 'Catat Kunjungan Toko' (status VISITED / NOT_VISITED / SKIP, centang Kunjungan Di Luar Rute, koordinat GPS) |

### Modul 04: Data Pelanggan, Plafon Kredit & Kontrak Modern Trade (MTA)

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-04-langkah-1.png` | Halaman Direktori Pelanggan Distribusi (`/customers`) | 4 Kartu Ringkasan (Total, GT, MT, Total Plafon), kolom pencarian, filter Saluran/Cabang, dan tombol biru '+ Tambah Pelanggan Baru' |
| 2 | `modul-04-langkah-2.png` | Formulir Registrasi Pelanggan Baru (`/customers/create`) | Kolom 'Nama Toko/Pelanggan', 'Nama Pemilik', dropdown 'Cabang', 'Saluran (GT/MT)', 'Sub-Saluran', 'Alamat', 'Kota', serta 'Latitude/Longitude' |
| 3 | `modul-04-langkah-3.png` | Formulir Pelanggan — Seksi Kredit & Kontrak Modern Trade (`/customers/create`) | Dropdown 'Tipe Pembayaran', kolom 'TOP (Hari)', 'Plafon Kredit', 'Daftar Harga', serta kolom MTA (Listing Fee, Slotting Fee, Rebate %) & tombol 'Simpan Pelanggan' |
| 4 | `modul-04-langkah-4.png` | Halaman Profil Pelanggan & Rekam Transaksi (`/customers/{id}`) | Kartu Plafon Kredit (Limit Dasar, Override Aktif, Limit Efektif, Kredit Terpakai) & tabel 'Riwayat Perubahan Kredit' |
| 5 | `modul-04-langkah-5.png` | Profil Pelanggan — Form Pengajuan Override Kredit (`/customers/{id}`) | Form 'Ajukan Kenaikan Limit Sementara' (Nominal Tambahan, Berlaku Hingga Tanggal, Alasan Pengajuan) dan tombol submit |
| 6 | `modul-04-langkah-6.png` | Halaman Keuangan (Approval Override) & Direktori Pelanggan (`/finance & /customers`) | Tombol hijau '✓ Setujui' pada seksi 'Persetujuan Kenaikan Plafon Kredit Sementara' di /finance, serta tombol 'Nonaktifkan/Hapus' di /customers |

### Modul 05: Penjualan & Distribusi (Order-to-Cash)

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-05-langkah-1.png` | Formulir Buat Penawaran Harga (`/quotations/create`) | Dropdown Cabang, Pelanggan, Tanggal Berlaku, baris item (Produk, Satuan, Qty, Harga/Diskon), tombol '+ Tambah Baris', dan tombol Simpan |
| 2 | `modul-05-langkah-2.png` | Halaman Detail Penawaran Harga (`/quotations/{id}`) | Tombol 'Konversi ke Sales Order' di header kanan atas, lalu modal pemilihan Gudang Pengirim |
| 3 | `modul-05-langkah-3.png` | Formulir Buat Pesanan Penjualan Baru (`/sales-orders/create`) | Pilihan Cabang, Pelanggan, Gudang, Tipe Order (Taking Order / Kanvas / Modern Trade PO), kolom 'Nomor PO MT', tabel Multi-Item, dan tombol Simpan |
| 4 | `modul-05-langkah-4.png` | Halaman Persetujuan Pesanan Penjualan (`/sales-approvals`) | Filter Cabang & Tanggal di atas, lalu tombol hijau 'Setujui' dan tombol merah 'Tolak' (dengan kolom alasan wajib) di baris tiap pesanan |
| 5 | `modul-05-langkah-5.png` | Halaman Detail SO & Daftar Pesanan Penjualan (`/sales-orders & /sales-orders/{id}`) | Tombol 'Batalkan Pesanan (Cancel SO)' di halaman detail SO, serta tombol 'Ekspor CSV' di kanan atas halaman daftar /sales-orders |
| 6 | `modul-05-langkah-6.png` | Formulir Buat Surat Jalan Pengiriman (`/delivery-orders/create`) | Dropdown 'Pilih Sales Order (APPROVED)', input 'Qty Dikirim' per baris item (bisa parsial), kolom 'Nama Sopir', 'Pelat Kendaraan', 'Tipe Pengiriman', dan tombol 'Terbitkan Surat Jalan' |
| 7 | `modul-05-langkah-7.png` | Halaman Detail Surat Jalan Pengiriman (`/delivery-orders/{id}`) | Tombol 'Cetak Surat Jalan' di kanan atas, tombol 'Berangkatkan Armada', serta form 'Konfirmasi Barang Diterima' (Nama Penerima) di bagian bawah |
| 8 | `modul-05-langkah-8.png` | Formulir Buat Retur & Halaman Detail Retur Penjualan (`/sales-returns/create & /sales-returns/{id}`) | Pilihan Tipe Retur (GOOD_STOCK / BAD_STOCK_EXPIRED / BAD_STOCK_DAMAGED), baris multi-item, lalu tombol 'Setujui Retur' dan 'Tolak Retur' di halaman detail |
| 9 | `modul-05-langkah-9.png` | Halaman Target Penjualan & Leaderboard Salesman (`/sales-targets`) | Filter Bulan Periode, tombol '+ Tetapkan Target', dan tabel '🏆 Peringkat Salesman Terbaik (Leaderboard)' |

### Modul 06: Logistik & Pergudangan (WMS & FEFO)

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-06-langkah-1.png` | Halaman Master Data Gudang (`/warehouses`) | Tombol '+ Tambah Gudang Baru', modal Tambah Gudang (tautan 'Auto' Kode Gudang, Cabang, Tipe Gudang, Zona/Lorong), serta tombol 'Akses User' |
| 2 | `modul-06-langkah-2.png` | Halaman Gudang & Stok Barang — Modal Petakan Produk (`/inventory`) | Tombol '+ Petakan Produk ke Gudang', dropdown Gudang & Produk, kolom 'Stok Awal', 'No. Batch (Otomatis)', Min/Max Stok, dan Lokasi Rak/Zona |
| 3 | `modul-06-langkah-3.png` | Halaman Gudang & Stok Barang — Popup Rincian Stok Terkunci (`/inventory`) | Angka clickable pada kolom 'Reserved (Terkunci)' di tabel stok gudang |
| 4 | `modul-06-langkah-4.png` | Formulir Buat Penerimaan Barang (Inbound GRN) (`/inventory/grn/create`) | Pilihan Gudang Penerima, Nama Supplier, No. PO/SJ Supplier, baris item (Produk, Satuan, Qty Terima, Batch Otomatis, Tanggal Kadaluwarsa, HPP), dan tombol Simpan |
| 5 | `modul-06-langkah-5.png` | Formulir & Detail Pengiriman Antar-Gudang (`/warehouse-transfers/create & /warehouse-transfers/{id}`) | Pilihan Gudang Asal & Tujuan, daftar batch produk, tombol 'Simpan Draft Transfer', lalu tombol berjenjang: 'Ajukan Approval' → 'Setujui' (atau 'Batalkan') → 'Berangkatkan' & 'Cetak Surat Jalan' |
| 6 | `modul-06-langkah-6.png` | Detail Pengiriman Antar-Gudang — Form Terima & Rekonsiliasi (`/warehouse-transfers/{id}`) | Form 'Konfirmasi Penerimaan Barang' (Qty Diterima & Kondisi GOOD/DAMAGED) dan panel oranye 'Rekonsiliasi Selisih (RECEIVED_PARTIAL)' |
| 7 | `modul-06-langkah-7.png` | Formulir & Detail Pemeriksaan Stok Fisik (Stock Opname) (`/stock-opname/create & /stock-opname/{id}`) | Pilihan Tipe (Cycle Count / Wall-to-Wall), centang 'Blind Count' & 'Freeze Transaksi Gudang', tombol 'Mulai Sesi & Bekukan Stok', lalu tombol 'Simpan Hitung Fisik', 'Minta Hitung Ulang (Recount)', 'Posting Penyesuaian' & 'Cetak Berita Acara' |
| 8 | `modul-06-langkah-8.png` | Halaman Riwayat Mutasi Stok (Immutable Stock Ledger) (`/inventory/ledger`) | Filter Gudang, Jenis Mutasi (IN/OUT/TRANSFER/ADJUSTMENT), Referensi, Rentang Tanggal (Dari – Sampai), kolom cari Batch/Dokumen, dan tombol 'Ekspor CSV' |
| 9 | `modul-06-langkah-9.png` | Halaman Peringatan Kadaluwarsa (Expiry Alerts FEFO) (`/inventory/expiry-alerts`) | Filter Gudang, Ambang Batas Hari (90/60/30 hr), Tingkat Urgensi (EXPIRED/CRITICAL/WARNING/NOTICE), tombol 'Cetak'/'Ekspor CSV', dan tombol merah 'Karantina ke Bad Stock' di baris batch |

### Modul 07: Keuangan & Piutang Usaha (Finance & AR)

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-07-langkah-1.png` | Formulir Penerbitan Faktur Penjualan & Pajak (`/finance/invoices/create`) | Tombol '+ Terbitkan Faktur' di /finance, dropdown '1. Pilih Surat Jalan (Delivery Order)', bagian '2. Rincian Tanggal & Ketentuan Faktur', dan tombol submit biru |
| 2 | `modul-07-langkah-2.png` | Halaman Detail Faktur & Cetak Tanda Terima Tukar Faktur (`/finance/invoices/{id} & /finance/invoices/exchange-receipt`) | Tombol 'Cetak Faktur' & 'Batalkan (Void)' pada /finance/invoices/{id}, serta form 'Cetak Tanda Terima Tukar Faktur' di halaman /finance |
| 3 | `modul-07-langkah-3.png` | Formulir Pencatatan Pembayaran Pelanggan (`/finance/payments/create`) | Dropdown Cabang & Pelanggan, Metode Pembayaran (CASH / BANK_TRANSFER / GIRO), Nominal Bayar, pilihan Mode Alokasi (FIFO Otomatis vs Manual Pilih Faktur), serta detail Bank/No. Giro & Jatuh Tempo Giro |
| 4 | `modul-07-langkah-4.png` | Halaman Keuangan — Seksi Riwayat Pembayaran & Rekonsiliasi Kas (`/finance`) | Tombol hijau 'Cairkan Giro' pada baris pembayaran berstatus GIRO PENDING |
| 5 | `modul-07-langkah-5.png` | Halaman Keuangan — Modal Tolak Warkat Giro (`/finance`) | Tombol merah 'Tolak Giro' di sebelah tombol Cairkan Giro, lalu modal 'Tolak Warkat Giro (Gagal Cair)' (dropdown Alasan & tombol 'Konfirmasi Giro Tolak') |
| 6 | `modul-07-langkah-6.png` | Halaman Keuangan — Seksi Credit Note & Tukar Faktur (`/finance`) | Form 'Terbitkan Credit Note' (Pelanggan, Sumber: SALES_RETURN/MT_REBATE/MANUAL, Nominal, Faktur Tujuan) serta tombol 'Terapkan ke Faktur' pada Credit Note berstatus OPEN |
| 7 | `modul-07-langkah-7.png` | Halaman Keuangan — Seksi Realisasi Off-Invoice Rebate MT (`/finance`) | Input Bulan Periode (YYYY-MM), tombol ungu 'Hitung Akrual Rebate', serta tombol hijau 'Realisasikan (Settle)' pada tabel rebate |
| 8 | `modul-07-langkah-8.png` | Halaman Keuangan — Jadwal Penuaan Piutang Usaha (`/finance & /finance/ar-aging/export`) | 4 Kartu Umur Piutang (0–30, 31–60, 61–90, >90 Hari) dan tombol 'Ekspor AR Aging (CSV)' di kanan atas |

### Modul 08: Keamanan, Organisasi Perusahaan, Hak Akses & Pengaturan Platform

| Langkah | Nama File Screenshot | Layar / Rute | Sorotan Utama |
| :---: | :--- | :--- | :--- |
| 1 | `modul-08-langkah-1.png` | Halaman Informasi Perusahaan (`/tenant/settings`) | Menu 'Informasi Perusahaan' di sidebar, kolom Nama Resmi, NPWP, Alamat, Telepon, kartu Status Kuota, dan tombol Simpan |
| 2 | `modul-08-langkah-2.png` | Halaman Manajemen Cabang Distribusi (`/branches`) | Indikator kuota cabang di header, tombol biru '+ Tambah Cabang Baru', modal Tambah Cabang (Kode Otomatis BR-001, Tipe, Nama, Provinsi, Kota, Alamat), dan tombol 'Ubah'/'Hapus' |
| 3 | `modul-08-langkah-3.png` | Halaman Manajemen Pengguna (`/users`) | Tombol '+ Tambah Pengguna', form user (Nama, Email, Password, Cabang, Kanal, Peran RBAC), serta tombol 'Ubah' & 'Nonaktifkan' di tabel user |
| 4 | `modul-08-langkah-4.png` | Halaman Matriks Peran & Detail Hak Akses (`/roles & /roles/{id}`) | Tombol biru '+ Buat Peran Kustom', kartu tiap peran dengan tombol 'Atur Akses →', serta centang matriks izin per modul/aksi di /roles/{id} |
| 5 | `modul-08-langkah-5.png` | Halaman Master Referensi & Dropdown (`/master-options`) | Daftar grup referensi di panel kiri (Satuan Dasar, Satuan Kemasan, Tipe Gudang, Alasan Opname/Giro/Retur, Bank, dll.), form '+ Tambah Opsi', tombol Aktif/Nonaktif, dan 'Segarkan Cache' |
| 6 | `modul-08-langkah-6.png` | Halaman Jejak Audit (Audit Log) (`/audit-logs`) | Filter Aksi (CREATE/UPDATE/DELETE/LOGIN/APPROVE/ADJUST_STOCK), Modul/Entitas, Nama Aktor, Rentang Tanggal, Pencarian, dan tabel log detail |
| 7 | `modul-08-langkah-7.png` | Halaman Platform Super Admin & Pengaturan Halaman Beranda (`/superadmin/dashboard & /landing-settings`) | Menu ungu 'SaaS Platform Control' (kartu Total Tenant, MRR/ARR, tombol Kelola Tenant, Status Aktif/Suspend & Kuota) serta menu 'Pengaturan Landing Page' (Tambah/Edit Slide & Teks Hero) |
