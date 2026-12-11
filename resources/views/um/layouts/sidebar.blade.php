@php
$isAdminContext = request()->routeIs('um.admins*')
|| (request()->routeIs('um.users.*') && (int) request()->input('role', $role ?? 3) === 2);

$isUserContext = request()->routeIs('um.users.*') && ! $isAdminContext;
@endphp

<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.home') || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard')) ? '' : 'collapsed' }}" href="{{ (int) auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN ? route('superadmin.dashboard', ['tab' => 'home']) : ((int) auth()->user()->role === \App\Models\User::ROLE_COMPANY_ADMIN ? route('admin.home') : route('um.dashboard', ['tab' => 'home'])) }}">
                <i class="bi bi-house-door-fill"></i>
                <span>Home</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('um.dashboard') && request()->query('tab') !== 'home' ? '' : 'collapsed' }}" href="{{ route('um.dashboard') }}">
                <i class="bi bi-grid-fill"></i>
                <span>Overview</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ $isAdminContext ? '' : 'collapsed' }}" href="{{ route('um.admins.index') }}">
                <i class="bi bi-person-badge-fill"></i>
                <span>Admins</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ $isUserContext ? '' : 'collapsed' }}" href="{{ route('um.users.index') }}">
                <i class="bi bi-people-fill"></i>
                <span>Users</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('um.user-documents.*') ? '' : 'collapsed' }}" href="{{ route('um.user-documents.index') }}">
                <i class="bi bi-file-earmark-text-fill"></i>
                <span>Documents</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>