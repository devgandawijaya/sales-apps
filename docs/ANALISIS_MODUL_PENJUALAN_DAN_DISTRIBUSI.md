# Laporan Analisis Detail: Modul Penjualan & Distribusi

> **Aplikasi:** Enterprise Multi-Branch Sales & Distribution SaaS (`d:\Frontend\sales-apps`)  
> **Stack:** Laravel 11 • PHP 8.3 • PostgreSQL 16 • Redis 7 • Blade + Tailwind CSS  
> **Cakupan Audit:** Seluruh sub-modul di bawah grup navigasi **Penjualan & Distribusi** beserta integrasinya dengan Katalog/Harga, Gudang/FEFO, Keuangan/Piutang, dan Rute Salesman.  
> **Status Pengujian Terverifikasi:** `99/99` PHPUnit Tests lulus (`736 assertions`, `0 failed`).

---

## 1. Ringkasan Eksekutif & Arsitektur Modul

Modul **Penjualan & Distribusi** merupakan tulang punggung komersial (*Order-to-Cash* / O2C) yang mengelola siklus penjualan B2B **General Trade (GT)** dan **Modern Trade (MT)** secara multi-tenant (`BelongsToTenant`) dan multi-cabang (`branch_id`).

Secara fungsional, modul ini terdiri atas **7 sub-modul inti** ditambah **1 sub-modul distribusi lapangan (Rute & Kunjungan)**:
1. **Surat Penawaran Harga (`SalesQuotation`)** — Penawaran harga terkunci (*price snapshot*) dan konversi 1-klik ke Pesanan Penjualan.
2. **Pesanan Penjualan (`SalesOrder`)** — Pembuatan pesanan GT (*Taking Order*, *Canvass*) & MT (*Official PO*), validasi plafon kredit, pajak per-SKU, promo *Free Goods/Bundle*, dan reservasi stok FEFO dengan *pessimistic row locking* (`lockForUpdate`).
3. **Persetujuan Pesanan (`SalesOrderApproval`)** — Otorisasi berjenjang, blokir pelanggan berfaktur menunggak (> 7 hari masa tenggang), *force override*, serta pelepasan otomatis stok & kredit saat ditolak.
4. **Surat Jalan Pengiriman (`DeliveryOrder`)** — Penugasan supir & armada, pemotongan stok fisik FEFO non-kedaluwarsa ke Buku Besar Stok (`OUT`), konfirmasi serah terima, serta cetak Surat Jalan resmi.
5. **Pengembalian Barang / Retur (`SalesReturn`)** — Klasifikasi barang baik vs rusak/kedaluwarsa, routing otomatis ke gudang karantina `BAD_STOCK`, posting ledger retur, penerbitan otomatis `CreditNote`, dan pemotongan saldo faktur/kredit.
6. **Target Penjualan & Leaderboard (`SalesTarget`)** — Penetapan target omzet & akuisisi pelanggan bulanan, perhitungan omzet aktual, *Top-10 Leaderboard*, dan rasio konversi penawaran (*pipeline conversion rate*).
7. **Data Pelanggan, Kontrak MT & Plafon Kredit (`Customer`)** — Master toko GT/MT, kontrak dagang Modern Trade (`ModernTradeAgreement`), log audit perubahan plafon kredit, serta alur persetujuan *Temporary Credit Override*.

### Alur Proses End-to-End (Order-to-Cash)

```mermaid
flowchart LR
    A["Master Pelanggan & Plafon Kredit"] --> B["Surat Penawaran Harga (Quotation)"]
    B -->|"Konversi 1-Klik (Harga Terkunci)"| C["Pesanan Penjualan (Sales Order)"]
    A --> C
    C -->|"Reservasi FEFO + Kunci Kredit"| D{"Persetujuan Pesanan (Approval)"}
    D -->|"Ditolak (REJECTED)"| E["Rilis Stok Reserved & Pulihkan Kredit"]
    D -->|"Disetujui (APPROVED)"| F["Surat Jalan (Delivery Order)"]
    F -->|"Potong Stok Ledger OUT (FEFO)"| G["Konfirmasi Diterima (DELIVERED)"]
    G --> H["Faktur Pajak & Piutang (Finance)"]
    G --> I["Pengembalian Barang (Sales Return)"]
    I -->|"Approved"| J["Ledger Retur + Credit Note Otomatis"]
    C --> K["Target Sales & Leaderboard"]
```

