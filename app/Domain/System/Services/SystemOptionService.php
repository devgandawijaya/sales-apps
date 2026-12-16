<?php

namespace App\Domain\System\Services;

use App\Domain\System\Models\SystemOption;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Centralized Master Dropdown & System Option Registry with tenant overrides and automatic cache invalidation.
 * Ensures every dropdown across all modules shares the exact same standardized code/label catalog.
 */
class SystemOptionService
{
    public const CACHE_TTL_SECONDS = 3600;

    /**
     * Catalog of all managed dropdown groups with human-readable titles and default baseline maps.
     */
    public static function groups(): array
    {
        return [
            'base_uoms' => [
                'title' => 'Satuan Dasar Produk (Base UOM)',
                'module' => 'Katalog Produk',
                'defaults' => MasterOptions::BASE_UOMS,
            ],
            'package_uoms' => [
                'title' => 'Satuan Kemasan / Multi-UOM',
                'module' => 'Katalog Produk',
                'defaults' => MasterOptions::PACKAGE_UOMS,
            ],
            'tax_categories' => [
                'title' => 'Kategori Pajak SKU (PPN)',
                'module' => 'Katalog & Faktur',
                'defaults' => MasterOptions::TAX_CATEGORIES,
            ],
            'warehouse_types' => [
                'title' => 'Tipe Gudang',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::WAREHOUSE_TYPES,
            ],
            'channels' => [
                'title' => 'Segmen / Channel Pelanggan',
                'module' => 'Pelanggan & Harga',
                'defaults' => MasterOptions::CHANNELS,
            ],
            'sub_channels_gt' => [
                'title' => 'Sub-Channel General Trade (GT)',
                'module' => 'Pelanggan & Harga',
                'defaults' => MasterOptions::SUB_CHANNELS['GT'],
            ],
            'sub_channels_mt' => [
                'title' => 'Sub-Channel Modern Trade (MT)',
                'module' => 'Pelanggan & Harga',
                'defaults' => MasterOptions::SUB_CHANNELS['MT'],
            ],
            'order_types_gt' => [
                'title' => 'Tipe Pesanan GT',
                'module' => 'Penjualan',
                'defaults' => MasterOptions::ORDER_TYPES['GT'],
            ],
            'order_types_mt' => [
                'title' => 'Tipe Pesanan MT',
                'module' => 'Penjualan',
                'defaults' => MasterOptions::ORDER_TYPES['MT'],
            ],
            'payment_methods' => [
                'title' => 'Metode Pembayaran',
                'module' => 'Keuangan & Piutang',
                'defaults' => MasterOptions::PAYMENT_METHODS,
            ],
            'banks' => [
                'title' => 'Daftar Bank Pembayaran & Giro',
                'module' => 'Keuangan & Piutang',
                'defaults' => MasterOptions::BANKS,
            ],
            'currencies' => [
                'title' => 'Mata Uang Daftar Harga',
                'module' => 'Daftar Harga',
                'defaults' => MasterOptions::CURRENCIES,
            ],
            'payment_terms' => [
                'title' => 'Termin Pembayaran (TOP Hari)',
                'module' => 'Pelanggan & Faktur',
                'defaults' => MasterOptions::PAYMENT_TERMS,
            ],
            'days_of_week' => [
                'title' => 'Hari Kunjungan Rute',
                'module' => 'Jadwal Kunjungan',
                'defaults' => MasterOptions::DAYS_OF_WEEK,
            ],
            'visit_frequencies' => [
                'title' => 'Frekuensi Kunjungan Rute',
                'module' => 'Jadwal Kunjungan',
                'defaults' => MasterOptions::VISIT_FREQUENCIES,
            ],
            'visit_no_order_reasons' => [
                'title' => 'Alasan Kunjungan Tanpa Order / Toko Tutup',
                'module' => 'Jadwal Kunjungan',
                'defaults' => MasterOptions::VISIT_NO_ORDER_REASONS,
            ],
            'return_reasons' => [
                'title' => 'Alasan Retur Penjualan',
                'module' => 'Penjualan & Retur',
                'defaults' => MasterOptions::RETURN_REASONS,
            ],
            'opname_reasons' => [
                'title' => 'Alasan Selisih Stock Opname',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::OPNAME_REASONS,
            ],
            'so_rejection_reasons' => [
                'title' => 'Alasan Penolakan Sales Order',
                'module' => 'Penjualan',
                'defaults' => MasterOptions::SO_REJECTION_REASONS,
            ],
            'transfer_rejection_reasons' => [
                'title' => 'Alasan Penolakan / Batal Transfer Gudang',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::TRANSFER_REJECTION_REASONS,
            ],
            'transfer_reconciliation_reasons' => [
                'title' => 'Alasan Rekonsiliasi Transfer Parsial',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::TRANSFER_RECONCILIATION_REASONS,
            ],
            'opname_rejection_reasons' => [
                'title' => 'Alasan Penolakan Stock Opname',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::OPNAME_REJECTION_REASONS,
            ],
            'giro_rejection_reasons' => [
                'title' => 'Alasan Giro Tolak / Gagal Cair',
                'module' => 'Keuangan & Piutang',
                'defaults' => MasterOptions::GIRO_REJECTION_REASONS,
            ],
            'ledger_entry_types' => [
                'title' => 'Tipe Mutasi Buku Besar Stok',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::LEDGER_ENTRY_TYPES,
            ],
            'ledger_reference_types' => [
                'title' => 'Tipe Referensi Buku Besar Stok',
                'module' => 'Logistik & Gudang',
                'defaults' => MasterOptions::LEDGER_REFERENCE_TYPES,
            ],
        ];
    }

