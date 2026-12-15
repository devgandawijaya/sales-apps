# Report Analisis Fitur & Alur Proses (Flow) Aplikasi
**Sistem:** Enterprise Multi-Branch Sales & Distribution SaaS (`d:\Frontend\sales-apps`)  
**Stack:** Laravel 11 · PHP 8.3-FPM (OPcache) · PostgreSQL 16 · Redis 7 · Blade + Tailwind CSS  
**Tanggal Report:** 15 Desember 2026  
**Status Verifikasi:** **89 / 89 PHPUnit Tests PASSED (595 Assertions, 0 Failures)**

---

## Ringkasan Arsitektur & Integrasi Lintas Modul

```mermaid
flowchart LR
    M1["1. Katalog & Master Harga"]
    M2["2. Logistik & Pergudangan"]
    M3["3. Keuangan & Piutang"]
    SO["Pesanan Penjualan & Surat Jalan"]

    M1 -->|"Master SKU, Multi-UOM, Harga GT/MT, Rute Toko"| SO
    M1 -->|"Master Produk Global"| M2
    M2 -->|"Reservasi & Potong Stok FEFO"| SO
    SO -->|"DO Dispatched/Delivered"| M3
    M3 -->|"Pelunasan & Pulihkan Plafon Kredit"| SO
```

> Seluruh modul berjalan di atas fondasi **Multi-Tenancy (`BelongsToTenant` + `TenantContext`)**, **RBAC Granular (`permission:<module>.<action>`)**, **Standardisasi Master Opsi 0-Query (`MasterOptions`)**, **Immutable Ledger** (stok & jejak audit), serta **Auto-Filter responsif (`data-auto-filter`, debounce 350 ms)**.

---

# 1. Modul Katalog & Master Harga

## 1.1 Menu Katalog Produk & Satuan (`/products`)

### Fitur yang Sudah Ada
- **Master Produk Global per Tenant:** Produk dikelola terpusat di tabel `products` (SKU unik per tenant, barcode, kategori, merek dengan `<datalist>` merek terdaftar, harga modal/COGS, berat, volume, dan status aktif/nonaktif).
- **Hierarki Multi-Satuan (Multi-UOM):** Satuan dasar terkecil (`base_uom`, dropdown baku `MasterOptions::BASE_UOMS`) otomatis tercatat di `product_units` (`conversion_factor = 1`), ditambah satuan kemasan bertingkat (`DUS`, `KARTON`, `PAK`, dll. dengan `conversion_factor >= 2`). `base_uom` terkunci otomatis pada halaman edit bila produk sudah memiliki stok atau transaksi.
- **Gambar Produk (Thumbnail & Galeri):** Upload foto utama (`image`) dan hingga 5 foto galeri tambahan (`gallery[]`, format `jpg/jpeg/png/webp`, maks. 2 MB) ke `storage/app/public/products/{tenant_id}/` dengan fallback SVG otomatis serta tombol hapus foto galeri.
- **Relasi ke Multi-Gudang:** Daftar produk menampilkan total stok lintas gudang sekaligus *pill* sebaran per kode gudang dan dapat difilter per gudang (`warehouse_id`).
- **Import Massal Excel (`.xlsx`/`.csv`):** Unduh template `.xlsx` resmi (`GET /products/import/template`), upload & proses upsert berdasarkan SKU (`POST /products/import`) melalui engine zero-dependency `app/Support/SpreadsheetHelper.php`, validasi per baris/kolom, anti-duplikasi SKU, dan laporan baris gagal.
- **Auto-Filter & Safe Delete:** Pencarian otomatis (nama, SKU, barcode, merek) + filter Kategori, Satuan Dasar, Gudang, dan Status. Produk yang sudah punya stok/riwayat transaksi tidak dihapus permanen, melainkan dinonaktifkan aman (`is_active = false`).

### Alur Proses (Flow)
```mermaid
flowchart TD
    A["Input Manual / Upload Excel Produk"] --> B["Normalisasi SKU Uppercase & Validasi UOM Baku"]
    B --> C{"SKU Sudah Ada?"}
    C -->|"Tidak"| D["Simpan products + product_units Dasar + Kemasan + Foto"]
    C -->|"Ya (Mode Import/Edit)"| E["Update Metadata (Kunci base_uom jika ada Stok/Order)"]
    D --> F["Tersedia di Katalog, Price List, & Mapping Gudang"]
    E --> F
```

