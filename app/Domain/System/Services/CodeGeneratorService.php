<?php

namespace App\Domain\System\Services;

use App\Domain\Inventory\Models\Stock;
use App\Domain\Organization\Models\Branch;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Tenant\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Atomic, collision-safe Auto-Generator for:
 * - Entity & Document Codes (SKU, Price List, Route, Warehouse, GRN, Credit Note, Transfer, Opname, Invoice, Payment, Customer)
 * - Valid GS1 EAN-13 Product Barcodes (with Modulo-10 check digit)
 * - Standardized Batch / Lot Numbers contextualized by Warehouse, SKU, Date & Sequence
 */
class CodeGeneratorService
{
    /**
     * Atomically increment and return the next sequence number for (tenant, scope, period).
     */
    public function nextSequence(?string $tenantId, string $scopeKey, string $periodKey = 'GLOBAL'): int
    {
        $tenantKey = $tenantId ?: '00000000-0000-0000-0000-000000000000';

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
     * Auto-generate unique Product SKU: PRD-{CAT}-{YM}-{0001}
     */
    public function generateProductSku(?int $categoryId = null, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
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
     * Auto-generate valid 13-digit GS1 EAN-13 barcode (Indonesia prefix 899) with exact Modulo-10 check digit.
     */
    public function generateEan13Barcode(?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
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
     * Auto-generate standardized Batch / Lot Number: BCH-{WH}-{SKU}-{YYMMDD}-{001}
     */
    public function generateBatchNumber(int $warehouseId, int $productId, ?string $date = null, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $wh = Warehouse::withoutGlobalScopes()->find($warehouseId);
        $product = Product::withoutGlobalScopes()->find($productId);

        $whTag = $wh ? substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($wh->code)), 0, 6) : 'WH' . $warehouseId;
        $skuTag = $product ? substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($product->sku)), 0, 8) : 'PRD' . $productId;
        $dateTag = $date ? date('ymd', strtotime($date)) : date('ymd');

        do {
            $seq = $this->nextSequence($tenantId, "BATCH-{$whTag}-{$skuTag}", $dateTag);
            $candidate = sprintf('BCH-%s-%s-%s-%03d', $whTag, $skuTag, $dateTag, $seq);
            $exists = Stock::withoutGlobalScopes()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->where('batch_number', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Price List code: PL-{CHANNEL}-{YM}-{001}
     */
    public function generatePriceListCode(string $channelType = 'GT', ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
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
     * Auto-generate Warehouse code: WH-{BRANCH}-{001}
     */
    public function generateWarehouseCode(?int $branchId = null, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $brTag = 'HQ';
        if ($branchId) {
            $br = Branch::withoutGlobalScopes()->find($branchId);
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
     * Auto-generate Sales Route code: RT-{BRANCH}-{DAY}-{001}
     */
    public function generateRouteCode(?int $branchId = null, string $dayOfWeek = 'MONDAY', ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $brTag = 'HQ';
        if ($branchId) {
            $br = Branch::withoutGlobalScopes()->find($branchId);
            if ($br && !empty($br->code)) {
                $brTag = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($br->code)), 0, 4) ?: 'HQ';
            }
        }
        $dayTag = strtoupper(substr(preg_replace('/[^A-Z]/', '', $dayOfWeek), 0, 3)) ?: 'DAY';

        do {
            $seq = $this->nextSequence($tenantId, "RT-{$brTag}-{$dayTag}", 'GLOBAL');
            $candidate = sprintf('RT-%s-%s-%03d', $brTag, $dayTag, $seq);
            $exists = DB::table('sales_routes')->where('route_code', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Inbound GRN number: GRN-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateGrnNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, "GRN-B{$branchId}", $period);
            $candidate = sprintf('GRN-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DB::table('inbound_grns')->where('grn_number', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Credit Note number: CN-B{branchId}-{YYYYMM}-{0001}
     */
    public function generateCreditNoteNumber(int $branchId, ?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $period = date('Ym');
        do {
            $seq = $this->nextSequence($tenantId, "CN-B{$branchId}", $period);
            $candidate = sprintf('CN-B%d-%s-%04d', $branchId, $period, $seq);
            $exists = DB::table('credit_notes')->where('cn_number', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    /**
     * Auto-generate Promotion / Bundle code: PRM-{YM}-{001}
     */
    public function generatePromotionCode(?string $tenantId = null): string
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId();
        $period = date('ym');
        do {
            $seq = $this->nextSequence($tenantId, 'PROMO', $period);
            $candidate = sprintf('PRM-%s-%03d', $period, $seq);
            $exists = DB::table('product_promotions')->where('code', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }
}
