@extends('am.layouts.app')

@section('content')
@php
$activeLifecycleTab = old('expected_on') !== null || old('source') !== null && old('occurred_on') === null
? 'repair'
: (old('occurred_on') !== null ? 'scrap' : 'purchase');
@endphp
<section class="section">
    <!-- Top Page Header -->
    <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="view-page-title mb-1">
                <i class="bi bi-arrow-repeat text-primary me-1" aria-hidden="true"></i>
                {{ $asset->asset_name }} — Lifecycle
            </h1>
            <div class="small text-body-secondary">
                Code: <strong>{{ $asset->asset_code ?? 'N/A' }}</strong>
                @if($asset->serial_number)
                <span class="ms-2">&middot; Serial: <strong>{{ $asset->serial_number }}</strong></span>
                @endif
                @if($asset->trashed())
                <span class="badge bg-secondary ms-2">Archived</span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.logs.index', ['asset_id' => $asset->id]) }}">
                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Full History
            </a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.logs.export.pdf', ['asset_id' => $asset->id]) }}">
                <i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>History PDF
            </a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.index') }}">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Assets
            </a>
        </div>
    </header>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="status">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">Please check the form details:</div>
        <ul class="mb-0">
            @foreach($errors->all() as $message)
            <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- 1. Quick Stock & Spend Summary -->
    <div class="card-soft p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0 text-uppercase text-muted">Current Stock Breakdown</h2>
            <div class="small text-body-secondary d-flex flex-wrap gap-3">
                <span>Purchase Spend: <strong class="text-dark">&#8377;{{ number_format((float) ($totalPurchaseSpend ?? 0), 2) }}</strong></span>
                <span>Repair Spend: <strong class="text-dark">&#8377;{{ number_format((float) ($totalRepairSpend ?? 0), 2) }}</strong></span>
            </div>
        </div>

        <div class="row g-2 text-center">
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-success-subtle bg-opacity-25">
                    <div class="small text-muted">Available</div>
                    <div class="fs-5 fw-bold text-success">{{ number_format($asset->status ? (int) $asset->available_qty : 0) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-primary-subtle bg-opacity-25">
                    <div class="small text-muted">Issued (In Hand)</div>
                    <div class="fs-5 fw-bold text-primary">{{ number_format((int) $asset->issued_qty) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-warning-subtle bg-opacity-25">
                    <div class="small text-muted">Needs Repair</div>
                    <div class="fs-5 fw-bold text-dark">{{ number_format((int) $asset->needs_repair_qty) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-danger-subtle bg-opacity-25">
                    <div class="small text-muted">Damaged</div>
                    <div class="fs-5 fw-bold text-danger">{{ number_format((int) $asset->damaged_qty) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-light">
                    <div class="small text-muted">Under Repair</div>
                    <div class="fs-5 fw-bold text-dark">{{ number_format((int) $asset->in_repair_qty) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-light">
                    <div class="small text-muted">Scrapped</div>
                    <div class="fs-5 fw-bold text-secondary">{{ number_format((int) $asset->scrapped_qty) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="p-2 rounded border bg-secondary-subtle bg-opacity-25">
                    <div class="small text-muted">Lost</div>
                    <div class="fs-5 fw-bold text-dark">{{ number_format((int) ($totalLostQty ?? 0)) }}</div>
                </div>
            </div>
        </div>

        @if(!$asset->status && $asset->available_qty)
        <div class="small text-warning-emphasis mt-2">
            <i class="bi bi-info-circle me-1"></i>{{ $asset->available_qty }} unit(s) are in stock but hidden from issue because asset status is Inactive.
        </div>
        @endif
    </div>

    <!-- 2. Simple Tabbed Lifecycle Actions -->
    @if(!$asset->trashed())
    <div class="card-soft p-3 mb-3">
        <ul class="nav nav-pills gap-2 mb-3" id="am-lifecycle-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link @if($activeLifecycleTab === 'purchase') active @endif fw-semibold" id="tab-purchase-btn" data-bs-toggle="pill" data-bs-target="#pane-purchase" type="button" role="tab">
                    <i class="bi bi-cart-plus me-1"></i>1. Record Purchase
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link @if($activeLifecycleTab === 'repair') active @endif fw-semibold" id="tab-repair-btn" data-bs-toggle="pill" data-bs-target="#pane-repair" type="button" role="tab">
                    <i class="bi bi-wrench-adjustable me-1"></i>2. Send for Repair
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link @if($activeLifecycleTab === 'scrap') active @endif fw-semibold" id="tab-scrap-btn" data-bs-toggle="pill" data-bs-target="#pane-scrap" type="button" role="tab">
                    <i class="bi bi-trash3 me-1"></i>3. Scrap / Dispose
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Purchase Tab -->
            <div class="tab-pane fade @if($activeLifecycleTab === 'purchase') show active @endif" id="pane-purchase" role="tabpanel">
                <form method="POST" action="{{ route('am.assets.lifecycle.purchases.store', $asset->id) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="lc-purchase-vendor-id">Purchase Vendor*</label>
                        <select name="vendor_id" id="lc-purchase-vendor-id" class="form-select" required>
                            <option value="">Select Vendor</option>
                            @foreach($purchaseVendors ?? [] as $vendor)
                            @php
                            $contact = $vendor->phone ?: ($vendor->email ?? '');
                            @endphp
                            <option value="{{ $vendor->id }}"
                                data-contact="{{ $contact }}"
                                @selected((string) old('vendor_id')===(string) $vendor->id)>
                                {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Invoice / Bill Number*</label>
                        <input name="invoice_number" class="form-control" maxlength="100" value="{{ old('invoice_number') }}" placeholder="e.g. INV-104" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="lc-purchase-vendor-contact">Vendor Contact</label>
                        <input name="vendor_contact" id="lc-purchase-vendor-contact" class="form-control" maxlength="150" value="{{ old('vendor_contact') }}" placeholder="Auto-filled or enter contact">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Quantity*</label>
                        <input type="number" name="quantity" class="form-control" min="1" max="{{ $asset->serial_number ? 1 : 100000 }}" value="{{ old('quantity', 1) }}" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Unit Cost (&#8377;)*</label>
                        <input type="number" name="unit_cost" class="form-control" min="0" step="0.01" value="{{ old('unit_cost') }}" placeholder="0.00" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Purchase Date*</label>
                        <input type="date" name="opened_on" class="form-control" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Warranty Until</label>
                        <input type="date" name="warranty_until" class="form-control" value="{{ old('warranty_until') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <input name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder="Optional purchase notes">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-check2-circle me-1"></i>Receive Stock
                        </button>
                    </div>
                </form>
            </div>

            <!-- Send for Repair Tab -->
            <div class="tab-pane fade @if($activeLifecycleTab === 'repair') show active @endif" id="pane-repair" role="tabpanel">
                <form method="POST" action="{{ route('am.assets.lifecycle.repairs.store', $asset->id) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Take From Stock Bucket*</label>
                        <select name="source" class="form-select" required>
                            @foreach($stockSources as $column => $label)
                            <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>
                                {{ $label }} ({{ $asset->{$column} }} available)
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Quantity to Repair*</label>
                        <input type="number" name="quantity" class="form-control" min="1" value="{{ old('quantity', 1) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="lc-repair-vendor-id">Repair Vendor / Workshop*</label>
                        <select name="vendor_id" id="lc-repair-vendor-id" class="form-select" required>
                            <option value="">Select Vendor</option>
                            @foreach($repairVendors ?? [] as $vendor)
                            @php
                            $contact = $vendor->phone ?: ($vendor->email ?? '');
                            @endphp
                            <option value="{{ $vendor->id }}"
                                data-contact="{{ $contact }}"
                                @selected((string) old('vendor_id')===(string) $vendor->id)>
                                {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="lc-repair-vendor-contact">Vendor Contact</label>
                        <input name="vendor_contact" id="lc-repair-vendor-contact" class="form-control" maxlength="150" value="{{ old('vendor_contact') }}" placeholder="Auto-filled or enter contact">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Sent Date*</label>
                        <input type="date" name="opened_on" class="form-control" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Expected Return Date</label>
                        <input type="date" name="expected_on" class="form-control" value="{{ old('expected_on') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Fault / Repair Work Detail*</label>
                        <input name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder="e.g. Winding burn, switch broken" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-warning text-dark fw-semibold" type="submit">
                            <i class="bi bi-send me-1"></i>Send to Repair Vendor
                        </button>
                    </div>
                </form>
            </div>

            <!-- Scrap Tab -->
            <div class="tab-pane fade @if($activeLifecycleTab === 'scrap') show active @endif" id="pane-scrap" role="tabpanel">
                <form method="POST" action="{{ route('am.assets.lifecycle.scrap.store', $asset->id) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Take From Stock Bucket*</label>
                        <select name="source" class="form-select" required>
                            @foreach($stockSources as $column => $label)
                            <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>
                                {{ $label }} ({{ $asset->{$column} }} available)
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Quantity to Scrap*</label>
                        <input type="number" name="quantity" class="form-control" min="1" value="{{ old('quantity', 1) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Scrap / Disposal Date*</label>
                        <input type="date" name="occurred_on" class="form-control" value="{{ old('occurred_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Reason for Scrap*</label>
                        <input name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder="e.g. Beyond economical repair" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-danger" type="submit">
                            <i class="bi bi-trash3 me-1"></i>Mark Units as Scrapped
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- 3. Purchases & Vendor Repairs -->
    <section class="card-soft p-3 mb-3">
        <h2 class="h6 fw-bold mb-3">Purchases &amp; Vendor Repairs</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Type &amp; Date</th>
                        <th>Vendor</th>
                        <th class="text-center">Units</th>
                        <th>Invoice / Cost</th>
                        <th>Status</th>
                        @if(!$asset->trashed())
                        <th class="text-center">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                    <tr>
                        <td>
                            <span class="badge {{ $transaction->type === \App\Models\AmAssetTransaction::Purchase ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ ucfirst($transaction->type) }}
                            </span>
                            <div class="small text-muted mt-1">{{ $transaction->opened_on->format('d-M-Y') }}</div>
                            @if($transaction->notes)
                            <div class="small text-body-secondary">{{ $transaction->notes }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $transaction->vendor_name }}</div>
                            @if($transaction->vendor_contact)
                            <small class="text-muted">{{ $transaction->vendor_contact }}</small>
                            @endif
                        </td>
                        <td class="text-center fw-bold">{{ $transaction->quantity }}</td>
                        <td>
                            <div>{{ $transaction->invoice_number ?: '-' }}</div>
                            @if($transaction->unit_cost !== null)
                            <small class="text-muted">&#8377;{{ number_format((float) $transaction->unit_cost, 2) }} / unit</small>
                            @elseif($transaction->repair_cost !== null)
                            <small class="text-muted">Cost: &#8377;{{ number_format((float) $transaction->repair_cost, 2) }}</small>
                            @endif
                        </td>
                        <td>
                            @if($transaction->type === \App\Models\AmAssetTransaction::Purchase)
                            <span class="badge bg-light text-dark border">Received</span>
                            @if($transaction->warranty_until)
                            <div class="small text-muted mt-1">Warranty: {{ $transaction->warranty_until->format('d-M-Y') }}</div>
                            @endif
                            @elseif($transaction->closed_on)
                            <span class="badge bg-success-subtle text-success border">Returned {{ $transaction->closed_on->format('d-M-Y') }}</span>
                            @if($transaction->completion_notes)
                            <div class="small text-muted mt-1">{{ $transaction->completion_notes }}</div>
                            @endif
                            @else
                            <span class="badge bg-warning text-dark">At Vendor</span>
                            @if($transaction->expected_on)
                            <div class="small text-muted mt-1">Due: {{ $transaction->expected_on->format('d-M-Y') }}</div>
                            @endif
                            @endif
                        </td>
                        @if(!$asset->trashed())
                        <td class="text-center">
                            @if($transaction->type === \App\Models\AmAssetTransaction::Repair && !$transaction->closed_on)
                            <button type="button"
                                class="btn btn-sm btn-outline-primary am-receive-repair-btn"
                                data-action="{{ route('am.assets.lifecycle.repairs.receive', [$asset->id, $transaction->id]) }}"
                                data-vendor="{{ e($transaction->vendor_name) }}"
                                data-opened="{{ $transaction->opened_on->toDateString() }}">
                                Receive Return
                            </button>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ !$asset->trashed() ? 6 : 5 }}" class="text-center text-muted py-3">No purchases or repairs recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">
            {{ $transactions->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </section>

    <!-- 4. Current Holders -->
    <section class="card-soft p-3">
        <h2 class="h6 fw-bold mb-3">Current Holders (With Workers / Sites)</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Worker / Mason</th>
                        <th>Project / Site</th>
                        <th>Issued On</th>
                        <th>Due Back</th>
                        <th class="text-center">In Hand</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($holders as $assignment)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $assignment->user ? trim($assignment->user->first_name.' '.$assignment->user->last_name) : 'Unknown worker' }}</div>
                            @if(!empty($assignment->user->designation))
                            <small class="text-muted">{{ $assignment->user->designation }}</small>
                            @endif
                        </td>
                        <td>{{ $assignment->project->project_name ?? 'General' }}</td>
                        <td>{{ $assignment->issue_date->format('d-M-Y') }}</td>
                        <td>{{ $assignment->expected_return_date?->format('d-M-Y') ?? '-' }}</td>
                        <td class="text-center fw-bold text-primary">{{ $assignment->pending_qty }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">No units currently held by workers.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">
            {{ $holders->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </section>

    <!-- Receive Repair Modal -->
    @if(!$asset->trashed())
    <div class="modal fade" id="am-receive-repair-modal" tabindex="-1" aria-labelledby="am-receive-repair-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="am-receive-repair-form">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="am-receive-repair-title">Receive Returned Repair</h5>
                            <small class="text-muted" id="am-receive-repair-vendor"></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Return Date*</label>
                                <input type="date" name="closed_on" id="am-receive-closed-on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Repair Cost (&#8377;)*</label>
                                <input type="number" name="repair_cost" class="form-control" min="0" step="0.01" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Invoice Number</label>
                                <input name="invoice_number" class="form-control" maxlength="100" placeholder="Optional bill no.">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Result After Repair*</label>
                                <select name="result" class="form-select" required>
                                    <option value="available_qty">Repaired — Move to Available</option>
                                    <option value="damaged_qty">Not Repaired — Move to Damaged</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Service Notes</label>
                                <input name="completion_notes" class="form-control" maxlength="1000" placeholder="Optional repair summary">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Return</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</section>
@endsection

@section('scripts')
<script>
    jQuery(function($) {
        function bindVendorContactAutoFill(selectSelector, contactSelector) {
            $(selectSelector).on('change', function() {
                const contact = $(this).find('option:selected').data('contact') || '';
                $(contactSelector).val(contact);
            });
        }

        bindVendorContactAutoFill('#lc-purchase-vendor-id', '#lc-purchase-vendor-contact');
        bindVendorContactAutoFill('#lc-repair-vendor-id', '#lc-repair-vendor-contact');

        $('.am-receive-repair-btn').on('click', function() {
            const form = $('#am-receive-repair-form');
            form.attr('action', $(this).data('action'));
            $('#am-receive-repair-vendor').text('Vendor: ' + $(this).data('vendor'));
            $('#am-receive-closed-on').attr('min', $(this).data('opened') || '');
            $('#am-receive-repair-modal').modal('show');
        });
    });
</script>
@endsection