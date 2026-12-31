@extends('shared.layouts.app')

@section('content')
<header class="view-page-header shadow-sm mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <h1 class="view-page-title mb-0"><i class="bi bi-receipt text-primary me-1"></i>{{ $bill->project_name }}</h1>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="{{ route('ps.client-bills.project', $bill->project_id) }}">Project Bills</a>
        <a class="btn view-page-action" href="{{ route('ps.client-bills.pdf', $bill->id) }}"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>
    </div>
</header>
<div class="card-soft shadow-sm p-3 p-md-4 mx-auto overflow-auto" style="max-width:960px">
    @include('ps.pdf.client_bill')
</div>
@endsection
