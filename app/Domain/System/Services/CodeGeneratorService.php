<?php

namespace App\Domain\System\Services;

use App\Domain\Customer\Models\Customer;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockOpname;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use App\Domain\Sales\Models\SalesReturn;
use App\Domain\Tenant\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Atomic, tenant-isolated, collision-safe Auto-Generator for:
 * - Entity & Document Codes (SKU, Price List, Route, Warehouse, Customer, SO, DO, Invoice, Payment, Return, Transfer, Opname, GRN, Credit Note, Promo)
 * - Valid GS1 EAN-13 Product Barcodes (with Modulo-10 check digit)
 * - Standardized Batch / Lot Numbers contextualized by Tenant, Warehouse, SKU, Date & Sequence
 */
class CodeGeneratorService
{
    /**
     * Resolve effective tenant ID safely (TenantContext -> authenticated user's tenant).
     */
    protected function resolveTenantId(?string $tenantId): ?string
    {
        return $tenantId ?? TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
    }

    /**
     * Atomically increment and return the next sequence number for (tenant, scope, period).
     */
    public function nextSequence(?string $tenantId, string $scopeKey, string $periodKey = 'GLOBAL'): int
    {
        $tenantKey = $this->resolveTenantId($tenantId) ?: '00000000-0000-0000-0000-000000000000';

        if (!Schema::hasTable('document_sequences')) {
            return random_int(1000, 9999);
        }

        return DB::transaction(function () use ($tenantKey, $scopeKey, $periodKey) {
            $row = DB::table('document_sequences')
                ->where('tenant_id', $tenantKey)
                ->where('scope_key', $scopeKey)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if ($row) {
                $next = ((int) $row->last_number) + 1;
                DB::table('document_sequences')
                    ->where('id', $row->id)
                    ->update(['last_number' => $next, 'updated_at' => now()]);
                return $next;
            }

            DB::table('document_sequences')->insert([
                'tenant_id' => $tenantKey,
                'scope_key' => $scopeKey,
                'period_key' => $periodKey,
                'last_number' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return 1;
        });
    }

    /**
     * Auto-generate unique Product SKU per tenant: PRD-{CAT}-{YM}-{0001}
     */
    public function generateProductSku(?int $categoryId = null, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $catCode = 'GEN';
        if ($categoryId) {
            $cat = Category::find($categoryId);
            if ($cat && !empty($cat->code)) {
                $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($cat->code));
                $catCode = substr($clean, 0, 4) ?: 'GEN';
            }
        }
        $period = date('ym');

        do {
            $seq = $this->nextSequence($tenantId, "PRD-{$catCode}", $period);
            $candidate = sprintf('PRD-%s-%s-%04d', $catCode, $period, $seq);
            $exists = Product::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('sku', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate valid 13-digit GS1 EAN-13 barcode (Indonesia prefix 899) scoped per tenant.
     */
    public function generateEan13Barcode(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        // 3-digit tenant numeric signature derived stably from tenant UUID (000..999)
        $tenantSig = str_pad((string) (abs(crc32($tenantId ?: 'default')) % 1000), 3, '0', STR_PAD_LEFT);

        do {
            $seq = $this->nextSequence($tenantId, 'BARCODE-EAN13', 'GLOBAL');
            $itemPart = str_pad((string) ($seq % 1000000), 6, '0', STR_PAD_LEFT);
            $base12 = '899' . $tenantSig . $itemPart; // 3 + 3 + 6 = 12 digits
            $checkDigit = self::computeEan13CheckDigit($base12);
            $ean13 = $base12 . $checkDigit;

            $exists = Product::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('barcode', $ean13)
                ->exists();
        } while ($exists);

        return $ean13;
    }

    /**
     * Compute standard GS1 EAN-13 Modulo-10 check digit for a 12-digit numeric string.
     */
    public static function computeEan13CheckDigit(string $digits12): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $d = (int) $digits12[$i];
            $sum += ($i % 2 === 0) ? $d : ($d * 3);
        }
        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Validate whether a 13-digit string is a mathematically valid EAN-13 barcode.
     */
    public static function isValidEan13(string $code): bool
    {
        if (!preg_match('/^\d{13}$/', $code)) {
            return false;
        }
        return (int) $code[12] === self::computeEan13CheckDigit(substr($code, 0, 12));
    }

    /**
     * Auto-generate standardized Batch / Lot Number per tenant: BCH-{WH}-{SKU}-{YYMMDD}-{001}
     */
    public function generateBatchNumber(int $warehouseId, int $productId, ?string $date = null, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        // Strictly scope warehouse & product lookups to active tenant (prevents cross-tenant SKU/code probing)
        $wh = Warehouse::withoutGlobalScopes()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->find($warehouseId);
        $product = Product::withoutGlobalScopes()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->find($productId);

        $whTag = $wh ? substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($wh->code)), 0, 6) : 'WH' . $warehouseId;
        $skuTag = $product ? substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($product->sku)), 0, 8) : 'PRD' . $productId;
        $dateTag = $date ? date('ymd', strtotime($date)) : date('ymd');

