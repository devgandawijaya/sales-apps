<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MobileApiController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\RoutePlanController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\SalesQuotationController;
use App\Http\Controllers\SalesOrderApprovalController;
use App\Http\Controllers\SalesTargetController;
use App\Http\Controllers\WarehouseTransferController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockLedgerController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\LandingSettingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\SystemOptionController;
use App\Http\Controllers\InboundGrnController;
use App\Http\Controllers\TutorialController;
use App\Models\LandingSlide;
use App\Models\LandingSetting;
use App\Domain\Tenant\TenantContext;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Models\Stock;

// =============================================================================
// AUTHENTICATION & ONBOARDING ROUTES
// =============================================================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.post');
Route::post('/login/quick/{id}', [AuthController::class, 'quickLogin'])->name('login.quick');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Self-Service Password Reset (Throttled)
Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');

// Production Health Check (DB + Cache + Storage)
Route::get('/health', [HealthController::class, 'check'])->name('health.check');

// Mobile Salesman Bearer Token API (Stateless Auth, Tenant-Pinned & RBAC-Protected)
Route::post('/api/v1/auth/token', [MobileApiController::class, 'issueToken'])
    ->middleware('throttle:20,1')
    ->name('api.mobile.token');

Route::prefix('api/v1')->middleware(['api.token', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [MobileApiController::class, 'revokeCurrentToken'])->name('api.mobile.logout');
    Route::get('/mobile/me', [MobileApiController::class, 'me'])->name('api.mobile.me');
    Route::get('/mobile/routes', [MobileApiController::class, 'routes'])->middleware('permission:sales.view')->name('api.mobile.routes');
    Route::post('/mobile/visits', [MobileApiController::class, 'recordVisit'])->middleware('permission:sales.create')->name('api.mobile.visits.store');
    Route::get('/mobile/customers', [MobileApiController::class, 'customers'])->middleware('permission:crm.view')->name('api.mobile.customers');
    Route::get('/mobile/products', [MobileApiController::class, 'products'])->middleware('permission:products.view')->name('api.mobile.products');
});

// SaaS Self-Onboarding
Route::get('/register-tenant', [TenantController::class, 'showRegistrationForm'])->name('tenant.register');
Route::post('/register-tenant', [TenantController::class, 'register'])->middleware('throttle:10,1')->name('tenant.register.post');

// =============================================================================
// WEB APPLICATION CORE ROUTES
// =============================================================================
// Landing Page (100% dari database: slides, settings, dan statistik live — tanpa data dummy)
Route::get('/', function () {
    $liveStats = [
        'active_tenants' => 0,
        'active_warehouses' => 0,
        'total_roles' => 0,
        'total_permissions' => 0,
    ];

    try {
        $slides = \Illuminate\Support\Facades\Cache::remember(
            LandingSettingController::CACHE_KEY_SLIDES,
            600,
            fn () => LandingSlide::active()->get()
        );
        $settings = \Illuminate\Support\Facades\Cache::remember(
            LandingSettingController::CACHE_KEY_SETTINGS,
            600,
            fn () => LandingSetting::getAllSettings()
        );
        $liveStats = \Illuminate\Support\Facades\Cache::remember(
            LandingSettingController::CACHE_KEY_STATS,
            300,
            fn () => [
                'active_tenants' => \App\Domain\Tenant\Models\Tenant::where('status', 'active')->count(),
                'active_warehouses' => \App\Domain\Organization\Models\Warehouse::withoutGlobalScopes()->where('is_active', true)->count(),
                'total_roles' => \App\Domain\Security\Models\Role::count(),
                'total_permissions' => \App\Domain\Security\Models\Permission::count(),
            ]
        );
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::warning('Landing page DB/cache read error: ' . $e->getMessage());
        $slides = collect();
        $settings = [];
    }

    return view('landing', compact('slides', 'settings', 'liveStats'));
})->name('landing');

