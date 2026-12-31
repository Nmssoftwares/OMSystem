@extends('shared.layouts.app')

@section('styles')
    @include('cb.partials.letterhead_styles')
@endsection

@section('content')
<div id="notice"></div>
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-file-earmark-text text-primary me-1" aria-hidden="true"></i>Letterpads
                        </h1>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTableSearch" placeholder="Search Letterpad..." aria-label="Search Letterpads">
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

                        <button type="button" class="btn view-page-action" id="addLetterpad">
                            <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Letterpad
                        </button>
                    </div>
                </div>
            </header>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="letterpadsTable">
                        <thead>
                            <tr>
                                <th>Name</th><th>Title</th><th>Mobile No. 1</th><th>PAN No.</th>
                                <th class="text-center">Status</th><th class="text-center">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="deleteLetterpadModal" tabindex="-1" aria-labelledby="deleteLetterpadTitle"
    aria-describedby="deleteLetterpadMessage" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" style="--dialog-width: 23rem">
        <div class="modal-content shadow">
            <div class="modal-body text-center pt-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger-emphasis mb-3"
                    style="width:48px;height:48px" aria-hidden="true">
                    <i class="bi bi-trash3 fs-5"></i>
                </span>
                <h2 class="modal-title mb-2" id="deleteLetterpadTitle">Delete Letterpad?</h2>
                <p class="text-body-secondary mb-0" id="deleteLetterpadMessage">Delete this letterpad and its logo? This action cannot be undone.</p>
            </div>
            <div class="modal-footer justify-content-center gap-2">
                <button type="button" id="cancelLetterpadDelete" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmLetterpadDelete" class="btn btn-danger">
                    <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true"></span>
                    <span data-caption>Yes, Delete</span>
                </button>
            </div>
        </div>
    </div>
</div>

@include('cb.partials.bill_selection')
@include('cb.partials.letterpad_editor')

<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewTitle">Letterpad Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <article class="letter-paper" data-bs-theme="light">
                    <div class="letter-sheet">
                        @include('cb.partials.letterhead')
                        <div class="bill-outline" aria-hidden="true">
                            <div class="bill-caption">INVOICE</div>
                            <div class="bill-fields">
                                <span>BILL NO:</span>
                                <span>BILL DATE:</span>
                                <span>TO:</span>
                                <span>ADD:</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@stack('billingScripts')
