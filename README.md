# Enterprise Multi-Branch Sales & Distribution SaaS (GT & MT)

Platform **Multi-Tenant Enterprise Sales, Distribution, Warehouse (WMS), & Accounts Receivable** berbasis **Laravel 11**, **PHP 8.3**, **PostgreSQL 16**, **Redis 7**, **Blade**, dan **Tailwind CSS (Self-Hosted)**. Dirancang khusus untuk operasional distribusi FMCG berskala multi-cabang di Indonesia pada dua kanal utama: **General Trade (GT)** dan **Modern Trade (MT)**.

---

## Daftar Isi

1. [Ringkasan Sistem & Kanal GT vs MT](#1-ringkasan-sistem--kanal-gt-vs-mt)
2. [Daftar Modul & Fitur Lengkap](#2-daftar-modul--fitur-lengkap)
3. [Arsitektur, Multi-Tenancy, & Keamanan](#3-arsitektur-multi-tenancy--keamanan)
4. [Stack Teknologi & Asset Lokal](#4-stack-teknologi--asset-lokal)
5. [Panduan Instalasi & Menjalankan Aplikasi](#5-panduan-instalasi--menjalankan-aplikasi)
6. [Build & Auto-Sinkronisasi Asset Frontend](#6-build--auto-sinkronisasi-asset-frontend)
7. [Daftar Endpoint Web, API, & Mobile Bearer API](#7-daftar-endpoint-web-api--mobile-bearer-api)
8. [Scheduler Harian & Health Check](#8-scheduler-harian--health-check)
9. [Pengujian Otomatis (PHPUnit — 115 Tests, 965 Assertions)](#9-pengujian-otomatis-phpunit)
10. [Perintah Operasional Docker & Troubleshooting](#10-perintah-operasional-docker--troubleshooting)

---

## 1. Ringkasan Sistem & Kanal GT vs MT

| Aspek Operasional | Saluran General Trade (GT) | Saluran Modern Trade (MT) |
| :--- | :--- | :--- |
| **Profil Pelanggan** | Toko kelontong, warung sembako, grosir pasar, agen lokal. | Ritel modern berjejaring (minimarket, supermarket, hypermarket, DC). |
| **Model Penjualan** | **Taking Order (TO)** & **Kanvas** (mobil box bawa stok). | Key Account berbasis **PO Resmi** (nomor PO wajib unik per pelanggan). |
| **Rute & Kunjungan** | *Beat Plan* harian, optimasi GPS terdekat, geofence `< 50 m` untuk *unplanned visit*, *Strike Rate* & *Effective Call*. | Pengiriman terjadwal ke DC atau langsung ke gerai (*Direct Store*). |
| **Kredit & Termin** | Tunai / COD (`TOP 0`) atau Kredit pendek (`TOP 7–14 hari`), plafon kredit + *Temporary Credit Override*. | Termin panjang (`TOP 30–90 hari`), cetak **Tanda Terima Tukar Faktur**. |
| **Harga & Diskon** | Multi-UOM (>2 level), diskon bertingkat (*cascading*), promo *free goods* / bundling. | Kontrak Dagang (**MTA**): diskon *on-invoice*, *off-invoice rebate*, *listing fee*, *slotting fee*, Credit Note. |
| **Pajak & Faktur** | Pajak fleksibel per-SKU (PPN / Non-PPN & tarif %). | Faktur Pajak resmi dengan auto-generate **NSFP**. |

---

## 2. Daftar Modul & Fitur Lengkap

### A. Publik, Autentikasi, & Onboarding SaaS
- **Landing Page Dinamis (`/`)**: Slider, teks hero, dan statistik live langsung dari database (tanpa data dummy).
- **Registrasi Tenant Mandiri (`/register-tenant`)**: Otomatis membentuk Perusahaan, Cabang Pusat, Gudang Utama, akun Company Owner, dan paket langganan, dilengkapi **Panduan Setup Awal (Onboarding Checklist)** otomatis di dashboard.
- **Keamanan Akun (`/login`, `/forgot-password`, `/reset-password`, `/profile`)**: Login lintas-tenant, *rate limiting* (`throttle`), lupa/reset kata sandi mandiri, ubah profil & kata sandi sendiri, serta manajemen token akses perangkat mobile.

### B. Dashboard Eksekutif Terpadu (`/dashboard`, `/api/dashboard`)
- **Satu Sumber Metrik (`DashboardMetricsService`)**: Agregasi SQL murni (`SUM/COUNT CASE WHEN`) dengan cache Redis ter-scope per `(tenant_id, branch_id, period)` dan **auto-invalidation otomatis** setiap kali transaksi inti berubah.
- **Filter Global**: Cabang Distribusi (`Semua Cabang` / spesifik) & Periode (`all_time`, `this_month`, `last_30_days`, `this_quarter`, `this_year`).
- **Pemisahan KPI**: **Omset Terverifikasi** (`APPROVED`–`COMPLETED`) dipisahkan tegas dari **Pipeline Menunggu Persetujuan** (`PENDING_APPROVAL`), sedangkan `REJECTED`/`CANCELLED` dikecualikan.
- **Panel *Action Required / Operational Alerts***: Counter real-time + *deep-link* untuk Approval SO, Giro Pending / jatuh tempo `<= 7 hr`, Override Kredit Pending, Batch Kedaluwarsa & Kritis FEFO, Stok Menipis (`< min_stock`), serta Transfer pending/parsial.
- **Grafik Interaktif & Role-Aware**: Grafik tren omset 6 bulan (`GT` vs `MT`), grafik donat AR Aging (`0–30`, `31–60`, `61–90`, `>90` hari), serta sidebar & widget yang menyesuaikan izin RBAC pengguna.

### C. Penjualan & Distribusi (Order-to-Cash)
- **Penawaran Harga (`/quotations`)**: Multi-item, pajak per-SKU, pembekuan harga, dan konversi 1-klik ke Sales Order.
- **Pesanan Penjualan (`/sales-orders`)**: Multi-item, diskon majemuk (`%1 + %2 + nominal`), promo *free goods*/bundling, pembatalan SO (`CANCELLED`) sebelum DO, filter tanggal & cabang, serta ekspor CSV (termasuk `po_number_mt` & `salesman_name`).
- **Persetujuan Pesanan (`/sales-approvals`)**: Validasi tunggakan faktur jatuh tempo, plafon kredit efektif (termasuk *Temporary Credit Override*), dan pelepasan reservasi stok + kredit saat ditolak.
- **Surat Jalan / Delivery Order (`/delivery-orders`)**: Pengiriman penuh maupun **parsial per item**, penugasan sopir & pelat kendaraan, konfirmasi terima barang, dan cetak Surat Jalan.
- **Retur Penjualan (`/sales-returns`)**: Multi-item, pemisahan otomatis ke *Good Stock* atau *Bad Stock (Karantina)*, aksi Approve & Reject (alasan wajib + audit log).
- **Target Penjualan & Leaderboard (`/sales-targets`)**: Target omset bulanan, persentase pencapaian, dan konversi penawaran.
- **Pelanggan, MTA, & Plafon Kredit (`/customers`)**: Master pelanggan GT/MT, kontrak MTA, log histori perubahan limit kredit, serta alur pengajuan/approval **Temporary Credit Override**.

### D. Katalog, Master Harga, & Rute Kunjungan
- **Katalog Produk & Multi-UOM (`/products`)**: Hierarki UOM bertingkat (>2 level), pajak per-SKU, galeri multi-gambar (`products/{tenant_id}/`), **auto-generate SKU & Barcode EAN-13 valid**, promo/bundling, dan **Import Massal Excel (`.xlsx`/`.csv`)**.
- **Kategori Produk (`/categories`)**: CRUD kategori terisolasi per tenant (dengan kategori standar global).
- **Daftar Harga & Diskon (`/price-lists`)**: Harga per saluran/segmen, diskon bertingkat majemuk, **Duplicate/Clone Price List**, alur approval daftar harga, dan Import Massal Excel.
- **Jadwal Kunjungan Toko (`/routes`)**: Pemetaan salesman & toko, **optimasi urutan GPS terdekat**, pencatatan kunjungan gagal/tutup + jadwal ulang, *unplanned visit* (geofence `< 50 m`), dan KPI *Strike Rate* & *Effective Call*.

### E. Logistik & Pergudangan (WMS)
- **Gudang & Stok Barang (`/inventory`)**: Stok FEFO per batch/lot, pemetaan produk-gudang (min/max stok, zona, lorong, rak) dengan penguncian saldo awal otomatis bila stok eksisting sudah ada, auto-generate batch/lot, dan *drill-down* dokumen SO pada `qty_reserved`.
- **Penerimaan Barang Pembelian / Inbound GRN (`/inventory/grn`)**: Input PO/SJ supplier, batch otomatis, `expiry_date`, dan posting langsung ke Buku Besar Stok.
- **Master Gudang (`/warehouses`)**: CRUD gudang, konfigurasi zona/lorong, pembatasan akses transaksi gudang per user, dan autocomplete API.
- **Pengiriman Antar-Gudang (`/warehouse-transfers`)**: Status `DRAFT` → `SUBMITTED` → `APPROVED` / `REJECTED` / `CANCELLED` → `IN_TRANSIT` → `RECEIVED` / `RECEIVED_PARTIAL`, rekonsiliasi selisih/rusak (tutup selisih atau buat transfer susulan), dan cetak Surat Jalan.
- **Stock Opname (`/stock-opname`)**: *Cycle Count* & *Wall-to-Wall*, mode **Blind Count**, **Freeze Transaksi Gudang**, mekanisme **Recount** bila variansi melewati toleransi, approval penyesuaian stok, dan cetak Berita Acara.
- **Buku Besar Stok Permanen (`/inventory/ledger`)**: *Immutable double-entry ledger* dengan filter rentang tanggal dan ekspor CSV.
- **Peringatan Kedaluwarsa (`/inventory/expiry-alerts`)**: Tingkat urgensi FEFO (`EXPIRED`, `CRITICAL`, `WARNING`, `NOTICE`), **aksi cepat Karantina ke Gudang `BAD_STOCK`**, cetak, dan ekspor CSV.

### F. Keuangan & Piutang (Finance & AR)
- **Faktur & Pajak (`/finance`)**: Pembuatan faktur dari DO, auto-generate nomor faktur & NSFP, cetak faktur, cetak **Tanda Terima Tukar Faktur**, dan pembatalan (*void*) aman.
- **Pembayaran, Kliring Giro, & Giro Tolak**: Alokasi otomatis FIFO atau manual ke faktur spesifik; kliring giro cair serta aksi **Giro Tolak / Gagal Cair (`BOUNCED`)** yang otomatis memulihkan status tagihan dan `current_credit_used`.
- **Credit Note & Off-Invoice Rebate MT**: Penerbitan & penerapan Credit Note (dari retur/rebate/manual) serta akrual dan realisasi rebate MT.
- **AR Aging & Ekspor CSV**: Bucket `0–30`, `31–60`, `61–90`, `>90` hari.

### G. Keamanan, Organisasi, & SaaS Platform
- **Informasi Perusahaan (`/tenant/settings`)**, **Cabang Distribusi (`/branches`)** (dengan batas kuota `max_branches`), **Pengguna & Matriks RBAC (`/users`, `/roles`)** (termasuk **Custom Role CRUD**), **Master Referensi Dropdown (`/master-options`)**, dan **Jejak Audit Immutable (`/audit-logs`)**.
- **Super Admin SaaS (`/superadmin/*`, `/landing-settings`)**: Manajemen seluruh tenant, kuota, MRR/ARR, dan pengaturan halaman landing publik.

---

## 3. Arsitektur, Multi-Tenancy, & Keamanan

- **Isolasi Multi-Tenant Ketat (`BelongsToTenant` + `IdentifyTenantMiddleware`)**:
  - User non-SuperAdmin dikunci penuh ke `tenant_id` miliknya; header `X-Tenant-ID`/`X-Tenant-Domain` dan input `tenant_id` dari klien diabaikan/dihapus.
  - Seluruh *unique constraint* bisnis berbentuk komposit `(tenant_id, column)` sehingga dua tenant berbeda dapat menggunakan SKU, barcode, kode gudang/cabang/rute/pelanggan, dan urutan nomor dokumen secara independen tanpa bentrok.
  - Generator kode/dokumen atomik (`CodeGeneratorService` dengan `lockForUpdate` pada `document_sequences`) ter-scope per `(tenant_id, scope_key, period_key)`.
  - Cache Redis (`dashboard_metrics:{tenant_id}:...`, `sys_opt:{tenant_id}:...`) dan direktori upload gambar (`products/{tenant_id}/`) terisolasi per tenant.
- **Integritas Transaksi**: Transaksi atomik (`DB::transaction` + `lockForUpdate`), *immutable* `StockLedgerEntry` & `AuditLog` (redaksi otomatis kredensial/password), validasi kepemilikan `product_unit_id`, dan *rate limiting* pada auth & API.

---

## 4. Stack Teknologi & Asset Lokal

| Komponen | Teknologi |
| :--- | :--- |
| **Backend** | Laravel 11, PHP 8.3 (OPcache aktif, `memory_limit=512M`) |
| **Database** | PostgreSQL 16 (production/Docker), SQLite (automated testing) |
| **Cache, Session, Queue** | Redis 7 (`phpredis`) |
| **Web Server & Orkestrasi** | Nginx Alpine + Docker Compose (6 container: `app`, `webserver`, `db`, `redis`, `queue_worker`, `scheduler`) |
| **Frontend (100% Lokal)** | Blade + Tailwind CSS 3 (`public/assets/app.css`), Chart.js 4 (`public/assets/chart.umd.min.js`), Font Plus Jakarta Sans (`public/assets/fonts/*.woff2`) |

---

## 5. Panduan Instalasi & Menjalankan Aplikasi

### Opsi A: Docker Compose (Rekomendasi)

```bash
# 1. Salin environment
cp .env.example .env

# 2. Bangun dan jalankan seluruh layanan container
docker compose up -d --build

# 3. Instal dependensi PHP, migrasi database, seeder, dan storage link
docker compose exec app composer install --optimize-autoloader --no-interaction
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan storage:link

# 4. Build aset lokal (CSS, Font, Chart.js) & cache view
npm install
npm run build
docker compose exec app php artisan view:cache
```

Akses aplikasi di: **http://localhost:8080**

### Opsi B: Lokal Tanpa Docker (Native Host)

Prasyarat: **PHP 8.3+**, **Composer 2**, **PostgreSQL 16**, **Redis 7**, **Node.js 20+**.

```bash
cp .env.example .env
# Sesuaikan DB_HOST=127.0.0.1 dan REDIS_HOST=127.0.0.1 di .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve --port=8080
```

---

## 6. Build & Auto-Sinkronisasi Asset Frontend

Seluruh CSS Tailwind, font **Plus Jakarta Sans** (`400–800`), dan **Chart.js** telah ditarik lokal ke `public/assets/` sehingga aplikasi berjalan ringan tanpa ketergantungan CDN eksternal dan tetap normal di jaringan intranet/offline.

```bash
# Sinkronisasi font + Chart.js & compile Tailwind CSS minified
npm run build

# Mode pengembangan (auto-sinkronisasi otomatis saat file Blade/CSS diubah)
npm run watch
```

Setiap aset lokal dimuat dengan *cache-busting* otomatis `?v={{ filemtime(...) }}` melalui `resources/views/partials/assets.blade.php`.

---

## 7. Daftar Endpoint Web, API, & Mobile Bearer API

### Internal Web & Session API (Throttled, Tenant-Scoped, RBAC)
| Metode | Endpoint | Keterangan |
| :---: | :--- | :--- |
| `GET` | `/health` | Health check terpadu Database, Redis/Cache, dan Storage (`200`/`503`). |
| `GET` | `/api/dashboard` | KPI terverifikasi, pipeline approval, AR Aging, operational alerts, & tren 6 bulan (mendukung `?branch_id=&period=&refresh=1`). |
| `GET` | `/api/sales-orders` | Daftar Sales Order tenant aktif. |
| `GET` | `/api/customers` | Daftar pelanggan & pemanfaatan kredit tenant aktif. |
| `GET` | `/api/stocks` | Daftar stok FEFO per gudang tenant aktif. |
| `GET` | `/api/warehouses/search` | Pencarian autocomplete gudang tenant aktif. |
| `GET` | `/api/generate-code?type=...` | Auto-generate kode atomik per tenant (`sku`, `barcode`, `batch`, `price_list`, `warehouse`, `branch`, `category`, `route`). |

### Mobile Salesman Stateless Bearer Token API (`/api/v1/*`)
| Metode | Endpoint | Auth | Keterangan |
| :---: | :--- | :---: | :--- |
| `POST` | `/api/v1/auth/token` | Public (`throttle:20,1`) | Login email + password → menerbitkan Bearer Token (SHA-256). |
| `POST` | `/api/v1/auth/logout` | `Bearer` | Mencabut token perangkat aktif. |
| `GET` | `/api/v1/mobile/me` | `Bearer` | Profil salesman, cabang, dan tenant terikat. |
| `GET` | `/api/v1/mobile/routes` | `Bearer` + `sales.view` | Daftar rute kunjungan aktif. |
| `POST` | `/api/v1/mobile/visits` | `Bearer` + `sales.create` | Pencatatan check-in kunjungan GPS (geofence `< 50 m` untuk *unplanned*). |
| `GET` | `/api/v1/mobile/customers` | `Bearer` + `crm.view` | Daftar toko aktif & koordinat GPS. |
| `GET` | `/api/v1/mobile/products` | `Bearer` + `products.view` | Katalog produk, satuan Multi-UOM, & pajak per-SKU. |

---

## 8. Scheduler Harian & Health Check

Terdaftar di `routes/console.php` dan dijalankan otomatis oleh container `sales_scheduler` (`php artisan schedule:work`):

- `00:10` — `php artisan app:sync-overdue-invoices`: Memperbarui faktur `UNPAID` yang melewati `due_date` (`balance_due > 0`) menjadi `OVERDUE` dan menyegarkan cache dashboard tenant terdampak.
- `00:15` — `php artisan app:expire-credit-overrides`: Mengubah status *Temporary Credit Override* yang melewati `override_expires_at` menjadi `EXPIRED`.

---

## 9. Pengujian Otomatis (PHPUnit)

Rangkaian pengujian mencakup **115 test (965 assertions)** yang memverifikasi seluruh modul bisnis, isolasi multi-tenant ketat, RBAC, alur O2C, WMS/FEFO, Keuangan/Giro/Credit Note, Dashboard, Scheduler, Mobile Bearer API, dan keamanan error handling.

```bash
# Menjalankan seluruh pengujian via Docker
docker run --rm --entrypoint php -v "${PWD}:/var/www/html" -w /var/www/html sales_app:latest artisan test

# Atau langsung pada host dengan PHP 8.3
php artisan test
```

---

## 10. Perintah Operasional Docker & Troubleshooting

```bash
# Pantau log layanan
docker compose logs -f app

# Bersihkan & bangun ulang cache aplikasi + Blade
docker exec sales_app php artisan optimize:clear
docker exec sales_app php artisan view:cache
docker compose restart app

# Cek kesiapan PostgreSQL & Redis
docker exec sales_postgres pg_isready -U sales_admin -d sales_dist_db
docker exec sales_redis redis-cli ping
```

- **Konflik Port (`8080`, `5432`, `6379`)**: Ubah `APP_PORT`, `DB_PORT_FORWARD`, atau `REDIS_PORT_FORWARD` di `.env`, lalu jalankan `docker compose up -d`.
- **Aset CSS tidak berubah setelah edit Blade**: Jalankan `npm run build` lalu segarkan browser (cache-busting `?v=filemtime` bekerja otomatis).
