@extends('shared.layouts.app')
@php
$initialRole = (int) old('role', $role ?? 3);
$isAdminList = $initialRole === 2;
$pageLabel = $isAdminList ? 'Admins' : 'Users';
$accountTitle = $isAdminList ? 'Add Admin Account Information' : 'Add User Account Information';
$pageIcon = $isAdminList ? 'bi-person-badge' : 'bi-people';
@endphp

@section('styles')
<style>
    #addUserForm .um-mod-item.checked {
        border-color: var(--bs-primary-border-subtle) !important;
        background-color: #eff6ff !important;
    }

    [data-theme="dark"] #addUserForm .um-mod-item.checked {
        background-color: rgba(59, 130, 246, 0.18) !important;
        border-color: #3b82f6 !important;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 shadow-sm position-relative">
                <form id="addUserForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    <!-- 1. Account Information Section -->
                    <div class="section-title mt-0 mb-3 fw-bold text-dark d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 15px;">
                        <span>
                            <i id="accountSectionIcon" class="{{ $pageIcon }} text-primary me-1" aria-hidden="true"></i>
                            <span id="accountSectionTitle">{{ $accountTitle }}</span>
                        </span>
                        <a href="{{ $isAdminList ? route('um.admins.index') : route('um.users.index') }}" id="viewListBtn" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><span id="viewListBtnLabel">View {{ $pageLabel }}</span>
                        </a>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="first_name" name="first_name" placeholder=" " required>
                                <label class="form-label-joint">First Name*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="first_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="last_name" name="last_name" placeholder=" ">
                                <label class="form-label-joint">Last Name</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="last_name_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="email" class="form-control" id="email" name="email" placeholder=" " required>
                                <label class="form-label-joint">Email ID (Login ID)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="email_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="12" placeholder=" " required>
                                <label class="form-label-joint">Contact Number*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="phone_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="gender" id="gender" class="form-select">
                                    <option value="">Select Gender</option>
                                    <option value="1">Male</option>
                                    <option value="2">Female</option>
                                    <option value="3">Other</option>
                                </select>
                                <label class="form-label-joint">Gender</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="gender_error"></small>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" step="1" class="form-control" id="current_wage" name="current_wage" placeholder=" " required>
                                <label class="form-label-joint">Daily Wage (₹)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="current_wage_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select name="role" id="role" class="form-select" required>
                                    <option value="3" {{ $initialRole === 3 ? 'selected' : '' }}>User</option>
                                    <option value="2" {{ $initialRole === 2 ? 'selected' : '' }}>Admin</option>
                                </select>
                                <label class="form-label-joint">User Role*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="role_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="password" class="form-control" id="password" name="password" placeholder=" " required>
                                <label class="form-label-joint">Password (Min. 6 chars)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="password_error"></small>
                        </div>
                    </div>

                    <!-- 2. Assign Modules Section (Sirf Admin role == 2 ke liye) -->
                    @if(isset($groupedModules) && $groupedModules->isNotEmpty())
                    <div id="assignModulesSection" class="{{ $isAdminList ? '' : 'd-none' }}">
                        <div class="section-title mt-4 mb-3 fw-bold text-dark d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 15px;">
                            <span><i class="bi bi-grid-3x3-gap text-primary me-1" aria-hidden="true"></i> 2. Assign Modules (Optional)</span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="toggleAllModulesBtn">Select All</button>
                        </div>

                        <div class="row g-4 mb-3">
                            @foreach($groupedModules as $groupName => $modulesList)
                            <div class="col-md-6">
                                <div class="card border shadow-none h-100 um-mod-group" style="border-radius: 8px; background: #fafbfe;">
                                    <div class="card-header bg-light px-3 fw-bold small text-dark border-bottom d-flex align-items-center justify-content-between gap-2 text-break">
                                        <span>{{ $loop->iteration }}. {{ $groupName }}</span>
                                        <input class="form-check-input group-select-all m-0 flex-shrink-0" type="checkbox" title="Select all in {{ $groupName }}" aria-label="Select all in {{ $groupName }}">
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="row g-2">
                                            @foreach($modulesList as $module)
                                            <div class="col-md-6">
                                                <label class="um-mod-item p-2 border rounded d-flex align-items-center justify-content-between gap-2 bg-white h-100 mb-0" for="gridCheck{{ $module->id }}" style="cursor: pointer;">
                                                    <span class="form-check-label small fw-medium text-dark text-break">
                                                        <i class="{{ $module->icon ?: 'bi bi-app' }} text-primary me-1" aria-hidden="true"></i> {{ $module->name }}
                                                    </span>
                                                    <input class="form-check-input module-checkbox m-0 flex-shrink-0" type="checkbox" id="gridCheck{{ $module->id }}" value="{{ $module->id }}" name="modules[]">
                                                </label>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <div class="col-12 mt-2"><small class="text-danger error" id="modules_error"></small></div>
                    </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-danger px-4" id="clearBtn" style="border-radius:6px; font-weight:600; font-size:13px;">CLEAR</button>
                        <button type="submit" class="btn px-5" id="saveBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">SAVE</button>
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

        function syncRoleHeading() {
            const isAdmin = parseInt($('#role').val(), 10) === 2;
            $('#accountSectionIcon')
                .removeClass('bi-people bi-person-badge bi-people-fill bi-person-badge-fill')
                .addClass(isAdmin ? 'bi-person-badge' : 'bi-people');
            $('#accountSectionTitle').text(isAdmin ? 'Add Admin Account Information' : 'Add User Account Information');
            $('#viewListBtnLabel').text(isAdmin ? 'View Admins' : 'View Users');
            $('#viewListBtn').attr('href', isAdmin ? adminsIndexUrl : usersIndexUrl);

            // Admin select ho to Assign Modules show karein, User select ho to hide karke clear karein
            if (isAdmin) {
                $('#assignModulesSection').removeClass('d-none');
            } else {
                $('#assignModulesSection').addClass('d-none');
                $('.module-checkbox, .group-select-all').prop('checked', false);
                $('#modules_error').html('');
                syncModuleUI();
            }
        }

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

        syncRoleHeading();
        syncModuleUI();

        $(document).on('change', '.module-checkbox', function() {
            $('#modules_error').html('');
            syncModuleUI();
        });

        $(document).on('change', '.group-select-all', function() {
            const isChecked = $(this).is(':checked');
            $(this).closest('.um-mod-group').find('.module-checkbox').prop('checked', isChecked);
            $('#modules_error').html('');
            syncModuleUI();
        });

        $('#toggleAllModulesBtn').on('click', function() {
            const totalMods = $('.module-checkbox').length;
            const totalChecked = $('.module-checkbox:checked').length;
            $('.module-checkbox').prop('checked', totalChecked < totalMods);
            $('#modules_error').html('');
            syncModuleUI();
        });

        $('#role').on('change', syncRoleHeading);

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
        $('#addUserForm').on('submit', function(e) {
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
            if ($('#current_wage').val() === '' || parseFloat($('#current_wage').val()) < 0) {
                $('#current_wage_error').text('Valid daily wage is required.');
                $('#current_wage').addClass('is-invalid');
                isValid = false;
            }

            if (!$('#password').val() || $('#password').val().length < 6) {
                $('#password_error').text('Password must be at least 6 characters.');
                $('#password').addClass('is-invalid');
                isValid = false;
            }

            if (!isValid) {
                $('html, body').animate({
                    scrollTop: $('.is-invalid').first().offset().top - 100
                }, 300);
                return false;
            }

            const btn = $('#saveBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>SAVING...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('um.users.store') }}",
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
                        btn.prop('disabled', false).text('SAVE');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('SAVE');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error creating user account.');
                }
            });
        });

        // Clear Form Button
        $('#clearBtn').on('click', function() {
            $('#addUserForm')[0].reset();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            syncRoleHeading();
            syncModuleUI();
        });
    });
</script>
@endsection