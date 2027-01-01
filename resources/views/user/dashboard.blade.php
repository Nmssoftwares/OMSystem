@extends('user.layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
$money = fn ($value) => '₹'.number_format((float) $value, 2);
$duration = fn ($value) => $value.($value == 1 ? ' day' : ' days');
$hasPay = isset($salary);
$percentSafe = min(100, max(0, (float) ($percent ?? 0)));
$adj = (float) ($settlementAdjustment ?? 0);
$adjNote = $adj != 0
? ($adj > 0 ? ' (+'.$money($adj).' credit)' : ' (-'.$money(abs($adj)).' debit)')
: '';
$cards = [];
if ($hasPay) {
$cards[] = $extraAdvance > 0
? ['Extra Advance Taken', $money($extraAdvance), 'exclamation-triangle', 'over', 'Taken extra above salary']
: ['Remaining Salary', $money($remainingSalary), 'wallet2', 'lead-value', 'Balance to be paid'];
$cards[] = ['Total Salary', $money($salary), 'cash-stack', 'earned', $duration($units).' × '.$money($rate).' per day'.$adjNote];
$cards[] = ['Total Advance', $money($upaad), 'arrow-down-circle', 'advance', 'Deducted from salary'];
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
                <h2 class="fs-6 fw-semibold">Advance vs Salary</h2>
                <span class="badge rounded-pill summary-tag">{{ round($percentSafe) }}% taken</span>
            </div>
            <div class="progress split-track my-4 {{ ($hasPay && $salary > 0) ? 'has-pay' : '' }}" role="progressbar"
                aria-label="Share of salary taken" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($percentSafe) }}">
                <div class="progress-bar" style="width:{{ $percentSafe }}%"></div>
            </div>
            <div class="row g-2 mb-0">
                <div class="col-6">
                    <dl class="mb-0 mini-stat h-100">
                        <dt>Advance Taken</dt>
                        <dd>₹{{ number_format($upaad ?? 0, 2) }}</dd>
                    </dl>
                </div>
                <div class="col-6">
                    <dl class="mb-0 mini-stat {{ ($extraAdvance ?? 0) > 0 ? 'text-danger-emphasis' : 'remaining' }} h-100">
                        <dt>{{ ($extraAdvance ?? 0) > 0 ? 'Extra Advance Taken' : 'Remaining Salary' }}</dt>
                        <dd>₹{{ number_format(($extraAdvance ?? 0) > 0 ? $extraAdvance : ($remainingSalary ?? 0), 2) }}</dd>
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