- **File Utama:** `app/Http/Controllers/ProductController.php`, `app/Domain/Product/Models/Product.php`, `app/Domain/Product/Models/ProductImage.php`, `resources/views/products/index.blade.php`, `resources/views/products/show.blade.php`.

---

## 1.2 Menu Daftar Harga & Diskon (`/price-lists`)

### Fitur yang Sudah Ada
- **Segmentasi Saluran Pasar:** Mendukung pembedaan tarif per kanal `GT` (General Trade), `MT` (Modern Trade), `WHOLESALE`, `RETAIL`, dan `ALL`, dengan mata uang terstandar (`IDR`) dan periode berlaku efektif (`valid_from` s/d `valid_to`).
- **Harga Bertingkat & Diskon Item:** Setiap baris `price_list_items` menyimpan kombinasi unik `(price_list_id, product_id, product_unit_id, min_quantity)` beserta `unit_price`, `discount_percent` (0–100%), dan `discount_nominal` (Rp), serta menampilkan **Harga Net Efektif** secara langsung di UI.
- **Pricing Engine Otomatis (`PricingEngineService`):** Menentukan harga jual saat pembuatan Penawaran atau Pesanan Penjualan berdasarkan hierarki prioritas:
  1. Price List khusus pelanggan (`customers.price_list_id`) yang aktif & dalam rentang tanggal berlaku (memilih `min_quantity` tertinggi yang `<= qty`).
  2. Price List default saluran pelanggan (`GT` vs `MT`).
  3. Fallback Price List aktif lintas saluran untuk satuan sama.
  4. Konversi proporsional dari satuan lain pada produk sama.
  5. Markup COGS (`cost_price × 1.25 × conversion_factor`) jika belum ada price list, atau lempar `PriceNotFoundException`.
  - Khusus pelanggan `MT` dengan kontrak dagang (*Modern Trade Agreement*) aktif, diskon *on-invoice* dan *off-invoice rebate* diterapkan otomatis.
- **Import Massal Excel Harga & Diskon:** Template `.xlsx` per daftar harga (`GET /price-lists/{id}/import/template`) + upload upsert massal (`POST /price-lists/{id}/import`) dengan validasi SKU, UOM, min qty, harga, diskon `%`/`Rp`, dan laporan baris error.
- **Auto-Filter Multi-Kriteria:** Pencarian debounced (mencakup kode/nama daftar harga hingga SKU/nama produk di dalamnya), filter saluran, status aktif, dan tanggal efektif berlaku (`valid_date`).

### Alur Proses (Flow)
```mermaid
flowchart TD
    A["Buat Header Daftar Harga (Channel GT/MT & Periode Berlaku)"] --> B["Input Item Harga/Diskon Manual atau Import Excel"]
    B --> C["Validasi Kepemilikan Satuan (product_unit_id -> product_id)"]
    C --> D["Simpan price_list_items (unit_price, discount_percent, discount_nominal)"]
    D --> E["Dikonsumsi Otomatis oleh PricingEngineService saat Buat SO/Quotation"]
```

- **File Utama:** `app/Http/Controllers/PriceListController.php`, `app/Domain/Pricing/Services/PricingEngineService.php`, `resources/views/price_lists/index.blade.php`, `resources/views/price_lists/show.blade.php`.

---

## 1.3 Menu Jadwal Kunjungan Toko (`/routes`)

### Fitur yang Sudah Ada
- **Single Source of Truth Master Toko:** Data master toko tersentralisasi di modul **Data Pelanggan & Kredit (`/customers`)** mencakup kode toko, nama, segmen `GT`/`MT` & sub-channel, alamat, kota, koordinat GPS, telepon, dan status aktif — dengan tombol pintas langsung dari halaman `/routes`.
- **Manajemen Rute Salesman (Beat Plan):** Pembuatan jadwal rute (`POST /routes`) berisi kode rute, nama rayon, kantor cabang, salesman penanggung jawab, hari kunjungan (`Senin`–`Sabtu`), dan frekuensi (`Mingguan`, `Dua Mingguan`, `Bulanan`).
- **Mapping Salesman ke Daftar Toko Berurutan:** Penetapan toko dari Master Pelanggan ke rute (`POST /routes/{routeId}/customers`) lengkap dengan nomor urut kunjungan (`sequence_order`) dan hapus toko dari rute (`DELETE /routes/{routeId}/customers/{customerId}`), dimuat dalam single batch query (0 N+1).
- **Log Aktivitas Kunjungan Real-Time:** Tabel riwayat check-in GPS (`customer_visits`), hasil kunjungan (`VISITED`/alasan), catatan, dan status verifikasi radius geofence (`< 50m`).
- **Auto-Filter:** Filter otomatis berdasarkan kata kunci rute/salesman, pilihan Salesman, dan Hari Kunjungan.

