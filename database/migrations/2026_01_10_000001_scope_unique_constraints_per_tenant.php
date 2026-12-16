<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert global single-column UNIQUE indexes to per-tenant composite UNIQUE (tenant_id, column)
     * so two tenants can independently use the same SKU, barcode, warehouse/branch/customer/route code,
     * and document numbering sequences without colliding.
     */
    public function up(): void
    {
        // 1. Add tenant_id to sales_routes & backfill from branches.tenant_id
        if (Schema::hasTable('sales_routes') && !Schema::hasColumn('sales_routes', 'tenant_id')) {
            Schema::table('sales_routes', function (Blueprint $table) {
                $table->uuid('tenant_id')->nullable()->after('id')->index();
            });

            $routes = DB::table('sales_routes')
                ->join('branches', 'sales_routes.branch_id', '=', 'branches.id')
                ->select('sales_routes.id', 'branches.tenant_id')
                ->get();

            foreach ($routes as $row) {
                DB::table('sales_routes')
                    ->where('id', $row->id)
                    ->update(['tenant_id' => $row->tenant_id]);
            }
        }

        // 2. Replace global unique constraints with per-tenant composite unique constraints
        $conversions = [
            ['branches', 'code', 'branches_code_unique', 'uq_branches_tenant_code'],
            ['warehouses', 'code', 'warehouses_code_unique', 'uq_warehouses_tenant_code'],
            ['products', 'sku', 'products_sku_unique', 'uq_products_tenant_sku'],
            ['products', 'barcode', 'products_barcode_unique', 'uq_products_tenant_barcode'],
            ['price_lists', 'code', 'price_lists_code_unique', 'uq_price_lists_tenant_code'],
            ['customers', 'code', 'customers_code_unique', 'uq_customers_tenant_code'],
            ['sales_orders', 'so_number', 'sales_orders_so_number_unique', 'uq_sales_orders_tenant_so_number'],
            ['delivery_orders', 'do_number', 'delivery_orders_do_number_unique', 'uq_delivery_orders_tenant_do_number'],
            ['invoices', 'invoice_number', 'invoices_invoice_number_unique', 'uq_invoices_tenant_invoice_number'],
            ['payments', 'payment_number', 'payments_payment_number_unique', 'uq_payments_tenant_payment_number'],
            ['sales_returns', 'return_number', 'sales_returns_return_number_unique', 'uq_sales_returns_tenant_return_number'],
            ['stock_transfers', 'transfer_number', 'stock_transfers_transfer_number_unique', 'uq_stock_transfers_tenant_transfer_number'],
            ['stock_opnames', 'opname_number', 'stock_opnames_opname_number_unique', 'uq_stock_opnames_tenant_opname_number'],
            ['inbound_grns', 'grn_number', 'inbound_grns_grn_number_unique', 'uq_inbound_grns_tenant_grn_number'],
            ['credit_notes', 'cn_number', 'credit_notes_cn_number_unique', 'uq_credit_notes_tenant_cn_number'],
            ['mt_rebate_realizations', 'rebate_number', 'mt_rebate_realizations_rebate_number_unique', 'uq_mt_rebates_tenant_rebate_number'],
        ];

        foreach ($conversions as [$tableName, $column, $oldIndex, $newIndex]) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'tenant_id') || !Schema::hasColumn($tableName, $column)) {
                continue;
            }

            $this->dropUniqueIfExists($tableName, $oldIndex);

            Schema::table($tableName, function (Blueprint $table) use ($column, $newIndex) {
                $table->unique(['tenant_id', $column], $newIndex);
            });
        }

        // 3. Add per-tenant unique index on sales_routes (tenant_id, route_code)
        if (Schema::hasTable('sales_routes') && Schema::hasColumn('sales_routes', 'tenant_id')) {
            Schema::table('sales_routes', function (Blueprint $table) {
                $table->unique(['tenant_id', 'route_code'], 'uq_sales_routes_tenant_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_routes')) {
            $this->dropUniqueIfExists('sales_routes', 'uq_sales_routes_tenant_code');
        }

        $conversions = [
            ['branches', 'code', 'branches_code_unique', 'uq_branches_tenant_code'],
            ['warehouses', 'code', 'warehouses_code_unique', 'uq_warehouses_tenant_code'],
            ['products', 'sku', 'products_sku_unique', 'uq_products_tenant_sku'],
            ['products', 'barcode', 'products_barcode_unique', 'uq_products_tenant_barcode'],
            ['price_lists', 'code', 'price_lists_code_unique', 'uq_price_lists_tenant_code'],
            ['customers', 'code', 'customers_code_unique', 'uq_customers_tenant_code'],
            ['sales_orders', 'so_number', 'sales_orders_so_number_unique', 'uq_sales_orders_tenant_so_number'],
            ['delivery_orders', 'do_number', 'delivery_orders_do_number_unique', 'uq_delivery_orders_tenant_do_number'],
            ['invoices', 'invoice_number', 'invoices_invoice_number_unique', 'uq_invoices_tenant_invoice_number'],
            ['payments', 'payment_number', 'payments_payment_number_unique', 'uq_payments_tenant_payment_number'],
            ['sales_returns', 'return_number', 'sales_returns_return_number_unique', 'uq_sales_returns_tenant_return_number'],
            ['stock_transfers', 'transfer_number', 'stock_transfers_transfer_number_unique', 'uq_stock_transfers_tenant_transfer_number'],
            ['stock_opnames', 'opname_number', 'stock_opnames_opname_number_unique', 'uq_stock_opnames_tenant_opname_number'],
            ['inbound_grns', 'grn_number', 'inbound_grns_grn_number_unique', 'uq_inbound_grns_tenant_grn_number'],
            ['credit_notes', 'cn_number', 'credit_notes_cn_number_unique', 'uq_credit_notes_tenant_cn_number'],
            ['mt_rebate_realizations', 'rebate_number', 'mt_rebate_realizations_rebate_number_unique', 'uq_mt_rebates_tenant_rebate_number'],
        ];

        foreach ($conversions as [$tableName, $column, $oldIndex, $newIndex]) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $this->dropUniqueIfExists($tableName, $newIndex);
        }
    }

    protected function dropUniqueIfExists(string $tableName, string $indexName): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE \"{$tableName}\" DROP CONSTRAINT IF EXISTS \"{$indexName}\"");
            DB::statement("DROP INDEX IF EXISTS \"{$indexName}\"");
            return;
        }

        if ($driver === 'sqlite') {
            DB::statement("DROP INDEX IF EXISTS \"{$indexName}\"");
            return;
        }

        try {
            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->dropUnique($indexName);
            });
        } catch (\Throwable $e) {
            // Ignore if already absent
        }
    }
};
