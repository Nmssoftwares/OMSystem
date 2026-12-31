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
            'route' => route('pr.dashboard'),
            'active' => request()->routeIs('pr.dashboard'),
        ],
        [
            'label' => 'Monthly Payroll',
            'icon' => 'bi-cash-stack',
            'route' => route('pr.payroll.index'),
            'active' => request()->routeIs('pr.payroll.*'),
        ],
        [
            'label' => 'Wage Rates',
            'icon' => 'bi-currency-rupee',
            'route' => route('pr.rates.index'),
            'active' => request()->routeIs('pr.rates.*'),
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