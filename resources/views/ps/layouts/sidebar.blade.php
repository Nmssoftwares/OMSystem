@if ((int) auth()->user()->role === \App\Models\User::ROLE_COMPANY_ADMIN)
@include('admin.layouts.sidebar')
@else
<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.home') || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard')) ? '' : 'collapsed' }}" href="{{ (int) auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN ? route('superadmin.dashboard', ['tab' => 'home']) : ((int) auth()->user()->role === \App\Models\User::ROLE_COMPANY_ADMIN ? route('admin.home') : route('um.dashboard', ['tab' => 'home'])) }}">
                <i class="bi bi-house-door-fill"></i>
                <span>Home</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ps.dashboard') ? '' : 'collapsed' }}" href="{{ route('ps.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ps.project-types.*') ? '' : 'collapsed' }}" href="{{ route('ps.project-types.index') }}">
                <i class="bi bi-tags-fill"></i>
                <span>Project Types</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ps.projects.*') ? '' : 'collapsed' }}" href="{{ route('ps.projects.index') }}">
                <i class="bi bi-buildings-fill"></i>
                <span>View Projects</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ps.project-payments.*') ? '' : 'collapsed' }}" href="{{ route('ps.project-payments.index') }}">
                <i class="bi bi-cash-coin"></i>
                <span>Project Payments</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>
@endif