// =============================================================================
// PROTECTED CORE APPLICATION & API ROUTES (MEMERLUKAN AUTENTIKASI & RBAC)
// =============================================================================
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Sales Orders (Pesanan Penjualan)
    Route::get('/sales-orders', [SalesOrderController::class, 'index'])->middleware('permission:sales.view')->name('sales.index');
    Route::get('/sales-orders/create', [SalesOrderController::class, 'create'])->middleware('permission:sales.create')->name('sales.create');
    Route::post('/sales-orders', [SalesOrderController::class, 'store'])->middleware('permission:sales.create')->name('sales.store');
    Route::get('/sales-orders-export', [SalesOrderController::class, 'exportOrders'])->middleware('permission:sales.export')->name('sales.export');
    Route::get('/sales-orders/{id}', [SalesOrderController::class, 'show'])->middleware('permission:sales.view')->name('sales.show');
    Route::post('/sales-orders/{id}/cancel', [SalesOrderController::class, 'cancel'])->middleware('permission:sales.reject')->name('sales.cancel');

    // Delivery Orders / Surat Jalan
    Route::get('/delivery-orders', [DeliveryOrderController::class, 'index'])->middleware('permission:warehouse.view')->name('delivery-orders.index');
    Route::get('/delivery-orders/create', [DeliveryOrderController::class, 'create'])->middleware('permission:warehouse.create')->name('delivery-orders.create');
    Route::post('/delivery-orders', [DeliveryOrderController::class, 'store'])->middleware('permission:warehouse.create')->name('delivery-orders.store');
    Route::get('/delivery-orders/{id}', [DeliveryOrderController::class, 'show'])->middleware('permission:warehouse.view')->name('delivery-orders.show');
    Route::post('/delivery-orders/{id}/dispatch', [DeliveryOrderController::class, 'dispatchOrder'])->middleware('permission:warehouse.edit')->name('delivery-orders.dispatch');
    Route::post('/delivery-orders/{id}/deliver', [DeliveryOrderController::class, 'deliverOrder'])->middleware('permission:warehouse.edit')->name('delivery-orders.deliver');
    Route::get('/delivery-orders/{id}/print', [DeliveryOrderController::class, 'printOrder'])->middleware('permission:warehouse.print')->name('delivery-orders.print');

    // Sales Quotations (Penawaran Harga)
    Route::get('/quotations', [SalesQuotationController::class, 'index'])->middleware('permission:sales.view')->name('quotations.index');
    Route::get('/quotations/create', [SalesQuotationController::class, 'create'])->middleware('permission:sales.create')->name('quotations.create');
    Route::post('/quotations', [SalesQuotationController::class, 'store'])->middleware('permission:sales.create')->name('quotations.store');
    Route::get('/quotations/{id}', [SalesQuotationController::class, 'show'])->middleware('permission:sales.view')->name('quotations.show');
    Route::post('/quotations/{id}/convert', [SalesQuotationController::class, 'convertToSalesOrder'])->middleware('permission:sales.create')->name('quotations.convert');

    // Sales Order Approval Workflow
    Route::get('/sales-approvals', [SalesOrderApprovalController::class, 'index'])->middleware('permission:sales.approve')->name('sales.approvals.index');
    Route::post('/sales-orders/{id}/approve', [SalesOrderApprovalController::class, 'approve'])->middleware('permission:sales.approve')->name('sales.approvals.approve');
    Route::post('/sales-orders/{id}/reject', [SalesOrderApprovalController::class, 'reject'])->middleware('permission:sales.reject')->name('sales.approvals.reject');

    // Sales Targets & Leaderboard
    Route::get('/sales-targets', [SalesTargetController::class, 'index'])->middleware('permission:sales.view')->name('sales.targets.index');
    Route::post('/sales-targets', [SalesTargetController::class, 'store'])->middleware('permission:sales.approve')->name('sales.targets.store');

    // Pelanggan & Plafon Kredit (Full CRUD + Credit Override & Log)
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:crm.view')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:crm.create')->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:crm.create')->name('customers.store');
    Route::get('/customers/{id}', [CustomerController::class, 'show'])->middleware('permission:crm.view')->name('customers.show');
    Route::get('/customers/{id}/edit', [CustomerController::class, 'edit'])->middleware('permission:crm.edit')->name('customers.edit');
    Route::put('/customers/{id}', [CustomerController::class, 'update'])->middleware('permission:crm.edit')->name('customers.update');
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->middleware('permission:crm.delete')->name('customers.destroy');
    Route::post('/customers/{id}/credit-override', [CustomerController::class, 'requestCreditOverride'])->middleware('permission:crm.edit')->name('customers.credit-override.request');
    Route::post('/customers/credit-overrides/{logId}/approve', [CustomerController::class, 'approveCreditOverride'])->middleware('permission:finance.approve')->name('customers.credit-override.approve');
    Route::post('/customers/credit-overrides/{logId}/reject', [CustomerController::class, 'rejectCreditOverride'])->middleware('permission:finance.approve')->name('customers.credit-override.reject');

    // Master Produk & Satuan Multi-UOM (Full CRUD + Import Excel + Gallery + Bundling/Free Goods)
    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::get('/products/import/template', [ProductController::class, 'downloadImportTemplate'])->middleware('permission:products.create')->name('products.import.template');
    Route::post('/products/import', [ProductController::class, 'importExcel'])->middleware('permission:products.create')->name('products.import');
    Route::post('/products/promotions', [ProductController::class, 'storePromotion'])->middleware('permission:products.edit')->name('products.promotions.store');
    Route::delete('/products/promotions/{promoId}', [ProductController::class, 'destroyPromotion'])->middleware('permission:products.edit')->name('products.promotions.destroy');
    Route::get('/products/create', [ProductController::class, 'create'])->middleware('permission:products.create')->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:products.create')->name('products.store');
    Route::get('/products/{id}', [ProductController::class, 'show'])->middleware('permission:products.view')->name('products.show');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
    Route::put('/products/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit')->name('products.update');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('products.destroy');
    Route::delete('/products/{productId}/images/{imageId}', [ProductController::class, 'destroyImage'])->middleware('permission:products.edit')->name('products.images.destroy');

    // Kategori Produk (Tenant-Scoped CRUD)
    Route::get('/categories', [CategoryController::class, 'index'])->middleware('permission:products.view')->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('permission:products.create')->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->middleware('permission:products.edit')->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->middleware('permission:products.delete')->name('categories.destroy');

    // Master Daftar Harga & Matriks Diskon Satuan (Price Lists + Import Excel + Clone + Approval)
    Route::get('/price-lists', [PriceListController::class, 'index'])->middleware('permission:products.view')->name('price-lists.index');
    Route::get('/price-lists/create', [PriceListController::class, 'create'])->middleware('permission:products.create')->name('price-lists.create');
    Route::post('/price-lists', [PriceListController::class, 'store'])->middleware('permission:products.create')->name('price-lists.store');
    Route::get('/price-lists/{id}', [PriceListController::class, 'show'])->middleware('permission:products.view')->name('price-lists.show');
    Route::get('/price-lists/{id}/edit', [PriceListController::class, 'edit'])->middleware('permission:products.edit')->name('price-lists.edit');
    Route::put('/price-lists/{id}', [PriceListController::class, 'update'])->middleware('permission:products.edit')->name('price-lists.update');
    Route::post('/price-lists/{id}/clone', [PriceListController::class, 'clonePriceList'])->middleware('permission:products.create')->name('price-lists.clone');
    Route::post('/price-lists/{id}/submit-approval', [PriceListController::class, 'submitApproval'])->middleware('permission:products.edit')->name('price-lists.submit-approval');
    Route::post('/price-lists/{id}/approve', [PriceListController::class, 'approve'])->middleware('permission:products.edit')->name('price-lists.approve');
    Route::post('/price-lists/{id}/reject', [PriceListController::class, 'reject'])->middleware('permission:products.edit')->name('price-lists.reject');
    Route::delete('/price-lists/{id}', [PriceListController::class, 'destroy'])->middleware('permission:products.delete')->name('price-lists.destroy');
    Route::post('/price-lists/{id}/items', [PriceListController::class, 'storeItem'])->middleware('permission:products.edit')->name('price-lists.items.store');
    Route::get('/price-lists/{id}/import/template', [PriceListController::class, 'downloadItemsImportTemplate'])->middleware('permission:products.edit')->name('price-lists.items.import.template');
    Route::post('/price-lists/{id}/import', [PriceListController::class, 'importItemsExcel'])->middleware('permission:products.edit')->name('price-lists.items.import');
    Route::delete('/price-lists/{id}/items/{itemId}', [PriceListController::class, 'destroyItem'])->middleware('permission:products.edit')->name('price-lists.items.destroy');

    // Gudang & Stok FEFO + CRUD Master Gudang + Mapping Produk-Gudang + Inbound GRN + Autocomplete/Drilldown API
    Route::get('/inventory', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.index');
    Route::post('/inventory/assign-product', [InventoryController::class, 'assignProduct'])->middleware('permission:inventory.adjust_stock')->name('inventory.assign-product');
    Route::get('/api/inventory/product-stock-status', [InventoryController::class, 'productStockStatusApi'])->middleware('permission:inventory.view')->name('api.inventory.product-stock-status');
    Route::get('/api/inventory/reserved-breakdown', [InventoryController::class, 'reservedBreakdownApi'])->middleware('permission:inventory.view')->name('api.inventory.reserved-breakdown');
    Route::get('/inventory/grn', [InboundGrnController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.grn.index');
    Route::get('/inventory/grn/create', [InboundGrnController::class, 'create'])->middleware('permission:inventory.create')->name('inventory.grn.create');
    Route::post('/inventory/grn', [InboundGrnController::class, 'store'])->middleware('permission:inventory.create')->name('inventory.grn.store');
    Route::get('/inventory/grn/{id}', [InboundGrnController::class, 'show'])->middleware('permission:inventory.view')->name('inventory.grn.show');
    Route::get('/warehouses', [WarehouseController::class, 'index'])->middleware('permission:inventory.view')->name('warehouses.index');
    Route::post('/warehouses', [WarehouseController::class, 'store'])->middleware('permission:inventory.create')->name('warehouses.store');
    Route::put('/warehouses/{id}', [WarehouseController::class, 'update'])->middleware('permission:inventory.edit')->name('warehouses.update');
    Route::post('/warehouses/{id}/toggle-status', [WarehouseController::class, 'toggleStatus'])->middleware('permission:inventory.edit')->name('warehouses.toggle-status');
    Route::post('/warehouses/{id}/user-access', [WarehouseController::class, 'syncUserAccess'])->middleware('permission:inventory.edit')->name('warehouses.user-access');
    Route::delete('/warehouses/{id}', [WarehouseController::class, 'destroy'])->middleware('permission:inventory.edit')->name('warehouses.destroy');
    Route::get('/api/warehouses/search', [WarehouseController::class, 'searchApi'])->middleware('permission:inventory.view')->name('api.warehouses.search');

    // Multi-Warehouse Transfers (Inter-Branch Workflow + Print Surat Jalan + Cancel)
    Route::get('/warehouse-transfers', [WarehouseTransferController::class, 'index'])->middleware('permission:inventory.view')->name('transfers.index');
    Route::get('/warehouse-transfers/create', [WarehouseTransferController::class, 'create'])->middleware('permission:inventory.create')->name('transfers.create');
    Route::post('/warehouse-transfers', [WarehouseTransferController::class, 'store'])->middleware('permission:inventory.create')->name('transfers.store');
    Route::get('/warehouse-transfers/{id}', [WarehouseTransferController::class, 'show'])->middleware('permission:inventory.view')->name('transfers.show');
    Route::get('/warehouse-transfers/{id}/print', [WarehouseTransferController::class, 'print'])->middleware('permission:inventory.view')->name('transfers.print');
    Route::post('/warehouse-transfers/{id}/submit', [WarehouseTransferController::class, 'submit'])->middleware('permission:inventory.edit')->name('transfers.submit');
    Route::post('/warehouse-transfers/{id}/approve', [WarehouseTransferController::class, 'approve'])->middleware('permission:inventory.approve')->name('transfers.approve');
    Route::post('/warehouse-transfers/{id}/cancel', [WarehouseTransferController::class, 'cancel'])->middleware('permission:inventory.approve')->name('transfers.cancel');
    Route::post('/warehouse-transfers/{id}/dispatch', [WarehouseTransferController::class, 'dispatch'])->middleware('permission:inventory.edit')->name('transfers.dispatch');
    Route::post('/warehouse-transfers/{id}/receive', [WarehouseTransferController::class, 'receive'])->middleware('permission:inventory.edit')->name('transfers.receive');
    Route::post('/warehouse-transfers/{id}/reconcile', [WarehouseTransferController::class, 'reconcile'])->middleware('permission:inventory.approve')->name('transfers.reconcile');
    Route::post('/warehouse-transfers/{id}/reject', [WarehouseTransferController::class, 'reject'])->middleware('permission:inventory.reject')->name('transfers.reject');

    // Stock Opname & Cycle Counting (+ Print Berita Acara + Recount)
    Route::get('/stock-opname', [StockOpnameController::class, 'index'])->middleware('permission:inventory.view')->name('opname.index');
    Route::get('/stock-opname/create', [StockOpnameController::class, 'create'])->middleware('permission:inventory.adjust_stock')->name('opname.create');
    Route::post('/stock-opname', [StockOpnameController::class, 'store'])->middleware('permission:inventory.adjust_stock')->name('opname.store');
    Route::get('/stock-opname/{id}', [StockOpnameController::class, 'show'])->middleware('permission:inventory.view')->name('opname.show');
    Route::get('/stock-opname/{id}/print', [StockOpnameController::class, 'print'])->middleware('permission:inventory.view')->name('opname.print');
    Route::post('/stock-opname/{id}/count', [StockOpnameController::class, 'recordCount'])->middleware('permission:inventory.adjust_stock')->name('opname.count');
    Route::post('/stock-opname/{id}/recount', [StockOpnameController::class, 'requestRecount'])->middleware('permission:inventory.approve')->name('opname.recount');
    Route::post('/stock-opname/{id}/post', [StockOpnameController::class, 'postAdjustment'])->middleware('permission:inventory.approve')->name('opname.post');
    Route::post('/stock-opname/{id}/reject', [StockOpnameController::class, 'reject'])->middleware('permission:inventory.reject')->name('opname.reject');

    // Immutable Stock Ledger & Expiry Alerts (+ Export & Print)
    Route::get('/inventory/ledger', [StockLedgerController::class, 'ledger'])->middleware('permission:inventory.view')->name('inventory.ledger');
    Route::get('/inventory/ledger/export', [StockLedgerController::class, 'exportLedger'])->middleware('permission:inventory.export')->name('inventory.ledger.export');
    Route::get('/inventory/expiry-alerts', [StockLedgerController::class, 'expiryAlerts'])->middleware('permission:inventory.view')->name('inventory.expiry-alerts');
    Route::get('/inventory/expiry-alerts/export', [StockLedgerController::class, 'exportExpiryAlerts'])->middleware('permission:inventory.export')->name('inventory.expiry-alerts.export');
    Route::get('/inventory/expiry-alerts/print', [StockLedgerController::class, 'printExpiryAlerts'])->middleware('permission:inventory.view')->name('inventory.expiry-alerts.print');
    Route::post('/inventory/expiry-alerts/quarantine', [StockLedgerController::class, 'quarantineBatch'])->middleware('permission:inventory.adjust_stock')->name('inventory.expiry-alerts.quarantine');

    // Keuangan, Faktur Pajak, Pembayaran, Credit Note, Tukar Faktur & AR Aging
    Route::get('/finance', [FinanceController::class, 'index'])->middleware('permission:finance.view')->name('finance.index');
    Route::get('/finance/invoices/create', [FinanceController::class, 'createInvoice'])->middleware('permission:finance.create')->name('finance.invoices.create');
    Route::post('/finance/invoices', [FinanceController::class, 'storeInvoice'])->middleware('permission:finance.create')->name('finance.invoices.store');
    Route::get('/finance/invoices/exchange-receipt', [FinanceController::class, 'printExchangeReceipt'])->middleware('permission:finance.print')->name('finance.invoices.exchange-receipt');
    Route::get('/finance/invoices/{id}', [FinanceController::class, 'showInvoice'])->middleware('permission:finance.view')->name('finance.invoices.show');
    Route::get('/finance/invoices/{id}/print', [FinanceController::class, 'printInvoice'])->middleware('permission:finance.print')->name('finance.invoices.print');
    Route::post('/finance/invoices/{id}/void', [FinanceController::class, 'voidInvoice'])->middleware('permission:finance.approve')->name('finance.invoices.void');
    Route::get('/finance/payments/create', [FinanceController::class, 'createPayment'])->middleware('permission:finance.create')->name('finance.payments.create');
    Route::post('/finance/payments', [FinanceController::class, 'storePayment'])->middleware('permission:finance.create')->name('finance.payments.store');
    Route::post('/finance/payments/{id}/clear-giro', [FinanceController::class, 'clearGiro'])->middleware('permission:finance.approve')->name('finance.payments.clear-giro');
    Route::post('/finance/payments/{id}/bounce-giro', [FinanceController::class, 'bounceGiro'])->middleware('permission:finance.approve')->name('finance.payments.bounce-giro');
    Route::post('/finance/rebates/accrue', [FinanceController::class, 'accrueMtRebates'])->middleware('permission:finance.approve')->name('finance.rebates.accrue');
    Route::post('/finance/rebates/{id}/settle', [FinanceController::class, 'settleMtRebate'])->middleware('permission:finance.approve')->name('finance.rebates.settle');
    Route::post('/finance/credit-notes', [FinanceController::class, 'storeCreditNote'])->middleware('permission:finance.approve')->name('finance.credit-notes.store');
    Route::post('/finance/credit-notes/{id}/apply', [FinanceController::class, 'applyCreditNote'])->middleware('permission:finance.approve')->name('finance.credit-notes.apply');
    Route::get('/finance/ar-aging/export', [FinanceController::class, 'exportArAging'])->middleware('permission:finance.export')->name('finance.ar-aging.export');

    // Manajemen Retur Penjualan (Good vs Bad Stock)
    Route::get('/sales-returns', [SalesReturnController::class, 'index'])->middleware('permission:sales.view')->name('returns.index');
    Route::get('/sales-returns/create', [SalesReturnController::class, 'create'])->middleware('permission:sales.create')->name('returns.create');
    Route::post('/sales-returns', [SalesReturnController::class, 'store'])->middleware('permission:sales.create')->name('returns.store');
    Route::get('/sales-returns/{id}', [SalesReturnController::class, 'show'])->middleware('permission:sales.view')->name('returns.show');
    Route::post('/sales-returns/{id}/approve', [SalesReturnController::class, 'approve'])->middleware('permission:sales.approve')->name('returns.approve');
    Route::post('/sales-returns/{id}/reject', [SalesReturnController::class, 'reject'])->middleware('permission:sales.approve')->name('returns.reject');

    // Rute Salesman & Mapping Kunjungan Toko (+ GPS Optimize Sequence)
    Route::get('/routes', [RoutePlanController::class, 'index'])->middleware('permission:sales.view')->name('routes.index');
    Route::post('/routes', [RoutePlanController::class, 'store'])->middleware('permission:sales.create')->name('routes.store');
    Route::post('/routes/visits', [RoutePlanController::class, 'recordVisit'])->middleware('permission:sales.create')->name('routes.visits.store');
    Route::post('/routes/{routeId}/customers', [RoutePlanController::class, 'attachCustomer'])->middleware('permission:sales.create')->name('routes.customers.attach');
    Route::post('/routes/{routeId}/optimize-sequence', [RoutePlanController::class, 'optimizeSequence'])->middleware('permission:sales.edit')->name('routes.optimize-sequence');
    Route::delete('/routes/{routeId}/customers/{customerId}', [RoutePlanController::class, 'detachCustomer'])->middleware('permission:sales.edit')->name('routes.customers.detach');

    // Sentralisasi Master Referensi Dropdown & Auto-Generate Kode/Barcode/Batch API
    Route::get('/master-options', [SystemOptionController::class, 'index'])->middleware('permission:tenants.view')->name('master-options.index');
    Route::post('/master-options', [SystemOptionController::class, 'store'])->middleware('permission:tenants.edit')->name('master-options.store');
    Route::post('/master-options/{id}/toggle', [SystemOptionController::class, 'toggle'])->middleware('permission:tenants.edit')->name('master-options.toggle');
    Route::delete('/master-options/{id}', [SystemOptionController::class, 'destroy'])->middleware('permission:tenants.edit')->name('master-options.destroy');
    Route::post('/master-options/flush-cache', [SystemOptionController::class, 'flushCache'])->middleware('permission:tenants.edit')->name('master-options.flush-cache');
    Route::get('/api/generate-code', [SystemOptionController::class, 'generateCodeApi'])->name('api.generate-code');

    // =========================================================================
    // SAAS TENANT, USER & RBAC MANAGEMENT
    // =========================================================================
    Route::get('/tenant/settings', [TenantController::class, 'settings'])->middleware('permission:tenants.view')->name('tenant.settings');
    Route::put('/tenant/settings', [TenantController::class, 'updateProfile'])->middleware('permission:tenants.edit')->name('tenant.settings.update');

    // Pengaturan Halaman Landing (Khusus SuperAdmin Platform)
    Route::middleware(['superadmin'])->group(function () {
        Route::get('/landing-settings', [LandingSettingController::class, 'index'])->name('landing-settings.index');
        Route::post('/landing-settings/slides', [LandingSettingController::class, 'storeSlide'])->name('landing-settings.slides.store');
        Route::put('/landing-settings/slides/{id}', [LandingSettingController::class, 'updateSlide'])->name('landing-settings.slides.update');
        Route::post('/landing-settings/slides/{id}/toggle', [LandingSettingController::class, 'toggleSlide'])->name('landing-settings.slides.toggle');
        Route::delete('/landing-settings/slides/{id}', [LandingSettingController::class, 'destroySlide'])->name('landing-settings.slides.destroy');
        Route::post('/landing-settings/content', [LandingSettingController::class, 'updateContent'])->name('landing-settings.content.update');
    });

    // User Management
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::put('/users/{id}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
    Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.edit')->name('users.toggle-status');

    // Profil Pribadi, Ubah Kata Sandi Sendiri, & Token Mobile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/tokens', [ProfileController::class, 'createToken'])->name('profile.tokens.store');
    Route::delete('/profile/tokens/{tokenId}', [ProfileController::class, 'revokeToken'])->name('profile.tokens.revoke');

    // Manajemen Cabang Distribusi (Tenant-Scoped CRUD + Quota Enforced)
    Route::get('/branches', [BranchController::class, 'index'])->middleware('permission:organization.view')->name('branches.index');
    Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:organization.create')->name('branches.store');
    Route::put('/branches/{id}', [BranchController::class, 'update'])->middleware('permission:organization.edit')->name('branches.update');
    Route::delete('/branches/{id}', [BranchController::class, 'destroy'])->middleware('permission:organization.edit')->name('branches.destroy');

    // Role & Permission Matrix (+ Custom Role CRUD)
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:users.view')->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:users.edit')->name('roles.store');
    Route::get('/roles/{id}', [RoleController::class, 'show'])->middleware('permission:users.view')->name('roles.show');
    Route::post('/roles/{id}/permissions', [RoleController::class, 'updatePermissions'])->middleware('permission:users.edit')->name('roles.permissions.update');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->middleware('permission:users.edit')->name('roles.destroy');

    // Audit Trail
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    // Pusat & Manajemen Tutorial (Semua user login dapat melihat; Sync & Pengisian Link Embed khusus Super Admin)
    Route::get('/tutorials', [TutorialController::class, 'index'])->name('tutorials.index');
    Route::middleware(['superadmin'])->group(function () {
        Route::post('/tutorials/sync', [TutorialController::class, 'sync'])->name('tutorials.sync');
        Route::put('/tutorials/{tutorial}/embed', [TutorialController::class, 'updateEmbed'])->name('tutorials.embed.update');
        Route::post('/tutorials/manual', [TutorialController::class, 'storeManual'])->name('tutorials.manual.store');
        Route::delete('/tutorials/{tutorial}', [TutorialController::class, 'destroy'])->name('tutorials.destroy');
    });

    // Super Admin SaaS Platform Control (Strictly protected by superadmin middleware)
    Route::prefix('superadmin')->middleware(['superadmin'])->name('superadmin.')->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/tenants', [SuperAdminController::class, 'tenants'])->name('tenants.index');
        Route::get('/tenants/{id}', [SuperAdminController::class, 'showTenant'])->name('tenants.show');
        Route::post('/tenants/{id}/toggle-status', [SuperAdminController::class, 'toggleStatus'])->name('tenants.toggle-status');
        Route::post('/tenants/{id}/quota', [SuperAdminController::class, 'updateQuota'])->name('tenants.update-quota');
    });

    // =========================================================================
    // REST API ENDPOINTS (STRICTLY TENANT-SCOPED, THROTTLED & RBAC-PROTECTED)
    // =========================================================================
    Route::middleware(['throttle:120,1'])->group(function () {
        Route::get('/api/dashboard', [DashboardController::class, 'apiMetrics'])
            ->middleware('permission:reports.view')
            ->name('api.dashboard');

        Route::get('/api/sales-orders', function () {
            $orders = SalesOrder::with('customer')
                ->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (SalesOrder $o) => [
                    'id' => $o->id,
                    'so_number' => $o->so_number,
                    'order_date' => $o->order_date?->toDateString(),
                    'channel' => $o->channel,
                    'status' => $o->status,
                    'customer_name' => $o->customer?->name ?? '-',
                    'subtotal' => $o->subtotal,
                    'discount_on_invoice' => $o->discount_on_invoice,
                    'tax_amount' => $o->tax_amount,
                    'grand_total' => $o->grand_total,
                ]);

            return response()->json($orders, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        })->middleware('permission:sales.view');

        Route::get('/api/customers', function () {
            $customers = Customer::select('id', 'code', 'name', 'channel', 'sub_channel', 'credit_limit', 'current_credit_used', 'term_of_payment', 'is_active')
                ->limit(200)
                ->get();

            return response()->json($customers, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        })->middleware('permission:crm.view');

        Route::get('/api/stocks', function () {
            $stocks = Stock::with(['warehouse', 'product'])
                ->orderBy('expiry_date', 'asc')
                ->limit(200)
                ->get()
                ->map(fn (Stock $s) => [
                    'warehouse_name' => $s->warehouse?->name ?? '-',
                    'sku' => $s->product?->sku ?? '-',
                    'product_name' => $s->product?->name ?? '-',
                    'batch_number' => $s->batch_number,
                    'expiry_date' => $s->expiry_date?->toDateString(),
                    'qty_on_hand' => $s->qty_on_hand,
                    'qty_reserved' => $s->qty_reserved,
                ]);

            return response()->json($stocks, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        })->middleware('permission:inventory.view');

        // SaaS Tenant API
        Route::get('/api/v1/tenant/current', function () {
            $tenant = TenantContext::getTenant();
            if (!$tenant) {
                return response()->json(['success' => false, 'message' => 'Data perusahaan aktif tidak ditemukan.'], 404);
            }
            return response()->json([
                'success' => true,
                'tenant' => [
                    'id' => $tenant->id,
                    'code' => $tenant->code,
                    'name' => $tenant->name,
                    'subdomain' => $tenant->subdomain,
                    'status' => $tenant->status,
                    'plan_tier' => $tenant->plan_tier,
                    'quota' => [
                        'max_users' => $tenant->max_users,
                        'max_branches' => $tenant->max_branches,
                        'max_warehouses' => $tenant->max_warehouses,
                    ],
                ]
            ]);
        });
    });
});
