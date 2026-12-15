<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // MODUL 1: KATALOG PRODUK (PAJAK PER SKU, MULTI-UOM > 2 LEVEL, BUNDLE)
        // =====================================================================
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'is_taxable')) {
                $table->boolean('is_taxable')->default(true)->after('cost_price');
            }
            if (!Schema::hasColumn('products', 'tax_category')) {
                $table->string('tax_category', 30)->default('PPN')->after('is_taxable');
            }
            if (!Schema::hasColumn('products', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(11.00)->after('tax_category');
            }
        });

        Schema::table('product_units', function (Blueprint $table) {
            if (!Schema::hasColumn('product_units', 'parent_unit_id')) {
                $table->unsignedBigInteger('parent_unit_id')->nullable()->after('product_id');
                $table->foreign('parent_unit_id')->references('id')->on('product_units')->nullOnDelete();
            }
            if (!Schema::hasColumn('product_units', 'conversion_to_parent')) {
                $table->integer('conversion_to_parent')->nullable()->after('conversion_factor');
            }
            if (!Schema::hasColumn('product_units', 'hierarchy_level')) {
                $table->unsignedTinyInteger('hierarchy_level')->default(1)->after('is_base_unit');
            }
        });

        if (!Schema::hasTable('product_promotions')) {
            Schema::create('product_promotions', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->string('code', 50);
                $table->string('name', 150);
                $table->string('promo_type', 20)->default('FREE_GOODS'); // FREE_GOODS, BUNDLE
                $table->foreignId('trigger_product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('trigger_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
                $table->integer('min_qty')->default(1);
                $table->foreignId('bonus_product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('bonus_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
                $table->integer('bonus_qty')->default(1);
                $table->decimal('bundle_price', 15, 2)->nullable();
                $table->date('valid_from')->nullable();
                $table->date('valid_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Price Lists: Approval Workflow + Cascading Discount Tier 2
        Schema::table('price_lists', function (Blueprint $table) {
            if (!Schema::hasColumn('price_lists', 'approval_status')) {
                $table->string('approval_status', 30)->default('APPROVED')->after('is_active');
            }
            if (!Schema::hasColumn('price_lists', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('price_lists', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('price_lists', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('approved_at');
            }
        });

        Schema::table('price_list_items', function (Blueprint $table) {
            if (!Schema::hasColumn('price_list_items', 'discount_percent_2')) {
                $table->decimal('discount_percent_2', 5, 2)->default(0.00)->after('discount_percent');
            }
        });

        // Sales Order Items: Free Goods & Per-SKU Tax Tracking
        Schema::table('sales_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_order_items', 'is_free_good')) {
                $table->boolean('is_free_good')->default(false)->after('net_amount');
            }
            if (!Schema::hasColumn('sales_order_items', 'promotion_id')) {
                $table->unsignedBigInteger('promotion_id')->nullable()->after('is_free_good');
            }
            if (!Schema::hasColumn('sales_order_items', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(11.00)->after('promotion_id');
            }
            if (!Schema::hasColumn('sales_order_items', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 2)->default(0.00)->after('tax_rate');
            }
        });

        // Customer Visits: Unplanned Visit, Reschedule, Order Flag & GPS Distance
        Schema::table('customer_visits', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_visits', 'is_unplanned')) {
                $table->boolean('is_unplanned')->default(false)->after('is_in_radius');
            }
            if (!Schema::hasColumn('customer_visits', 'has_order')) {
                $table->boolean('has_order')->default(false)->after('is_unplanned');
            }
            if (!Schema::hasColumn('customer_visits', 'rescheduled_date')) {
                $table->date('rescheduled_date')->nullable()->after('reason_code');
            }
            if (!Schema::hasColumn('customer_visits', 'distance_meters')) {
                $table->decimal('distance_meters', 10, 2)->nullable()->after('is_in_radius');
            }
        });

        // =====================================================================
        // MODUL 2: LOGISTIK (ZONA, AKSES USER GUDANG, INBOUND GRN, TRANSFER CANCEL, OPNAME RECOUNT/FREEZE)
        // =====================================================================
        Schema::table('warehouses', function (Blueprint $table) {
            if (!Schema::hasColumn('warehouses', 'zones')) {
                $table->json('zones')->nullable()->after('pic_phone');
            }
            if (!Schema::hasColumn('warehouses', 'is_frozen')) {
                $table->boolean('is_frozen')->default(false)->after('is_active');
            }
        });

        Schema::table('warehouse_products', function (Blueprint $table) {
            if (!Schema::hasColumn('warehouse_products', 'zone_code')) {
                $table->string('zone_code', 30)->nullable()->after('rack_location');
            }
            if (!Schema::hasColumn('warehouse_products', 'aisle_code')) {
                $table->string('aisle_code', 30)->nullable()->after('zone_code');
            }
        });

        if (!Schema::hasTable('warehouse_user_access')) {
            Schema::create('warehouse_user_access', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('can_transact')->default(true);
                $table->timestamps();

                $table->unique(['warehouse_id', 'user_id'], 'wh_user_access_uq');
            });
        }

        if (!Schema::hasTable('inbound_grns')) {
            Schema::create('inbound_grns', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->string('grn_number', 50)->unique();
                $table->string('supplier_name', 150);
                $table->string('supplier_po_number', 80)->nullable();
                $table->string('supplier_do_number', 80)->nullable();
                $table->date('received_date');
                $table->string('status', 20)->default('POSTED');
                $table->decimal('total_cost', 15, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inbound_grn_items')) {
            Schema::create('inbound_grn_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inbound_grn_id')->constrained('inbound_grns')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('product_unit_id')->nullable()->constrained('product_units')->nullOnDelete();
                $table->integer('qty_received');
                $table->integer('qty_base');
                $table->string('batch_number', 60);
                $table->date('expiry_date');
                $table->decimal('unit_cost', 15, 2)->default(0.00);
                $table->string('zone_code', 30)->nullable();
                $table->timestamps();
            });
        }

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfers', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->after('reconciled_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_transfers', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            }
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_opnames', 'freeze_warehouse')) {
                $table->boolean('freeze_warehouse')->default(false)->after('blind_count');
            }
            if (!Schema::hasColumn('stock_opnames', 'variance_tolerance_pct')) {
                $table->decimal('variance_tolerance_pct', 5, 2)->default(2.00)->after('freeze_warehouse');
            }
            if (!Schema::hasColumn('stock_opnames', 'recount_required')) {
                $table->boolean('recount_required')->default(false)->after('variance_tolerance_pct');
            }
            if (!Schema::hasColumn('stock_opnames', 'recount_count')) {
                $table->unsignedInteger('recount_count')->default(0)->after('recount_required');
            }
            if (!Schema::hasColumn('stock_opnames', 'recount_notes')) {
                $table->text('recount_notes')->nullable()->after('recount_count');
            }
        });

        // =====================================================================
        // MODUL 3: KEUANGAN (CREDIT NOTES & CUSTOMER CREDIT LIMIT / OVERRIDE LOGS)
        // =====================================================================
        if (!Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('cn_number', 50)->unique();
                $table->string('source_type', 30); // SALES_RETURN, MT_REBATE, MANUAL_ADJUSTMENT
                $table->unsignedBigInteger('source_id')->nullable();
                $table->foreignId('applied_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->decimal('amount', 15, 2);
                $table->string('status', 20)->default('ISSUED'); // ISSUED, APPLIED, VOID
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('applied_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('customer_credit_logs')) {
            Schema::create('customer_credit_logs', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('change_type', 30); // LIMIT_CHANGE, TEMPORARY_OVERRIDE
                $table->decimal('previous_limit', 15, 2)->default(0.00);
                $table->decimal('new_limit', 15, 2)->default(0.00);
                $table->decimal('override_amount', 15, 2)->default(0.00);
                $table->date('override_expires_at')->nullable();
                $table->string('status', 20)->default('APPROVED'); // PENDING, APPROVED, REJECTED, EXPIRED
                $table->text('reason')->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_credit_logs');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('inbound_grn_items');
        Schema::dropIfExists('inbound_grns');
        Schema::dropIfExists('warehouse_user_access');
        Schema::dropIfExists('product_promotions');

        Schema::table('stock_opnames', function (Blueprint $table) {
            foreach (['recount_notes', 'recount_count', 'recount_required', 'variance_tolerance_pct', 'freeze_warehouse'] as $col) {
                if (Schema::hasColumn('stock_opnames', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            foreach (['cancellation_reason', 'cancelled_at', 'cancelled_by'] as $col) {
                if (Schema::hasColumn('stock_transfers', $col)) {
                    if ($col === 'cancelled_by') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });

        Schema::table('warehouse_products', function (Blueprint $table) {
            foreach (['aisle_code', 'zone_code'] as $col) {
                if (Schema::hasColumn('warehouse_products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('warehouses', function (Blueprint $table) {
            foreach (['is_frozen', 'zones'] as $col) {
                if (Schema::hasColumn('warehouses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('customer_visits', function (Blueprint $table) {
            foreach (['distance_meters', 'rescheduled_date', 'has_order', 'is_unplanned'] as $col) {
                if (Schema::hasColumn('customer_visits', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            foreach (['tax_amount', 'tax_rate', 'promotion_id', 'is_free_good'] as $col) {
                if (Schema::hasColumn('sales_order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('price_list_items', function (Blueprint $table) {
            if (Schema::hasColumn('price_list_items', 'discount_percent_2')) {
                $table->dropColumn('discount_percent_2');
            }
        });

        Schema::table('price_lists', function (Blueprint $table) {
            foreach (['rejection_reason', 'approved_at', 'approved_by', 'approval_status'] as $col) {
                if (Schema::hasColumn('price_lists', $col)) {
                    if ($col === 'approved_by') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });

        Schema::table('product_units', function (Blueprint $table) {
            if (Schema::hasColumn('product_units', 'parent_unit_id')) {
                $table->dropForeign(['parent_unit_id']);
                $table->dropColumn('parent_unit_id');
            }
            foreach (['conversion_to_parent', 'hierarchy_level'] as $col) {
                if (Schema::hasColumn('product_units', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach (['tax_rate', 'tax_category', 'is_taxable'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