    /**
     * Resolve effective [code => label] map for a dropdown group (cached per tenant + group).
     * Merges hardcoded safe baseline -> DB global rows -> DB tenant overrides.
     * Tenant rows with is_active = false suppress a default option cleanly.
     */
    public static function getOptions(string $groupKey, ?string $tenantId = null): array
    {
        $tenantId = $tenantId ?? TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $cacheKey = self::cacheKey($groupKey, $tenantId);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($groupKey, $tenantId) {
            $groups = self::groups();
            $merged = $groups[$groupKey]['defaults'] ?? [];

            try {
                if (!Schema::hasTable('system_options')) {
                    return $merged;
                }

                // 1. Apply global DB overrides (tenant_id IS NULL)
                $globalRows = SystemOption::whereNull('tenant_id')
                    ->where('group_key', $groupKey)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                foreach ($globalRows as $row) {
                    if ($row->is_active) {
                        $merged[$row->code] = $row->label;
                    } else {
                        unset($merged[$row->code]);
                    }
                }

                // 2. Apply tenant-specific DB overrides/additions
                if ($tenantId) {
                    $tenantRows = SystemOption::where('tenant_id', $tenantId)
                        ->where('group_key', $groupKey)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();

                    foreach ($tenantRows as $row) {
                        if ($row->is_active) {
                            $merged[$row->code] = $row->label;
                        } else {
                            unset($merged[$row->code]);
                        }
                    }
                }
            } catch (Throwable) {
                // Safe fallback to defaults during early boot/migrations
                return $merged;
            }

            return $merged;
        });
    }

    public static function getCodes(string $groupKey, ?string $tenantId = null): array
    {
        return array_keys(self::getOptions($groupKey, $tenantId));
    }

    /**
     * Create or update a centralized dropdown option and invalidate cache immediately.
     */
    public static function upsertOption(
        string $groupKey,
        string $code,
        string $label,
        ?string $tenantId = null,
        int $sortOrder = 0,
        bool $isActive = true,
        ?array $meta = null
    ): SystemOption {
        $option = SystemOption::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'group_key' => $groupKey,
                'code' => $code,
            ],
            [
                'label' => trim($label),
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
                'meta' => $meta,
            ]
        );

        self::invalidate($groupKey, $tenantId);

        return $option;
    }

    public static function invalidate(string $groupKey, ?string $tenantId = null): void
    {
        Cache::forget(self::cacheKey($groupKey, null));
        if ($tenantId) {
            Cache::forget(self::cacheKey($groupKey, $tenantId));
        }
        $activeTenant = TenantContext::getTenantId();
        if ($activeTenant && $activeTenant !== $tenantId) {
            Cache::forget(self::cacheKey($groupKey, $activeTenant));
        }
    }

    public static function invalidateAll(?string $tenantId = null): void
    {
        foreach (array_keys(self::groups()) as $groupKey) {
            self::invalidate($groupKey, $tenantId);
        }
    }

    protected static function cacheKey(string $groupKey, ?string $tenantId): string
    {
        return 'system_options:' . ($tenantId ?: 'global') . ':' . $groupKey;
    }
}
