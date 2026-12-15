<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Giro bounce / rejection audit columns on payments
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'giro_rejected_reason')) {
                $table->string('giro_rejected_reason', 255)->nullable()->after('giro_status');
            }
            if (!Schema::hasColumn('payments', 'giro_rejected_at')) {
                $table->timestamp('giro_rejected_at')->nullable()->after('giro_rejected_reason');
            }
            if (!Schema::hasColumn('payments', 'giro_rejected_by')) {
                $table->foreignId('giro_rejected_by')->nullable()->after('giro_rejected_at')->constrained('users')->nullOnDelete();
            }
        });

        // 2. Partial transfer reconciliation columns on stock_transfers
        Schema::table('stock_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfers', 'reconciliation_action')) {
                $table->string('reconciliation_action', 30)->nullable()->after('received_notes');
            }
            if (!Schema::hasColumn('stock_transfers', 'reconciliation_notes')) {
                $table->text('reconciliation_notes')->nullable()->after('reconciliation_action');
            }
            if (!Schema::hasColumn('stock_transfers', 'reconciled_by')) {
                $table->foreignId('reconciled_by')->nullable()->after('reconciliation_notes')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_transfers', 'reconciled_at')) {
                $table->timestamp('reconciled_at')->nullable()->after('reconciled_by');
            }
            if (!Schema::hasColumn('stock_transfers', 'follow_up_transfer_id')) {
                $table->unsignedBigInteger('follow_up_transfer_id')->nullable()->after('reconciled_at');
            }
        });

        // 3. Modern Trade Off-Invoice Rebate Realizations
        if (!Schema::hasTable('mt_rebate_realizations')) {
            Schema::create('mt_rebate_realizations', function (Blueprint $table) {
                $table->id();
                $table->uuid('tenant_id')->nullable();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('agreement_id')->constrained('modern_trade_agreements')->restrictOnDelete();
                $table->foreignId('applied_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->string('rebate_number', 50)->unique();
                $table->string('period_month', 7); // YYYY-MM
                $table->decimal('basis_amount', 15, 2)->default(0.00);
                $table->decimal('rebate_rate', 5, 2)->default(0.00);
                $table->decimal('rebate_amount', 15, 2)->default(0.00);
                $table->string('status', 20)->default('ACCRUED'); // ACCRUED, SETTLED, CANCELLED
                $table->timestamp('settled_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['agreement_id', 'period_month'], 'uq_mt_rebate_agreement_period');
                $table->index(['tenant_id', 'status']);
                $table->index(['customer_id', 'period_month']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mt_rebate_realizations');

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('stock_transfers', 'reconciled_by')) {
                $table->dropConstrainedForeignId('reconciled_by');
            }
            $cols = array_filter(
                ['reconciliation_action', 'reconciliation_notes', 'reconciled_at', 'follow_up_transfer_id'],
                fn ($c) => Schema::hasColumn('stock_transfers', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'giro_rejected_by')) {
                $table->dropConstrainedForeignId('giro_rejected_by');
            }
            $cols = array_filter(
                ['giro_rejected_reason', 'giro_rejected_at'],
                fn ($c) => Schema::hasColumn('payments', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
