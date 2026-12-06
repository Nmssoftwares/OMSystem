<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard') ? '' : 'collapsed' }}" href="{{ (int) auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN ? route('superadmin.dashboard', ['tab' => 'home']) : route('um.dashboard', ['tab' => 'home']) }}">
                <i class="bi bi-house-door-fill"></i>
                <span>Home</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('superadmin.dashboard') && request()->query('tab') !== 'home' ? '' : 'collapsed' }}" href="{{ route('superadmin.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('superadmin.admins.*') ? '' : 'collapsed' }}" href="{{ route('superadmin.admins.index') }}">
                <i class="bi bi-person-gear"></i>
                <span>Admins</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('superadmin.companies.*') ? '' : 'collapsed' }}" href="{{ route('superadmin.companies.index') }}">
                <i class="bi bi-buildings"></i>
                <span>Companies</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('superadmin.modules*') ? '' : 'collapsed' }}" href="{{ route('superadmin.modules') }}">
                <i class="bi bi-grid-fill"></i>
                <span>Modules</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('superadmin.profile*') ? '' : 'collapsed' }}" href="{{ route('superadmin.profile') }}">
                <i class="bi bi-person-circle"></i>
                <span>Profile</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>
