# Modul 03: Katalog Produk, Kategori, Daftar Harga & Jadwal Kunjungan Toko

> **Deck PPTX Terkait:** [`pptx/Modul_03_Katalog_Produk_Harga_dan_Rute_Kunjungan.pptx`](./pptx/Modul_03_Katalog_Produk_Harga_dan_Rute_Kunjungan.pptx)  
> **Total Slide:** 10 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 8 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 03: Katalog Produk, Kategori, Daftar Harga & Jadwal Kunjungan Toko |
| **Judul Panduan / Demo** | Panduan Pengelolaan Master Produk Multi-UOM, Import Excel, Daftar Harga GT/MT & Rute Salesman |
| **Target Role User** | Admin Master Data, Manajer Produk, Supervisor Sales, Admin Sales, Salesman GT |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Menyediakan pusat pengelolaan barang dagangan (multi-satuan, pajak per SKU, barcode, gambar, promo bonus barang), kategori produk, daftar harga & diskon bertingkat per saluran GT/MT, serta jadwal kunjungan toko harian salesman berbasis GPS.

### Daftar Sub-Fitur / Halaman
- Kategori Produk (/categories) — pengelompokan produk khusus perusahaan & standar global
- Katalog Produk & Multi-UOM (/products) — CRUD produk, auto-SKU, auto-Barcode EAN-13, upload galeri, promo free goods, & import massal Excel
- Daftar Harga & Diskon (/price-lists) — harga per saluran (GT/MT/Wholesale/Retail), diskon majemuk (%1+%2+nominal), clone periode baru, approval & import Excel
- Jadwal Kunjungan Toko (/routes) — rute harian salesman, pemetaan toko, optimasi urutan GPS terdekat, pencatatan kunjungan & KPI Strike Rate / Effective Call

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Minimal sudah memiliki 1 Cabang dan 1 Kategori Produk aktif.
2. Untuk jadwal kunjungan: akun Salesman dan data Toko/Pelanggan (dengan koordinat GPS bila ingin memakai fitur optimasi rute & geofence).

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Menambahkan Kategori Produk Perusahaan

