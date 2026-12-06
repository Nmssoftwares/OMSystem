@extends('admin.layouts.app')

@section('styles')
@include('shared.dashboard_styles')
@endsection

@section('content')
<div class="sa-dashboard">
   <div class="mb-3">
      <div class="h5 fw-bold text-dark mb-1">{{ $greeting }}, {{ $userName }}</div>
      <div class="small text-muted">{{ $company->company_name }} · Your assigned workspaces</div>
   </div>

   <div class="sa-metrics-grid mb-4">
      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#e0f2fe; color:#0284c7;"><i class="bi bi-people"></i></div>
         <div><div class="sa-metric-val">{{ $totalTeamMembers }}</div><div class="sa-metric-lbl">Company Team</div></div>
      </div>
      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#dcfce7; color:#16a34a;"><i class="bi bi-person-check"></i></div>
         <div><div class="sa-metric-val">{{ $activeTeamMembers }}</div><div class="sa-metric-lbl">Active Team</div></div>
      </div>
      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#E7EDFC; color:#4566C6;"><i class="bi bi-grid-fill"></i></div>
         <div><div class="sa-metric-val">{{ $assignedModuleCount }}</div><div class="sa-metric-lbl">My Modules</div></div>
      </div>
      <div class="sa-metric-card">
         <div class="sa-metric-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-building-check"></i></div>
         <div><div class="sa-metric-val">{{ $companyModuleCount }}</div><div class="sa-metric-lbl">Company Modules</div></div>
      </div>
   </div>

   <div class="sa-workspace-heading">
      <span class="sa-workspace-title"><i class="bi bi-grid-3x3-gap-fill text-primary"></i> My Modules Workspace</span>
   </div>

   @if ($groupedModules->isEmpty())
      <div class="erp-group-box p-4 text-center text-muted">No active modules have been assigned to your account yet.</div>
   @else
      @php
         $groupMeta = [
            'System & Access Control' => ['icon' => 'bi bi-shield-lock-fill'],
            'Daily Management' => ['icon' => 'bi bi-wallet2'],
            'General Operations' => ['icon' => 'bi bi-folder-fill'],
         ];
      @endphp
      <div class="erp-groups-grid mb-4">
         @foreach ($groupedModules as $groupName => $modules)
         @php
            $collapseId = 'admin_collapse_' . Str::slug($groupName);
            $meta = $groupMeta[$groupName] ?? ['icon' => 'bi bi-folder-fill'];
         @endphp
         <div class="erp-group-box">
            <div class="erp-group-header" role="button" tabindex="0" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="true" aria-controls="{{ $collapseId }}">
               <div class="erp-header-left">
                  <i class="{{ $meta['icon'] }}"></i><span>{{ $groupName }}</span><span class="erp-header-badge">{{ $modules->count() }}</span>
               </div>
               <i class="bi bi-chevron-up erp-header-chevron"></i>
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
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
   document.querySelectorAll('.erp-group-header').forEach(function (header) {
      header.addEventListener('keydown', function (event) {
         if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            header.click();
         }
      });
   });
   document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
      new bootstrap.Tooltip(element, { delay: { show: 150, hide: 50 }, boundary: document.body });
   });
});
</script>
@endsection
