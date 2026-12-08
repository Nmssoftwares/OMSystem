@extends('um.layouts.app')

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
    @include('um.edit_user_create_layout')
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
