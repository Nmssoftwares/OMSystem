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

<style>
    .oms-header-dropdown {
        background-color: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.08) !important;
        border-radius: 14px;
        min-width: 220px;
        padding: 8px;
        z-index: 999999 !important;
    }

    .oms-header-dropdown.oms-lang-dropdown {
        min-width: 165px;
        padding: 6px;
        border-radius: 12px;
    }

    .oms-header-dropdown .dropdown-header {
        background-color: #f8fafc !important;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 6px;
        text-align: left;
    }

    .oms-header-dropdown .dropdown-header h6 {
        color: #0f172a !important;
    }

    .oms-header-dropdown .dropdown-header span {
        color: #64748b !important;
    }

    .oms-header-dropdown .dropdown-divider {
        margin: 6px 0;
        border-color: rgba(15, 23, 42, 0.08) !important;
    }

    .oms-lang-badge {
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        background-color: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        flex-shrink: 0;
    }

    /* Light Mode */
    .oms-header-dropdown .dropdown-item {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        text-align: left !important;
        color: #1e293b !important;
        background-color: transparent !important;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .oms-header-dropdown .dropdown-item span {
        display: inline-block !important;
        padding: 0 !important;
        gap: 0 !important;
        color: inherit !important;
        background-color: transparent !important;
    }

    .oms-header-dropdown .dropdown-item i,
    .oms-header-dropdown .dropdown-item i::before {
        color: #2563eb !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        visibility: visible !important;
        opacity: 1 !important;
        font-size: 16px !important;
        width: 18px !important;
        flex-shrink: 0;
    }

    .oms-header-dropdown .dropdown-item:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    .oms-header-dropdown .dropdown-item:hover i,
    .oms-header-dropdown .dropdown-item:hover i::before {
        color: #1d4ed8 !important;
    }

    /* Sign Out (Light Mode) */
    .oms-header-dropdown .dropdown-item.text-danger,
    .oms-header-dropdown .dropdown-item.text-danger span,
    .oms-header-dropdown .dropdown-item.text-danger i,
    .oms-header-dropdown .dropdown-item.text-danger i::before {
        color: #dc2626 !important;
        background-color: transparent !important;
    }

    .oms-header-dropdown .dropdown-item.text-danger:hover {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }

    .oms-header-dropdown .dropdown-item.text-danger:hover span,
    .oms-header-dropdown .dropdown-item.text-danger:hover i,
    .oms-header-dropdown .dropdown-item.text-danger:hover i::before {
        color: #ffffff !important;
        background-color: transparent !important;
    }

    /* Dark Mode */
    [data-theme="dark"] .oms-header-dropdown {
        background-color: #1e293b !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45) !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-header {
        background-color: #0f172a !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-header h6 {
        color: #f8fafc !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-header span {
        color: #cbd5e1 !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item span {
        color: #f1f5f9 !important;
        background-color: transparent !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item i.text-primary,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item i.text-primary::before {
        color: #60a5fa !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item:hover {
        background-color: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger span,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger i,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger i::before {
        color: #f87171 !important;
        background-color: transparent !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger:hover {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger:hover span,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger:hover i,
    [data-theme="dark"] .oms-header-dropdown .dropdown-item.text-danger:hover i::before {
        color: #ffffff !important;
        background-color: transparent !important;
    }

    [data-theme="dark"] .oms-header-dropdown .dropdown-divider {
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    [data-theme="dark"] .oms-lang-badge {
        background-color: rgba(255, 255, 255, 0.08);
        color: #e2e8f0;
        border-color: rgba(255, 255, 255, 0.14);
    }
</style>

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
                <ul class="dropdown-menu dropdown-menu-end shadow-lg mt-2 oms-header-dropdown oms-lang-dropdown">
                    <li>
                        <a href="{{ route('language.change', 'en') }}" class="dropdown-item">
                            <span class="oms-lang-badge">EN</span>
                            <span class="small fw-semibold">English</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a href="{{ route('language.change', 'hi') }}" class="dropdown-item">
                            <span class="oms-lang-badge">HI</span>
                            <span class="small fw-semibold">हिन्दी</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a href="{{ route('language.change', 'gu') }}" class="dropdown-item">
                            <span class="oms-lang-badge">GU</span>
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

                <ul class="dropdown-menu dropdown-menu-end shadow-lg mt-2 oms-header-dropdown">
                    <li class="dropdown-header">
                        <h6 class="mb-0 fw-bold" style="font-size: 14px;">{{ $firstName }} {{ $lastName }}</h6>
                        <span class="text-muted" style="font-size: 12px; word-break: break-all;">{{ $user->email }}</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="{{ $profileRoute }}">
                            <i class="bi bi-person text-primary"></i>
                            <span>My Profile</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Sign Out</span>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</header>