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
            'route' => route('at.dashboard'),
            'active' => request()->routeIs('at.dashboard'),
        ],
        [
            'label' => 'Take Attendance',
            'icon' => 'bi-plus-circle-fill',
            'route' => route('at.attendance.create'),
            'active' => request()->routeIs('at.attendance.create'),
        ],
        [
            'label' => 'Daily List',
            'icon' => 'bi-list-check',
            'route' => route('at.attendance.index'),
            'active' => request()->routeIs('at.attendance.index', 'at.attendance.edit'),
        ],
        [
            'label' => 'Monthly Sheet',
            'icon' => 'bi-calendar3',
            'route' => route('at.report.monthly'),
            'active' => request()->routeIs('at.report.*'),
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