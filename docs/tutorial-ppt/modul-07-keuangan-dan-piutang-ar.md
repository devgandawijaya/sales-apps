# Modul 07: Keuangan & Piutang Usaha (Finance & AR)

> **Deck PPTX Terkait:** [`pptx/Modul_07_Keuangan_dan_Piutang_AR.pptx`](./pptx/Modul_07_Keuangan_dan_Piutang_AR.pptx)  
> **Total Slide:** 10 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 8 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 07: Keuangan & Piutang Usaha (Finance & AR) |
| **Judul Panduan / Demo** | Panduan Penerbitan Faktur Pajak, Tanda Terima Tukar Faktur, Pembayaran FIFO/Manual, Kliring & Giro Tolak, Credit Note & Rebate MT |
| **Target Role User** | Staf Billing & Faktur, Staf Piutang (AR), Debt Collector, Finance Controller, Pemilik Perusahaan |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Mengelola siklus penagihan dan penerimaan kas perusahaan secara tertib: menerbitkan Faktur Penjualan & NSFP Pajak dari Surat Jalan, memantau Jadwal Penuaan Piutang (AR Aging), mencatat pelunasan Tunai/Transfer/Giro, menangani Giro Cair maupun Giro Tolak, menerbitkan Credit Note, serta merealisasikan Rebate Modern Trade.

### Daftar Sub-Fitur / Halaman
- Ringkasan AR Aging Schedule & Ekspor CSV (/finance) — pengelompokan piutang 0–30, 31–60, 61–90, >90 hari
- Faktur Penjualan & Pajak (/finance/invoices/create, /{id}, /print, /void) — auto-nomor & NSFP, cetak faktur & void aman
- Tanda Terima Tukar Faktur (/finance/invoices/exchange-receipt) — cetak dokumen kontra-bon penagihan lapangan
- Pembayaran & Bilyet Giro (/finance/payments/create, /clear-giro, /bounce-giro) — alokasi FIFO otomatis atau manual per faktur + penanganan giro gagal cair
- Credit Note (Potongan Piutang) & Realisasi Off-Invoice Rebate MT (/finance) — pemotongan tagihan dari retur/rebate

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Surat Jalan (Delivery Order) sudah berstatus DELIVERED (Sudah Diterima pelanggan).
2. Untuk Rebate MT: pelanggan Modern Trade memiliki kontrak MTA aktif dengan tarif off-invoice rebate > 0%.

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Menerbitkan Faktur Penjualan & Nomor Seri Faktur Pajak (NSFP)