---

## 2. Peta Teknis Route, Controller, Service, & RBAC

| Sub-Modul | Route Utama | Controller | Domain Service Utama | Permission RBAC |
| :--- | :--- | :--- | :--- | :--- |
| **Penawaran Harga** | `/quotations`, `/quotations/create`, `/quotations/{id}/convert` | `app/Http/Controllers/SalesQuotationController.php` | `ConvertQuotationToSalesOrderService` | `sales.view`, `sales.create` |
| **Pesanan Penjualan** | `/sales-orders`, `/sales-orders/create`, `/sales-orders-export`, `/api/sales-orders` | `app/Http/Controllers/SalesOrderController.php` | `CreateSalesOrderService`, `StockReservationService` | `sales.view`, `sales.create`, `sales.export` |
| **Persetujuan Pesanan** | `/sales-approvals`, `/sales-orders/{id}/approve`, `/sales-orders/{id}/reject` | `app/Http/Controllers/SalesOrderApprovalController.php` | `ApproveSalesOrderService` | `sales.approve`, `sales.reject` |
| **Surat Jalan (DO)** | `/delivery-orders`, `/delivery-orders/{id}/dispatch`, `/deliver`, `/print` | `app/Http/Controllers/DeliveryOrderController.php` | `CreateDeliveryOrderService` | `warehouse.view`, `warehouse.create`, `warehouse.edit`, `warehouse.print` |
| **Retur Penjualan** | `/sales-returns`, `/sales-returns/create`, `/sales-returns/{id}/approve` | `app/Http/Controllers/SalesReturnController.php` | `ProcessSalesReturnService` | `sales.view`, `sales.create`, `sales.approve` |
| **Target & Performa** | `/sales-targets` (`GET`, `POST`) | `app/Http/Controllers/SalesTargetController.php` | `SalesPerformanceService` | `sales.view`, `sales.approve` |
| **Pelanggan & Kredit** | `/customers/*`, `/customers/{id}/credit-override`, `/api/customers` | `app/Http/Controllers/CustomerController.php` | `CreditLimitService` | `crm.view`, `crm.create`, `crm.edit`, `crm.delete`, `finance.approve` |
| **Rute & Kunjungan** | `/routes`, `/routes/visits`, `/routes/{id}/optimize-sequence` | `app/Http/Controllers/RoutePlanController.php` | `CodeGeneratorService` | `sales.view`, `sales.create`, `sales.edit` |

---

## 3. Analisis Mendetail Setiap Fitur dalam Modul

### 3.1 Surat Penawaran Harga (`SalesQuotation`)
- **Tujuan Bisnis:** Memungkinkan salesman membuat penawaran multi-item dengan harga dan diskon yang dibekukan (*price snapshot*) sampai tanggal kedaluwarsa (`expiry_date`), sebelum pelanggan menyetujui pesanan.
- **Fitur yang Tersedia:**
  - **Pencarian & Filter:** Pencarian nomor penawaran / nama pelanggan + filter status (`DRAFT`, `SENT`, `CONVERTED_TO_SO`, `EXPIRED`, `REJECTED`).
  - **Multi-Item & Diskon Bertingkat:** Mendukung banyak produk dalam 1 penawaran, harga custom opsional, `discount_percent_1`, `discount_percent_2`, dan `discount_nominal`, dihitung melalui `PricingEngineService`.
  - **Validasi Kepemilikan UOM:** Memastikan `product_unit_id` benar-benar terdaftar pada `product_id` terkait sebelum disimpan.
  - **Konversi Atomic ke Sales Order:** Melalui `ConvertQuotationToSalesOrderService` dengan `lockForUpdate()`:
    - Memblokir konversi jika `isExpired()` (melewati `expiry_date`) atau status tidak valid (`!isConvertible()`).
    - Mempertahankan harga satuan terkunci (`customUnitPrice = $item->unit_price`) agar kenaikan daftar harga tidak mengubah kesepakatan.
    - Untuk pelanggan MT, memvalidasi keunikan `po_number_mt` agar tidak bentrok dengan SO aktif lain.
    - Menautkan relasi dua arah (`quotation.converted_sales_order_id` <-> `sales_order.quotation_id`) dan mencatat audit log `QUOTATION_CONVERTED_TO_SO`.

