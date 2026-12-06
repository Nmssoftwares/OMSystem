@extends('superadmin.layouts.app')

@section('content')
@php($editing = $admin->exists)
<section class="section">
   <div class="d-flex align-items-center gap-3 mb-4">
      <a href="{{ route('superadmin.admins.index') }}" class="btn btn-light rounded-circle" aria-label="Back to admins"><i class="bi bi-arrow-left"></i></a>
      <div>
         <h1 class="h4 fw-bold text-dark mb-1">{{ $editing ? 'Edit Company Admin' : 'Create Company Admin' }}</h1>
         <p class="text-muted small mb-0">Choose a company and assign only modules that company subscribes to.</p>
      </div>
   </div>

   <form method="POST" action="{{ $editing ? route('superadmin.admins.update', $admin->id) : route('superadmin.admins.store') }}" class="card-soft p-3 p-md-4">
      @csrf
      @if ($editing) @method('PUT') @endif

      @if ($errors->any())
         <div class="alert alert-danger"><div class="fw-semibold mb-1">Please review the form:</div><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif

      <div class="row g-3">
         <div class="col-12">
            <label for="company_id" class="form-label fw-semibold">Company <span class="text-danger">*</span></label>
            <select id="company_id" name="company_id" class="form-select" required>
               <option value="">Select a company</option>
               @foreach ($companies as $company)
                  <option value="{{ $company->id }}" @selected((string) old('company_id', $admin->company_id) === (string) $company->id)>{{ $company->company_name }}{{ (int) $company->status !== 1 ? ' (Inactive)' : '' }}</option>
               @endforeach
            </select>
            @error('company_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
         </div>
         <div class="col-md-6">
            <label for="first_name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
            <input id="first_name" name="first_name" class="form-control" value="{{ old('first_name', $admin->first_name) }}" maxlength="100" required>
         </div>
         <div class="col-md-6">
            <label for="last_name" class="form-label fw-semibold">Last Name</label>
            <input id="last_name" name="last_name" class="form-control" value="{{ old('last_name', $admin->last_name) }}" maxlength="100">
         </div>
         <div class="col-md-6">
            <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
            <input id="email" type="email" name="email" class="form-control" value="{{ old('email', $admin->email) }}" maxlength="255" required>
         </div>
         <div class="col-md-6">
            <label for="phone" class="form-label fw-semibold">Phone</label>
            <input id="phone" name="phone" class="form-control" value="{{ old('phone', $admin->phone) }}" maxlength="20">
         </div>
         <div class="col-md-6">
            <label for="password" class="form-label fw-semibold">{{ $editing ? 'New Password' : 'Password' }} @unless($editing)<span class="text-danger">*</span>@endunless</label>
            <input id="password" type="password" name="password" class="form-control" minlength="8" {{ $editing ? '' : 'required' }} autocomplete="new-password">
            @if ($editing)<div class="form-text">Leave blank to keep the current password.</div>@endif
         </div>
         @if ($editing)
         <div class="col-md-6">
            <label for="status" class="form-label fw-semibold">Account Status</label>
            <select id="status" name="status" class="form-select" required>
               <option value="1" @selected((string) old('status', $admin->status) === '1')>Active</option>
               <option value="0" @selected((string) old('status', $admin->status) === '0')>Inactive</option>
            </select>
         </div>
         @endif
      </div>

      <hr class="my-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
         <div><h2 class="h6 fw-bold text-dark mb-1">Module Access</h2><div class="small text-muted">Only active modules subscribed to the selected company can be assigned.</div></div>
         <span class="badge bg-light text-primary border" id="selectedModuleCount">0 selected</span>
      </div>
      <div id="moduleOptions" class="row g-2">
         @foreach ($companies as $company)
            @foreach ($company->assignModules as $assignment)
               @if ($assignment->module && (int) $assignment->module->status === 1)
               @php($isChecked = in_array((int) $assignment->module->id, array_map('intval', (array) $selectedModuleIds), true))
               <div class="col-sm-6 col-lg-4 admin-module-option" data-company-id="{{ $company->id }}">
                  <label class="d-flex align-items-center gap-2 border rounded-3 p-3 h-100 bg-white" style="cursor:pointer;">
                     <input class="form-check-input mt-0" type="checkbox" name="modules[]" value="{{ $assignment->module->id }}" @checked($isChecked)>
                     <span><span class="d-block fw-semibold text-dark">{{ $assignment->module->name }}</span><small class="text-muted font-monospace">{{ $assignment->module->short_name }} · {{ $company->company_name }}</small></span>
                  </label>
               </div>
               @endif
            @endforeach
         @endforeach
      </div>
      <div id="noCompanyModules" class="text-muted small border rounded-3 p-3 mt-2">Select a company to view its subscribed modules.</div>

      <div class="d-flex justify-content-end gap-2 mt-4">
         <a href="{{ route('superadmin.admins.index') }}" class="btn btn-light">Cancel</a>
         <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save Changes' : 'Create Admin' }}</button>
      </div>
   </form>
</section>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
   const companySelect = document.getElementById('company_id');
   const options = Array.from(document.querySelectorAll('.admin-module-option'));
   const emptyMessage = document.getElementById('noCompanyModules');
   const countLabel = document.getElementById('selectedModuleCount');

   function filterModules() {
      const companyId = companySelect.value;
      let available = 0;
      let selected = 0;
      options.forEach(function (option) {
         const visible = companyId !== '' && option.dataset.companyId === companyId;
         option.hidden = !visible;
         const checkbox = option.querySelector('input');
         if (!visible) checkbox.checked = false;
         else {
            available++;
            if (checkbox.checked) selected++;
         }
      });
      emptyMessage.hidden = available > 0;
      emptyMessage.textContent = companyId === '' ? 'Select a company to view its subscribed modules.' : 'This company has no active subscribed modules.';
      countLabel.textContent = selected + ' selected';
   }

   companySelect.addEventListener('change', filterModules);
   document.getElementById('moduleOptions').addEventListener('change', filterModules);
   filterModules();
});
</script>
@endsection
