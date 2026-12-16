# Modul 08: Keamanan, Organisasi Perusahaan, Hak Akses & Pengaturan Platform

> **Deck PPTX Terkait:** [`pptx/Modul_08_Keamanan_Organisasi_RBAC_dan_Platform.pptx`](./pptx/Modul_08_Keamanan_Organisasi_RBAC_dan_Platform.pptx)  
> **Total Slide:** 9 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 7 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 08: Keamanan, Organisasi Perusahaan, Hak Akses & Pengaturan Platform |
| **Judul Panduan / Demo** | Panduan Pengaturan Perusahaan, Cabang, Pengguna & Custom Role RBAC, Master Dropdown, Audit Trail & Kontrol Super Admin |
| **Target Role User** | Pemilik Perusahaan (Company Owner), Administrator Perusahaan, Auditor Internal, Super Admin SaaS |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Memberikan kendali penuh tata kelola perusahaan: memperbarui profil legal/NPWP, menambah cabang sesuai kuota paket, mengelola akun karyawan & hak akses granular (termasuk peran kustom), menyeragamkan seluruh opsi dropdown di satu tempat, memantau jejak audit permanen, serta kontrol platform bagi Super Admin.

### Daftar Sub-Fitur / Halaman
- Informasi Perusahaan (/tenant/settings) — profil legal, NPWP, alamat, dan pemantauan kuota paket
- Cabang Distribusi (/branches) — CRUD kantor pusat/cabang/depo dengan auto-kode & batas kuota
- Pengguna & Hak Akses (/users & /roles) — CRUD user, nonaktifkan akun aman, matriks izin modul, & buat/hapus Custom Role
- Master Referensi & Dropdown (/master-options) — sentralisasi semua pilihan dropdown sistem per perusahaan
- Jejak Audit / Audit Log (/audit-logs) — rekam jejak permanen seluruh aktivitas penting dengan filter lengkap
- Super Admin SaaS & Pengaturan Landing (/superadmin/dashboard, /superadmin/tenants, /landing-settings) — khusus Administrator Platform

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Pengguna login sebagai Company Owner / Administrator Perusahaan (atau Super Admin untuk menu platform).

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Memperbarui Informasi Profil Perusahaan & Identitas Pajak

