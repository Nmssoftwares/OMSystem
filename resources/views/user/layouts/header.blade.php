@php
    $fullName = trim($worker->first_name.' '.$worker->last_name) ?: (trim($worker->name ?? '') ?: $worker->email);
    $parts = preg_split('/\s+/u', $fullName);
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));

    $hasProfileImage = $worker->profile_image && is_file(public_path($worker->profile_image));

    $pageIcon = match (request()->route()->getName()) {
        'user.attendance' => 'calendar-check',
        'user.pettycash' => 'wallet2',
        'user.bank' => 'bank',
        'user.assets' => 'box-seam',
        'user.vehicles' => 'truck',
        'user.profile' => 'person-circle',
        default => 'speedometer2',
    };
@endphp
<header id="header" class="header fixed-top d-flex align-items-center px-3 px-md-4">
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <a href="{{ route('user.dashboard') }}" class="logo d-flex align-items-center text-decoration-none overflow-hidden" style="height: 54px;">
            <img src="{{ asset('assets/img/logo-header.png') }}" alt="OMSystem" style="height: 52px; width: auto; object-fit: contain; transform: scale(1.45); transform-origin: left center;">
        </a>
        <button type="button" class="btn toggle-sidebar-btn fs-5 p-0" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>
        <div class="header-page-title d-none d-sm-flex align-items-center gap-2 text-white fw-semibold">
            <i class="bi bi-{{ $pageIcon }}"></i><span>@yield('title')</span>
        </div>
    </div>
    <nav class="header-nav ms-auto dropdown" aria-label="Account">
        <button type="button" class="nav-link nav-profile d-flex align-items-center gap-2 text-white text-decoration-none"
                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu for {{ $fullName }}">
            @if($hasProfileImage)
                <span class="profile-initial rounded-circle overflow-hidden d-inline-flex align-items-center justify-content-center p-0">
                    <img src="{{ asset($worker->profile_image) }}"
                         alt="{{ $fullName }}"
                         class="w-100 h-100"
                         style="object-fit: cover;">
                </span>
            @else
                <span class="profile-initial rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold">{{ $initials }}</span>
            @endif
            <span class="d-none d-md-block header-user-name fw-semibold text-truncate">{{ $fullName }}</span>
            <i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-lg mt-2">
            <li class="dropdown-header text-wrap text-break rounded-3 mb-1">
                <b class="d-block">{{ $fullName }}</b>
                @if($worker->email !== $fullName)
                    <small>{{ $worker->email }}</small>
                @endif
            </li>
            <li><a class="dropdown-item py-2" href="{{ route('user.profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
            <li><hr class="dropdown-divider my-1"></li>
            <li><a class="dropdown-item py-2 text-danger" href="{{ route('logout') }}"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </nav>
</header>