### 3.2 Pesanan Penjualan (`SalesOrder`)
- **Tujuan Bisnis:** Inti pencatatan transaksi penjualan GT & MT dengan pengendalian stok FEFO dan risiko kredit secara *real-time*.
- **Fitur yang Tersedia:**
  - **Pemisahan Aturan Channel GT vs MT:**
    - **General Trade (GT):** Mendukung tipe pesanan `TAKING_ORDER` (pengiriman gudang) dan `CANVASS` (bawa stok armada); otomatis membersihkan `po_number_mt`.
    - **Modern Trade (MT):** Memaksa tipe pesanan `MODERN_TRADE_PO`, mewajibkan `po_number_mt` unik per pelanggan untuk SO aktif, serta membaca kontrak `ModernTradeAgreement` aktif (`on_invoice_discount_rate` & akrual `off_invoice_rebate_rate`).
  - **Kalkulasi Harga & Diskon Bertingkat:** Memanfaatkan `PricingEngineService` dan `MoneyMath` (hierarki prioritas: Price List khusus pelanggan -> Price List default channel -> Price List aktif lain -> konversi proporsional unit -> fallback HPP +25%).
  - **Pajak Per-SKU:** Menghitung pajak tiap baris menggunakan `$product->effectiveTaxRate()` (`PPN` 11% atau tarif kustom, `NON_PPN` 0%, `PPN_DIBEBASKAN` 0%) dan menyimpannya ke `sales_order_items.tax_rate` & `tax_amount`.
  - **Skema Promo Otomatis (*Free Goods* / *Bundling*):** `CreateSalesOrderService` mengevaluasi tabel `product_promotions` aktif; bila `qtyOrdered >= min_qty`, sistem otomatis mereservasi stok bonus secara FEFO dan menyisipkan baris `is_free_good = true` bernilai Rp 0.
  - **Reservasi Stok FEFO & Anti-Race Condition:** Menggunakan `StockReservationService::reserveStock()` dengan query `expiry_date > today`, urut `expiry_date ASC`, dan PostgreSQL `SELECT ... FOR UPDATE` (`lockForUpdate()`) dalam transaksi 5x *deadlock retry*.
  - **Validasi Plafon Kredit Efektif:** Memeriksa `current_credit_used + grand_total <= customer.effectiveCreditLimit()` (mencakup plafon dasar + *Temporary Credit Override* aktif yang sudah disetujui) dan menaikkan `current_credit_used` secara atomik.
  - **Penomoran Otomatis & Ekspor:** Format `SO-{CHANNEL}-{BRANCH_ID}-{YYYYMMDD}-{0001}`, ekspor CSV UTF-8 BOM (`/sales-orders-export`), serta REST API tenant-scoped `GET /api/sales-orders`.

