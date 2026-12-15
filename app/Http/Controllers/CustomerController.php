<?php

namespace App\Http\Controllers;

use App\Domain\Customer\Models\Customer;
use App\Domain\Customer\Models\ModernTradeAgreement;
use App\Domain\Customer\Services\CreditLimitService;
use App\Domain\Organization\Models\Branch;
use App\Domain\Pricing\Models\PriceList;
use App\Domain\Tenant\TenantContext;
use App\Support\MasterOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(
        protected CreditLimitService $creditLimitService
    ) {}
    public function index(Request $request)
    {
        $query = Customer::with('branch');

        if ($request->filled('channel') && in_array($request->channel, ['GT', 'MT'])) {
            $query->where('channel', $request->channel);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('search')) {
            $search = '%' . strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(city) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(owner_name) LIKE ?', [$search]);
            });
        }

        $customers = $query->orderBy('id', 'asc')->paginate(10)->withQueryString();

        $stats = [
            'total' => Customer::count(),
            'gt_count' => Customer::where('channel', 'GT')->count(),
            'mt_count' => Customer::where('channel', 'MT')->count(),
            'total_credit_limit' => (float) Customer::sum('credit_limit'),
            'total_credit_used' => (float) Customer::sum('current_credit_used'),
        ];

        $branches = Branch::where('is_active', true)->get();

        return view('customers.index', compact('customers', 'stats', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->get();
        $priceLists = PriceList::where('is_active', true)->get();

        return view('customers.create', compact('branches', 'priceLists'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId();
        $request->merge([
            'sub_channel' => strtoupper(trim((string) $request->input('sub_channel', ''))),
        ]);

        $branchRule = $tenantId
            ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:branches,id'];
        $priceListRule = $tenantId
            ? ['nullable', Rule::exists('price_lists', 'id')->where('tenant_id', $tenantId)]
            : ['nullable', 'exists:price_lists,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'channel' => 'required|in:GT,MT',
            'sub_channel' => ['required', 'string', 'max:50', Rule::in(MasterOptions::allSubChannelCodes())],
            'branch_id' => $branchRule,
            'owner_name' => 'nullable|string|max:100',
            'tax_id_npwp' => 'nullable|string|max:50',
            'nik' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'credit_limit' => 'required|numeric|min:0',
            'term_of_payment' => 'required|integer|min:0|max:180',
            'payment_type' => 'required|in:CASH,COD,CREDIT,GIRO',
            'price_list_id' => $priceListRule,
            'listing_fee' => 'nullable|numeric|min:0',
            'slotting_fee' => 'nullable|numeric|min:0',
            'target_rebate_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        // Ensure CASH/COD customers always have 0-day payment term
        if (in_array($validated['payment_type'], ['CASH', 'COD'])) {
            $validated['term_of_payment'] = 0;
        }

        $prefix = 'CUST-' . $validated['channel'] . '-' . date('ym') . '-';
        $latestCode = Customer::withoutGlobalScopes()
            ->where('code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('code');
        $nextSeq = 1;
        if ($latestCode) {
            $parts = explode('-', $latestCode);
            $nextSeq = ((int) end($parts)) + 1;
        }
        do {
            $code = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Customer::withoutGlobalScopes()->where('code', $code)->exists();
            $nextSeq++;
        } while ($exists);

        DB::transaction(function () use ($validated, $code) {
            $customer = Customer::create([
                'tenant_id' => TenantContext::getTenantId(),
                'branch_id' => $validated['branch_id'],
                'code' => $code,
                'name' => $validated['name'],
                'owner_name' => $validated['owner_name'] ?? null,
                'channel' => $validated['channel'],
                'sub_channel' => $validated['sub_channel'],
                'tax_id_npwp' => $validated['tax_id_npwp'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'],
                'credit_limit' => $validated['credit_limit'],
                'current_credit_used' => 0.00,
                'term_of_payment' => $validated['term_of_payment'],
                'payment_type' => $validated['payment_type'],
                'price_list_id' => $validated['price_list_id'] ?? null,
                'is_active' => true,
            ]);

            if ($validated['channel'] === 'MT') {
                ModernTradeAgreement::create([
                    'customer_id' => $customer->id,
                    'contract_number' => 'MTA-' . date('Ym') . '-' . strtoupper(Str::random(5)),
                    'start_date' => now()->startOfYear(),
                    'end_date' => now()->endOfYear(),
                    'listing_fee_total' => $validated['listing_fee'] ?? 0,
                    'slotting_fee_total' => $validated['slotting_fee'] ?? 0,
                    'off_invoice_rebate_rate' => $validated['target_rebate_percent'] ?? 0,
                    'payment_terms_days' => $validated['term_of_payment'],
                    'status' => 'ACTIVE',
                ]);
            }
        });

        return redirect()->route('customers.index')->with('success', "Pelanggan {$validated['name']} ({$code}) berhasil ditambahkan.");
    }

    public function show($id)
    {
        $customer = Customer::with([
            'branch',
            'priceList',
            'modernTradeAgreement',
            'creditLogs.requester',
            'creditLogs.approver',
            'creditNotes.appliedInvoice',
            'salesOrders' => fn($q) => $q->latest()->take(10),
            'invoices' => fn($q) => $q->latest()->take(10),
            'payments' => fn($q) => $q->latest()->take(10),
        ])->findOrFail($id);

        return view('customers.show', compact('customer'));
    }

    public function edit($id)
    {
        $customer = Customer::with('modernTradeAgreement')->findOrFail($id);
        $branches = Branch::where('is_active', true)->get();
        $priceLists = PriceList::where('is_active', true)->get();

        return view('customers.edit', compact('customer', 'branches', 'priceLists'));
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $tenantId = TenantContext::getTenantId();
        $request->merge([
            'sub_channel' => strtoupper(trim((string) $request->input('sub_channel', ''))),
        ]);

        $allowedSubChannels = array_values(array_unique(array_merge(
            MasterOptions::allSubChannelCodes(),
            [strtoupper((string) $customer->sub_channel)]
        )));

        $branchRule = $tenantId
            ? ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)]
            : ['required', 'exists:branches,id'];
        $priceListRule = $tenantId
            ? ['nullable', Rule::exists('price_lists', 'id')->where('tenant_id', $tenantId)]
            : ['nullable', 'exists:price_lists,id'];

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'channel' => 'required|in:GT,MT',
            'sub_channel' => ['required', 'string', 'max:50', Rule::in($allowedSubChannels)],
            'branch_id' => $branchRule,
            'owner_name' => 'nullable|string|max:100',
            'tax_id_npwp' => 'nullable|string|max:50',
            'nik' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'credit_limit' => 'required|numeric|min:0',
            'term_of_payment' => 'required|integer|min:0|max:180',
            'payment_type' => 'required|in:CASH,COD,CREDIT,GIRO',
            'price_list_id' => $priceListRule,
            'is_active' => 'required|boolean',
            'listing_fee' => 'nullable|numeric|min:0',
            'slotting_fee' => 'nullable|numeric|min:0',
            'target_rebate_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        if (in_array($validated['payment_type'], ['CASH', 'COD'])) {
            $validated['term_of_payment'] = 0;
        }

        $previousLimit = (float) $customer->credit_limit;
        $newLimit = (float) $validated['credit_limit'];

        DB::transaction(function () use ($customer, $validated, $previousLimit, $newLimit, $request) {
            $customer->update([
                'branch_id' => $validated['branch_id'],
                'name' => $validated['name'],
                'owner_name' => $validated['owner_name'] ?? null,
                'channel' => $validated['channel'],
                'sub_channel' => $validated['sub_channel'],
                'tax_id_npwp' => $validated['tax_id_npwp'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'],
                'credit_limit' => $validated['credit_limit'],
                'term_of_payment' => $validated['term_of_payment'],
                'payment_type' => $validated['payment_type'],
                'price_list_id' => array_key_exists('price_list_id', $validated) ? $validated['price_list_id'] : $customer->price_list_id,
                'is_active' => $validated['is_active'],
            ]);

            if (abs($previousLimit - $newLimit) >= 0.01) {
                $this->creditLimitService->recordLimitChange(
                    customer: $customer,
                    previousLimit: $previousLimit,
                    newLimit: $newLimit,
                    reason: (string) ($request->input('credit_limit_reason') ?: 'Perubahan plafon kredit melalui profil pelanggan'),
                    actorId: auth()->id() ?? 1
                );
            }

            if ($validated['channel'] === 'MT') {
                $existingMta = $customer->modernTradeAgreement;
                ModernTradeAgreement::updateOrCreate(
                    ['customer_id' => $customer->id],
                    [
                        'contract_number' => $existingMta?->contract_number ?? ('MTA-' . date('Ym') . '-' . strtoupper(Str::random(5))),
                        'start_date' => $existingMta?->start_date ?? now()->startOfYear(),
                        'end_date' => $existingMta?->end_date ?? now()->endOfYear(),
                        'listing_fee_total' => $validated['listing_fee'] ?? ($existingMta?->listing_fee_total ?? 0),
                        'slotting_fee_total' => $validated['slotting_fee'] ?? ($existingMta?->slotting_fee_total ?? 0),
                        'off_invoice_rebate_rate' => $validated['target_rebate_percent'] ?? ($existingMta?->off_invoice_rebate_rate ?? 0),
                        'payment_terms_days' => $validated['term_of_payment'],
                        'status' => 'ACTIVE',
                    ]
                );
            } elseif ($customer->modernTradeAgreement) {
                $customer->modernTradeAgreement->update(['status' => 'INACTIVE']);
            }
        });

        return redirect()->route('customers.index')->with('success', "Data pelanggan {$customer->name} ({$customer->code}) berhasil disimpan.");
    }

    public function requestCreditOverride(Request $request, int $id)
    {
        $validated = $request->validate([
            'override_amount' => 'required|numeric|min:1',
            'override_expires_at' => 'required|date|after_or_equal:today',
            'reason' => 'required|string|min:5|max:300',
        ]);

        try {
            $log = $this->creditLimitService->requestTemporaryOverride(
                customerId: $id,
                overrideAmount: (float) $validated['override_amount'],
                expiresAt: $validated['override_expires_at'],
                reason: $validated['reason'],
                userId: auth()->id() ?? 1
            );

            return redirect()->route('customers.show', $id)
                ->with('success', 'Pengajuan kenaikan plafon kredit sementara sebesar Rp ' . number_format($log->override_amount, 0, ',', '.') . ' menunggu persetujuan.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', \App\Support\HumanError::translate($e, 'Pengajuan override kredit belum berhasil'));
        }
    }

    public function approveCreditOverride(int $logId)
    {
        try {
            $log = $this->creditLimitService->approveTemporaryOverride($logId, auth()->id() ?? 1);
            return back()->with('success', "Override plafon sementara Rp " . number_format($log->override_amount, 0, ',', '.') . " untuk {$log->customer?->name} disetujui.");
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Persetujuan override kredit belum berhasil'));
        }
    }

    public function rejectCreditOverride(Request $request, int $logId)
    {
        $validated = $request->validate(['reason' => 'required|string|min:3|max:255']);
        try {
            $this->creditLimitService->rejectTemporaryOverride($logId, auth()->id() ?? 1, $validated['reason']);
            return back()->with('warning', 'Pengajuan override plafon sementara ditolak.');
        } catch (\Throwable $e) {
            return back()->with('error', \App\Support\HumanError::translate($e, 'Penolakan override kredit belum berhasil'));
        }
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);

        $hasOrders = $customer->salesOrders()->exists();
        $hasInvoices = $customer->invoices()->exists();
        $hasPayments = $customer->payments()->exists();
        $hasQuotations = DB::table('sales_quotations')->where('customer_id', $customer->id)->exists();
        $hasReturns = DB::table('sales_returns')->where('customer_id', $customer->id)->exists();

        if ($hasOrders || $hasInvoices || $hasPayments || $hasQuotations || $hasReturns || $customer->current_credit_used > 0) {
            $customer->update(['is_active' => false]);
            return redirect()->route('customers.index')->with('info', "Pelanggan {$customer->name} memiliki riwayat transaksi, sehingga statusnya diubah menjadi tidak aktif.");
        }

        $customerName = $customer->name;
        $customer->delete();

        return redirect()->route('customers.index')->with('success', "Pelanggan {$customerName} berhasil dihapus.");
    }
}
