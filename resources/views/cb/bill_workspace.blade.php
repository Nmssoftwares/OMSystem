@extends('cb.layouts.app')

@section('styles')
    @include('cb.partials.letterhead_styles')
    @include('cb.partials.measurement_styles')
@endsection

@section('content')
<div id="notice"></div>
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
<div id="billPaper" class="mx-auto" style="max-width: 900px">
    <article class="letter-paper" data-bs-theme="light">
        <div class="letter-sheet">
            @include('cb.partials.letterhead')
            <form method="POST" action="{{ route('cb.bills.update', $bill->id) }}">
                @csrf
                @method('PUT')
                <h2 class="bill-caption text-center fw-bold text-body">INVOICE</h2>
                <div class="row g-3">
                    @foreach(['bill_no' => 'BILL NO', 'bill_date' => 'BILL DATE', 'to_name' => 'TO', 'to_address' => 'ADD'] as $field => $label)
                        <div class="{{ str_starts_with($field, 'bill_') ? 'col-sm-6' : 'col-12' }}">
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
                    @endforeach
                </div>
                @include('cb.partials.measurements')
            </form>
        </div>
    </article>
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
