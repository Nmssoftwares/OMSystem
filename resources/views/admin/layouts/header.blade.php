<header id="header" class="header fixed-top d-flex align-items-center justify-content-between px-3 px-md-4" style="background:#334e68 !important; height:60px; z-index:997;">
   <div class="d-flex align-items-center gap-3">
      <a href="{{ route('admin.home') }}" class="logo d-flex align-items-center text-decoration-none">
         <i class="bi bi-building-gear fs-3 text-white me-2"></i>
         <span class="fs-4 fw-bold text-white tracking-wide">OMSystem</span>
      </a>
      <button type="button" class="btn btn-link text-white p-0 border-0 toggle-sidebar-btn shadow-none d-flex align-items-center justify-content-center" style="font-size:20px; width:36px; height:36px; border-radius:8px;" title="Toggle sidebar" aria-label="Toggle sidebar">
         <i class="bi bi-list"></i>
      </button>
   </div>
   <div class="header-page-title d-none d-lg-block text-white-50 small fw-semibold text-uppercase" style="letter-spacing:.5px;">
      {{ auth()->user()->company?->company_name ?? 'Company Admin' }}
   </div>
   <nav class="header-nav ms-auto">
      <div class="dropdown">
         <button class="btn d-flex align-items-center gap-2 text-white border-0" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius:24px; padding:4px 8px;">
            <span class="profile-initial rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width:36px; height:36px; font-size:13px; border:2px solid #cbd5e1;">
               {{ strtoupper(substr(auth()->user()->first_name ?? 'A', 0, 1)) }}
            </span>
            <span class="d-none d-md-inline small fw-semibold">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
            <i class="bi bi-chevron-down small"></i>
         </button>
         <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" style="border-radius:12px; min-width:190px; padding:8px;">
            <li class="dropdown-header text-start px-3 py-2 bg-light rounded-3 mb-1">
               <span class="fw-bold text-dark">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
               <small class="d-block text-muted text-break">{{ auth()->user()->email }}</small>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li><a class="dropdown-item d-flex align-items-center px-3 py-2 rounded text-danger fw-medium" href="{{ route('logout') }}"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
         </ul>
      </div>
   </nav>
</header>
