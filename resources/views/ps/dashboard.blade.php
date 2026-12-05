@extends('ps.layouts.app')

@section('content')
<section class="section">
   <!-- Summary Metric Cards -->
   <div class="row g-3 mb-4">
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Total Projects</small>
            <h4 class="fw-bold text-dark mb-0 mt-1">{{ (int) ($totalProjects ?? 0) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Active Sites</small>
            <h4 class="fw-bold text-success mb-0 mt-1">{{ (int) ($activeProjects ?? 0) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Completed / Inactive</small>
            <h4 class="fw-bold text-secondary mb-0 mt-1">{{ (int) ($inactiveProjects ?? 0) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Project Types</small>
            <h4 class="fw-bold text-primary mb-0 mt-1">{{ (int) ($totalTypes ?? 0) }}</h4>
         </div>
      </div>
   </div>

   <!-- Recent Projects Table -->
   <div class="row">
      <div class="col-lg-12">
         <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
               <h6 class="fw-bold text-dark mb-0">Recent Projects / Sites</h6>
               <div class="d-flex gap-2">
                  <a href="{{ route('ps.projects.create') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                     <i class="bi bi-plus-lg me-1"></i> Add Project
                  </a>
                  <a href="{{ route('ps.projects.index') }}" class="btn btn-sm btn-outline-primary" style="border-radius: 6px;">
                     View All Projects
                  </a>
               </div>
            </div>

            <div class="table-responsive">
               <table class="table table-hover align-middle mb-0">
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
                           <small class="text-muted">{{ $project->project_label }}</small>
                           @endif
                        </td>
                        <td>{{ $project->projectType->type_name ?? 'General' }}</td>
                        <td>
                           <div>{{ $project->owner_name ?: '-' }}</div>
                           @if(!empty($project->owner_label))
                           <small class="text-muted">{{ $project->owner_label }}</small>
                           @endif
                        </td>
                        <td>
                           <small class="text-muted">
                              {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d-M-Y') : '-' }}
                              &rarr;
                              {{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('d-M-Y') : 'Ongoing' }}
                           </small>
                        </td>
                        <td class="text-center">
                           @if((int) ($project->status ?? 1) === 1)
                           <span class="badge bg-success">Active</span>
                           @else
                           <span class="badge bg-secondary">Inactive</span>
                           @endif
                        </td>
                     </tr>
                     @empty
                     <tr>
                        <td colspan="5" class="text-center text-muted py-4">No projects found.</td>
                     </tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection