# Laporan Analisis Dashboard Aplikasi

> **Aplikasi:** Enterprise Multi-Branch Sales & Distribution SaaS (`d:\Frontend\sales-apps`)  
> **Stack:** Laravel 11 • PHP 8.3 • PostgreSQL 16 • Redis 7 • Blade + Tailwind CSS  
> **Cakupan Audit:** Dashboard Eksekutif Tenant (`/dashboard`), REST API Dashboard (`/api/dashboard`), Dashboard Super Admin SaaS (`/superadmin/dashboard`), serta identifikasi file view legacy.

---

## 1. Inventaris Dashboard pada Aplikasi

| No | Nama Dashboard | Endpoint / Route | Controller & View | Proteksi Akses | Ruang Lingkup Data |
| :-: | :--- | :--- | :--- | :--- | :--- |
| **1** | **Dashboard Eksekutif Tenant** | `GET /dashboard` (`dashboard`) | `app/Http/Controllers/DashboardController.php` -> `resources/views/dashboard/index.blade.php` | `auth` | Tenant aktif (`BelongsToTenant`) |
| **2** | **REST API Dashboard** | `GET /api/dashboard` | Closure di `routes/web.php` | `auth`, `permission:reports.view` | Tenant aktif (`BelongsToTenant`) |
| **3** | **Dashboard Super Admin SaaS** | `GET /superadmin/dashboard` (`superadmin.dashboard`) | `app/Http/Controllers/SuperAdminController.php` -> `resources/views/superadmin/dashboard.blade.php` | `auth`, `superadmin` | Lintas seluruh tenant (Platform-wide) |
| **4** | *Legacy Standalone View (Tidak Terpakai)* | *(Tidak terhubung ke route)* | `resources/views/dashboard.blade.php` | — | View lama sebelum migrasi ke `layouts.app` |

---

## 2. Arsitektur Alur Data Dashboard

```mermaid
flowchart TD
    U1["User Tenant (Sales / Gudang / Finance / Owner)"] --> R1["GET /dashboard"]
    R1 --> C1["DashboardController::index()"]
    C1 --> M1["SalesOrder (Tenant-Scoped)"]
    C1 --> M2["Invoice (UNPAID, OVERDUE, PARTIAL)"]
    C1 --> M3["Warehouse, Customer, Product Counts"]
    M1 & M2 & M3 --> V1["dashboard/index.blade.php"]

    U2["Client / BI / Integrasi"] --> R2["GET /api/dashboard (permission:reports.view)"]
    R2 --> M1 & M2
    R2 --> J1["JSON Response (kpi_summary + ar_aging_schedule)"]

    U3["Super Admin Platform"] --> R3["GET /superadmin/dashboard (superadmin)"]
    R3 --> C2["SuperAdminController::dashboard()"]
    C2 --> M4["Tenant & Subscription (Active Paid MRR/ARR)"]
    C2 --> M5["SubscriptionPlan + Tenant Counts"]
    M4 & M5 --> V2["superadmin/dashboard.blade.php"]
```

---

## 3. Bedah Detail Setiap Dashboard

### 3.1 Dashboard Eksekutif Tenant (`/dashboard`)
Merupakan halaman pendaratan utama setelah pengguna masuk ke sistem.

#### A. Komponen & Widget yang Tersedia
1. **Banner Perbandingan Saluran GT vs MT:**
   - **General Trade (GT):** Menampilkan total omzet GT (`Rp`) dan persentase pangsa (`share_percent`) terhadap total omzet.
   - **Modern Trade (MT):** Menampilkan total omzet MT (`Rp`) dan persentase pangsa (`share_percent`).
2. **4 Kartu KPI Utama:**
   - **Total Sales Order:** Jumlah keseluruhan record `SalesOrder::count()`.
   - **Total Omset Penjualan:** Akumulasi `grand_total` dari SO berstatus `PENDING_APPROVAL`, `APPROVED`, `PROCESSING`, `DELIVERED`, dan `COMPLETED`.
   - **Total Piutang (AR):** Total `balance_due` dari faktur berstatus `UNPAID`, `OVERDUE`, dan `PARTIAL`.
   - **Entitas Distribusi:** Ringkasan 3 angka dalam satu kartu: jumlah **Gudang**, **Pelanggan**, dan **SKU Produk**.
3. **Panel Aksi Cepat Operasional:**
   - 4 tombol pintasan langsung: `+ Buat Sales Order Baru` (`/sales-orders/create`), `Data Pelanggan` (`/customers`), `Cek Stok FEFO` (`/inventory`), dan `Piutang & AR Aging` (`/finance`).
