<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.home') || (request()->query('tab') === 'home' && request()->routeIs('superadmin.dashboard', 'um.dashboard')) ? '' : 'collapsed' }}" href="{{ (int) auth()->user()->role === \App\Models\User::ROLE_SUPER_ADMIN ? route('superadmin.dashboard', ['tab' => 'home']) : ((int) auth()->user()->role === \App\Models\User::ROLE_COMPANY_ADMIN ? route('admin.home') : route('um.dashboard', ['tab' => 'home'])) }}">
                <i class="bi bi-house-door-fill"></i>
                <span>Home</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.dashboard') ? '' : 'collapsed' }}" href="{{ route('ba.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Overview</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.banks.*') ? '' : 'collapsed' }}" href="{{ route('ba.banks.index') }}">
                <i class="bi bi-bank2"></i>
                <span>Bank List</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.user-accounts.*') ? '' : 'collapsed' }}" href="{{ route('ba.user-accounts.index') }}">
                <i class="bi bi-wallet2"></i>
                <span>User Bank & UPI</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.company-accounts.*') ? '' : 'collapsed' }}" href="{{ route('ba.company-accounts.index') }}">
                <i class="bi bi-bank"></i>
                <span>Company Bank Accounts</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.transactions.*') ? '' : 'collapsed' }}" href="{{ route('ba.transactions.index') }}">
                <i class="bi bi-arrow-left-right"></i>
                <span>Bank Ledger</span>
            </a>
        </li>
    </ul>
    @include('shared.theme_toggle')
</aside>