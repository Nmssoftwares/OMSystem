@extends('superadmin.layouts.app')

@section('content')
<section class="section">
   <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
         <h1 class="h4 fw-bold text-dark mb-1">Company Admins</h1>
         <p class="text-muted small mb-0">Create Admin accounts and control each account’s module access.</p>
      </div>
      <a href="{{ route('superadmin.admins.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Admin</a>
   </div>

   @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
   @endif

   <div class="card-soft p-3 p-md-4">
      <div class="table-responsive">
         <table class="table align-middle">
            <thead><tr><th>Admin</th><th>Company</th><th>Modules</th><th class="text-center">Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
               @forelse ($admins as $admin)
               @php($moduleNames = $admin->userModules->pluck('module.name')->filter()->values())
               <tr>
                  <td>
                     <div class="fw-semibold text-dark">{{ trim($admin->first_name . ' ' . $admin->last_name) }}</div>
                     <div class="small text-muted">{{ $admin->email }}@if($admin->phone) · {{ $admin->phone }}@endif</div>
                  </td>
                  <td>{{ $admin->company?->company_name ?? 'Unassigned company' }}</td>
                  <td>
                     @forelse ($moduleNames as $moduleName)
                        <span class="badge bg-light text-primary border me-1 mb-1">{{ $moduleName }}</span>
                     @empty
                        <span class="small text-muted">No modules assigned</span>
                     @endforelse
                  </td>
                  <td class="text-center">
                     <span class="badge {{ (int) $admin->status === 1 ? 'bg-success' : 'bg-secondary' }}">{{ (int) $admin->status === 1 ? 'Active' : 'Inactive' }}</span>
                  </td>
                  <td class="text-end"><a href="{{ route('superadmin.admins.edit', $admin->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a></td>
               </tr>
               @empty
               <tr><td colspan="5" class="text-center text-muted py-5">No Company Admin accounts found.</td></tr>
               @endforelse
            </tbody>
         </table>
      </div>
   </div>
</section>
@endsection
