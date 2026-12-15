<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Organization\Models\Branch;
use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Sales\Models\Payment;
use App\Domain\Sales\Services\GenerateInvoiceService;
use App\Domain\Sales\Services\RecordPaymentService;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinanceController extends Controller
{
    public function __construct(
        protected GenerateInvoiceService $generateInvoiceService,
        protected RecordPaymentService $recordPaymentService
    ) {}

    public function index(Request $request)
    {
        $invQuery = Invoice::with(['customer', 'branch', 'deliveryOrder'])->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $invQuery->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $invQuery->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(invoice_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(tax_invoice_number) LIKE ?', [$search])
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->whereRaw('LOWER(name) LIKE ?', [$search]);
                  });
            });
        }

        $invoices = $invQuery->paginate(15)->withQueryString();

        // Calculate AR Aging with lightweight column projection (no unnecessary relations)
        $allPending = Invoice::whereIn('status', ['UNPAID', 'OVERDUE', 'PARTIAL'])
            ->get(['id', 'due_date', 'balance_due']);

        $agingCurrent = 0.0;
        $aging31to60 = 0.0;
        $aging61to90 = 0.0;
        $agingOver90 = 0.0;
        $today = Carbon::today();

        foreach ($allPending as $inv) {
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

        $payments = Payment::with(['customer', 'branch', 'creator', 'allocations.invoice'])
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString();

        return view('finance.index', compact('invoices', 'aging', 'payments'));
    }

    // =========================================================================
    // INVOICE ACTIONS
    // =========================================================================
    public function createInvoice(Request $request)
    {
        // Uninvoiced delivery orders
        $deliveryOrders = DeliveryOrder::with(['salesOrder.customer', 'branch'])
            ->doesntHave('invoice')
            ->whereIn('status', ['DISPATCHED', 'DELIVERED'])
            ->orderBy('id', 'desc')
            ->get();

        $selectedDoId = $request->query('delivery_order_id');
        $selectedDo = $selectedDoId ? $deliveryOrders->firstWhere('id', $selectedDoId) : null;

        return view('finance.invoices.create', compact('deliveryOrders', 'selectedDo'));
    }

    public function storeInvoice(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'delivery_order_id' => $tenantId ? ['required', Rule::exists('delivery_orders', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:delivery_orders,id'],
            'invoice_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $invoice = $this->generateInvoiceService->execute(
                deliveryOrderId: (int) $validated['delivery_order_id'],
                customInvoiceDate: $validated['invoice_date'] ?? null,
                notes: $validated['notes'] ?? null
            );

            return redirect()->route('finance.invoices.show', $invoice->id)
                ->with('success', "Faktur penjualan {$invoice->invoice_number} berhasil dibuat (Nomor Faktur Pajak: {$invoice->tax_invoice_number}).");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal membuat faktur'));
        }
    }

    public function showInvoice($id)
    {
        $invoice = Invoice::with([
            'customer',
            'branch',
            'salesOrder.items.product',
            'deliveryOrder.items.product',
            'allocations.payment'
        ])->findOrFail($id);

        return view('finance.invoices.show', compact('invoice'));
    }

    public function printInvoice($id)
    {
        $invoice = Invoice::with([
            'customer',
            'branch',
            'salesOrder.items.product',
            'deliveryOrder'
        ])->findOrFail($id);

        return view('finance.invoices.print', compact('invoice'));
    }

    /**
     * Atomically void an unpaid invoice, restoring customer credit limit and recording an audit trail.
     */
    public function voidInvoice(Request $request, int $id)
    {
        $validated = $request->validate([
            'void_reason' => 'required|string|min:5|max:255',
        ]);

        try {
            $invoice = DB::transaction(function () use ($id, $validated) {
                $inv = Invoice::where('id', $id)->lockForUpdate()->firstOrFail();

                if ($inv->status === 'VOID') {
                    throw new InvalidArgumentException("Faktur {$inv->invoice_number} sudah dibatalkan (VOID) sebelumnya.");
                }

                if ($inv->status === 'PAID' || (float) $inv->paid_amount > 0) {
                    throw new InvalidArgumentException("Faktur {$inv->invoice_number} tidak dapat dibatalkan karena sudah memiliki pencatatan pembayaran.");
                }

                $hasPendingGiro = $inv->allocations()
                    ->whereHas('payment', fn ($q) => $q->where('giro_status', 'PENDING'))
                    ->exists();
                if ($hasPendingGiro) {
                    throw new InvalidArgumentException("Faktur {$inv->invoice_number} tidak dapat dibatalkan karena masih terkait dengan bilyet giro menunggu kliring.");
                }

                $restorableBalance = (float) $inv->balance_due;
                $inv->update([
                    'status' => 'VOID',
                    'balance_due' => 0.00,
                ]);

                $customer = Customer::where('id', $inv->customer_id)->lockForUpdate()->first();
                if ($customer && $restorableBalance > 0) {
                    $decrement = min((float) $customer->current_credit_used, $restorableBalance);
                    if ($decrement > 0) {
                        $customer->decrement('current_credit_used', $decrement);
                    }
                }

                AuditLoggerService::log(
                    action: 'INVOICE_VOIDED',
                    entityType: 'Invoice',
                    entityId: (string) $inv->id,
                    newValues: [
                        'invoice_number' => $inv->invoice_number,
                        'status' => 'VOID',
                        'void_reason' => trim($validated['void_reason']),
                        'credit_restored' => $restorableBalance,
                    ]
                );

                return $inv;
            });

            return redirect()->route('finance.invoices.show', $invoice->id)
                ->with('warning', "Faktur {$invoice->invoice_number} berhasil dibatalkan (VOID) dan saldo kredit pelanggan telah dipulihkan.");
        } catch (Throwable $e) {
            Log::error('FinanceController::voidInvoice failed', [
                'invoice_id' => $id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pembatalan faktur belum berhasil'));
        }
    }

    // =========================================================================
    // PAYMENT ACTIONS
    // =========================================================================
    public function createPayment(Request $request)
    {
        $branches = Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $customers = Customer::where('is_active', true)
            ->whereHas('invoices', function ($q) {
                $q->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE']);
            })
            ->with(['invoices' => function ($q) {
                $q->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE'])
                  ->select('id', 'customer_id', 'invoice_number', 'due_date', 'balance_due', 'status');
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id', 'current_credit_used']);

        $selectedCustomerId = $request->query('customer_id');
        $selectedCustomer = $selectedCustomerId ? $customers->firstWhere('id', $selectedCustomerId) : null;
        $banks = MasterOptions::BANKS;

        return view('finance.payments.create', compact('branches', 'customers', 'selectedCustomer', 'banks'));
    }

    public function storePayment(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $validated = $request->validate([
            'branch_id' => $tenantId ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:branches,id'],
            'customer_id' => $tenantId ? ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)] : ['required', 'exists:customers,id'],
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:CASH,BANK_TRANSFER,GIRO,CHECK',
            'bank_name' => 'nullable|string|max:100',
            'reference_no_giro' => 'nullable|string|max:100',
            'giro_due_date' => 'required_if:payment_method,GIRO|nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        // Prevent stale bank/giro metadata from leaking onto CASH payments
        $isCash = $validated['payment_method'] === 'CASH';
        $bankName = $isCash ? null : ($validated['bank_name'] ?? null);
        $referenceNoGiro = $isCash ? null : ($validated['reference_no_giro'] ?? null);
        $giroDueDate = $validated['payment_method'] === 'GIRO' ? ($validated['giro_due_date'] ?? null) : null;

        try {
            $payment = $this->recordPaymentService->execute(
                branchId: (int) $validated['branch_id'],
                customerId: (int) $validated['customer_id'],
                amount: (float) $validated['amount'],
                paymentMethod: $validated['payment_method'],
                bankName: $bankName,
                referenceNoGiro: $referenceNoGiro,
                giroDueDate: $giroDueDate,
                notes: $validated['notes'] ?? null,
                userId: auth()->id()
            );

            $statusHint = $payment->giro_status === 'PENDING'
                ? ' (Menunggu kliring giro — faktur akan lunas setelah giro dicairkan).'
                : '.';

            return redirect()->route('finance.index')
                ->with('success', "Pembayaran {$payment->payment_number} sebesar Rp " . number_format($payment->amount, 0, ',', '.') . " berhasil dicatat{$statusHint}");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Gagal mencatat pembayaran'));
        }
    }

    public function clearGiro(int $id)
    {
        try {
            $payment = $this->recordPaymentService->clearGiro($id);

            return redirect()->route('finance.index')
                ->with('success', "Giro {$payment->payment_number} berhasil dicairkan (CLEARED). Saldo faktur dan plafon kredit pelanggan telah diperbarui.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Pencairan giro belum berhasil'));
        }
    }

    // =========================================================================
    // EXPORT ENGINE: AR AGING CSV
    // =========================================================================
    public function exportArAging(): StreamedResponse
    {
        $invoices = Invoice::with('customer')
            ->whereIn('status', ['UNPAID', 'PARTIAL', 'OVERDUE'])
            ->orderBy('due_date', 'asc')
            ->get();

        $filename = 'Laporan_AR_Aging_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($invoices) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Faktur',
                'No. Faktur Pajak (NSFP)',
                'Nama Pelanggan',
                'Kanal (GT/MT)',
                'Tanggal Faktur',
                'Jatuh Tempo',
                'Hari Terlewat',
                'Status Kategori',
                'Total Faktur (IDR)',
                'Terbayar (IDR)',
                'Sisa Piutang (IDR)'
            ]);

            $today = Carbon::today();

            foreach ($invoices as $inv) {
                $dueDate = Carbon::parse($inv->due_date)->startOfDay();
                $overdueDays = $dueDate->isPast() ? (int) $dueDate->diffInDays($today) : 0;

                $category = '0-30 Hari (Lancar)';
                if ($overdueDays > 0) {
                    if ($overdueDays <= 30) {
                        $category = '1-30 Hari Lewat Jatuh Tempo';
                    } elseif ($overdueDays <= 60) {
                        $category = '31-60 Hari Lewat Jatuh Tempo';
                    } elseif ($overdueDays <= 90) {
                        $category = '61-90 Hari Lewat Jatuh Tempo';
                    } else {
                        $category = '>90 Hari Kritis';
                    }
                }

                fputcsv($handle, [
                    $inv->invoice_number,
                    $inv->tax_invoice_number ?? '-',
                    $inv->customer?->name ?? 'N/A',
                    $inv->customer?->channel ?? 'GT',
                    $inv->invoice_date,
                    $inv->due_date,
                    $overdueDays > 0 ? $overdueDays . ' Hari' : 'Belum Jatuh Tempo',
                    $category,
                    $inv->grand_total,
                    $inv->paid_amount,
                    $inv->balance_due
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
