<?php

use App\Domain\Dashboard\Services\DashboardMetricsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment('Enterprise Sales & Distribution Core');
})->purpose('Display core status');

/**
 * Daily Invoice Overdue Synchronization:
 * Transitions UNPAID invoices whose due_date < today and balance_due > 0 to OVERDUE,
 * keeping DB status aligned with AR Aging and invalidating tenant dashboard caches.
 */
Artisan::command('app:sync-overdue-invoices', function () {
    $today = Carbon::today()->toDateString();

    $affectedTenants = DB::table('invoices')
        ->where('status', 'UNPAID')
        ->where('balance_due', '>', 0)
        ->whereDate('due_date', '<', $today)
        ->distinct()
        ->pluck('tenant_id');

    $updated = DB::table('invoices')
        ->where('status', 'UNPAID')
        ->where('balance_due', '>', 0)
        ->whereDate('due_date', '<', $today)
        ->update([
            'status' => 'OVERDUE',
            'updated_at' => now(),
        ]);

    foreach ($affectedTenants as $tid) {
        DashboardMetricsService::invalidate($tid);
    }

    $this->info("Sinkronisasi faktur jatuh tempo selesai: {$updated} faktur diperbarui menjadi OVERDUE.");
})->purpose('Mark unpaid invoices past due_date as OVERDUE');

/**
 * Daily Temporary Credit Override Expiration:
 * Transitions APPROVED TEMPORARY_OVERRIDE records past override_expires_at to EXPIRED.
 */
Artisan::command('app:expire-credit-overrides', function () {
    if (!Schema::hasTable('customer_credit_logs')) {
        $this->info('Tabel customer_credit_logs belum tersedia.');
        return;
    }

    $today = Carbon::today()->toDateString();

    $affectedTenants = DB::table('customer_credit_logs')
        ->where('change_type', 'TEMPORARY_OVERRIDE')
        ->where('status', 'APPROVED')
        ->whereNotNull('override_expires_at')
        ->whereDate('override_expires_at', '<', $today)
        ->distinct()
        ->pluck('tenant_id');

    $expired = DB::table('customer_credit_logs')
        ->where('change_type', 'TEMPORARY_OVERRIDE')
        ->where('status', 'APPROVED')
        ->whereNotNull('override_expires_at')
        ->whereDate('override_expires_at', '<', $today)
        ->update([
            'status' => 'EXPIRED',
            'updated_at' => now(),
        ]);

    foreach ($affectedTenants as $tid) {
        DashboardMetricsService::invalidate($tid);
    }

    $this->info("Kedaluwarsa override kredit sementara selesai: {$expired} catatan diubah menjadi EXPIRED.");
})->purpose('Expire temporary customer credit overrides past override_expires_at');

/**
 * Tutorial System Sync:
 * Reconciles system-managed PPT & Video cards against docs/tutorial-ppt/modules/modul-*.json.
 */
Artisan::command('app:sync-tutorials {--force : Paksa perbarui seluruh kartu sistem}', function () {
    $actor = \App\Models\User::withoutGlobalScopes()->where('role_title', 'SUPERADMIN')->first();
    $log = app(\App\Services\TutorialSyncService::class)->sync($actor, (bool) $this->option('force'));
    $this->info("Sinkronisasi tutorial selesai: +{$log->created_count} dibuat, ~{$log->updated_count} diperbarui, -{$log->deleted_count} dihapus, {$log->unchanged_count} tetap.");
})->purpose('Sync system-managed PPT and Video tutorial cards');

// Register production daily schedules
Schedule::command('app:sync-overdue-invoices')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('app:expire-credit-overrides')->dailyAt('00:15')->withoutOverlapping();
