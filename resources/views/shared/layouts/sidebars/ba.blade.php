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
            'icon' => 'bi-speedometer2',
            'route' => route('ba.dashboard'),
            'active' => request()->routeIs('ba.dashboard'),
        ],
        [
            'label' => 'Bank List',
            'icon' => 'bi-bank2',
            'route' => route('ba.banks.index'),
            'active' => request()->routeIs('ba.banks.*'),
        ],
        [
            'label' => 'User Bank & UPI',
            'icon' => 'bi-wallet2',
            'route' => route('ba.user-accounts.index'),
            'active' => request()->routeIs('ba.user-accounts.*'),
        ],
        [
            'label' => 'Company Bank Accounts',
            'icon' => 'bi-bank',
            'route' => route('ba.company-accounts.index'),
            'active' => request()->routeIs('ba.company-accounts.*'),
        ],
        [
            'label' => 'Bank Ledger',
            'icon' => 'bi-arrow-left-right',
            'route' => route('ba.transactions.index'),
            'active' => request()->routeIs('ba.transactions.*'),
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