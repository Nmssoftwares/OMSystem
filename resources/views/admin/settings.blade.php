@extends('admin.layouts.app')

@section('content')
<section class="section">
   <div class="pagetitle mb-4">
      <h1 class="h4 fw-bold">Workspace Settings</h1>
      <p class="text-muted mb-0">Company information and your display preferences.</p>
   </div>

   @if (session('status'))
      <div class="alert alert-success border-0 shadow-sm">{{ session('status') }}</div>
   @endif

   <div class="row g-4">
      <div class="col-xl-7">
         <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
               <h2 class="h6 fw-bold mb-3"><i class="bi bi-building me-2 text-primary"></i>Company Details</h2>
               <dl class="row mb-0">
                  <dt class="col-sm-4 text-muted fw-medium">Company</dt><dd class="col-sm-8">{{ $company?->company_name ?? 'Not available' }}</dd>
                  <dt class="col-sm-4 text-muted fw-medium">Company Code</dt><dd class="col-sm-8">{{ $company?->company_code ?: '—' }}</dd>
                  <dt class="col-sm-4 text-muted fw-medium">Email</dt><dd class="col-sm-8">{{ $company?->company_email ?: '—' }}</dd>
                  <dt class="col-sm-4 text-muted fw-medium">Phone</dt><dd class="col-sm-8">{{ $company?->company_phone ?: '—' }}</dd>
                  <dt class="col-sm-4 text-muted fw-medium">Address</dt><dd class="col-sm-8">{{ $company?->company_address ?: '—' }}</dd>
                  <dt class="col-sm-4 text-muted fw-medium">Timezone</dt><dd class="col-sm-8">{{ $company?->timezone ?: 'Asia/Kolkata' }}</dd>
               </dl>
               <p class="small text-muted mb-0 mt-3">Company details are managed by your system administrator.</p>
            </div>
         </div>
      </div>
      <div class="col-xl-5">
         <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
               <h2 class="h6 fw-bold mb-3"><i class="bi bi-sliders me-2 text-primary"></i>Display Preferences</h2>
               <label for="adminTheme" class="form-label small fw-semibold">Color theme</label>
               <select id="adminTheme" class="form-select">
                  <option value="light">Light</option>
                  <option value="dark">Dark</option>
               </select>
               <div class="form-text">This preference is saved in this browser.</div>
               <button type="button" id="saveAdminTheme" class="btn btn-primary mt-3">Save preference</button>
               <span id="themeSaved" class="small text-success ms-2 d-none">Saved</span>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
   const select = document.getElementById('adminTheme');
   const saved = document.getElementById('themeSaved');
   try { select.value = localStorage.getItem('omsystem-theme') || 'light'; } catch (error) {}
   document.getElementById('saveAdminTheme').addEventListener('click', function () {
      try {
         localStorage.setItem('omsystem-theme', select.value);
         document.documentElement.setAttribute('data-theme', select.value);
         document.documentElement.setAttribute('data-bs-theme', select.value);
         saved.classList.remove('d-none');
      } catch (error) {}
   });
});
</script>
@endsection
