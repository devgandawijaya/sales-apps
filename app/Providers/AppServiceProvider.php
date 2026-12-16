<?php

namespace App\Providers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\CustomerCreditLog;
use App\Domain\Dashboard\Services\DashboardMetricsService;
use App\Domain\Inventory\Models\Stock;
use App\Domain\Inventory\Models\StockOpname;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Models\SalesOrder;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Automatically invalidate tenant-scoped Dashboard Redis cache on every core domain mutation
        $dashboardModels = [
            SalesOrder::class,
            Invoice::class,
            Payment::class,
            Stock::class,
            StockTransfer::class,
            StockOpname::class,
            CustomerCreditLog::class,
            Warehouse::class,
            Customer::class,
            Product::class,
        ];

        $invalidate = static function ($model): void {
            try {
                DashboardMetricsService::invalidate($model->tenant_id ?? null);
            } catch (\Throwable $e) {
                // Never break transactional persistence if cache backend is temporarily degraded
            }
        };

        foreach ($dashboardModels as $modelClass) {
            $modelClass::saved($invalidate);
            $modelClass::deleted($invalidate);
        }
    }
}