### Alur Proses (Flow)
```mermaid
flowchart LR
    A["Master Toko di /customers"] --> B["Buat Jadwal Rute Salesman di /routes"]
    B --> C["Petakan Toko & Urutan Kunjungan (route_customers)"]
    C --> D["Eksekusi Kunjungan & Check-In GPS (customer_visits)"]
    D --> E["Pembuatan Taking Order / Kanvas di /sales-orders"]
```

- **File Utama:** `app/Http/Controllers/RoutePlanController.php`, `resources/views/routes/index.blade.php`.

---

# 2. Modul Logistik & Pergudangan

## 2.1 Menu Gudang & Stok Barang (`/inventory`)

### Fitur yang Sudah Ada
- **Kartu Stok Prioritas FEFO:** Menampilkan seluruh saldo batch (`stocks`) lintas gudang diurutkan berdasarkan tanggal kedaluwarsa terdekat (`expiry_date ASC`), menampilkan **Stok Fisik (`qty_on_hand`)**, **Terikat Pesanan (`qty_reserved`)**, **Stok Tersedia (`on_hand - reserved`)**, lokasi rak, dan indikator status FEFO (`Siap Alokasi` vs `Kedaluwarsa`).
- **Mapping Produk ke Gudang & Saldo Awal:** Modal **`+ Petakan Produk & Stok ke Gudang`** (`POST /inventory/assign-product`) untuk menetapkan `min_stock` (reorder point), `max_stock`, `rack_location` di `warehouse_products`, serta pengisian saldo awal batch opsional yang wajib melewati `StockLedgerService` (`INITIAL_STOCK`).
- **Indikator Stok Menipis:** Otomatis memberi penanda merah **`(Stok Menipis!)`** pada baris stok ketika `qty_on_hand <= min_stock`.
- **Pencarian Gudang Autocomplete & Auto-Filter:** Filter gudang memakai komponen autocomplete berbasis API `GET /api/warehouses/search?q=...` (debounce 250 ms, loading state, sinkron ID gudang) ditambah auto-filter pencarian produk/SKU/batch.
- **Ringkasan Transfer Terbaru:** Menampilkan 5 pengiriman antar-gudang terakhir beserta tautan langsung ke detail transfer.

- **File Utama:** `app/Http/Controllers/InventoryController.php`, `app/Domain/Inventory/Models/WarehouseProduct.php`, `resources/views/inventory/index.blade.php`.

---

## 2.2 Menu Master Data Gudang (`/warehouses`)

### Fitur yang Sudah Ada
- **CRUD Lengkap Multi-Cabang:** Tambah gudang (`POST /warehouses`), lihat & auto-filter (kode, nama, cabang, tipe, status, PIC), ubah data via modal (`PUT /warehouses/{id}`), toggle aktif/nonaktif (`POST /warehouses/{id}/toggle-status`), dan hapus aman (`DELETE /warehouses/{id}`).
- **Tipe Gudang Terstandar:** `CENTRAL_DC`, `BRANCH_MAIN`, `CANVASS_VAN`, `BAD_STOCK`, dan `TRANSIT`.
- **Atribut Operasional & Statistik:** Kode unik per tenant, penempatan cabang, alamat, nama & telepon Kepala Gudang (PIC), jumlah SKU terpetakan, jumlah batch aktif, dan total unit fisik.
- **Safe Delete & Audit Log:** Gudang yang memiliki stok, transfer, pesanan, atau ledger otomatis dinonaktifkan secara aman (tidak hard delete), dan setiap pembuatan/pembaruan tercatat di `audit_logs`.
- **API Autocomplete:** Endpoint `GET /api/warehouses/search` (tenant-scoped, aktif saja, maks. 20 hasil).

- **File Utama:** `app/Http/Controllers/WarehouseController.php`, `app/Domain/Organization/Models/Warehouse.php`, `resources/views/warehouses/index.blade.php`.

---

## 2.3 Menu Pengiriman Antar-Gudang (`/warehouse-transfers`)

