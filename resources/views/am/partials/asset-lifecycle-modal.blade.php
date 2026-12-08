<div class="modal fade" id="am-lifecycle-modal" tabindex="-1" aria-labelledby="am-lifecycle-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="am-lifecycle-modal-title">
                        <i class="bi bi-arrow-repeat text-primary me-1" aria-hidden="true"></i>
                        <span id="am-lc-asset-name">Asset Lifecycle</span>
                    </h5>
                    <small class="text-muted" id="am-lc-asset-meta"></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="am-lc-full-page-link" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Full Page
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body">
                <!-- Live Stock Summary -->
                <div class="p-3 rounded border bg-light mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                        <span class="small fw-bold text-uppercase text-muted">Current Stock Position</span>
                        <small class="text-muted">Live stock counts for this asset</small>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Available</div>
                                <div class="fw-bold text-success fs-6" id="am-lc-available">0</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Issued</div>
                                <div class="fw-bold text-primary fs-6" id="am-lc-issued">0</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Needs Repair</div>
                                <div class="fw-bold text-dark fs-6" id="am-lc-needs-repair">0</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Damaged</div>
                                <div class="fw-bold text-danger fs-6" id="am-lc-damaged">0</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Under Repair</div>
                                <div class="fw-bold text-dark fs-6" id="am-lc-in-repair">0</div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 rounded border bg-white">
                                <div class="small text-muted">Scrapped</div>
                                <div class="fw-bold text-secondary fs-6" id="am-lc-scrapped">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Vendor Repairs (Only visible when units are at vendor) -->
                <div id="am-lc-open-repairs-section" class="p-3 rounded border border-warning bg-warning-subtle bg-opacity-25 mb-3 d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-bold text-uppercase text-dark">
                            <i class="bi bi-wrench-adjustable-circle me-1" aria-hidden="true"></i>At Vendor for Repair (Pending Return)
                        </span>
                        <span class="badge bg-warning text-dark" id="am-lc-open-repairs-count">0</span>
                    </div>

                    <div class="table-responsive bg-white rounded border">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Vendor</th>
                                    <th class="text-center">Units</th>
                                    <th>Sent Date</th>
                                    <th>Issue / Notes</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="am-lc-open-repairs-tbody"></tbody>
                        </table>
                    </div>

                    <!-- Inline Receive Return Form (Shown on Receive Return click) -->
                    <div id="am-lc-receive-box" class="mt-3 p-3 rounded border bg-white d-none">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <div class="fw-semibold text-dark" id="am-lc-receive-title">Receive Returned Repair</div>
                                <small class="text-muted" id="am-lc-receive-subtitle"></small>
                            </div>
                            <button type="button" class="btn-close" id="am-lc-receive-close" aria-label="Close"></button>
                        </div>
                        <form id="am-lc-receive-form" method="POST" class="row g-2" novalidate>
                            @csrf
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Return Date*</label>
                                <input type="date" name="closed_on" id="am-lc-receive-closed-on" class="form-control form-control-sm" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Repair Cost (&#8377;)*</label>
                                <input type="number" name="repair_cost" class="form-control form-control-sm" min="0" step="0.01" value="0" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Invoice No.</label>
                                <input name="invoice_number" class="form-control form-control-sm" maxlength="100" placeholder="Optional">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Result*</label>
                                <select name="result" class="form-select form-select-sm" required>
                                    <option value="available_qty">Repaired (Available)</option>
                                    <option value="damaged_qty">Not Repaired (Damaged)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-9">
                                <input name="completion_notes" class="form-control form-control-sm" maxlength="1000" placeholder="Optional service / repair remarks">
                            </div>
                            <div class="col-12 col-md-3 d-grid">
                                <button type="submit" class="btn btn-sm btn-success" id="am-lc-receive-submit">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Return
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 3 Simple Action Tabs -->
                <ul class="nav nav-pills gap-2 mb-3" id="am-lc-tablist" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold" id="am-lc-tab-purchase" data-bs-toggle="pill" data-bs-target="#am-lc-pane-purchase" data-am-lc-action="purchase" type="button" role="tab">
                            <i class="bi bi-cart-plus me-1" aria-hidden="true"></i>1. Purchase
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="am-lc-tab-repair" data-bs-toggle="pill" data-bs-target="#am-lc-pane-repair" data-am-lc-action="repair" type="button" role="tab">
                            <i class="bi bi-wrench-adjustable me-1" aria-hidden="true"></i>2. Send for Repair
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold" id="am-lc-tab-scrap" data-bs-toggle="pill" data-bs-target="#am-lc-pane-scrap" data-am-lc-action="scrap" type="button" role="tab">
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>3. Scrap
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Purchase Form -->
                    <div class="tab-pane fade show active" id="am-lc-pane-purchase" role="tabpanel">
                        <form id="am-lc-purchase-form" method="POST" class="row g-3" novalidate>
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Vendor Name*</label>
                                <input name="vendor_name" class="form-control" maxlength="150" placeholder="e.g. Sharma Hardware" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Invoice Number*</label>
                                <input name="invoice_number" class="form-control" maxlength="100" placeholder="e.g. INV-104" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Vendor Contact</label>
                                <input name="vendor_contact" class="form-control" maxlength="150" placeholder="Phone or contact">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Quantity*</label>
                                <input type="number" name="quantity" id="am-lc-purchase-qty" class="form-control" min="1" max="100000" value="1" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Unit Cost (&#8377;)*</label>
                                <input type="number" name="unit_cost" class="form-control" min="0" step="0.01" placeholder="0.00" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Purchase Date*</label>
                                <input type="date" name="opened_on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold">Warranty Until</label>
                                <input type="date" name="warranty_until" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Notes</label>
                                <input name="notes" class="form-control" maxlength="1000" placeholder="Optional purchase note">
                            </div>
                        </form>
                    </div>

                    <!-- Send for Repair Form -->
                    <div class="tab-pane fade" id="am-lc-pane-repair" role="tabpanel">
                        <form id="am-lc-repair-form" method="POST" class="row g-3" novalidate>
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Stock Bucket*</label>
                                <select name="source" id="am-lc-repair-source" class="form-select" required></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Quantity*</label>
                                <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Repair Vendor*</label>
                                <input name="vendor_name" class="form-control" maxlength="150" placeholder="e.g. City Motor Works" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Vendor Contact</label>
                                <input name="vendor_contact" class="form-control" maxlength="150" placeholder="Phone or contact">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold">Sent Date*</label>
                                <input type="date" name="opened_on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small fw-semibold">Expected Return</label>
                                <input type="date" name="expected_on" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Fault / Repair Notes*</label>
                                <input name="notes" class="form-control" maxlength="1000" placeholder="e.g. Motor fault, switch issue" required>
                            </div>
                        </form>
                    </div>

                    <!-- Scrap Form -->
                    <div class="tab-pane fade" id="am-lc-pane-scrap" role="tabpanel">
                        <form id="am-lc-scrap-form" method="POST" class="row g-3" novalidate>
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Stock Bucket*</label>
                                <select name="source" id="am-lc-scrap-source" class="form-select" required></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Quantity*</label>
                                <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Scrap Date*</label>
                                <input type="date" name="occurred_on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Reason for Scrap*</label>
                                <input name="notes" class="form-control" maxlength="1000" placeholder="e.g. Beyond repair, damaged" required>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="am-lc-footer-submit">Receive Stock</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    jQuery(function($) {
        let currentLifecycleAssetId = null;
        let activeLifecycleAction = 'purchase';

        const actionConfig = {
            purchase: {
                form: '#am-lc-purchase-form',
                label: 'Receive Stock',
                btnClass: 'btn btn-primary'
            },
            repair: {
                form: '#am-lc-repair-form',
                label: 'Send to Repair',
                btnClass: 'btn btn-warning text-dark fw-semibold'
            },
            scrap: {
                form: '#am-lc-scrap-form',
                label: 'Mark as Scrapped',
                btnClass: 'btn btn-outline-danger'
            }
        };

        function syncFooterButton() {
            const cfg = actionConfig[activeLifecycleAction] || actionConfig.purchase;
            $('#am-lc-footer-submit')
                .attr('class', cfg.btnClass)
                .text(cfg.label);
        }

        $('#am-lc-tablist button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
            activeLifecycleAction = $(e.target).data('am-lc-action') || 'purchase';
            syncFooterButton();
        });

        function populateStockBuckets(asset) {
            const buckets = [{
                    key: 'available_qty',
                    label: 'Available',
                    qty: Number(asset.available_qty || 0)
                },
                {
                    key: 'needs_repair_qty',
                    label: 'Needs Repair',
                    qty: Number(asset.needs_repair_qty || 0)
                },
                {
                    key: 'damaged_qty',
                    label: 'Damaged',
                    qty: Number(asset.damaged_qty || 0)
                },
            ];

            ['#am-lc-repair-source', '#am-lc-scrap-source'].forEach((selector) => {
                const select = $(selector);
                select.empty();
                buckets.forEach((b) => {
                    const option = $('<option>')
                        .val(b.key)
                        .text(`${b.label} (${b.qty})`)
                        .prop('disabled', b.qty <= 0);
                    select.append(option);
                });
                const firstEnabled = select.find('option:not(:disabled)').first();
                if (firstEnabled.length) {
                    select.val(firstEnabled.val());
                }
            });
        }

        function renderOpenRepairs(openRepairs) {
            const section = $('#am-lc-open-repairs-section');
            const tbody = $('#am-lc-open-repairs-tbody');
            const receiveBox = $('#am-lc-receive-box');

            tbody.empty();
            receiveBox.addClass('d-none');
            $('#am-lc-receive-form')[0].reset();

            if (!Array.isArray(openRepairs) || openRepairs.length === 0) {
                section.addClass('d-none');
                return;
            }

            $('#am-lc-open-repairs-count').text(openRepairs.length + ' open');
            openRepairs.forEach((repair) => {
                const tr = $('<tr>');

                const vendorTd = $('<td>');
                vendorTd.append($('<div class="fw-semibold">').text(repair.vendor_name || '-'));
                if (repair.vendor_contact) {
                    vendorTd.append($('<small class="text-muted">').text(repair.vendor_contact));
                }

                const qtyTd = $('<td class="text-center fw-bold">').text(repair.quantity);

                const dateTd = $('<td>');
                dateTd.append($('<div>').text(repair.opened_on_label || '-'));
                if (repair.expected_on_label) {
                    dateTd.append($('<small class="text-muted">').text('Due: ' + repair.expected_on_label));
                }

                const notesTd = $('<td class="small text-body-secondary">').text(repair.notes || '-');

                const actionTd = $('<td class="text-end">');
                const receiveBtn = $('<button type="button" class="btn btn-sm btn-outline-primary am-lc-open-receive">')
                    .text('Receive Return')
                    .data('repair', repair);
                actionTd.append(receiveBtn);

                tr.append(vendorTd, qtyTd, dateTd, notesTd, actionTd);
                tbody.append(tr);
            });

            section.removeClass('d-none');
        }

        function renderLifecycleData(asset, openRepairs) {
            currentLifecycleAssetId = asset.id;
            $('#am-lc-asset-name').text(asset.asset_name);

            const metaParts = [];
            if (asset.asset_code) metaParts.push('Code: ' + asset.asset_code);
            if (asset.serial_number) metaParts.push('Serial: ' + asset.serial_number);
            $('#am-lc-asset-meta').text(metaParts.join(' · '));

            $('#am-lc-full-page-link').attr('href', @js(route('am.assets.lifecycle.show', ['id' => '__id__'])).replace('__id__', encodeURIComponent(asset.id)));

            $('#am-lc-available').text(asset.status ? Number(asset.available_qty || 0) : 0);
            $('#am-lc-issued').text(Number(asset.issued_qty || 0));
            $('#am-lc-needs-repair').text(Number(asset.needs_repair_qty || 0));
            $('#am-lc-damaged').text(Number(asset.damaged_qty || 0));
            $('#am-lc-in-repair').text(Number(asset.in_repair_qty || 0));
            $('#am-lc-scrapped').text(Number(asset.scrapped_qty || 0));

            $('#am-lc-purchase-qty').attr('max', asset.serial_number ? 1 : 100000);
            populateStockBuckets(asset);
            renderOpenRepairs(openRepairs);

            const baseLifecycleUrl = @js(route('am.assets.lifecycle.show', ['id' => '__id__'])).replace('__id__', encodeURIComponent(asset.id));
            $('#am-lc-purchase-form').attr('action', baseLifecycleUrl + '/purchases');
            $('#am-lc-repair-form').attr('action', baseLifecycleUrl + '/repairs');
            $('#am-lc-scrap-form').attr('action', baseLifecycleUrl + '/scrap');

            syncFooterButton();
        }

        function loadLifecycleModal(assetId) {
            const url = @js(route('am.assets.lifecycle.data', ['id' => '__id__'])).replace('__id__', encodeURIComponent(assetId));
            $.get(url, function(response) {
                if (response && response.asset) {
                    renderLifecycleData(response.asset, response.open_repairs || []);
                    $('#am-lifecycle-modal').modal('show');
                }
            }).fail(function(xhr) {
                if (typeof formValidation !== 'undefined') {
                    formValidation.requestError(document.body, xhr, 'Could not load asset lifecycle details.');
                }
            });
        }

        $(document).on('click', '.am-open-lifecycle', function(e) {
            e.preventDefault();
            loadLifecycleModal($(this).data('id'));
        });

        $(document).on('click', '.am-lc-open-receive', function() {
            const repair = $(this).data('repair');
            if (!repair) return;

            const form = $('#am-lc-receive-form');
            form[0].reset();
            form.attr('action', repair.receive_url);
            $('#am-lc-receive-title').text('Receive Return — ' + (repair.vendor_name || 'Vendor'));
            $('#am-lc-receive-subtitle').text(repair.quantity + ' unit(s) sent on ' + (repair.opened_on_label || '-'));
            $('#am-lc-receive-closed-on').attr('min', repair.opened_on || '');
            $('#am-lc-receive-box').removeClass('d-none');
        });

        $('#am-lc-receive-close').on('click', function() {
            $('#am-lc-receive-box').addClass('d-none');
        });

        $('#am-lc-receive-form').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

            const btn = $('#am-lc-receive-submit');
            const originalHtml = btn.html();
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: $(form).serialize(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    btn.prop('disabled', false).html(originalHtml);
                    if (typeof showAlert === 'function') {
                        showAlert('success', response.message || 'Repair return recorded.');
                    }
                    if (typeof assetsTable !== 'undefined' && assetsTable) {
                        assetsTable.ajax.reload(null, false);
                    }
                    if (currentLifecycleAssetId) {
                        loadLifecycleModal(currentLifecycleAssetId);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalHtml);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Failed to save repair return.');
                    }
                }
            });
        });

        $('#am-lc-footer-submit').on('click', function() {
            const cfg = actionConfig[activeLifecycleAction] || actionConfig.purchase;
            $(cfg.form).trigger('submit');
        });

        function handleLifecycleSubmit(formSelector) {
            $(formSelector).on('submit', function(e) {
                e.preventDefault();
                const form = this;
                if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

                const btn = $('#am-lc-footer-submit');
                const originalText = btn.text();
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: $(form).serialize(),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        btn.prop('disabled', false).text(originalText);
                        form.reset();
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message || 'Lifecycle updated.');
                        }
                        if (typeof assetsTable !== 'undefined' && assetsTable) {
                            assetsTable.ajax.reload(null, false);
                        }
                        if (currentLifecycleAssetId) {
                            loadLifecycleModal(currentLifecycleAssetId);
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).text(originalText);
                        if (typeof formValidation !== 'undefined') {
                            formValidation.requestError(form, xhr, 'Failed to save lifecycle update.');
                        }
                    }
                });
            });
        }

        handleLifecycleSubmit('#am-lc-purchase-form');
        handleLifecycleSubmit('#am-lc-repair-form');
        handleLifecycleSubmit('#am-lc-scrap-form');
    });
</script>
@endpush