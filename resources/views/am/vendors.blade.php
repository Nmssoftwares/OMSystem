@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-building-gear text-primary me-1" aria-hidden="true"></i>Vendors (Purchase &amp; Repair)
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-page-tools" data-am-table-toolbar>
                        <x-am.table-filter id="am-vendors-filter" label="Filter Vendors">
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-vendors-type-filter">Filter by Type</label>
                            <select class="form-select mb-2" id="am-vendors-type-filter" data-am-report-filter="vendor_type">
                                <option value="">All Types</option>
                                @foreach($vendorTypes ?? [] as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-vendors-status-filter">Filter by Status</label>
                            <select class="form-select" id="am-vendors-status-filter" data-am-report-filter="status">
                                <option value="">All Statuses</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </x-am.table-filter>
                    </div>
                    <button type="button" class="btn view-page-action" id="am-open-add-vendor-btn">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Vendor
                    </button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="am-vendors-table">
                        <thead>
                            <tr>
                                <th>Vendor</th>
                                <th>Type</th>
                                <th>Contact</th>
                                <th class="text-end">Balance Due</th>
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

<!-- Add / Edit Vendor Modal -->
<div class="modal fade" id="am-vendor-modal" tabindex="-1" aria-labelledby="am-vendor-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="am-vendor-form" novalidate>
                @csrf
                <input type="hidden" id="am-vendor-method" name="_method" value="POST">
                <input type="hidden" id="am-vendor-id">

                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary" style="width: 36px; height: 36px;">
                            <i class="bi bi-shop fs-5" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="am-vendor-modal-title">Add Vendor</h5>
                            <small class="text-muted">Manage supplier or repair workshop details</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-3 p-md-4">
                    <!-- Section 1: Basic Information -->
                    <div class="small fw-bold text-uppercase text-muted mb-2">Basic Information</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-name">Vendor / Shop Name*</label>
                            <input type="text" class="form-control" name="vendor_name" id="am-vendor-name" maxlength="150" placeholder="e.g. Sharma Hardware / City Motor Works" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-code">Vendor Code</label>
                            <input type="text" class="form-control" name="vendor_code" id="am-vendor-code" maxlength="60" placeholder="e.g. VND-01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-type">Vendor Type*</label>
                            <select class="form-select" name="vendor_type" id="am-vendor-type" required>
                                @foreach($vendorTypes ?? [] as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Section 2: Contact Details -->
                    <div class="small fw-bold text-uppercase text-muted mb-2">Contact Details</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-contact-person">Contact Person</label>
                            <input type="text" class="form-control" name="contact_person" id="am-vendor-contact-person" maxlength="120" placeholder="Name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-phone">Phone</label>
                            <input type="text" class="form-control" name="phone" id="am-vendor-phone" maxlength="50" placeholder="Mobile / landline">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-email">Email</label>
                            <input type="email" class="form-control" name="email" id="am-vendor-email" maxlength="150" placeholder="Optional">
                        </div>
                    </div>

                    <!-- Section 3: Location & Status -->
                    <div class="small fw-bold text-uppercase text-muted mb-2">Location &amp; Status</div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-address">Address</label>
                            <input type="text" class="form-control" name="address" id="am-vendor-address" maxlength="500" placeholder="Shop / workshop address">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-status">Status*</label>
                            <select class="form-select" name="status" id="am-vendor-status" required>
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1" for="am-vendor-notes">Notes</label>
                            <input type="text" class="form-control" name="notes" id="am-vendor-notes" maxlength="1000" placeholder="Optional note or credit terms">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="am-save-vendor-btn">Save Vendor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete / Archive Vendor Modal -->
<div class="modal fade" id="am-delete-vendor-modal" tabindex="-1" aria-labelledby="am-delete-vendor-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger-subtle bg-opacity-25 border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 text-danger" style="width: 36px; height: 36px;">
                        <i class="bi bi-exclamation-triangle-fill fs-5" aria-hidden="true"></i>
                    </span>
                    <h5 class="modal-title fw-bold mb-0 text-danger" id="am-delete-vendor-modal-title">Remove Vendor</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="mb-2">Are you sure you want to remove <strong id="am-delete-vendor-name">this vendor</strong>?</p>
                <div class="small text-muted bg-light p-2 rounded border">
                    If this vendor has any purchase bills, repair records, or ledger payments, the vendor will be safely archived and past records will stay intact.
                </div>
                <input type="hidden" id="am-delete-vendor-id">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="am-confirm-delete-vendor-btn">
                    <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Confirm Remove
                </button>
            </div>
        </div>
    </div>
</div>

@include('am.partials.vendor-ledger-modal')
@endsection

@section('scripts')
<script>
    $(function() {
        const csrfToken = "{{ csrf_token() }}";
        const TYPE_PURCHASE = 1;
        const TYPE_PURCHASE_RETURN = 2;
        const TYPE_REPAIR = 3;

        const vendorModal = new bootstrap.Modal(document.getElementById('am-vendor-modal'));
        const deleteModal = new bootstrap.Modal(document.getElementById('am-delete-vendor-modal'));
        const ledgerModal = new bootstrap.Modal(document.getElementById('am-vendor-ledger-modal'));
        let activeLedgerVendorId = null;
        let activeLedgerVendorName = 'Vendor';
        let currentBalanceDue = 0;

        function formatMoney(val) {
            const num = Number(val || 0);
            const sign = num < 0 ? '-' : '';
            return sign + '&#8377;' + Math.abs(num).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function syncBankBalanceHint() {
            const selected = $('#am-payment-bank-account-id').find('option:selected');
            const bal = selected.attr('data-balance');
            const accType = (selected.attr('data-type') || '').toUpperCase();
            if (!bal) {
                $('#am-payment-bank-balance-hint')
                    .removeClass('text-success text-warning')
                    .addClass('text-muted')
                    .text('Select a bank account to debit balance & record bank transaction.');
                return;
            }
            const typeText = accType ? ' · ' + escapeHtml(accType) : '';
            $('#am-payment-bank-balance-hint')
                .removeClass('text-muted text-warning')
                .addClass('text-success')
                .html('Available Bank Balance: <strong>' + formatMoney(bal) + '</strong>' + typeText);
        }

        $('#am-payment-bank-account-id').on('change', syncBankBalanceHint);

        function resetLedgerToOverview() {
            $('#am-ledger-inner-tabs .nav-link').removeClass('active');
            $('#am-tab-overview-btn').addClass('active');
            $('#am-pane-bills, #am-pane-payments, #am-pane-add-payment').removeClass('show active');
            $('#am-pane-overview').addClass('show active');
        }

        function renderLedger(data) {
            const vendor = data.vendor || {};
            const summary = data.summary || {};
            const bills = Array.isArray(data.bills) ? data.bills : [];
            const billOptions = Array.isArray(data.bill_options) ? data.bill_options : [];
            const payments = Array.isArray(data.payments) ? data.payments : [];

            activeLedgerVendorId = vendor.id;
            activeLedgerVendorName = vendor.vendor_name || 'Vendor';
            currentBalanceDue = Number(summary.balance_due || 0);

            $('#am-khata-vendor-id').val(vendor.id || '');
            $('#am-khata-vendor-name').text(activeLedgerVendorName);
            $('.am-detail-vendor-name').text(activeLedgerVendorName);

            const meta = [];
            if (vendor.vendor_code) meta.push('Code: ' + vendor.vendor_code);
            if (vendor.phone) meta.push('Phone: ' + vendor.phone);
            $('#am-khata-vendor-meta').text(meta.join(' · '));

            $('#am-khata-total-billed').html(formatMoney(summary.total_billed));
            $('#am-khata-total-paid').html(formatMoney(summary.total_paid));
            $('#am-khata-balance-due').html(formatMoney(summary.balance_due));
            $('#am-fill-full-due-btn').toggleClass('d-none', currentBalanceDue <= 0);

            $('#am-bills-count-badge').text(bills.length);
            $('#am-payments-count-badge').text(payments.length);

            const billSelect = $('#am-payment-bill-id').empty();
            billSelect.append('<option value="">General / Overall Vendor Balance</option>');
            billOptions.forEach(function(opt) {
                billSelect.append(
                    $('<option>').val(opt.id).text(opt.label)
                );
            });

            const billsTbody = $('#am-khata-bills-tbody').empty();
            if (bills.length === 0) {
                billsTbody.append('<tr><td colspan="3" class="text-center text-muted py-4">No bills recorded.</td></tr>');
            } else {
                bills.forEach(function(b) {
                    const txType = Number(b.type);
                    let badgeClass = 'bg-warning text-dark';
                    if (txType === TYPE_PURCHASE) {
                        badgeClass = 'bg-success';
                    } else if (txType === TYPE_PURCHASE_RETURN) {
                        badgeClass = 'bg-info text-dark';
                    }

                    const pendingTag = b.is_pending_repair ?
                        ' <span class="badge bg-light text-dark border">At Vendor</span>' :
                        '';
                    const qtyPrefix = txType === TYPE_PURCHASE_RETURN ? '-' : '';
                    const amountClass = txType === TYPE_PURCHASE_RETURN ? 'text-info' : 'text-dark';

                    billsTbody.append(
                        '<tr>' +
                        '<td class="ps-3"><span class="badge ' + badgeClass + '">' + escapeHtml(b.type_label) + '</span>' +
                        '<div class="small text-muted">' + escapeHtml(b.date_label) + '</div></td>' +
                        '<td><div class="fw-semibold">' + escapeHtml(b.invoice_number) + pendingTag + '</div>' +
                        '<div class="small text-muted">' + escapeHtml(b.asset_name) + ' (' + qtyPrefix + Number(b.quantity || 0) + ' unit)</div></td>' +
                        '<td class="text-end pe-3 fw-semibold ' + amountClass + '">' + formatMoney(b.amount) + '</td>' +
                        '</tr>'
                    );
                });
            }

            const paymentsTbody = $('#am-khata-payments-tbody').empty();
            if (payments.length === 0) {
                paymentsTbody.append('<tr><td colspan="3" class="text-center text-muted py-4">No payments recorded.</td></tr>');
            } else {
                payments.forEach(function(p) {
                    const billBadge = p.bill_ref ?
                        ' <span class="badge bg-primary-subtle text-primary border">' + escapeHtml(p.bill_ref) + '</span>' :
                        '';
                    const bankBadge = p.bank_info ?
                        '<div class="small text-primary mt-1"><i class="bi bi-bank me-1"></i>' + escapeHtml(p.bank_info) + '</div>' :
                        '';
                    const balAfterText = (p.balance_after !== null && p.balance_after !== undefined) ?
                        '<div class="small text-muted">Bank Bal: ' + formatMoney(p.balance_after) + '</div>' :
                        '';

                    paymentsTbody.append(
                        '<tr>' +
                        '<td class="ps-3"><div class="fw-semibold">' + escapeHtml(p.payment_date_label) + '</div>' +
                        '<span class="badge bg-light text-dark border">' + escapeHtml(p.payment_mode_label) + '</span>' + billBadge +
                        bankBadge + '</td>' +
                        '<td><div class="small fw-medium">Ref: ' + escapeHtml(p.reference_no) + '</div>' +
                        '<div class="small text-muted">' + escapeHtml(p.notes) + '</div></td>' +
                        '<td class="text-end pe-3"><div class="fw-semibold text-success">' + formatMoney(p.amount) + '</div>' +
                        balAfterText +
                        '<button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1 am-revert-payment" ' +
                        'data-payment-id="' + Number(p.id) + '" data-amount="' + escapeHtml(formatMoney(p.amount)) + '" title="Revert Payment">' +
                        '<i class="bi bi-arrow-counterclockwise me-1"></i>Revert</button></td>' +
                        '</tr>'
                    );
                });
            }
        }

        function loadVendorLedger(vendorId, openMain = false) {
            const url = "{{ route('am.vendors.ledger', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(vendorId));
            $.get(url, function(res) {
                renderLedger(res);
                if (openMain) {
                    ledgerModal.show();
                }
            }).fail(function(xhr) {
                if (typeof formValidation !== 'undefined') {
                    formValidation.requestError(document.body, xhr, 'Could not load vendor ledger.');
                }
            });
        }

        $(document).on('click', '.am-revert-payment', function() {
            const paymentId = $(this).data('payment-id');
            const amtLabel = $(this).data('amount') || '';
            const vendorId = activeLedgerVendorId || $('#am-khata-vendor-id').val();
            if (!vendorId || !paymentId) return;

            if (!confirm('Revert payment of ' + amtLabel + '? Bank balance (if debited) will be restored.')) {
                return;
            }

            const url = "{{ route('am.vendors.payments.destroy', ['id' => '__id__', 'paymentId' => '__pid__']) }}"
                .replace('__id__', encodeURIComponent(vendorId))
                .replace('__pid__', encodeURIComponent(paymentId));

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: csrfToken
                },
                success: function(res) {
                    if (typeof showAlert === 'function') {
                        showAlert('success', res.message || 'Payment reverted.');
                    }
                    loadVendorLedger(vendorId, false);
                    vendorsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.body, xhr, 'Error reverting payment.');
                    }
                }
            });
        });

        const vendorsTable = $('#am-vendors-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('am.vendors.datatable') }}",
                data: function(params) {
                    params.vendor_type = $('#am-vendors-type-filter').val();
                    params.status = $('#am-vendors-status-filter').val();
                }
            },
            dom: '<"d-none"f>rtip',
            initComplete: function() {
                mountAmTableControls(this.api(), {
                    excelColumns: [0, 1, 2, 3],
                    pdfUrl: "{{ route('am.vendors.export.pdf') }}"
                });
            },
            columns: [{
                    data: 'vendor_info',
                    name: 'vendor_name'
                },
                {
                    data: 'type_badge',
                    name: 'vendor_type'
                },
                {
                    data: 'contact_col',
                    name: 'phone',
                    orderable: false
                },
                {
                    data: 'balance_due_col',
                    name: 'id',
                    className: 'text-end',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    className: 'text-center'
                },
                {
                    data: 'action',
                    name: 'action',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                }
            ]
        });

        $('#am-vendors-type-filter, #am-vendors-status-filter').on('change', function() {
            vendorsTable.ajax.reload();
        });

        function setVendorForm(data) {
            const form = document.getElementById('am-vendor-form');
            form.reset();
            if (typeof formValidation !== 'undefined') {
                formValidation.clear(form);
            }

            const isEdit = Boolean(data && data.id);
            $('#am-vendor-method').val(isEdit ? 'PUT' : 'POST');
            $('#am-vendor-id').val(isEdit ? data.id : '');
            $('#am-vendor-modal-title').text(isEdit ? 'Edit Vendor' : 'Add Vendor');

            $('#am-vendor-name').val(data ? data.vendor_name : '');
            $('#am-vendor-code').val(data ? data.vendor_code : '');
            $('#am-vendor-type').val(data && data.vendor_type ? data.vendor_type : 'both');
            $('#am-vendor-contact-person').val(data ? data.contact_person : '');
            $('#am-vendor-phone').val(data ? data.phone : '');
            $('#am-vendor-email').val(data ? data.email : '');
            $('#am-vendor-address').val(data ? data.address : '');
            $('#am-vendor-notes').val(data ? data.notes : '');
            $('#am-vendor-status').val(data && data.status !== undefined ? data.status : '1');
        }

        $('#am-open-add-vendor-btn').on('click', function() {
            setVendorForm(null);
            vendorModal.show();
        });

        $(document).on('click', '.am-edit-vendor', function() {
            const btn = $(this);
            setVendorForm({
                id: btn.data('id'),
                vendor_name: btn.data('vendor_name'),
                vendor_code: btn.data('vendor_code'),
                vendor_type: btn.data('vendor_type'),
                contact_person: btn.data('contact_person'),
                phone: btn.data('phone'),
                email: btn.data('email'),
                address: btn.data('address'),
                notes: btn.data('notes'),
                status: btn.data('status')
            });
            vendorModal.show();
        });

        $('#am-vendor-form').on('submit', function(e) {
            e.preventDefault();
            if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) {
                return;
            }

            const id = $('#am-vendor-id').val();
            const url = id ?
                "{{ route('am.vendors.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)) :
                "{{ route('am.vendors.store') }}";

            const submitBtn = $('#am-save-vendor-btn').prop('disabled', true).text('Saving...');

            $.ajax({
                url: url,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    vendorModal.hide();
                    if (typeof showAlert === 'function') {
                        showAlert('success', res.message || 'Saved successfully.');
                    }
                    vendorsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('am-vendor-form'), xhr, 'Error saving vendor.');
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('Save Vendor');
                }
            });
        });

        $(document).on('change', '.am-vendor-status-toggle', function() {
            const id = $(this).data('id');
            const status = $(this).is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('am.vendors.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: csrfToken
                },
                success: function(res) {
                    if (typeof showAlert === 'function') {
                        showAlert('success', res.message || 'Status updated.');
                    }
                    vendorsTable.ajax.reload(null, false);
                }
            });
        });

        $(document).on('click', '.am-delete-vendor', function() {
            $('#am-delete-vendor-id').val($(this).data('id'));
            $('#am-delete-vendor-name').text($(this).data('name'));
            deleteModal.show();
        });

        $('#am-confirm-delete-vendor-btn').on('click', function() {
            const id = $('#am-delete-vendor-id').val();
            const deleteBtn = $(this).prop('disabled', true).text('Removing...');

            $.ajax({
                url: "{{ route('am.vendors.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: csrfToken
                },
                success: function(res) {
                    deleteModal.hide();
                    if (typeof showAlert === 'function') {
                        showAlert('success', res.message || 'Vendor removed.');
                    }
                    vendorsTable.ajax.reload(null, false);
                },
                complete: function() {
                    deleteBtn.prop('disabled', false).html('<i class="bi bi-trash3 me-1" aria-hidden="true"></i>Confirm Remove');
                }
            });
        });

        $(document).on('click', '.am-open-vendor-ledger', function() {
            const paymentForm = document.getElementById('am-vendor-payment-form');
            if (paymentForm) {
                paymentForm.reset();
                $('#am-payment-date').val("{{ today()->toDateString() }}");
                syncBankBalanceHint();
                if (typeof formValidation !== 'undefined') {
                    formValidation.clear(paymentForm);
                }
            }
            resetLedgerToOverview();
            loadVendorLedger($(this).data('id'), true);
        });

        $('#am-fill-full-due-btn').on('click', function() {
            if (currentBalanceDue > 0) {
                $('#am-payment-amount').val(currentBalanceDue.toFixed(2)).focus();
            }
        });

        $('#am-vendor-payment-form').on('submit', function(e) {
            e.preventDefault();
            if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) {
                return;
            }

            const vendorId = activeLedgerVendorId || $('#am-khata-vendor-id').val();
            if (!vendorId) return;

            const url = "{{ route('am.vendors.payments.store', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(vendorId));
            const btn = $('#am-save-payment-btn').prop('disabled', true).text('Saving...');

            $.ajax({
                url: url,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    if (typeof showAlert === 'function') {
                        showAlert('success', res.message || 'Payment recorded.');
                    }
                    document.getElementById('am-vendor-payment-form').reset();
                    $('#am-payment-date').val("{{ today()->toDateString() }}");
                    syncBankBalanceHint();
                    resetLedgerToOverview();
                    loadVendorLedger(vendorId, false);
                    vendorsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('am-vendor-payment-form'), xhr, 'Error saving payment.');
                    }
                },
                complete: function() {
                    btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Payment');
                }
            });
        });
    });
</script>
@endsection