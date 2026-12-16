# Modul 06: Logistik & Pergudangan (WMS & FEFO)

> **Deck PPTX Terkait:** [`pptx/Modul_06_Logistik_dan_Pergudangan_WMS.pptx`](./pptx/Modul_06_Logistik_dan_Pergudangan_WMS.pptx)  
> **Total Slide:** 11 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 9 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 06: Logistik & Pergudangan (WMS & FEFO) |
| **Judul Panduan / Demo** | Panduan Lengkap Master Gudang, Stok FEFO, Penerimaan Barang (GRN), Transfer Antar-Gudang, Stock Opname, Mutasi & Kadaluwarsa |
| **Target Role User** | Kepala Gudang, Staf Gudang, Admin Logistik, Manajer Cabang, Auditor Internal |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Menjamin akurasi stok fisik dan pencatatan mutasi di seluruh gudang (Central DC, Gudang Cabang, Mobil Kanvas, hingga Gudang Karantina Bad Stock) dengan prioritas FEFO, buku besar stok permanen (immutable), kontrol transfer transit, stock opname, dan penanganan dini barang kedaluwarsa.

### Daftar Sub-Fitur / Halaman
- Master Data Gudang (/warehouses) — CRUD gudang, zona/lorong, dan pembatasan akses transaksi per user
- Gudang & Stok Barang (/inventory) — pantau stok FEFO, pemetaan produk-gudang (kunci saldo eksisting otomatis), & drill-down qty_reserved
- Penerimaan Barang Pembelian / Inbound GRN (/inventory/grn) — terima barang dari supplier dengan batch otomatis
- Pengiriman Antar-Gudang (/warehouse-transfers) — approval, pembatalan sebelum kirim, transit terisolasi, terima penuh/parsial, rekonsiliasi & cetak Surat Jalan
- Pemeriksaan Stok Fisik / Stock Opname (/stock-opname) — Blind Count, Freeze Gudang, Recount, posting penyesuaian & cetak Berita Acara
- Riwayat Mutasi Stok (/inventory/ledger) — Buku Besar permanen double-entry + filter rentang tanggal & ekspor CSV
- Peringatan Kadaluwarsa (/inventory/expiry-alerts) — pantau H-90/H-60/H-30/Expired + Aksi Cepat Karantina ke BAD_STOCK

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Cabang distribusi dan Master Produk sudah tersedia.
2. Minimal memiliki 1 Gudang utama siap jual dan disarankan 1 Gudang bertipe BAD_STOCK untuk karantina.

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Menambahkan Master Gudang, Zona/Lorong & Akses Pengguna