- **Nama Layar / Halaman:** Halaman Master Kategori Produk (`/categories`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Menu 'Kategori Produk' di sidebar, tombol biru '+ Tambah Kategori', lalu kolom 'Nama Kategori' & tombol 'Simpan'
- **Posisi / Label di Layar:** Pojok kanan atas halaman /categories dan jendela modal tengah
- **Arah & Tujuan Panah:** Panah merah mengarah ke '+ Tambah Kategori' (1) lalu tombol 'Simpan' di modal (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Kategori Produk', klik '+ Tambah Kategori'. Biarkan Kode Kategori kosong agar dibuat otomatis (CAT-001), isi Nama Kategori, lalu klik 'Simpan'.
2. **Contoh Input:** Kode: (kosongkan = otomatis) | Nama Kategori: Minuman Kemasan
3. **Validasi / Peringatan:** Kategori standar global bertanda 'Terkunci' agar aman; kategori khusus perusahaan dapat diubah/dihapus kapan saja.
4. **Respons Sistem Setelahnya:** Kategori baru tersimpan khusus untuk perusahaan Anda dan langsung muncul di pilihan formulir produk.

---

### Slide 4 — Langkah 2: Mendaftarkan Produk Baru dengan Auto-SKU, Barcode EAN-13 & Pajak Per-SKU

- **Nama Layar / Halaman:** Formulir Pendaftaran Produk Baru (`/products/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '↻ Auto-Generate' pada SKU, tombol '↻ Generate EAN-13' pada Barcode, dropdown Satuan Dasar, Kategori Pajak & upload Foto Utama
- **Posisi / Label di Layar:** Seksi 'Informasi Utama Produk' pada halaman /products/create
- **Arah & Tujuan Panah:** Panah biru menunjuk tautan '↻ Auto-Generate' (1), '↻ Generate EAN-13' (2), dan dropdown 'Satuan Dasar' (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka 'Katalog Produk & Satuan' lalu klik '+ Tambah Produk Baru'. Isi Nama Produk, klik '↻ Auto-Generate' untuk SKU dan '↻ Generate EAN-13' untuk Barcode, pilih Kategori, Satuan Dasar (mis. PCS), Harga Pokok (HPP), Kategori Pajak (PPN 11% / Bebas PPN), dan unggah foto produk.
2. **Contoh Input:** Nama: Teh Melati 350ml | SKU: PRD-CAT-2612-0001 | Satuan Dasar: BOTOL | HPP: 3200 | Pajak: PPN 11%
3. **Validasi / Peringatan:** Satuan dasar wajib dipilih dari daftar dropdown standar agar data tidak inkonsisten. Foto maksimal 2 MB (JPG/PNG/WEBP).
4. **Respons Sistem Setelahnya:** Data induk produk siap dilengkapi dengan satuan kemasan bertingkat (Multi-UOM).

---

### Slide 5 — Langkah 3: Mengatur Satuan Bertingkat (Multi-UOM) & Menyimpan Produk

- **Nama Layar / Halaman:** Formulir Produk — Seksi Satuan Bertingkat Tambahan (`/products/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Seksi 'Satuan Bertingkat Tambahan (Multi-UOM)', tombol '+ Tambah Satuan', dan tombol biru 'Simpan Produk' di bawah
- **Posisi / Label di Layar:** Bagian bawah formulir /products/create
- **Arah & Tujuan Panah:** Panah hijau menyorot baris konversi (mis. PAK = 6 BOTOL, KARTON = 4 PAK = 24 BOTOL) menuju tombol 'Simpan Produk'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Tambahkan satuan kemasan di atas satuan dasar (mendukung lebih dari 2 tingkat, misal KARTON → PAK → BOTOL) beserta faktor konversinya, lalu klik 'Simpan Produk'.
2. **Contoh Input:** Baris 1: PAK, Induk: BOTOL, Isi: 6 | Baris 2: KARTON, Induk: PAK, Isi: 4 (otomatis = 24 BOTOL)
3. **Validasi / Peringatan:** Faktor konversi minimal 2 dan nama satuan kemasan tidak boleh duplikat dalam 1 produk.
4. **Respons Sistem Setelahnya:** Produk tersimpan bersama seluruh satuan konversi dan gambarnya, lalu tampil di daftar Katalog Produk.

---

### Slide 6 — Langkah 4: Import Massal Produk via Excel & Mengatur Promo Bonus Barang

- **Nama Layar / Halaman:** Halaman Katalog Produk & Satuan (`/products`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Unduh Template Excel', tombol 'Import Excel', dan panel/modal 'Promo & Bonus Barang (Free Goods)'
- **Posisi / Label di Layar:** Baris tombol aksi kanan atas halaman /products
- **Arah & Tujuan Panah:** Panah oranye menunjuk 'Unduh Template Excel' (1), lalu 'Import Excel' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Untuk input puluhan/ratusan produk sekaligus, klik 'Unduh Template Excel', isi kolom sesuai contoh, lalu unggah file (.xlsx/.csv) lewat tombol Import. Untuk bonus barang (Beli X Gratis Y), tambahkan aturan pada panel Promo/Bundling.
2. **Contoh Input:** Promo: Beli 10 KARTON Teh Melati → Gratis 1 PAK (berlaku otomatis saat membuat Sales Order)
3. **Validasi / Peringatan:** Baris dengan SKU sudah ada akan diperbarui (upsert); baris yang salah format dilaporkan per nomor baris tanpa menggagalkan baris valid.
4. **Respons Sistem Setelahnya:** Ringkasan jumlah baris berhasil ditambah/diperbarui dan daftar peringatan (jika ada) langsung ditampilkan.

---

### Slide 7 — Langkah 5: Membuat Daftar Harga Baru Berdasarkan Saluran (GT / MT)

- **Nama Layar / Halaman:** Formulir Buat Daftar Harga Baru (`/price-lists/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Nama Daftar Harga', tombol 'Generate Otomatis' pada Kode Daftar Harga, dropdown 'Saluran Distribusi', dan tanggal berlaku
- **Posisi / Label di Layar:** Kartu formulir utama /price-lists/create
- **Arah & Tujuan Panah:** Panah biru menunjuk tautan 'Generate Otomatis' (1), dropdown Saluran (2), dan tombol Simpan di bawah (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Daftar Harga & Diskon', klik '+ Buat Daftar Harga Baru'. Isi Nama Daftar Harga, biarkan Kode kosong atau klik 'Generate Otomatis', pilih Saluran (GT / MT / WHOLESALE / RETAIL), pilih Mata Uang (IDR), tentukan tanggal berlaku, lalu simpan.
2. **Contoh Input:** Nama: Harga GT Jabodetabek Q1 2026 | Kode: PL-GT-2612-001 | Saluran: GT | Berlaku: 2026-01-01
3. **Validasi / Peringatan:** Kode daftar harga unik per perusahaan dan tanggal berakhir (jika diisi) tidak boleh lebih awal dari tanggal mulai.
4. **Respons Sistem Setelahnya:** Header Daftar Harga berhasil dibuat dan diarahkan ke halaman detail untuk mengisi item harga.

---

### Slide 8 — Langkah 6: Mengisi Harga Item, Diskon Bertingkat, Clone & Persetujuan Harga

- **Nama Layar / Halaman:** Halaman Detail Daftar Harga (`/price-lists/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Form 'Tambah Item Harga' (Produk, Satuan, Min Qty, Harga Satuan, Diskon %1, Diskon %2, Diskon Nominal), tombol 'Import Excel', tombol 'Duplikat / Clone', dan tombol 'Ajukan / Setujui'
- **Posisi / Label di Layar:** Bagian atas (aksi header) dan panel kiri/bawah (tambah item) pada /price-lists/{id}
- **Arah & Tujuan Panah:** Panah hijau menunjuk kolom Diskon %1 + %2 + Nominal dan panah biru menunjuk tombol 'Setujui'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pilih Produk & Satuan, masukkan Min Qty, Harga Satuan, serta diskon bertingkat (jika ada), lalu simpan item. Anda juga dapat mengimpor item massal via Excel atau menyalin daftar harga ke periode baru dengan tombol Clone. Setelah lengkap, ajukan dan setujui daftar harga agar aktif digunakan.
2. **Contoh Input:** Produk: Teh Melati | Satuan: KARTON | Min Qty: 5 | Harga: 85.000 | Diskon 1: 5% | Diskon 2: 2% | Nominal: 1.000
3. **Validasi / Peringatan:** Satuan yang dipilih harus milik produk terkait; harga net efektif dihitung otomatis secara bertingkat.
4. **Respons Sistem Setelahnya:** Item harga tampil beserta Harga Net Efektif, dan setelah disetujui langsung otomatis dipakai pada Penawaran & Sales Order.

---

### Slide 9 — Langkah 7: Membuat Jadwal Rute Salesman & Memetakan Toko Kunjungan

- **Nama Layar / Halaman:** Halaman Jadwal Kunjungan Toko (Beat Plan) (`/routes`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '+ Buat Rute Baru', modal 'Tambah Rute' (tautan 'Auto' Kode Rute, Cabang, Salesman, Hari, Frekuensi), dan tombol '+ Tambah Toko ke Rute'
- **Posisi / Label di Layar:** Header kanan atas dan kartu tiap rute di halaman /routes
- **Arah & Tujuan Panah:** Panah merah menunjuk '+ Buat Rute Baru' (1), lalu tombol '+ Tambah Toko' di dalam kartu rute (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Jadwal Kunjungan Toko', klik '+ Buat Rute Baru'. Klik 'Auto' pada Kode Rute (atau kosongkan), pilih Cabang, Salesman, Hari Kunjungan, dan Frekuensi (Mingguan/2 Mingguan/Bulanan), lalu simpan. Selanjutnya, tambahkan daftar toko beserta nomor urutannya ke dalam rute tersebut.
2. **Contoh Input:** Kode: RT-JKT-MON-001 | Nama: Rute Pasar Minggu | Salesman: Andi | Hari: SENIN | Frekuensi: WEEKLY
3. **Validasi / Peringatan:** Salesman, cabang, dan toko yang dipetakan harus berasal dari perusahaan yang sama.
4. **Respons Sistem Setelahnya:** Rute tampil lengkap dengan daftar toko yang dijadwalkan serta ringkasan KPI Kunjungan (Target vs Aktual).

---

### Slide 10 — Langkah 8: Mengoptimalkan Urutan GPS & Mencatat Kunjungan Lapangan

- **Nama Layar / Halaman:** Halaman Jadwal Kunjungan Toko — Optimasi GPS & Form Check-In (`/routes`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-03-langkah-8.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Optimasi Urutan GPS' di kartu rute dan tombol 'Catat Kunjungan Toko' (status VISITED / NOT_VISITED / SKIP, centang Kunjungan Di Luar Rute, koordinat GPS)
- **Posisi / Label di Layar:** Sudut kanan kartu rute dan panel/modal Catat Kunjungan di /routes
- **Arah & Tujuan Panah:** Panah oranye menunjuk 'Optimasi Urutan GPS' (1) dan panah hijau menunjuk form 'Catat Kunjungan' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik 'Optimasi Urutan GPS' agar sistem mengurutkan toko berdasarkan jarak terdekat. Saat mencatat kunjungan, pilih Toko, status (Dikunjungi / Toko Tutup / Lewati), alasan jika tidak ada order + tanggal jadwal ulang, serta koordinat GPS.
2. **Contoh Input:** Toko: Toko Berkah | Status: VISITED | Ada Order: Ya | GPS: -6.2000, 106.8166
3. **Validasi / Peringatan:** Kunjungan di luar rute (Unplanned Visit) wajib berada dalam radius geofence maksimal 50 meter dari koordinat toko.
4. **Respons Sistem Setelahnya:** Kunjungan tercatat di riwayat dan KPI Strike Rate serta Effective Call salesman langsung diperbarui.

---
