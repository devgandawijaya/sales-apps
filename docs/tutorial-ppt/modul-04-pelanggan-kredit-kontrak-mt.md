# Modul 04: Data Pelanggan, Plafon Kredit & Kontrak Modern Trade (MTA)

> **Deck PPTX Terkait:** [`pptx/Modul_04_Data_Pelanggan_Kredit_dan_Kontrak_MT.pptx`](./pptx/Modul_04_Data_Pelanggan_Kredit_dan_Kontrak_MT.pptx)  
> **Total Slide:** 8 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 6 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 04: Data Pelanggan, Plafon Kredit & Kontrak Modern Trade (MTA) |
| **Judul Panduan / Demo** | Panduan Registrasi Toko GT/MT, Pengaturan Plafon Kredit, Kontrak MTA & Kenaikan Limit Sementara |
| **Target Role User** | Admin Sales, Salesman GT, Key Account Manager (MT), Manajer Cabang, Tim Keuangan |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Mengelola seluruh basis data toko tradisional (General Trade) dan jaringan ritel modern (Modern Trade), mengendalikan batas kredit agar piutang tetap sehat, mencatat kontrak dagang MTA, serta menyediakan alur persetujuan kenaikan plafon kredit sementara saat musim ramai.

### Daftar Sub-Fitur / Halaman
- Direktori Pelanggan & Filter (/customers) — pencarian cepat, filter saluran GT/MT & cabang, indikator pemanfaatan plafon kredit
- Registrasi & Edit Pelanggan (/customers/create & /edit) — data toko, koordinat GPS/geofence, tipe pembayaran, TOP, daftar harga khusus, & kontrak MTA
- Profil Pelanggan & Riwayat Transaksi (/customers/{id}) — rekap order, faktur, histori perubahan plafon kredit
- Pengajuan & Persetujuan Temporary Credit Override — kenaikan limit sementara dengan masa berlaku otomatis kedaluwarsa

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Cabang distribusi sudah terdaftar.
2. Daftar Harga GT/MT sebaiknya sudah dibuat agar dapat langsung dihubungkan ke pelanggan.

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Mencari & Memantau Rasio Kredit di Direktori Pelanggan

