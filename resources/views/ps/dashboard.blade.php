@extends('ps.layouts.app')

@section('styles')
<style>
   .ps-dashboard {
      display: grid;
      gap: 1rem;
   }

   .ps-dashboard-header,
   .ps-dashboard-metric,
   .ps-dashboard-recent {
      background: var(--bs-body-bg);
      border: 1px solid var(--bs-border-color-translucent);
      border-radius: 14px;
   }

   .ps-dashboard-header,
   .ps-dashboard-recent-header {
      padding: 1rem clamp(1rem, 2vw, 1.5rem);
   }

   .ps-dashboard h1 {
      font-size: clamp(1.25rem, 2vw, 1.625rem);
      font-weight: 700;
   }

   .ps-dashboard h2 {
      font-size: 1rem;
      font-weight: 700;
   }

   .ps-dashboard-action {
      min-height: 40px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
   }

   .ps-dashboard .view-page-action {
      min-height: 40px;
      padding-inline: 1rem;
      font-size: 0.875rem;
   }

   .ps-dashboard-action:focus-visible {
      outline: 2px solid var(--bs-primary-text-emphasis);
      outline-offset: 2px;
   }

   .ps-dashboard-metrics {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.75rem;
   }

   .ps-dashboard-metric {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      gap: 0.75rem;
      padding: clamp(0.75rem, 2vw, 1.25rem);
   }

   .ps-dashboard-metric-icon {
      display: grid;
      width: 2.25rem;
      height: 2.25rem;
      flex: none;
      place-items: center;
      border-radius: 0.625rem;
   }

   .ps-dashboard-metric dt {
      color: var(--bs-secondary-color);
      font-size: 0.8125rem;
      font-weight: 600;
   }

   .ps-dashboard-metric dd {
      margin: 0;
      color: var(--bs-emphasis-color);
      font-size: 1.625rem;
      font-weight: 700;
      line-height: 1.2;
      font-variant-numeric: tabular-nums;
   }

   .ps-dashboard-recent {
      min-width: 0;
      overflow: hidden;
   }

   .ps-dashboard-recent-header {
      border-bottom: 1px solid var(--bs-border-color-translucent);
   }

   .ps-dashboard-table th,
   .ps-dashboard-table td {
      padding: 0.875rem clamp(0.75rem, 1.5vw, 1.25rem);
      overflow-wrap: anywhere;
   }

   .ps-dashboard-table thead th {
      background: var(--bs-tertiary-bg);
      color: var(--bs-secondary-color);
      font-size: 0.8125rem;
      font-weight: 600;
   }

   .ps-dashboard-table tbody {
      font-size: 0.875rem;
   }

   .ps-dashboard-table tbody tr:last-child > * {
      border-bottom: 0;
   }

   .ps-dashboard-table .badge {
      white-space: normal;
      text-align: start;
   }

   .ps-dashboard-field-label {
      display: none;
      color: var(--bs-secondary-color);
      font-size: 0.75rem;
      font-weight: 600;
   }

   .ps-dashboard-empty {
      padding: 2.5rem 1rem;
      text-align: center;
   }

   @media (min-width: 768px) {
      .ps-dashboard-metrics {
         grid-template-columns: repeat(4, minmax(0, 1fr));
      }
   }

   @media (max-width: 767.98px) {
      .ps-dashboard-table,
      .ps-dashboard-table tbody {
         display: block;
      }

      .ps-dashboard-table thead {
         position: absolute;
         width: 1px;
         height: 1px;
         clip-path: inset(50%);
         overflow: hidden;
         white-space: nowrap;
      }

      .ps-dashboard-table tbody tr {
         display: grid;
         grid-template-columns: repeat(2, minmax(0, 1fr));
         gap: 0.75rem;
         padding: 1rem;
         border-bottom: 1px solid var(--bs-border-color-translucent);
      }

      .ps-dashboard-table tbody tr:last-child {
         border-bottom: 0;
      }

      .ps-dashboard-table tbody tr > * {
         padding: 0;
         border: 0;
      }

      .ps-dashboard-table tbody tr > :first-child {
         grid-column: 1 / -1;
      }

      .ps-dashboard-field-label {
         display: block;
         margin-bottom: 0.125rem;
      }
   }
</style>
@endsection

@section('content')
@php
   $total = (int) ($totalProjects ?? 0);
   $active = (int) ($activeProjects ?? 0);
   $inactive = (int) ($inactiveProjects ?? 0);
   $activeRate = $total > 0 ? round(($active / $total) * 100) : 0;