        do {
            $seq = $this->nextSequence($tenantId, "BATCH-{$whTag}-{$skuTag}", $dateTag);
            $candidate = sprintf('BCH-%s-%s-%s-%03d', $whTag, $skuTag, $dateTag, $seq);
            $exists = Stock::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->where('batch_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Price List code per tenant: PL-{CHANNEL}-{YM}-{001}
     */
    public function generatePriceListCode(string $channelType = 'GT', ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $ch = strtoupper(substr(preg_replace('/[^A-Z]/', '', $channelType), 0, 4)) ?: 'ALL';
        $period = date('ym');

        do {
            $seq = $this->nextSequence($tenantId, "PL-{$ch}", $period);
            $candidate = sprintf('PL-%s-%s-%03d', $ch, $period, $seq);
            $exists = PriceList::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Warehouse code per tenant: WH-{BRANCH}-{001}
     */
    public function generateWarehouseCode(?int $branchId = null, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $brTag = 'HQ';
        if ($branchId) {
            $br = Branch::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->find($branchId);
            if ($br && !empty($br->code)) {
                $brTag = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($br->code)), 0, 5) ?: 'HQ';
            }
        }

        do {
            $seq = $this->nextSequence($tenantId, "WH-{$brTag}", 'GLOBAL');
            $candidate = sprintf('WH-%s-%03d', $brTag, $seq);
            $exists = Warehouse::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Sales Route code per tenant: RT-{BRANCH}-{DAY}-{001}
     */
    public function generateRouteCode(?int $branchId = null, string $dayOfWeek = 'MONDAY', ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $brTag = 'HQ';
        if ($branchId) {
            $br = Branch::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->find($branchId);
            if ($br && !empty($br->code)) {
                $brTag = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($br->code)), 0, 4) ?: 'HQ';
            }
        }
        $dayTag = strtoupper(substr(preg_replace('/[^A-Z]/', '', $dayOfWeek), 0, 3)) ?: 'DAY';

        do {
            $seq = $this->nextSequence($tenantId, "RT-{$brTag}-{$dayTag}", 'GLOBAL');
            $candidate = sprintf('RT-%s-%s-%03d', $brTag, $dayTag, $seq);
            $exists = DB::table('sales_routes')
                ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
                ->when($tenantId, fn ($q) => $q->where('branches.tenant_id', $tenantId))
                ->where('sales_routes.route_code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Customer code per tenant: CUST-{CHANNEL}-{YM}-{0001}
     */
    public function generateCustomerCode(string $channel = 'GT', ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $ch = strtoupper(substr(preg_replace('/[^A-Z]/', '', $channel), 0, 4)) ?: 'GT';
        $period = date('ym');

        do {
            $seq = $this->nextSequence($tenantId, "CUST-{$ch}", $period);
            $candidate = sprintf('CUST-%s-%s-%04d', $ch, $period, $seq);
            $exists = Customer::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Sales Order number per tenant & branch: SO-{CHANNEL}-{BRANCH_ID}-{YYYYMMDD}-{00001}
     */
    public function generateSalesOrderNumber(int $branchId, string $channel = 'GT', ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $ch = strtoupper($channel);
        $dateStr = date('Ymd');

        do {
            $seq = $this->nextSequence($tenantId, "SO-{$ch}-B{$branchId}", $dateStr);
            $candidate = sprintf('SO-%s-%d-%s-%04d', $ch, $branchId, $dateStr, $seq);
            $exists = SalesOrder::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('so_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Delivery Order number per tenant & branch: DO-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateDeliveryOrderNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "DO-B{$branchId}", $period);
            $candidate = sprintf('DO-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DeliveryOrder::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('do_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Invoice number per tenant & branch: INV-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateInvoiceNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "INV-B{$branchId}", $period);
            $candidate = sprintf('INV-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = Invoice::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('invoice_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Payment number per tenant & branch: PAY-B{branchId}-{YYYYMM}-{0001}
     */
    public function generatePaymentNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "PAY-B{$branchId}", $period);
            $candidate = sprintf('PAY-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = Payment::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('payment_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Sales Return number per tenant & branch: SR-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateSalesReturnNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "SR-B{$branchId}", $period);
            $candidate = sprintf('SR-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = SalesReturn::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('return_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Stock Transfer number per tenant & source warehouse: TRF-W{whId}-{YYYYMM}-{0001}
     */
    public function generateTransferNumber(int $fromWarehouseId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "TRF-W{$fromWarehouseId}", $period);
            $candidate = sprintf('TRF-W%d-%s-%04d', $fromWarehouseId, $period, $seq);
            $exists = StockTransfer::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('transfer_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Stock Opname number per tenant & warehouse: OPN-W{whId}-{YYYYMM}-{0001}
     */
    public function generateOpnameNumber(int $warehouseId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');

        do {
            $seq = $this->nextSequence($tenantId, "OPN-W{$warehouseId}", $period);
            $candidate = sprintf('OPN-W%d-%s-%04d', $warehouseId, $period, $seq);
            $exists = StockOpname::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('opname_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Inbound GRN number per tenant & branch: GRN-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateGrnNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, "GRN-B{$branchId}", $period);
            $candidate = sprintf('GRN-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DB::table('inbound_grns')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('grn_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Credit Note number per tenant & branch: CN-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateCreditNoteNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, "CN-B{$branchId}", $period);
            $candidate = sprintf('CN-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DB::table('credit_notes')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('cn_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Branch code per tenant: BR-{001}
     */
    public function generateBranchCode(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        do {
            $seq = $this->nextSequence($tenantId, 'BRANCH', 'GLOBAL');
            $candidate = sprintf('BR-%03d', $seq);
            $exists = Branch::withoutGlobalScopes()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Category code per tenant: CAT-{001}
     */
    public function generateCategoryCode(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        do {
            $seq = $this->nextSequence($tenantId, 'CATEGORY', 'GLOBAL');
            $candidate = sprintf('CAT-%03d', $seq);
            $exists = DB::table('categories')
                ->where('code', $candidate)
                ->where(function ($q) use ($tenantId) {
                    $q->whereNull('tenant_id');
                    if ($tenantId) {
                        $q->orWhere('tenant_id', $tenantId);
                    }
                })
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Sales Quotation number per tenant & branch: QUO-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateQuotationNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, "QUO-B{$branchId}", $period);
            $candidate = sprintf('QUO-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DB::table('sales_quotations')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('quotation_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Modern Trade Agreement contract number per tenant: MTA-{YYYYMM}-{0001}
     */
    public function generateMtaContractNumber(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, 'MTA-CONTRACT', $period);
            $candidate = sprintf('MTA-%s-%04d', $period, $seq);
            $exists = DB::table('modern_trade_agreements')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('contract_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate MT Off-Invoice Rebate number per tenant: RBT-{YYYYMM}-C{customerId}-{001}
     */
    public function generateRebateNumber(string $periodMonth, int $customerId, ?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $ym = str_replace('-', '', $periodMonth);
        do {
            $seq = $this->nextSequence($tenantId, "RBT-C{$customerId}", $ym);
            $candidate = sprintf('RBT-%s-C%d-%03d', $ym, $customerId, $seq);
            $exists = DB::table('mt_rebate_realizations')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('rebate_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Quarantine movement reference per tenant: QRN-{YYYYMMDD}-{0001}
     */
    public function generateQuarantineRef(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $ymd = date('Ymd');
        $seq = $this->nextSequence($tenantId, 'QUARANTINE', $ymd);

        return sprintf('QRN-%s-%04d', $ymd, $seq);
    }

    /**
     * Auto-generate Promotion / Bundle code per tenant: PRM-{YM}-{001}
     */
    public function generatePromotionCode(?string $tenantId = null): string
    {
        $tenantId = $this->resolveTenantId($tenantId);
        $period = date('ym');
        do {
            $seq = $this->nextSequence($tenantId, 'PROMO', $period);
            $candidate = sprintf('PRM-%s-%03d', $period, $seq);
            $exists = DB::table('product_promotions')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }
}
