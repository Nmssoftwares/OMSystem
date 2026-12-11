@extends('um.layouts.app')

@php
$initialRole = (int) old('role', $user->role ?? 3);
$isAdminRole = $initialRole === 2;
$pageLabel = $isAdminRole ? 'Admins' : 'Users';
$editSectionTitle = $isAdminRole ? 'Edit Admin Account Information' : 'Edit User Account Information';
$pageIcon = $isAdminRole ? 'bi-person-badge-fill' : 'bi-people-fill';
@endphp

@section('styles')
<style>
    #editUserForm .edit-password-input {
        padding-right: 2.75rem;
    }

    #editUserForm .edit-password-input.is-invalid {
        padding-right: 4rem;
        background-position: right 2.75rem center;
    }

    #editUserForm .um-mod-item.checked {
        border-color: var(--bs-primary-border-subtle) !important;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative">
                <form id="editUserForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="section-title mt-0 mb-3 fw-bold text-dark d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 15px;">
                        <span>
                            <i id="editSectionIcon" class="{{ $pageIcon }} text-primary me-1" aria-hidden="true"></i>
                            <span id="editSectionTitle">{{ $editSectionTitle }}</span>
                        </span>
                        <a href="{{ $isAdminRole ? route('um.admins.index') : route('um.users.index') }}" id="viewListBtn" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><span id="viewListBtnLabel">View {{ $pageLabel }}</span>
                        </a>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="first_name" name="first_name" placeholder=" " value="{{ old('first_name', $user->first_name) }}" required>
                                <label for="first_name" class="form-label-joint">First Name*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="first_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="last_name" name="last_name" placeholder=" " value="{{ old('last_name', $user->last_name) }}">
                                <label for="last_name" class="form-label-joint">Last Name</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="last_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="email" class="form-control" id="email" name="email" placeholder=" " value="{{ old('email', $user->email) }}" required>
                                <label for="email" class="form-label-joint">Email ID (Login ID)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="email_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="12" placeholder=" " value="{{ old('phone', $user->contact_no ?? $user->phone) }}" required>
                                <label for="phone" class="form-label-joint">Contact Number*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="phone_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="gender" id="gender" class="form-select">
                                    <option value="">Select Gender</option>
                                    <option value="1" {{ old('gender', $user->gender) == 1 ? 'selected' : '' }}>Male</option>
                                    <option value="2" {{ old('gender', $user->gender) == 2 ? 'selected' : '' }}>Female</option>
                                    <option value="3" {{ old('gender', $user->gender) == 3 ? 'selected' : '' }}>Other</option>
                                </select>
                                <label for="gender" class="form-label-joint">Gender</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="gender_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="role" id="role" class="form-select" required>
                                    <option value="3" {{ $initialRole === 3 ? 'selected' : '' }}>User</option>
                                    <option value="2" {{ $initialRole === 2 ? 'selected' : '' }}>Admin</option>
                                </select>
                                <label for="role" class="form-label-joint">User Role*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="role_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="password" class="form-control edit-password-input" id="password" name="password" placeholder=" " aria-describedby="editPasswordHint">
                                <label for="password" class="form-label-joint">New Password</label>
                                <button type="button" class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 text-secondary" id="togglePasswordBtn" title="Show/Hide Password" aria-label="Show or hide password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="password_error"></small>
                            <small class="text-muted mt-1 d-block" id="editPasswordHint">Leave blank to keep current</small>
                        </div>
                    </div>

                    @if(isset($groupedModules) && $groupedModules->isNotEmpty())
                    <div class="section-title mt-4 mb-3 fw-bold text-dark d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 15px;">
                        <h2 class="mb-0 fw-bold" style="font-size: inherit;">
                            <i class="bi bi-grid-3x3-gap-fill text-primary me-1" aria-hidden="true"></i> 2. Manage Assigned Modules (Optional)
                        </h2>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="toggleAllModulesBtn">Select All</button>
                    </div>

                    <div class="row g-4 mb-3">
                        @foreach($groupedModules as $groupName => $modulesList)
                        <div class="col-md-4">
                            <div class="card border shadow-none h-100 um-mod-group" style="border-radius: 8px; background: #fafbfe;">
                                <div class="card-header bg-light py-2 px-3 fw-bold small text-dark border-bottom d-flex align-items-center justify-content-between gap-2 text-break">
                                    {{ $loop->iteration }}. {{ $groupName }}
                                    <input class="form-check-input group-select-all m-0 flex-shrink-0" type="checkbox" title="Select all in {{ $groupName }}" aria-label="Select all in {{ $groupName }}">
                                </div>
                                <div class="card-body p-3 d-flex flex-column gap-2">
                                    @foreach($modulesList as $module)
                                    @php
                                    $isChecked = in_array($module->id, $userModules ?? []);
                                    @endphp
                                    <label class="um-mod-item p-2 border rounded d-flex align-items-center justify-content-between gap-2 bg-white mb-1 {{ $isChecked ? 'checked' : '' }}" for="gridCheck{{ $module->id }}" style="cursor: pointer;">
                                        <span class="form-check-label small fw-medium text-dark text-break">
                                            <i class="{{ $module->icon ?: 'bi bi-app' }} text-primary me-1" aria-hidden="true"></i> {{ $module->name }}
                                        </span>
                                        <input class="form-check-input module-checkbox m-0 flex-shrink-0" type="checkbox" id="gridCheck{{ $module->id }}" value="{{ $module->id }}" name="modules[]" @checked($isChecked)>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                        <a href="{{ $isAdminRole ? route('um.admins.index') : route('um.users.index') }}" id="cancelBtn" class="btn btn-danger px-4 py-2 text-uppercase" style="border-radius: 6px; font-weight: 600; font-size: 13px;">Cancel</a>
                        <button type="submit" class="btn px-5 py-2 text-uppercase" id="updateBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">Update</button>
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
        const adminsIndexUrl = "{{ route('um.admins.index') }}";
        const usersIndexUrl = "{{ route('um.users.index') }}";

        function syncRoleUI() {
            const isAdmin = parseInt($('#role').val(), 10) === 2;
            const targetUrl = isAdmin ? adminsIndexUrl : usersIndexUrl;

            $('#editSectionIcon')
                .removeClass('bi-people-fill bi-person-badge-fill')
                .addClass(isAdmin ? 'bi-person-badge-fill' : 'bi-people-fill');
            $('#editSectionTitle').text(isAdmin ? 'Edit Admin Account Information' : 'Edit User Account Information');
            $('#viewListBtnLabel').text(isAdmin ? 'View Admins' : 'View Users');
            $('#viewListBtn').attr('href', targetUrl);
            $('#cancelBtn').attr('href', targetUrl);
        }

        $('#role').on('change', syncRoleUI);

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
                        const redirectUrl = parseInt($('#role').val(), 10) === 2 ? adminsIndexUrl : usersIndexUrl;
                        setTimeout(() => {
                            window.location.href = redirectUrl;
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).text('UPDATE');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('UPDATE');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error updating user account.');
                }
            });
        });
    });
</script>
@endsection