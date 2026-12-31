@php
    $role = (int) auth()->user()->role;

    $homeRoute = match ($role) {
        \App\Models\User::ROLE_SUPER_ADMIN => route('superadmin.dashboard', ['tab' => 'home']),
        \App\Models\User::ROLE_COMPANY_ADMIN => route('admin.home'),
        default => route('vh.dashboard', ['tab' => 'home']),
    };

    $homeActive = request()->routeIs('admin.home')
        || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'vh.dashboard'));

    $navItems = [
        [
            'label' => 'Home',
            'icon' => 'bi-house-door-fill',
            'route' => $homeRoute,
            'active' => $homeActive,
        ],
        [
            'label' => 'Overview',
            'icon' => 'bi-grid-fill',
            'route' => route('vh.dashboard'),
            'active' => request()->routeIs('vh.dashboard') && request()->query('tab') !== 'home',
        ],
        [
            'label' => 'Vehicles',
            'icon' => 'bi-truck',
            'route' => route('vh.vehicles.index'),
            'active' => request()->routeIs('vh.vehicles.*'),
        ],
        [
            'label' => 'Running & Fuel Logs',
            'icon' => 'bi-speedometer2',
            'route' => route('vh.logs.index'),
            'active' => request()->routeIs('vh.logs.*'),
        ],
        [
            'label' => 'Expenses & Service',
            'icon' => 'bi-wrench-adjustable',
            'route' => route('vh.expenses.index'),
            'active' => request()->routeIs('vh.expenses.*'),
        ],
        [
            'label' => 'Site Assignments',
            'icon' => 'bi-geo-alt-fill',
            'route' => route('vh.assignments.index'),
            'active' => request()->routeIs('vh.assignments.*'),
        ],
    ];
@endphp

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        @foreach($navItems as $item)
            <li class="nav-item">
                <a class="nav-link {{ $item['active'] ? '' : 'collapsed' }}" href="{{ $item['route'] }}">
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @include('shared.theme_toggle')
</aside>