### Fitur yang Sudah Ada
- **Form Transfer FEFO Anti-Error:** *Cascading dropdown* `Gudang Asal → Produk → Satuan → Batch Tersedia (FEFO)` yang mengisi tanggal kedaluwarsa asli secara otomatis dan memvalidasi kecukupan stok tersedia (`qty_sent × conversion_factor <= available`) di server sebelum draft dibuat.
- **Alur Approval & Isolasi In-Transit:** Kontrol penuh status dokumen dari `DRAFT` hingga penerimaan fisik dengan isolasi stok selama perjalanan (stok gudang tujuan belum bertambah sebelum diterima).
- **Penerimaan Parsial & Kondisi Fisik:** Gudang tujuan menginput `qty_received` (dibatasi `0 <= qty_received <= qty_sent`) dan kondisi (`GOOD`/`DAMAGED`); sistem menghitung `discrepancy_qty` otomatis dan hanya menambahkan barang berkondisi `GOOD` ke stok tujuan (dikonversi ke Base UOM).
- **Dokumen Cetak Surat Jalan Transfer:** Halaman cetak resmi (`GET /warehouse-transfers/{id}/print`) memuat nomor transfer, gudang asal-tujuan, supir & plat nomor, rincian batch/exp/qty, log approval, dan 3 blok tanda tangan.

### Alur Proses (Flow) & State
```mermaid
stateDiagram-v2
    [*] --> DRAFT : Create Transfer (Validasi Stok & FEFO)
    DRAFT --> SUBMITTED : Submit untuk Approval
    SUBMITTED --> APPROVED : Approve Manager
    SUBMITTED --> REJECTED : Reject (Alasan Wajib)
    APPROVED --> IN_TRANSIT : Dispatch (Potong Stok Asal -> Ledger TRANSFER_OUT)
    IN_TRANSIT --> COMPLETED : Receive Full & Good (Tambah Stok Tujuan -> Ledger TRANSFER_IN)
    IN_TRANSIT --> RECEIVED_PARTIAL : Receive Kurang / Ada Rusak
    COMPLETED --> [*]
    RECEIVED_PARTIAL --> [*]
    REJECTED --> [*]
```

- **File Utama:** `app/Http/Controllers/WarehouseTransferController.php`, `app/Domain/Inventory/Services/InterBranchTransferService.php`, `resources/views/inventory/transfers/create.blade.php`, `resources/views/inventory/transfers/show.blade.php`, `resources/views/inventory/transfers/print.blade.php`.

---

## 2.4 Menu Pemeriksaan Stok Fisik / Stock Opname (`/stock-opname`)

### Fitur yang Sudah Ada
- **Inisiasi Sesi & Freeze Snapshot:** Pilihan cabang → gudang tervalidasi, metode `CYCLE_COUNT` / `WALL_TO_WALL` / `SPOT_CHECK`, serta mode **Blind Count** (menyembunyikan stok sistem dari petugas hitung agar hasil objektif).
- **Count Sheet & Variansi Otomatis:** Input `physical_qty` per batch dan `reason_code` baku (`MISCOUNT`, `DAMAGED`, `EXPIRED`, `THEFT`, `FOUND`). Sistem otomatis menghitung `discrepancy_qty` dan nilai variansi COGS (`discrepancy_cogs_value`).
- **Otorisasi & Posting Otomatis ke Ledger:** Setelah disetujui manager (`POST /stock-opname/{id}/post`), sistem memperbarui `stocks.qty_on_hand` dan menulis `OPNAME_ADJUST_IN` atau `OPNAME_ADJUST_OUT` ke Buku Besar Stok secara atomic. Jika ditolak, wajib memilih/mengisi alasan penolakan.
- **Cetak Berita Acara Stock Opname:** Halaman cetak resmi (`GET /stock-opname/{id}/print`) lengkap dengan ringkasan variansi COGS dan kolom tanda tangan Auditor, Kepala Gudang, dan Manager/Finance.

### Alur Proses (Flow)
```mermaid
stateDiagram-v2
    [*] --> IN_PROGRESS : Mulai Sesi & Freeze Snapshot Stok Buku
    IN_PROGRESS --> SUBMITTED : Simpan Hasil Hitung Fisik & Alasan Selisih
    SUBMITTED --> POSTED : Approve Manager (Update stocks + Posting Ledger)
    SUBMITTED --> REJECTED : Reject (Alasan Wajib)
    POSTED --> [*]
    REJECTED --> [*]
```

