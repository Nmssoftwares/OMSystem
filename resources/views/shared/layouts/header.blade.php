@php
    $user = auth()->user();
    $firstName = $user->first_name ?? $user->name ?? 'User';
    $lastName = $user->last_name ?? '';
    $isSuperAdmin = ($user->role == 1);

    $routeName = request()->route()?->getName() ?? '';
    $modulePrefix = explode('.', $routeName)[0] ?? '';

    $moduleMeta = [
        'am' => ['Asset Management', 'bi-tools'],
        'at' => ['Attendance Management', 'bi-calendar-check'],
        'ba' => ['Bank Accounts', 'bi-bank'],
        'cb' => ['Cash Book', 'bi-journal-text'],
        'cs' => ['Construction Site', 'bi-building'],
        'pc' => ['Petty Cash', 'bi-wallet2'],
        'pr' => ['Payroll Management', 'bi-cash-stack'],
        'ps' => ['Project Site', 'bi-kanban'],
        'um' => ['User Management', 'bi-people'],
        'vh' => ['Vehicle Management', 'bi-truck'],
    ];

    [$defaultTitle, $defaultIcon] = $moduleMeta[$modulePrefix] ?? (
        $isSuperAdmin ? ['Super Admin', 'bi-person-fill-gear'] : ['Admin', 'bi-person-fill-gear']
    );

    $headerTitle = $headerTitle ?? $defaultTitle;
    $headerIcon = $headerIcon ?? $defaultIcon;
    $homeRoute = $homeRoute ?? ($isSuperAdmin ? route('superadmin.dashboard') : route('admin.home'));
    $profileRoute = $profileRoute ?? ($isSuperAdmin ? route('superadmin.profile') : route('admin.profile'));
@endphp

<header id="header" class="header fixed-top d-flex align-items-center justify-content-between px-3 px-md-4" style="background: linear-gradient(90deg, #1d3557 0%, #2b4c7e 100%) !important; height: 60px; z-index: 997;">
    <!-- Left: Logo & Sidebar Toggle Button -->
    <div class="d-flex align-items-center gap-3">
        <a href="{{ $homeRoute }}" class="logo d-flex align-items-center text-decoration-none overflow-hidden" style="height: 54px;">
            <img src="{{ asset('assets/img/logo-header.png') }}" alt="OMSystem" style="height: 52px; width: auto; object-fit: contain; transform: scale(1.45); transform-origin: left center;">
        </a>

        <!-- Toggle Sidebar Button -->
        <button type="button" class="btn btn-link text-white p-0 border-0 toggle-sidebar-btn shadow-none d-flex align-items-center justify-content-center" style="font-size: 20px; width: 36px; height: 36px; border-radius: 8px; transition: background 0.2s;" title="Menu" onmouseover="this.style.background='rgba(255,255,255,0.12)'" onmouseout="this.style.background='transparent'">
            <i class="bi bi-list"></i>
        </button>
    </div>

    <div class="header-page-title d-none d-lg-flex align-items-center gap-2 text-white fw-semibold" style="font-size: 14px; letter-spacing: 0.4px;">
        <i class="bi {{ $headerIcon }}"></i>
        <span>{{ $headerTitle }}</span>
    </div>

    <!-- Right: Navigation (Language Switcher & Profile Dropdown) -->
    <nav class="header-nav ms-auto">
        <ul class="d-flex align-items-center mb-0 gap-2">
            <!-- Language Switcher Dropdown -->
            <li class="nav-item dropdown">
                <a class="nav-link nav-icon d-flex align-items-center justify-content-center text-white rounded-circle" href="#" data-bs-toggle="dropdown" title="Change Language" style="width: 38px; height: 38px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.12)'" onmouseout="this.style.background='transparent'">
                    <i class="bi bi-translate fs-5"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" style="background-color: #ffffff !important; border-radius: 12px; min-width: 165px; padding: 6px; z-index: 999999 !important;">
                    <li class="py-1">
                        <a href="{{ route('language.change', 'en') }}" class="dropdown-item d-flex align-items-center px-3 rounded text-dark">
                            <span class="badge bg-light text-dark border me-2" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 11px;">EN</span>
                            <span class="small fw-semibold">English</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1 border-light"></li>
                    <li class="py-1">
                        <a href="{{ route('language.change', 'hi') }}" class="dropdown-item d-flex align-items-center px-3 rounded text-dark">
                            <span class="badge bg-light text-dark border me-2" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 11px;">HI</span>
                            <span class="small fw-semibold">हिन्दी</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1 border-light"></li>
                    <li class="py-1">
                        <a href="{{ route('language.change', 'gu') }}" class="dropdown-item d-flex align-items-center px-3 rounded text-dark">
                            <span class="badge bg-light text-dark border me-2" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 11px;">GU</span>
                            <span class="small fw-semibold">ગુજરાતી</span>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- Profile Nav Item -->
            <li class="nav-item dropdown ps-1">
                <a class="nav-link nav-profile d-flex align-items-center pe-0 gap-2 text-white" href="#" data-bs-toggle="dropdown" style="padding: 4px 8px; border-radius: 30px; transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.12)'" onmouseout="this.style.background='transparent'">
                    <span id="headerAvatarWrap">
                        @if(!empty($user->profile_image) && file_exists(public_path($user->profile_image)))
                            <img src="{{ asset($user->profile_image) }}" alt="Profile" class="rounded-circle header-profile-img shadow-2xs" style="width:36px; height:36px; object-fit:cover; border: 2px solid rgba(255,255,255,0.7);">
                        @else
                            <div class="profile-initial rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold shadow-2xs" style="width:36px; height:36px; font-size:13px; border: 2px solid rgba(255,255,255,0.7);">
                                {{ strtoupper(substr($firstName, 0, 1)) }}{{ !empty($lastName) ? strtoupper(substr($lastName, 0, 1)) : '' }}
                            </div>
                        @endif
                    </span>
                    <span class="d-none d-md-block dropdown-toggle ps-1 header-user-name fw-semibold text-white" style="font-size: 13.5px;">{{ $firstName }} {{ $lastName }}</span>
                </a>

                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" style="background-color: #ffffff !important; border-radius: 14px; min-width: 210px; padding: 8px; z-index: 999999 !important;">
                    <li class="dropdown-header text-start px-3 bg-light rounded-3 mb-1">
                        <h6 class="mb-0 text-dark fw-bold" style="font-size: 14px;">{{ $firstName }} {{ $lastName }}</h6>
                        <span class="text-muted" style="font-size: 12px; word-break: break-all;">{{ $user->email }}</span>
                    </li>
                    <li><hr class="dropdown-divider my-1 border-light"></li>
                    <li class="py-1">
                        <a class="dropdown-item d-flex align-items-center px-3 rounded text-dark fw-medium" href="{{ $profileRoute }}" style="font-size: 13.5px;">
                            <i class="bi bi-person me-2 text-primary fs-5"></i>
                            <span>My Profile</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1 border-light"></li>
                    <li class="py-1">
                        <a class="dropdown-item d-flex align-items-center px-3 rounded text-danger fw-medium" href="{{ route('logout') }}" style="font-size: 13.5px;">
                            <i class="bi bi-box-arrow-right me-2 fs-5"></i>
                            <span>Sign Out</span>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</header>