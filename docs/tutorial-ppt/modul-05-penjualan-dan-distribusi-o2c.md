# Modul 05: Penjualan & Distribusi (Order-to-Cash)

> **Deck PPTX Terkait:** [`pptx/Modul_05_Penjualan_dan_Distribusi_O2C.pptx`](./pptx/Modul_05_Penjualan_dan_Distribusi_O2C.pptx)  
> **Total Slide:** 11 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 9 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 05: Penjualan & Distribusi (Order-to-Cash) |
| **Judul Panduan / Demo** | Panduan Lengkap Penawaran Harga, Sales Order Multi-Item, Persetujuan, Surat Jalan, Retur & Target Sales |
| **Target Role User** | Salesman GT, Key Account Manager (MT), Admin Sales, Manajer Cabang, Dispatcher Gudang |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Mengatur seluruh siklus penjualan dari awal sampai akhir (Order-to-Cash): mulai dari pembuatan Surat Penawaran Harga, pencatatan Sales Order GT/MT multi-item, persetujuan kredit & komersial, pengiriman barang via Surat Jalan penuh/parsial, penanganan Retur Penjualan, hingga evaluasi Target & Leaderboard Salesman.

### Daftar Sub-Fitur / Halaman
- Surat Penawaran Harga (/quotations) — penawaran multi-item dengan pajak per-SKU & konversi 1-klik ke SO
- Pesanan Penjualan (/sales-orders) — multi-item, diskon majemuk, free goods otomatis, pembatalan SO & ekspor CSV
- Persetujuan Pesanan (/sales-approvals) — approval/reject dengan proteksi faktur menunggak & plafon kredit efektif
- Surat Jalan Pengiriman (/delivery-orders) — kirim penuh/parsial, penugasan sopir/kendaraan, konfirmasi terima & cetak
- Retur Penjualan (/sales-returns) — retur multi-item Good Stock / Bad Stock + persetujuan/penolakan
- Target Penjualan & Leaderboard (/sales-targets) — target bulanan salesman & peringkat pencapaian

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Master Produk + Satuan, Daftar Harga aktif, Data Pelanggan, dan Stok tersedia di Gudang asal.

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Membuat Surat Penawaran Harga (Sales Quotation)

