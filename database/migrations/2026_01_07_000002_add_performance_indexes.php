<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Composite indexes for fast tenant-scoped queries, dashboards, AR aging, and FEFO lookups
        $this->safeAddIndex('sales_orders', ['tenant_id', 'status', 'order_date'], 'idx_so_tenant_status_date');
        $this->safeAddIndex('sales_orders', ['tenant_id', 'channel', 'status'], 'idx_so_tenant_channel_status');
        $this->safeAddIndex('invoices', ['tenant_id', 'status', 'due_date'], 'idx_inv_tenant_status_due');
        $this->safeAddIndex('invoices', ['tenant_id', 'customer_id', 'status'], 'idx_inv_tenant_cust_status');
        $this->safeAddIndex('stocks', ['tenant_id', 'warehouse_id', 'product_id', 'expiry_date'], 'idx_stocks_tenant_wh_prod_exp');
        $this->safeAddIndex('stock_ledger_entries', ['tenant_id', 'warehouse_id', 'created_at'], 'idx_ledger_tenant_wh_created');
        $this->safeAddIndex('stock_transfers', ['tenant_id', 'status', 'id'], 'idx_trf_tenant_status_id');
        $this->safeAddIndex('delivery_orders', ['tenant_id', 'status', 'sales_order_id'], 'idx_do_tenant_status_so');
        $this->safeAddIndex('sales_returns', ['tenant_id', 'status', 'customer_id'], 'idx_ret_tenant_status_cust');
        $this->safeAddIndex('audit_logs', ['tenant_id', 'created_at'], 'idx_audit_tenant_created');
        $this->safeAddIndex('customers', ['tenant_id', 'branch_id', 'is_active'], 'idx_cust_tenant_branch_active');
        $this->safeAddIndex('products', ['tenant_id', 'category_id', 'is_active'], 'idx_prod_tenant_cat_active');
    }

    public function down(): void
    {
        $drops = [
            ['sales_orders', 'idx_so_tenant_status_date'],
            ['sales_orders', 'idx_so_tenant_channel_status'],
            ['invoices', 'idx_inv_tenant_status_due'],
            ['invoices', 'idx_inv_tenant_cust_status'],
            ['stocks', 'idx_stocks_tenant_wh_prod_exp'],
            ['stock_ledger_entries', 'idx_ledger_tenant_wh_created'],
            ['stock_transfers', 'idx_trf_tenant_status_id'],
            ['delivery_orders', 'idx_do_tenant_status_so'],
            ['sales_returns', 'idx_ret_tenant_status_cust'],
            ['audit_logs', 'idx_audit_tenant_created'],
            ['customers', 'idx_cust_tenant_branch_active'],
            ['products', 'idx_prod_tenant_cat_active'],
        ];

        foreach ($drops as [$tableName, $indexName]) {
            if (Schema::hasTable($tableName)) {
                try {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($indexName));
                } catch (\Throwable $e) {
                    // Ignore if index does not exist
                }
            }
        }
    }

    protected function safeAddIndex(string $tableName, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }
        foreach ($columns as $col) {
            if (!Schema::hasColumn($tableName, $col)) {
                return;
            }
        }
        try {
            Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $indexName));
        } catch (\Throwable $e) {
            // Index already exists
        }
    }
};