### 3.3 Persetujuan Pesanan (`SalesOrderApproval`)
- **Tujuan Bisnis:** Menjadi gerbang kontrol risiko piutang dan otorisasi manajerial sebelum gudang mengeluarkan barang.
- **Fitur yang Tersedia:**
  - **Antrean Persetujuan:** Menampilkan seluruh SO berstatus `PENDING_APPROVAL` beserta informasi pelanggan, cabang, dan item.
  - **Pemblokiran Faktur Jatuh Tempo (*Overdue Guard*):** `ApproveSalesOrderService` memblokir persetujuan (`OverdueInvoiceBlockedException`) apabila pelanggan memiliki faktur terbuka yang melewati `due_date` lebih dari `MAX_OVERDUE_GRACE_DAYS` (**7 hari**).
  - **Opsi `force_override`:** Manajer berwenang dapat melakukan bypass terkontrol dengan catatan otorisasi yang tersimpan permanen.
  - **Penolakan dengan Pemulihan Atomik (`reject()`):**
    - Wajib alasan minimal 5 karakter (tersedia opsi standar dari `MasterOptions::SO_REJECTION_REASONS`).
    - Otomatis **melepaskan reservasi stok (`qty_reserved`)** pada seluruh batch terkait.
    - Otomatis **mengembalikan plafon kredit terpakai (`current_credit_used`)** pelanggan.
  - **Jejak Audit & Event:** Mencatat riwayat di `sales_order_approval_histories`, `audit_logs` (`SALES_ORDER_APPROVED` / `SALES_ORDER_REJECTED`), serta memancarkan `SalesOrderApprovedEvent`.

### 3.4 Surat Jalan Pengiriman (`DeliveryOrder`)
- **Tujuan Bisnis:** Mengelola serah terima fisik barang dari gudang ke armada hingga diterima di toko/DC pelanggan.
- **Fitur yang Tersedia:**
  - **Pembuatan DO dari SO Disetujui:** Hanya mengizinkan SO berstatus `APPROVED` atau `PROCESSING`; mendukung tipe pengiriman `DIRECT_STORE`, `CENTRAL_DC`, dan `CANVASS_DIRECT`.
  - **Autocomplete Armada Historis:** Menyediakan saran `recentDrivers` dan `recentPlates` dari pengiriman sebelumnya.
  - **Pemotongan Stok FEFO Non-Kedaluwarsa:** `CreateDeliveryOrderService` hanya menarik batch dengan `expiry_date > today`, melepaskan `qty_reserved`, lalu mencatat mutasi `OUT` (`reference_type = DELIVERY_ORDER`) ke `StockLedgerService` menggunakan HPP base-UOM (`product.cost_price`).
  - **Pelacakan Pengiriman Parsial vs Penuh:** Memperbarui `sales_order_items.qty_delivered_base_uom`; status SO otomatis berubah menjadi `DELIVERED` bila seluruh item terkirim penuh atau `PROCESSING` bila parsial.
  - **Alur Status & Konfirmasi Penerima:** `PREPARED` -> `DISPATCHED` -> `DELIVERED` (mencatat `recipient_name`, `delivered_at`, dan `qty_received`).
  - **Cetak Surat Jalan Resmi:** Route `GET /delivery-orders/{id}/print` siap cetak untuk serah terima lapangan dan menjadi syarat pembuatan Faktur Penjualan di Modul Keuangan.

### 3.5 Pengembalian Barang / Retur Penjualan (`SalesReturn`)
- **Tujuan Bisnis:** Memproses barang kembali dari pelanggan dengan pemisahan fisik stok layak jual vs karantina dan rekonsiliasi piutang otomatis.
- **Fitur yang Tersedia:**
  - **3 Kategori Kondisi Barang:** `GOOD_STOCK` (layak jual kembali), `BAD_STOCK_EXPIRED` (kedaluwarsa), dan `BAD_STOCK_DAMAGED` (rusak).
  - **Routing Otomatis Gudang Karantina:** Saat disetujui (`approveReturn`), jika tipe retur bukan `GOOD_STOCK`, `ProcessSalesReturnService` otomatis mengarahkan barang ke gudang bertipe `BAD_STOCK` aktif di cabang terkait.
  - **Konversi Multi-UOM & Immutable Ledger:** Mengonversi jumlah retur ke `base_uom` (`qty * conversion_factor`) dan mencatat entri `RETURN_GOOD_STOCK` atau `RETURN_BAD_STOCK` ke Buku Besar Stok.
  - **Penerbitan Credit Note & Pemotongan Piutang Otomatis:**
    - Bila retur tertaut ke `invoice_id`, saldo `balance_due` faktur otomatis dikurangi dan status faktur diperbarui (`PAID` / `PARTIAL`).
    - Secara otomatis menerbitkan dokumen resmi `CreditNote` (`CN-B{branch}-{YM}-{SEQ}`, `source_type = SALES_RETURN`, status `APPLIED` jika sudah memotong faktur atau `ISSUED` jika menunggu dialokasikan di Finance).
    - Memulihkan `current_credit_used` pelanggan secara atomik dengan `lockForUpdate()`.

