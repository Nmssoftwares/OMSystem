@php
    $isSuperAdmin = auth()->user()->role == 1;

    $navItems = $navItems ?? ($isSuperAdmin ? [
        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'route' => route('superadmin.dashboard'),
            'active' => request()->routeIs('superadmin.dashboard') && request()->query('tab') !== 'home',
        ],
        [
            'label' => 'Companies',
            'icon' => 'bi-buildings',
            'route' => route('superadmin.companies.index'),
            'active' => request()->routeIs('superadmin.companies.*'),
        ],
        [
            'label' => 'Modules',
            'icon' => 'bi-grid-fill',
            'route' => route('superadmin.modules'),
            'active' => request()->routeIs('superadmin.modules*'),
        ],
        [
            'label' => 'Profile',
            'icon' => 'bi-person-circle',
            'route' => route('superadmin.profile'),
            'active' => request()->routeIs('superadmin.profile*'),
        ],
    ] : [
        [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer2',
            'route' => route('admin.dashboard'),
            'active' => request()->routeIs('admin.dashboard'),
        ],
        [
            'label' => 'Profile',
            'icon' => 'bi-person-circle',
            'route' => route('admin.profile'),
            'active' => request()->routeIs('admin.profile*'),
        ],
    ]);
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