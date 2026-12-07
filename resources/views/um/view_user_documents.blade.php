@extends('um.layouts.app')

@section('styles')
<style>
    .um-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .um-table-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 0 0 12px 0;
        overflow: hidden;
    }

    /* Inline Navbar Search */
    .um-nav-search {
        position: relative;
        width: 210px;
    }
    .um-nav-search i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .um-nav-search input {
        padding-left: 30px;
        padding-right: 10px;
        height: 32px;
        font-size: 0.8rem;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        transition: all 0.15s ease;
    }
    .um-nav-search input:focus {
        background: #ffffff;
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }

    /* Compact Export Pill Group */
    .um-export-group .btn {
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
    .um-export-group .btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Hide default DataTables top controls */
    #userDocumentsTable_wrapper .dt-buttons,
    #userDocumentsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    /* Clean Edge-to-Edge Table Polish */
    #userDocumentsTable {
        margin-top: 0 !important;
    }
    #userDocumentsTable thead th {
        background-color: #f8fafc;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    #userDocumentsTable tbody td {
        padding: 11px 14px;
        font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9;
    }
    #userDocumentsTable tbody tr:hover {
        background-color: #f8fafc;
    }
    #userDocumentsTable_wrapper .dataTables_info {
        font-size: 0.78rem;
        color: #64748b;
        padding: 12px 16px 0 16px;
    }
    #userDocumentsTable_wrapper .dataTables_paginate {
        padding: 8px 16px 0 16px;
    }

    /* Compact Modal Form Inputs */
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
    .um-doc-modal .modal-content {
        overflow: hidden;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
    }
    .um-doc-modal .modal-header,
    .um-doc-modal .modal-footer {
        padding: 8px 16px;
        border-color: #e2e8f0;
    }
    .um-doc-modal .modal-body {
        padding: 16px;
    }
    .um-doc-modal .input-floating-wrap {
        margin-top: 5px;
    }
    .um-doc-modal .input-floating-wrap .form-control,
    .um-doc-modal .input-floating-wrap .form-select {
        border-radius: 8px;
    }
    .um-doc-section-title {
        margin: 0 0 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e2e8f0;
        color: #1d3557;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.35px;
        text-transform: uppercase;
    }
    .um-doc-upload-field {
        height: 100%;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }
    .um-doc-upload-field .form-control {
        height: 36px;
        min-height: 36px;
        padding: 4px 8px;
        border-radius: 8px;
        font-size: 0.78rem;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .um-slim-bar,
    [data-theme="dark"] .um-table-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .um-nav-search input,
    [data-theme="dark"] .um-export-group .btn {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f1f5f9;
    }
    [data-theme="dark"] #userDocumentsTable thead th {
        background-color: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] #userDocumentsTable tbody td {
        border-color: rgba(255, 255, 255, 0.08);
    }
    [data-theme="dark"] .um-field-label {
        color: #cbd5e1;
    }
    [data-theme="dark"] .um-doc-modal .modal-content {
        background: var(--bs-body-bg);
        border-color: rgba(255, 255, 255, 0.14);
        color: #e2e8f0;
    }
    [data-theme="dark"] .um-doc-modal .modal-header,
    [data-theme="dark"] .um-doc-modal .modal-footer {
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .um-doc-modal .input-floating-wrap .form-label-joint {
        background: var(--bs-body-bg);
        color: #cbd5e1;
    }
    [data-theme="dark"] .um-doc-modal .input-floating-wrap .form-control,
    [data-theme="dark"] .um-doc-modal .input-floating-wrap .form-select,
    [data-theme="dark"] .um-doc-upload-field .form-control {
        background-color: #1e293b;
        border-color: #475569;
        color: #f1f5f9;
    }
    [data-theme="dark"] .um-doc-section-title {
        border-bottom-color: rgba(255, 255, 255, 0.12);
        color: #cbd5e1;
    }
    [data-theme="dark"] .um-doc-upload-field {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(255, 255, 255, 0.12);
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <div class="um-slim-bar shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 1.02rem;">
                            <i class="bi bi-file-earmark-text-fill text-primary me-1"></i>User Documents
                        </h5>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="um-nav-search">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control form-control-sm" id="customTableSearch" placeholder="Search user or doc...">
                        </div>

                        <div class="btn-group btn-group-sm um-export-group" role="group" aria-label="Export">
                            <button type="button" class="btn" id="customExcelBtn" title="Download Excel" style="border-radius: 8px 0 0 8px;">
                                <i class="bi bi-file-earmark-excel text-success"></i>
                                <span class="d-none d-sm-inline">Excel</span>
                            </button>
                            <button type="button" class="btn" id="customPdfBtn" title="Download PDF" style="border-radius: 0 8px 8px 0;">
                                <i class="bi bi-file-earmark-pdf text-danger"></i>
                                <span class="d-none d-sm-inline">PDF</span>
                            </button>
                        </div>

                        <button type="button" class="btn btn-sm px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addDocModal" style="height: 32px; display: inline-flex; align-items: center; background-color: #1d3557; color: #fff; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-plus-circle-fill me-1"></i>Upload Document
                        </button>
                    </div>
                </div>
            </div>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft um-table-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="userDocumentsTable">
                        <thead>
                            <tr>
                                <th>User Info</th>
                                <th>Document Type</th>
                                <th>Document Number</th>
                                <th class="text-center">Front Proof</th>
                                <th class="text-center">Back Proof</th>
                                <th class="text-center">Verified</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 1. ADD MODAL -->
<div class="modal fade" id="addDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg um-doc-modal">
            <form id="addDocForm" novalidate enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-light py-2 px-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-cloud-arrow-up-fill me-1 text-primary"></i>Upload User Document
                    </h6>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="um-doc-section-title"><i class="bi bi-card-text me-1"></i>Document Details</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="user_id" id="add_user_id" class="form-select" required>
                                    <option value="">Choose user...</option>
                                    @foreach($users as $user)
                                        @php
                                            $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'User');
                                            $phoneStr = $user->phone ? ' - ' . $user->phone : '';
                                        @endphp
                                        <option value="{{ $user->id }}">{{ $fullName }}{{ $phoneStr }}</option>
                                    @endforeach
                                </select>
                                <label for="add_user_id" class="form-label-joint">Select User*</label>
                            </div>
                            <small class="text-danger error d-block" id="add_user_id_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="document_type" id="add_document_type" class="form-select" required>
                                    <option value="">Choose document type...</option>
                                    @foreach($documentTypes as $key => $name)
                                        <option value="{{ $key }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <label for="add_document_type" class="form-label-joint">Document Type*</label>
                            </div>
                            <small class="text-danger error d-block" id="add_document_type_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="document_number" id="add_document_number" placeholder=" " required>
                                <label for="add_document_number" class="form-label-joint">Document Number*</label>
                            </div>
                            <small class="form-text text-muted" style="font-size: 0.72rem;">Example: Aadhaar or PAN number</small>
                            <small class="text-danger error d-block" id="add_document_number_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-6">
                            <div class="um-doc-upload-field">
                                <label for="add_document_front_path" class="um-field-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Front Image / PDF <span class="text-muted fw-normal">(Max 2MB)</span></label>
                                <input type="file" class="form-control form-control-sm" name="document_front_path" id="add_document_front_path" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <small class="text-danger error d-block" id="add_document_front_path_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-6">
                            <div class="um-doc-upload-field">
                                <label for="add_document_back_path" class="um-field-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Back Image / PDF <span class="text-muted fw-normal">(Optional, Max 2MB)</span></label>
                                <input type="file" class="form-control form-control-sm" name="document_back_path" id="add_document_back_path" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <small class="text-danger error d-block" id="add_document_back_path_error" style="font-size: 0.72rem;"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-sm px-4 fw-bold" id="saveDocBtn" style="background-color: #1d3557; color: #fff; border-radius: 8px;">Upload Document</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. EDIT MODAL -->
<div class="modal fade" id="editDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg um-doc-modal">
            <form id="editDocForm" novalidate enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_doc_id">
                <div class="modal-header bg-light py-2 px-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-pencil-square me-1 text-primary"></i>Edit User Document
                    </h6>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="um-doc-section-title"><i class="bi bi-card-text me-1"></i>Document Details</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="user_id" id="edit_user_id" class="form-select" required>
                                    <option value="">Choose user...</option>
                                    @foreach($users as $user)
                                        @php
                                            $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'User');
                                            $phoneStr = $user->phone ? ' - ' . $user->phone : '';
                                        @endphp
                                        <option value="{{ $user->id }}">{{ $fullName }}{{ $phoneStr }}</option>
                                    @endforeach
                                </select>
                                <label for="edit_user_id" class="form-label-joint">Select User*</label>
                            </div>
                            <small class="text-danger error d-block" id="edit_user_id_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="document_type" id="edit_document_type" class="form-select" required>
                                    <option value="">Choose document type...</option>
                                    @foreach($documentTypes as $key => $name)
                                        <option value="{{ $key }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <label for="edit_document_type" class="form-label-joint">Document Type*</label>
                            </div>
                            <small class="text-danger error d-block" id="edit_document_type_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="document_number" id="edit_document_number" placeholder=" " required>
                                <label for="edit_document_number" class="form-label-joint">Document Number*</label>
                            </div>
                            <small class="form-text text-muted" style="font-size: 0.72rem;">Enter document number</small>
                            <small class="text-danger error d-block" id="edit_document_number_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-6">
                            <div class="um-doc-upload-field">
                                <label for="edit_document_front_path" class="um-field-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Update Front Proof <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="file" class="form-control form-control-sm" name="document_front_path" id="edit_document_front_path" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <small class="text-danger error d-block" id="edit_document_front_path_error" style="font-size: 0.72rem;"></small>
                        </div>

                        <div class="col-md-6">
                            <div class="um-doc-upload-field">
                                <label for="edit_document_back_path" class="um-field-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Update Back Proof <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="file" class="form-control form-control-sm" name="document_back_path" id="edit_document_back_path" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <small class="text-danger error d-block" id="edit_document_back_path_error" style="font-size: 0.72rem;"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-sm px-4 fw-bold" id="updateDocBtn" style="background-color: #1d3557; color: #fff; border-radius: 8px;">Update Document</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. DELETE MODAL -->
