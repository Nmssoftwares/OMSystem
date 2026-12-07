@extends('admin.layouts.app')

@section('content')
<section class="section">
   <div class="pagetitle mb-4">
      <h1 class="h4 fw-bold">My Profile</h1>
      <p class="text-muted mb-0">Manage your account details and password.</p>
   </div>

   @if (session('status'))
      <div class="alert alert-success border-0 shadow-sm">{{ session('status') }}</div>
   @endif

   <div class="row g-4">
      <div class="col-xl-7">
         <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
               <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-circle me-2 text-primary"></i>Account Details</h2>
               <form method="POST" action="{{ route('admin.profile.update') }}">
                  @csrf @method('PUT')
                  <div class="row g-3">
                     <div class="col-md-6"><label class="form-label">First name</label><input class="form-control @error('first_name') is-invalid @enderror" name="first_name" value="{{ old('first_name', $user->first_name) }}" required>@error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                     <div class="col-md-6"><label class="form-label">Last name</label><input class="form-control @error('last_name') is-invalid @enderror" name="last_name" value="{{ old('last_name', $user->last_name) }}" required>@error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                     <div class="col-md-6"><label class="form-label">Email</label><input class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                     <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone', $user->phone) }}">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                  </div>
                  <button class="btn btn-primary mt-4" type="submit">Save profile</button>
               </form>
            </div>
         </div>
      </div>
      <div class="col-xl-5">
         <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
               <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-lock me-2 text-primary"></i>Change Password</h2>
               <form method="POST" action="{{ route('admin.profile.password') }}">
                  @csrf @method('PUT')
                  <div class="mb-3"><label class="form-label">Current password</label><input class="form-control @error('current_password') is-invalid @enderror" type="password" name="current_password" required>@error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                  <div class="mb-3"><label class="form-label">New password</label><input class="form-control @error('password') is-invalid @enderror" type="password" name="password" minlength="8" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                  <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password_confirmation" data-confirm-field="password" required></div>
                  <button class="btn btn-primary" type="submit">Update password</button>
               </form>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection
