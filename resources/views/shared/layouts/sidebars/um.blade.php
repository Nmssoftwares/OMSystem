@php
    $userRole = (int) auth()->user()->role;

    $homeRoute = match ($userRole) {
        \App\Models\User::ROLE_SUPER_ADMIN => route('superadmin.dashboard', ['tab' => 'home']),
        \App\Models\User::ROLE_COMPANY_ADMIN => route('admin.home'),
        default => route('um.dashboard', ['tab' => 'home']),
    };

    $homeActive = request()->routeIs('admin.home')
        || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard'));

    $isAdminContext = request()->routeIs('um.admins*')
        || (request()->routeIs('um.users.*') && (int) request()->input('role', $role ?? 3) === 2);

    $isUserContext = request()->routeIs('um.users.*') && ! $isAdminContext;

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
            'route' => route('um.dashboard'),
            'active' => request()->routeIs('um.dashboard') && request()->query('tab') !== 'home',
        ],
        [
            'label' => 'Admins',
            'icon' => 'bi-person-badge-fill',
            'route' => route('um.admins.index'),
            'active' => $isAdminContext,
        ],
        [
            'label' => 'Users',
            'icon' => 'bi-people-fill',
            'route' => route('um.users.index'),
            'active' => $isUserContext,
        ],
        [
            'label' => 'Documents',
            'icon' => 'bi-file-earmark-text-fill',
            'route' => route('um.user-documents.index'),
            'active' => request()->routeIs('um.user-documents.*'),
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