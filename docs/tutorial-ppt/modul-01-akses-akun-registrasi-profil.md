# Modul 01: Akses Akun, Registrasi Perusahaan & Profil Pribadi

> **Deck PPTX Terkait:** [`pptx/Modul_01_Akses_Akun_Registrasi_dan_Profil.pptx`](./pptx/Modul_01_Akses_Akun_Registrasi_dan_Profil.pptx)  
> **Total Slide:** 11 Slide (Slide 1 Cover + Slide 2 Fungsi & Isi Modul + 9 Slide Langkah Detail)

---

## Slide 1 — Cover Modul

| Atribut | Isi |
| :--- | :--- |
| **Nama Modul** | Modul 01: Akses Akun, Registrasi Perusahaan & Profil Pribadi |
| **Judul Panduan / Demo** | Panduan Lengkap Masuk Sistem, Pendaftaran Perusahaan Baru, Reset Kata Sandi & Keamanan Akun |
| **Target Role User** | Semua Pengguna (Pemilik Perusahaan, Manajer Cabang, Admin Sales, Salesman, Gudang, Keuangan) |
| **Versi** | v2.0 — Enterprise Multi-Branch SaaS |

---

## Slide 2 — Fungsi & Isi Modul

### Ringkasan Kegunaan Modul
Membantu klien baru mendaftarkan perusahaan secara mandiri (self-onboarding), membantu seluruh karyawan masuk ke akun perusahaan masing-masing secara aman, memulihkan kata sandi bila lupa, serta memperbarui profil dan token perangkat mobile secara mandiri.

### Daftar Sub-Fitur / Halaman
- Halaman Beranda Publik (/) — informasi ringkas platform & akses ke Login/Daftar
- Registrasi Perusahaan Baru (/register-tenant) — pembuatan ruang kerja perusahaan, kantor pusat, gudang utama, dan akun pemilik
- Halaman Masuk / Login (/login) — autentikasi aman lintas perusahaan
- Lupa & Atur Ulang Kata Sandi (/forgot-password & /reset-password) — pemulihan akses mandiri
- Profil Pribadi, Ubah Kata Sandi & Token Mobile (/profile) — pengelolaan akun dan perangkat salesman lapangan

### Kondisi / Data Awal yang Dibutuhkan (Prasyarat)
1. Browser modern (Chrome, Edge, atau Safari) yang terhubung ke alamat aplikasi perusahaan.
2. Untuk registrasi baru: alamat email aktif Pemilik Perusahaan, nama perusahaan, dan subdomain pilihan.
3. Untuk karyawan eksisting: email dan kata sandi yang telah dibuatkan oleh Administrator Perusahaan.

---

## Alur Langkah Detail (1 Langkah = 1 Slide = 1 Aksi Spesifik)

### Slide 3 — Langkah 1: Membuka Halaman Beranda & Memilih Akses Masuk atau Daftar

