<?php

namespace App\Domain\Security\Services;

use App\Domain\Security\Models\Permission;
use App\Domain\Security\Models\Role;
use App\Models\User;

class RbacService
{
    /**
     * Modules available in the system.
     */
    public const MODULES = [
        'tenants' => 'SaaS Tenant Management',
        'organization' => 'Company, Branch & Warehouse',
        'users' => 'User & Access Control',
        'crm' => 'Customer & Agreement',
        'products' => 'Products & Price Lists',
        'sales' => 'Sales Orders & Pipeline',
        'inventory' => 'Inventory & Stock FEFO',
        'warehouse' => 'WMS & Inbound Receiving',
        'finance' => 'Invoices, AR Aging & Payments',
        'reports' => 'Reports & Business Intelligence',
        'audit' => 'Audit Trail & Compliance',
    ];

    /**
     * Standard granular actions.
     */
    public const ACTIONS = [
        'view' => 'Melihat data modul',
        'create' => 'Membuat data baru',
        'edit' => 'Mengubah data',
        'delete' => 'Menghapus data',
        'approve' => 'Menyetujui transaksi',
        'reject' => 'Menolak transaksi',
        'export' => 'Mengekspor data ke Excel/PDF',
        'print' => 'Mencetak dokumen',
        'cancel' => 'Membatalkan transaksi',
        'adjust_stock' => 'Melakukan penyesuaian stok',
        'manage_settings' => 'Mengelola pengaturan konfigurasi',
    ];

    /**
     * Seed or sync all standard system permissions.
     */
    public function syncStandardPermissions(): void
    {
        foreach (self::MODULES as $module => $moduleDesc) {
            foreach (self::ACTIONS as $action => $actionDesc) {
                Permission::firstOrCreate(
                    ['module' => $module, 'action' => $action],
                    [
                        'name' => ucfirst($action) . " {$moduleDesc}",
                        'description' => "Hak akses untuk {$actionDesc} pada modul {$moduleDesc}",
                    ]
                );
            }
        }
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(User $user, string $roleSlug): void
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    /**
     * Remove a role from a user.
     */
    public function removeRole(User $user, string $roleSlug): void
    {
        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->detach($role->id);
        }
    }

    public const MODULE_LABELS_ID = [
        'tenants' => 'Pengaturan Perusahaan',
        'organization' => 'Cabang & Gudang',
        'users' => 'Pengguna & Hak Akses',
        'crm' => 'Data Pelanggan',
        'customers' => 'Data Pelanggan',
        'products' => 'Katalog Produk & Harga',
        'sales' => 'Penjualan & Pesanan',
        'inventory' => 'Stok & Persediaan',
        'warehouse' => 'Gudang & Pengiriman',
        'finance' => 'Keuangan & Piutang',
        'reports' => 'Laporan & Ekspor',
        'audit' => 'Jejak Audit',
    ];

    public const ACTION_LABELS_ID = [
        'view' => 'melihat data',
        'create' => 'membuat data baru',
        'edit' => 'mengubah data',
        'delete' => 'menghapus data',
        'approve' => 'menyetujui transaksi',
        'reject' => 'menolak transaksi',
        'export' => 'mengekspor data',
        'print' => 'mencetak dokumen',
        'cancel' => 'membatalkan transaksi',
        'adjust_stock' => 'menyesuaikan stok',
        'manage_settings' => 'mengelola pengaturan',
    ];

    public static function getModuleLabel(string $module): string
    {
        return self::MODULE_LABELS_ID[$module] ?? ucfirst($module);
    }

    public static function getActionLabel(string $action): string
    {
        return self::ACTION_LABELS_ID[$action] ?? $action;
    }

    /**
     * Check if a user has a specific permission.
     */
    public function userHasPermission(User $user, string $module, string $action): bool
    {
        // Superadmin bypass
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Normalize crm <-> customers alias so DB permissions and route checks always align
        $moduleAliases = match ($module) {
            'crm', 'customers' => ['crm', 'customers'],
            default => [$module],
        };

        // Check across all user's assigned roles
        foreach ($user->roles as $role) {
            foreach ($moduleAliases as $alias) {
                if ($role->hasPermission($alias, $action)) {
                    return true;
                }
            }
        }

        // Check fallback role_title for backward compatibility
        foreach ($moduleAliases as $alias) {
            if ($this->checkLegacyRolePermission($user->role_title, $alias, $action)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fallback permission check based on legacy role_title.
     */
    protected function checkLegacyRolePermission(?string $roleTitle, string $module, string $action): bool
    {
        if (!$roleTitle) {
            return false;
        }

        $role = strtoupper($roleTitle);

        if ($role === 'SUPERADMIN') {
            return true;
        }

        if (in_array($role, ['COMPANY_OWNER', 'DIRECTOR', 'ADMIN', 'TENANT_ADMIN'])) {
            return $module !== 'tenants' || in_array($action, ['view', 'manage_settings']);
        }

        if (in_array($role, ['BRANCH_MANAGER', 'REGIONAL_MANAGER', 'SALES_MANAGER', 'SALES_SUPERVISOR'])) {
            return in_array($module, ['organization', 'sales', 'inventory', 'warehouse', 'crm', 'customers', 'products', 'reports', 'finance'])
                && in_array($action, ['view', 'create', 'edit', 'approve', 'reject', 'export', 'print', 'adjust_stock']);
        }

        if (in_array($role, ['SALES_ADMIN', 'KAM_MT', 'SALESMAN_GT', 'SALESMAN_CANVASS', 'SALESMAN'])) {
            return in_array($module, ['sales', 'crm', 'customers', 'products', 'reports'])
                && in_array($action, ['view', 'create', 'edit', 'print', 'export']);
        }

        if (in_array($role, ['WAREHOUSE_KEEPER', 'WAREHOUSE_MANAGER', 'LOGISTICS_DISPATCHER', 'DRIVER'])) {
            return in_array($module, ['inventory', 'warehouse', 'products', 'reports'])
                && in_array($action, ['view', 'create', 'edit', 'approve', 'reject', 'adjust_stock', 'print', 'export']);
        }

        if (in_array($role, ['FINANCE', 'FINANCE_HO', 'FINANCE_BRANCH', 'AR_STAFF', 'ACCOUNTING'])) {
            return in_array($module, ['finance', 'sales', 'crm', 'customers', 'reports'])
                && in_array($action, ['view', 'create', 'edit', 'approve', 'reject', 'print', 'export']);
        }

        return false;
    }
}