<div class="modal fade" id="deleteDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Delete Document?</h5>
                <p class="text-muted small mb-3">This document record will be deleted permanently.</p>
                <input type="hidden" id="delete_doc_id">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3 fw-semibold" id="confirmDeleteDocBtn" style="border-radius: 8px;">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let docsTable;

    $(document).ready(function() {
        docsTable = $('#userDocumentsTable').DataTable({
            processing: true,
            serverSide: true,
            language: {
                emptyTable: `
                    <div class="py-4 text-center">
                        <i class="bi bi-file-earmark-x text-muted d-block mb-2" style="font-size: 28px;"></i>
                        <div class="fw-bold text-dark mb-1">No documents uploaded yet</div>
                        <button type="button" class="btn btn-sm px-3 mt-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDocModal" style="background-color: #1d3557; color: #fff; border-radius: 8px;">
                            <i class="bi bi-plus-lg me-1"></i>Upload Document
                        </button>
                    </div>`,
                zeroRecords: `
                    <div class="py-3 text-center text-muted">
                        No matching documents found.
                    </div>`
            },
            ajax: {
                url: "{{ route('um.user-documents.datatable') }}",
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [
                { data: 'user_info', name: 'user_id' },
                { data: 'doc_type_name', name: 'document_type' },
                { data: 'doc_number', name: 'document_number' },
                { data: 'front_proof', name: 'document_front_path', className: 'text-center', orderable: false, searchable: false },
                { data: 'back_proof', name: 'document_back_path', className: 'text-center', orderable: false, searchable: false },
                { data: 'status_badge', name: 'is_verified', className: 'text-center', orderable: false, searchable: false },
                { data: 'action', name: 'action', className: 'text-center', orderable: false, searchable: false }
            ]
        });

        // Custom Navbar Search -> DataTable Search
        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                docsTable.search(val).draw();
            }, 250);
        });

        // Custom Navbar Excel & PDF Triggers
        $('#customExcelBtn').on('click', function() {
            docsTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('um.user-documents.export.pdf') }}";
        });

        // Clear error on input change
        $('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            let nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#add_' + nameAttr + '_error').html('');
                $('#edit_' + nameAttr + '_error').html('');
            }
        });

        // Add Form Submit with File Upload
        $('#addDocForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let formData = new FormData(this);
            let btn = $('#saveDocBtn');
            btn.prop('disabled', true).text('Uploading...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('um.user-documents.store') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Upload Document');
                    $('#addDocModal').modal('hide');
                    $('#addDocForm')[0].reset();
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    docsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Upload Document');
                    formValidation.requestError(form, xhr, 'Error uploading document.');
                }
            });
        });

        // Open Edit Modal
        $(document).on('click', '.editDocBtn', function() {
            $('#edit_doc_id').val($(this).data('id'));
            $('#edit_user_id').val($(this).data('user_id'));
            $('#edit_document_type').val($(this).data('doctype'));
            $('#edit_document_number').val($(this).data('docnum'));
            $('#edit_document_front_path').val('');
            $('#edit_document_back_path').val('');
            $('#editDocModal').modal('show');
        });

        // Edit Form Submit with File Upload
        $('#editDocForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let id = $('#edit_doc_id').val();
            let formData = new FormData(this);
            let btn = $('#updateDocBtn');
            btn.prop('disabled', true).text('Updating...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ url('um/user-documents/update') }}/" + id,
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Update Document');
                    $('#editDocModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    docsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update Document');
                    formValidation.requestError(form, xhr, 'Error updating document.');
                }
            });
        });

        // Status Verification Toggle
        $(document).on('change', '.verify-toggle', function() {
            let toggle = $(this);
            let id = toggle.data('id');
            let is_verified = toggle.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('um.user-documents.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    is_verified: is_verified,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    docsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    toggle.prop('checked', !is_verified);
                    formValidation.requestError(document.getElementById('userDocumentsTable').closest('.card-soft'), xhr, 'Error updating status.');
                }
            });
        });

        // Open Delete Modal
        $(document).on('click', '.deleteDocBtn', function() {
            $('#delete_doc_id').val($(this).data('id'));
            $('#deleteDocModal').modal('show');
        });

        // Confirm Delete
        $('#confirmDeleteDocBtn').on('click', function() {
            let id = $('#delete_doc_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('um/user-documents/delete') }}/" + id,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteDocModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    docsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(document.getElementById('deleteDocModal'), xhr, 'Error deleting record.');
                }
            });
        });
    });
</script>
@endsection