- **Nama Layar / Halaman:** Halaman Beranda Utama (Landing Page) (`/`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-1.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tombol 'Masuk ke Sistem' (biru) dan 'Daftar Perusahaan' (putih bergaris) di pojok kanan atas bilah navigasi
- **Posisi / Label di Layar:** Header kanan atas & bagian tengah Hero Banner
- **Arah & Tujuan Panah:** Panah merah mengarah dari atas ke kanan atas pada tombol 'Masuk ke Sistem' dan 'Daftar Perusahaan'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka alamat aplikasi di browser. Klik 'Masuk ke Sistem' jika akun sudah tersedia, atau klik 'Daftar Perusahaan' jika ingin mendaftarkan perusahaan baru.
2. **Contoh Input:** URL: http://localhost:8080 (atau domain perusahaan Anda)
3. **Validasi / Peringatan:** Pastikan koneksi ke server aplikasi aktif agar halaman tampil penuh.
4. **Respons Sistem Setelahnya:** Sistem menampilkan halaman Login (/login) atau Formulir Registrasi Perusahaan Baru (/register-tenant).

---

### Slide 4 — Langkah 2: Mengisi Identitas Perusahaan pada Formulir Registrasi

- **Nama Layar / Halaman:** Halaman Registrasi Perusahaan Baru (`/register-tenant`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-2.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Nama Perusahaan', 'Subdomain', 'Alamat', 'Provinsi', dan 'Kota'
- **Posisi / Label di Layar:** Bagian atas formulir registrasi (Seksi Data Perusahaan)
- **Arah & Tujuan Panah:** Panah oranye menyorot bingkai seksi Data Perusahaan dari kiri ke kanan

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Isi nama resmi perusahaan, tentukan subdomain unik (huruf kecil tanpa spasi), lalu pilih provinsi dan kota kantor pusat.
2. **Contoh Input:** Nama Perusahaan: PT Sumber Pangan Nusantara | Subdomain: sumber-pangan | Provinsi: DKI Jakarta | Kota: Jakarta Pusat
3. **Validasi / Peringatan:** Subdomain tidak boleh memakai kata terlarang (seperti admin, api, www, root) dan belum digunakan perusahaan lain.
4. **Respons Sistem Setelahnya:** Kolom terisi siap dilanjutkan ke pengisian data akun Pemilik Perusahaan.

---

### Slide 5 — Langkah 3: Mengisi Akun Pemilik Perusahaan & Menyelesaikan Pendaftaran

- **Nama Layar / Halaman:** Halaman Registrasi Perusahaan Baru (Bagian Akun Admin) (`/register-tenant`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-3.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Nama Lengkap Admin', 'Email Admin', 'Kata Sandi', 'Konfirmasi Kata Sandi', dan tombol kirim di bagian bawah
- **Posisi / Label di Layar:** Bagian tengah bawah formulir registrasi
- **Arah & Tujuan Panah:** Panah merah mengarah ke tombol submit biru di pojok kanan bawah kartu formulir

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Masukkan nama lengkap, email aktif, dan kata sandi minimal 8 karakter (ulangi pada konfirmasi), lalu klik tombol pendaftaran.
2. **Contoh Input:** Nama: Budi Santoso | Email: owner@sumberpangan.co.id | Kata Sandi: Aman2026!
3. **Validasi / Peringatan:** Email harus unik di sistem; kata sandi minimal 8 karakter dan wajib cocok dengan konfirmasi.
4. **Respons Sistem Setelahnya:** Sistem otomatis membentuk Perusahaan, Kantor Pusat, Gudang Utama, akun Pemilik Perusahaan, lalu mengarahkan masuk ke Dashboard dengan Panduan Setup Awal.

---

### Slide 6 — Langkah 4: Masuk ke Sistem Menggunakan Email & Kata Sandi

- **Nama Layar / Halaman:** Halaman Login (`/login`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-4.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Alamat Email', 'Kata Sandi', centang 'Ingat saya di perangkat ini', dan tombol biru 'Masuk ke Sistem →'
- **Posisi / Label di Layar:** Kartu putih sisi kanan halaman login
- **Arah & Tujuan Panah:** Panah merah menunjuk berurutan ke input Email (1), Kata Sandi (2), dan tombol 'Masuk ke Sistem →' (3)

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Ketik alamat email kerja dan kata sandi Anda, centang 'Ingat saya' bila memakai perangkat pribadi, lalu klik tombol 'Masuk ke Sistem →'.
2. **Contoh Input:** Email: sales@perusahaan.co.id | Kata Sandi: ••••••••
3. **Validasi / Peringatan:** Jika salah berulang kali, sistem menerapkan batas percobaan keamanan sementara. Akun nonaktif atau perusahaan yang ditangguhkan akan ditolak dengan pesan jelas.
4. **Respons Sistem Setelahnya:** Pengguna otomatis masuk ke ruang kerja perusahaannya sendiri dan diarahkan ke Dashboard Eksekutif (/dashboard) dengan pesan selamat datang.

---

### Slide 7 — Langkah 5: Mengajukan Lupa Kata Sandi (Jika Lupa Akses)

- **Nama Layar / Halaman:** Halaman Lupa Kata Sandi (`/forgot-password`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-5.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Tautan 'Lupa kata sandi?' di atas kolom kata sandi Login, lalu kolom 'Alamat Email' & tombol 'Kirim Tautan Reset →'
- **Posisi / Label di Layar:** Tengah layar pada kartu 'Atur Ulang Kata Sandi'
- **Arah & Tujuan Panah:** Panah biru menunjuk tautan 'Lupa kata sandi?' lalu mengarah ke tombol 'Kirim Tautan Reset →'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Dari halaman Login klik 'Lupa kata sandi?'. Masukkan email akun terdaftar Anda, kemudian klik 'Kirim Tautan Reset →'.
2. **Contoh Input:** Email: budi@perusahaan.co.id
3. **Validasi / Peringatan:** Tautan reset hanya berlaku selama 60 menit dan dibatasi frekuensi permintaannya untuk keamanan.
4. **Respons Sistem Setelahnya:** Sistem membuat token reset terenkripsi dan menampilkan konfirmasi pengiriman tautan pengaturan ulang kata sandi.

---

### Slide 8 — Langkah 6: Menetapkan Kata Sandi Baru dari Tautan Reset

- **Nama Layar / Halaman:** Halaman Buat Kata Sandi Baru (`/reset-password/{token}`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-6.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Kata Sandi Baru', 'Konfirmasi Kata Sandi Baru', dan tombol 'Simpan Kata Sandi Baru'
- **Posisi / Label di Layar:** Tengah kartu formulir reset kata sandi
- **Arah & Tujuan Panah:** Panah hijau mengarah ke tombol 'Simpan Kata Sandi Baru' di bagian bawah kartu

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Buka tautan reset yang diterima, masukkan kata sandi baru (minimal 8 karakter), ulangi pada konfirmasi, lalu klik 'Simpan Kata Sandi Baru'.
2. **Contoh Input:** Kata Sandi Baru: DistribusiBaru2026!
3. **Validasi / Peringatan:** Jika token sudah kedaluwarsa (>60 menit) atau sudah dipakai, sistem meminta pengguna mengajukan ulang.
4. **Respons Sistem Setelahnya:** Kata sandi diperbarui, seluruh token perangkat mobile lama dicabut demi keamanan, dan pengguna diarahkan kembali ke halaman Login.

---

### Slide 9 — Langkah 7: Memperbarui Profil & Mengubah Kata Sandi Mandiri

- **Nama Layar / Halaman:** Halaman Profil & Pengaturan Kata Sandi (`/profile`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-7.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Nama pengguna di pojok kiri bawah sidebar, lalu kartu 'Informasi Profil Pribadi' & kartu 'Ubah Kata Sandi'
- **Posisi / Label di Layar:** Pojok kiri bawah sidebar menuju halaman utama /profile
- **Arah & Tujuan Panah:** Panah merah dari nama user di kiri bawah sidebar menuju tombol 'Simpan Perubahan Profil' dan 'Perbarui Kata Sandi'

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Klik nama Anda di pojok kiri bawah menu samping. Perbarui Nama Lengkap/Nomor Telepon lalu klik 'Simpan Perubahan Profil', atau isi Kata Sandi Saat Ini & Kata Sandi Baru lalu klik 'Perbarui Kata Sandi'.
2. **Contoh Input:** Nomor Telepon: 081234567890 | Kata Sandi Saat Ini: •••••••• | Kata Sandi Baru: ••••••••
3. **Validasi / Peringatan:** Kata sandi saat ini wajib benar sebelum kata sandi baru disimpan. Alamat email dan jabatan bersifat tetap (dikelola Admin).
4. **Respons Sistem Setelahnya:** Perubahan tersimpan dengan notifikasi hijau di atas layar dan tercatat pada Jejak Audit.

---

### Slide 10 — Langkah 8: Membuat & Mencabut Token Akses Aplikasi Mobile Salesman

- **Nama Layar / Halaman:** Halaman Profil — Seksi Token Akses Aplikasi Mobile (`/profile`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-8.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Kolom 'Nama Perangkat / Token', 'Masa Berlaku (Hari)', tombol '+ Buat Token', serta tombol merah 'Cabut' pada daftar token
- **Posisi / Label di Layar:** Kartu paling bawah pada halaman Profil (/profile)
- **Arah & Tujuan Panah:** Panah biru menunjuk '+ Buat Token' dan panah merah menunjuk kotak kuning berisi token baru untuk disalin

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Isi nama perangkat (mis. HP Salesman Android) dan masa berlaku (mis. 90 hari), lalu klik '+ Buat Token'. Salin token yang tampil di kotak kuning. Jika perangkat hilang, klik tombol 'Cabut'.
2. **Contoh Input:** Nama Perangkat: Samsung A55 Sales JKT | Masa Berlaku: 90
3. **Validasi / Peringatan:** Token asli hanya ditampilkan SATU KALI setelah dibuat; simpan segera pada aplikasi mobile.
4. **Respons Sistem Setelahnya:** Token aktif terdaftar pada daftar perangkat dan dapat langsung digunakan untuk akses aplikasi mobile perusahaan Anda.

---

### Slide 11 — Langkah 9: Keluar dari Sistem dengan Aman (Logout)

- **Nama Layar / Halaman:** Bilah Menu Samping (Sidebar Bawah) (`/logout`)
- **Referensi Screenshot:** `[SCREENSHOT: modul-01-langkah-9.png]`

#### Panduan Penanda Panah & Sorotan UI
- **Elemen UI Tujuan:** Ikon pintu keluar (Logout) di sebelah kanan nama pengguna pada pojok kiri bawah sidebar
- **Posisi / Label di Layar:** Pojok kiri bawah seluruh halaman aplikasi
- **Arah & Tujuan Panah:** Panah merah mengarah ke tombol ikon Logout di pojok kiri bawah

#### Instruksi Langkah Detail
1. **Aksi yang Dilakukan:** Setelah selesai bekerja, klik ikon Logout di pojok kiri bawah sidebar untuk menutup sesi akun Anda secara aman.
2. **Contoh Input:** Klik tombol ikon Logout
3. **Validasi / Peringatan:** Disarankan selalu logout jika menggunakan komputer bersama di kantor/gudang.
4. **Respons Sistem Setelahnya:** Sesi dihapus dari server dan layar kembali ke halaman Login dengan pesan konfirmasi berhasil keluar.

---
