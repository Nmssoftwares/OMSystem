@extends('superadmin.layouts.app')

@section('styles')
@include('shared.dashboard_styles')
<style>
   .sa-dashboard {
      width: 100%;
      max-width: 100%;
      min-height: calc(100vh - var(--header-height, 60px) - 70px);
      display: flex;
      flex-direction: column;
   }

   .sa-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1rem;
      width: 100%;
   }

   .erp-groups-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 1.25rem;
      width: 100%;
      flex: 1 1 auto;
      align-content: start;
   }

   .erp-group-box {
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
   }

   .erp-group-box .collapse.show,
   .erp-group-body {
      flex: 1 1 auto;
   }
</style>
@endsection

@section('content')
<div class="sa-dashboard">
   <!-- TOP METRIC CARDS -->
   <div class="sa-metrics-grid mb-4">
      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#e0f2fe; color:#0284c7;">
            <i class="bi bi-buildings"></i>
         </div>
         <div>
            <div class="sa-metric-val">{{ $totalCompanies }}</div>
            <div class="sa-metric-lbl">Total Companies</div>
         </div>
      </div>

      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#dcfce7; color:#16a34a;">
            <i class="bi bi-person-badge"></i>
         </div>
         <div>
            <div class="sa-metric-val">{{ $totalAdmins }}</div>
            <div class="sa-metric-lbl">Company Admins</div>
         </div>
      </div>

      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#fef3c7; color:#d97706;">
            <i class="bi bi-people"></i>
         </div>
         <div>
            <div class="sa-metric-val">{{ $totalUsers ?? 0 }}</div>
            <div class="sa-metric-lbl">Total Users</div>
         </div>
      </div>

      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#E7EDFC; color:#4566C6;">
            <i class="bi bi-grid-fill"></i>
         </div>
         <div>
            <div class="sa-metric-val">{{ $totalActiveModules }} / {{ $totalModules }}</div>
            <div class="sa-metric-lbl">Live Modules</div>
         </div>
      </div>
   </div>

   <!-- SECTION BAR -->
   <div class="sa-workspace-heading w-100">
      <span class="sa-workspace-title">
         <i class="bi bi-grid-3x3-gap-fill text-primary"></i> System Modules Workspace
      </span>
      <a href="{{ route('superadmin.modules') }}" class="sa-manage-link small fw-semibold text-primary text-decoration-none">Manage Modules ›</a>
   </div>

   <!-- APP LAUNCHER WORKSPACE (Grid Box Layout) -->
   @php
   $groupMeta = [
   'System & Access Control' => ['icon' => 'bi bi-shield-lock-fill'],
   'Daily Management' => ['icon' => 'bi bi-wallet2'],
   'General Operations' => ['icon' => 'bi bi-folder-fill'],
   ];
   @endphp

   <div class="erp-groups-grid">
      @foreach ($groupedModules as $groupName => $modules)
      @php
      $collapseId = 'collapse_' . Str::slug($groupName);
      $meta = $groupMeta[$groupName] ?? ['icon' => 'bi bi-folder-fill'];
      @endphp
      <div class="erp-group-box">
         <div class="erp-group-header"
            role="button"
            tabindex="0"
            data-bs-toggle="collapse"
            data-bs-target="#{{ $collapseId }}"
            aria-expanded="true"
            aria-controls="{{ $collapseId }}">
            <div class="erp-header-left">
               <i class="{{ $meta['icon'] }}"></i>
               <span>{{ $groupName }}</span>
               <span class="erp-header-badge">{{ $modules->count() }}</span>
            </div>
            <i class="bi bi-chevron-up erp-header-chevron text-muted"></i>
         </div>

         <div id="{{ $collapseId }}" class="collapse show">
            <div class="erp-group-body">
               <div class="erp-launcher-grid">
                  @foreach ($modules as $module)
                  @include('shared.module_tile', ['module' => $module])
                  @endforeach
               </div>
            </div>
         </div>
      </div>
      @endforeach
   </div>
</div>
@endsection

@section('scripts')
<script>
   document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.erp-group-header').forEach(function(header) {
         header.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' || event.key === ' ') {
               event.preventDefault();
               header.click();
            }
         });
      });

      const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      tooltipTriggerList.map(function(tooltipTriggerEl) {
         return new bootstrap.Tooltip(tooltipTriggerEl, {
            delay: {
               show: 150,
               hide: 50
            },
            boundary: document.body
         });
      });
   });
</script>
@endsection