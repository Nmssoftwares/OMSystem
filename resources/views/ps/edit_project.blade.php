@extends('ps.layouts.app')

@section('styles')
<style>
    .ps-project-form-heading {
        gap: 12px;
        flex-wrap: wrap;
    }

    .ps-err-msg {
        font-size: 0.72rem;
        min-height: 0;
    }

    [data-theme="dark"] .ps-project-form-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
    }

    [data-theme="dark"] .ps-project-form-card .section-title {
        color: #f1f5f9 !important;
        border-bottom-color: rgba(255, 255, 255, 0.12);
    }

    [data-theme="dark"] .ps-project-form-card .input-floating-wrap .form-control,
    [data-theme="dark"] .ps-project-form-card .input-floating-wrap .form-select {
        background-color: #1e293b;
        border-color: #475569;
        color: #f1f5f9;
    }

    [data-theme="dark"] .ps-project-form-card .input-floating-wrap .form-label-joint {
        background: var(--bs-body-bg);
        color: #cbd5e1;
    }

    [data-theme="dark"] .ps-project-form-card .input-floating-wrap .form-control:focus,
    [data-theme="dark"] .ps-project-form-card .input-floating-wrap .form-select:focus {
        border-color: #6b8eb5;
        box-shadow: 0 0 0 3px rgba(107, 142, 181, 0.2);
    }

    [data-theme="dark"] .ps-project-form-card textarea::placeholder {
        color: #94a3b8;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 shadow-sm position-relative ps-project-form-card">
                <form id="editProjectForm" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="section-title mt-0 mb-3 fw-bold text-dark d-flex justify-content-between align-items-center ps-project-form-heading" style="font-size: 15px;">
                        <span><i class="bi bi-pencil-square text-primary me-1"></i>Edit Project / Site</span>
                        <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 30px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-arrow-left me-1"></i>Back to Projects
                        </a>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="project_name" name="project_name" placeholder=" " value="{{ $project->project_name }}" required>
                                <label class="form-label-joint" for="project_name">Project Name*</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="project_name_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control text-uppercase" id="project_label" name="project_label" placeholder=" " value="{{ $project->project_label }}">
                                <label class="form-label-joint" for="project_label">Project Code / Label</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="project_label_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="project_type_id" id="project_type_id" class="form-select">
                                    <option value="">Select Project Type</option>
                                    @foreach($projectTypes as $type)
                                    <option value="{{ $type->id }}" @selected($project->project_type_id == $type->id)>{{ $type->type_name }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="project_type_id">Project Type</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="project_type_id_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="site_incharge_id" id="site_incharge_id" class="form-select">
                                    <option value="">Select Site Incharge (UM)</option>
                                    @foreach($siteIncharges ?? [] as $user)
                                    @php
                                    $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                                    $displayName = $fullName !== '' ? $fullName : ($user->name ?? ('User #' . $user->id));
                                    $phoneText = !empty($user->phone) ? ' (' . $user->phone . ')' : '';
                                    @endphp
                                    <option value="{{ $user->id }}" @selected($project->site_incharge_id == $user->id)>{{ $displayName . $phoneText }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="site_incharge_id">Site Incharge</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="site_incharge_id_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" step="0.01" min="0" class="form-control" id="contract_value" name="contract_value" placeholder=" " value="{{ $project->contract_value }}">
                                <label class="form-label-joint" for="contract_value">Estimated Contract Value (₹)</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="contract_value_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="status" id="status" class="form-select" required>
                                    <option value="1" @selected($project->status == 1)>Active</option>
                                    <option value="0" @selected($project->status == 0)>Inactive / On Hold</option>
                                </select>
                                <label class="form-label-joint" for="status">Status*</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="status_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="owner_name" name="owner_name" placeholder=" " value="{{ $project->owner_name }}">
                                <label class="form-label-joint" for="owner_name">Client / Owner Name</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="owner_name_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="owner_label" name="owner_label" placeholder=" " value="{{ $project->owner_label }}">
                                <label class="form-label-joint" for="owner_label">Owner Code / Reference</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="owner_label_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" id="start_date" name="start_date" placeholder=" " value="{{ $project->start_date }}" onkeydown="return false;" onpaste="return false" autocomplete="off">
                                <label class="form-label-joint" for="start_date">Start Date</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="start_date_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" id="end_date" name="end_date" placeholder=" " value="{{ $project->end_date }}" onkeydown="return false;" onpaste="return false" autocomplete="off">
                                <label class="form-label-joint" for="end_date">Estimated End Date</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="end_date_error"></small>
                        </div>

                        <div class="col-md-8">
                            <div class="input-floating-wrap">
                                <textarea class="form-control" id="project_address" name="project_address" rows="2" placeholder=" ">{{ $project->project_address }}</textarea>
                                <label class="form-label-joint" for="project_address">Site Address</label>
                            </div>
                            <small class="text-danger error ps-err-msg d-block mt-1" id="project_address_error"></small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <a href="{{ route('ps.projects.index') }}" class="btn btn-danger px-4 py-2" style="border-radius: 6px; font-weight: 600; font-size: 13px;">CANCEL</a>
                        <button type="submit" class="btn px-5 py-2" id="updateBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                            <i class="bi bi-check-circle-fill me-1"></i>Update Project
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
        function syncEndDateMin() {
            const startVal = $('#start_date').val();
            const $end = $('#end_date');
            if (startVal) {
                $end.attr('min', startVal);
                if ($end.val() && $end.val() < startVal) {
                    $end.val('');
                }
            } else {
                $end.removeAttr('min');
            }
        }

        syncEndDateMin();

        $('#start_date').on('change', function() {
            syncEndDateMin();
        });

        $('input, select, textarea').on('input change', function() {
            $(this).removeClass('is-invalid');
            let nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#' + nameAttr + '_error').html('');
            }
        });

        $('#editProjectForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let isValid = true;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            if (!$('#project_name').val().trim()) {
                $('#project_name_error').text('Project name is required.');
                $('#project_name').addClass('is-invalid');
                isValid = false;
            }

            const contractVal = $('#contract_value').val();
            if (contractVal !== '' && (isNaN(Number(contractVal)) || Number(contractVal) < 0)) {
                $('#contract_value_error').text('Contract value must be a valid non-negative amount.');
                $('#contract_value').addClass('is-invalid');
                isValid = false;
            }

            const startVal = $('#start_date').val();
            const endVal = $('#end_date').val();
            if (endVal && !startVal) {
                $('#start_date_error').text('Start date is required when an end date is specified.');
                $('#start_date').addClass('is-invalid');
                isValid = false;
            } else if (startVal && endVal && endVal < startVal) {
                $('#end_date_error').text('End date must be a date after or equal to start date.');
                $('#end_date').addClass('is-invalid');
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
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('ps.projects.update', $project->id) }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('ps.projects.index') }}";
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Update Project');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Update Project');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error updating project.');
                }
            });
        });
    });
</script>
@endsection