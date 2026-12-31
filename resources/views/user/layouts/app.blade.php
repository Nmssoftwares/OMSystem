<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · OmSystem</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo.png') }}">
    <script>
        try {
            const mode = localStorage.getItem('omsystem-theme') === 'dark' ? 'dark' : 'light';
            document.documentElement.dataset.theme = document.documentElement.dataset.bsTheme = mode;
        } catch {}
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}?v=9">
    <style>
        .worker {--navy:#0f2a52;--ink:var(--navy);--surface:white;--edge:#e2e8f0;background:#f4f7fb}
        [data-theme=dark] .worker {--ink:#e2ecff;--surface:#192538;--edge:#33445b;background:#101a29}
        .worker #header {height:60px;background:linear-gradient(90deg,#1d3557,#2b4c7e)!important}
        .worker #header a {text-decoration:none}
        .worker .header-page-title {font-size:14px;letter-spacing:.4px}
        .worker .profile-initial {width:36px;height:36px;font-size:13px;border:2px solid #ffffffb3}
        .worker .header-user-name {font-size:13.5px;max-width:32vw}
        .worker #header .dropdown-menu {width:min(250px,88vw);background:var(--surface)!important;border-color:var(--edge)!important}
        .worker #header .dropdown-header {background:var(--bs-tertiary-bg);color:var(--ink)}
        .worker #header .dropdown-item {color:var(--ink)!important;font-size:13.5px}
        .worker #header .dropdown-item i {color:inherit!important}
        .worker #header .dropdown-item:hover,.worker #header .dropdown-item:focus {color:white!important;background:#46698d!important}
        .worker #header .dropdown-item.text-danger:hover {background:#b84b4b!important}
        .worker #sidebar .nav-link {padding:13px 16px;border-radius:12px}
        .worker #sidebar .nav-item {margin-bottom:6px}
        .circle {display:inline-grid;place-items:center;width:40px;height:40px;border-radius:50%;flex:none}
        .field-icon {background:#e0edff;color:#184aa1}
        .sa-metric-card {
            --accent:#0284c7;--icon:#0369a1;
            display:flex;align-items:center;justify-content:space-between;gap:14px;
            background:var(--surface);padding:16px 18px;border-radius:12px;
            border:1px solid var(--edge);border-left:3.5px solid var(--accent);
            box-shadow:0 2px 10px rgba(15,23,42,.03);
            transition:transform 0.2s ease, box-shadow 0.2s ease;
        }
        .sa-metric-card:hover {transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.10)}
        .lead-value {--accent:#10b981;--icon:#047857;border-left-color:var(--navy)}
        .lead-value .sa-metric-val {color:#047857}
        [data-theme=dark] .lead-value {border-left-color:#82a9de}
        [data-theme=dark] .lead-value .sa-metric-val {color:#6ee7b7}
        .worker .monthly-card {
            background:var(--surface);color:var(--ink);border:1px solid var(--edge);
            border-radius:12px;box-shadow:0 2px 10px #0f2a5208;margin:0;
            --inset:#f8fafc;--muted:#52647b;
        }
        [data-theme=dark] .worker .monthly-card {--inset:#223149;--muted:#c1cfe3}
        .monthly-card h2 {margin:0;color:inherit}
        .monthly-toolbar {font-size:.85rem;color:var(--muted)}
        .monthly-card .summary-tag {background:var(--inset);color:var(--muted);border:1px solid var(--edge);padding:6px 10px}
        .monthly-card .split-track {height:12px;border-radius:99px;background:var(--edge)}
        .monthly-card .split-track.has-pay {background:#10b981}
        .monthly-card .split-track .progress-bar {background:#f59e0b}
        .monthly-card .mini-stat {background:var(--inset);border:1px solid var(--edge);border-radius:10px;padding:12px;overflow-wrap:anywhere}
        .mini-stat dt {font-size:.8rem;font-weight:600;color:var(--muted)}
        .mini-stat dd {font-size:1.15rem;font-weight:700;margin:4px 0 0}
        .mini-stat dt::before {content:'';display:inline-block;width:9px;height:9px;border-radius:50%;background:#f59e0b;margin-right:6px}
        .mini-stat.remaining dt::before {background:#10b981}
        .day-stat {display:flex;align-items:center;gap:10px;padding:6px 0;font-size:.875rem}
        .day-stat .sa-metric-icon {width:32px;height:32px;font-size:16px}
        .day-stat dd {margin:0 0 0 auto;font-weight:700;font-size:1rem}
        .day-stat dt {font-weight:500}
        .advance {--accent:#d97706;--icon:#a65306}
        .attendance {--accent:#0d9488;--icon:#0f766e}
        .over,.missed {--accent:#ef4444;--icon:#be123c}
        .overtime {--accent:#805ad5;--icon:#6d28d9}
        .metric-copy {min-width:0;overflow-wrap:anywhere}
        .sa-metric-lbl,.metric-note {font-size:.75rem;color:#58677c;line-height:1.4}
        .sa-metric-lbl {font-size:.72rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase}
        .sa-metric-val {font-size:1.45rem;font-weight:700;line-height:1.2;margin:4px 0;color:var(--ink);letter-spacing:-.02em}
        .over .sa-metric-val {color:var(--bs-danger-text-emphasis)}
        .sa-metric-icon {
            display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:10px;
            font-size:20px;color:var(--icon);background:color-mix(in srgb,var(--accent) 12%,var(--surface));
        }
        [data-theme=dark] .sa-metric-icon {color:color-mix(in srgb,var(--accent) 52%,white)}
        [data-theme=dark] .sa-metric-lbl,[data-theme=dark] .metric-note {color:#b6c4d9}
        .attendance-summary {display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#0f2a52;border-radius:14px;padding:16px;box-shadow:0 6px 16px #061a3830}
        .attendance-summary span {padding:7px 16px;border-radius:99px;font-weight:700;font-size:.92rem}
        .attendance-summary .present {background:#145442;color:#aff5d0}
        .attendance-summary .half {background:#61451b;color:#ffe296}
        .attendance-summary .absent {background:#752d42;color:#ffdae0}
        .attendance-summary .extra {background:#105475;color:#adf1ff}
        .attendance-summary .total {background:#175aca;color:white;margin-left:auto}
        .worker .fields dt {display:flex;align-items:center;gap:8px;margin-bottom:6px}
        .worker .fields .field-icon {width:28px;height:28px}
        .worker .history {
            --bs-table-bg:transparent;--bs-table-border-color:var(--edge);
            --bs-table-color:var(--ink);--bs-table-striped-color:var(--ink);--bs-table-hover-color:var(--ink);
            --bs-table-striped-bg:var(--inset);--bs-table-hover-bg:color-mix(in srgb,#408de8 12%,var(--surface));
        }
        .history th,.history td {padding:14px 16px;vertical-align:middle}
        .history th {background:var(--inset);font-size:.72rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
        .history tbody tr:last-child td {border-bottom:0}
        .worker .modal-content {border-radius:16px;background:var(--surface);color:var(--ink)}
        .worker-calendar .week {display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
        .worker-calendar .weekday {font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;text-align:center;color:var(--muted);padding:4px 0;border-radius:6px}
        .worker-calendar .weekday:first-child {background:var(--bs-danger-bg-subtle);color:var(--bs-danger-text-emphasis)}
        .worker-calendar .present {--fill:#ecfdf5;--line:#a7f3d0;--tone:#047857}
        .worker-calendar .absent {--fill:#fef2f2;--line:#fecaca;--tone:#b91c1c}
        .worker-calendar .half {--fill:#fffbeb;--line:#fde68a;--tone:#b45309}
        .worker-calendar .ot {--fill:#eff6ff;--line:#bfdbfe;--tone:#1d4ed8}
        .worker-calendar .unmarked {--fill:var(--inset);--line:var(--edge);--tone:var(--muted)}
        [data-theme=dark] .worker-calendar .present {--fill:#113b36;--line:#276857;--tone:#87efcb}
        [data-theme=dark] .worker-calendar .absent {--fill:#412637;--line:#804255;--tone:#ffabba}
        [data-theme=dark] .worker-calendar .half {--fill:#40321d;--line:#795826;--tone:#ffd479}
        [data-theme=dark] .worker-calendar .ot {--fill:#172f55;--line:#375e96;--tone:#a6caff}
        .worker-calendar :is(.day,.key) {background:var(--fill);border:1px solid var(--line);color:var(--tone)}
        .worker-calendar .day {position:relative;display:flex;flex-direction:column;justify-content:space-between;min-height:58px;padding:6px 9px;border-radius:9px;font-size:.8rem;font-weight:600;line-height:1.2}
        .worker-calendar .mark-label {align-self:flex-end;font-size:.72rem;font-weight:700;border-radius:6px;padding:3px 7px;background:color-mix(in srgb,currentColor 9%,transparent)}
        .worker-calendar .unmarked .mark-label {background:none;opacity:.55}
        .worker-calendar .day[aria-current] {outline:2px solid #2563eb;outline-offset:-1px}
        .worker-calendar .day[aria-current]::after {content:'';position:absolute;top:9px;right:8px;width:6px;height:6px;border-radius:50%;background:#2563eb}
        [data-theme=dark] .worker-calendar .day[aria-current] {outline-color:#83b5ff}
        [data-theme=dark] .worker-calendar .day[aria-current]::after {background:#83b5ff}
        .worker-calendar .key {font-size:.72rem;line-height:1.4;padding:3px 9px}
        @media(max-width:575px){
            .worker-calendar .week {gap:3px}
            .worker-calendar .weekday {font-size:.6rem;letter-spacing:0}
            .worker-calendar .day {padding:5px 3px;min-height:50px;font-size:.72rem}
            .worker-calendar .mark-label {align-self:center;font-size:.6rem;padding:3px 1px}
            .worker-calendar .day[aria-current]::after {right:3px;top:5px;width:4px;height:4px}
        }
        .fields {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,235px),1fr));gap:18px;margin:0}
        .fields dt {font-size:.82rem;color:var(--bs-secondary-color);font-weight:500}
        .fields dd {font-weight:650;margin:2px 0 0;overflow-wrap:anywhere}
        @media(max-width:767px){
                    .attendance-summary {gap:6px;padding:12px}
            .attendance-summary span {padding:6px 9px;flex:auto;text-align:center}
            .history th,.history td {padding:12px 4px;font-size:.85rem}


            .worker #main {padding-inline:12px}
        }
    </style>
</head>
<body class="worker">
@include('user.layouts.header')
@include('user.layouts.sidebar')
<main id="main" class="main">
    <div class="workspace">
        @isset($months)
            @include('user.month_picker')
        @endisset
        @yield('content')
    </div>
</main>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/custom.js') }}?v=4"></script>
@stack('scripts')
</body>
</html>
