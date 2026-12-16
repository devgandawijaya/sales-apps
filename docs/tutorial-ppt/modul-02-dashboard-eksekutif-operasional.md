# Modul 02: Dashboard Eksekutif & Pemantauan Operasional

> **Deck PPTX Terkait:** [`pptx/Modul_02_Dashboard_Eksekutif_dan_Operasional.pptx`](./pptx/Modul_02_Dashboard_Eksekutif_dan_Operasional.pptx)  
> **Total Slide:** 8 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 6 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 02: Dashboard Eksekutif & Pemantauan Operasional |
| **Judul Panduan / Demo** | Panduan Membaca KPI Penjualan, Grafik Tren, Umur Piutang & Peringatan Operasional Real-Time |
| **Target Role User** | Pemilik Perusahaan, Direktur, Manajer Cabang, Supervisor Sales, Keuangan, Kepala Gudang |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Memberikan pandangan eksekutif satu layar mengenai kesehatan distribusi perusahaan: perbandingan omset General Trade vs Modern Trade, pesanan menunggu persetujuan, umur piutang, grafik tren 6 bulan, serta daftar pekerjaan mendesak lintas departemen.

### Daftar Sub-Fitur / Halaman
- Panduan Setup Awal (Onboarding Checklist) — tampil otomatis bagi perusahaan baru hingga 4 data awal selesai
- Filter Global Cabang & Periode + Tombol Segarkan Data
- Ringkasan Saluran GT vs MT & 5 Kartu KPI Terpisah (Omset Terverifikasi vs Pipeline Approval)
- Panel Tindakan Diperlukan (Operational Alerts) dengan tautan langsung ke antrean kerja
- Grafik Interaktif Tren Omset 6 Bulan (GT vs MT) & Komposisi Umur Piutang (AR Aging)
- Aksi Cepat Operasional & Tabel Pesanan Penjualan Terbaru (otomatis menyesuaikan hak akses peran)

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Pengguna sudah login ke akun perusahaannya.
2. Tampilan kartu/menu di dashboard otomatis mengikuti hak akses peran (mis. Salesman tidak melihat detail AR Aging & Gudang).

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Membuka Dashboard & Memeriksa Panduan Setup Awal (Perusahaan Baru)

