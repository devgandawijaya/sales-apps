<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> - Enterprise Sales SaaS</title>
    <!-- Compiled Local Tailwind CSS + Self-Hosted Font -->
    <?php echo $__env->make('partials.assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex">

    <!-- Sidebar Navigation -->
    <aside id="appSidebar" class="w-64 bg-slate-900 border-r border-slate-800 text-slate-300 flex flex-col shrink-0 fixed md:sticky inset-y-0 left-0 z-50 h-screen hidden md:flex">
        <!-- Logo & Branding -->
        <div class="h-16 flex items-center px-6 border-b border-slate-800 space-x-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center shadow-lg shadow-blue-500/30 text-white font-extrabold text-base">
                SD
            </div>
            <div class="truncate">
                <h1 class="text-sm font-bold tracking-tight text-white leading-tight truncate">
                    <?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->name ?? 'Enterprise Sales'); ?>

                </h1>
                <p class="text-[10px] text-blue-400 font-semibold uppercase tracking-wider">
                    <?php echo e(\App\Domain\Tenant\TenantContext::getTenant()?->plan_tier ?? 'Multi-Tenant SaaS'); ?>

                </p>
            </div>
        </div>

        <!-- Navigation Links (Role-Aware RBAC) -->
        <?php
            $navUser = auth()->user();
            $canNav = fn (string $mod, string $act = 'view'): bool => $navUser && ($navUser->isSuperAdmin() || $navUser->hasPermission($mod, $act));
            $showSalesGroup = $canNav('sales', 'view') || $canNav('sales', 'create') || $canNav('sales', 'approve') || $canNav('warehouse', 'view') || $canNav('crm', 'view');
            $showCatalogGroup = $canNav('products', 'view') || $canNav('sales', 'view');
            $showLogisticsGroup = $canNav('inventory', 'view');
            $showFinanceGroup = $canNav('finance', 'view');
            $showSecurityGroup = $canNav('tenants', 'view') || $canNav('organization', 'view') || $canNav('users', 'view') || $canNav('audit', 'view');
        ?>
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto text-xs font-semibold">
            <div class="text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Navigasi Utama</div>
            
            <a href="<?php echo e(route('dashboard')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard &amp; KPI</span>
            </a>

            <?php if($showSalesGroup): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Penjualan &amp; Distribusi</div>

            <?php if($canNav('sales', 'view')): ?>
            <a href="<?php echo e(route('sales.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('sales.index') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Pesanan Penjualan</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('warehouse', 'view')): ?>
            <a href="<?php echo e(route('delivery-orders.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('delivery-orders.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Surat Jalan Pengiriman</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('sales', 'view')): ?>
            <a href="<?php echo e(route('returns.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('returns.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Pengembalian Barang (Retur)</span>
            </a>

            <a href="<?php echo e(route('quotations.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('quotations.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Surat Penawaran Harga</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('sales', 'approve')): ?>
            <a href="<?php echo e(route('sales.approvals.index')); ?>" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('sales.approvals.*') ? 'bg-amber-600 text-white shadow-md shadow-amber-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Persetujuan Pesanan</span>
                </div>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-amber-500/30 text-amber-300">Persetujuan</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('sales', 'view')): ?>
            <a href="<?php echo e(route('sales.targets.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('sales.targets.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                <span>Target Penjualan Sales</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('sales', 'create')): ?>
            <a href="<?php echo e(route('sales.create')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('sales.create') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>+ Buat Pesanan Baru</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('crm', 'view')): ?>
            <a href="<?php echo e(route('customers.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('customers.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Data Pelanggan &amp; Kredit</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <?php if($showCatalogGroup): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Katalog &amp; Master Harga</div>

            <?php if($canNav('products', 'view')): ?>
            <a href="<?php echo e(route('products.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('products.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Katalog Produk &amp; Satuan</span>
            </a>

            <?php if(\Illuminate\Support\Facades\Route::has('categories.index')): ?>
            <a href="<?php echo e(route('categories.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('categories.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span>Kategori Produk</span>
            </a>
            <?php endif; ?>

            <a href="<?php echo e(route('price-lists.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('price-lists.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <span>Daftar Harga &amp; Diskon</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('sales', 'view')): ?>
            <a href="<?php echo e(route('routes.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('routes.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                <span>Jadwal Kunjungan Toko</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <?php if($showLogisticsGroup): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Logistik &amp; Pergudangan</div>

            <a href="<?php echo e(route('inventory.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('inventory.index') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Gudang &amp; Stok Barang</span>
            </a>

            <a href="<?php echo e(route('inventory.grn.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('inventory.grn.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16v2a2 2 0 002 2h14a2 2 0 002-2v-2M7 10l5 5 5-5M12 4v11"/></svg>
                <span>Penerimaan Barang (GRN)</span>
            </a>

            <a href="<?php echo e(route('warehouses.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('warehouses.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M4 10h16M5 6l7-3 7 3M6 10v11M18 10v11M10 14h4v7h-4z"/></svg>
                <span>Master Data Gudang</span>
            </a>

            <a href="<?php echo e(route('transfers.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('transfers.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Pengiriman Antar-Gudang</span>
            </a>

            <a href="<?php echo e(route('opname.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('opname.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span>Pemeriksaan Stok Fisik</span>
            </a>

            <a href="<?php echo e(route('inventory.ledger')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('inventory.ledger') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>Riwayat Mutasi Stok</span>
            </a>

            <a href="<?php echo e(route('inventory.expiry-alerts')); ?>" 
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('inventory.expiry-alerts') ? 'bg-amber-600 text-white shadow-md shadow-amber-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Peringatan Kadaluwarsa</span>
                </div>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-red-500/30 text-red-300">KEDALUWARSA</span>
            </a>
            <?php endif; ?>

            <?php if($showFinanceGroup): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Keuangan &amp; Piutang</div>

            <a href="<?php echo e(route('finance.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('finance.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Faktur &amp; Tagihan Piutang</span>
            </a>
            <?php endif; ?>

            <?php if($showSecurityGroup): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Keamanan &amp; Perusahaan</div>

            <?php if($canNav('tenants', 'view')): ?>
            <a href="<?php echo e(route('tenant.settings')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('tenant.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Informasi Perusahaan</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('organization', 'view') && \Illuminate\Support\Facades\Route::has('branches.index')): ?>
            <a href="<?php echo e(route('branches.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('branches.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Cabang Distribusi</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('users', 'view')): ?>
            <a href="<?php echo e(route('users.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('users.*') || request()->routeIs('roles.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <span>Pengguna &amp; Hak Akses</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('tenants', 'view')): ?>
            <a href="<?php echo e(route('master-options.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('master-options.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Master Referensi &amp; Dropdown</span>
            </a>
            <?php endif; ?>

            <?php if($canNav('audit', 'view')): ?>
            <a href="<?php echo e(route('audit.index')); ?>" 
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('audit.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Jejak Audit (Audit Log)</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <?php if(auth()->guard()->check()): ?>
            <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Panduan &amp; Pelatihan</div>

            <a href="<?php echo e(route('tutorials.index')); ?>"
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('tutorials.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                <div class="flex items-center gap-3">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>Manajemen Tutorial</span>
                </div>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold <?php echo e(request()->routeIs('tutorials.*') ? 'bg-white/20 text-white' : 'bg-blue-500/20 text-blue-300'); ?>">PPT &amp; Video</span>
            </a>
            <?php endif; ?>

            <?php if(auth()->check() && auth()->user()->isSuperAdmin()): ?>
                <div class="pt-4 text-[10px] uppercase font-bold text-slate-500 px-3 pb-2 tracking-wider">Halaman Web &amp; Publik</div>

                <a href="<?php echo e(route('landing-settings.index')); ?>" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?php echo e(request()->routeIs('landing-settings.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'hover:bg-slate-800 text-slate-400 hover:text-white'); ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Pengaturan Landing Page</span>
                </a>

                <div class="pt-4 text-[10px] uppercase font-bold text-purple-400 px-3 pb-2 tracking-wider">Super Admin SaaS</div>
                <a href="<?php echo e(route('superadmin.dashboard')); ?>" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition bg-purple-900/40 hover:bg-purple-800/60 text-purple-200 border border-purple-800/60">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span>SaaS Platform Control</span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Current User Profile in Sidebar -->
        <div class="p-4 border-t border-slate-800 bg-slate-950/60">
            <?php if(auth()->guard()->check()): ?>
            <div class="flex items-center justify-between gap-2">
                <a href="<?php echo e(\Illuminate\Support\Facades\Route::has('profile.edit') ? route('profile.edit') : '#'); ?>" class="truncate group block flex-1" title="Profil &amp; Ubah Kata Sandi">
                    <span class="block text-xs font-bold text-white group-hover:text-blue-400 truncate transition"><?php echo e(auth()->user()->name); ?></span>
                    <span class="block text-[10px] text-slate-400 truncate"><?php echo e(auth()->user()->role_title); ?> &bull; <?php echo e(auth()->user()->branch?->name ?? 'Pusat'); ?></span>
                </a>
                <form action="<?php echo e(route('logout')); ?>" method="POST">
                    <?php echo csrf_field(); ?>
                    <button type="submit" title="Keluar / Logout" class="p-1.5 rounded-lg bg-slate-800 hover:bg-rose-900/60 hover:text-rose-300 text-slate-400 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
            <?php else: ?>
            <a href="<?php echo e(route('login')); ?>" class="block text-center py-2 px-3 rounded-lg bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">
                Masuk / Login
            </a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Top Navbar -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-40 shadow-sm">
            <div class="flex items-center space-x-3">
                <button type="button" onclick="document.getElementById('appSidebar').classList.toggle('hidden')" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100" aria-label="Menu Navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h2 class="text-base sm:text-lg font-bold text-slate-800"><?php echo $__env->yieldContent('page_title', 'SaaS Distribution'); ?></h2>
            </div>

            <div class="flex items-center space-x-3">
                <?php if(\App\Domain\Tenant\TenantContext::hasTenant()): ?>
                    <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        <?php echo e(\App\Domain\Tenant\TenantContext::getTenant()->name); ?>

                    </span>
                <?php endif; ?>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sistem Terenkripsi Aman
                </span>

                <?php if(auth()->guard()->check()): ?>
                <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200">
                    <span class="text-xs text-slate-500">User:</span>
                    <span class="text-xs font-bold text-slate-800"><?php echo e(auth()->user()->name); ?></span>
                    <form action="<?php echo e(route('logout')); ?>" method="POST" class="inline">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 ml-2">Logout</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <!-- Flash & Validation Messages -->
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-8 pt-4 space-y-2">
            <?php if(session('success')): ?>
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-sm">
                <span><?php echo e(session('success')); ?></span>
                <span class="font-bold text-emerald-600 cursor-pointer" onclick="this.parentElement.remove()">✕</span>
            </div>
            <?php endif; ?>

            <?php if(session('info')): ?>
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-sm">
                <span><?php echo e(session('info')); ?></span>
                <span class="font-bold text-blue-600 cursor-pointer" onclick="this.parentElement.remove()">✕</span>
            </div>
            <?php endif; ?>

            <?php if(session('warning')): ?>
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-sm">
                <span><?php echo e(session('warning')); ?></span>
                <span class="font-bold text-amber-600 cursor-pointer" onclick="this.parentElement.remove()">✕</span>
            </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-medium flex items-center justify-between shadow-sm">
                <span><?php echo e(session('error')); ?></span>
                <span class="font-bold text-rose-600 cursor-pointer" onclick="this.parentElement.remove()">✕</span>
            </div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-medium shadow-sm">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold">Mohon periksa kembali isian formulir Anda:</span>
                    <span class="font-bold text-rose-600 cursor-pointer" onclick="this.parentElement.parentElement.remove()">✕</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($err); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>

        <!-- Body Section -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-8 py-6 space-y-6">
            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-4 px-4 sm:px-8 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; 2026 Enterprise Multi-Branch Sales & Distribution SaaS.</span>
            <span>Sistem Distribusi Terpadu • Multi-Cabang & Multi-Gudang • Hak Akses Terlindungi</span>
        </footer>
    </div>

    <script>
    (function () {
        // Global Auto-Filter with 350ms debounce for text inputs & instant submit on select/date
        document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
            let timer = null;
            form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (inp) {
                if (inp.hasAttribute('data-warehouse-autocomplete-input')) return;
                inp.addEventListener('input', function () {
                    clearTimeout(timer);
                    timer = setTimeout(function () { form.submit(); }, 350);
                });
            });
            form.querySelectorAll('select, input[type="date"]').forEach(function (el) {
                el.addEventListener('change', function () { form.submit(); });
            });
        });

        // Global Warehouse Autocomplete component (debounced API search + loading state + hidden ID sync)
        document.querySelectorAll('[data-warehouse-autocomplete]').forEach(function (wrapper) {
            const input = wrapper.querySelector('[data-warehouse-autocomplete-input]');
            const hidden = wrapper.querySelector('[data-warehouse-autocomplete-value]');
            const dropdown = wrapper.querySelector('[data-warehouse-autocomplete-list]');
            const clearBtn = wrapper.querySelector('[data-warehouse-autocomplete-clear]');
            const endpoint = wrapper.dataset.endpoint || '/api/warehouses/search';
            const autoSubmit = wrapper.dataset.autoSubmit === 'true';
            if (!input || !hidden || !dropdown) return;

            let debounce = null;
            let controller = null;

            function renderItems(items) {
                dropdown.innerHTML = '';
                if (!items.length) {
                    dropdown.innerHTML = '<div class="px-3 py-2 text-xs text-slate-400">Gudang tidak ditemukan.</div>';
                    dropdown.classList.remove('hidden');
                    return;
                }
                items.forEach(function (wh) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left px-3 py-2 text-xs hover:bg-blue-50 flex items-center justify-between gap-2 border-b border-slate-50 last:border-0';
                    btn.innerHTML = `<div><span class="font-bold text-slate-800">${wh.code}</span> - <span class="text-slate-700">${wh.name}</span><span class="block text-[10px] text-slate-400">${wh.branch_name || ''} • ${wh.type}</span></div>`;
                    btn.addEventListener('click', function () {
                        hidden.value = wh.id;
                        input.value = `${wh.code} - ${wh.name}`;
                        dropdown.classList.add('hidden');
                        if (clearBtn) clearBtn.classList.remove('hidden');
                        hidden.dispatchEvent(new Event('change', { bubbles: true }));
                        if (autoSubmit && input.form) input.form.submit();
                    });
                    dropdown.appendChild(btn);
                });
                dropdown.classList.remove('hidden');
            }

            async function fetchWarehouses(q) {
                if (controller) controller.abort();
                controller = new AbortController();
                dropdown.innerHTML = '<div class="px-3 py-2 text-xs text-blue-600 animate-pulse">Mencari gudang...</div>';
                dropdown.classList.remove('hidden');
                try {
                    const res = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    renderItems(Array.isArray(data) ? data : (data.data || []));
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        dropdown.innerHTML = '<div class="px-3 py-2 text-xs text-rose-500">Gagal memuat daftar gudang.</div>';
                    }
                }
            }

            input.addEventListener('input', function () {
                const q = this.value.trim();
                if (q === '') {
                    hidden.value = '';
                    if (clearBtn) clearBtn.classList.add('hidden');
                }
                clearTimeout(debounce);
                debounce = setTimeout(function () { fetchWarehouses(q); }, 250);
            });

            input.addEventListener('focus', function () {
                fetchWarehouses(this.value.trim());
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    hidden.value = '';
                    clearBtn.classList.add('hidden');
                    dropdown.classList.add('hidden');
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    if (autoSubmit && input.form) input.form.submit();
                });
            }

            document.addEventListener('click', function (e) {
                if (!wrapper.contains(e.target)) dropdown.classList.add('hidden');
            });
        });
    })();
    </script>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/layouts/app.blade.php ENDPATH**/ ?>