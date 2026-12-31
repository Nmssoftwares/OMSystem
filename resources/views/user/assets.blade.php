@extends('user.layouts.app')
@section('title', 'Assets')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <span class="circle field-icon"><i class="bi bi-box-seam"></i></span>
        <h5 class="fw-bold mb-0">Assigned Assets</h5>
    </div>
    <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-2">
        {{ $assets->count() }} {{ $assets->count() === 1 ? 'Asset' : 'Assets' }}
    </span>
</div>

<div class="card monthly-card overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table history table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Asset</th>
                        <th>Code / Serial</th>
                        <th>Assigned Date</th>
                        <th>Qty</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $index => $item)
                        @php
                            $asset = $item->asset ?? $item;
                            $assignedDate = $item->assigned_date ?? $item->issued_date ?? $item->created_at;
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-semibold">{{ $asset->name ?? $asset->asset_name ?? '-' }}</td>
                            <td>{{ $asset->asset_code ?? $asset->code ?? $asset->serial_number ?? '-' }}</td>
                            <td>{{ $assignedDate ? \Carbon\Carbon::parse($assignedDate)->format('d M Y') : '-' }}</td>
                            <td>{{ $item->quantity ?? 1 }}</td>
                            <td>
                                <span class="badge rounded-pill bg-success-subtle text-success px-2 py-1">
                                    {{ $item->status ?? 'Assigned' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No assets are currently assigned to you.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection