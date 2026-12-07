@extends('ps.layouts.app')

@section('content')
<style>
   .ps-kpi-strip {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      padding: 10px 16px;
   }
   .ps-kpi-items {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px 20px;
   }
   .ps-kpi-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding-right: 18px;
      border-right: 1px solid #e2e8f0;
   }
   .ps-kpi-item:last-child {
      border-right: none;
      padding-right: 0;
   }
   .ps-kpi-icon {
      width: 34px;
      height: 34px;
      border-radius: 9px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
   }
   .ps-kpi-val {
      font-size: 1.15rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.1;
   }
   .ps-kpi-lbl {
      font-size: 0.7rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.25px;
   }

   /* Edge-to-Edge Table Card */
   .ps-table-card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
   }
   .ps-table-head-bar {
      padding: 11px 16px;
      border-bottom: 1px solid #e2e8f0;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
   }
   .ps-table thead th {
      background-color: #f8fafc;
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      color: #64748b;
      padding: 11px 14px;
      border-bottom: 1px solid #e2e8f0;
      white-space: nowrap;
   }
   .ps-table tbody td {
      padding: 11px 14px;
      font-size: 0.85rem;
      border-bottom: 1px solid #f1f5f9;
   }
   .ps-table tbody tr:last-child td {
      border-bottom: none;
   }
   .ps-table tbody tr:hover {
      background-color: #f8fafc;
   }

   @media (max-width: 767.98px) {
      .ps-kpi-item {
         border-right: none;
         padding-right: 0;
      }
   }

   /* Dark Mode Support */
   [data-theme="dark"] .ps-kpi-strip,
   [data-theme="dark"] .ps-table-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }
   [data-theme="dark"] .ps-kpi-item {
      border-right-color: rgba(255, 255, 255, 0.12);
   }
   [data-theme="dark"] .ps-kpi-val {
      color: #f8fafc;
   }
   [data-theme="dark"] .ps-table-head-bar {
      border-bottom-color: rgba(255, 255, 255, 0.12);
   }
   [data-theme="dark"] .ps-table thead th {
      background-color: rgba(255, 255, 255, 0.04);
      color: #cbd5e1;
      border-color: rgba(255, 255, 255, 0.12);
   }
   [data-theme="dark"] .ps-table tbody td {
      border-color: rgba(255, 255, 255, 0.08);
   }
</style>

@php
   $total = (int) ($totalProjects ?? 0);
   $active = (int) ($activeProjects ?? 0);
   $inactive = (int) ($inactiveProjects ?? 0);
   $types = (int) ($totalTypes ?? 0);
   $activeRate = $total > 0 ? round(($active / $total) * 100) : 0;
@endphp

<section class="section">
   <!-- Row 1: Single Compact KPI Strip -->
   <div class="ps-kpi-strip mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="ps-kpi-items">
         <div class="ps-kpi-item">
            <div class="ps-kpi-icon" style="background: #e0e7ff; color: #1d3557;">
               <i class="bi bi-building-fill"></i>
            </div>
            <div>
               <div class="ps-kpi-val">{{ $total }}</div>
               <div class="ps-kpi-lbl">Total Projects</div>
            </div>
         </div>

         <div class="ps-kpi-item">
            <div class="ps-kpi-icon" style="background: #dcfce7; color: #16a34a;">
               <i class="bi bi-geo-alt-fill"></i>
            </div>
            <div>
               <div class="ps-kpi-val">{{ $active }}</div>
               <div class="ps-kpi-lbl">Active Sites</div>
            </div>
         </div>

         <div class="ps-kpi-item">
            <div class="ps-kpi-icon" style="background: #f1f5f9; color: #64748b;">
               <i class="bi bi-check2-circle"></i>
            </div>
            <div>
               <div class="ps-kpi-val">{{ $inactive }}</div>
               <div class="ps-kpi-lbl">Completed / Inactive</div>
            </div>
         </div>

         <div class="ps-kpi-item">
            <div class="ps-kpi-icon" style="background: #e0f2fe; color: #0284c7;">
               <i class="bi bi-tags-fill"></i>
            </div>
            <div>
               <div class="ps-kpi-val">{{ $types }}</div>
               <div class="ps-kpi-lbl">Project Types</div>
            </div>
         </div>
      </div>

      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1" style="font-size: 0.74rem; font-weight: 700;">
         <i class="bi bi-activity me-1"></i>Active: {{ $activeRate }}%
      </span>
   </div>

   <!-- Row 2: Edge-to-Edge Recent Projects Card -->
   <div class="ps-table-card">
      <div class="ps-table-head-bar">
         <div class="d-flex align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">
               <i class="bi bi-kanban-fill text-primary me-1"></i>Recent Projects / Sites
            </h6>
         </div>
         <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
               <i class="bi bi-list-ul me-1"></i>View All
            </a>
         </div>
      </div>

      <div class="table-responsive">
         <table class="table table-hover align-middle mb-0 ps-table">
            <thead>
               <tr>
                  <th>Project / Site</th>
                  <th>Type</th>
                  <th>Client / Owner</th>
                  <th>Timeline</th>
                  <th class="text-center">Status</th>
               </tr>
            </thead>
            <tbody>
               @forelse($recentProjects ?? [] as $project)
               <tr>
                  <td>
                     <div class="fw-bold text-dark">{{ $project->project_name }}</div>
                     @if(!empty($project->project_label))
                     <small class="text-muted" style="font-size: 0.74rem;">{{ $project->project_label }}</small>
                     @endif
                  </td>
                  <td>
                     <span class="badge bg-light text-secondary border rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                        {{ $project->projectType->type_name ?? 'General' }}
                     </span>
                  </td>
                  <td>
                     <div class="fw-medium text-dark">{{ $project->owner_name ?: '-' }}</div>
                     @if(!empty($project->owner_label))
                     <small class="text-muted" style="font-size: 0.74rem;">{{ $project->owner_label }}</small>
                     @endif
                  </td>
                  <td>
                     <small class="text-muted fw-medium">
                        <i class="bi bi-calendar3 me-1 opacity-75"></i>
                        {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d-M-Y') : '-' }}
                        <span class="mx-1">&rarr;</span>
                        {{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('d-M-Y') : 'Ongoing' }}
                     </small>
                  </td>
                  <td class="text-center">
                     @if((int) ($project->status ?? 1) === 1)
                     <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">Active</span>
                     @else
                     <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">Inactive</span>
                     @endif
                  </td>
               </tr>
               @empty
               <tr>
                  <td colspan="5" class="text-center py-4">
                     <i class="bi bi-building-x text-muted d-block mb-2" style="font-size: 28px;"></i>
                     <div class="fw-bold text-dark mb-1">No projects found yet</div>
                     <a href="{{ route('ps.projects.create') }}" class="btn btn-sm px-3 mt-2 fw-semibold" style="background-color: #1d3557; color: #fff; border-radius: 8px;">
                        <i class="bi bi-plus-lg me-1"></i>Add Project
                     </a>
                  </td>
               </tr>
               @endforelse
            </tbody>
         </table>
      </div>
   </div>
</section>

<a href="{{ route('ps.projects.create') }}" class="floating-action-btn" title="Add Project" aria-label="Add Project">
   <i class="bi bi-plus-lg" aria-hidden="true"></i>
</a>
@endsection