@endphp

<div class="ps-dashboard">
   <header class="view-page-header ps-dashboard-header d-flex flex-wrap justify-content-between align-items-center gap-3">
      <h1 class="mb-0">Projects Dashboard</h1>
      <a href="{{ route('ps.projects.create') }}" class="btn view-page-action ps-dashboard-action">
         <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Project
      </a>
   </header>

   <section class="ps-dashboard-metrics" aria-label="Project summary">
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-primary-subtle text-primary-emphasis" aria-hidden="true"><i class="bi bi-buildings"></i></span>
         <dl class="mb-0">
            <dt>Total Projects</dt>
            <dd>{{ $total }}</dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-success-subtle text-success-emphasis" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
         <dl class="mb-0">
            <dt>Active Sites</dt>
            <dd>{{ $active }}</dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-secondary-subtle text-secondary-emphasis" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
         <dl class="mb-0">
            <dt>Completed / Inactive</dt>
            <dd>{{ $inactive }}</dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-info-subtle text-info-emphasis" aria-hidden="true"><i class="bi bi-activity"></i></span>
         <dl class="mb-0">
            <dt>Active Rate</dt>
            <dd>{{ $activeRate }}%</dd>
         </dl>
      </div>
   </section>

   <section class="ps-dashboard-recent" aria-labelledby="recentProjectsHeading">
      <header class="ps-dashboard-recent-header d-flex flex-wrap justify-content-between align-items-center gap-2">
         <h2 class="mb-0" id="recentProjectsHeading">Recent Projects / Sites</h2>
         <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary btn-sm ps-dashboard-action px-3">
            View All Projects <i class="bi bi-arrow-right" aria-hidden="true"></i>
         </a>
      </header>

      @if(!empty($recentProjects) && count($recentProjects) > 0)
      <table class="table table-hover align-middle mb-0 ps-dashboard-table" role="table" aria-labelledby="recentProjectsHeading">
         <thead role="rowgroup">
            <tr role="row">
               <th scope="col" role="columnheader">Project / Site</th>
               <th scope="col" role="columnheader">Type</th>
               <th scope="col" role="columnheader">Client / Owner</th>
               <th scope="col" role="columnheader">Timeline</th>
               <th scope="col" role="columnheader">Status</th>
            </tr>
         </thead>
         <tbody role="rowgroup">
            @foreach($recentProjects as $project)
            <tr role="row">
               <th scope="row" role="rowheader" class="fw-semibold">
                  {{ $project->project_name }}
                  @if(!empty($project->project_label))
                  <small class="d-block text-body-secondary fw-normal">{{ $project->project_label }}</small>
                  @endif
               </th>
               <td role="cell">
                  <span class="ps-dashboard-field-label" aria-hidden="true">Type</span>
                  <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">{{ $project->projectType->type_name ?? 'General' }}</span>
               </td>
               <td role="cell">
                  <span class="ps-dashboard-field-label" aria-hidden="true">Client / Owner</span>
                  {{ $project->owner_name ?: '-' }}
                  @if(!empty($project->owner_label))
                  <small class="d-block text-body-secondary">{{ $project->owner_label }}</small>
                  @endif
               </td>
               <td role="cell">
                  <span class="ps-dashboard-field-label" aria-hidden="true">Timeline</span>
                  <span class="text-body-secondary">
                     <span class="text-nowrap">{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d-M-Y') : '-' }}</span>
                     &rarr;
                     <span class="text-nowrap">{{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('d-M-Y') : 'Ongoing' }}</span>
                  </span>
               </td>
               <td role="cell">
                  <span class="ps-dashboard-field-label" aria-hidden="true">Status</span>
                  @if((int) ($project->status ?? 1) === 1)
                  <span class="badge bg-success-subtle text-success-emphasis rounded-pill">Active</span>
                  @else
                  <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">Inactive</span>
                  @endif
               </td>
            </tr>
            @endforeach
         </tbody>
      </table>
      @else
      <div class="ps-dashboard-empty">
         <i class="bi bi-building-x fs-3 text-body-secondary" aria-hidden="true"></i>
         <p class="fw-semibold mt-2 mb-1">No projects yet</p>
         <p class="text-body-secondary small mb-0">New projects will appear here.</p>
      </div>
      @endif
   </section>
</div>
@endsection
