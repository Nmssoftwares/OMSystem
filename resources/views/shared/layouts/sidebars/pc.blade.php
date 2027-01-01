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
            'route' => route('pc.dashboard'),
            'active' => request()->routeIs('pc.dashboard'),
        ],
        [
            'label' => 'Transaction Types',
            'icon' => 'bi-tags',
            'route' => route('pc.transaction_types.index'),
            'active' => request()->routeIs('pc.transaction_types.*'),
        ],
        [
            'label' => 'Petty Cash',
            'icon' => 'bi-wallet2',
            'route' => route('pc.transactions.index'),
            'active' => request()->routeIs(
                'pc.transactions.index',
                'pc.transactions.create',
                'pc.transactions.edit',
                'pc.transactions.destroy',
                'pc.transactions.export.pdf'
            ),
        ],
        [
            'label' => 'Settled History',
            'icon' => 'bi-clock-history',
            'route' => route('pc.transactions.history'),
            'active' => request()->routeIs('pc.transactions.history*'),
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