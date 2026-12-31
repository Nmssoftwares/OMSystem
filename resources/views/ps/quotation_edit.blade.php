@extends('shared.layouts.app')

@section('styles')
<style>
    .ps-quote .quote-primary { background: #0f2a52; color: white; border-color: #0f2a52; }
    .ps-quote .quote-primary:hover { filter: brightness(1.2); }
    .ps-quote .rate-entry { min-width: 8rem; }
    .ps-quote .category-entry { min-width: 12rem; }
    .ps-quote .money { font-variant-numeric: tabular-nums; }
    .ps-quote th { white-space: nowrap; }
    [data-theme="dark"] .ps-quote .card { background: var(--bs-body-bg); color: var(--bs-body-color); }
</style>
@endsection

@section('content')
<div class="ps-quote">
    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <h5 class="mb-0 me-2">{{ $readOnly ? 'Rate sheet' : 'Quotation' }} · {{ $project->project_name }}</h5>
                <span class="badge quote-primary">SR No. #{{ $quote->sr_no ?? $next }}</span>
                @if($quote)<span class="badge text-bg-secondary">{{ ucfirst($quote->status) }}</span>@endif
                @if($historical)<span class="badge text-bg-warning"><i class="bi bi-lock"></i> Locked / Historical</span>@endif
                @if($readOnly)
                    <a class="btn btn-sm btn-outline-primary ms-auto" href="{{ route('ps.quotations.edit', $latest->id) }}">Open Latest · SR #{{ $latest->sr_no }}</a>
                @elseif($quote)
                    <select class="form-select w-auto ms-auto" aria-label="Switch revision" onchange="location.assign(this.value)">
                        @foreach($versions as $version)
                            <option value="{{ route('ps.quotations.edit', $version->id) }}" @selected($version->id == $quote->id)>
                                SR #{{ $version->sr_no }} · {{ $version->quotation_no }} · {{ $version->status }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($readOnly)
                <p>{{ $quote->quotation_no }} · {{ $quote->quotation_date }} · {{ $letterpads[$quote->letterpad_id] ?? 'Unavailable letterpad' }}</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Category</th><th>Unit</th><th class="text-end">Price (₹)</th></tr></thead>
                        <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>{{ $categories[$item['category_id']] ?? $item['custom_category_name'] ?? 'Unavailable category' }}</td>
                                <td>{{ $units[$item['unit_id']] ?? 'Unavailable unit' }}</td>
                                <td class="text-end money">{{ number_format((float) $item['price'], 2, '.', '') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No rates saved for this revision.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                @php($priceOnly = ($quote->sr_no ?? 1) > 1)
                <form id="rates" method="post" action="{{ $quote ? route('ps.quotations.update', $quote->id) : route('ps.quotations.store') }}">
                    @csrf
                    @if($quote) @method('PUT') @endif
                    <input type="hidden" name="project_id" value="{{ $project->id }}">
                    <label class="form-label fw-semibold" for="letterpad">Letterpad</label>
                    @if($priceOnly)<input type="hidden" name="letterpad_id" value="{{ $quote->letterpad_id }}">@endif
                    <select @disabled($priceOnly) id="letterpad" name="letterpad_id" class="form-select mb-3" required>
                        <option value="">Choose letterpad</option>
                        @foreach($letterpads as $id => $name)
                            <option value="{{ $id }}" @selected(old('letterpad_id', $quote->letterpad_id ?? null) == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Category</th><th>Unit</th><th>Price (₹)</th><th></th></tr></thead>
                            <tbody id="lines">
                            @foreach($priceOnly ? $items : old('items', $items ?: [[]]) as $item)
                                <tr>
                                    <td class="category-entry">
                                        @if($priceOnly)
                                            <input type="hidden" name="items[{{ $loop->index }}][category_id]" value="{{ $item['category_id'] }}">
                                        @endif
                                        <select @disabled($priceOnly) class="form-select" name="items[{{ $loop->index }}][category_id]" aria-label="Category" data-category>
                                            <option value="">Custom category</option>
                                            @foreach($categories as $id => $name)
                                                <option value="{{ $id }}" @selected(($item['category_id'] ?? null) == $id)>{{ $name }}</option>
                                            @endforeach
                                        </select>
                                        <input class="form-control mt-2" name="items[{{ $loop->index }}][custom_category_name]" data-custom @readonly($priceOnly)
                                            placeholder="Custom category name" aria-label="Custom category name" maxlength="255" value="{{ $item['custom_category_name'] ?? '' }}">
                                    </td>
                                    <td class="rate-entry"><select class="form-select" name="items[{{ $loop->index }}][unit_id]" aria-label="Unit" required>
                                        <option value="">Choose unit</option>
                                        @foreach($units as $id => $name)
                                            <option value="{{ $id }}" @selected(($item['unit_id'] ?? null) == $id)>{{ $name }}</option>
                                        @endforeach
                                    </select></td>
                                    <td class="rate-entry"><input class="form-control money" type="number" name="items[{{ $loop->index }}][price]" aria-label="Price" required
                                        min="0" step="0.01" value="{{ $item['price'] ?? '' }}"></td>
                                    <td class="text-end"><button @if($priceOnly) hidden @endif type="button" class="btn btn-sm btn-outline-danger" data-remove>Remove</button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button @if($priceOnly) hidden @endif type="button" id="add-rate" class="btn btn-sm btn-outline-primary">+ Add Category</button>
                    @if($quote && ($items || $quote->status !== 'draft' || $latest->bills_count))
                        <p class="small mt-3 mb-0">Saves changes to the current revision. Use + New Revision to create a new SR No.</p>
                    @endif
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="submit" class="btn quote-primary">Save Quotation</button>
                        @if($quote)
                            <button type="submit" form="clone-saved" class="btn btn-outline-primary">+ New Revision</button>
                        @endif
                    </div>
                </form>
                @if($quote)
                    <form id="clone-saved" method="post" action="{{ route('ps.quotations.revise', $quote->id) }}"
                        onsubmit="return confirm('Copy saved rates to a new revision? Unsaved edits will be discarded.')">
                        @csrf
                    </form>
                @endif
            @endif
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h5 class="mb-3">Revision History</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase">
                        <tr><th>SR No.</th><th>Quotation No.</th><th>Date</th><th>Items Count</th><th>Status</th><th>Used in Bills</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    @forelse($versions as $version)
                        <tr>
                            <td class="fw-semibold">#{{ $version->sr_no }}</td>
                            <td>{{ $version->quotation_no }}</td>
                            <td>{{ $version->quotation_date }}</td>
                            <td>{{ $version->items_count }}</td>
                            <td>{{ ucfirst($version->status) }} @if($loop->first)<span class="badge quote-primary">Latest</span>@endif</td>
                            <td>{{ $version->bills_count }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('ps.quotations.edit', ['quotation' => $version->id, 'sheet' => 1]) }}">View</a>
                                @if($loop->first)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('ps.quotations.edit', $version->id) }}">Open Latest</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Save the first quotation to start the history.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@if(!$readOnly)
<script>
(() => {
    const lines = document.getElementById('lines');
    const template = lines.rows[0].cloneNode(true);
    let index = lines.rows.length;

    function syncCategory(row) {
        const custom = row.querySelector('[data-custom]');
        custom.hidden = custom.disabled = Boolean(row.querySelector('[data-category]').value);
        custom.required = !custom.disabled;
    }
    function addCategory() {
        const row = template.cloneNode(true);
        row.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace(/\[\d+\]/, '[' + index + ']');
            field.value = '';
        });
        index++;
        lines.append(row);
        syncCategory(row);
        row.querySelector('select').focus();
    }

    Array.from(lines.rows).forEach(syncCategory);
    document.getElementById('add-rate').addEventListener('click', addCategory);
    lines.addEventListener('change', event => {
        if (event.target.matches('[data-category]')) syncCategory(event.target.closest('tr'));
    });
    lines.addEventListener('click', event => {
        if (!event.target.matches('[data-remove]')) return;
        event.target.closest('tr').remove();
        if (!lines.rows.length) addCategory();
    });
})();
</script>
@endif
@endsection
