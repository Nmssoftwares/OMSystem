@php
    $user = auth()->user();

    $navItems = [
        'dashboard' => ['Dashboard', 'speedometer2'],
        'attendance' => ['Attendance', 'calendar-check'],
        'pettycash' => ['Petty Cash', 'wallet2'],
    ];

    if (\App\Models\BaUserAccount::where('company_id', $user->company_id)->where('user_id', $user->id)->exists()) {
        $navItems['bank'] = ['Bank Account', 'bank'];
    }

    if (\App\Models\AmAssetAssignment::where('company_id', $user->company_id)->where('user_id', $user->id)->exists()) {
        $navItems['assets'] = ['Assets', 'box-seam'];
    }

    if (\App\Models\VhAssignment::where('company_id', $user->company_id)->where('driver_id', $user->id)->exists()) {
        $navItems['vehicles'] = ['Vehicles', 'truck'];
    }

    $navItems['profile'] = ['Profile', 'person-circle'];
@endphp
<aside id="sidebar" class="sidebar">
    <ul class="sidebar-nav flex-grow-1 py-2" id="sidebar-nav">
        @foreach($navItems as $key => [$label, $icon])
            <li class="nav-item">
                <a @if(request()->routeIs('user.'.$key)) aria-current="page" @endif class="nav-link {{ request()->routeIs('user.'.$key) ? '' : 'collapsed' }}" href="{{ route('user.'.$key) }}">
                    <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @include('shared.theme_toggle')
</aside>