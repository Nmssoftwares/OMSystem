<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1 py-2" id="sidebar-nav">
        @foreach([
            'dashboard' => ['Dashboard', 'speedometer2'],
            'attendance' => ['Attendance', 'calendar-check'],
            'pettycash' => ['Petty Cash', 'wallet2'],
            'bank' => ['Bank Account', 'bank'],
            'profile' => ['Profile', 'person-circle'],
        ] as $key => [$label, $icon])
            <li class="nav-item">
                <a @if(request()->routeIs('user.'.$key)) aria-current="page" @endif class="nav-link {{ request()->routeIs('user.'.$key) ? '' : 'collapsed' }}" href="{{ route('user.'.$key) }}">
                    <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @include('shared.theme_toggle')
</aside>
