<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('am.dashboard') ? '' : 'collapsed' }}" href="{{ route('am.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('am.vendors.*') ? '' : 'collapsed' }}" href="{{ route('am.vendors.index') }}">
                <i class="bi bi-building-gear"></i>
                <span>Vendors</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('am.assets.*') ? '' : 'collapsed' }}" href="{{ route('am.assets.index') }}">
                <i class="bi bi-tools"></i>
                <span>Assets &amp; Machines</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('am.assignments.*') ? '' : 'collapsed' }}" href="{{ route('am.assignments.index') }}">
                <i class="bi bi-person-gear"></i>
                <span>Asset Assignments</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('am.logs.*') ? '' : 'collapsed' }}" href="{{ route('am.logs.index') }}">
                <i class="bi bi-clock-history"></i>
                <span>Asset Audit Logs</span>
            </a>
        </li>
    </ul>
</aside>