<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.home') || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'vh.dashboard')) ? '' : 'collapsed' }}" href="{{ (int) auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN ? route('superadmin.dashboard', ['tab' => 'home']) : ((int) auth()->user()->role === \App\Models\User::ROLE_COMPANY_ADMIN ? route('admin.home') : route('vh.dashboard', ['tab' => 'home'])) }}">
                <i class="bi bi-house-door-fill" aria-hidden="true"></i>
                <span>Home</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('vh.dashboard') && request()->query('tab') !== 'home' ? '' : 'collapsed' }}" href="{{ route('vh.dashboard') }}">
                <i class="bi bi-grid-fill" aria-hidden="true"></i>
                <span>Overview</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('vh.vehicles.*') ? '' : 'collapsed' }}" href="{{ route('vh.vehicles.index') }}">
                <i class="bi bi-truck" aria-hidden="true"></i>
                <span>Vehicles</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('vh.logs.*') ? '' : 'collapsed' }}" href="{{ \Illuminate\Support\Facades\Route::has('vh.logs.index') ? route('vh.logs.index') : '#' }}">
                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                <span>Running &amp; Fuel Logs</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('vh.expenses.*') ? '' : 'collapsed' }}" href="{{ \Illuminate\Support\Facades\Route::has('vh.expenses.index') ? route('vh.expenses.index') : '#' }}">
                <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
                <span>Expenses &amp; Service</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('vh.assignments.*') ? '' : 'collapsed' }}" href="{{ \Illuminate\Support\Facades\Route::has('vh.assignments.index') ? route('vh.assignments.index') : '#' }}">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                <span>Site Assignments</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>