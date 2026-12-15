<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_options')) {
            Schema::create('system_options', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable()->index();
                $table->string('group_key', 60)->index();
                $table->string('code', 100);
                $table->string('label', 200);
                $table->json('meta')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->timestamps();

                $table->index(['tenant_id', 'group_key', 'is_active'], 'sys_opts_tenant_group_active_idx');
            });
        }

        if (!Schema::hasTable('document_sequences')) {
            Schema::create('document_sequences', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable();
                $table->string('scope_key', 100);
                $table->string('period_key', 40)->default('GLOBAL');
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();

                $table->unique(['tenant_id', 'scope_key', 'period_key'], 'doc_seq_tenant_scope_period_uq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('system_options');
    }
};
