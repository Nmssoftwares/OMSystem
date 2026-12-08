@extends('am.layouts.app')

@section('content')
<section class="section">
    <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="view-page-title mb-1">{{ $asset->asset_name }}</h1>
            <div class="small text-body-secondary">
                {{ $asset->asset_code ?? 'Untagged asset' }}
                @if($asset->serial_number)
                <span class="ms-2">Serial {{ $asset->serial_number }}</span>
                @endif
                @if($asset->trashed())
                <span class="badge bg-secondary ms-2">Archived</span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.logs.export.pdf', ['asset_id' => $asset->id]) }}">Export History PDF</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.index') }}">Back to Assets &amp; Machines</a>
        </div>
    </header>

    @if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $message)
            <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card-soft p-3 mb-3">
        <dl class="row g-3 mb-0">
            @foreach([
            'Available' => $asset->status ? (int) $asset->available_qty : 0,
            'Issued' => (int) $asset->issued_qty,
            'Needs Repair' => (int) $asset->needs_repair_qty,
            'Damaged' => (int) $asset->damaged_qty,
            'Under Repair' => (int) $asset->in_repair_qty,
            'Scrapped' => (int) $asset->scrapped_qty,
            ] as $label => $quantity)
            <div class="col-6 col-md-4 col-xl-2">
                <dt class="small text-body-secondary">{{ $label }}</dt>
                <dd class="fs-4 fw-semibold mb-0">{{ number_format($quantity) }}</dd>
            </div>
            @endforeach
        </dl>
        <div class="small text-body-secondary mt-3 mb-0 d-flex flex-wrap gap-3">
            <span>Purchase Spend: <strong>&#8377;{{ number_format((float) ($totalPurchaseSpend ?? 0), 2) }}</strong></span>
            <span>Repair Spend: <strong>&#8377;{{ number_format((float) ($totalRepairSpend ?? 0), 2) }}</strong></span>
        </div>
        @if(!$asset->status && $asset->available_qty)
        <p class="small text-body-secondary mt-2 mb-0">{{ $asset->available_qty }} units are in storage and unavailable for issue while this asset is inactive.</p>
        @endif
    </div>

    @if(!$asset->trashed())
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-4">
            <details class="card-soft p-3 mb-0" @if($errors->any()) open @endif>
                <summary class="fw-semibold">Record Purchase</summary>
                <form method="POST" action="{{ route('am.assets.lifecycle.purchases.store', $asset->id) }}" class="d-grid gap-3 mt-3">
                    @csrf
                    <label class="form-label mb-0">Vendor <input name="vendor_name" class="form-control mt-1" maxlength="150" value="{{ old('vendor_name') }}" required></label>
                    <label class="form-label mb-0">Vendor Contact <input name="vendor_contact" class="form-control mt-1" maxlength="150" value="{{ old('vendor_contact') }}"></label>
                    <label class="form-label mb-0">Invoice / Bill Number <input name="invoice_number" class="form-control mt-1" maxlength="100" value="{{ old('invoice_number') }}" required></label>
                    <div class="row g-2">
                        <label class="form-label col-6 mb-0">Quantity <input type="number" name="quantity" class="form-control mt-1" min="1" max="{{ $asset->serial_number ? 1 : 100000 }}" value="{{ old('quantity', 1) }}" required></label>
                        <label class="form-label col-6 mb-0">Unit Cost (&#8377;) <input type="number" name="unit_cost" class="form-control mt-1" min="0" step="0.01" value="{{ old('unit_cost') }}" required></label>
                    </div>
                    <label class="form-label mb-0">Purchase Date <input type="date" name="opened_on" class="form-control mt-1" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                    <label class="form-label mb-0">Warranty Until <input type="date" name="warranty_until" class="form-control mt-1" value="{{ old('warranty_until') }}"></label>
                    <label class="form-label mb-0">Notes <textarea name="notes" class="form-control mt-1" rows="2" maxlength="1000">{{ old('notes') }}</textarea></label>
                    <button class="btn btn-primary" type="submit">Receive Stock</button>
                </form>
            </details>
        </div>
        <div class="col-12 col-xl-4">
            <details class="card-soft p-3 mb-0" @if($errors->any()) open @endif>
                <summary class="fw-semibold">Send for Repair</summary>
                <form method="POST" action="{{ route('am.assets.lifecycle.repairs.store', $asset->id) }}" class="d-grid gap-3 mt-3">
                    @csrf
                    <label class="form-label mb-0">Stock Condition
                        <select name="source" class="form-select mt-1" required>
                            @foreach($stockSources as $column => $label)
                            <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>{{ $label }} ({{ $asset->{$column} }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-label mb-0">Quantity <input type="number" name="quantity" class="form-control mt-1" min="1" value="{{ old('quantity', 1) }}" required></label>
                    <label class="form-label mb-0">Repair Vendor <input name="vendor_name" class="form-control mt-1" maxlength="150" value="{{ old('vendor_name') }}" required></label>
                    <label class="form-label mb-0">Vendor Contact <input name="vendor_contact" class="form-control mt-1" maxlength="150" value="{{ old('vendor_contact') }}"></label>
                    <label class="form-label mb-0">Sent Date <input type="date" name="opened_on" class="form-control mt-1" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                    <label class="form-label mb-0">Expected Return <input type="date" name="expected_on" class="form-control mt-1" value="{{ old('expected_on') }}"></label>
                    <label class="form-label mb-0">Fault / Service Description <textarea name="notes" class="form-control mt-1" rows="2" maxlength="1000" required>{{ old('notes') }}</textarea></label>
                    <button class="btn btn-primary" type="submit">Record Vendor Handover</button>
                </form>
            </details>
        </div>
        <div class="col-12 col-xl-4">
            <details class="card-soft p-3 mb-0" @if($errors->any()) open @endif>
                <summary class="fw-semibold">Record Scrap</summary>
                <form method="POST" action="{{ route('am.assets.lifecycle.scrap.store', $asset->id) }}" class="d-grid gap-3 mt-3">
                    @csrf
                    <label class="form-label mb-0">Stock Condition
                        <select name="source" class="form-select mt-1" required>
                            @foreach($stockSources as $column => $label)
                            <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>{{ $label }} ({{ $asset->{$column} }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-label mb-0">Quantity <input type="number" name="quantity" class="form-control mt-1" min="1" value="{{ old('quantity', 1) }}" required></label>
                    <label class="form-label mb-0">Disposal Date <input type="date" name="occurred_on" class="form-control mt-1" value="{{ old('occurred_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                    <label class="form-label mb-0">Disposal Reason <textarea name="notes" class="form-control mt-1" rows="2" maxlength="1000" required>{{ old('notes') }}</textarea></label>
                    <button class="btn btn-outline-danger" type="submit">Remove Units as Scrap</button>
                </form>
            </details>
        </div>
    </div>
    @endif

    <section class="card-soft p-3 mb-3">
        <h2 class="h5 mb-3">Current Holders</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Worker</th>
                        <th scope="col">Project / Site</th>
                        <th scope="col">Issued On</th>
                        <th scope="col">Due Back</th>
                        <th scope="col">In Hand</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($holders as $assignment)
                    <tr>
                        <td>
                            {{ $assignment->user ? trim($assignment->user->first_name.' '.$assignment->user->last_name) : 'Unknown worker' }}
                            @if(!empty($assignment->user->designation))
                            <small class="d-block text-body-secondary">{{ $assignment->user->designation }}</small>
                            @endif
                        </td>
                        <td>{{ $assignment->project->project_name ?? '&mdash;' }}</td>
                        <td>{{ $assignment->issue_date->format('d M Y') }}</td>
                        <td>{{ $assignment->expected_return_date?->format('d M Y') ?? '&mdash;' }}</td>
                        <td>{{ $assignment->pending_qty }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-body-secondary">No units are assigned.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $holders->withQueryString()->links('pagination::bootstrap-5') }}
    </section>

    <section class="card-soft p-3 mb-3">
        <h2 class="h5 mb-3">Purchases and Vendor Repairs</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date / Type</th>
                        <th scope="col">Vendor</th>
                        <th scope="col">Units</th>
                        <th scope="col">Invoice / Cost</th>
                        <th scope="col">Status / Dates</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                    <tr>
                        <td>
                            <strong>{{ ucfirst($transaction->type) }}</strong>
                            <small class="d-block">{{ $transaction->opened_on->format('d M Y') }}</small>
                            @if($transaction->notes)
                            <small class="d-block text-body-secondary text-break">{{ $transaction->notes }}</small>
                            @endif
                        </td>
                        <td>
                            {{ $transaction->vendor_name }}
                            @if($transaction->vendor_contact)
                            <small class="d-block text-body-secondary">{{ $transaction->vendor_contact }}</small>
                            @endif
                        </td>
                        <td>{{ $transaction->quantity }}</td>
                        <td>
                            {{ $transaction->invoice_number ?? '&mdash;' }}
                            @if($transaction->unit_cost !== null)
                            <small class="d-block">&#8377;{{ number_format((float) $transaction->unit_cost, 2) }} per unit</small>
                            @elseif($transaction->repair_cost !== null)
                            <small class="d-block">&#8377;{{ number_format((float) $transaction->repair_cost, 2) }} service cost</small>
                            @endif
                        </td>
                        <td>
                            @if($transaction->type === \App\Models\AmAssetTransaction::Purchase)
                            Received
                            @if($transaction->warranty_until)
                            <small class="d-block">Warranty until {{ $transaction->warranty_until->format('d M Y') }}</small>
                            @endif
                            @elseif($transaction->closed_on)
                            Returned {{ $transaction->closed_on->format('d M Y') }}
                            @if($transaction->completion_notes)
                            <small class="d-block text-body-secondary">{{ $transaction->completion_notes }}</small>
                            @endif
                            @else
                            At Vendor
                            @if($transaction->expected_on)
                            <small class="d-block">Due {{ $transaction->expected_on->format('d M Y') }}</small>
                            @endif
                            @endif
                        </td>
                    </tr>
                    @if(!$asset->trashed() && $transaction->type === \App\Models\AmAssetTransaction::Repair && !$transaction->closed_on)
                    <tr>
                        <td colspan="5">
                            <details>
                                <summary class="fw-semibold">Receive from {{ $transaction->vendor_name }}</summary>
                                <form method="POST" action="{{ route('am.assets.lifecycle.repairs.receive', [$asset->id, $transaction->id]) }}" class="row g-2 mt-1">
                                    @csrf
                                    <label class="form-label col-12 col-md-4">Return Date <input type="date" name="closed_on" class="form-control mt-1" value="{{ today()->toDateString() }}" min="{{ $transaction->opened_on->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
                                    <label class="form-label col-12 col-md-4">Service Cost (&#8377;) <input type="number" name="repair_cost" class="form-control mt-1" min="0" step="0.01" value="0" required></label>
                                    <label class="form-label col-12 col-md-4">Invoice Number <input name="invoice_number" class="form-control mt-1" maxlength="100"></label>
                                    <label class="form-label col-12 col-md-4">Inspection Result
                                        <select name="result" class="form-select mt-1" required>
                                            <option value="available_qty">Repaired / Available</option>
                                            <option value="damaged_qty">Unrepaired / Damaged</option>
                                        </select>
                                    </label>
                                    <label class="form-label col-12 col-md-8">Service Notes <input name="completion_notes" class="form-control mt-1" maxlength="1000"></label>
                                    <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Record Vendor Return</button></div>
                                </form>
                            </details>
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="5" class="text-body-secondary">No purchases or vendor repairs recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->withQueryString()->links('pagination::bootstrap-5') }}
    </section>

    <section class="card-soft p-3">
        <h2 class="h5 mb-3">Lifecycle History</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Event</th>
                        <th scope="col">Units</th>
                        <th scope="col">Worker / Site</th>
                        <th scope="col">Recorded By</th>
                        <th scope="col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $log)
                    <tr>
                        <td>{{ ($log->occurred_on ?? $log->created_at)?->format('d M Y') }}</td>
                        <td>{{ \App\Models\AmAssetLog::ACTION_LABELS[$log->action_type] ?? $log->action_type }}</td>
                        <td>{{ $log->qty }}</td>
                        <td>
                            {{ trim(($log->user->first_name ?? '').' '.($log->user->last_name ?? '')) ?: '&mdash;' }}
                            @if(!empty($log->project->project_name))
                            <small class="d-block">{{ $log->project->project_name }}</small>
                            @endif
                        </td>
                        <td>{{ trim(($log->performer->first_name ?? '').' '.($log->performer->last_name ?? '')) ?: '&mdash;' }}</td>
                        <td class="text-break">{{ $log->condition_note ?? '&mdash;' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-body-secondary">No lifecycle events recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $history->withQueryString()->links('pagination::bootstrap-5') }}
    </section>
</section>
@endsection