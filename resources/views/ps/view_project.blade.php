@extends('shared.layouts.app')

@section('styles')
<style>
    #projectsTable .project-actions > .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 50%;
    }
    #projectsTable .project-bill-count {
        position: absolute;
        top: -5px;
        right: -4px;
        min-width: 16px;
        padding: 2px 4px;
        font-size: 10px;
        line-height: 1.1;
        border: 1px solid var(--bs-body-bg);
        pointer-events: none;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-building text-primary me-1" aria-hidden="true"></i>Projects / Sites
                        </h1>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTableSearch" placeholder="Search project or owner..." aria-label="Search projects or owners">
                            </div>

                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
                                <button type="button" class="btn" id="customExcelBtn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customPdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">PDF</span>
                                </button>
                            </div>
                        </div>
                        <a href="{{ route('ps.projects.create') }}" class="btn view-page-action" title="Add Project" aria-label="Add Project">
                            <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Project
                        </a>
                    </div>
                </div>
            </header>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="projectsTable">
                        <thead>
                            <tr>
                                <th>Project Name</th>
                                <th>Owner Name</th>
                                <th>Project Type</th>
                                <th>Site Incharge</th>
                                <th>Contract Value (₹)</th>
                                <th>Address</th>
                                <th>Timeline</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="min-width: 176px">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteProjectModal" tabindex="-1" aria-labelledby="deleteProjectModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteProjectModalTitle">Delete Project?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This project will be deleted permanently.</p>
                <input type="hidden" id="delete_project_id">
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let projectsTable;

    $(document).ready(function() {
        projectsTable = $('#projectsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('ps.projects.datatable') }}",
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7],
                    format: {
                        body: function(data, row, column) {
                            if (column === 7) {
                                return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                            }
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'project_info',
                    name: 'project_name'
                },
                {
                    data: 'owner_info',
                    name: 'owner_name'
                },
                {
                    data: 'project_type_col',
                    name: 'project_type'
                },
                {
                    data: 'site_incharge_col',
                    name: 'site_incharge_id'
                },
                {
                    data: 'contract_value_col',
                    name: 'contract_value'
                },
                {
                    data: 'address_col',
                    name: 'project_address'
                },
                {
                    data: 'timeline',
                    name: 'start_date'
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    className: 'text-center'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center text-nowrap'
                }
            ]
        });

        if (window.OmsTableUI) {
            OmsTableUI.bindSearch(projectsTable);
            OmsTableUI.bindExcel(projectsTable);
            OmsTableUI.bindPdf("{{ route('ps.projects.export.pdf') }}");
        } else {
            let searchTimer;
            $('#customTableSearch').on('keyup input', function() {
                const val = $(this).val();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    projectsTable.search(val).draw();
                }, 250);
            });

            $('#customExcelBtn').on('click', function() {
                projectsTable.button('.buttons-excel').trigger();
            });

            $('#customPdfBtn').on('click', function() {
                window.location.href = "{{ route('ps.projects.export.pdf') }}";
            });
        }

        // 1. Open Delete Modal on Delete Button Click
        $(document).on('click', '.deleteProjectBtn', function() {
            const modalEl = document.getElementById('deleteProjectModal');
            let projectId = $(this).data('id');
            $('#delete_project_id').val(projectId);
            $('#confirmDeleteBtn').prop('disabled', false).text('Yes, Delete');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(modalEl);
            }
            $('#deleteProjectModal').modal('show');
        });

        // 2. Confirm Delete AJAX Request
        $('#confirmDeleteBtn').on('click', function() {
            const modalEl = document.getElementById('deleteProjectModal');
            let projectId = $('#delete_project_id').val();
            let btn = $(this);

            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(modalEl);
            }

            btn.prop('disabled', true).text('Deleting...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ url('ps/projects/delete') }}/" + projectId,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    $('#deleteProjectModal').modal('hide');

                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        projectsTable.ajax.reload(null, false);
                    } else if (typeof formValidation !== 'undefined') {
                        formValidation.formError(document.getElementById('projectsTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(modalEl, xhr, 'Error deleting project.');
                    }
                }
            });
        });

        // Status Toggle AJAX Handler
        $(document).on('change', '.status-toggle', function() {
            let toggle = $(this);
            let id = toggle.data('id');
            let status = toggle.is(':checked') ? 1 : 0;

            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('ps.projects.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    $('#nms-loader-overlay').removeClass('active');
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        projectsTable.ajax.reload(null, false);
                    }
                },
                error: function(xhr) {
                    $('#nms-loader-overlay').removeClass('active');
                    toggle.prop('checked', !status);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('projectsTable').closest('.card-soft'), xhr, 'Error updating status.');
                    }
                }
            });
        });
    });
</script>
@endsection