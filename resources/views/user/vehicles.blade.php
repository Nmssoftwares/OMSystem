@extends('user.layouts.app')
@section('title', 'Vehicles')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <span class="circle field-icon"><i class="bi bi-truck"></i></span>
        <h5 class="fw-bold mb-0">Assigned Vehicles</h5>
    </div>
    <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-2">
        {{ $vehicles->count() }} {{ $vehicles->count() === 1 ? 'Vehicle' : 'Vehicles' }}
    </span>
</div>

<div class="card monthly-card overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table history table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vehicle</th>
                        <th>Project</th>
                        <th>Assigned From</th>
                        <th>Assigned To</th>
                        <th>Meter (Start / End)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vehicles as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-semibold">
                                {{ $item->vehicle->vehicle_number ?? '-' }}
                                <div class="small text-muted fw-normal">
                                    {{ $item->vehicle->vehicle_type ?? $item->vehicle->type ?? '' }}
                                </div>
                            </td>
                            <td>{{ $item->project->project_name ?? $item->project->name ?? '-' }}</td>
                            <td>{{ $item->assigned_from ? $item->assigned_from->format('d M Y') : '-' }}</td>
                            <td>{{ $item->assigned_to ? $item->assigned_to->format('d M Y') : 'Ongoing' }}</td>
                            <td>{{ $item->start_meter ?? '-' }} / {{ $item->end_meter ?? '-' }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $item->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} px-2 py-1 text-capitalize">
                                    {{ $item->status ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No vehicles are currently assigned to you.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection