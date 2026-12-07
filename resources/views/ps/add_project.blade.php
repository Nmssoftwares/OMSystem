@extends('ps.layouts.app')

@section('content')
@include('ps.project_form_styles')

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative ps-project-form-card">
                <form id="addProjectForm" novalidate>
                    @csrf

                    <div class="section-title mt-0 mb-3 fw-bold text-dark d-flex justify-content-between align-items-center ps-project-form-heading" style="font-size: 15px;">
                        <span><i class="bi bi-kanban-fill text-primary me-1"></i>Project Details</span>
                        <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 30px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-arrow-left me-1"></i>Back to Projects
                        </a>
                    </div>

                    @include('ps.project_form_fields', ['project' => null])

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-danger px-4 py-2" id="clearBtn" style="border-radius: 6px; font-weight: 600; font-size: 13px;">CLEAR</button>
                        <button type="submit" class="btn px-5 py-2" id="saveBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                            <i class="bi bi-check-circle-fill me-1"></i>SAVE PROJECT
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

        $('#addProjectForm').on('submit', function(e) {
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

            const btn = $('#saveBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('ps.projects.store') }}",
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
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>SAVE PROJECT');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>SAVE PROJECT');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error creating project.');
                }
            });
        });

        $('#clearBtn').on('click', function() {
            $('#addProjectForm')[0].reset();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
        });
    });
</script>
@endsection