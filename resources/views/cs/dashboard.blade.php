@extends('cs.layouts.app')

@section('content')
<section class="section">
    <header class="view-page-header shadow-sm mb-3">
        <h1 class="view-page-title mb-0"><i class="bi bi-gear text-primary me-1"></i>Company Setting</h1>
    </header>
    @foreach($summary as $key => $metrics)
        <h2 class="h6 mt-4">
            <a href="{{ route('cs.'.$key.'.index') }}">
                <i class="bi bi-{{ $key === 'units' ? 'rulers' : 'tags' }} me-1"></i>{{ ucfirst($key) }}
            </a>
        </h2>
        <div class="row g-3">
            @foreach($metrics as $label => $count)
                @php
                    $color = ['Total' => 'primary', 'Active' => 'success', 'Inactive' => 'warning'][$label];
                    $icon = ['Total' => 'collection', 'Active' => 'check-circle', 'Inactive' => 'pause-circle'][$label];
                @endphp
                <div class="col-sm-4">
                    <div class="card-soft shadow-sm p-3 border-start border-4 border-{{ $color }} d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small fw-semibold text-uppercase text-body-secondary">{{ $label }}</div>
                            <div class="fs-4 fw-bold">{{ number_format($count) }}</div>
                        </div>
                        <i class="bi bi-{{ $icon }} fs-4 rounded-3 px-2 py-1 bg-{{ $color }}-subtle text-{{ $color }}"></i>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</section>
@endsection
