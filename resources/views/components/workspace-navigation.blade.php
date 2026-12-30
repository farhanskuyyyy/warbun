<a class="brand workspace-brand" href="{{ auth()->user()->can('dashboard.view') ? route('dashboard') : route('landing') }}">warbun<span>{{ __('Store workspace') }}</span></a>

@php
    $quickLinks = [
        ['dashboard', 'Dashboard', 'dashboard.view', 'gauge-high'],
        ['pos.index', 'POS / Cashier', 'pos.access', 'cash-register'],
    ];

    $groups = [
        'operations' => ['Operations', 'clipboard-list', [
            ['pos.history', 'Sales History', 'sales.view', 'receipt'],
            ['orders.monitor', 'Order monitoring', 'orders.view', 'clipboard-list'],
            ['orders.index', 'Orders', 'orders.view', 'bag-shopping'],
            ['payments.index', 'Payments', 'payments.view', 'credit-card'],
            ['refunds.index', 'Returns / Refunds', 'payments.view', 'rotate-left'],
            ['shifts.index', 'Cashier Shifts', 'pos.access', 'clock'],
        ]],
        'catalog' => ['Catalog & stock', 'boxes-stacked', [
            ['products.index', 'Products', 'products.view', 'box'],
            ['shelves.index', 'Product placement', 'products.view', 'layer-group'],
            ['inventory.index', 'Inventory', 'inventory.view', 'boxes-stacked'],
            ['opnames.index', 'Stock Opname', 'inventory.opname', 'clipboard-check'],
        ]],
        'master-data' => ['Master data', 'layer-group', [
            ['categories.index', 'Categories', 'products.view', 'tags'],
            ['product-types.index', 'Product Types', 'products.view', 'shapes'],
            ['brands.index', 'Brands', 'products.view', 'tag'],
            ['units.index', 'Units', 'products.view', 'ruler'],
            ['suppliers.index', 'Suppliers', 'products.view', 'truck'],
        ]],
        'customers' => ['Customers & receivables', 'users', [
            ['customers.index', 'Customers', 'customers.view', 'users'],
            ['debt.index', 'Debt', 'debt.view', 'file-invoice-dollar'],
            ['debt.dashboard', 'Debt dashboard', 'debt.view', 'chart-column'],
        ]],
        'reports' => ['Reports', 'chart-column', [
            ['reports.index', 'Report overview', 'reports.view', 'chart-column'],
            ['reports.sales', 'Sales report', 'reports.sales', 'chart-column'],
            ['reports.inventory', 'Inventory report', 'reports.inventory', 'boxes-stacked'],
            ['reports.payments', 'Payments report', 'reports.payments', 'credit-card'],
            ['reports.staff', 'Staff report', 'reports.staff', 'users'],
            ['reports.debt', 'Debt report', 'reports.debt', 'file-invoice-dollar'],
        ]],
        'management' => ['Management', 'gear', [
            ['users.index', 'Users & Roles', 'users.view', 'user-shield'],
            ['settings.index', 'Settings', 'settings.view', 'gear'],
            ['audit.index', 'Audit Log', 'audit.view', 'clipboard-list'],
        ]],
    ];

    $activeRoutes = [
        'pos.index' => ['pos.index', 'pos.checkout'],
        'pos.history' => ['pos.history', 'pos.receipt'],
        'orders.monitor' => ['orders.monitor', 'orders.delivery-status'],
        'orders.index' => ['orders.index', 'orders.show', 'orders.update-status', 'orders.payment'],
        'debt.index' => ['debt.index', 'debt.create'],
        'debt.dashboard' => ['debt.dashboard'],
        'debt.collect' => ['debt.collect', 'debt.collect.customer'],
        'users.index' => ['users.*', 'roles.edit'],
    ];
    $isActive = fn (string $name) => request()->routeIs(...($activeRoutes[$name]
        ?? (str_starts_with($name, 'reports.') ? [$name] : [$name, explode('.', $name)[0].'.*'])));
    $canView = fn (array $link) => auth()->user()->can($link[2]);
    $visibleQuickLinks = array_filter($quickLinks, $canView);
@endphp

<nav class="workspace-navigation workspace-full-only" aria-label="{{ __('Main navigation') }}">
    @if($visibleQuickLinks)
        <div class="workspace-nav-quick">
            @foreach($visibleQuickLinks as [$destination, $label, , $icon])
                @php($active = $isActive($destination))
                <a @class(['nav-link', 'is-active' => $active]) href="{{ route($destination) }}" @if($active) aria-current="page" @endif>
                    <x-icon :name="$icon" />
                    <span>{{ __($label) }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @foreach($groups as $key => [$groupLabel, $groupIcon, $links])
        @php($visibleLinks = collect($links)->filter($canView))
        @continue($visibleLinks->isEmpty())
        @php($activeGroup = $visibleLinks->contains(fn (array $link) => $isActive($link[0])))
        <details @class(['workspace-nav-group', 'has-active-link' => $activeGroup]) data-nav-group="{{ $key }}" @if($activeGroup) open @endif>
            <summary>
                <x-icon :name="$groupIcon" />
                <span>{{ __($groupLabel) }}</span>
                <x-icon name="chevron-down" class="disclosure-icon" />
            </summary>
            <div class="workspace-nav-children">
                @foreach($visibleLinks as [$destination, $label, , $icon])
                    @php($active = $isActive($destination))
                    <a @class(['nav-link', 'is-active' => $active]) href="{{ route($destination) }}" @if($active) aria-current="page" @endif>
                        <x-icon :name="$icon" />
                        <span>{{ __($label) }}</span>
                    </a>
                @endforeach
            </div>
        </details>
    @endforeach
</nav>
@if($hasWorkspaceMode)
    <nav class="workspace-navigation workspace-simple-only workspace-easy-navigation" aria-label="{{ __('Main navigation') }}">
        @can('dashboard.view')
            <a @class(['nav-link', 'is-active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <x-icon name="gauge-high" />{{ __('Daily tasks') }}
            </a>
        @endcan
        @foreach($workspaceTasks as [$destination, $label, , $icon, , $parameters])
            @php($active = $isActive($destination))
            <a @class(['nav-link', 'is-active' => $active]) href="{{ route($destination, $parameters ?? []) }}" @if($active) aria-current="page" @endif>
                <x-icon :name="$icon" />{{ __($label) }}
            </a>
        @endforeach
    </nav>
@endif
<div class="sidebar-bottom"><span class="status-dot" aria-hidden="true"></span>{{ auth()->user()->name }}</div>