- **Nama Layar / Halaman:** Halaman Direktori Pelanggan Distribusi (`/customers`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** 4 Kartu Ringkasan (Total, GT, MT, Total Plafon), kolom pencarian, filter Saluran/Cabang, dan tombol biru '+ Tambah Pelanggan Baru'
- **Posisi / Label di Layar:** Bagian atas halaman /customers
- **Arah & Tujuan Panah:** Panah merah menunjuk tombol '+ Tambah Pelanggan Baru' di kanan atas dan bilah pemanfaatan kredit di tabel

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Data Pelanggan & Kredit'. Gunakan kolom pencarian atau filter Saluran (GT/MT) dan Cabang untuk menemukan toko. Pantau kolom 'Pemanfaatan' untuk melihat persentase kredit terpakai. Klik '+ Tambah Pelanggan Baru' untuk mendaftarkan toko baru.
2. **Contoh Input:** Filter Saluran: Modern Trade (MT) | Cari: Makmur
3. **Validasi / Peringatan:** Hanya pelanggan milik perusahaan Anda yang ditampilkan.
4. **Respons Sistem Setelahnya:** Tabel menampilkan daftar pelanggan beserta status aktif, plafon kredit, kredit terpakai, dan persentase pemanfaatannya.

---

### Slide 4 — Langkah 2: Mengisi Identitas Toko, Saluran GT/MT & Lokasi GPS

- **Nama Layar / Halaman:** Formulir Registrasi Pelanggan Baru (`/customers/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Nama Toko/Pelanggan', 'Nama Pemilik', dropdown 'Cabang', 'Saluran (GT/MT)', 'Sub-Saluran', 'Alamat', 'Kota', serta 'Latitude/Longitude'
- **Posisi / Label di Layar:** Bagian atas dan tengah formulir /customers/create
- **Arah & Tujuan Panah:** Panah biru menyorot pilihan Saluran GT/MT yang otomatis menyesuaikan daftar Sub-Saluran

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Isi nama toko, pemilik, kontak, alamat, dan kota. Pilih Cabang penanggung jawab, Saluran (GT atau MT), dan Sub-Saluran (mis. GROSIR/WARUNG untuk GT atau MINIMARKET/SUPERMARKET untuk MT). Masukkan koordinat GPS bila tersedia.
2. **Contoh Input:** Nama: Toko Sembako Berkah | Saluran: GT | Sub-Saluran: GROSIR | Kota: Jakarta Timur
3. **Validasi / Peringatan:** Sub-Saluran harus sesuai dengan Saluran yang dipilih (GT tidak boleh memilih sub-saluran MT). Kode pelanggan (CUST-...) dibuat otomatis oleh sistem.
4. **Respons Sistem Setelahnya:** Jika memilih saluran MT, bagian formulir Kontrak Dagang (MTA) otomatis terbuka untuk diisi.

---

### Slide 5 — Langkah 3: Mengatur Metode Pembayaran, TOP, Plafon Kredit & Kontrak MTA

- **Nama Layar / Halaman:** Formulir Pelanggan — Seksi Kredit & Kontrak Modern Trade (`/customers/create`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Dropdown 'Tipe Pembayaran', kolom 'TOP (Hari)', 'Plafon Kredit', 'Daftar Harga', serta kolom MTA (Listing Fee, Slotting Fee, Rebate %) & tombol 'Simpan Pelanggan'
- **Posisi / Label di Layar:** Bagian bawah formulir /customers/create
- **Arah & Tujuan Panah:** Panah hijau menunjuk 'Plafon Kredit' (1), seksi Kontrak MTA (2), dan tombol 'Simpan Pelanggan' di kanan bawah (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pilih Tipe Pembayaran (CASH, COD, CREDIT, atau GIRO), isi TOP hari dan Plafon Kredit, lalu tautkan Daftar Harga bila perlu. Untuk pelanggan MT, lengkapi persentase Off-Invoice Rebate serta biaya Listing/Slotting Fee, kemudian klik 'Simpan Pelanggan'.
2. **Contoh Input:** Tipe: CREDIT | TOP: 14 hari | Plafon: Rp 25.000.000 | (MT: Rebate 2.5%)
3. **Validasi / Peringatan:** Pelanggan dengan tipe CASH atau COD otomatis dikunci pada TOP = 0 hari agar tidak terjadi piutang tak disengaja.
4. **Respons Sistem Setelahnya:** Pelanggan tersimpan dengan kode unik otomatis (CUST-GT/MT-YYMM-0001) dan kontrak MTA (MTA-YYYYMM-0001) untuk pelanggan MT.

---

### Slide 6 — Langkah 4: Melihat Profil Pelanggan & Riwayat Perubahan Plafon Kredit

- **Nama Layar / Halaman:** Halaman Profil Pelanggan & Rekam Transaksi (`/customers/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kartu Plafon Kredit (Limit Dasar, Override Aktif, Limit Efektif, Kredit Terpakai) & tabel 'Riwayat Perubahan Kredit'
- **Posisi / Label di Layar:** Bagian atas dan bawah halaman detail /customers/{id}
- **Arah & Tujuan Panah:** Panah biru menyorot kartu Limit Efektif dan tabel histori perubahan kredit

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik nama pelanggan di daftar pelanggan untuk membuka halaman detailnya. Periksa sisa kredit tersedia, riwayat pesanan terakhir, serta catatan setiap perubahan limit kredit.
2. **Contoh Input:** Klik 'Toko Sembako Berkah' pada tabel direktori
3. **Validasi / Peringatan:** Setiap perubahan limit kredit permanen maupun sementara tercatat beserta nama pengaju, penyetuju, dan alasannya.
4. **Respons Sistem Setelahnya:** Halaman menampilkan profil lengkap 360 derajat pelanggan secara real-time.

---

### Slide 7 — Langkah 5: Mengajukan Kenaikan Plafon Kredit Sementara (Temporary Credit Override)

- **Nama Layar / Halaman:** Profil Pelanggan — Form Pengajuan Override Kredit (`/customers/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Form 'Ajukan Kenaikan Limit Sementara' (Nominal Tambahan, Berlaku Hingga Tanggal, Alasan Pengajuan) dan tombol submit
- **Posisi / Label di Layar:** Panel kanan/bawah pada halaman /customers/{id}
- **Arah & Tujuan Panah:** Panah oranye mengarah ke input Nominal Tambahan (1), Tanggal Berakhir (2), dan tombol 'Ajukan Override' (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Saat toko membutuhkan pesanan besar musiman (misal menjelang hari raya), masukkan nominal tambahan plafon, tentukan tanggal berakhirnya, tulis alasan bisnis yang jelas, lalu kirim pengajuan.
2. **Contoh Input:** Tambahan Limit: Rp 15.000.000 | Berlaku s/d: 2026-12-31 | Alasan: Lonjakan order akhir tahun, rekam bayar lancar
3. **Validasi / Peringatan:** Pengajuan berstatus PENDING dan belum menambah limit efektif sampai disetujui tim Keuangan/Pimpinan.
4. **Respons Sistem Setelahnya:** Pengajuan tersimpan dan langsung muncul pada Panel Peringatan Dashboard serta daftar persetujuan di Modul Keuangan.

---

### Slide 8 — Langkah 6: Menyetujui Override Kredit & Menonaktifkan Pelanggan Secara Aman

- **Nama Layar / Halaman:** Halaman Keuangan (Approval Override) & Direktori Pelanggan (`/finance & /customers`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-04-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol hijau '✓ Setujui' pada seksi 'Persetujuan Kenaikan Plafon Kredit Sementara' di /finance, serta tombol 'Nonaktifkan/Hapus' di /customers
- **Posisi / Label di Layar:** Bagian bawah halaman /finance dan kolom Aksi pada /customers
- **Arah & Tujuan Panah:** Panah hijau menunjuk '✓ Setujui' untuk mengaktifkan limit sementara

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Tim Keuangan meninjau pengajuan di halaman Keuangan lalu klik '✓ Setujui' (atau Tolak). Untuk menonaktifkan toko yang sudah berhenti bertransaksi, klik tombol Hapus pada daftar pelanggan.
2. **Contoh Input:** Klik '✓ Setujui' pada pengajuan Toko Sembako Berkah
3. **Validasi / Peringatan:** Pelanggan yang sudah memiliki riwayat pesanan/faktur tidak akan dihapus permanen melainkan otomatis diubah menjadi Non-Aktif agar jejak pembukuan tetap utuh. Override otomatis kedaluwarsa melewati tanggal berakhir.
4. **Respons Sistem Setelahnya:** Limit efektif pelanggan langsung meningkat sesuai nominal override dan dapat segera digunakan untuk menyetujui Sales Order.

---