4. **Jadwal Penuaan Piutang Usaha (*AR Aging Breakdown*):**
   - Menghitung selisih hari jatuh tempo (`Carbon::parse($due_date)->startOfDay()->diffInDays($today)`) untuk setiap faktur terbuka dan mengelompokkannya ke 4 bucket:
     - **Lancar (`0 – 30 Hari`)**
     - **Jatuh Tempo (`31 – 60 Hari`)**
     - **Kritis (`61 – 90 Hari`)**
     - **Macet (`> 90 Hari`)**
   - Dilengkapi tautan langsung ke `/finance`.
5. **Tabel Pesanan Penjualan Terbaru:**
   - Menampilkan 5 transaksi SO terakhir (`orderByDesc('id')->limit(5)` dengan *eager load* `customer`) mencakup kolom: Nomor SO, Tanggal, Pelanggan, Badge Saluran (`GT`/`MT`), Grand Total, Status, dan tautan `Detail ->`.

---

### 3.2 REST API Dashboard (`/api/dashboard`)
- **Proteksi:** Middleware `auth` + RBAC `permission:reports.view`.
- **Struktur Payload JSON:**
  - `kpi_summary`: `total_sales_orders`, `total_omset`, `channel_breakdown.general_trade` (`omset`, `share_percent`), `channel_breakdown.modern_trade` (`omset`, `share_percent`).
  - `ar_aging_schedule`: `current_0_to_30_days`, `overdue_31_to_60_days`, `overdue_61_to_90_days`, `overdue_over_90_days`, `total_outstanding_ar`.
  - Metadata: `tenant` (nama tenant aktif) dan `server_time`.
- **Catatan Teknis:** Logika agregasi pada closure `/api/dashboard` saat ini terduplikasi dengan `DashboardController::index()` — idealnya disatukan ke satu `DashboardMetricsService` agar 100% konsisten.

---

### 3.3 Dashboard Super Admin SaaS (`/superadmin/dashboard`)
Digunakan oleh pengelola platform SaaS untuk mengawasi kesehatan multi-tenant, pendapatan langganan, dan kapasitas paket.

#### A. Komponen & Widget yang Tersedia
1. **4 Kartu KPI Platform:**
   - **Total Perusahaan (Tenants):** Total terdaftar beserta rincian jumlah `Aktif`, `Trial`, dan `Suspended`.
   - **MRR & ARR:** *Monthly Recurring Revenue* dihitung ketat dari join `tenants` + `subscriptions` dengan status `active` (mengecualikan akun `trial` agar metrik finansial akurat), serta proyeksi tahunan `ARR = MRR x 12`.
   - **Distribusi Paket Langganan:** Menampilkan 3 paket teratas beserta jumlah tenant pada masing-masing paket (`SubscriptionPlan::withCount('subscriptions')`).
   - **Kartu Perlindungan Privasi & Isolasi Data:** Indikator isolasi multi-tenant, jumlah peran RBAC, dan status audit trail permanen.
2. **Tabel Perusahaan Terbaru Terdaftar (10 Terbaru):**
   - Menampilkan Nama & Kode Perusahaan, Subdomain, Badge Tier Paket (`enterprise`, `business`, `professional`, `basic`, `trial`), Status (`Aktif`, `Trial`, `Ditangguhkan`), dan tombol `Detail ->` (`/superadmin/tenants/{id}`).
3. **Panel Spesifikasi Paket Langganan SaaS:**
   - Menampilkan harga bulanan serta batas kuota `max_users`, `max_branches`, `max_warehouses`, dan `storage_limit_mb` (dalam GB).
4. **Aksi Header:** Tautan ke `Kelola Seluruh Tenant` (`/superadmin/tenants`) dan `+ Onboarding Tenant Baru` (`/register-tenant`).

---

## 4. Temuan Audit, Celah Teknis, & Risiko

