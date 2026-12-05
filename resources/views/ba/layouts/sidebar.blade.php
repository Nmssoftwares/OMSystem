<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.dashboard') ? '' : 'collapsed' }}" href="{{ route('ba.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.user-banks.*') ? '' : 'collapsed' }}" href="{{ route('ba.user-banks.index') }}">
                <i class="bi bi-wallet2"></i>
                <span>User Bank & UPI</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('ba.accounts.*') ? '' : 'collapsed' }}" href="{{ route('ba.accounts.index') }}">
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
</aside>