- **File Utama:** `app/Http/Controllers/StockOpnameController.php`, `resources/views/inventory/opname/create.blade.php`, `resources/views/inventory/opname/show.blade.php`, `resources/views/inventory/opname/print.blade.php`.

---

## 2.5 Menu Riwayat Mutasi Stok (`/inventory/ledger`)

### Fitur yang Sudah Ada
- **Buku Besar Append-Only (Immutable):** Model `StockLedgerEntry` memblokir mutasi `update()` dan `delete()`. Entri hanya tercatat saat transaksi valid terposting melalui `StockLedgerService::recordEntry()` (saldo tidak pernah minus berkat validasi & row locking `lockForUpdate()`).
- **Kolom Audit Lengkap:** Waktu Transaksi, Gudang, SKU & Nama Produk, No. Batch, Tipe Mutasi (`IN`, `OUT`, `TRANSFER_OUT`, `TRANSFER_IN`, `OPNAME_ADJUST_IN`, `OPNAME_ADJUST_OUT`, `RETURN_GOOD_STOCK`, `RETURN_BAD_STOCK`), Nomor & Sumber Dokumen (`DELIVERY_ORDER`, `STOCK_TRANSFER`, `STOCK_OPNAME`, `SALES_RETURN`, `INITIAL_STOCK`), Perubahan Qty (`+/-`), **Saldo Awal (`qty_before`)**, **Saldo Akhir (`qty_after`)**, Nilai Total COGS, dan **Petugas / Aktor (`creator`)**.
- **Auto-Filter & Ekspor CSV:** Filter otomatis berdasarkan Gudang, Jenis Mutasi, Sumber Dokumen, dan pencarian Batch/No. Referensi + ekspor CSV (`GET /inventory/ledger/export`) sesuai filter aktif.

- **File Utama:** `app/Http/Controllers/StockLedgerController.php`, `app/Domain/Inventory/Services/StockLedgerService.php`, `resources/views/inventory/ledger/index.blade.php`.

---

## 2.6 Menu Peringatan Kadaluarsa (`/inventory/expiry-alerts`)

### Fitur yang Sudah Ada
- **Deteksi Dini FEFO & Klasifikasi Urgensi:** Memindai seluruh batch bersaldo `qty_on_hand > 0` hingga ambang batas terpilih (`< 30`, `< 60`, `< 90`, `< 180` hari) dengan 4 tingkat urgensi & rekomendasi aksi otomatis:
  - **`EXPIRED` (≤ 0 hari):** *Karantina ke Gudang Bad Stock & Proses Pemusnahan / Retur Principal*.
  - **`CRITICAL` (1–30 hari):** *Prioritas Ekstrem FEFO, Diskon Cuci Gudang, atau Tarik Display*.
  - **`WARNING` (31–60 hari):** *Prioritas Alokasi FEFO & Dorong Promo Penjualan GT/MT*.
  - **`NOTICE` (61–90+ hari):** *Pantau Perputaran Stok & Prioritaskan Pengiriman Pertama*.
- **KPI Valuasi Persediaan:** Menampilkan Total Fisik On-Hand, Total Valuasi Aset (Rp), Jumlah Batch Kritis/Expired, dan Jumlah Batch Peringatan dinamis sesuai `$threshold`.
- **Auto-Filter, Ekspor CSV & Cetak Laporan:** Filter pencarian produk/SKU/batch, Gudang, Tingkat Urgensi, dan Ambang Hari, disertai tombol **Unduh CSV** (`GET /inventory/expiry-alerts/export`) dan **Cetak Laporan** (`GET /inventory/expiry-alerts/print`).

- **File Utama:** `app/Domain/Inventory/Services/InventoryAnalyticsService.php`, `app/Http/Controllers/StockLedgerController.php`, `resources/views/inventory/alerts/index.blade.php`, `resources/views/inventory/alerts/print.blade.php`.

---

# 3. Modul Keuangan & Piutang

## 3.1 Menu Faktur & Tagihan Piutang (`/finance`)