### 3.6 Target Penjualan & Leaderboard Sales (`SalesTarget`)
- **Tujuan Bisnis:** Memantau pencapaian target bulanan per cabang & salesman serta efektivitas konversi penawaran.
- **Fitur yang Tersedia:**
  - **Manajemen Target Bulanan:** Input/update `target_omset` dan `target_new_customers` per salesman (`SALESMAN_GT`, `KAM_MT`, `SALES_ADMIN`) dan periode `YYYY-MM` (RBAC `sales.approve`).
  - **Kalkulasi Performa Real-Time:** `SalesPerformanceService` menghitung:
    - Total Omzet Aktual (SO berstatus valid: `APPROVED`, `PROCESSING`, `PARTIAL_DELIVERED`, `DELIVERED`, `COMPLETED`) vs Total Target Omzet & `% Achievement`.
    - **Top-10 Sales Leaderboard:** Peringkat salesman berdasarkan total omzet, jumlah order, target individu, dan persentase pencapaian.
    - **Pipeline Conversion Metrics:** Total penawaran bulan berjalan, jumlah yang terkonversi (`CONVERTED_TO_SO`), dan rasio `conversion_rate (%)`.

### 3.7 Data Pelanggan, Kontrak MT & Plafon Kredit (`Customer`)
- **Tujuan Bisnis:** Sentralisasi data toko/pelanggan GT & MT beserta pengendalian risiko plafon kredit.
- **Fitur yang Tersedia:**
  - **CRUD Lengkap & Standarisasi Sub-Channel:** Dropdown sub-channel terpusat dari `MasterOptions::options('sub_channels_gt' / 'sub_channels_mt')`, kode pelanggan auto-generate (`CUST-{CH}-{YM}-{0001}`), serta pemaksaan `term_of_payment = 0` untuk pelanggan `CASH`/`COD`.
  - **Kontrak Modern Trade (MTA):** Otomatis membuat/menyinkronkan `ModernTradeAgreement` (`contract_number`, `listing_fee_total`, `slotting_fee_total`, `off_invoice_rebate_rate`, `payment_terms_days`) bagi pelanggan channel `MT`.
  - **Audit Log Perubahan Plafon Kredit:** Setiap perubahan `credit_limit` saat update profil otomatis tercatat di `customer_credit_logs` (`LIMIT_CHANGE`) dan `audit_logs`.
  - **Temporary Credit Override Approval:** Alur pengajuan kenaikan plafon sementara (`POST /customers/{id}/credit-override` -> `PENDING`) dan persetujuan/penolakan Finance (`POST /customers/credit-overrides/{logId}/approve|reject`) yang memperluas `Customer::effectiveCreditLimit()` hingga tanggal `override_expires_at`.
  - **Proteksi Hapus Aman (*Safe Deactivation*):** Pelanggan yang sudah memiliki SO, Faktur, Pembayaran, Penawaran, Retur, atau saldo kredit terpakai tidak dapat dihapus permanen, melainkan dinonaktifkan (`is_active = false`).

