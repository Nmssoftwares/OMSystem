@extends('um.layouts.app')

@section('styles')
<style>
    .um-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .um-form-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 16px 18px;
    }
    .um-sec-title {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #1d3557;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 8px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .um-field-label {
        font-size: 0.73rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 3px;
        display: block;
    }
    .um-input-sm {
        height: 34px;
        font-size: 0.82rem;
        border-radius: 8px;
        border-color: #cbd5e1;
    }
    .um-input-sm:focus {
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }
    .um-err-msg {
        font-size: 0.72rem;
        min-height: 0;
    }

    /* Compact Module Cards */
    .um-mod-group {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        height: 100%;
    }
    .um-mod-group-head {
        background: #f1f5f9;
        padding: 6px 10px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.76rem;
        font-weight: 700;
        color: #1e293b;
    }
    .um-mod-list {
        padding: 8px;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .um-mod-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 5px 9px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        transition: all 0.14s ease;
        margin-bottom: 0;
    }
    .um-mod-item:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .um-mod-item.checked {
        border-color: #1d3557;
        background: #eff6ff;
    }
    .um-mod-name {
        font-size: 0.78rem;
        font-weight: 600;
        color: #1e293b;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .um-slim-bar,
    [data-theme="dark"] .um-form-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .um-sec-title {
        color: #e2e8f0;
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }
    [data-theme="dark"] .um-field-label {
        color: #cbd5e1;
    }
    [data-theme="dark"] .um-mod-group {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .um-mod-group-head {
        background: rgba(255, 255, 255, 0.06);
        border-bottom-color: rgba(255, 255, 255, 0.12);
        color: #f8fafc;
    }
    [data-theme="dark"] .um-mod-item {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .um-mod-item.checked {
        background: rgba(59, 130, 246, 0.18);
        border-color: #3b82f6;
    }
    [data-theme="dark"] .um-mod-name {
        color: #f1f5f9;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Compact Top Bar -->
            <div class="um-slim-bar shadow-sm mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-dark mb-0" style="font-size: 1rem;">
                        <i class="bi bi-pencil-square text-primary me-1"></i>Edit User
                    </h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                        {{ trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) }}
                    </span>
                </div>
                <a href="{{ route('um.users.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 30px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                    <i class="bi bi-arrow-left me-1"></i>Back to Users
                </a>
            </div>

            <!-- Compact Form Card -->
            <div class="um-form-card shadow-sm position-relative">
                <form id="editUserForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <!-- 1. Account Information (Balanced 2-Row Grid) -->
                    <div class="um-sec-title">
                        <span><i class="bi bi-person-fill text-primary me-1"></i>1. Edit Account Information</span>
                        <small class="text-muted fw-normal" style="font-size: 0.72rem; text-transform: none;">* Required fields</small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6 col-md-3">
                            <label for="first_name" class="um-field-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm um-input-sm" id="first_name" name="first_name" placeholder="Enter first name" value="{{ old('first_name', $user->first_name) }}" required>
                            <small class="text-danger error um-err-msg d-block" id="first_name_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="last_name" class="um-field-label">Last Name</label>
                            <input type="text" class="form-control form-control-sm um-input-sm" id="last_name" name="last_name" placeholder="Enter last name" value="{{ old('last_name', $user->last_name) }}">
                            <small class="text-danger error um-err-msg d-block" id="last_name_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="email" class="um-field-label">Email ID (Login) <span class="text-danger">*</span></label>
                            <input type="email" class="form-control form-control-sm um-input-sm" id="email" name="email" placeholder="name@company.com" value="{{ old('email', $user->email) }}" required>
                            <small class="text-danger error um-err-msg d-block" id="email_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="phone" class="um-field-label">Contact Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm um-input-sm" id="phone" name="phone" maxlength="12" placeholder="000-000-0000" value="{{ old('phone', $user->contact_no ?? $user->phone) }}" required>
                            <small class="text-danger error um-err-msg d-block" id="phone_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="role" class="um-field-label">User Role <span class="text-danger">*</span></label>
                            <select name="role" id="role" class="form-select form-select-sm um-input-sm" required>
                                <option value="3" {{ $user->role == 3 ? 'selected' : '' }}>User</option>
                                <option value="2" {{ $user->role == 2 ? 'selected' : '' }}>Admin</option>
                            </select>
                            <small class="text-danger error um-err-msg d-block" id="role_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="gender" class="um-field-label">Gender</label>
                            <select name="gender" id="gender" class="form-select form-select-sm um-input-sm">
                                <option value="">Select Gender</option>
                                <option value="1" {{ $user->gender == 1 ? 'selected' : '' }}>Male</option>
                                <option value="2" {{ $user->gender == 2 ? 'selected' : '' }}>Female</option>
                                <option value="3" {{ $user->gender == 3 ? 'selected' : '' }}>Other</option>
                            </select>
                            <small class="text-danger error um-err-msg d-block" id="gender_error"></small>
                        </div>

                        <div class="col-sm-12 col-md-6">
                            <label for="password" class="um-field-label">New Password <span class="text-muted fw-normal">(Leave blank to keep current)</span></label>
                            <div class="input-group input-group-sm">
                                <input type="password" class="form-control um-input-sm" id="password" name="password" placeholder="Enter new password..." style="border-radius: 8px 0 0 8px;">
                                <button type="button" class="btn btn-outline-secondary" id="togglePasswordBtn" title="Show/Hide Password" style="height: 34px; border-radius: 0 8px 8px 0; border-color: #cbd5e1;">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <small class="text-danger error um-err-msg d-block" id="password_error"></small>
                        </div>
                    </div>

                    <!-- 2. Assign Modules Section (Optional) -->
                    @if(isset($groupedModules) && $groupedModules->isNotEmpty())
                    <div class="um-sec-title mt-3">
                        <span><i class="bi bi-grid-3x3-gap-fill text-primary me-1"></i>2. Manage Assigned Modules (Optional)</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="toggleAllModulesBtn" style="font-size: 0.74rem;">
                            Select All
                        </button>
                    </div>

                    <div class="row g-2 mb-3">
                        @foreach($groupedModules as $groupName => $modulesList)
                        <div class="col-md-4 col-lg-3">
                            <div class="um-mod-group">
                                <div class="um-mod-group-head">
                                    <span class="text-truncate">{{ $loop->iteration }}. {{ $groupName }}</span>
                                    <input class="form-check-input group-select-all m-0" type="checkbox" title="Select all in {{ $groupName }}" style="cursor: pointer;">
                                </div>
                                <div class="um-mod-list">
                                    @foreach($modulesList as $module)
                                    @php
                                        $isChecked = in_array($module->id, $userModules ?? []);
                                    @endphp
                                    <label class="um-mod-item {{ $isChecked ? 'checked' : '' }}" for="gridCheck{{ $module->id }}">
                                        <span class="um-mod-name text-truncate me-2">
                                            <i class="{{ $module->icon ?: 'bi bi-app' }} text-primary me-1"></i>{{ $module->name }}
                                        </span>
                                        <input class="form-check-input module-checkbox m-0 flex-shrink-0" type="checkbox" id="gridCheck{{ $module->id }}" value="{{ $module->id }}" name="modules[]" {{ $isChecked ? 'checked' : '' }}>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- Compact Footer Actions -->
                    <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top">
                        <a href="{{ route('um.users.index') }}" class="btn btn-outline-danger btn-sm px-3 fw-semibold" style="border-radius: 8px; font-size: 0.8rem; text-decoration: none;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-sm px-4 py-2 fw-bold shadow-sm" id="updateBtn" style="background-color: #1d3557; color: #fff; border: none; border-radius: 8px; font-size: 0.82rem;">
                            <i class="bi bi-check-circle-fill me-1"></i>Update User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Password Show/Hide Toggle
        $('#togglePasswordBtn').on('click', function() {
            const $pwd = $('#password');
            const isPwd = $pwd.attr('type') === 'password';
            $pwd.attr('type', isPwd ? 'text' : 'password');
            $(this).find('i').toggleClass('bi-eye bi-eye-slash');
        });

        // Module Checkbox Visual Highlight + Group Sync
        function syncModuleUI() {
            $('.module-checkbox').each(function() {
                $(this).closest('.um-mod-item').toggleClass('checked', $(this).is(':checked'));
            });
            $('.um-mod-group').each(function() {
                const $all = $(this).find('.module-checkbox');
                const $checked = $all.filter(':checked');
                $(this).find('.group-select-all').prop('checked', $all.length > 0 && $all.length === $checked.length);
            });
            const totalMods = $('.module-checkbox').length;
            const totalChecked = $('.module-checkbox:checked').length;
            $('#toggleAllModulesBtn').text(totalMods > 0 && totalMods === totalChecked ? 'Unselect All' : 'Select All');
        }

        // Initial sync for pre-assigned modules
        syncModuleUI();

        $(document).on('change', '.module-checkbox', syncModuleUI);

        $(document).on('change', '.group-select-all', function() {
            const isChecked = $(this).is(':checked');
            $(this).closest('.um-mod-group').find('.module-checkbox').prop('checked', isChecked);
            syncModuleUI();
        });

        $('#toggleAllModulesBtn').on('click', function() {
            const totalMods = $('.module-checkbox').length;
            const totalChecked = $('.module-checkbox:checked').length;
            $('.module-checkbox').prop('checked', totalChecked < totalMods);
            syncModuleUI();
        });

        // Phone formatter
        $('#phone').on('input', function() {
            let val = $(this).val().replace(/\D/g, '').substring(0, 10);
            let formatted = '';
            if (val.length > 0) formatted += val.substring(0, 3);
            if (val.length >= 4) formatted += '-' + val.substring(3, 6);
            if (val.length >= 7) formatted += '-' + val.substring(6, 10);
            $(this).val(formatted);
        });

        // Clear error on input change
        $('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            let nameAttr = $(this).attr('name');
            if (nameAttr) {
                let cleanName = nameAttr.replace('[]', '');
                $('#' + cleanName + '_error').html('');
            }
        });

        // Form Submit via AJAX
        $('#editUserForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let isValid = true;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            if (!$('#role').val()) {
                $('#role_error').text('Role is required.');
                $('#role').addClass('is-invalid');
                isValid = false;
            }
            if (!$('#first_name').val().trim()) {
                $('#first_name_error').text('First name is required.');
                $('#first_name').addClass('is-invalid');
                isValid = false;
            }
            if (!$('#email').val().trim()) {
                $('#email_error').text('Email is required.');
                $('#email').addClass('is-invalid');
                isValid = false;
            }
            if (!$('#phone').val().trim()) {
                $('#phone_error').text('Contact number is required.');
                $('#phone').addClass('is-invalid');
                isValid = false;
            }
            if (!isValid) {
                $('html, body').animate({
                    scrollTop: $('.is-invalid').first().offset().top - 100
                }, 300);
                return false;
            }

            const btn = $('#updateBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Updating...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('um.users.update', $user->id) }}",
                type: "POST",
                data: new FormData(this),
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#nms-loader-overlay').removeClass('active');
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('um.users.index') }}";
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Update User');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Update User');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error updating user account.');
                }
            });
        });
    });
</script>
@endsection