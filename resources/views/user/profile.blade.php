@extends('user.layouts.app')
@section('title', 'Profile')
@section('content')
<style>
   /* Profile Card & Custom Aesthetics */
   .profile-card-container {
      background: #fff;
      border-radius: 16px;
      overflow: hidden;
      border: 1px solid #eef2f7;
      box-shadow: 0 4px 20px rgba(1, 41, 112, 0.05);
   }

   .profile-header-banner {
      height: 90px;
      background: linear-gradient(135deg, #2c6f9b, #1e5578);
   }

   .profile-avatar-center {
      position: relative;
      margin-top: -45px;
      display: inline-block;
   }

   .profile-avatar-img,
   .profile-avatar-circle {
      width: 90px;
      height: 90px;
      border-radius: 50%;
      object-fit: cover;
      border: 4px solid #ffffff;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
   }

   .profile-avatar-circle {
      background: #2c6f9b;
      color: #fff;
      font-size: 30px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto;
   }

   .avatar-edit-badge {
      position: absolute;
      bottom: 2px;
      right: 2px;
      width: 32px;
      height: 32px;
      background: #2c6f9b;
      color: #ffffff;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      border: 2px solid #ffffff;
      box-shadow: 0 4px 10px rgba(44, 111, 155, 0.3);
      transition: all 0.2s ease;
   }

   .avatar-edit-badge:hover {
      background: #1e5578;
      transform: scale(1.1);
   }

   .profile-role-pill {
      background: #e0f2fe;
      color: #0284c7;
      font-size: 11px;
      font-weight: 600;
      padding: 4px 12px;
      border-radius: 20px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
   }

   .profile-meta-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 10px;
      margin-top: 16px;
      padding: 0 12px;
   }

   .profile-meta-item {
      background: #f8fafc;
      padding: 10px;
      border-radius: 10px;
      text-align: center;
      border: 1px solid #f1f5f9;
   }

   .meta-lbl {
      font-size: 10px;
      text-transform: uppercase;
      color: #64748b;
      font-weight: 600;
   }

   .meta-val {
      font-size: 13px;
      font-weight: 700;
      color: #1e293b;
      margin-top: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
   }

   .profile-contact-list {
      padding: 0 12px;
      text-align: left;
   }

   .profile-contact-row {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 13px;
      padding: 6px 0;
      color: #475569;
   }

   .profile-contact-icon {
      width: 28px;
      height: 28px;
      background: #f1f5f9;
      color: #2c6f9b;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
   }

   /* Nav Pills & Info Tiles */
   .profile-nav-pills .nav-link {
      background: #f8fafc;
      color: #64748b;
      font-weight: 600;
      font-size: 13px;
      padding: 10px 18px;
      border-radius: 10px;
      border: 1px solid #e2e8f0;
      margin-right: 8px;
      transition: all 0.2s;
   }

   .profile-nav-pills .nav-link.active {
      background: #2c6f9b;
      color: #fff;
      border-color: #2c6f9b;
      box-shadow: 0 4px 12px rgba(44, 111, 155, 0.25);
   }

   .info-tile {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px 16px;
   }

   .info-tile-label {
      font-size: 11px;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.5px;
   }

   .info-tile-val {
      font-size: 14px;
      font-weight: 600;
      color: #1e293b;
      margin-top: 4px;
   }

   [data-theme="dark"] .profile-card-container {
      background: var(--bs-body-bg);
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .profile-meta-item,
   [data-theme="dark"] .info-tile,
   [data-theme="dark"] .profile-nav-pills .nav-link:not(.active) {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.12);
      color: #cbd5e1;
   }

   [data-theme="dark"] .meta-val,
   [data-theme="dark"] .info-tile-val {
      color: #f8fafc;
   }

   .profile-meta-item {min-width:0}
   .profile-contact-icon {flex-shrink:0}
   .profile .info-tile-val {overflow-wrap:anywhere}
   [data-theme="dark"] .profile :is(.meta-lbl,.info-tile-label,.profile-contact-row) {color:#c1cfe3}
   [data-theme="dark"] .profile .card-soft {background:var(--surface);color:var(--ink)}
   .profile-header-banner {background:linear-gradient(135deg,#0f2a52,#2c6f9b)}
   .profile .profile-nav-pills {row-gap:8px}
   .profile .avatar-edit-badge {padding:0}
   .profile .profile-avatar-center:focus-within .avatar-edit-badge {outline:3px solid #93c5fd}
   .profile .form-label-joint {max-width:100%}
   .profile .profile-meta-item .meta-val {white-space:normal;overflow-wrap:anywhere}
   [data-theme="dark"] .profile .alert-light {background:var(--surface);color:var(--ink)!important}
</style>
<section class="section profile">
    <div id="profileFeedback" role="alert" class="alert d-none"></div>
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="profile-card-container text-center pb-3">
                <div class="profile-header-banner"></div>
                <div class="profile-avatar-center">
                    <form method="post" action="{{ route('user.profile.image.upload') }}" enctype="multipart/form-data" id="photoForm">
                        @csrf
                        <input name="profile_image" type="file" class="visually-hidden" id="profile_image_input" accept="image/jpeg,image/png,image/webp" aria-label="Upload profile photo">
                        <label class="avatar-edit-badge" for="profile_image_input" title="Upload new photo">
                            <i class="bi bi-camera-fill"></i><span class="visually-hidden">Upload new photo</span>
                        </label>
                    </form>
                    @if($worker->profile_image && is_file(public_path($worker->profile_image)))
                        <img class="profile-avatar-img" src="{{ asset($worker->profile_image) }}" alt="Profile">
                    @else
                        <div class="profile-avatar-circle">{{ mb_strtoupper(mb_substr($worker->first_name,0,1).mb_substr($worker->last_name,0,1)) }}</div>
                    @endif
                </div>
                <div class="px-3 pt-2">
                    <h5 class="fw-bold mb-0 text-break">{{ $worker->first_name }} {{ $worker->last_name }}</h5>
                    <div class="mt-2"><span class="profile-role-pill"><i class="bi bi-person-check"></i>Worker</span></div>
                    <div class="profile-meta-grid">
                        <div class="profile-meta-item"><div class="meta-lbl">Company</div><div class="meta-val">{{ $companyName ?? '—' }}</div></div>
                    </div>
                    <hr class="my-3">
                    <div class="profile-contact-list">
                        @foreach(['email'=>['envelope','Email'], 'phone'=>['telephone','Phone']] as $key => [$icon,$label])
                            <div class="profile-contact-row text-break">
                                <span class="profile-contact-icon" title="{{ $label }}"><i class="bi bi-{{ $icon }}"></i></span>
                                <span><span class="visually-hidden">{{ $label }}</span>{{ $worker->$key ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if($worker->profile_image)
                        <form class="mt-3 px-2" method="post" id="removePhotoForm" action="{{ route('user.profile.image.remove') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold">
                                <i class="bi bi-trash me-1"></i> Remove Avatar Photo
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <section class="card-soft profile-card-container p-4 h-100">
            <ul class="nav profile-nav-pills mb-4" role="tablist">
               <li class="nav-item">
                  <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview">
                     <i class="bi bi-person-lines-fill me-1"></i> Overview
                  </button>
               </li>
               <li class="nav-item">
                  <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-edit">
                     <i class="bi bi-pencil-square me-1"></i> Edit Profile
                  </button>
               </li>
               <li class="nav-item">
                  <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-password">
                     <i class="bi bi-shield-lock me-1"></i> Security & Password
                  </button>
               </li>
            </ul>

            <div class="tab-content">
               <!-- 1. OVERVIEW TAB -->
               <div class="tab-pane fade show active" id="tab-overview">
                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Account &amp; Personal Information</h6>
                    <dl class="row g-3 mb-0">
                        @foreach(['First Name'=>'first_name','Last Name'=>'last_name','Email'=>'email','Phone'=>'phone','Date of Birth'=>'dob'] as $label => $field)
                            <div class="col-md-6">
                                <div class="info-tile h-100">
                                    <dt class="info-tile-label">{{ $label }}</dt>
                                    <dd class="info-tile-val mb-0">{{ $worker->$field ?? '—' }}</dd>
                                </div>
                            </div>
                        @endforeach
                        <div class="col-md-6"><div class="info-tile h-100"><dt class="info-tile-label">Gender</dt><dd class="info-tile-val mb-0">{{ [1=>'Male', 2=>'Female', 3=>'Other'][$worker->gender] ?? '—' }}</dd></div></div>
                        <div class="col-12"><div class="info-tile h-100"><dt class="info-tile-label">Daily Wage</dt><dd class="info-tile-val mb-0">₹{{ number_format($worker->current_wage, 2) }}</dd></div></div>
                    </dl>
                    <hr class="my-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-folder2-open text-primary me-2"></i>Documents</h6>
                    @forelse($documents as $doc)
                        <div class="d-flex align-items-center gap-3 border-top py-3">
                            <i class="circle field-icon bi bi-file-earmark-text fs-5"></i>
                            <div>{{ $doc->document_type_name }}<small class="d-block text-body-secondary">{{ $doc->is_verified ? 'Verified' : 'Unverified' }}</small></div>
                            <button type="button" class="btn btn-outline-primary circle ms-auto p-0" data-bs-toggle="modal" data-bs-target="#preview"
                                aria-label="Preview {{ $doc->document_type_name }}" data-title="{{ $doc->document_type_name }}"
                                @foreach(['front','back'] as $side)
                                    @if($doc->{'document_'.$side.'_path'})
                                        data-{{ $side }}="{{ route('user.profile', ['document'=>$doc->id, 'side'=>$side]) }}"
                                    @endif
                                @endforeach
                            ><i class="bi bi-eye"></i></button>
                        </div>
                    @empty
                        No documents on file yet.
                    @endforelse
               </div>
               <div class="tab-pane fade" id="tab-edit">
                  <form id="profileForm" method="post" action="{{ route('user.profile.update') }}" class="row g-4" novalidate>
                     @csrf
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="first_name" type="text" class="form-control" id="first_name" value="{{ $worker->first_name }}" placeholder=" " required>
                           <label for="first_name" class="form-label-joint">First Name*</label>
                        </div>
                        <small class="text-danger error d-block mt-1" id="first_name_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="last_name" type="text" class="form-control" id="last_name" value="{{ $worker->last_name }}" placeholder=" " required>
                           <label for="last_name" class="form-label-joint">Last Name*</label>
                        </div>
                        <small class="text-danger error d-block mt-1" id="last_name_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="email" type="email" class="form-control" id="email" value="{{ $worker->email }}" placeholder=" " required>
                           <label for="email" class="form-label-joint">Email Address*</label>
                        </div>
                        <small class="text-danger error d-block mt-1" id="email_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="phone" type="tel" class="form-control" id="phone" value="{{ $worker->phone }}" placeholder=" " maxlength="12" required>
                           <label for="phone" class="form-label-joint">Phone Number*</label>
                        </div>
                        <small class="text-danger error d-block mt-1" id="phone_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="dob" type="date" class="form-control no-type-date" id="dob" value="{{ $worker->dob }}" max="{{ now()->toDateString() }}" placeholder=" " autocomplete="off">
                           <label for="dob" class="form-label-joint">Date of Birth</label>
                        </div>
                        <small class="text-danger error d-block mt-1" id="dob_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <select class="form-select" id="gender" name="gender">
                              <option value=""></option>
                              <option value="1" {{ $worker->gender == 1 ? 'selected' : '' }}>Male</option>
                              <option value="2" {{ $worker->gender == 2 ? 'selected' : '' }}>Female</option>
                              <option value="3" {{ $worker->gender == 3 ? 'selected' : '' }}>Other</option>
                           </select>
                           <label for="gender" class="form-label-joint">Gender</label>
                        </div>
                     </div>

                     <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn px-5" id="saveProfile" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                           UPDATE
                        </button>
                     </div>
                  </form>
               </div>

               <!-- 3. SECURITY & PASSWORD TAB -->
               <div class="tab-pane fade" id="tab-password">
                  <div class="alert alert-light border small text-muted mb-4">
                     <i class="bi bi-shield-check text-success me-2"></i> Update your account security password. Ensure it is at least 6 characters.
                  </div>

                  <form id="passwordForm" method="post" action="{{ route('user.profile.reset.password') }}" class="row g-3" novalidate>
                     @csrf
                     <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2">
                           <div class="w-100">
                              <div class="input-floating-wrap">
                                 <input name="password" type="password" autocomplete="new-password" minlength="6" class="form-control password-input" id="password" placeholder=" " required>
                                 <label for="password" class="form-label-joint">New Password* (min 6 chars)</label>
                              </div>
                           </div>
                           <button type="button"
                              class="btn btn-outline-secondary toggle-password d-flex align-items-center justify-content-center" data-target="#password" aria-label="Show or hide new password" style="height: 38px; width: 42px; border-radius: 8px; flex-shrink: 0;">
                              <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                           </button>
                        </div>
                        <div class="strength-meter mt-2" style="height: 4px; border-radius: 4px; background: #e2e8f0; overflow: hidden;">
                           <div class="strength-meter-fill" id="strengthBar" style="height: 100%; width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                        </div>
                        <small class="text-danger error d-block mt-1" id="password_error"></small>
                     </div>

                     <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2">
                           <div class="w-100">
                              <div class="input-floating-wrap">
                                 <input name="password_confirmation" type="password" autocomplete="new-password" minlength="6" class="form-control password-input" id="password_confirmation" placeholder=" " required>
                                 <label for="password_confirmation" class="form-label-joint">Confirm New Password*</label>
                              </div>
                           </div>
                           <button type="button" class="btn btn-outline-secondary toggle-password d-flex align-items-center justify-content-center" data-target="#password_confirmation" aria-label="Show or hide confirm new password" style="height: 38px; width: 42px; border-radius: 8px; flex-shrink: 0;">
                              <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                           </button>
                        </div>
                        <small class="text-danger error d-block mt-1" id="password_confirmation_error"></small>
                     </div>

                     <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn px-5" id="savePassword" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                           UPDATE
                        </button>
                     </div>
                  </form>
               </div>
            </div>
            </section>
        </div>
    </div>
</section>
@include('user.preview')
@endsection

@push('scripts')
<script>
$(function () {
      function formatPhoneNumber(val) {
         val = val.replace(/\D/g, '').substring(0, 10);
         let formatted = '';
         if (val.length > 0) formatted += val.substring(0, 3);
         if (val.length >= 4) formatted += '-' + val.substring(3, 6);
         if (val.length >= 7) formatted += '-' + val.substring(6, 10);
         return formatted;
      }

      let $phone = $('#phone');
      if ($phone.length) {
         $phone.val(formatPhoneNumber($phone.val()));
         $phone.on('input', function() {
            $(this).val(formatPhoneNumber($(this).val()));
         });
      }

      $('#password').on('input', function() {
         let val = $(this).val();
         let $bar = $('#strengthBar');
         if (val.length === 0) $bar.css({
            'width': '0%',
            'background-color': '#e2e8f0'
         });
         else if (val.length < 6) $bar.css({
            'width': '30%',
            'background-color': '#ef4444'
         });
         else if (val.length < 10) $bar.css({
            'width': '65%',
            'background-color': '#f59e0b'
         });
         else $bar.css({
            'width': '100%',
            'background-color': '#10b981'
         });
      });
    $('#dob').on('click', function () {
        try { this.showPicker?.(); } catch {}
    });

    $('.profile .toggle-password').on('click', function () {
        const input = document.querySelector(this.dataset.target);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.setAttribute('aria-pressed', String(show));
        $(this).find('i').toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
    });

    function feedback(success, message) {
        const box = $('#profileFeedback').removeClass('d-none alert-danger alert-success')
            .addClass(success ? 'alert-success' : 'alert-danger').text(message);
        box[0].scrollIntoView({block:'nearest'});
    }

    $('#profile_image_input').on('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 2097152) {
            feedback(false, 'Choose a JPEG, PNG, or WebP photo no larger than 2 MB.');
            this.value = '';
            return;
        }
        this.form.requestSubmit();
    });

    $('.profile form').on('submit', async function (event) {
        event.preventDefault();
        const form = this;
        if (form.dataset.busy) return;
        if (form.id === 'removePhotoForm' && !confirm('Are you sure you want to remove your profile photo?')) return;
        const fields = new FormData(form);
        form.dataset.busy = '1';
        const controls = $(form).find('[type=submit],[type=file]').prop('disabled', true);
        $(form).find('.error').empty();
        $(form).find('.is-invalid').removeClass('is-invalid');
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: fields, headers: {Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}
            });
            const data = await response.json();
            if (!response.ok || data.status !== 'success') {
                for (const [field, messages] of Object.entries(data.errors || {})) {
                    const input = form.elements.namedItem(field);
                    input?.classList.add('is-invalid');
                    const error = document.getElementById(field + '_error');
                    if (error) error.textContent = messages[0];
                }
                feedback(false, response.status >= 500 ? 'Update failed. Please try again.' : data.message || 'Please check the form.');
                return;
            }
            feedback(true, data.message);
            if (form.id === 'passwordForm') {
                form.reset();
                $(form).find('.password-input').attr('type','password');
                $(form).find('.toggle-password').attr('aria-pressed','false').find('i').removeClass('bi-eye-slash').addClass('bi-eye');
                $('#password').trigger('input');
            } else {
                setTimeout(() => location.assign(@json(route('user.profile'))), 800);
            }
        } catch {
            feedback(false, 'Update failed. Please refresh the page and try again.');
        } finally {
            if (form.id === 'photoForm') form.reset();
            controls.prop('disabled', false);
            delete form.dataset.busy;
        }
    });
});
</script>
@endpush
