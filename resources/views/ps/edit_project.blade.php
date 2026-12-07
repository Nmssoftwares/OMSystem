@extends('ps.layouts.app')

@section('content')
<style>
    .ps-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .ps-form-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 16px 18px;
    }
    .ps-sec-title {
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
    .ps-field-label {
        font-size: 0.73rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 3px;
        display: block;
    }
    .ps-input-sm {
        height: 34px;
        font-size: 0.82rem;
        border-radius: 8px;
        border-color: #cbd5e1;
    }
    .ps-textarea-sm {
        font-size: 0.82rem;
        border-radius: 8px;
        border-color: #cbd5e1;
    }
    .ps-input-sm:focus,
    .ps-textarea-sm:focus {
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }
    .ps-err-msg {
        font-size: 0.72rem;
        min-height: 0;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .ps-slim-bar,
    [data-theme="dark"] .ps-form-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .ps-sec-title {
        color: #e2e8f0;
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }
    [data-theme="dark"] .ps-field-label {
        color: #cbd5e1;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Compact Top Bar -->
            <div class="ps-slim-bar shadow-sm mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-dark mb-0" style="font-size: 1rem;">
                        <i class="bi bi-pencil-square text-primary me-1"></i>Edit Project / Site
                    </h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                        {{ $project->project_name }}
                    </span>
                </div>
                <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 30px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                    <i class="bi bi-arrow-left me-1"></i>Back to Projects
                </a>
            </div>

            <!-- Compact Form Card -->
            <div class="ps-form-card shadow-sm position-relative">
                <form id="editProjectForm" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="ps-sec-title">
                        <span><i class="bi bi-kanban-fill text-primary me-1"></i>Edit Project Information</span>
                        <small class="text-muted fw-normal" style="font-size: 0.72rem; text-transform: none;">* Required fields</small>
                    </div>

                    <!-- 4-Column Compact Grid (2 Rows + Full-Width Address) -->
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6 col-md-3">
                            <label for="project_name" class="ps-field-label">Project Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm ps-input-sm" id="project_name" name="project_name" placeholder="Enter project name" value="{{ $project->project_name }}" required>
                            <small class="text-danger error ps-err-msg d-block" id="project_name_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="project_label" class="ps-field-label">Project Code / Label</label>
                            <input type="text" class="form-control form-control-sm ps-input-sm" id="project_label" name="project_label" placeholder="e.g. GM" value="{{ $project->project_label }}">
                            <small class="text-danger error ps-err-msg d-block" id="project_label_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="project_type_id" class="ps-field-label">Project Type</label>
                            <select name="project_type_id" id="project_type_id" class="form-select form-select-sm ps-input-sm">
                                <option value="">Select Project Type</option>
                                @foreach($projectTypes as $type)
                                    <option value="{{ $type->id }}" {{ $project->project_type_id == $type->id ? 'selected' : '' }}>
                                        {{ $type->type_name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-danger error ps-err-msg d-block" id="project_type_id_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="status" class="ps-field-label">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-select form-select-sm ps-input-sm" required>
                                <option value="1" {{ $project->status == 1 ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ $project->status == 0 ? 'selected' : '' }}>Inactive / On Hold</option>
                            </select>
                            <small class="text-danger error ps-err-msg d-block" id="status_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="owner_name" class="ps-field-label">Client / Owner Name</label>
                            <input type="text" class="form-control form-control-sm ps-input-sm" id="owner_name" name="owner_name" placeholder="Enter owner name" value="{{ $project->owner_name }}">
                            <small class="text-danger error ps-err-msg d-block" id="owner_name_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="owner_label" class="ps-field-label">Owner Code / Reference</label>
                            <input type="text" class="form-control form-control-sm ps-input-sm" id="owner_label" name="owner_label" placeholder="Reference code" value="{{ $project->owner_label }}">
                            <small class="text-danger error ps-err-msg d-block" id="owner_label_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="start_date" class="ps-field-label">Start Date</label>
                            <input type="date" class="form-control form-control-sm ps-input-sm" id="start_date" name="start_date" onkeydown="return false;" onpaste="return false" autocomplete="off" value="{{ $project->start_date }}">
                            <small class="text-danger error ps-err-msg d-block" id="start_date_error"></small>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="end_date" class="ps-field-label">Estimated End Date</label>
                            <input type="date" class="form-control form-control-sm ps-input-sm" id="end_date" name="end_date" onkeydown="return false;" onpaste="return false" autocomplete="off" value="{{ $project->end_date }}">
                            <small class="text-danger error ps-err-msg d-block" id="end_date_error"></small>
                        </div>

                        <div class="col-12">
                            <label for="project_address" class="ps-field-label">Site Address</label>
                            <textarea class="form-control form-control-sm ps-textarea-sm" id="project_address" name="project_address" rows="2" placeholder="Enter full site address...">{{ $project->project_address }}</textarea>
                            <small class="text-danger error ps-err-msg d-block" id="project_address_error"></small>
                        </div>
                    </div>

                    <!-- Compact Footer Actions -->
                    <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top">
                        <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-danger btn-sm px-3 fw-semibold" style="border-radius: 8px; font-size: 0.8rem; text-decoration: none;">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-sm px-4 py-2 fw-bold shadow-sm" id="updateBtn" style="background-color: #1d3557; color: #fff; border: none; border-radius: 8px; font-size: 0.82rem;">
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