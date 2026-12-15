<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Product primary thumbnail & multi-image gallery
        if (!Schema::hasColumn('products', 'image_path')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('image_path', 255)->nullable()->after('brand');
            });
        }

        if (!Schema::hasTable('product_images')) {
            Schema::create('product_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('image_path', 255);
                $table->boolean('is_primary')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['product_id', 'is_primary']);
            });
        }

        // 2. Price list item stepped discounts (percentage & nominal)
        Schema::table('price_list_items', function (Blueprint $table) {
            if (!Schema::hasColumn('price_list_items', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('unit_price');
            }
            if (!Schema::hasColumn('price_list_items', 'discount_nominal')) {
                $table->decimal('discount_nominal', 15, 2)->default(0.00)->after('discount_percent');
            }
        });

        // 3. Warehouse PIC metadata
        Schema::table('warehouses', function (Blueprint $table) {
            if (!Schema::hasColumn('warehouses', 'pic_name')) {
                $table->string('pic_name', 100)->nullable()->after('address');
            }
            if (!Schema::hasColumn('warehouses', 'pic_phone')) {
                $table->string('pic_phone', 30)->nullable()->after('pic_name');
            }
        });

        // 4. Explicit Product <-> Warehouse mapping with min/max stock thresholds & rack location
        if (!Schema::hasTable('warehouse_products')) {
            Schema::create('warehouse_products', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedInteger('min_stock')->default(0);
                $table->unsignedInteger('max_stock')->default(0);
                $table->string('rack_location', 60)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['warehouse_id', 'product_id'], 'uq_warehouse_product');
                $table->index(['tenant_id', 'warehouse_id']);
                $table->index(['tenant_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_products');
        Schema::dropIfExists('product_images');

        if (Schema::hasColumn('warehouses', 'pic_name')) {
            Schema::table('warehouses', function (Blueprint $table) {
                $table->dropColumn(['pic_name', 'pic_phone']);
            });
        }

        if (Schema::hasColumn('price_list_items', 'discount_percent')) {
            Schema::table('price_list_items', function (Blueprint $table) {
                $table->dropColumn(['discount_percent', 'discount_nominal']);
            });
        }

        if (Schema::hasColumn('products', 'image_path')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }
    }
};
