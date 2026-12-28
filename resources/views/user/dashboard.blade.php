@extends('user.layouts.app')
@section('title', 'Dashboard')
@section('content')
    @include('user.metrics')
    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            @include('user.advance_summary')
        </div>
        <div class="col-lg-5">
            <section class="card monthly-card h-100 shadow-sm p-3">
                <h2 class="fs-6 fw-semibold">Attendance Summary</h2>
                <dl class="d-flex flex-column justify-content-evenly flex-grow-1 mt-2 mb-0">
                    @foreach([
                        ['Total Attendance', $units, 'calendar-check', 'attendance'],
                        ['Absent', $absent, 'calendar-x', 'missed'],
                        ['Overtime (OT)', $ot, 'clock-history', 'overtime'],
                    ] as [$label, $value, $icon, $style])
                        <div class="day-stat {{ $style }}">
                            <dt class="d-flex align-items-center gap-2">
                                <i class="sa-metric-icon bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
                            </dt>
                            <dd>{{ $value }} {{ $value == 1 ? 'day' : 'days' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
@endsection
