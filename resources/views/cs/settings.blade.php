@extends('shared.layouts.app')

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
                            <i class="bi bi-{{ $icon }} text-primary me-1" aria-hidden="true"></i>{{ $heading }}
                        </h1>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTableSearch" placeholder="Search {{ $label }}..." aria-label="Search {{ $heading }}">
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

                        <button type="button" class="btn view-page-action" id="addSetting">
                            <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add {{ $label }}
                        </button>
                    </div>
                </div>
            </header>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="settingsTable">
                        <thead>
                            <tr>
                                <th>{{ $label }} Name</th>
                                @if($hasShortName)
                                    <th>Short Name</th>
                                @endif
                                <th>Sorting</th>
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

@yield('settingTools')

<div class="modal fade" id="settingModal" tabindex="-1" aria-labelledby="settingTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="settingForm"
              class="modal-content"
              data-base="{{ route('cs.'.$resource.'.index') }}"
              data-has-short-name="{{ $hasShortName ? '1' : '0' }}"
              data-label="{{ $label }}"
              data-heading="{{ $heading }}"
              novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="settingTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="formError"></div>
                <label class="form-label" for="name">{{ $label }} Name *</label>
                <input class="form-control" id="name" name="name" required maxlength="{{ $nameLimit }}" pattern=".*\S.*">
                <div class="invalid-feedback"></div>
                @if($hasShortName)
                    <label class="form-label mt-3" for="short_name">Short Name *</label>
                    <input class="form-control" id="short_name" name="short_name" required maxlength="20" placeholder="Kg, Pcs, Bag, Sqft">
                    <div class="invalid-feedback"></div>
                @endif
                <div class="row mt-3">
                    <div class="col-6">
                        <label class="form-label" for="status">Status *</label>
                        <select class="form-select" name="status" id="status" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sorting">Sorting</label>
                        <input class="form-control" name="sorting" id="sorting" type="number" min="0" max="2147483647" step="1" value="0">
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function () {
    const form = $('#settingForm');
    const base = form.data('base');
    const hasShortName = String(form.data('has-short-name')) === '1';
    const label = String(form.data('label'));
    const heading = String(form.data('heading'));
    const modal = bootstrap.Modal.getOrCreateInstance('#settingModal');
    const headers = {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json'};
    let editing = null;

    function showAlert(container, message, failed = true) {
        clearTimeout(container.data('hideTimer'));
        const banner = $('<div class="alert alert-dismissible fade show" role="alert">')
            .addClass(failed ? 'alert-danger' : 'alert-success')
            .text(message)
            .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');

        container.empty().append(banner);
        const timer = setTimeout(() => bootstrap.Alert.getOrCreateInstance(banner[0]).close(), 3000);
        container.data('hideTimer', timer);
        banner.one('close.bs.alert', () => clearTimeout(timer));
    }

    function notice(message, failed = false) {
        showAlert($('#notice'), message, failed);
    }

    const columns = [{data: 'name', className: 'fw-bold'}];
    if (hasShortName) {
        columns.push({data: 'short_name', defaultContent: ''});
    }
    columns.push(
        {data: 'sorting', searchable: false},
        {data: 'status', searchable: false, className: 'text-center', render(value, type) {
            const active = Number(value) === 1;
            if (type !== 'display') return active ? 'Active' : 'Inactive';
            return '<div class="form-check form-switch d-flex justify-content-center mb-0">' +
                '<input class="form-check-input status-toggle" type="checkbox" aria-label="Active" ' +
                (active ? 'checked' : '') + '></div>';
        }},
        {data: null, searchable: false, orderable: false, className: 'text-center', render() {
            const circle = 'btn btn-sm rounded-circle d-inline-flex align-items-center justify-content-center';
            return `<div class="d-inline-flex align-items-center gap-2">
                <button type="button" class="${circle} btn-outline-primary edit" style="width:30px;height:30px" title="Edit" aria-label="Edit">
                    <i class="bi bi-pencil fs-6" aria-hidden="true"></i>
                </button>
                <button type="button" class="${circle} btn-outline-danger remove" style="width:30px;height:30px" title="Delete" aria-label="Delete">
                    <i class="bi bi-trash fs-6" aria-hidden="true"></i>
                </button>
            </div>`;
        }}
    );

    const table = $('#settingsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: base + '/datatable',
        dom: '<"d-none"B>rt<"d-flex flex-wrap justify-content-between align-items-center p-3 gap-2"lip>',
        buttons: ['excelHtml5', 'pdfHtml5'].map(extend => ({
            extend, title: heading, exportOptions: {columns: ':not(:last-child)', orthogonal: 'export'}
        })),
        order: [[hasShortName ? 2 : 1, 'asc'], [0, 'asc']],
        columns: columns
    });

    $('#customTableSearch').on('input', function () { table.search(this.value).draw(); });
    $('#customExcelBtn').on('click', () => table.button(0).trigger());
    $('#customPdfBtn').on('click', () => table.button(1).trigger());

    function clearErrors() {
        form.find('.is-invalid').removeClass('is-invalid');
        clearTimeout($('#formError').data('hideTimer'));
        $('#formError').empty();
    }

    function openForm(record = null) {
        editing = record?.id;
        form[0].reset();
        clearErrors();
        $('#settingTitle').text((editing ? 'Edit' : 'Add') + ' ' + label);
        if (record) {
            form.find('[name]').each(function () { $(this).val(record[this.name]); });
        }
        modal.show();
    }

    // Expose helpers for settingToolsScript if included separately
    window.csSettingsContext = { base, table, headers, notice };

    $('#addSetting').on('click', () => openForm());
    $('#settingsTable').on('click', '.edit', function () {
        const id = table.row($(this).closest('tr')).data().id;
        $.getJSON(base + '/edit/' + id).done(record => openForm(record))
            .fail(() => notice('Could not load this record.', true));
    });

    // Type ya change karte hi us field ka error hata dein
    form.on('input change', 'input, select', function () {
        $(this).removeClass('is-invalid').next('.invalid-feedback').text('');
    });

    form.on('submit', function (event) {
        event.preventDefault();
        clearErrors();

        // Client-side JS validation (server request bhejne se pehle)
        let isValid = true;
        const $name = $('#name');
        if (!$name.val().trim()) {
            $name.addClass('is-invalid').next('.invalid-feedback').text(label + ' Name is required.');
            isValid = false;
        }

        if (hasShortName) {
            const $shortName = $('#short_name');
            if (!$shortName.val().trim()) {
                $shortName.addClass('is-invalid').next('.invalid-feedback').text('Short Name is required.');
                isValid = false;
            }
        }

        const $status = $('#status');
        if ($status.val() === '' || $status.val() === null) {
            $status.addClass('is-invalid').next('.invalid-feedback').text('Status is required.');
            isValid = false;
        }

        if (!isValid) {
            form.find('.is-invalid').first().trigger('focus');
            return;
        }

        form.find('button').prop('disabled', true);
        $.ajax({
            headers, method: editing ? 'PUT' : 'POST',
            url: base + (editing ? '/update/' + editing : '/store'),
            data: form.serialize()
        }).done(() => {
            modal.hide();
            table.ajax.reload(null, !editing);
            notice(label + ' saved.');
        }).fail(xhr => {
            const errors = xhr.responseJSON?.errors;
            if (!errors) {
                showAlert($('#formError'), 'Could not save this record. Please try again.');
                return;
            }
            $.each(errors, (key, messages) => {
                $(form[0].elements.namedItem(key)).addClass('is-invalid').next('.invalid-feedback').text(messages[0]);
            });
        }).always(() => form.find('button').prop('disabled', false));
    });

    function changeRecord(control, deleting) {
        const id = table.row($(control).closest('tr')).data().id;
        if (deleting && !confirm('Delete this ' + label.toLowerCase() + '?')) return;
        control.disabled = true;
        $.ajax({
            headers, method: deleting ? 'DELETE' : 'POST',
            url: base + (deleting ? '/delete/' : '/toggle-status/') + id
        }).done(() => notice(deleting ? label + ' deleted.' : 'Status updated.'))
          .fail(() => notice('Could not change this record.', true))
          .always(() => {
              if (deleting && table.page() && table.rows().count() === 1) table.page('previous');
              table.ajax.reload(null, false);
          });
    }

    $('#settingsTable').on('change', '.status-toggle', function () { changeRecord(this, false); })
        .on('click', '.remove', function () { changeRecord(this, true); });
});
</script>
@hasSection('settingToolsScript')
<script>
$(function () {
    const { table, headers, notice } = window.csSettingsContext;
    @yield('settingToolsScript')
});
</script>
@endif
@endsection