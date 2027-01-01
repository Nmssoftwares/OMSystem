@extends('user.layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
$money = fn ($value) => '₹'.number_format($value, 2);
$duration = fn ($value) => $value.($value == 1 ? ' day' : ' days');
$cards = [];
if (isset($salary)) {
$cards[] = $extraAdvance > 0
? ['Extra Advance Taken', $money($extraAdvance), 'exclamation-triangle', 'over', 'Taken extra above sallary']
: ['Remaining Sallary', $money($remainingSalary), 'wallet2', 'lead-value', 'Balance to be paid'];
$cards[] = ['Total Sallary', $money($salary), 'cash-stack', 'earned', $duration($units).' × '.$money($rate).' per day'];
$cards[] = ['Total Advance', $money($upaad), 'arrow-down-circle', 'advance', 'Deducted from sallary'];
} else {
$cards[] = ['Total Attendance', $duration($units), 'calendar-check', 'attendance', 'Paid days including overtime'];
$cards[] = ['Absent', $duration($absent), 'calendar-x', 'missed', 'Days marked absent'];
$cards[] = ['Overtime (OT)', $duration($ot), 'clock-history', 'overtime', 'Extra time in days'];
}
@endphp
<div class="row g-3">
    @foreach($cards as [$label, $value, $icon, $style, $note])
    <div class="col-lg-4 col-md-6">
        <article class="sa-metric-card h-100 {{ $style }}">
            <div class="metric-copy">
                <div class="sa-metric-lbl">{{ $label }}</div>
                <div class="sa-metric-val">{{ $value }}</div>
                <div class="metric-note">{{ $note }}</div>
            </div>
            <i class="sa-metric-icon bi bi-{{ $icon }}" aria-hidden="true"></i>
        </article>
    </div>
    @endforeach
</div>
<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <section class="card monthly-card shadow-sm h-100 p-3">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <h2 class="fs-6 fw-semibold">Advance vs Sallary</h2>
                <span class="badge rounded-pill summary-tag">{{ round($percent) }}% taken</span>
            </div>
            <div class="progress split-track my-4 {{ $salary > 0 ? 'has-pay' : '' }}" role="progressbar"
                aria-label="Share of sallary taken" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($percent) }}">
                <div class="progress-bar" style="width:{{ $percent }}%"></div>
            </div>
            <div class="row g-2 mb-0">
                <div class="col-6">
                    <dl class="mb-0 mini-stat h-100">
                        <dt>Advance Taken</dt>
                        <dd>₹{{ number_format($upaad, 2) }}</dd>
                    </dl>
                </div>
                <div class="col-6">
                    <dl class="mb-0 mini-stat {{ $extraAdvance > 0 ? 'text-danger-emphasis' : 'remaining' }} h-100">
                        <dt>{{ $extraAdvance > 0 ? 'Extra Advance Taken' : 'Remaining Sallary' }}</dt>
                        <dd>₹{{ number_format($extraAdvance > 0 ? $extraAdvance : $remainingSalary, 2) }}</dd>
                    </dl>
                </div>
            </div>
        </section>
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