<script>
$(function () {
    @include('cb.partials.letterpad_scripts')
    const preview = bootstrap.Modal.getOrCreateInstance('#previewModal');

    const table = $('#letterpadsTable').DataTable({
        processing: true, serverSide: true,
        ajax: {url: base + '/datatable', error: () => notice('Could not load letterpads.', true)},
        dom: '<"d-none"B>rt<"d-flex flex-wrap justify-content-between align-items-center p-3 gap-2"lip>',
        buttons: ['excelHtml5', 'pdfHtml5'].map(extend => ({
            extend, title: 'Letterpads', exportOptions: {columns: [0,1,2,3,4], orthogonal: 'export'}
        })),
        order: [[0, 'asc']],
        columns: [
            {data: 'name', className: 'fw-bold'}, {data: 'title'},
            {data: 'mobile_primary'}, {data: 'pan_no', defaultContent: ''},
            {data: 'status', searchable: false, className: 'text-center', render(value, type) {
                const active = Number(value) === 1;
                if (type !== 'display') return active ? 'Active' : 'Inactive';
                return '<div class="form-check form-switch d-flex justify-content-center mb-0">' +
                    '<input class="form-check-input status-toggle" type="checkbox" aria-label="Active" ' +
                    (active ? 'checked' : '') + '></div>';
            }},
            {data: null, orderable: false, searchable: false, className: 'text-center text-nowrap', render() {
                const circle = 'btn btn-sm rounded-circle d-inline-flex align-items-center justify-content-center p-0';
                return `<div class="d-inline-flex gap-2 align-middle">
                    <button type="button" class="${circle} btn-outline-primary preview" style="width:32px;height:32px" title="View Preview" aria-label="View Preview">
                        <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="${circle} btn-outline-primary edit" style="width:32px;height:32px" title="Edit" aria-label="Edit">
                        <i class="bi bi-pencil fs-6" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="${circle} btn-outline-danger remove" style="width:32px;height:32px" title="Delete" aria-label="Delete">
                        <i class="bi bi-trash fs-6" aria-hidden="true"></i>
                    </button>
                </div>`;
            }}
        ]
    });

    $('#customTableSearch').on('input', function () { table.search(this.value).draw(); });
    $('#customExcelBtn').on('click', () => table.button(0).trigger());
    $('#customPdfBtn').on('click', () => table.button(1).trigger());

    function showPreview(row) {
        renderLetterhead(row);
        preview.show();
    }

    function letterpadSaved() {
        table.ajax.reload(null, false);
        notice('Letterpad saved.');
    }

    $('#letterpadsTable').on('click', '.edit, .preview', function () {
        const id = table.row($(this).closest('tr')).data().id;
        $.getJSON(base + '/show/' + id)
            .done(row => $(this).hasClass('edit') ? openEditor(row) : showPreview(row))
            .fail(() => notice('Could not load this letterpad.', true));
    });

    function changeRecord(control, deleting, id = table.row($(control).closest('tr')).data().id) {
        control.disabled = true;
        return $.ajax({
            headers, method: deleting ? 'DELETE' : 'POST',
            url: base + (deleting ? '/delete/' : '/toggle-status/') + id
        }).done(() => notice(deleting ? 'Letterpad deleted.' : 'Status updated.'))
          .fail(xhr => notice(xhr.status === 409 ? xhr.responseJSON.message : 'Could not change this letterpad.', true))
          .always(() => {
              if (deleting && table.page() && table.rows().count() === 1) table.page('previous');
              table.ajax.reload(null, false);
          });
    }

    const deleteDialog = document.getElementById('deleteLetterpadModal');
    const deleteModal = bootstrap.Modal.getOrCreateInstance(deleteDialog);
    const cancelDelete = document.getElementById('cancelLetterpadDelete');
    const confirmDelete = document.getElementById('confirmLetterpadDelete');
    let pendingDelete = null;

    deleteDialog.addEventListener('shown.bs.modal', () => {
        confirmDelete.disabled = false;
        cancelDelete.focus();
    });
    deleteDialog.addEventListener('hide.bs.modal', event => {
        if (cancelDelete.disabled) event.preventDefault();
    });
    deleteDialog.addEventListener('hidden.bs.modal', () => {
        if (pendingDelete?.control.isConnected && !pendingDelete.control.disabled) {
            pendingDelete.control.focus();
        }
        pendingDelete = null;
    });
    confirmDelete.addEventListener('click', () => {
        if (!pendingDelete || confirmDelete.disabled) return;
        confirmDelete.disabled = cancelDelete.disabled = true;
        confirmDelete.setAttribute('aria-busy', 'true');
        confirmDelete.querySelector('.spinner-border').classList.remove('d-none');
        confirmDelete.querySelector('[data-caption]').textContent = 'Deleting…';
        changeRecord(pendingDelete.control, true, pendingDelete.id).always(() => {
            cancelDelete.disabled = false;
            confirmDelete.removeAttribute('aria-busy');
            confirmDelete.querySelector('.spinner-border').classList.add('d-none');
            confirmDelete.querySelector('[data-caption]').textContent = 'Yes, Delete';
            deleteModal.hide();
        });
    });

    $('#letterpadsTable').on('change', '.status-toggle', function () { changeRecord(this, false); })
        .on('click', '.remove', function () {
            pendingDelete = {control: this, id: table.row($(this).closest('tr')).data().id};
            confirmDelete.disabled = true;
            deleteModal.show();
        });
});
</script>
@endsection
