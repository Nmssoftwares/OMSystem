@extends('ps.layouts.app')

@section('content')
<style>
    .ps-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .ps-table-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 0 0 12px 0;
        overflow: hidden;
    }

    /* Inline Navbar Search */
    .ps-nav-search {
        position: relative;
        width: 215px;
        max-width: 100%;
    }
    .ps-nav-search i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .ps-nav-search input {
        padding-left: 30px;
        padding-right: 10px;
        height: 32px;
        font-size: 0.8rem;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        transition: all 0.15s ease;
    }
    .ps-nav-search input:focus {
        background: #ffffff;
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }

    /* Compact Export Pill Group */
    .ps-export-group .btn {
        height: 32px;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border-color: #cbd5e1;
        background: #ffffff;
        color: #334155;
    }
    .ps-export-group .btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Hide default DataTables top controls */
    #projectsTable_wrapper .dt-buttons,
    #projectsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    /* Edge-to-Edge Table Polish */
    #projectsTable {
        margin-top: 0 !important;
    }
    #projectsTable thead th {
        background-color: #f8fafc;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    #projectsTable tbody td {
        padding: 11px 14px;
        font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9;
    }
    #projectsTable tbody tr:hover {
        background-color: #f8fafc;
    }
    #projectsTable tbody tr:last-child td {
        border-bottom: none;
    }
    #projectsTable_wrapper .dataTables_info {
        font-size: 0.78rem;
        color: #64748b;
        padding: 12px 16px 0 16px;
    }
    #projectsTable_wrapper .dataTables_paginate {
        padding: 8px 16px 0 16px;
    }
    #projectsTable_wrapper .page-link {
        border-radius: 8px !important;
        margin: 0 2px;
        font-size: 0.78rem;
        font-weight: 600;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .ps-slim-bar,
    [data-theme="dark"] .ps-table-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .ps-nav-search input,
    [data-theme="dark"] .ps-export-group .btn {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f1f5f9;
    }
    [data-theme="dark"] .ps-slim-bar .text-dark,
    [data-theme="dark"] .ps-table-card .text-dark {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] .ps-nav-search input::placeholder {
        color: #94a3b8;
    }
    [data-theme="dark"] .ps-nav-search input:focus {
        background: #1e293b;
        border-color: #6b8eb5;
        box-shadow: 0 0 0 3px rgba(107, 142, 181, 0.2);
    }
    [data-theme="dark"] .ps-export-group .btn:hover {
        background: #334155;
        color: #ffffff;
    }
    [data-theme="dark"] #projectsTable thead th {
        background-color: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] #projectsTable tbody td,
    [data-theme="dark"] #projectsTable tbody tr {
        color: #e2e8f0;
        border-color: rgba(255, 255, 255, 0.08);
    }
    [data-theme="dark"] #projectsTable tbody tr:hover > * {
        background-color: rgba(255, 255, 255, 0.05);
        color: #f8fafc;
    }
    [data-theme="dark"] #projectsTable_wrapper .dataTables_info,
    [data-theme="dark"] #projectsTable_wrapper .dataTables_empty {
        color: #cbd5e1;
    }
    [data-theme="dark"] #projectsTable_wrapper .page-link {
        background-color: #1e293b;
        border-color: #475569;
        color: #e2e8f0;
    }
    [data-theme="dark"] #projectsTable_wrapper .page-item.active .page-link {
        background-color: #1d3557;
        border-color: #1d3557;
        color: #ffffff;
    }
    [data-theme="dark"] #deleteProjectModal .modal-content {
        background: var(--bs-body-bg);
        color: #e2e8f0;
    }
    [data-theme="dark"] #deleteProjectModal .modal-title {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] #deleteProjectModal .modal-header,
    [data-theme="dark"] #deleteProjectModal .modal-footer {
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] #deleteProjectModal .modal-body p {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] #deleteProjectModal .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-building-fill text-primary me-1"></i>Projects / Sites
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
                                    <i class="bi bi-file-earmark-excel text-success"></i>
                                    <span class="d-none d-sm-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customPdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    <span class="d-none d-sm-inline">PDF</span>
                                </button>
                            </div>
                        </div>
                        <a href="{{ route('ps.projects.create') }}" class="btn view-page-action" title="Add Project" aria-label="Add Project"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Project</a>
                    </div>
                </div>
            </header>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft ps-table-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="projectsTable">
                        <thead>
                            <tr>
                                <th>Project Name</th>
                                <th>Owner Name</th>
                                <th>Project Type</th>
                                <th>Address</th>
                                <th>Timeline</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header py-2 px-3">
                <h6 class="modal-title fw-bold text-dark mb-0">
                    <i class="bi bi-exclamation-circle-fill text-danger me-1"></i>Delete Project?
                </h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-2 px-3">
                <p class="text-muted small mb-0">This project will be deleted permanently.</p>
                <input type="hidden" id="delete_project_id">
            </div>
            <div class="modal-footer py-2 px-3">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-3 fw-semibold" id="confirmDeleteBtn" style="border-radius: 8px;">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    let projectsTable;

    $(document).ready(function() {
        const createUrl = "{{ route('ps.projects.create') }}";

        projectsTable = $('#projectsTable').DataTable({
            processing: true,
            serverSide: true,
            language: {
                emptyTable: `
                    <div class="py-4 text-center">
                        <i class="bi bi-building-x text-muted d-block mb-2" style="font-size: 28px;"></i>
                        <div class="fw-bold text-dark mb-1">No projects found yet</div>
                        <a href="${createUrl}" class="btn btn-sm px-3 mt-2 fw-semibold" style="background-color: #1d3557; color: #fff; border-radius: 8px;">
                            <i class="bi bi-plus-lg me-1"></i>Add Project
                        </a>
                    </div>`,
                zeroRecords: `
                    <div class="py-3 text-center text-muted">
                        No matching projects found.
                    </div>`
            },
            ajax: {
                url: "{{ route('ps.projects.datatable') }}",
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [
                { data: 'project_info', name: 'project_name' },
                { data: 'owner_info', name: 'owner_name' },
                { data: 'project_type_col', name: 'project_type' },
                { data: 'address_col', name: 'project_address' },
                { data: 'timeline', name: 'start_date' },
                { data: 'status_badge', name: 'status', className: 'text-center' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
            ]
        });

        // Custom Navbar Search -> DataTable Search
        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                projectsTable.search(val).draw();
            }, 250);
        });

        // Custom Navbar Excel & PDF Triggers
        $('#customExcelBtn').on('click', function() {
            projectsTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('ps.projects.export.pdf') }}";
        });

        // 1. Open Delete Modal on Delete Button Click
        $(document).on('click', '.deleteProjectBtn', function() {
            let projectId = $(this).data('id');
            $('#delete_project_id').val(projectId);
            $('#deleteProjectModal').modal('show');
        });

        // 2. Confirm Delete AJAX Request
        $('#confirmDeleteBtn').on('click', function() {
            let projectId = $('#delete_project_id').val();
            let btn = $(this);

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
                    } else {
                        formValidation.formError(document.getElementById('projectsTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(document.getElementById('deleteProjectModal'), xhr, 'Error deleting project.');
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
                    formValidation.requestError(document.getElementById('projectsTable').closest('.card-soft'), xhr, 'Error updating status.');
                }
            });
        });
    });
</script>
@endsection