- **Nama Layar / Halaman:** Halaman Dashboard Eksekutif (`/dashboard`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Banner biru muda 'Panduan Setup Awal Perusahaan' di bagian paling atas halaman (jika setup belum 100%)
- **Posisi / Label di Layar:** Bagian paling atas konten Dashboard
- **Arah & Tujuan Panah:** Panah biru menyorot bilah progres (mis. 0/4 Selesai) dan 4 kartu langkah awal

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik menu 'Dashboard & KPI' di kiri atas sidebar. Bila perusahaan masih baru, klik masing-masing dari 4 kartu langkah: Tambah Master Produk → Atur Daftar Harga → Input Stok Awal/GRN → Daftarkan Pelanggan.
2. **Contoh Input:** Klik kartu 'Tambah Master Produk →'
3. **Validasi / Peringatan:** Banner panduan otomatis hilang setelah keempat langkah awal terisi di sistem.
4. **Respons Sistem Setelahnya:** Sistem mengarahkan langsung ke formulir setup yang dipilih dan memperbarui persentase progres secara otomatis.

---

### Slide 4 — Langkah 2: Menyaring Data Berdasarkan Cabang & Periode Analisis

- **Nama Layar / Halaman:** Dashboard — Baris Filter Global (`/dashboard?branch_id=&period=`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Dropdown 'Cabang Distribusi', dropdown 'Periode Analisis', tombol biru 'Terapkan Filter', 'Reset', dan 'Segarkan Data'
- **Posisi / Label di Layar:** Kartu putih bagian atas Dashboard
- **Arah & Tujuan Panah:** Panah oranye menunjuk dropdown Cabang (1), Periode (2), dan tombol 'Segarkan Data' di kanan (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Pilih 'Semua Cabang' atau cabang tertentu, lalu pilih periode (Seluruh Periode, Bulan Ini, 30 Hari Terakhir, Kuartal Ini, atau Tahun Ini). Klik 'Segarkan Data' jika ingin menarik ulang angka terbaru seketika.
2. **Contoh Input:** Cabang: Cabang Jakarta | Periode: Bulan Ini
3. **Validasi / Peringatan:** Hanya cabang aktif milik perusahaan Anda yang muncul pada pilihan filter.
4. **Respons Sistem Setelahnya:** Seluruh kartu KPI, saluran GT/MT, jadwal piutang, dan daftar pesanan terbaru langsung menyesuaikan filter yang dipilih.

---

### Slide 5 — Langkah 3: Membaca Perbandingan Saluran GT vs MT & Kartu KPI Utama

- **Nama Layar / Halaman:** Dashboard — Banner GT/MT & 5 Kartu KPI (`/dashboard`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Banner hijau 'Saluran General Trade (GT)', banner biru 'Saluran Modern Trade (MT)', serta kartu 'Omset Terverifikasi' dan 'Pipeline Approval'
- **Posisi / Label di Layar:** Baris kedua dan ketiga konten Dashboard
- **Arah & Tujuan Panah:** Panah hijau menyorot Omset Terverifikasi dan panah kuning menyorot kartu Pipeline Approval

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Bandingkan porsi persentase omset GT vs MT. Perhatikan perbedaan antara 'Omset Terverifikasi' (pesanan sudah disetujui s/d selesai) dengan 'Pipeline Approval' (pesanan masih menunggu persetujuan).
2. **Contoh Input:** Klik tautan 'Tinjau →' pada kartu Pipeline Approval untuk langsung membuka antrean persetujuan
3. **Validasi / Peringatan:** Pesanan yang ditolak (REJECTED) atau dibatalkan (CANCELLED) otomatis tidak dihitung dalam omset maupun jumlah SO aktif.
4. **Respons Sistem Setelahnya:** Manajemen memperoleh angka kinerja penjualan riil tanpa tercampur pesanan yang belum disetujui atau batal.

---

### Slide 6 — Langkah 4: Menindaklanjuti Panel Tindakan Diperlukan (Operational Alerts)

- **Nama Layar / Halaman:** Dashboard — Panel Tindakan Diperlukan & Peringatan Operasional (`/dashboard`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** 6 kartu antrean berwarna (Approval Sales Order, Bilyet Giro Pending Kliring, Override Plafon Kredit, Peringatan Kedaluwarsa FEFO, Stok Di Bawah Minimum, Transfer Antar-Gudang)
- **Posisi / Label di Layar:** Tengah halaman Dashboard di bawah kartu KPI
- **Arah & Tujuan Panah:** Panah merah menyorot angka badge merah/oranye di sudut kanan tiap kartu peringatan

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Periksa badge jumlah item pada setiap kartu yang berwarna menyala (berarti ada pekerjaan menunggu). Klik langsung kartu tersebut untuk segera menyelesaikan tugasnya.
2. **Contoh Input:** Klik kartu 'Peringatan Kedaluwarsa FEFO' untuk membuka daftar batch kedaluwarsa/kritis
3. **Validasi / Peringatan:** Kartu peringatan yang tampil menyesuaikan wewenang peran pengguna (mis. kartu Giro hanya tampil untuk tim Keuangan/Pimpinan).
4. **Respons Sistem Setelahnya:** Sistem membawa pengguna langsung ke halaman modul terkait sesuai konteks peringatan yang diklik.

---

### Slide 7 — Langkah 5: Menganalisis Grafik Tren Omset 6 Bulan & Komposisi Umur Piutang

- **Nama Layar / Halaman:** Dashboard — Seksi Grafik Interaktif (`/dashboard`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Grafik Batang 'Tren Omset Terverifikasi 6 Bulan Terakhir' (kiri) dan Grafik Donat 'Komposisi Umur Piutang' (kanan)
- **Posisi / Label di Layar:** Baris kelima konten Dashboard (2 kolom)
- **Arah & Tujuan Panah:** Panah biru menunjuk batang grafik GT/MT dan segmen warna grafik donat piutang

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Arahkan kursor mouse ke batang grafik atau segmen donat untuk melihat rincian nominal Rupiah per bulan maupun per kategori keterlambatan piutang (0–30, 31–60, 61–90, >90 hari).
2. **Contoh Input:** Hover pada batang bulan berjalan atau klik legenda GT/MT untuk menyaring tampilan grafik
3. **Validasi / Peringatan:** Bila tidak ada piutang belum terbayar, kartu kanan menampilkan status 'Tidak Ada Piutang Aktif'.
4. **Respons Sistem Setelahnya:** Tooltip interaktif menampilkan nilai Rupiah presisi secara instan tanpa memuat ulang halaman.

---

### Slide 8 — Langkah 6: Menggunakan Aksi Cepat & Memantau Pesanan Penjualan Terbaru

- **Nama Layar / Halaman:** Dashboard — Aksi Cepat, Jadwal AR Aging & Tabel Pesanan Terbaru (`/dashboard`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-02-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol biru '+ Buat Sales Order Baru', pintasan Data Pelanggan/Stok/Piutang, serta tautan 'Detail →' di tabel Pesanan Penjualan Terbaru
- **Posisi / Label di Layar:** Bagian bawah halaman Dashboard
- **Arah & Tujuan Panah:** Panah hijau mengarah ke tombol '+ Buat Sales Order Baru' dan tautan 'Detail →' di kolom kanan tabel

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Gunakan tombol di panel Aksi Cepat untuk berpindah cepat ke transaksi harian, atau klik 'Detail →' pada salah satu baris di tabel Pesanan Penjualan Terbaru untuk memeriksa rincian pesanan.
2. **Contoh Input:** Klik 'Detail →' pada nomor SO terbaru
3. **Validasi / Peringatan:** Daftar tombol aksi cepat hanya menampilkan menu yang diizinkan oleh peran pengguna.
4. **Respons Sistem Setelahnya:** Sistem membuka halaman formulir transaksi baru atau halaman detail pesanan penjualan yang dipilih.

---
