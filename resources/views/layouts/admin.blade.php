<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F4F5F7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ company_name() }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ cms_favicon_url() }}">
    <link rel="apple-touch-icon" href="{{ cms_favicon_url() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full bg-[#F4F5F7] text-[#181D23] antialiased" x-data="{ sidebarOpen: false, sidebarCollapsed: false }">
@php
    $user = auth()->user();

    $vehicleChildren = array_values(array_filter([
        ['label' => 'All Vehicles', 'route' => 'admin.vehicles.index', 'active' => 'admin.vehicles.index|admin.vehicles.show|admin.vehicles.edit', 'perm' => 'vehicles.view'],
        ['label' => 'Add Vehicle', 'route' => 'admin.vehicles.create', 'active' => 'admin.vehicles.create', 'perm' => 'vehicles.manage'],
        ['label' => 'Categories & Rates', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*|admin.seasonal-rates.*|admin.addons.*', 'perm' => 'pricing.manage'],
        ['label' => 'Maintenance', 'route' => 'admin.maintenance.index', 'active' => 'admin.maintenance.*|admin.suppliers.*', 'perm' => 'maintenance.view'],
        ['label' => 'Drivers', 'route' => 'admin.drivers.index', 'active' => 'admin.drivers.*', 'perm' => 'drivers.view'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $operationChildren = array_values(array_filter([
        ['label' => 'Rental Agreements', 'route' => 'admin.agreements.index', 'active' => 'admin.agreements.*', 'perm' => 'agreements.manage'],
        ['label' => 'Active Rentals', 'route' => 'admin.bookings.index', 'params' => ['status' => 'active'], 'active' => '__none__', 'perm' => 'bookings.view'],
        ['label' => 'Handover Queue', 'route' => 'admin.bookings.index', 'params' => ['status' => 'confirmed'], 'active' => 'admin.handovers.*', 'perm' => 'handovers.manage'],
        ['label' => 'Returns & Overdue', 'route' => 'admin.bookings.index', 'params' => ['status' => 'overdue'], 'active' => 'admin.returns.*', 'perm' => 'returns.manage'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $financeChildren = array_values(array_filter([
        ['label' => 'Payments', 'route' => 'admin.payments.index', 'active' => 'admin.payments.*', 'perm' => 'payments.view'],
        ['label' => 'Invoices', 'route' => 'admin.invoices.index', 'active' => 'admin.invoices.*', 'perm' => 'invoices.manage'],
        ['label' => 'Deposits & Refunds', 'route' => 'admin.deposits.index', 'active' => 'admin.deposits.*|admin.refunds.*', 'perm' => 'deposits.manage'],
        ['label' => 'Expenses', 'route' => 'admin.expenses.index', 'active' => 'admin.expenses.*', 'perm' => 'expenses.view'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $storefrontChildren = array_values(array_filter([
        ['label' => 'Driving Permits', 'route' => 'admin.permits.index', 'active' => 'admin.permits.*', 'perm' => 'bookings.view'],
        ['label' => 'Airport Transfers', 'route' => 'admin.transfers.index', 'active' => 'admin.transfers.*|admin.transfer-routes.*', 'perm' => 'bookings.view'],
        ['label' => 'Promo Codes', 'route' => 'admin.promos.index', 'active' => 'admin.promos.*', 'perm' => 'pricing.manage'],
        ['label' => 'Blog Guides', 'route' => 'admin.blogs.index', 'active' => 'admin.blogs.*', 'perm' => 'support.manage'],
        ['label' => 'Partner Inquiries', 'route' => 'admin.partners.index', 'active' => 'admin.partners.*', 'perm' => 'support.manage'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $websiteChildren = array_values(array_filter([
        ['label' => 'Homepage & Hero Banners', 'route' => 'admin.website.homepage', 'active' => 'admin.website.homepage*', 'perm' => 'settings.manage'],
        ['label' => 'About Us', 'route' => 'admin.website.about', 'active' => 'admin.website.about*', 'perm' => 'settings.manage'],
        ['label' => 'Services', 'route' => 'admin.website.services', 'active' => 'admin.website.services*', 'perm' => 'settings.manage'],
        ['label' => 'Featured Vehicles', 'route' => 'admin.website.featured-vehicles', 'active' => 'admin.website.featured-vehicles*', 'perm' => 'settings.manage'],
        ['label' => 'Travel Destinations', 'route' => 'admin.website.destinations', 'active' => 'admin.website.destinations*', 'perm' => 'settings.manage'],
        ['label' => 'Customer Reviews', 'route' => 'admin.website.reviews', 'active' => 'admin.website.reviews*', 'perm' => 'settings.manage'],
        ['label' => 'Contact Section', 'route' => 'admin.website.contact', 'active' => 'admin.website.contact*', 'perm' => 'settings.manage'],
        ['label' => 'Media Library', 'route' => 'admin.website.media', 'active' => 'admin.website.media*', 'perm' => 'settings.manage'],
        ['label' => 'Website Settings', 'route' => 'admin.website.settings', 'active' => 'admin.website.settings*', 'perm' => 'settings.manage'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $otherLinks = array_values(array_filter([
        ['label' => 'Reports & Insights', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'perm' => 'reports.operational', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['label' => 'Branches', 'route' => 'admin.branches.index', 'active' => 'admin.branches.*', 'perm' => 'branches.manage', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        ['label' => 'Users & Roles', 'route' => 'admin.users.index', 'active' => 'admin.users.*|admin.roles.*', 'perm' => 'users.manage', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        ['label' => 'Support & Reviews', 'route' => 'admin.support.index', 'active' => 'admin.support.*|admin.reviews.*', 'perm' => 'support.manage', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
        ['label' => 'Notifications', 'route' => 'notifications.index', 'active' => 'notifications.*', 'perm' => 'dashboard.view', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'active' => 'admin.audit-logs.*', 'perm' => 'audit.view', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['label' => 'Backups', 'route' => 'admin.backups.index', 'active' => 'admin.backups.*', 'perm' => 'backups.manage', 'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4'],
        ['label' => 'Settings', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'perm' => 'settings.manage', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
    ], fn ($i) => $user->hasPermission($i['perm'])));

    $isNavMatch = function (array $item): bool {
        $patterns = explode('|', $item['active'] ?? '__none__');
        foreach ($patterns as $p) {
            if ($p !== '__none__' && request()->routeIs($p)) {
                if (isset($item['params']) && is_array($item['params'])) {
                    foreach ($item['params'] as $pk => $pv) {
                        if (request()->query($pk) !== $pv) {
                            return false;
                        }
                    }
                    return true;
                }
                if ($item['route'] === 'admin.bookings.index' && in_array(request()->query('status'), ['active', 'confirmed', 'overdue'], true)) {
                    return false;
                }
                return true;
            }
        }
        if (isset($item['params']) && request()->routeIs($item['route'])) {
            foreach ($item['params'] as $pk => $pv) {
                if (request()->query($pk) !== $pv) {
                    return false;
                }
            }
            return true;
        }
        return false;
    };

    $vehiclesGroupOpen = collect($vehicleChildren)->contains(fn ($i) => $isNavMatch($i));
    $opsGroupOpen = collect($operationChildren)->contains(fn ($i) => $isNavMatch($i));
    $financeGroupOpen = collect($financeChildren)->contains(fn ($i) => $isNavMatch($i));
    $storefrontGroupOpen = collect($storefrontChildren)->contains(fn ($i) => $isNavMatch($i));
    $websiteGroupOpen = collect($websiteChildren)->contains(fn ($i) => $isNavMatch($i));
@endphp

<div class="flex min-h-screen lg:h-screen lg:overflow-hidden">
    <!-- Mobile backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-[#181D23]/40 lg:hidden"></div>

    <!-- White Enterprise Sidebar (Fleetly Layout + Our Charcoal Theme, locked to 100vh) -->
    <aside :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed ? 'lg:w-[74px]' : 'lg:w-[252px]']"
           class="fixed inset-y-0 left-0 z-50 flex h-screen max-h-screen w-[252px] flex-col border-r border-[#E5E7EB] bg-white transition-all duration-150 lg:static lg:h-full lg:max-h-screen lg:translate-x-0 no-print shrink-0">
        <!-- Brand Header + Inline Collapse Button -->
        <div class="flex h-16 items-center justify-between border-b border-[#E5E7EB] px-3.5 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 overflow-hidden">
                <img x-show="!sidebarCollapsed" src="{{ cms_logo_url() }}" alt="{{ company_name() }} — Car Rental Management System" class="h-11 w-auto max-w-[168px] object-contain shrink-0">
                <img x-show="sidebarCollapsed" x-cloak src="{{ cms_favicon_url() }}" alt="{{ company_name() }}" class="h-9 w-9 rounded-lg border border-[#E5E7EB] object-contain shrink-0">
            </a>
            <button @click="sidebarCollapsed = !sidebarCollapsed" class="hidden lg:inline-flex rounded-lg p-1.5 text-[#667085] hover:bg-[#F1F3F5] hover:text-[#181D23]" title="Toggle sidebar" aria-label="Collapse sidebar">
                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M9 4v16"/></svg>
            </button>
            <button @click="sidebarOpen = false" class="lg:hidden rounded-lg p-1.5 text-[#667085] hover:bg-[#F1F3F5]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Scrollable Tree-Structured Nav (Preserves exact scroll position across navigation) -->
        <nav id="admin-sidebar-nav" class="flex-1 overflow-y-auto px-3 pt-4 pb-8 space-y-5">
            <!-- HOME GROUP -->
            <div>
                <p x-show="!sidebarCollapsed" class="mb-2 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-[#9CA3AF]">Home</p>
                <div class="space-y-1">
                    @if($user->hasPermission('dashboard.view'))
                        <a href="{{ route('admin.dashboard') }}" title="Dashboard"
                           class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'sidebar-link-active' : '' }}">
                            <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                        </a>
                    @endif

                    @if(count($vehicleChildren))
                        <div x-data="{ open: {{ $vehiclesGroupOpen ? 'true' : 'true' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { window.location = '{{ route('admin.vehicles.index') }}'; } else { open = !open; }"
                                    class="sidebar-link w-full justify-between" title="Vehicles">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 12l2-5h14l2 5v5H3v-5z"/></svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Vehicles</span>
                                </span>
                                <svg x-show="!sidebarCollapsed" :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 text-[#9CA3AF] transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open && !sidebarCollapsed" class="sidebar-tree mt-1 space-y-0.5">
                                @foreach($vehicleChildren as $child)
                                    @php $active = $isNavMatch($child); @endphp
                                    <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                       class="sidebar-link py-1.5 text-[12.5px] {{ $active ? 'sidebar-link-active' : '' }}">
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($user->hasPermission('bookings.view'))
                        @php $bookingsActive = request()->routeIs('admin.bookings.index', 'admin.bookings.create', 'admin.bookings.show') && !in_array(request()->query('status'), ['active', 'confirmed', 'overdue'], true); @endphp
                        <a href="{{ route('admin.bookings.index') }}" title="Bookings"
                           class="sidebar-link {{ $bookingsActive ? 'sidebar-link-active' : '' }}">
                            <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span x-show="!sidebarCollapsed" class="truncate">Bookings</span>
                        </a>
                        <a href="{{ route('admin.bookings.calendar') }}" title="Rental Calendar"
                           class="sidebar-link {{ request()->routeIs('admin.bookings.calendar') ? 'sidebar-link-active' : '' }}">
                            <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                            <span x-show="!sidebarCollapsed" class="truncate">Rental Calendar</span>
                        </a>
                    @endif

                    @if($user->hasPermission('customers.view'))
                        <a href="{{ route('admin.customers.index') }}" title="Customers"
                           class="sidebar-link {{ request()->routeIs('admin.customers.*') ? 'sidebar-link-active' : '' }}">
                            <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span x-show="!sidebarCollapsed" class="truncate">Customers</span>
                        </a>
                    @endif

                    @if(count($operationChildren))
                        <div x-data="{ open: {{ $opsGroupOpen ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { window.location = '{{ route('admin.agreements.index') }}'; } else { open = !open; }"
                                    class="sidebar-link w-full justify-between" title="Operations">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Operations</span>
                                </span>
                                <svg x-show="!sidebarCollapsed" :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 text-[#9CA3AF] transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open && !sidebarCollapsed" class="sidebar-tree mt-1 space-y-0.5">
                                @foreach($operationChildren as $child)
                                    @php $active = $isNavMatch($child); @endphp
                                    <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                       class="sidebar-link py-1.5 text-[12.5px] {{ $active ? 'sidebar-link-active' : '' }}">
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(count($financeChildren))
                        <div x-data="{ open: {{ $financeGroupOpen ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { window.location = '{{ route('admin.payments.index') }}'; } else { open = !open; }"
                                    class="sidebar-link w-full justify-between" title="Payments & Finance">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Payments</span>
                                </span>
                                <svg x-show="!sidebarCollapsed" :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 text-[#9CA3AF] transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open && !sidebarCollapsed" class="sidebar-tree mt-1 space-y-0.5">
                                @foreach($financeChildren as $child)
                                    @php $active = $isNavMatch($child); @endphp
                                    <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                       class="sidebar-link py-1.5 text-[12.5px] {{ $active ? 'sidebar-link-active' : '' }}">
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(count($storefrontChildren))
                        <div x-data="{ open: {{ $storefrontGroupOpen ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { window.location = '{{ route('admin.permits.index') }}'; } else { open = !open; }"
                                    class="sidebar-link w-full justify-between" title="Web Services">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Web Services</span>
                                </span>
                                <svg x-show="!sidebarCollapsed" :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 text-[#9CA3AF] transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open && !sidebarCollapsed" class="sidebar-tree mt-1 space-y-0.5">
                                @foreach($storefrontChildren as $child)
                                    @php $active = $isNavMatch($child); @endphp
                                    <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                       class="sidebar-link py-1.5 text-[12.5px] {{ $active ? 'sidebar-link-active' : '' }}">
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(count($websiteChildren))
                        <div x-data="{ open: {{ $websiteGroupOpen ? 'true' : 'false' }} }">
                            <button type="button" @click="if (sidebarCollapsed) { window.location = '{{ route('admin.website.homepage') }}'; } else { open = !open; }"
                                    class="sidebar-link w-full justify-between" title="Website Management">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">Website Management</span>
                                </span>
                                <svg x-show="!sidebarCollapsed" :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 text-[#9CA3AF] transition-transform shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open && !sidebarCollapsed" class="sidebar-tree mt-1 space-y-0.5">
                                @foreach($websiteChildren as $child)
                                    @php $active = $isNavMatch($child); @endphp
                                    <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                       class="sidebar-link py-1.5 text-[12.5px] {{ $active ? 'sidebar-link-active' : '' }}">
                                        <span class="truncate">{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- OTHER GROUP -->
            @if(count($otherLinks))
                <div class="pt-1 border-t border-[#F1F3F5]">
                    <p x-show="!sidebarCollapsed" class="mb-2 mt-2 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-[#9CA3AF]">Other</p>
                    <div class="space-y-0.5">
                        @foreach($otherLinks as $item)
                            @php $active = $isNavMatch($item); @endphp
                            <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                               class="sidebar-link {{ $active ? 'sidebar-link-active' : '' }}">
                                <svg class="h-[18px] w-[18px] shrink-0 text-[#667085]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                                <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </nav>

        <!-- Sidebar Scroll Position Restore (No Jump, No Bottom Clipping) -->
        <script>
            (function () {
                const nav = document.getElementById('admin-sidebar-nav');
                if (!nav) return;

                let ready = false;
                const key = 'cd_sidebar_scroll';

                function restore() {
                    const saved = sessionStorage.getItem(key);
                    if (saved !== null) {
                        nav.scrollTop = parseInt(saved, 10) || 0;
                    }
                    const active = nav.querySelector('.sidebar-link-active');
                    if (active) {
                        const navRect = nav.getBoundingClientRect();
                        const itemRect = active.getBoundingClientRect();
                        if (itemRect.bottom > navRect.bottom - 12) {
                            nav.scrollTop += (itemRect.bottom - navRect.bottom) + 20;
                        } else if (itemRect.top < navRect.top + 12) {
                            nav.scrollTop -= (navRect.top - itemRect.top) + 20;
                        }
                    }
                }

                restore();
                document.addEventListener('DOMContentLoaded', () => {
                    requestAnimationFrame(() => {
                        restore();
                        setTimeout(() => { restore(); ready = true; }, 80);
                    });
                });

                const save = () => {
                    if (ready) sessionStorage.setItem(key, String(nav.scrollTop));
                };
                nav.addEventListener('scroll', save, { passive: true });
                nav.addEventListener('click', (e) => {
                    if (e.target.closest('a')) {
                        sessionStorage.setItem(key, String(nav.scrollTop));
                    }
                });
                window.addEventListener('beforeunload', () => {
                    if (ready) sessionStorage.setItem(key, String(nav.scrollTop));
                });
            })();
        </script>

        <!-- Bottom-Pinned User Profile Switcher (Fleetly Style) -->
        <div class="border-t border-[#E5E7EB] p-3 shrink-0 relative" x-data="{ userMenu: false }">
            <button type="button" @click="userMenu = !userMenu" class="flex w-full items-center gap-2.5 rounded-[10px] p-1.5 text-left hover:bg-[#F1F3F5] transition">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#181D23] text-[12px] font-semibold text-white">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                    <p class="text-[13px] font-semibold text-[#181D23] truncate leading-tight">{{ $user->name }}</p>
                    <p class="text-[11px] text-[#667085] truncate leading-tight mt-0.5">{{ $user->email }}</p>
                </div>
                <svg x-show="!sidebarCollapsed" class="h-4 w-4 text-[#9CA3AF] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
            </button>
            <div x-show="userMenu" x-cloak @click.outside="userMenu = false"
                 class="absolute bottom-full left-3 right-3 mb-2 rounded-[10px] border border-[#E5E7EB] bg-white py-1.5 shadow-lg z-50 min-w-[200px]">
                <div class="px-3.5 py-1.5 border-b border-[#F1F3F5]">
                    <p class="text-[11px] font-medium text-[#667085]">{{ $user->role?->name ?? 'User' }} • {{ $user->branch?->name ?? 'All Branches' }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3.5 py-2 text-[13px] text-[#343D48] hover:bg-[#F1F3F5]">
                    Profile &amp; Password
                </a>
                <a href="{{ route('home') }}" target="_blank" class="flex items-center justify-between px-3.5 py-2 text-[13px] text-[#343D48] hover:bg-[#F1F3F5]">
                    <span>Public Website</span>
                    <svg class="h-3.5 w-3.5 text-[#9CA3AF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="border-t border-[#F1F3F5] mt-1 pt-1">
                    @csrf
                    <button type="submit" class="block w-full px-3.5 py-2 text-left text-[13px] font-medium text-[#DC2626] hover:bg-[#FEF2F2]">Sign Out</button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Scrollable Viewport -->
    <div class="flex flex-1 flex-col min-w-0 lg:h-screen lg:overflow-y-auto">
        <!-- Crisp White 64px Top Navigation Bar (Fleetly Layout) -->
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-[#E5E7EB] bg-white px-4 sm:px-6 no-print shrink-0">
            <!-- Left: Mobile trigger + Page Title -->
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true" class="rounded-lg p-2 text-[#475467] hover:bg-[#F1F3F5] lg:hidden" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <h2 class="text-[18px] font-semibold tracking-tight text-[#181D23] truncate leading-tight">@yield('header', 'Dashboard')</h2>
                </div>
            </div>

            <!-- Center: Global Search with ⌘K shortcut -->
            <div class="relative hidden md:block w-full max-w-md" x-data="{
                q: '', open: false, loading: false,
                results: { vehicles: [], customers: [], bookings: [] },
                timer: null,
                search() {
                    clearTimeout(this.timer);
                    if (this.q.trim().length < 2) { this.open = false; return; }
                    this.timer = setTimeout(async () => {
                        this.loading = true; this.open = true;
                        try {
                            const res = await fetch('{{ route('admin.global-search') }}?q=' + encodeURIComponent(this.q.trim()));
                            if (res.ok) this.results = await res.json();
                        } catch(e) {}
                        this.loading = false;
                    }, 200);
                },
                get hasAny() { return this.results.vehicles.length || this.results.customers.length || this.results.bookings.length; }
            }" @keydown.window.ctrl.k.prevent="$refs.globalSearch.focus()" @keydown.window.meta.k.prevent="$refs.globalSearch.focus()" @click.outside="open = false">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#9CA3AF]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                <input x-ref="globalSearch" type="search" x-model="q" @input="search()" @focus="if(q.trim().length>=2) open=true"
                       placeholder="Search vehicles, customers, or bookings..."
                       class="h-10 w-full rounded-[10px] border border-[#E5E7EB] bg-[#F9FAFB] pl-10 pr-12 text-[13px] text-[#181D23] placeholder:text-[#9CA3AF] focus:border-[#181D23] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#181D23]/10">
                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 rounded border border-[#E5E7EB] bg-white px-1.5 py-0.5 text-[10px] font-medium text-[#667085]">⌘K</span>
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1.5 rounded-[12px] border border-[#E5E7EB] bg-white shadow-lg overflow-hidden z-50 text-[13px]">
                    <div x-show="loading" class="px-4 py-3 text-[#667085]">Searching...</div>
                    <div x-show="!loading && !hasAny" class="px-4 py-3 text-[#667085]">No matching records found.</div>
                    <template x-if="!loading && results.bookings.length">
                        <div class="border-b border-[#E5E7EB]">
                            <p class="bg-[#F9FAFB] px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Bookings</p>
                            <template x-for="item in results.bookings" :key="item.url">
                                <a :href="item.url" class="flex items-center justify-between px-3 py-2 hover:bg-[#F1F3F5]">
                                    <span class="font-medium text-[#181D23]" x-text="item.label"></span>
                                    <span class="text-[11px] text-[#667085]" x-text="item.meta"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="!loading && results.vehicles.length">
                        <div class="border-b border-[#E5E7EB]">
                            <p class="bg-[#F9FAFB] px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Vehicles</p>
                            <template x-for="item in results.vehicles" :key="item.url">
                                <a :href="item.url" class="flex items-center justify-between px-3 py-2 hover:bg-[#F1F3F5]">
                                    <span class="font-medium text-[#181D23]" x-text="item.label"></span>
                                    <span class="text-[11px] text-[#667085]" x-text="item.meta"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="!loading && results.customers.length">
                        <div>
                            <p class="bg-[#F9FAFB] px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#667085]">Customers</p>
                            <template x-for="item in results.customers" :key="item.url">
                                <a :href="item.url" class="flex items-center justify-between px-3 py-2 hover:bg-[#F1F3F5]">
                                    <span class="font-medium text-[#181D23]" x-text="item.label"></span>
                                    <span class="text-[11px] text-[#667085]" x-text="item.meta"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Right Controls: Period/New Booking + Support + Notifications -->
            <div class="flex items-center gap-2 shrink-0">
                @if(request()->routeIs('admin.dashboard'))
                    <div class="relative" x-data="{ open: false }">
                        @php
                            $periodLabels = ['today' => 'Today', 'month' => 'This Month', 'year' => 'This Year', 'all' => 'All Time', 'custom' => 'Custom Range'];
                            $activePeriod = request('period', 'month');
                        @endphp
                        <button type="button" @click="open = !open" class="btn-primary h-9 px-3.5 text-[12.5px]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>{{ $periodLabels[$activePeriod] ?? 'This Month' }}</span>
                            <svg class="h-3.5 w-3.5 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-1.5 w-44 rounded-[10px] border border-[#E5E7EB] bg-white py-1 shadow-lg z-50 text-[13px]">
                            @foreach(['today' => 'Today', 'month' => 'This Month', 'year' => 'This Year', 'all' => 'All Time'] as $pKey => $pLbl)
                                <a href="{{ route('admin.dashboard', array_merge(request()->except(['from_date', 'to_date', 'period']), ['period' => $pKey])) }}"
                                   class="flex items-center justify-between px-3.5 py-2 hover:bg-[#F1F3F5] {{ $activePeriod === $pKey ? 'font-semibold text-[#181D23] bg-[#F9FAFB]' : 'text-[#475467]' }}">
                                    <span>{{ $pLbl }}</span>
                                    @if($activePeriod === $pKey)<span class="h-1.5 w-1.5 rounded-full bg-[#181D23]"></span>@endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @elseif($user->hasPermission('bookings.create'))
                    <a href="{{ route('admin.bookings.create') }}" class="btn-primary hidden sm:inline-flex h-9">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        New Booking
                    </a>
                @endif

                @if($user->hasPermission('support.manage'))
                    <a href="{{ route('admin.support.index') }}" class="rounded-lg border border-[#E5E7EB] bg-white p-2 text-[#475467] hover:bg-[#F1F3F5] hover:text-[#181D23]" title="Support & Reviews" aria-label="Support">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </a>
                @endif

                <!-- Notifications -->
                @php
                    $unreadCount = $user->unreadNotifications()->count();
                    $recentNotifications = $user->notifications()->latest()->limit(6)->get();
                @endphp
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="relative rounded-lg border border-[#E5E7EB] bg-white p-2 text-[#475467] hover:bg-[#F1F3F5] hover:text-[#181D23]" aria-label="Notifications">
                        <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if($unreadCount > 0)
                            <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#DC2626] px-1 text-[10px] font-semibold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-80 max-w-[90vw] rounded-[12px] border border-[#E5E7EB] bg-white shadow-lg z-50 overflow-hidden">
                        <div class="flex items-center justify-between border-b border-[#E5E7EB] px-4 py-2.5">
                            <span class="text-[13px] font-semibold text-[#181D23]">Notifications</span>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button class="text-[12px] font-medium text-[#2563EB] hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-[#E5E7EB]">
                            @forelse($recentNotifications as $n)
                                <a href="{{ $n->data['url'] ?? route('notifications.index') }}" class="block px-4 py-2.5 hover:bg-[#F1F3F5] {{ $n->read_at ? 'opacity-65' : 'bg-[#F9FAFB]' }}">
                                    <p class="text-[12px] font-semibold text-[#181D23]">{{ $n->data['title'] ?? 'Alert' }}</p>
                                    <p class="mt-0.5 text-[12px] text-[#475467] line-clamp-2">{{ $n->data['message'] ?? '' }}</p>
                                    <p class="mt-1 text-[11px] text-[#667085]">{{ $n->created_at->diffForHumans() }}</p>
                                </a>
                            @empty
                                <p class="px-4 py-6 text-center text-[12px] text-[#667085]">No notifications.</p>
                            @endforelse
                        </div>
                        <a href="{{ route('notifications.index') }}" class="block border-t border-[#E5E7EB] bg-[#F9FAFB] px-4 py-2 text-center text-[12px] font-medium text-[#181D23] hover:bg-[#F1F3F5]">View all</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 min-w-0">
            @hasSection('breadcrumb')
                @unless(request()->routeIs('admin.dashboard'))
                    <p class="mb-4 -mt-1 text-[12px] text-[#667085]">@yield('breadcrumb')</p>
                @endunless
            @endif
            <x-alert />
            @yield('content')
        </main>

        <footer class="border-t border-[#E5E7EB] bg-white px-6 py-3 text-[12px] text-[#667085] flex flex-wrap items-center justify-between gap-2 no-print">
            <span>&copy; {{ date('Y') }} {{ company_name() }} • {{ currency_code() }} • {{ config('app.timezone') }}</span>
            <span>Enterprise Fleet &amp; Rental Management</span>
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