| # | Kategori | Temuan pada Kode Aktual | Dampak Bisnis / Teknis |
| :-: | :--- | :--- | :--- |
| **1** | **Filter & Konteks Waktu** | `/dashboard` belum memiliki filter periode (`Hari Ini`, `Bulan Ini`, `Tahun Ini`, atau rentang `date_from–date_to`) dan filter cabang (`branch_id`). | Angka KPI selalu bersifat kumulatif *all-time*, sehingga manajemen tidak dapat mengevaluasi kinerja bulan berjalan atau performa per cabang langsung dari dashboard. |
| **2** | **Inkonsistensi Definisi KPI** | - `Total Sales Order` menggunakan `SalesOrder::count()` (ikut menghitung SO `REJECTED` dan `CANCELLED`).<br>- `Total Omset` memasukkan status `PENDING_APPROVAL`, sedangkan `SalesPerformanceService` hanya mengakui `APPROVED..COMPLETED`. | Angka omzet di Dashboard dapat lebih besar daripada angka omzet di menu **Target Penjualan Sales** ketika ada SO yang belum disetujui. |
| **3** | **Absennya Widget *Action Needed*** | Belum ada ringkasan antrean operasional mendesak di dashboard tenant, padahal fitur backend-nya sudah tersedia lengkap. | Manajer harus membuka banyak menu terpisah untuk mengetahui: SO `PENDING_APPROVAL`, Giro `PENDING` jatuh tempo, batch `EXPIRED`/`CRITICAL`, stok di bawah `min_stock`, Transfer menunggu approval/parsial, serta *Temporary Credit Override* pending. |
| **4** | **Belum Ada Visualisasi Grafik** | Seluruh dashboard masih berupa kartu angka statis dan tabel tanpa grafik (*chart*). | Tren pertumbuhan omzet bulanan, komposisi GT vs MT, serta rasio penagihan (*collection vs billing*) sulit dibaca secara cepat oleh eksekutif. |
| **5** | **Performa Query & Duplikasi Logic** | - `DashboardController::index()` dan `/api/dashboard` memuat seluruh baris `Invoice` terbuka (`->get()`) ke memori PHP untuk di-loop.<br>- Melakukan 4 query `SalesOrder` terpisah tanpa cache Redis.<br>- Logika KPI & AR Aging terduplikasi di 2 tempat. | Saat volume faktur mencapai puluhan ribu, penggunaan memori PHP meningkat dan latensi halaman melambat. |
| **6** | **Kebersihan Kode & Copywriting** | - File view legacy `resources/views/dashboard.blade.php` masih ada di repo meski tidak dipakai.<br>- Label `dashboard/index.blade.php` masih menulis `"Bruto + PPN 11%"` (padahal sistem sudah mendukung pajak per-SKU `PPN`/`NON_PPN`).<br>- Banner MT masih menyebut contoh merek spesifik (`Super Indo, Alfamart`). | Dapat membingungkan pengguna baru saat membaca teks UI atau pengembang yang mengira `dashboard.blade.php` yang aktif. |

---

## 5. Rekomendasi Peningkatan Bertahap (Roadmap)

### Prioritas Tinggi (Akurasi Data, Aksi Operasional, & Performa)
1. **Sentralisasi `DashboardMetricsService` + Agregasi SQL + Cache Redis (60–120 detik):**
   - Satukan logika `/dashboard` dan `/api/dashboard` dalam satu service.
   - Ganti loop PHP untuk AR Aging dan 4 query SO menjadi agregasi SQL (`SUM(CASE WHEN ...)` + `COUNT(CASE WHEN ...)`), dengan kunci cache `dashboard:{tenant_id}:{branch_id}:{period}`.
2. **Filter Periode & Cabang di `/dashboard`:**
   - Tambahkan filter `branch_id` (Semua Cabang / Cabang tertentu) dan `period` (`this_month`, `last_30_days`, `this_quarter`, `this_year`, `all_time`).
3. **Penyelarasan Definisi KPI:**
   - Pisahkan metrik **Omset Terverifikasi (`APPROVED..COMPLETED`)** dari **Pipeline Menunggu Persetujuan (`PENDING_APPROVAL`)**, dan keluarkan `REJECTED`/`CANCELLED` dari hitungan SO aktif.
4. **Panel *Action Required / Operational Alerts*:**
   - Tampilkan kartu badge dengan tautan langsung untuk:
     - SO Menunggu Persetujuan (`PENDING_APPROVAL`)
     - Giro Menunggu Kliring (`PENDING`)
     - Batch Kedaluwarsa / Kritis FEFO (`EXPIRED` / `CRITICAL`)
     - Stok di Bawah `min_stock`
     - Transfer Antar-Gudang Menunggu Approval / `RECEIVED_PARTIAL`
     - Pengajuan *Temporary Credit Override* (`PENDING`)

### Prioritas Menengah (Visualisasi & Role-Aware Dashboard)
5. **Grafik Tren Interaktif (Chart.js):**
   - Grafik batang/garis tren omzet 6 bulan terakhir (GT vs MT) dan grafik donat komposisi AR Aging.
6. **Role-Aware Quick Actions & Widgets:**
   - Sembunyikan tombol/kartu yang tidak sesuai permission RBAC pengguna (misal staf gudang fokus pada stok FEFO, DO, & Expiry; staf finance fokus pada AR Aging, Giro, & Credit Note).

### Prioritas Rendah (Kebersihan Kode)
7. **Pembersihan Legacy View & Copywriting:**
   - Hapus `resources/views/dashboard.blade.php` yang sudah usang, perbarui label `"Bruto + Pajak (PPN/Non-PPN)"`, dan gunakan teks generik pada banner MT (`Ritel Modern / Minimarket & Supermarket`).