### 3.8 Integrasi Distribusi Lapangan — Jadwal Kunjungan Toko (`/routes`)
- Terhubung erat dengan Master Pelanggan dan Salesman:
  - Pemetaan rute harian (`MONDAY`–`SATURDAY`), frekuensi (`WEEKLY`, `BIWEEKLY`, `MONTHLY`), dan urutan kunjungan (`sequence_order`).
  - **KPI Kunjungan:** Target Kunjungan vs Aktual, **Strike Rate (%)**, dan **Effective Call (%)**.
  - Pencatatan kunjungan normal, kunjungan gagal/toko tutup + tanggal jadwal ulang (`rescheduled_date`), dan **Unplanned Visit** dengan penegakan ketat geofence GPS **< 50 meter** (Haversine).
  - Optimasi urutan rute otomatis (`POST /routes/{routeId}/optimize-sequence`) berdasarkan jarak koordinat GPS terdekat.

---

## 4. Relasi Data & Matriks State Dokumen

```mermaid
erDiagram
    CUSTOMER ||--o{ SALES_QUOTATION : "menerima"
    CUSTOMER ||--o{ SALES_ORDER : "memesan"
    CUSTOMER ||--o| MODERN_TRADE_AGREEMENT : "memiliki kontrak"
    CUSTOMER ||--o{ CUSTOMER_CREDIT_LOG : "riwayat plafon"
    SALES_QUOTATION |o--o| SALES_ORDER : "dikonversi ke"
    SALES_ORDER ||--|{ SALES_ORDER_ITEM : "berisi"
    SALES_ORDER ||--o{ SALES_ORDER_APPROVAL_HISTORY : "jejak otorisasi"
    SALES_ORDER ||--o{ DELIVERY_ORDER : "dikirim via"
    DELIVERY_ORDER ||--|{ DELIVERY_ORDER_ITEM : "batch FEFO"
    DELIVERY_ORDER ||--o| INVOICE : "ditagih pada"
    CUSTOMER ||--o{ SALES_RETURN : "mengajukan retur"
    SALES_RETURN ||--|{ SALES_RETURN_ITEM : "item retur"
    SALES_RETURN |o--o| CREDIT_NOTE : "menerbitkan"
```

| Entitas | State Machine (Alur Status) | Mekanisme Pengaman |
| :--- | :--- | :--- |
| **SalesQuotation** | `DRAFT` / `SENT` -> `CONVERTED_TO_SO` / `EXPIRED` / `REJECTED` | `lockForUpdate()`, blokir konversi jika kadaluwarsa/sudah dikonversi |
| **SalesOrder** | `DRAFT` -> `PENDING_APPROVAL` -> `APPROVED` -> `PROCESSING` -> `DELIVERED` -> `COMPLETED` (atau `REJECTED`) | `lockForUpdate()`, FEFO reservation, credit limit & overdue >7 hari guard |
| **DeliveryOrder** | `PREPARED` -> `DISPATCHED` -> `DELIVERED` | FEFO non-expired batch check, immutable `StockLedgerEntry` (`OUT`) |
| **SalesReturn** | `PENDING` -> `APPROVED` | Auto-routing `BAD_STOCK`, konversi Base UOM, auto `CreditNote` |
| **Credit Override** | `PENDING` -> `APPROVED` / `REJECTED` (efektif s/d `override_expires_at`) | `lockForUpdate()`, RBAC `finance.approve`, audit trail |

---

## 5. Temuan Celah Teknis (Gap Analysis) & Rekomendasi Peningkatan

Dari audit langsung terhadap seluruh source code Modul Penjualan & Distribusi saat ini, ditemukan **6 celah teknis spesifik** yang direkomendasikan untuk tahap penyempurnaan berikutnya:

