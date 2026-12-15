<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add tenant_id to active top-level business tables that lacked multi-tenant isolation
        $tablesNeedingTenant = [
            'price_lists',
            'categories',
            'modern_trade_agreements',
            'sales_routes',
            'customer_visits',
            'stock_mutations',
        ];

        foreach ($tablesNeedingTenant as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->uuid('tenant_id')->nullable()->after('id');
                    $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
                    $table->index('tenant_id');
                });
            }
        }

        // Backfill existing rows with default active tenant when migrating a live database
        if (Schema::hasTable('tenants')) {
            $defaultTenantId = \Illuminate\Support\Facades\DB::table('tenants')->orderBy('created_at')->value('id');
            if ($defaultTenantId) {
                foreach ($tablesNeedingTenant as $tableName) {
                    if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                        \Illuminate\Support\Facades\DB::table($tableName)
                            ->whereNull('tenant_id')
                            ->update(['tenant_id' => $defaultTenantId]);
                    }
                }
            }
        }

        // 2. Link warehouse_bins properly to warehouse_zones so WarehouseZone::bins() eager-loads cleanly
        if (Schema::hasTable('warehouse_bins') && !Schema::hasColumn('warehouse_bins', 'warehouse_zone_id')) {
            Schema::table('warehouse_bins', function (Blueprint $table) {
                $table->foreignId('warehouse_zone_id')
                    ->nullable()
                    ->after('warehouse_id')
                    ->constrained('warehouse_zones')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('warehouse_bins') && Schema::hasColumn('warehouse_bins', 'warehouse_zone_id')) {
            Schema::table('warehouse_bins', function (Blueprint $table) {
                $table->dropForeign(['warehouse_zone_id']);
                $table->dropColumn('warehouse_zone_id');
            });
        }

        $tablesNeedingTenant = [
            'stock_mutations',
            'customer_visits',
            'sales_routes',
            'modern_trade_agreements',
            'categories',
            'price_lists',
        ];

        foreach ($tablesNeedingTenant as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['tenant_id']);
                    $table->dropColumn('tenant_id');
                });
            }
        }
    }
};