### Fitur yang Sudah Ada
- **Dashboard AR Aging Schedule:** Rekap otomatis piutang terbuka dalam 4 kategori risiko jatuh tempo (`Lancar 0–30 Hari`, `Jatuh Tempo 31–60 Hari`, `Kritis 61–90 Hari`, `Macet > 90 Hari`) + Total Piutang Belum Terbayar + Ekspor CSV AR Aging (`GET /finance/ar-aging/export`).
- **Penerbitan Faktur Komersial & Pajak (`GenerateInvoiceService`):** Hanya dapat diterbitkan dari Surat Jalan (`DISPATCHED`/`DELIVERED`), bersifat idempoten (anti faktur ganda), menghitung `due_date` dari TOP pelanggan, dan men-generate Nomor Faktur per cabang serta NSFP e-Faktur (`010.000-YY.XXXXXXXX`) lengkap dengan cetak faktur (`GET /finance/invoices/{id}/print`).
- **Pembatalan / Void Faktur Atomic (`POST /finance/invoices/{id}/void`):** Tersedia bagi user berizin `finance.approve` untuk faktur yang belum dibayar dan tanpa giro pending — mengubah status menjadi `VOID`, menolkan `balance_due`, memulihkan `current_credit_used` pelanggan, dan mencatat `INVOICE_VOIDED` di `audit_logs`.
- **Pencatatan Pembayaran & Alokasi FIFO (`RecordPaymentService`):**
  - Mendukung `CASH`, `BANK_TRANSFER`, `GIRO`, dan `CHECK` dengan form kondisional (pilihan bank standar dari `MasterOptions::BANKS`; pembayaran `CASH` otomatis membersihkan metadata bank/giro; `GIRO` wajib menyertakan `giro_due_date`).
  - Alokasi otomatis ke faktur terbuka secara FIFO (`due_date ASC`), mencegah pembayaran melebihi sisa tagihan (`FIN_001_OVERPAYMENT`), dan langsung memulihkan plafon kredit pelanggan untuk metode selain Giro pending.
- **Kliring Bilyet Giro (`POST /finance/payments/{id}/clear-giro`):** Pembayaran Giro dicatat `PENDING` (tidak langsung melunasi faktur) dan menyediakan tombol **`✓ Cairkan Giro`** di tabel Riwayat Pembayaran untuk melunasi faktur terkait serta memulihkan plafon kredit setelah dana cair di bank.
- **Auto-Filter Faktur:** Pencarian debounced (No. Faktur, NSFP, Nama Pelanggan) dan filter status (`UNPAID`, `PARTIAL`, `OVERDUE`, `PAID`, `VOID`).

### Alur Proses (Flow) & State Faktur
```mermaid
stateDiagram-v2
    [*] --> UNPAID : Terbitkan Faktur dari DO (DISPATCHED/DELIVERED)
    UNPAID --> PARTIAL : Pembayaran Cleared < balance_due
    UNPAID --> PAID : Pelunasan Cleared / Giro Cair
    UNPAID --> OVERDUE : Lewat due_date
    UNPAID --> VOID : Void Faktur (paid_amount == 0 & tanpa Giro Pending)
    OVERDUE --> PARTIAL : Cicilan Cleared
    OVERDUE --> PAID : Pelunasan Penuh / Giro Cair
    OVERDUE --> VOID : Void Faktur (paid_amount == 0)
    PARTIAL --> PAID : Pelunasan Sisa / Giro Cair
    PAID --> [*]
    VOID --> [*]
```

- **File Utama:** `app/Http/Controllers/FinanceController.php`, `app/Domain/Sales/Services/GenerateInvoiceService.php`, `app/Domain/Sales/Services/RecordPaymentService.php`, `resources/views/finance/index.blade.php`, `resources/views/finance/invoices/show.blade.php`, `resources/views/finance/payments/create.blade.php`.

---

# 4. Analisis Fitur Eksisting, Matriks Kontrol & Alur End-to-End

## 4.1 Matriks Modul, Route, Hak Akses RBAC & Tabel Utama

