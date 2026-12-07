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
            <a class="nav-link {{ request()->routeIs('at.dashboard') ? '' : 'collapsed' }}" href="{{ route('at.dashboard') }}">
                <i class="bi bi-grid-fill"></i>
                <span>Overview</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('at.attendance.create') ? '' : 'collapsed' }}" href="{{ route('at.attendance.create') }}">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Take Attendance</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('at.attendance.index', 'at.attendance.edit') ? '' : 'collapsed' }}" href="{{ route('at.attendance.index') }}">
                <i class="bi bi-list-check"></i>
                <span>Daily List</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('at.report.*') ? '' : 'collapsed' }}" href="{{ route('at.report.monthly') }}">
                <i class="bi bi-calendar3"></i>
                <span>Monthly Sheet</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>
@endif