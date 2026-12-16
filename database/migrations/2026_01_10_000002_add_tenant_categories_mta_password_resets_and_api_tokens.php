<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tenant-scoped Categories (nullable tenant_id preserves global baseline categories while isolating tenant-owned categories)
        if (Schema::hasTable('categories') && !Schema::hasColumn('categories', 'tenant_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->uuid('tenant_id')->nullable()->after('id')->index();
            });

            $this->dropUniqueIfExists('categories', 'categories_code_unique');
            $this->dropUniqueIfExists('categories', 'categories_slug_unique');

            Schema::table('categories', function (Blueprint $table) {
                $table->unique(['tenant_id', 'code'], 'uq_categories_tenant_code');
                $table->unique(['tenant_id', 'slug'], 'uq_categories_tenant_slug');
            });
        }

        // 2. Direct tenant_id on modern_trade_agreements (backfilled from customers.tenant_id)
        if (Schema::hasTable('modern_trade_agreements') && !Schema::hasColumn('modern_trade_agreements', 'tenant_id')) {
            Schema::table('modern_trade_agreements', function (Blueprint $table) {
                $table->uuid('tenant_id')->nullable()->after('id')->index();
            });

            $agreements = DB::table('modern_trade_agreements')
                ->join('customers', 'modern_trade_agreements.customer_id', '=', 'customers.id')
                ->select('modern_trade_agreements.id', 'customers.tenant_id')
                ->get();

            foreach ($agreements as $row) {
                DB::table('modern_trade_agreements')
                    ->where('id', $row->id)
                    ->update(['tenant_id' => $row->tenant_id]);
            }

            $this->dropUniqueIfExists('modern_trade_agreements', 'modern_trade_agreements_contract_number_unique');
            Schema::table('modern_trade_agreements', function (Blueprint $table) {
                $table->unique(['tenant_id', 'contract_number'], 'uq_mta_tenant_contract_number');
            });
        }

        // 3. Password Reset Tokens table (for Self-Service Forgot/Reset Password)
        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // 4. Mobile & External Bearer API Access Tokens (SHA-256 hashed, tenant-bound)
        if (!Schema::hasTable('api_access_tokens')) {
            Schema::create('api_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('name', 100)->default('Mobile Salesman');
                $table->string('token_hash', 64)->unique();
                $table->json('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'tenant_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_access_tokens');
        Schema::dropIfExists('password_reset_tokens');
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
            // ignore
        }
    }
};
