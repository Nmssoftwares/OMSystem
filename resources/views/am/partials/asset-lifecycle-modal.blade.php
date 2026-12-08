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

        function renderLifecycleData(asset) {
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
                    renderLifecycleData(response.asset);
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