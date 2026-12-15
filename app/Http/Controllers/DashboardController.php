<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Warehouse;
use App\Domain\Product\Models\Product;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\SalesOrder;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // All queries use Tenant-scoped Eloquent models (prevents cross-tenant data leakage)
        $validStatuses = ['PENDING_APPROVAL', 'APPROVED', 'PROCESSING', 'DELIVERED', 'COMPLETED'];

        $totalSo = SalesOrder::count();
        $totalOmset = (float) SalesOrder::whereIn('status', $validStatuses)->sum('grand_total');
        $omsetGt = (float) SalesOrder::whereIn('status', $validStatuses)->where('channel', 'GT')->sum('grand_total');
        $omsetMt = (float) SalesOrder::whereIn('status', $validStatuses)->where('channel', 'MT')->sum('grand_total');

        $kpi = [
            'total_sales_orders' => $totalSo,
            'total_omset' => $totalOmset,
            'channel_breakdown' => [
                'general_trade' => [
                    'omset' => $omsetGt,
                    'share_percent' => $totalOmset > 0 ? round(($omsetGt / $totalOmset) * 100, 2) : 0,
                ],
                'modern_trade' => [
                    'omset' => $omsetMt,
                    'share_percent' => $totalOmset > 0 ? round(($omsetMt / $totalOmset) * 100, 2) : 0,
                ],
            ],
        ];

        // AR Aging (accurate day difference using startOfDay to avoid Carbon 3 fractional days)
        $invoices = Invoice::whereIn('status', ['UNPAID', 'OVERDUE', 'PARTIAL'])->get();
        $agingCurrent = 0.0;
        $aging31to60 = 0.0;
        $aging61to90 = 0.0;
        $agingOver90 = 0.0;
        $today = Carbon::today();

        foreach ($invoices as $inv) {
            $dueDate = Carbon::parse($inv->due_date)->startOfDay();
            $overdueDays = $dueDate->isPast() ? (int) $dueDate->diffInDays($today) : 0;
            $balance = (float) $inv->balance_due;

            if ($overdueDays <= 30) {
                $agingCurrent += $balance;
            } elseif ($overdueDays <= 60) {
                $aging31to60 += $balance;
            } elseif ($overdueDays <= 90) {
                $aging61to90 += $balance;
            } else {
                $agingOver90 += $balance;
            }
        }

        $aging = [
            'current_0_to_30_days' => $agingCurrent,
            'overdue_31_to_60_days' => $aging31to60,
            'overdue_61_to_90_days' => $aging61to90,
            'overdue_over_90_days' => $agingOver90,
            'total_outstanding_ar' => $agingCurrent + $aging31to60 + $aging61to90 + $agingOver90,
        ];

        $recentOrders = SalesOrder::with('customer')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (SalesOrder $order) {
                $order->customer_name = $order->customer?->name ?? '-';
                return $order;
            });

        $warehouses = Warehouse::count();
        $customersCount = Customer::count();
        $productsCount = Product::count();

        return view('dashboard.index', compact('kpi', 'aging', 'recentOrders', 'warehouses', 'customersCount', 'productsCount'));
    }
}
