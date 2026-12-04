<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('pr.dashboard') ? '' : 'collapsed' }}" href="{{ route('pr.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('pr.payroll.*') ? '' : 'collapsed' }}" href="{{ route('pr.payroll.index') }}">
                <i class="bi bi-cash-stack"></i>
                <span>Monthly Payroll</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('pr.rates.*') ? '' : 'collapsed' }}" href="{{ route('pr.rates.index') }}">
                <i class="bi bi-currency-rupee"></i>
                <span>Wage Rates</span>
            </a>
        </li>
    </ul>
</aside>