- **Nama Layar / Halaman:** Halaman Informasi Perusahaan (`/tenant/settings`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Menu 'Informasi Perusahaan' di sidebar, kolom Nama Resmi, NPWP, Alamat, Telepon, kartu Status Kuota, dan tombol Simpan
- **Posisi / Label di Layar:** Formulir utama halaman /tenant/settings
- **Arah & Tujuan Panah:** Panah biru menunjuk kolom NPWP & Alamat (1) lalu tombol 'Simpan Perubahan' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Informasi Perusahaan'. Perbarui nama resmi perusahaan, nomor NPWP, alamat kantor pusat, dan kontak yang akan tercetak otomatis pada kop Faktur Pajak & Surat Jalan, lalu simpan.
2. **Contoh Input:** Nama: PT Sumber Pangan Nusantara | NPWP: 01.234.567.8-012.000
3. **Validasi / Peringatan:** Perubahan langsung menyegarkan cache profil perusahaan sehingga kop dokumen cetak langsung terbarui.
4. **Respons Sistem Setelahnya:** Profil perusahaan tersimpan dengan notifikasi hijau dan terekam pada Jejak Audit.

---

### Slide 4 — Langkah 2: Menambah & Mengelola Cabang Distribusi Sesuai Kuota Paket

- **Nama Layar / Halaman:** Halaman Manajemen Cabang Distribusi (`/branches`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Indikator kuota cabang di header, tombol biru '+ Tambah Cabang Baru', modal Tambah Cabang (Kode Otomatis BR-001, Tipe, Nama, Provinsi, Kota, Alamat), dan tombol 'Ubah'/'Hapus'
- **Posisi / Label di Layar:** Header kanan atas dan tabel daftar cabang pada /branches
- **Arah & Tujuan Panah:** Panah hijau menunjuk '+ Tambah Cabang Baru' (1) dan tombol 'Simpan Cabang' di modal (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Cabang Distribusi', klik '+ Tambah Cabang Baru'. Kosongkan Kode Cabang agar dibuat otomatis (BR-001), pilih Tipe (HEAD_OFFICE/BRANCH/DEPO), isi Nama, Provinsi, Kota, dan Alamat, lalu klik 'Simpan Cabang'.
2. **Contoh Input:** Nama: Cabang Bandung Timur | Tipe: BRANCH | Provinsi: Jawa Barat | Kota: Bandung
3. **Validasi / Peringatan:** Jika jumlah cabang sudah mencapai batas kuota paket (max_branches), sistem menampilkan peringatan kuota secara jelas. Cabang yang sudah memiliki data dinonaktifkan secara aman (tidak dihapus paksa).
4. **Respons Sistem Setelahnya:** Cabang baru langsung aktif dan dapat dipilih pada filter Dashboard, Gudang, Pelanggan, maupun Sales Order.

---

### Slide 5 — Langkah 3: Menambahkan Akun Karyawan & Menonaktifkan Akses Secara Aman

- **Nama Layar / Halaman:** Halaman Manajemen Pengguna (`/users`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol '+ Tambah Pengguna', form user (Nama, Email, Password, Cabang, Kanal, Peran RBAC), serta tombol 'Ubah' & 'Nonaktifkan' di tabel user
- **Posisi / Label di Layar:** Header kanan atas dan kolom Aksi pada /users
- **Arah & Tujuan Panah:** Panah merah menunjuk '+ Tambah Pengguna' (1) dan tombol 'Nonaktifkan' pada karyawan resign (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Pengguna & Hak Akses' → klik '+ Tambah Pengguna'. Isi Nama, Email unik, Kata Sandi (min 8 karakter), Cabang penempatan, Saluran (ALL/GT/MT), dan Peran. Jika karyawan berhenti bekerja, klik tombol 'Nonaktifkan'.
2. **Contoh Input:** Nama: Rina Finance | Email: rina@perusahaan.co.id | Peran: Finance Branch | Cabang: Cabang Jakarta
3. **Validasi / Peringatan:** Pengguna biasa tidak dapat membuat atau menaikkan akun menjadi Super Admin Platform. Menonaktifkan user otomatis mencabut sesi login & token aktif seketika.
4. **Respons Sistem Setelahnya:** Akun langsung dapat digunakan login dan tampilan menu sidebar otomatis menyesuaikan hak akses perannya.

---

### Slide 6 — Langkah 4: Membuat Peran Kustom (Custom Role) & Mengatur Matriks Hak Akses

- **Nama Layar / Halaman:** Halaman Matriks Peran & Detail Hak Akses (`/roles & /roles/{id}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol biru '+ Buat Peran Kustom', kartu tiap peran dengan tombol 'Atur Akses →', serta centang matriks izin per modul/aksi di /roles/{id}
- **Posisi / Label di Layar:** Header kanan atas /roles dan tabel centang izin pada /roles/{id}
- **Arah & Tujuan Panah:** Panah biru menunjuk '+ Buat Peran Kustom' (1) lalu tombol 'Atur Akses →' (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Dari halaman Pengguna klik 'Matriks Peran & Hak Akses'. Klik '+ Buat Peran Kustom' jika membutuhkan jabatan khusus perusahaan (mis. Koordinator Area), lalu klik 'Atur Akses →' untuk mencentang izin detail (Lihat, Buat, Ubah, Hapus, Setujui, Cetak, Ekspor) per modul dan simpan.
2. **Contoh Input:** Nama Peran: Koordinator Area Barat | Izin: sales.view, sales.approve, crm.view, reports.view
3. **Validasi / Peringatan:** Peran bawaan sistem terlindungi dari penghapusan; peran kustom yang masih dipakai user harus dipindahkan dulu sebelum dihapus.
4. **Respons Sistem Setelahnya:** Hak akses langsung berlaku real-time untuk seluruh pengguna yang memegang peran tersebut.

---

### Slide 7 — Langkah 5: Mengelola Master Referensi & Sentralisasi Dropdown Sistem

- **Nama Layar / Halaman:** Halaman Master Referensi & Dropdown (`/master-options`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Daftar grup referensi di panel kiri (Satuan Dasar, Satuan Kemasan, Tipe Gudang, Alasan Opname/Giro/Retur, Bank, dll.), form '+ Tambah Opsi', tombol Aktif/Nonaktif, dan 'Segarkan Cache'
- **Posisi / Label di Layar:** Layout 2 kolom halaman /master-options
- **Arah & Tujuan Panah:** Panah hijau menunjuk tab grup 'Satuan Dasar' di kiri (1) dan form penambahan opsi di kanan (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Master Referensi & Dropdown'. Pilih kategori dropdown yang ingin disesuaikan (mis. Satuan Kemasan atau Daftar Bank), tambahkan kode & label baru khusus perusahaan Anda, atau nonaktifkan opsi yang tidak dipakai.
2. **Contoh Input:** Grup: Satuan Kemasan | Kode: PALLET | Label: Pallet (PLT)
3. **Validasi / Peringatan:** Override khusus perusahaan hanya tampil di perusahaan Anda tanpa memengaruhi tenant lain, dan cache otomatis disegarkan saat disimpan.
4. **Respons Sistem Setelahnya:** Opsi baru langsung muncul seragam pada seluruh formulir terkait di semua modul.

---

### Slide 8 — Langkah 6: Menelusuri Jejak Audit Permanen (Audit Log)

- **Nama Layar / Halaman:** Halaman Jejak Audit (Audit Log) (`/audit-logs`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Filter Aksi (CREATE/UPDATE/DELETE/LOGIN/APPROVE/ADJUST_STOCK), Modul/Entitas, Nama Aktor, Rentang Tanggal, Pencarian, dan tabel log detail
- **Posisi / Label di Layar:** Baris filter atas dan tabel riwayat pada /audit-logs
- **Arah & Tujuan Panah:** Panah oranye menyorot filter Aktor & Aksi (1) dan kolom Data Lama/Baru pada tabel (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka menu 'Jejak Audit (Audit Log)'. Saring aktivitas berdasarkan Aktor (pengguna), Jenis Aksi, Modul, atau Tanggal untuk meninjau siapa melakukan apa dan kapan.
2. **Contoh Input:** Aksi: APPROVE | Tanggal: 2026-12-01 s/d 2026-12-16
3. **Validasi / Peringatan:** Jejak audit bersifat permanen (tidak dapat diubah/dihapus) dan secara otomatis menyembunyikan data rahasia seperti kata sandi dan token.
4. **Respons Sistem Setelahnya:** Menampilkan riwayat aktivitas perusahaan Anda lengkap dengan waktu, alamat IP, dan ringkasan perubahan nilai.

---

### Slide 9 — Langkah 7: Kontrol Platform Super Admin SaaS & Pengaturan Landing Page

- **Nama Layar / Halaman:** Halaman Platform Super Admin & Pengaturan Halaman Beranda (`/superadmin/dashboard & /landing-settings`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-08-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Menu ungu 'SaaS Platform Control' (kartu Total Tenant, MRR/ARR, tombol Kelola Tenant, Status Aktif/Suspend & Kuota) serta menu 'Pengaturan Landing Page' (Tambah/Edit Slide & Teks Hero)
- **Posisi / Label di Layar:** Bagian bawah sidebar (khusus Super Admin) menuju /superadmin/dashboard & /landing-settings
- **Arah & Tujuan Panah:** Panah ungu menunjuk kartu MRR & tombol 'Kelola Seluruh Tenant →' (1), serta tombol '+ Tambah Slide Baru' di Landing Settings (2)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Khusus Super Admin Platform: buka 'SaaS Platform Control' untuk memantau kesehatan seluruh perusahaan, mengubah status (Aktif/Trial/Ditangguhkan), atau menaikkan batas kuota paket. Buka 'Pengaturan Landing Page' untuk memperbarui slide gambar dan teks beranda publik.
2. **Contoh Input:** Ubah Kuota PT Sumber Pangan: max_users = 50, max_branches = 10 | Tambah Slide Beranda baru
3. **Validasi / Peringatan:** Seluruh menu ini tersembunyi dan diblokir (403) bagi seluruh pengguna non-SuperAdmin. Tautan slide divalidasi ketat anti-XSS dan cache beranda otomatis disegarkan.
4. **Respons Sistem Setelahnya:** Perubahan status/kuota tenant dan konten halaman publik langsung aktif seketika.

---
