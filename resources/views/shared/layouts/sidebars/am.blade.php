@php
    $role = (int) auth()->user()->role;

    $homeRoute = match ($role) {
        \App\Models\User::ROLE_SUPER_ADMIN => route('superadmin.dashboard', ['tab' => 'home']),
        \App\Models\User::ROLE_COMPANY_ADMIN => route('admin.home'),
        default => route('um.dashboard', ['tab' => 'home']),
    };

    $homeActive = request()->routeIs('admin.home')
        || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard'));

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
            'route' => route('am.dashboard'),
            'active' => request()->routeIs('am.dashboard'),
        ],
        [
            'label' => 'Assets & Machines',
            'icon' => 'bi-tools',
            'route' => route('am.assets.index'),
            'active' => request()->routeIs('am.assets.*'),
        ],
        [
            'label' => 'Asset Assignments',
            'icon' => 'bi-person-gear',
            'route' => route('am.assignments.index'),
            'active' => request()->routeIs('am.assignments.*'),
        ],
        [
            'label' => 'Asset Audit Logs',
            'icon' => 'bi-clock-history',
            'route' => route('am.logs.index'),
            'active' => request()->routeIs('am.logs.*'),
        ],
        [
            'label' => 'Vendors',
            'icon' => 'bi-building-gear',
            'route' => route('am.vendors.index'),
            'active' => request()->routeIs('am.vendors.*'),
        ],
    ];
@endphp

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        @foreach($navItems as $item)
            <li class="nav-item">
                <a class="nav-link {{ $item['active'] ? '' : 'collapsed' }}" href="{{ $item['route'] }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @include('shared.theme_toggle')
</aside>