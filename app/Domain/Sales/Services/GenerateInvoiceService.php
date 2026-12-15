<?php

namespace App\Domain\Sales\Services;

use App\Domain\Sales\Models\DeliveryOrder;
use App\Domain\Sales\Models\Invoice;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\Tenant\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GenerateInvoiceService
{
    /**
     * Generate Invoice from a dispatched or delivered Delivery Order.
     */
    public function execute(
        int $deliveryOrderId,
        ?string $customInvoiceDate = null,
        ?string $notes = null
    ): Invoice {
        return DB::transaction(function () use ($deliveryOrderId, $customInvoiceDate, $notes) {
            $tenantId = TenantContext::getTenantId();

            /** @var DeliveryOrder $deliveryOrder */
            $deliveryOrder = DeliveryOrder::with(['salesOrder.customer', 'branch'])
                ->where('id', $deliveryOrderId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($deliveryOrder->status, ['DISPATCHED', 'DELIVERED'])) {
                throw new InvalidArgumentException("Faktur hanya dapat dibuat untuk Surat Jalan yang sudah diberangkatkan atau diterima pelanggan.");
            }

            $order = $deliveryOrder->salesOrder;
            if (!$order) {
                throw new InvalidArgumentException("Surat Jalan tidak memiliki referensi pesanan yang valid.");
            }

            // Idempotent check: return existing invoice if already billed
            $existingInvoice = Invoice::where('delivery_order_id', $deliveryOrderId)->first();
            if ($existingInvoice) {
                return $existingInvoice;
            }

            $customer = $order->customer;
            $invoiceDate = $customInvoiceDate ? Carbon::parse($customInvoiceDate) : Carbon::now();
            $termDays = $customer ? (int) $customer->term_of_payment : 0;
            $dueDate = $invoiceDate->copy()->addDays($termDays)->toDateString();

            $invoiceNumber = $this->generateInvoiceNumber($deliveryOrder->branch_id);
            $taxInvoiceNumber = $this->generateTaxInvoiceNumber();

            $invoice = Invoice::create([
                'tenant_id' => $tenantId ?? $deliveryOrder->tenant_id,
                'branch_id' => $deliveryOrder->branch_id,
                'customer_id' => $order->customer_id,
                'sales_order_id' => $order->id,
                'delivery_order_id' => $deliveryOrder->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate,
                'tax_invoice_number' => $taxInvoiceNumber,
                'tax_invoice_date' => $invoiceDate->toDateString(),
                'status' => 'UNPAID',
                'subtotal' => (float) $order->subtotal - (float) $order->discount_on_invoice,
                'tax_amount' => (float) $order->tax_amount,
                'grand_total' => (float) $order->grand_total,
                'paid_amount' => 0.00,
                'balance_due' => (float) $order->grand_total,
            ]);

            AuditLoggerService::log(
                action: 'INVOICE_GENERATED',
                entityType: 'Invoice',
                entityId: (string) $invoice->id,
                newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'grand_total' => $invoice->grand_total,
                    'customer_id' => $invoice->customer_id,
                ]
            );

            return $invoice->fresh(['customer', 'branch', 'salesOrder', 'deliveryOrder']);
        });
    }

    protected function generateInvoiceNumber(int $branchId): string
    {
        $prefix = sprintf('INV-B%d-%s-', $branchId, date('Ym'));
        $latest = Invoice::withoutGlobalScopes()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Invoice::withoutGlobalScopes()->where('invoice_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    protected function generateTaxInvoiceNumber(): string
    {
        // Indonesian Standard e-Faktur NSFP format: 010.000-YY.XXXXXXXX
        $yearTwoDigits = date('y');
        do {
            $randSuffix = str_pad((string) mt_rand(1, 99999999), 8, '0', STR_PAD_LEFT);
            $candidate = "010.000-{$yearTwoDigits}.{$randSuffix}";
            $exists = Invoice::withoutGlobalScopes()->where('tax_invoice_number', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }
}