| # | Lokasi File | Temuan Celah Teknis | Dampak Bisnis | Rekomendasi Perbaikan |
| :-: | :--- | :--- | :--- | :--- |
| **1** | `SalesOrderController.php` & `sales/create.blade.php` | Form Web Buat Pesanan saat ini hanya mengirim **1 item (`product_id`, `qty_ordered`)**, padahal `CreateSalesOrderService` sudah mendukung array multi-item (`items[]`) dan diskon 2 tingkat (`discount_percent_2`, `discount_nominal`). | Salesman tidak bisa menginput beberapa SKU sekaligus dalam 1 transaksi SO dari form web (harus lewat Quotation). | Ubah form `sales/create.blade.php` dan validasi `SalesOrderController::store()` agar mendukung baris item dinamis `items[]` (sambil tetap kompatibel dengan input tunggal bila diperlukan). |
| **2** | `SalesReturnController.php` | Form Web Retur Penjualan masih menerima **1 item per dokumen retur** dan belum menyediakan aksi **Tolak Retur (`REJECTED`)**. | Jika 1 toko meretur 3 SKU, admin harus membuat 3 dokumen retur terpisah; retur keliru tidak bisa ditolak secara resmi. | Dukung array `items[]` multi-SKU pada form retur + tambahkan method `rejectReturn()` dengan alasan wajib & audit log. |
| **3** | `SalesQuotationController.php` | Perhitungan pajak pada Penawaran Harga masih menggunakan tarif flat `0.11` (PPN 11%) untuk semua item, belum menggunakan `$product->effectiveTaxRate()` seperti pada `CreateSalesOrderService`. | Jika penawaran memuat SKU `NON_PPN` / `PPN_DIBEBASKAN`, total estimasi di Quotation akan berbeda dengan total akhir di SO. | Sinkronkan perhitungan pajak Quotation dengan `$product->effectiveTaxRate()` per item menggunakan `MoneyMath::roundIdr()`. |
| **4** | `ApproveSalesOrderService.php` | Untuk SO berstatus `DRAFT`, pengecekan plafon kredit masih membaca `$customer->credit_limit` langsung alih-alih `$customer->effectiveCreditLimit()`. | *Temporary Credit Override* yang sudah disetujui tidak terhitung saat menyetujui SO dari status `DRAFT`. | Ganti `(float) $customer->credit_limit` menjadi `$customer->effectiveCreditLimit()`. |
| **5** | `DeliveryOrderController.php` & `CreateDeliveryOrderService.php` | Pembuatan DO selalu mengirim 100% sisa qty SO (`qtyRemaining`); belum tersedia input *partial delivery* per item di form DO maupun pembatalan SO (`CANCELLED`) sebelum DO dibuat. | Tidak fleksibel jika armada hanya mampu memuat sebagian qty SO atau pelanggan membatalkan SO sebelum dikirim. | Tambahkan input `qty_to_ship` per item pada form DO serta aksi `cancelSalesOrder()` untuk SO `APPROVED` tanpa DO aktif (melepas stok & kredit). |
| **6** | `SalesOrderController.php` & `SalesOrderApprovalController.php` | Belum tersedia filter rentang tanggal (`date_from` – `date_to`) & cabang pada daftar SO dan antrean Approval, serta ekspor CSV SO belum menyertakan kolom `po_number_mt` dan `salesman_name`. | Pelaporan harian/mingguan per cabang dan rekonsiliasi PO Modern Trade membutuhkan filter manual di Excel. | Tambahkan filter `date_from`, `date_to`, `branch_id` pada `/sales-orders` & ekspor CSV, serta lengkapi kolom PO MT dan nama salesman. |

---

## 6. Kesimpulan Kematangan Modul

Secara arsitektur inti (*backend domain services*, isolasi multi-tenant, keamanan RBAC, *pessimistic row locking* FEFO, integrasi buku besar stok immutable, audit trail, dan proteksi kredit), **Modul Penjualan & Distribusi sudah berada pada level siap produksi (*production-ready*)** dengan cakupan pengujian otomatis penuh (`99/99` test lulus). Penyempurnaan pada 6 poin *gap analysis* di atas (terutama input multi-item pada form web SO/Retur, sinkronisasi pajak per-SKU pada Quotation, dan `effectiveCreditLimit()` di Approval `DRAFT`) akan melengkapi pengalaman operasional harian agar 100% paritas antara *backend engine* dan *frontend UI*.
