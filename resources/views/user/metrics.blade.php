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
