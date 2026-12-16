<?php

namespace App\Http\Controllers;

use App\Domain\Product\Models\Category;
use App\Domain\Product\Models\Product;
use App\Domain\Security\Services\AuditLoggerService;
use App\Domain\System\Services\CodeGeneratorService;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator
    ) {}

    public function index(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $query = Category::visibleToTenant($tenantId)
            ->withCount(['products' => function ($q) use ($tenantId) {
                if ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                }
            }]);

        if ($request->filled('search')) {
            $like = '%' . strtolower(trim((string) $request->search)) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
            });
        }

        $categories = $query->orderByRaw('CASE WHEN tenant_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('categories.index', compact('categories', 'tenantId'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;

        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        if ($rawCode === '') {
            $rawCode = $this->codeGenerator->generateCategoryCode($tenantId);
        }
        $request->merge(['code' => $rawCode]);

        $codeUnique = $tenantId
            ? Rule::unique('categories', 'code')->where('tenant_id', $tenantId)
            : Rule::unique('categories', 'code');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:120',
        ]);

        $baseSlug = Str::slug($validated['name']) ?: strtolower($validated['code']);
        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('tenant_id', $tenantId)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $category = Category::create([
            'tenant_id' => $tenantId,
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'slug' => $slug,
            'is_active' => true,
        ]);

        AuditLoggerService::log(
            action: 'CATEGORY_CREATED',
            entityType: 'Category',
            entityId: (string) $category->id,
            newValues: ['code' => $category->code, 'name' => $category->name]
        );

        return redirect()->route('categories.index')->with('success', "Kategori produk {$category->name} ({$category->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $category = $this->findEditableCategory($id, $tenantId);

        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $codeUnique = $tenantId
            ? Rule::unique('categories', 'code')->where('tenant_id', $tenantId)->ignore($category->id)
            : Rule::unique('categories', 'code')->ignore($category->id);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9\-_]+$/', $codeUnique],
            'name' => 'required|string|max:120',
            'is_active' => 'required|boolean',
        ]);

        $category->update([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLoggerService::log(
            action: 'CATEGORY_UPDATED',
            entityType: 'Category',
            entityId: (string) $category->id,
            newValues: ['code' => $category->code, 'name' => $category->name, 'is_active' => $category->is_active]
        );

        return redirect()->route('categories.index')->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $tenantId = TenantContext::getTenantId() ?? auth()->user()?->tenant_id;
        $category = $this->findEditableCategory($id, $tenantId);

        $inUse = Product::where('category_id', $category->id)->exists();
        if ($inUse) {
            $category->update(['is_active' => false]);
            return redirect()->route('categories.index')->with('info', "Kategori {$category->name} digunakan oleh produk aktif, sehingga dinonaktifkan secara aman.");
        }

        $name = $category->name;
        $category->delete();

        AuditLoggerService::log(
            action: 'CATEGORY_DELETED',
            entityType: 'Category',
            entityId: (string) $id,
            newValues: ['name' => $name]
        );

        return redirect()->route('categories.index')->with('success', "Kategori {$name} berhasil dihapus.");
    }

    protected function findEditableCategory(int $id, ?string $tenantId): Category
    {
        $category = Category::findOrFail($id);
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        if ($isSuperAdmin) {
            return $category;
        }

        if ($category->tenant_id === null) {
            abort(403, 'Kategori standar global hanya dapat diubah oleh Administrator Platform.');
        }

        if ($tenantId && $category->tenant_id !== $tenantId) {
            abort(404, 'Kategori produk tidak ditemukan.');
        }

        return $category;
    }
}