| Modul / Menu | Route Utama | Permission RBAC | Tabel Database Utama | Fitur Cetak / Ekspor / Import |
|---|---|---|---|---|
| **Katalog Produk & Satuan** | `/products` | `products.{view,create,edit,delete}` | `products`, `product_units`, `product_images`, `categories` | Import Excel `.xlsx`/`.csv` + Template |
| **Daftar Harga & Diskon** | `/price-lists` | `products.{view,create,edit,delete}` | `price_lists`, `price_list_items`, `modern_trade_agreements` | Import Excel `.xlsx`/`.csv` + Template |
| **Jadwal Kunjungan Toko** | `/routes` | `sales.{view,create,edit}` | `sales_routes`, `route_customers`, `customer_visits`, `customers` | Mapping Rute & Log GPS |
| **Gudang & Stok Barang** | `/inventory` | `inventory.{view,adjust_stock}` | `stocks`, `warehouse_products`, `warehouses` | Autocomplete API `/api/warehouses/search` |
| **Master Data Gudang** | `/warehouses` | `inventory.{view,create,edit}` | `warehouses`, `branches` | Safe Delete + Audit Log |
| **Pengiriman Antar-Gudang** | `/warehouse-transfers` | `inventory.{view,create,edit,approve,reject}` | `stock_transfers`, `stock_transfer_items` | Cetak Surat Jalan Transfer (`/print`) |
| **Pemeriksaan Stok Fisik** | `/stock-opname` | `inventory.{view,adjust_stock,approve,reject}` | `stock_opnames`, `stock_opname_items` | Cetak Berita Acara Opname (`/print`) |
| **Riwayat Mutasi Stok** | `/inventory/ledger` | `inventory.{view,export}` | `stock_ledger_entries` (Immutable) | Unduh CSV Kartu Stok (`/export`) |
| **Peringatan Kadaluarsa** | `/inventory/expiry-alerts` | `inventory.{view,export}` | `stocks`, `products`, `warehouses` | Unduh CSV (`/export`) & Cetak (`/print`) |
| **Faktur & Tagihan Piutang** | `/finance` | `finance.{view,create,approve,print,export}` | `invoices`, `payments`, `payment_allocations`, `customers` | Cetak Faktur Pajak & Unduh CSV AR Aging |

## 4.2 Alur Proses Bisnis End-to-End (Order-to-Cash & Inventory Control)

```mermaid
flowchart TD
    S1["1. Setup Master: Produk Multi-UOM, Harga GT/MT, Gudang, Pelanggan & Rute"] --> S2["2. Saldo Awal / Stok Masuk via Ledger (INITIAL_STOCK)"]
    S2 --> S3["3. Salesman Kunjungi Toko & Buat Quotation / Sales Order"]
    S3 --> S4["4. Validasi Plafon Kredit, Overdue, Harga GT/MT & Reservasi Stok FEFO"]
    S4 --> S5{"Perlu Approval?"}
    S5 -->|"Ya"| S6["Approval Manager (Approve / Reject -> Rilis Stok & Kredit)"]
    S5 -->|"Tidak / Approved"| S7["Terbitkan & Dispatch Surat Jalan (DO) -> Potong Stok Fisik (Ledger OUT)"]
    S7 --> S8["Terbitkan Faktur Penjualan & NSFP (Status UNPAID)"]
    S8 --> S9["Catat Pembayaran FIFO (Tunai/Transfer Langsung Lunas; Giro Tunggu Kliring)"]
    S9 --> S10["Kliring Giro / Pelunasan Penuh -> Status PAID & Pulihkan Kredit"]
    S2 -.->|"Kontrol Gudang"| S11["Transfer Antar-Gudang, Stock Opname, & Pantau Expiry Alert FEFO"]
```

## 4.3 Catatan Analisis Kualitas, Integritas & Performa Sistem Saat Ini

1. **Integritas Data & Keamanan:**
   - Seluruh input krusial terstandarisasi via `MasterOptions` (tidak bergantung free-text rawan typo), di-scope ke `tenant_id`, dan diproteksi transaksi DB atomic dengan `lockForUpdate()`.
   - `StockLedgerEntry` dan `AuditLog` bersifat **immutable** (update/delete diblokir di level model) dengan redaksi otomatis kredensial (`[REDACTED]`).
   - Penanganan error terstandardisasi lewat `ErrorCode` + `HumanError` (bahasa Indonesia umum, tidak membocorkan SQLSTATE/stack trace internal).
2. **Performa Runtime:**
   - Didukung 12 indeks komposit PostgreSQL, 0-query `MasterOptions`, proyeksi kolom minimal, OPcache (`revalidate_freq = 60`), `realpath_cache_size = 16M`, dan Composer classmap (latensi respons steady-state live `131–319 ms`).
3. **Verifikasi Otomatis Penuh:**
   - **18 Test Suites · 89 Tests PASSED · 595 Assertions · 0 Failures** (mencakup seluruh alur Katalog, Harga, Rute, Gudang, Transfer, Opname, Ledger, Expiry Alert, Keuangan/Giro/Void, RBAC, Multi-Tenancy, Audit Log, dan Landing Page).
