@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <!-- Top Filter & Export Bar -->
                <div class="row g-3 align-items-end mb-3">
                    <div class="col-md-3">
                        <form method="GET" action="{{ route('at.report.monthly') }}" id="monthlyFilterForm">
                            <div class="input-floating-wrap">
                                <input
                                    type="month"
                                    class="form-control no-type-date"
                                    id="filter_month"
                                    name="month"
                                    value="{{ $selectedMonth }}"
                                    max="{{ $maxMonth }}"
                                    required>
                                <label class="form-label-joint">Select Month</label>
                            </div>
                        </form>
                    </div>

                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control" id="workerSearchInput" placeholder=" ">
                            <label class="form-label-joint">Search Employee / Code...</label>
                        </div>
                    </div>

                    <div class="col-md-6 text-md-end">
                        <div class="dt-buttons d-inline-flex gap-1">
                            <a href="{{ route('at.report.monthly.excel', ['month' => $selectedMonth]) }}" class="buttons-excel dt-button">
                                <span>Excel</span>
                            </a>
                            <a href="{{ route('at.report.monthly.pdf', ['month' => $selectedMonth]) }}" class="buttons-pdf dt-button">
                                <span>PDF</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Legend -->
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
                    <span class="fw-bold text-muted">Status Legend:</span>
                    @foreach($statusMeta as $code => $meta)
                    <span class="badge bg-{{ $meta['badge'] }}">
                        {{ $shortCodes[$code] ?? $code }} = {{ $meta['label'] }} ({{ number_format((float) $meta['units'], 1) }})
                    </span>
                    @endforeach
                </div>

                <!-- Calendar Grid -->
                @php
                $grandTotalUnits = 0.0;
                @endphp

                <div class="table-responsive" style="max-height: 580px; overflow: auto;">
                    <table class="table table-bordered table-hover table-sm align-middle mb-0 text-center" id="monthlyCalendarTable" style="font-size: 11px; min-width: 1160px;">
                        <thead class="table-light sticky-top" style="z-index: 3;">
                            <tr>
                                <th class="text-start bg-light" style="min-width: 210px; position: sticky; left: 0; z-index: 4;">
                                    Employee / Worker ({{ $monthLabel }})
                                </th>
                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                    $dayObj=$monthCarbon->copy()->day($d);
                                    $isSunday = $dayObj->isSunday();
                                    @endphp
                                    <th class="{{ $isSunday ? 'text-danger bg-danger-subtle' : '' }}" style="min-width: 30px;" title="{{ $dayObj->format('D, d M Y') }}">
                                        <div>{{ $d }}</div>
                                        <small class="fw-normal" style="font-size: 9px;">{{ substr($dayObj->format('D'), 0, 1) }}</small>
                                    </th>
                                    @endfor
                                    <th class="bg-light" style="min-width: 68px;">Total Units</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            @php
                            $uid = (int) $user->id;
                            $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                            $isAdmin = (int) $user->role === 2;
                            $searchKey = strtolower($fullName . ' ' . ($user->employee_code ?? '') . ' ' . ($user->designation ?? ''));
                            $totalUnits = (float) ($userTotals[$uid] ?? 0.0);
                            $grandTotalUnits += $totalUnits;
                            @endphp
                            <tr class="calendar-user-row" data-search="{{ $searchKey }}">
                                <td class="text-start bg-white" style="position: sticky; left: 0; z-index: 2;">
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 200px;">
                                        @if($user->employee_code)
                                        <span class="badge bg-light text-dark border me-1">{{ $user->employee_code }}</span>
                                        @endif
                                        {{ $fullName ?: 'N/A' }}
                                        @if($isAdmin)
                                        <span class="badge bg-info-subtle text-info border ms-1">Admin</span>
                                        @endif
                                    </div>
                                    @if($user->designation)
                                    <small class="text-muted d-block text-truncate" style="max-width: 200px;">{{ $user->designation }}</small>
                                    @endif
                                </td>

                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                    $cell=$matrix[$uid][$d] ?? null;
                                    $dayObj=$monthCarbon->copy()->day($d);
                                    $isSunday = $dayObj->isSunday();
                                    @endphp
                                    @if($cell)
                                    @php
                                    $c = $cell['code'];
                                    $meta = $statusMeta[$c] ?? ['label' => 'Unknown', 'badge' => 'secondary'];
                                    $short = $shortCodes[$c] ?? (string) $c;
                                    $tip = $dayObj->format('d-M-Y') . ' - ' . $meta['label'] . ' (' . number_format($cell['units'], 1) . 'u)' . (!empty($cell['remarks']) ? ' | ' . $cell['remarks'] : '');
                                    @endphp
                                    <td title="{{ $tip }}">
                                        <span class="badge bg-{{ $meta['badge'] }}" style="font-size: 10px; padding: 3px 4px;">{{ $short }}</span>
                                    </td>
                                    @else
                                    <td class="{{ $isSunday ? 'bg-danger-subtle text-danger' : 'text-muted' }}" title="{{ $dayObj->format('d-M-Y') }} - Not Marked">
                                        &middot;
                                    </td>
                                    @endif
                                    @endfor

                                    <td class="fw-bold text-dark bg-light">
                                        {{ number_format($totalUnits, 1) }}
                                    </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $daysInMonth + 2 }}" class="text-muted py-4">
                                    No active employees or admins found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if($users->count() > 0)
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="text-start bg-light" style="position: sticky; left: 0; z-index: 2;">Grand Total Units</td>
                                <td colspan="{{ $daysInMonth }}" class="text-end text-muted">{{ $monthLabel }}</td>
                                <td class="text-success">{{ number_format($grandTotalUnits, 1) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        $('#filter_month').on('change', function() {
            if ($(this).val()) {
                $('#monthlyFilterForm').submit();
            }
        });

        $('#workerSearchInput').on('keyup input', function() {
            const term = $(this).val().toLowerCase().trim();
            $('#monthlyCalendarTable tbody tr.calendar-user-row').each(function() {
                const text = $(this).data('search') || '';
                $(this).toggle(text.indexOf(term) !== -1);
            });
        });
    });
</script>
@endsection