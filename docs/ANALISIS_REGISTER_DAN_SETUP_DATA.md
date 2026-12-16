# Laporan Analisis Fitur Register Tenant & Flow Setup Data

> **Aplikasi:** Enterprise Multi-Branch Sales & Distribution SaaS (`d:\Frontend\sales-apps`)  
> **Stack:** Laravel 11 • PHP 8.3 • PostgreSQL 16 • Redis 7 • Blade + Tailwind CSS  
> **Cakupan Audit:** Registrasi publik tenant (`/register-tenant`), auto-provisioning `TenantManagerService`, isolasi `IdentifyTenantMiddleware`, hak akses awal `COMPANY_OWNER`, urutan setup master data hingga siap transaksi *Order-to-Cash* (O2C), serta temuan celah teknis.

---

## 1. Ringkasan Eksekutif

Aplikasi mendukung **SaaS Self-Onboarding** melalui rute publik `GET/POST /register-tenant` tanpa perlu campur tangan Super Admin. Dalam satu transaksi database atomik (`DB::transaction`), sistem membentuk lingkungan perusahaan baru lengkap dengan entitas legal, kantor cabang pusat, gudang utama, langganan uji coba 14 hari, akun `COMPANY_OWNER`, dan langsung melakukan *auto-login* menuju `/dashboard`.

Namun, audit terhadap kode aktual menemukan **6 celah kritis pada fase pasca-register dan setup data awal** (antara lain potensi `403 Forbidden` bagi `COMPANY_OWNER` saat edit profil/master dropdown, absennya menu CRUD Kategori Produk & Cabang, kuota gudang yang belum ditegakkan di `WarehouseController`, ketiadaan *Onboarding Checklist*, serta belum adanya `session()->regenerate()` & `throttle` pada endpoint publik register).

---

## 2. Diagram Alur End-to-End (Register -> Provisioning -> Setup Data -> O2C)

```mermaid
flowchart TD
    A["Calon Tenant buka /register-tenant"] --> B["Validasi Input & Subdomain Reserved Blocklist"]
    B -->|"Gagal"| A
    B -->|"Valid (Paksa Plan TRIAL-14D)"| C["TenantManagerService::registerTenant() (Atomic DB Transaction)"]
    C --> C1["1. Buat Tenant (trial + 14 hari + kuota)"]
    C1 --> C2["2. Buat Subscription (trial, Rp 0)"]
    C2 --> C3["3. Buat Holding Company (CMP-XXXX)"]
    C3 --> C4["4. Buat Branch HEAD_OFFICE (BR-HQ-XXX)"]
    C4 --> C5["5. Buat Warehouse CENTRAL_DC (WH-MAIN-XXX)"]
    C5 --> C6["6. Buat User COMPANY_OWNER + Role"]
    C6 --> C7["7. Tulis AuditLog TENANT_ONBOARDED"]
    C7 --> D["Auto-Login + Bind TenantContext -> Redirect /dashboard"]

    D --> S1["Setup 1: Profil Perusahaan & Master Dropdown (/tenant/settings, /master-options)"]
    S1 --> S2["Setup 2: Organisasi — Tambah Gudang/BAD_STOCK & User (/warehouses, /users)"]
    S2 --> S3["Setup 3: Katalog — Kategori -> Produk Multi-UOM & Pajak (/products)"]
    S3 --> S4["Setup 4: Daftar Harga GT/MT & Diskon (/price-lists)"]
    S4 --> S5["Setup 5: Stok Awal / Inbound GRN (/inventory, /inventory/grn)"]
    S5 --> S6["Setup 6: Master Pelanggan GT/MT & Rute (/customers, /routes)"]
    S6 --> O2C["Siap Transaksi O2C: Quotation -> SO -> Approval -> DO -> Invoice & Payment"]
```

---

## 3. Bedah Detail Proses Registrasi & Auto-Provisioning

