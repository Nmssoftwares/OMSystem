<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        (function() {
            try {
                var t = localStorage.getItem('omsystem-theme') || 'light';
                if (t !== 'dark' && t !== 'light') t = 'light';
                document.documentElement.setAttribute('data-theme', t);
                document.documentElement.setAttribute('data-bs-theme', t);
                document.documentElement.style.colorScheme = t;
            } catch (e) {}
        })();
    </script>
    <title>{{ config('app.name', 'OMSystem') }} - Workforce & Operations Management</title>

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/img/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/logo.png') }}">

    <style>
        body {
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .om-navbar {
            background: linear-gradient(90deg, #1d3557 0%, #2b4c7e 100%);
            height: 62px;
        }
        .om-hero-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .om-hero-right {
            background: linear-gradient(135deg, #1d3557 0%, #2b4c7e 100%);
            color: #ffffff;
        }
        .om-feature-tile {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 12px;
            padding: 12px 14px;
            backdrop-filter: blur(6px);
        }
        .om-feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.18);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .om-badge-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            background: #e0e7ff;
            color: #1d3557;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .om-btn-primary {
            background: #1d3557;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.86rem;
            padding: 9px 22px;
            transition: all 0.15s ease;
        }
        .om-btn-primary:hover {
            background: #152843;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .om-btn-outline {
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.86rem;
            padding: 9px 20px;
        }

        /* Dark Mode Support */
        [data-theme="dark"] body {
            background: #0f172a;
            color: #f8fafc;
        }
        [data-theme="dark"] .om-hero-card {
            background: #1e293b;
            border-color: rgba(255, 255, 255, 0.12);
        }
        [data-theme="dark"] .om-badge-pill {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
        }
        [data-theme="dark"] .text-dark {
            color: #f8fafc !important;
        }
    </style>
</head>
<body>
    <!-- Top Header -->
    <header class="om-navbar d-flex align-items-center px-3 px-md-4 shadow-sm">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none text-white">
                <i class="bi bi-shield-lock-fill fs-4 me-2"></i>
                <span class="fs-5 fw-bold tracking-wide">{{ config('app.name', 'OMSystem') }}</span>
            </a>

            @if (Route::has('login'))
                <nav class="d-flex align-items-center gap-2">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn btn-light btn-sm fw-bold px-3 text-primary" style="border-radius: 8px; font-size: 0.8rem;">
                            <i class="bi bi-grid-fill me-1"></i>Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm fw-semibold px-3" style="border-radius: 8px; font-size: 0.8rem;">
                            Log in
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-light btn-sm fw-bold px-3 text-primary" style="border-radius: 8px; font-size: 0.8rem;">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    <!-- Main Centered Content -->
    <main class="flex-grow-1 d-flex align-items-center py-4">
        <div class="container">
            <div class="om-hero-card mx-auto" style="max-width: 960px;">
                <div class="row g-0">
                    <!-- Left: Welcome & Actions -->
                    <div class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-center">
                        <div class="mb-3">
                            <span class="om-badge-pill">
                                <i class="bi bi-lightning-charge-fill"></i> Enterprise Operations Portal
                            </span>
                        </div>

                        <h2 class="fw-bold text-dark mb-2" style="font-size: 1.75rem; line-height: 1.25;">
                            Manage Teams, Attendance &amp; Daily Operations in One Place
                        </h2>

                        <p class="text-muted small mb-4" style="line-height: 1.6;">
                            Track daily site attendance, manage user roles &amp; module permissions, verify employee documents, and export monthly reports effortlessly.
                        </p>

                        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                            @if (Route::has('login'))
                                @auth
                                    <a href="{{ url('/dashboard') }}" class="btn om-btn-primary shadow-sm">
                                        <i class="bi bi-speedometer2 me-1"></i>Go to Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="btn om-btn-primary shadow-sm">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to Portal
                                    </a>
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="btn btn-outline-secondary om-btn-outline">
                                            Create Account
                                        </a>
                                    @endif
                                @endauth
                            @endif
                        </div>

                        <div class="pt-3 border-top d-flex align-items-center justify-content-between text-muted" style="font-size: 0.74rem;">
                            <span><i class="bi bi-shield-check text-success me-1"></i>Role-Based Access Control</span>
                            <span>{{ config('app.name', 'OMSystem') }} &copy; {{ date('Y') }}</span>
                        </div>
                    </div>

                    <!-- Right: Core Modules Preview -->
                    <div class="col-lg-6 om-hero-right p-4 p-md-5 d-flex flex-column justify-content-center gap-3">
                        <div class="small fw-semibold text-white-50 text-uppercase" style="letter-spacing: 0.6px; font-size: 0.72rem;">
                            Core Modules
                        </div>

                        <div class="om-feature-tile d-flex align-items-start gap-3">
                            <div class="om-feature-icon"><i class="bi bi-calendar-check-fill"></i></div>
                            <div>
                                <div class="fw-bold small mb-1">Attendance &amp; Monthly Sheets</div>
                                <div class="text-white-50" style="font-size: 0.76rem;">1-click daily marking, overtime units, and instant Excel/PDF exports.</div>
                            </div>
                        </div>

                        <div class="om-feature-tile d-flex align-items-start gap-3">
                            <div class="om-feature-icon"><i class="bi bi-people-fill"></i></div>
                            <div>
                                <div class="fw-bold small mb-1">User &amp; Role Management</div>
                                <div class="text-white-50" style="font-size: 0.76rem;">Granular module permissions, daily wage tracking, and audit logs.</div>
                            </div>
                        </div>

                        <div class="om-feature-tile d-flex align-items-start gap-3">
                            <div class="om-feature-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                            <div>
                                <div class="fw-bold small mb-1">Document Verification</div>
                                <div class="text-white-50" style="font-size: 0.76rem;">Upload, verify, and manage employee identity proofs securely.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>