- **Nama Layar / Halaman:** Formulir Buat Penawaran Harga (`/quotations/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Dropdown Cabang, Pelanggan, Tanggal Berlaku, baris item (Produk, Satuan, Qty, Harga/Diskon), tombol '+ Tambah Baris', dan tombol Simpan
- **Posisi / Label di Layar:** Formulir utama halaman /quotations/create
- **Arah & Tujuan Panah:** Panah biru menunjuk pilihan Pelanggan (1), baris item produk (2), dan tombol Simpan di kanan bawah (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Surat Penawaran Harga' → klik '+ Buat Penawaran Baru'. Pilih Cabang & Pelanggan, tentukan tanggal berlaku (expiry date), tambahkan satu atau beberapa produk beserta satuan & qty, lalu simpan.
2. **Contoh Input:** Pelanggan: Supermarket Makmur | Berlaku s/d: +14 hari | Item: 10 KARTON Susu UHT + 5 KARTON Teh Melati
3. **Validasi / Peringatan:** Pajak dihitung otomatis sesuai tarif pajak masing-masing SKU (PPN / Bebas PPN). Satuan wajib milik produk terkait.
4. **Respons Sistem Setelahnya:** Penawaran harga tersimpan dengan nomor otomatis (QUO-B1-YYYYMM-0001) dan harga dibekukan sesuai penawaran.

---

### Slide 4 — Langkah 2: Mengonversi Penawaran Harga Menjadi Sales Order (1-Klik)

- **Nama Layar / Halaman:** Halaman Detail Penawaran Harga (`/quotations/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Konversi ke Sales Order' di header kanan atas, lalu modal pemilihan Gudang Pengirim
- **Posisi / Label di Layar:** Pojok kanan atas halaman /quotations/{id} dan modal 'Konversi ke Sales Order'
- **Arah & Tujuan Panah:** Panah hijau mengarah ke tombol 'Konversi ke Sales Order' (1) lalu dropdown Gudang di modal (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka detail penawaran yang telah disetujui pelanggan, klik 'Konversi ke Sales Order', pilih Gudang pengirim barang, lalu konfirmasi.
2. **Contoh Input:** Gudang Pengirim: Gudang Utama Jakarta
3. **Validasi / Peringatan:** Penawaran yang sudah kedaluwarsa, ditolak, atau sudah pernah dikonversi otomatis diblokir agar tidak ganda.
4. **Respons Sistem Setelahnya:** Sistem membuat Sales Order baru dengan harga persis seperti penawaran dan langsung mengunci reservasi stok FEFO.

---

### Slide 5 — Langkah 3: Membuat Pesanan Penjualan (Sales Order) Langsung — Multi-Item GT/MT

- **Nama Layar / Halaman:** Formulir Buat Pesanan Penjualan Baru (`/sales-orders/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Pilihan Cabang, Pelanggan, Gudang, Tipe Order (Taking Order / Kanvas / Modern Trade PO), kolom 'Nomor PO MT', tabel Multi-Item, dan tombol Simpan
- **Posisi / Label di Layar:** Formulir utama /sales-orders/create
- **Arah & Tujuan Panah:** Panah merah menyorot kolom 'Nomor PO MT' (khusus pelanggan MT) dan tombol '+ Tambah Item' untuk multi-produk

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik '+ Buat Pesanan Baru' di sidebar. Pilih Cabang, Pelanggan, Gudang, dan Tipe Order. Untuk pelanggan Modern Trade, wajib isi Nomor PO resmi pelanggan. Tambahkan 1 atau lebih baris produk (Produk, Satuan, Qty, Diskon), lalu klik Simpan.
2. **Contoh Input:** Pelanggan: Toko Berkah (GT) | Tipe: TAKING_ORDER | Item 1: 10 KARTON Susu UHT | Item 2: 5 DUS Biskuit
3. **Validasi / Peringatan:** Nomor PO MT tidak boleh duplikat untuk pelanggan yang sama. Jika memenuhi syarat promo, item bonus (Free Goods) otomatis ditambahkan dengan harga Rp 0.
4. **Respons Sistem Setelahnya:** Sales Order terbentuk (SO-GT-1-YYYYMMDD-0001) berstatus PENDING_APPROVAL dengan stok FEFO ter-reservasi.

---

### Slide 6 — Langkah 4: Menyetujui atau Menolak Pesanan di Antrean Approval

- **Nama Layar / Halaman:** Halaman Persetujuan Pesanan Penjualan (`/sales-approvals`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Filter Cabang & Tanggal di atas, lalu tombol hijau 'Setujui' dan tombol merah 'Tolak' (dengan kolom alasan wajib) di baris tiap pesanan
- **Posisi / Label di Layar:** Tabel antrean halaman /sales-approvals
- **Arah & Tujuan Panah:** Panah hijau menunjuk 'Setujui' dan panah merah menunjuk 'Tolak' pada baris SO berstatus PENDING_APPROVAL

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Manajer Cabang / Supervisor membuka menu 'Persetujuan Pesanan', memeriksa nilai pesanan, sisa plafon kredit efektif (termasuk override aktif), dan status tunggakan pelanggan, lalu klik 'Setujui' atau 'Tolak' dengan mengisi alasan penolakan.
2. **Contoh Input:** Aksi: Klik 'Setujui' (atau klik 'Tolak' dengan alasan: 'Diskon melebihi batas kebijakan cabang')
3. **Validasi / Peringatan:** Jika pelanggan memiliki faktur menunggak melewati masa tenggang (>7 hari overdue) atau melewati plafon kredit efektif, sistem otomatis memblokir persetujuan.
4. **Respons Sistem Setelahnya:** Jika disetujui, status SO menjadi APPROVED dan siap dibuatkan Surat Jalan. Jika ditolak, reservasi stok & kredit pelanggan otomatis dikembalikan.

---

### Slide 7 — Langkah 5: Membatalkan SO (Sebelum Kirim) & Ekspor Daftar SO ke CSV

- **Nama Layar / Halaman:** Halaman Detail SO & Daftar Pesanan Penjualan (`/sales-orders & /sales-orders/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Batalkan Pesanan (Cancel SO)' di halaman detail SO, serta tombol 'Ekspor CSV' di kanan atas halaman daftar /sales-orders
- **Posisi / Label di Layar:** Header detail /sales-orders/{id} dan filter daftar /sales-orders
- **Arah & Tujuan Panah:** Panah oranye menunjuk tombol 'Batalkan Pesanan' dan panah biru menunjuk 'Ekspor CSV'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Jika SO yang sudah disetujui batal dikirim (dan belum memiliki Surat Jalan aktif), buka detail SO lalu klik 'Batalkan Pesanan' dan tulis alasannya. Untuk pelaporan Excel, atur filter Tanggal/Cabang/Saluran di daftar SO lalu klik 'Ekspor CSV'.
2. **Contoh Input:** Alasan Pembatalan: Pelanggan meminta penjadwalan ulang bulan depan
3. **Validasi / Peringatan:** SO yang sudah memiliki Surat Jalan aktif tidak dapat dibatalkan langsung (harus melalui alur retur setelah pengiriman).
4. **Respons Sistem Setelahnya:** Status SO berubah menjadi CANCELLED, stok reservasi & kredit dilepas penuh. File CSV berisi kolom lengkap termasuk Nomor PO MT dan Nama Salesman.

---

### Slide 8 — Langkah 6: Membuat Surat Jalan Pengiriman (Penuh atau Parsial Per Item)

- **Nama Layar / Halaman:** Formulir Buat Surat Jalan Pengiriman (`/delivery-orders/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Dropdown 'Pilih Sales Order (APPROVED)', input 'Qty Dikirim' per baris item (bisa parsial), kolom 'Nama Sopir', 'Pelat Kendaraan', 'Tipe Pengiriman', dan tombol 'Terbitkan Surat Jalan'
- **Posisi / Label di Layar:** Formulir /delivery-orders/create
- **Arah & Tujuan Panah:** Panah biru menunjuk kolom Qty Dikirim (1), Nama Sopir & Pelat Nomor (2), dan tombol Submit (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Surat Jalan Pengiriman' → klik '+ Buat Surat Jalan'. Pilih SO berstatus APPROVED, sesuaikan jumlah kirim tiap barang (penuh atau parsial bila dikirim bertahap), isi Nama Sopir & Pelat Kendaraan, lalu terbitkan Surat Jalan.
2. **Contoh Input:** SO: SO-GT-1-... | Qty Kirim: 6 dari 10 KARTON (parsial) | Sopir: Budi | Pelat: B 9482 SXZ
3. **Validasi / Peringatan:** Jumlah kirim tidak boleh melebihi sisa kuantitas pesanan yang belum dikirim; stok diambil berurutan FEFO (kedaluwarsa terdekat lebih dulu).
4. **Respons Sistem Setelahnya:** Surat Jalan terbit (DO-B1-YYYYMM-0001), stok gudang berkurang tercatat di Buku Besar Stok, dan sisa qty SO tetap terbuka untuk pengiriman tahap berikutnya.

---

### Slide 9 — Langkah 7: Mencetak Surat Jalan & Mengonfirmasi Penerimaan Barang di Toko

- **Nama Layar / Halaman:** Halaman Detail Surat Jalan Pengiriman (`/delivery-orders/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Cetak Surat Jalan' di kanan atas, tombol 'Berangkatkan Armada', serta form 'Konfirmasi Barang Diterima' (Nama Penerima) di bagian bawah
- **Posisi / Label di Layar:** Header & panel konfirmasi pada /delivery-orders/{id}
- **Arah & Tujuan Panah:** Panah hijau menunjuk 'Cetak Surat Jalan' (1) dan tombol 'Konfirmasi Diterima' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik 'Cetak Surat Jalan' untuk mencetak dokumen pengantar resmi bagi sopir. Setelah barang sampai dan ditandatangani toko, isi Nama Penerima pada form konfirmasi lalu klik 'Konfirmasi Diterima'.
2. **Contoh Input:** Nama Penerima: Pak Joko (Pemilik Toko)
3. **Validasi / Peringatan:** Hanya Surat Jalan berstatus DELIVERED (Sudah Diterima) yang dapat diterbitkan Faktur Penjualan oleh tim Keuangan.
4. **Respons Sistem Setelahnya:** Status Surat Jalan menjadi DELIVERED beserta waktu terima, dan dokumen langsung siap ditagihkan pada Modul Keuangan.

---

### Slide 10 — Langkah 8: Mencatat & Memproses Retur Penjualan Multi-Item (Approve / Reject)

- **Nama Layar / Halaman:** Formulir Buat Retur & Halaman Detail Retur Penjualan (`/sales-returns/create & /sales-returns/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-8.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Pilihan Tipe Retur (GOOD_STOCK / BAD_STOCK_EXPIRED / BAD_STOCK_DAMAGED), baris multi-item, lalu tombol 'Setujui Retur' dan 'Tolak Retur' di halaman detail
- **Posisi / Label di Layar:** Formulir /sales-returns/create dan header /sales-returns/{id}
- **Arah & Tujuan Panah:** Panah oranye menunjuk Tipe Retur (1) dan tombol 'Setujui Retur' / 'Tolak Retur' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Pengembalian Barang (Retur)' → klik '+ Buat Retur'. Pilih Pelanggan, Gudang tujuan, Tipe Retur (Barang Bagus atau Rusak/Kedaluwarsa), masukkan 1 atau lebih item beserta nomor batch & alasan, lalu simpan. Supervisor kemudian meninjau di halaman detail untuk menyetujui atau menolak retur.
2. **Contoh Input:** Tipe: BAD_STOCK_DAMAGED | Item: 1 KARTON Susu UHT | Alasan: Kemasan penyok saat pengiriman
3. **Validasi / Peringatan:** Retur Bad Stock otomatis diarahkan ke gudang karantina (BAD_STOCK) agar tidak tercampur stok siap jual. Penolakan retur wajib mengisi alasan.
4. **Respons Sistem Setelahnya:** Saat disetujui, stok bertambah di gudang sesuai kondisi (Good/Bad Stock) di Buku Besar Stok dan dapat dijadikan dasar Credit Note di Keuangan.

---

### Slide 11 — Langkah 9: Menetapkan Target Penjualan Bulanan & Memantau Leaderboard Salesman

- **Nama Layar / Halaman:** Halaman Target Penjualan & Leaderboard Salesman (`/sales-targets`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-05-langkah-9.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Filter Bulan Periode, tombol '+ Tetapkan Target', dan tabel '🏆 Peringkat Salesman Terbaik (Leaderboard)'
- **Posisi / Label di Layar:** Header kanan atas dan tabel utama /sales-targets
- **Arah & Tujuan Panah:** Panah biru menunjuk '+ Tetapkan Target' (1) dan kolom Persentase Pencapaian di tabel Leaderboard (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Target Penjualan Sales', pilih bulan periode. Klik '+ Tetapkan Target' untuk mengatur target omset Rupiah dan target pelanggan baru per salesman, lalu pantau peringkat real-time pada tabel Leaderboard.
2. **Contoh Input:** Salesman: Andi | Periode: 2026-12 | Target Omset: Rp 150.000.000 | Target Toko Baru: 10
3. **Validasi / Peringatan:** Capaian omset dihitung otomatis dari Sales Order terverifikasi pada bulan berjalan.
4. **Respons Sistem Setelahnya:** Leaderboard menampilkan peringkat salesman, total order, omset riil, persentase pencapaian, dan rasio konversi penawaran.

---