### 3.1 Komponen Teknis Terlibat
- **Route Publik:** `GET /register-tenant` (`tenant.register`) & `POST /register-tenant` (`tenant.register.post`) pada `routes/web.php`.
- **Form UI:** `resources/views/auth/register-tenant.blade.php` (dropdown berjenjang Provinsi -> Kota berbasis `MasterOptions::PROVINCES_AND_CITIES`, sanitasi live input subdomain huruf kecil/dash).
- **Controller:** `app/Http/Controllers/TenantController.php`.
- **Service Provisioning:** `app/Domain/Tenant/Services/TenantManagerService.php`.
- **Middleware Isolasi:** `app/Http/Middleware/IdentifyTenantMiddleware.php`.

### 3.2 Matriks Validasi & Proteksi Keamanan Input
| Field | Aturan Validasi | Proteksi / Normalisasi |
| :--- | :--- | :--- |
| `company_name` | `required\|string\|max:150` | Nama legal holding & tenant |
| `subdomain` | `required\|min:3\|max:50\|alpha_dash\|unique:tenants,subdomain` | Di-slug otomatis via `Str::slug()`; memblokir reserved words (`www`, `admin`, `api`, `app`, `mail`, `superadmin`, `root`, `system`, `support`) |
| `tax_id_npwp` | `nullable\|string\|max:50` | Disimpan pada tabel `companies` |
| `province`, `city`, `address` | `required` | Dropdown standar wilayah Indonesia (`MasterOptions::PROVINCES_AND_CITIES`) |
| `admin_name`, `admin_phone` | `required\|max:100`, `nullable\|max:30` | Identitas PIC / Company Owner |
| `admin_email` | `required\|email\|unique:users,email` | Unik secara global untuk mendukung login dari root domain lintas tenant |
| `admin_password` | `required\|min:8\|confirmed` | Di-hash dengan `Hash::make()` |
| `plan_code` | *(Tidak diambil dari form)* | Dipaksa `'TRIAL-14D'` di server untuk mencegah manipulasi paket berbayar gratis |

### 3.3 Entitas yang Dibuat Otomatis (`TenantManagerService::registerTenant`)
1. **`Tenant`:** `code = TEN-{6-char}`, `status = 'trial'`, `trial_ends_at = +14 hari`, kuota dari `SubscriptionPlan` (`TRIAL-14D`) atau fallback (`max_users=3`, `max_companies=1`, `max_branches=1`, `max_warehouses=1`, `storage_limit_mb=500`), pengaturan default `IDR`, `Asia/Jakarta`, `d/m/Y`.
2. **`Subscription`:** `status = 'trial'`, `billing_cycle = 'monthly'`, `amount = 0`, periode 14 hari.
3. **`Company`:** `code = CMP-{4-char}`, `currency = 'IDR'`, `is_active = true`.
4. **`Branch`:** `code = BR-HQ-{3-char}`, `type = 'HEAD_OFFICE'`, `name = 'Kantor Pusat ' . company_name`.
5. **`Warehouse`:** `code = WH-MAIN-{3-char}`, `type = 'CENTRAL_DC'`, `name = 'Gudang Utama Pusat'`.
6. **`User`:** `role_title = 'COMPANY_OWNER'`, `channel_assignment = 'ALL'`, `status = 'active'`, `is_active = true`, mengaitkan role `company-owner` bila tersedia di tabel `roles`.
7. **`AuditLog`:** Aksi `TENANT_ONBOARDED` mencatat `tenant_name`, `subdomain`, dan `plan`.

### 3.4 Isolasi & Siklus Hidup Pasca-Login
- Setelah `registerTenant()` sukses, controller memanggil `Auth::login($result['user'])` dan `TenantContext::setTenant($result['tenant'])`, lalu mengarahkan ke `/dashboard`.
- Pada setiap request berikutnya, `IdentifyTenantMiddleware` mengunci user terautentikasi non-SuperAdmin strictly ke `$user->tenant` (menutup celah *header spoofing* `X-Tenant-ID`).
- Jika status tenant berubah menjadi `suspended` atau `trial_ends_at` habis (`isExpired()`), akses aplikasi dan API otomatis diblokir (`403`/`402`) dan login baru ditolak oleh `AuthController`.

---

## 4. Urutan Setup Data Pasca-Register (Dependency Chain)

Setelah register berhasil, database tenant masih kosong dari data master komersial & persediaan. Berikut urutan ketergantungan (*dependency chain*) agar tenant dapat menjalankan transaksi pertama:

| Tahap | Modul & Menu | Endpoint | Data yang Diisi | Prasyarat / Ketergantungan | Status Kesiapan |
| :-: | :--- | :--- | :--- | :--- | :--- |
| **1** | **Profil Perusahaan & Master Dropdown** | `/tenant/settings`, `/master-options` | NPWP, alamat legal, custom domain, penyesuaian satuan UOM / bank / alasan | Tenant aktif | Ada celah RBAC `tenants.edit` *(Temuan #1)* |
| **2** | **Struktur Organisasi (Cabang & Gudang)** | `/warehouses` *(Cabang: belum ada)* | Tambah gudang cabang / kanvas / karantina `BAD_STOCK` + zona/lorong | Kuota `max_branches`, `max_warehouses` | Gudang ada *(kuota belum dicek)*; **CRUD Cabang belum ada** |
| **3** | **Pengguna & Hak Akses** | `/users`, `/roles` | Tambah staf Sales GT/MT, Admin Gudang, Finance + assignment cabang & role | Cabang aktif + kuota `max_users` | Siap penuh (`QuotaEnforcerService` aktif) |
| **4** | **Kategori & Katalog Produk** | `/products` *(Kategori: belum ada)* | Kategori barang -> Produk, SKU/Barcode EAN-13 (auto), Multi-UOM, Pajak SKU, Foto | Wajib minimal 1 `Category` aktif | Produk & Import Excel siap; **CRUD Kategori belum ada** |
| **5** | **Daftar Harga & Diskon** | `/price-lists` | Price List GT & MT, item harga per UOM, cascading discount, approval | Produk & `ProductUnit` | Siap penuh (termasuk Import Excel & Clone) |
| **6** | **Stok Awal / Penerimaan Supplier** | `/inventory` (`assign-product`) atau `/inventory/grn` | Mapping produk ke gudang + `INITIAL_STOCK` (batch auto) atau Inbound GRN (`IN`) | Produk + Gudang | Siap penuh (immutable ledger & FEFO) |
| **7** | **Master Pelanggan & Plafon Kredit** | `/customers` | Toko GT / ritel MT, sub-channel, plafon kredit, TOP, kontrak MTA otomatis | Cabang + (opsional) Price List | Siap penuh |
| **8** | **Rute Kunjungan & Target Sales** | `/routes`, `/sales-targets` | Beat plan harian salesman, urutan GPS, target omzet bulanan | User Salesman + Customer | Siap penuh |
| **9** | **Transaksi Operasional (O2C)** | `/quotations` -> `/sales-orders` -> `/delivery-orders` -> `/finance` | Penawaran -> SO -> Approval -> Surat Jalan -> Faktur & Pembayaran | Tahap 4–7 terpenuhi | Siap penuh |

---

## 5. Temuan Audit Kritis & Celah Flow

| # | Severity | Lokasi File | Temuan Masalah | Dampak Nyata pada Tenant Baru | Solusi Teknis |
| :-: | :-: | :--- | :--- | :--- | :--- |
| **1** | **CRITICAL** | `RbacService.php` & `routes/web.php` | Route `PUT /tenant/settings` dan `POST /master-options` mensyaratkan `permission:tenants.edit`, tetapi fallback `COMPANY_OWNER` di `RbacService` hanya mengizinkan `['view', 'manage_settings']` pada modul `tenants` (tidak termasuk `'edit'`). | Pemilik perusahaan baru berisiko terkena **403 Forbidden** saat mencoba memperbarui profil perusahaannya sendiri atau mengelola Master Dropdown. | Tambahkan `'edit'` pada daftar izin modul `tenants` untuk `COMPANY_OWNER` di `checkLegacyRolePermission()` dan pastikan role `company-owner` ter-seed dengan `tenants.edit`. |
| **2** | **CRITICAL** | `Category.php` & `ProductController.php` | `ProductController::store()` mewajibkan `category_id`, namun belum ada menu/controller **CRUD Kategori Produk** dan model `Category` belum menggunakan `BelongsToTenant`. | Pada database produksi bersih tanpa seeder demo, tenant baru **tidak bisa membuat produk satu pun** karena daftar kategori kosong. | Tambahkan `tenant_id` (atau auto-seed kategori default per tenant saat onboarding) + sediakan menu CRUD Kategori Produk (`/categories`). |
| **3** | **HIGH** | `QuotaEnforcerService.php` & `WarehouseController.php` | - `WarehouseController::store()` belum memanggil `$quotaEnforcer->validateCanAddWarehouse($tenant)`.<br>- Belum ada menu **CRUD Cabang (`/branches`)** walaupun `validateCanAddBranch()` sudah tersedia.<br>- Provisioning tidak membuat gudang karantina `BAD_STOCK` default. | Tenant Trial bisa menembus kuota gudang tanpa batas; tenant berbayar tidak bisa menambah cabang secara mandiri; fitur Karantina Expiry & Retur Bad Stock butuh pembuatan gudang `BAD_STOCK` manual. | Tegakkan `validateCanAddWarehouse()` di `WarehouseController::store()`, buat CRUD Cabang (`/branches`) dengan `validateCanAddBranch()`, serta sediakan gudang karantina `BAD_STOCK` default saat provisioning (atau kecualikan `BAD_STOCK` dari kuota gudang jual). |
| **4** | **HIGH** | `TenantController.php` & `routes/web.php` | - `TenantController::register()` memanggil `Auth::login()` tanpa `$request->session()->regenerate()`.<br>- `POST /register-tenant` belum diproteksi middleware `throttle`. | Risiko *session fixation* saat auto-login dan kerentanan spam pendaftaran tenant massal oleh bot. | Tambahkan `$request->session()->regenerate()` setelah `Auth::login()` dan pasang `->middleware('throttle:5,1')` pada `POST /register-tenant`. |
| **5** | **MEDIUM** | `dashboard/index.blade.php` | Tidak ada *Onboarding Setup Checklist* / wizard bagi tenant baru setelah register; pengguna langsung melihat angka `0` di seluruh dashboard. | Pengguna baru tidak tahu urutan setup wajib (Produk -> Harga -> Stok Awal -> Pelanggan -> SO). | Tampilkan widget **Panduan Setup Awal (Progress 0–100%)** di bagian atas `/dashboard` yang otomatis hilang setelah tenant menyelesaikan setup dasar (Produk, Price List, Stok, Pelanggan, SO pertama). |
| **6** | **LOW** | `TenantController.php` & `AuthController.php` | - `showRegistrationForm()` masih men-query `$plans` yang tidak digunakan di blade.<br>- Belum tersedia alur verifikasi email & *Forgot/Reset Password*. | Query mubazir di halaman publik; user yang lupa sandi harus di-reset manual oleh admin. | Hapus query `$plans` tak terpakai pada `showRegistrationForm()` dan siapkan alur *Reset Password* berbasis token/email. |

---

## 6. Roadmap Perbaikan yang Direkomendasikan

### Fase 1 — Perbaikan Blocker & Keamanan (Prioritas Tinggi)
1. Perbaiki izin `tenants.edit` bagi `COMPANY_OWNER` di `RbacService`.
2. Tambahkan `$request->session()->regenerate()` di `TenantController::register()` dan middleware `throttle:5,1` di `POST /register-tenant`.
3. Auto-seed kategori produk dasar (misal *Makanan*, *Minuman*, *Kebutuhan Pokok*, *Umum*) + gudang karantina `BAD_STOCK` default pada `TenantManagerService::registerTenant()`, serta tambahkan CRUD Kategori (`/categories`) dan CRUD Cabang (`/branches`).
4. Tegakkan `QuotaEnforcerService::validateCanAddWarehouse()` di `WarehouseController::store()` dan `validateCanAddBranch()` di `BranchController::store()`.

### Fase 2 — Pengalaman Onboarding & Setup Data (Prioritas Menengah)
5. Tambahkan **Onboarding Setup Checklist** interaktif pada `/dashboard` yang melacak progres otomatis 6 langkah setup data hingga transaksi SO pertama berhasil dibuat.
6. Tambahkan **PHPUnit Feature Test End-to-End Onboarding** (`TenantOnboardingToFirstOrderTest`) yang menguji perjalanan penuh dari `POST /register-tenant` -> edit profil perusahaan -> tambah kategori/cabang/user -> buat produk -> buat price list -> isi stok awal -> buat pelanggan -> buat SO pertama tanpa error `403` maupun `500`.
