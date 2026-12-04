<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('at.dashboard') ? '' : 'collapsed' }}" href="{{ route('at.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('at.attendance.*') ? '' : 'collapsed' }}" href="{{ route('at.attendance.index') }}">
                <i class="bi bi-calendar-check"></i>
                <span>Daily Attendance</span>
            </a>
        </li>
    </ul>
</aside>