- **Nama Layar / Halaman:** Formulir Penerbitan Faktur Penjualan & Pajak (`/finance/invoices/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '+ Terbitkan Faktur' di /finance, dropdown '1. Pilih Surat Jalan (Delivery Order)', bagian '2. Rincian Tanggal & Ketentuan Faktur', dan tombol submit biru
- **Posisi / Label di Layar:** Formulir /finance/invoices/create
- **Arah & Tujuan Panah:** Panah biru menunjuk pilihan Surat Jalan DELIVERED (1) dan tombol Terbitkan Faktur di bawah (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Faktur & Tagihan Piutang' → klik '+ Terbitkan Faktur'. Pilih Surat Jalan yang telah diterima pelanggan, periksa tanggal faktur & jatuh tempo (otomatis dihitung dari TOP pelanggan), lalu klik tombol terbitkan.
2. **Contoh Input:** Surat Jalan: DO-B1-202612-0001 | Tanggal Faktur: Hari ini | TOP: 14 hari
3. **Validasi / Peringatan:** Satu Surat Jalan hanya dapat diterbitkan satu Faktur aktif agar tidak terjadi tagihan ganda.
4. **Respons Sistem Setelahnya:** Faktur terbit dengan nomor otomatis (INV-B1-YYYYMM-0001) dan NSFP Pajak (010.000-YY.XXXXXXXX) berstatus UNPAID.

---

### Slide 4 — Langkah 2: Mencetak Faktur, Mencetak Tanda Terima Tukar Faktur & Pembatalan (Void)

- **Nama Layar / Halaman:** Halaman Detail Faktur & Cetak Tanda Terima Tukar Faktur (`/finance/invoices/{id} & /finance/invoices/exchange-receipt`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Cetak Faktur' & 'Batalkan (Void)' pada /finance/invoices/{id}, serta form 'Cetak Tanda Terima Tukar Faktur' di halaman /finance
- **Posisi / Label di Layar:** Header kanan atas halaman detail faktur dan seksi Tukar Faktur di /finance
- **Arah & Tujuan Panah:** Panah hijau menunjuk 'Cetak Faktur' (1) dan panah merah menunjuk 'Batalkan (Void)' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka detail faktur lalu klik 'Cetak Faktur' untuk mencetak dokumen tagihan. Untuk penagihan Modern Trade/lapangan, buka seksi 'Tanda Terima Tukar Faktur' di /finance, pilih pelanggan/faktur lalu klik '🖨️ Cetak Tanda Terima'. Bila ada kesalahan penerbitan, klik 'Void' dengan mengisi alasan wajib.
2. **Contoh Input:** Tukar Faktur: Supermarket Makmur (2 faktur terbuka) | Void Alasan: Koreksi alamat faktur pajak
3. **Validasi / Peringatan:** Faktur yang sudah memiliki pembayaran (sebagian/lunas) atau bilyet giro aktif TIDAK DAPAT di-void demi integritas buku piutang.
4. **Respons Sistem Setelahnya:** Dokumen cetak terbuka rapi siap print; jika di-void, saldo tagihan menjadi 0 dan kredit pelanggan otomatis dipulihkan.

---

### Slide 5 — Langkah 3: Mencatat Pembayaran Pelanggan (Alokasi Otomatis FIFO atau Manual Per Faktur)

- **Nama Layar / Halaman:** Formulir Pencatatan Pembayaran Pelanggan (`/finance/payments/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Dropdown Cabang & Pelanggan, Metode Pembayaran (CASH / BANK_TRANSFER / GIRO), Nominal Bayar, pilihan Mode Alokasi (FIFO Otomatis vs Manual Pilih Faktur), serta detail Bank/No. Giro & Jatuh Tempo Giro
- **Posisi / Label di Layar:** Formulir utama /finance/payments/create
- **Arah & Tujuan Panah:** Panah biru menunjuk Metode Pembayaran (1), pilihan Mode Alokasi FIFO/Manual (2), dan tombol Simpan Pembayaran (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Dari halaman Keuangan klik '+ Catat Pembayaran'. Pilih Pelanggan, Metode Pembayaran, dan masukkan Nominal Bayar. Pilih alokasi otomatis FIFO (memotong faktur tertua lebih dulu) atau pilih faktur spesifik secara manual. Untuk GIRO, wajib isi Nama Bank, Nomor Warkat Giro, dan Tanggal Jatuh Tempo Giro.
2. **Contoh Input:** Pelanggan: Toko Berkah | Metode: BANK_TRANSFER (BCA) | Nominal: Rp 2.500.000 | Alokasi: Manual ke INV-B1-202612-0001
3. **Validasi / Peringatan:** Untuk metode CASH, detail bank otomatis dikosongkan. Sistem menolak pembayaran melebihi total tagihan terbuka pelanggan (anti-overpayment).
4. **Respons Sistem Setelahnya:** Pembayaran Tunai/Transfer langsung memotong sisa tagihan faktur (PARTIAL/PAID) dan memulihkan plafon kredit. Pembayaran GIRO berstatus PENDING hingga dikliringkan.

---

### Slide 6 — Langkah 4: Melakukan Kliring Bilyet Giro Cair (Cleared)

- **Nama Layar / Halaman:** Halaman Keuangan — Seksi Riwayat Pembayaran & Rekonsiliasi Kas (`/finance`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol hijau 'Cairkan Giro' pada baris pembayaran berstatus GIRO PENDING
- **Posisi / Label di Layar:** Kolom Aksi pada tabel Riwayat Pembayaran di /finance
- **Arah & Tujuan Panah:** Panah hijau mengarah langsung ke tombol 'Cairkan Giro'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Setelah dana warkat giro benar-benar masuk ke rekening bank perusahaan pada tanggal jatuh tempo, buka menu Keuangan, temukan baris giro berstatus PENDING, lalu klik tombol hijau 'Cairkan Giro'.
2. **Contoh Input:** Klik 'Cairkan Giro' pada nomor pembayaran PAY-B1-202612-0003
3. **Validasi / Peringatan:** Sebelum dicairkan, faktur terkait belum dianggap lunas agar laporan piutang tetap akurat.
4. **Respons Sistem Setelahnya:** Status giro menjadi CLEARED, sisa tagihan faktur terpotong/lunas (PAID), dan plafon kredit pelanggan langsung pulih kembali.

---

### Slide 7 — Langkah 5: Menangani Giro Tolak / Gagal Cair (Bounced Giro)

- **Nama Layar / Halaman:** Halaman Keuangan — Modal Tolak Warkat Giro (`/finance`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol merah 'Tolak Giro' di sebelah tombol Cairkan Giro, lalu modal 'Tolak Warkat Giro (Gagal Cair)' (dropdown Alasan & tombol 'Konfirmasi Giro Tolak')
- **Posisi / Label di Layar:** Tabel Riwayat Pembayaran & jendela modal merah di tengah layar /finance
- **Arah & Tujuan Panah:** Panah merah menunjuk tombol 'Tolak Giro' (1) lalu tombol 'Konfirmasi Giro Tolak' di modal (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Jika bank menolak pencairan giro (misal dana tidak cukup atau tanda tangan tidak sesuai), klik 'Tolak Giro', pilih alasan penolakan dari dropdown standar, lalu klik 'Konfirmasi Giro Tolak'.
2. **Contoh Input:** Alasan: DANA_TIDAK_CUKUP — Saldo rekening giro pelanggan kosong
3. **Validasi / Peringatan:** Giro yang sudah ditolak tidak dapat diproses ulang (pencegahan perhitungan ganda).
4. **Respons Sistem Setelahnya:** Status giro menjadi BOUNCED, tagihan faktur dikembalikan ke UNPAID/OVERDUE sesuai jatuh tempo, pemakaian kredit pelanggan disesuaikan kembali, dan peristiwa tercatat di Audit Log.

---

### Slide 8 — Langkah 6: Menerbitkan & Menerapkan Credit Note (Potongan Piutang)

- **Nama Layar / Halaman:** Halaman Keuangan — Seksi Credit Note & Tukar Faktur (`/finance`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Form 'Terbitkan Credit Note' (Pelanggan, Sumber: SALES_RETURN/MT_REBATE/MANUAL, Nominal, Faktur Tujuan) serta tombol 'Terapkan ke Faktur' pada Credit Note berstatus OPEN
- **Posisi / Label di Layar:** Bagian tengah bawah halaman /finance
- **Arah & Tujuan Panah:** Panah ungu menunjuk form penerbitan Credit Note (1) dan tombol 'Terapkan' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Untuk memotong tagihan faktur akibat retur penjualan atau potongan komersial, pilih Pelanggan, Sumber Credit Note, dan Nominal. Anda bisa langsung memilih Faktur tujuan agar otomatis terpotong, atau membiarkannya OPEN lalu menerapkannya kemudian.
2. **Contoh Input:** Pelanggan: Toko Berkah | Sumber: SALES_RETURN | Nominal: Rp 120.000 | Faktur: INV-B1-202612-0001
3. **Validasi / Peringatan:** Faktur tujuan wajib milik perusahaan dan pelanggan yang sama, serta nominal potongan tidak melebihi sisa tagihan.
4. **Respons Sistem Setelahnya:** Credit Note terbit (CN-B1-YYYYMM-0001), sisa piutang faktur berkurang otomatis, dan kredit pelanggan pulih sesuai potongan.

---

### Slide 9 — Langkah 7: Menghitung Akrual & Merealisasikan Off-Invoice Rebate Modern Trade

- **Nama Layar / Halaman:** Halaman Keuangan — Seksi Realisasi Off-Invoice Rebate MT (`/finance`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Input Bulan Periode (YYYY-MM), tombol ungu 'Hitung Akrual Rebate', serta tombol hijau 'Realisasikan (Settle)' pada tabel rebate
- **Posisi / Label di Layar:** Seksi 'Realisasi Off-Invoice Rebate Modern Trade (Kontrak MTA)' di /finance
- **Arah & Tujuan Panah:** Panah biru menunjuk tombol 'Hitung Akrual Rebate' (1) dan panah hijau menunjuk 'Realisasikan' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pilih periode bulan (mis. 2026-12) lalu klik 'Hitung Akrual Rebate' agar sistem menghitung nilai rabat otomatis dari total omset faktur pelanggan MT sesuai kontrak MTA aktif. Setelah diverifikasi, klik 'Realisasikan' (opsional pilih faktur untuk memotong tagihan langsung).
2. **Contoh Input:** Periode: 2026-12 → Kontrak Supermarket Makmur (2.5% x Rp 40.000.000 = Rp 1.000.000)
3. **Validasi / Peringatan:** Perhitungan bersifat idempoten per kontrak per bulan (aman dijalankan ulang tanpa duplikasi).
4. **Respons Sistem Setelahnya:** Status rebate berubah dari ACCRUED menjadi SETTLED dan potongan tagihan tercatat rapi.

---

### Slide 10 — Langkah 8: Memantau Jadwal Penuaan Piutang (AR Aging) & Ekspor Laporan CSV

- **Nama Layar / Halaman:** Halaman Keuangan — Jadwal Penuaan Piutang Usaha (`/finance & /finance/ar-aging/export`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-07-langkah-8.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** 4 Kartu Umur Piutang (0–30, 31–60, 61–90, >90 Hari) dan tombol 'Ekspor AR Aging (CSV)' di kanan atas
- **Posisi / Label di Layar:** Bagian paling atas halaman /finance
- **Arah & Tujuan Panah:** Panah oranye menyorot kartu Macet (>90 Hari) dan panah biru menunjuk tombol 'Ekspor AR Aging (CSV)'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pantau komposisi piutang jatuh tempo di 4 kartu aging untuk menentukan prioritas penagihan kolektor. Klik 'Ekspor AR Aging (CSV)' untuk mengunduh laporan rinci siap olah di Excel.
2. **Contoh Input:** Klik tombol 'Ekspor AR Aging (CSV)'
3. **Validasi / Peringatan:** Setiap hari pukul 00:10 sistem otomatis memperbarui faktur yang melewati jatuh tempo menjadi status OVERDUE.
4. **Respons Sistem Setelahnya:** File CSV AR Aging langsung terunduh berisi rincian faktur, pelanggan, jatuh tempo, hari keterlambatan, dan sisa saldo.

---
