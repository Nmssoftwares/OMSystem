@extends('shared.layouts.app')

@section('styles')
    @include('cb.partials.letterhead_styles')
    @include('cb.partials.measurement_styles')
    <style>
        @media screen {
            .cb-workspace, .cb-workspace > .view-page-header,
            #billPaper, #billPaper .letter-paper, #billPaper .letter-sheet {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                box-sizing: border-box;
            }
            .cb-workspace > .view-page-header > div,
            #billPaper form > .row > * {
                min-width: 0;
                overflow-wrap: anywhere;
            }
            #billPaper #cbSheet .bill-table-wrap { max-width: 100%; }
            #cbSheet select[x-model="row.type"] {
                flex: 0 0 125px;
                width: 125px;
                min-width: 125px;
                padding-inline: 9px 26px;
            }
            #cbSheet input[x-model="row.description"] {
                flex: 1 1 0;
                min-width: 0;
                width: auto;
            }
        }
        #billPaper .letter-head { gap: 16px; justify-content: space-between; }
        @media print, screen and (min-width: 701px) {
            #billPaper .letter-head {
                display: grid !important;
                grid-template-columns: minmax(max-content, 1fr) minmax(0, 3fr) minmax(max-content, 1fr);
                align-items: center;
            }
            #billPaper .letter-contact { justify-self: end; text-align: right; overflow: visible; }
        }
        #billPaper .letter-mark { width: 90px; height: 68px; flex-basis: 68px; border-radius: 6px; }
        #billPaper #previewLogo { max-height: 68px; max-width: 90px; object-fit: contain; border-radius: 6px; }
        #billPaper #previewName { font-size: 1.6rem; letter-spacing: .025em; }
        #billPaper #previewTagline { margin: 3px 0 4px; }
        #billPaper .letter-address { font-size: .8rem; line-height: 1.4; }
        #billPaper .letter-phone { font-weight: 700; line-height: 1.5; white-space: nowrap; }
        #billPaper .letter-rule { margin: 12px 0 10px; height: 0; border: 0; border-bottom: 2px solid #0f2a52; }
        #billPaper .bill-caption { margin-bottom: 8px; }
        #billPaper .invoice-meta { --bs-gutter-y: .5rem; }
        #billPaper .invoice-meta .form-label { margin-bottom: .2rem; font-size: .78rem; }
        #billPaper .invoice-meta :is(.form-control, .form-select) {
            padding-block: .35rem; font-size: .9rem; border-color: #dce3ec;
        }
        @media print {
            @page { size: A4; margin: 10mm 12mm; }
            .cb-workspace { padding: 0 !important; }
            #billPaper { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            #billPaper .letter-paper::before,
            #billPaper :is(.d-print-none, [role="button"], [role="toolbar"], .cb-choices) { display: none !important; }
            #billPaper .letter-mark { border: 0; box-shadow: none; }
            #billPaper #previewName { overflow: visible; white-space: normal; overflow-wrap: anywhere; }
            #billPaper .letter-head, #billPaper .invoice-meta { break-inside: avoid; }
            #billPaper .invoice-meta > .col-sm-4 { width: 50%; flex: 0 0 50%; }
            #billPaper .invoice-meta > div {
                display: flex; gap: 8px; align-items: baseline; border-bottom: 1px solid #e2e8f0;
                padding-bottom: 3px; font-size: 10pt;
            }
            #billPaper .invoice-meta .form-label { min-width: 5rem; margin: 0; }
            #billPaper .metadata-copy { min-width: 0; }
            #billPaper #cbSheet { margin-top: 8px !important; }
            #billPaper #cbSheet .bill-grand-total td { background: #0f2a52 !important; color: white !important; }
        }
    </style>
@endsection

@section('content')
<div id="notice"></div>
<div class="cb-workspace container-fluid px-2 px-md-3">
<header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1 class="view-page-title mb-1"><i class="bi bi-receipt text-primary me-1"></i>{{ $bill->project->project_name }}</h1>
        <span class="small text-body-secondary">Draft #{{ $bill->id }}</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('cb.letterpads.index') }}">Back to Billing</a>
        <button type="button" class="btn view-page-action" id="editHeader">
            <i class="bi bi-pencil me-1"></i>Edit Header / Letterpad
        </button>
    </div>
</header>
<div id="billPaper">
    <article class="letter-paper" data-bs-theme="light">
        <div class="letter-sheet">
            @include('cb.partials.letterhead')
            <form method="POST" action="{{ route('cb.bills.update', $bill->id) }}">
                @csrf
                @method('PUT')
                <h2 class="bill-caption text-center fw-bold text-body">INVOICE</h2>
                <div class="row g-3 invoice-meta">
                    @foreach(['bill_no' => 'BILL NO', 'bill_date' => 'BILL DATE', 'to_name' => 'TO', 'to_address' => 'ADD'] as $field => $label)
                        <div class="{{ str_starts_with($field, 'bill_') ? 'col-sm-4' : 'col-12' }}">
                            <label class="form-label fw-semibold small text-body" for="{{ $field }}">{{ $label }}</label>
                            @if($field === 'to_address')
                                <textarea class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}" maxlength="16000" rows="2">{{ old($field, $bill->$field) }}</textarea>
                            @else
                                <input class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}"
                                    type="{{ $field === 'bill_date' ? 'date' : 'text' }}" maxlength="{{ $field === 'bill_no' ? 50 : 255 }}"
                                    value="{{ old($field, $bill->$field) }}">
                            @endif
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @if($field === 'bill_date')
                            <div class="col-sm-4 d-print-none">
                                <label for="quotation_id" class="form-label fw-semibold small text-body">Quotation SR No.</label>
                                <select id="quotation_id" name="quotation_id" class="form-select"
                                    data-project="{{ $bill->project_id }}"
                                    data-letterpad="{{ $bill->letterpad_id }}"
                                    data-category-rates="{{ route('cb.projects.quotation-category-rates', ['project' => $bill->project_id, 'letterpad_id' => $bill->letterpad_id]) }}" aria-describedby="quotation-feedback">
                                    <option value="">None / Manual Rates</option>
                                    @foreach($quotations as $quote)
                                        <option value="{{ $quote->id }}" @selected($bill->quotation_id == $quote->id)
                                            data-rates="{{ route('cb.quotations.rates', $quote->id) }}">
                                            SR #{{ $quote->sr_no }} - {{ $quote->quotation_no }}{{ $quote->quotation_date ? ' ('.date('d-m-Y', strtotime($quote->quotation_date)).')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small id="quotation-feedback" role="status"></small>
                            </div>
                        @endif
                    @endforeach
                </div>
                @include('cb.partials.measurements')
            </form>
        </div>
    </article>
</div>
</div>
@include('cb.partials.letterpad_editor')
@endsection

@section('scripts')
@include('cb.partials.measurement_scripts')
<script>
$(function () {
    @include('cb.partials.letterpad_scripts')

    const linked = {{ Illuminate\Support\Js::from($letterpad) }};
    renderLetterhead(linked);
    $('#editHeader').on('click', function () {
        $.getJSON(base + '/show/' + linked.id).done(openEditor)
            .fail(() => notice('Could not load the linked letterpad.', true));
    });

    function letterpadSaved(row) {
        renderLetterhead(row);
        notice('Letterpad updated for all linked bills.');
    }

    @if(session('saved'))
        notice(@json(session('saved')));
    @endif
});
</script>
@endsection
