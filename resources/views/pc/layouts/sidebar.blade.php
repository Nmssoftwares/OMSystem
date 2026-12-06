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
            <a class="nav-link {{ request()->routeIs('pc.dashboard') ? '' : 'collapsed' }}" href="{{ route('pc.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('pc.transaction_types.*') ? '' : 'collapsed' }}" href="{{ route('pc.transaction_types.index') }}">
                <i class="bi bi-tags"></i>
                <span>Transaction Types</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('pc.transactions.*') ? '' : 'collapsed' }}" href="{{ route('pc.transactions.index') }}">
                <i class="bi bi-wallet2"></i>
                <span>Petty Cash / Kharcha</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>
@endif