- **Nama Layar / Halaman:** Halaman Master Data Gudang (`/warehouses`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '+ Tambah Gudang Baru', modal Tambah Gudang (tautan 'Auto' Kode Gudang, Cabang, Tipe Gudang, Zona/Lorong), serta tombol 'Akses User'
- **Posisi / Label di Layar:** Header kanan atas dan kolom Aksi tabel pada /warehouses
- **Arah & Tujuan Panah:** Panah merah menunjuk '+ Tambah Gudang Baru' (1), dropdown Tipe Gudang (2), dan tombol 'Akses User' (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Master Data Gudang', klik '+ Tambah Gudang Baru'. Klik 'Auto' pada Kode Gudang (atau kosongkan), pilih Cabang, Nama, Tipe (CENTRAL_DC / BRANCH_MAIN / CANVASS_VAN / BAD_STOCK), dan daftar zona (mis. ZONA-A, ZONA-B). Gunakan tombol 'Akses User' bila ingin membatasi siapa saja yang boleh bertransaksi di gudang tersebut.
2. **Contoh Input:** Kode: WH-JKT-002 | Nama: Gudang Karantina Jakarta | Tipe: BAD_STOCK | Zona: ZONA-K1
3. **Validasi / Peringatan:** Gudang yang sudah memiliki riwayat stok/transaksi tidak akan dihapus permanen melainkan dinonaktifkan dengan aman.
4. **Respons Sistem Setelahnya:** Gudang baru aktif terdaftar dan langsung muncul di autocomplete pencarian gudang di seluruh modul.

---

### Slide 4 — Langkah 2: Memetakan Produk ke Gudang & Mengatur Stok Awal / Min-Max

- **Nama Layar / Halaman:** Halaman Gudang & Stok Barang — Modal Petakan Produk (`/inventory`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '+ Petakan Produk ke Gudang', dropdown Gudang & Produk, kolom 'Stok Awal', 'No. Batch (Otomatis)', Min/Max Stok, dan Lokasi Rak/Zona
- **Posisi / Label di Layar:** Header kanan atas /inventory dan modal pemetaan produk
- **Arah & Tujuan Panah:** Panah biru menunjuk indikator status stok eksisting dan field 'No. Batch' yang terisi otomatis

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Gudang & Stok Barang', klik '+ Petakan Produk ke Gudang'. Pilih Gudang dan Produk. Atur Min Stok, Max Stok, Zona, dan Rak. Jika produk BENAR-BENAR BARU (belum ada stok di gudang itu), masukkan Qty Awal dan tanggal kedaluwarsa — nomor Batch terisi otomatis.
2. **Contoh Input:** Gudang: Gudang Utama | Produk: Teh Melati | Min: 50 | Max: 500 | Rak: RACK-A01 | Qty Awal: 200
3. **Validasi / Peringatan:** PENTING: Jika produk SUDAH memiliki stok di gudang tersebut, kolom Qty Awal otomatis terisi saldo eksisting dan DIKUNCI oleh sistem untuk mencegah selisih. Penambahan stok selanjutnya wajib lewat GRN atau Transfer.
4. **Respons Sistem Setelahnya:** Pemetaan tersimpan dan saldo awal (untuk barang baru) dicatat otomatis sebagai INITIAL_STOCK di Buku Besar Stok.

---

### Slide 5 — Langkah 3: Melihat Rincian Pesanan yang Mengunci Stok (Drill-Down Reserved)

- **Nama Layar / Halaman:** Halaman Gudang & Stok Barang — Popup Rincian Stok Terkunci (`/inventory`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Angka clickable pada kolom 'Reserved (Terkunci)' di tabel stok gudang
- **Posisi / Label di Layar:** Kolom tengah kanan tabel stok pada /inventory
- **Arah & Tujuan Panah:** Panah oranye menunjuk angka pada kolom Reserved yang membuka daftar nomor SO pengunci stok

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pada tabel stok, klik angka pada kolom 'Reserved' untuk melihat daftar Sales Order aktif mana saja yang sedang mengunci stok tersebut, beserta nama pelanggan dan tautan langsung ke detail SO.
2. **Contoh Input:** Klik angka '24' pada kolom Reserved untuk produk Susu UHT
3. **Validasi / Peringatan:** Hanya menampilkan pesanan aktif milik perusahaan Anda yang belum selesai dikirim.
4. **Respons Sistem Setelahnya:** Jendela popup menampilkan rincian nomor SO, tanggal, status, nama toko, dan jumlah unit terkunci secara transparan.

---

### Slide 6 — Langkah 4: Mencatat Penerimaan Barang Pembelian dari Supplier (Inbound GRN)

- **Nama Layar / Halaman:** Formulir Buat Penerimaan Barang (Inbound GRN) (`/inventory/grn/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Pilihan Gudang Penerima, Nama Supplier, No. PO/SJ Supplier, baris item (Produk, Satuan, Qty Terima, Batch Otomatis, Tanggal Kadaluwarsa, HPP), dan tombol Simpan
- **Posisi / Label di Layar:** Formulir utama /inventory/grn/create
- **Arah & Tujuan Panah:** Panah hijau menunjuk kolom No. SJ Supplier (1), baris Tanggal Kadaluwarsa (2), dan tombol 'Simpan & Posting GRN' (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Penerimaan Barang (GRN)' → klik '+ Buat Penerimaan Baru'. Pilih Gudang penerima, isi Nama Supplier, No. PO & No. Surat Jalan Supplier, lalu masukkan produk yang datang beserta Qty, Tanggal Kedaluwarsa, dan Harga Beli (nomor batch otomatis bila dikosongkan).
2. **Contoh Input:** Supplier: PT Principal Minuman | No. SJ: SJ-SUP-991 | Item: 50 KARTON Teh Melati | Exp: 2027-06-30
3. **Validasi / Peringatan:** Tanggal kedaluwarsa wajib diisi untuk menjaga urutan alokasi FEFO. Gudang yang sedang dibekukan (Freeze Opname) sementara tidak dapat menerima transaksi.
4. **Respons Sistem Setelahnya:** Dokumen GRN terbit (GRN-B1-YYYYMM-0001), stok gudang langsung bertambah, dan mutasi bertipe IN tercatat permanen di Buku Besar Stok.

---

### Slide 7 — Langkah 5: Membuat, Menyetujui & Memberangkatkan Pengiriman Antar-Gudang

- **Nama Layar / Halaman:** Formulir & Detail Pengiriman Antar-Gudang (`/warehouse-transfers/create & /warehouse-transfers/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Pilihan Gudang Asal & Tujuan, daftar batch produk, tombol 'Simpan Draft Transfer', lalu tombol berjenjang: 'Ajukan Approval' → 'Setujui' (atau 'Batalkan') → 'Berangkatkan' & 'Cetak Surat Jalan'
- **Posisi / Label di Layar:** Formulir create dan header aksi pada /warehouse-transfers/{id}
- **Arah & Tujuan Panah:** Panah biru menyorot alur tombol status di kanan atas halaman detail transfer

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka 'Pengiriman Antar-Gudang' → klik '+ Buat Transfer'. Pilih Gudang Asal & Tujuan, pilih produk + batch + qty kirim, simpan Draft. Ajukan untuk disetujui Kepala Gudang/Manajer, lalu klik 'Berangkatkan' (dan cetak Surat Jalan). Jika batal sebelum dikirim, klik 'Batalkan Transfer (CANCELLED)'.
2. **Contoh Input:** Dari: Gudang Pusat Jakarta → Ke: Gudang Cabang Surabaya | 20 KARTON Susu UHT
3. **Validasi / Peringatan:** Sistem menolak pembuatan/pengiriman jika stok bebas di gudang asal tidak mencukupi. Saat diberangkatkan, stok asal berkurang (TRANSFER_OUT) namun stok tujuan BELUM bertambah sebelum diterima fisik (isolasi transit).
4. **Respons Sistem Setelahnya:** Status dokumen menjadi IN_TRANSIT dan Surat Jalan Transfer siap dicetak untuk supir ekspedisi.

---

### Slide 8 — Langkah 6: Menerima Barang Transfer (Penuh/Parsial) & Rekonsiliasi Selisih

- **Nama Layar / Halaman:** Detail Pengiriman Antar-Gudang — Form Terima & Rekonsiliasi (`/warehouse-transfers/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Form 'Konfirmasi Penerimaan Barang' (Qty Diterima & Kondisi GOOD/DAMAGED) dan panel oranye 'Rekonsiliasi Selisih (RECEIVED_PARTIAL)'
- **Posisi / Label di Layar:** Bagian tengah bawah halaman /warehouse-transfers/{id}
- **Arah & Tujuan Panah:** Panah hijau menunjuk tombol 'Terima Barang' (1) dan panah oranye menunjuk panel Rekonsiliasi Selisih (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Saat truk tiba di gudang tujuan, masukkan jumlah fisik yang diterima dan kondisinya (GOOD atau DAMAGED), lalu klik terima. Jika jumlah diterima kurang dari yang dikirim (status RECEIVED_PARTIAL), selesaikan lewat panel Rekonsiliasi dengan memilih: Tutup Final (Berita Acara Selisih) atau Buat Transfer Susulan otomatis.
2. **Contoh Input:** Kirim: 20 KARTON | Diterima: 18 GOOD | Rekonsiliasi: Buat Berita Acara Selisih (2 karton rusak di jalan)
3. **Validasi / Peringatan:** Item kondisi DAMAGED otomatis diarahkan ke gudang BAD_STOCK bila tersedia agar stok jual tetap bersih.
4. **Respons Sistem Setelahnya:** Stok gudang tujuan bertambah (TRANSFER_IN) dan dokumen transfer tertutup tuntas tanpa status menggantung.

---

### Slide 9 — Langkah 7: Menjalankan Stock Opname (Blind Count, Freeze, Recount & Posting)

- **Nama Layar / Halaman:** Formulir & Detail Pemeriksaan Stok Fisik (Stock Opname) (`/stock-opname/create & /stock-opname/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Pilihan Tipe (Cycle Count / Wall-to-Wall), centang 'Blind Count' & 'Freeze Transaksi Gudang', tombol 'Mulai Sesi & Bekukan Stok', lalu tombol 'Simpan Hitung Fisik', 'Minta Hitung Ulang (Recount)', 'Posting Penyesuaian' & 'Cetak Berita Acara'
- **Posisi / Label di Layar:** Halaman /stock-opname/create dan header aksi pada /stock-opname/{id}
- **Arah & Tujuan Panah:** Panah ungu menunjuk tombol 'Mulai Sesi & Bekukan Stok' (1) dan 'Posting Penyesuaian' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka 'Pemeriksaan Stok Fisik' → klik '+ Sesi Opname Baru'. Pilih Gudang, Tipe, aktifkan Blind Count (sembunyikan stok sistem dari petugas hitung) dan Freeze Gudang bila perlu, lalu klik 'Mulai Sesi & Bekukan Stok'. Petugas menginput stok fisik dan alasan selisih. Jika selisih melebihi toleransi, Manajer dapat meminta Hitung Ulang (Recount), lalu klik 'Posting Penyesuaian' & cetak Berita Acara.
2. **Contoh Input:** Gudang: Gudang Utama | Mode: WALL_TO_WALL | Blind Count: Ya | Freeze: Ya | Toleransi: 2%
3. **Validasi / Peringatan:** Saat gudang dibekukan (Freeze), transaksi masuk/keluar gudang tersebut ditahan sementara hingga sesi opname selesai/ditolak.
4. **Respons Sistem Setelahnya:** Selisih fisik vs sistem serta dampak nilai HPP terhitung otomatis, stok disesuaikan secara atomik di Buku Besar Stok, dan status Freeze gudang dibuka kembali.

---

### Slide 10 — Langkah 8: Memeriksa Riwayat Mutasi Stok (Buku Besar) & Ekspor CSV

- **Nama Layar / Halaman:** Halaman Riwayat Mutasi Stok (Immutable Stock Ledger) (`/inventory/ledger`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-8.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Filter Gudang, Jenis Mutasi (IN/OUT/TRANSFER/ADJUSTMENT), Referensi, Rentang Tanggal (Dari – Sampai), kolom cari Batch/Dokumen, dan tombol 'Ekspor CSV'
- **Posisi / Label di Layar:** Baris filter atas dan tombol kanan atas pada /inventory/ledger
- **Arah & Tujuan Panah:** Panah biru menyorot filter Rentang Tanggal (1) dan tombol 'Ekspor CSV' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Riwayat Mutasi Stok'. Saring berdasarkan Gudang, Jenis Transaksi, Nomor Batch, atau Rentang Tanggal untuk melacak jejak pergerakan barang (Saldo Awal → Perubahan → Saldo Akhir → Nama Petugas). Klik 'Ekspor CSV' untuk mengunduh laporan audit.
2. **Contoh Input:** Gudang: Gudang Utama | Tanggal: 2026-12-01 s/d 2026-12-16
3. **Validasi / Peringatan:** Seluruh catatan Buku Besar bersifat permanen (tidak dapat diedit atau dihapus siapa pun) untuk menjamin akuntabilitas audit.
4. **Respons Sistem Setelahnya:** Tabel & file CSV menampilkan riwayat mutasi sinkron 100% sesuai filter aktif.

---

### Slide 11 — Langkah 9: Menangani Peringatan Kadaluwarsa & Aksi Cepat Karantina ke Bad Stock

- **Nama Layar / Halaman:** Halaman Peringatan Kadaluwarsa (Expiry Alerts FEFO) (`/inventory/expiry-alerts`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-06-langkah-9.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Filter Gudang, Ambang Batas Hari (90/60/30 hr), Tingkat Urgensi (EXPIRED/CRITICAL/WARNING/NOTICE), tombol 'Cetak'/'Ekspor CSV', dan tombol merah 'Karantina ke Bad Stock' di baris batch
- **Posisi / Label di Layar:** Header filter & kolom Aksi tabel pada /inventory/expiry-alerts
- **Arah & Tujuan Panah:** Panah merah mengarah ke tombol 'Karantina ke Bad Stock' dan tombol konfirmasi 'Pindahkan ke Bad Stock' di modal

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Peringatan Kadaluwarsa' untuk memantau batch yang sudah kedaluwarsa atau kritis. Untuk batch EXPIRED/rusak, klik tombol 'Karantina ke Bad Stock', pilih gudang tujuan bertipe BAD_STOCK, tulis alasannya, lalu klik 'Pindahkan ke Bad Stock'.
2. **Contoh Input:** Batch: LOT-SUSU-EXP | Tujuan: Gudang Karantina Jakarta (BAD_STOCK) | Alasan: Melewati tanggal kedaluwarsa
3. **Validasi / Peringatan:** Sistem hanya mengizinkan pemindahan ke gudang bertipe BAD_STOCK dan menjaga jumlah tidak melebihi stok bebas tersedia.
4. **Respons Sistem Setelahnya:** Batch kedaluwarsa langsung keluar dari stok siap jual (tercatat sebagai mutasi QRN di Buku Besar) dan masuk ke gudang karantina.

---
