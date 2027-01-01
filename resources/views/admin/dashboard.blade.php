@extends('shared.layouts.app')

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
      gap: 14px;
      width: 100%;
   }

   .sa-metric-card {
      background: #ffffff;
      padding: 16px 18px;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-left: 4px solid #1d3557;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .sa-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .sa-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .sa-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .sa-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .sa-metric-card[data-accent="indigo"] {
      border-left-color: #4566c6;
   }

   .sa-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .sa-metric-val {
      font-size: 1.55rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
   }

   .sa-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .erp-groups-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 1.25rem;
      width: 100%;
      align-items: start;
      align-content: start;
   }

   .erp-group-box {
      width: 100%;
      display: flex;
      flex-direction: column;
   }

   .erp-header-chevron {
      transition: transform 0.2s ease;
   }

   .erp-group-header[aria-expanded="false"] .erp-header-chevron {
      transform: rotate(180deg);
   }

   @media (max-width: 575.98px) {
      .erp-groups-grid {
         grid-template-columns: 1fr;
      }
   }

   [data-theme="dark"] .sa-metric-card,
   [data-theme="dark"] .sa-group-card,
   [data-theme="dark"] .erp-group-box {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .sa-metric-val {
      color: #f8fafc;
   }
   /* Dark mode: fix dull gray module tile icon boxes */
[data-theme="dark"] .erp-launcher-grid .erp-tile-icon,
[data-theme="dark"] .erp-launcher-grid .module-icon,
[data-theme="dark"] .erp-launcher-grid .module-icon-box,
[data-theme="dark"] .erp-launcher-grid .tile-icon {
   background: rgba(255, 255, 255, 0.06) !important;
   border: 1px solid rgba(255, 255, 255, 0.12) !important;
   box-shadow: none !important;
}

[data-theme="dark"] .erp-launcher-grid i,
[data-theme="dark"] .erp-launcher-grid svg {
   filter: brightness(1.35) saturate(1.25);
}
</style>
@endsection

@section('content')
<section class="section">
   <div class="sa-dashboard">
      <!-- TOP METRIC CARDS -->
      <div class="sa-metrics-grid mb-4">
         <div class="sa-metric-card" data-accent="blue">
            <div>
               <div class="sa-metric-lbl">Company Team</div>
               <div class="sa-metric-val">{{ $totalTeamMembers }}</div>
            </div>
            <div class="sa-metric-icon" style="background: #e0f2fe; color: #0284c7;">
               <i class="bi bi-people" aria-hidden="true"></i>
            </div>
         </div>

         <div class="sa-metric-card" data-accent="green">
            <div>
               <div class="sa-metric-lbl">Active Team</div>
               <div class="sa-metric-val">{{ $activeTeamMembers }}</div>
            </div>
            <div class="sa-metric-icon" style="background: #dcfce7; color: #16a34a;">
               <i class="bi bi-person-check" aria-hidden="true"></i>
            </div>
         </div>

         <div class="sa-metric-card" data-accent="amber">
            <div>
               <div class="sa-metric-lbl">My Modules</div>
               <div class="sa-metric-val">{{ $assignedModuleCount }}</div>
            </div>
            <div class="sa-metric-icon" style="background: #fef3c7; color: #d97706;">
               <i class="bi bi-grid-fill" aria-hidden="true"></i>
            </div>
         </div>

         <div class="sa-metric-card" data-accent="indigo">
            <div>
               <div class="sa-metric-lbl">Company Modules</div>
               <div class="sa-metric-val">{{ $companyModuleCount }}</div>
            </div>
            <div class="sa-metric-icon" style="background: #e7edfc; color: #4566c6;">
               <i class="bi bi-building-check" aria-hidden="true"></i>
            </div>
         </div>
      </div>

      <!-- SECTION BAR -->
      <div class="sa-workspace-heading w-100">
         <span class="sa-workspace-title">
            <i class="bi bi-grid-3x3-gap-fill text-primary" aria-hidden="true"></i> {{ $company->company_name }} — Modules Workspace
         </span>
         <span class="small text-muted">{{ $greeting }}, {{ $userName }}</span>
      </div>

      <!-- APP LAUNCHER WORKSPACE (Grid Box Layout) -->
      @if ($groupedModules->isEmpty())
      <div class="erp-group-box p-4 text-center text-muted">
         No active modules have been assigned to {{ $company->company_name }} yet.
      </div>
      @else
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
         $collapseId = 'admin_collapse_' . \Illuminate\Support\Str::slug($groupName);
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
                  <i class="{{ $meta['icon'] }}" aria-hidden="true"></i>
                  <span>{{ $groupName }}</span>
                  <span class="erp-header-badge">{{ $modules->count() }}</span>
               </div>
               <i class="bi bi-chevron-up erp-header-chevron text-muted" aria-hidden="true"></i>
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
      @endif
   </div>
</section>
@endsection

@section('scripts')
<script>
   document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.erp-group-header').forEach(function(header) {
         header.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' || event.key === ' ') {
               event.preventDefault();
               const targetSelector = header.getAttribute('data-bs-target');
               const targetEl = targetSelector ? document.querySelector(targetSelector) : null;
               if (targetEl && typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                  bootstrap.Collapse.getOrCreateInstance(targetEl).toggle();
               } else {
                  header.click();
               }
            }
         });
      });

      document.querySelectorAll('.erp-group-box .collapse').forEach(function(collapseEl) {
         collapseEl.addEventListener('shown.bs.collapse', function() {
            const trigger = document.querySelector('[data-bs-target="#' + collapseEl.id + '"]');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
         });
         collapseEl.addEventListener('hidden.bs.collapse', function() {
            const trigger = document.querySelector('[data-bs-target="#' + collapseEl.id + '"]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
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