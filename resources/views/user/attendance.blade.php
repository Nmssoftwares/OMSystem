@extends('user.layouts.app')
@section('title', 'Attendance')
@section('content')
    @php
        $codes = \App\Models\AtAttendance::STATUS_META;
        $counts = $days->countBy('attendance_code');
        $presentCount = $counts->get(\App\Models\AtAttendance::CODE_PRESENT, 0);
        $halfDayCount = $counts->get(\App\Models\AtAttendance::CODE_HALF_DAY, 0);
        $otCount = $days->whereIn('attendance_code', [
            \App\Models\AtAttendance::CODE_ONE_HALF_DAY,
            \App\Models\AtAttendance::CODE_DOUBLE_DAY,
            \App\Models\AtAttendance::CODE_TWO_HALF_DAY,
        ])->count();
        $tones = [0 => 'absent', 1 => 'present', 2 => 'half', 3 => 'ot', 4 => 'ot', 5 => 'ot'];
        $labels = ['Absent','Present','Half day','Overtime','Night overtime','Extended overtime'];
    @endphp
    <section class="card monthly-card worker-calendar shadow-sm rounded-3 p-3" aria-label="Attendance for {{ $month->format('F Y') }}">
        <div class="week">
            @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $weekday)
                <span class="weekday">{{ $weekday }}</span>
            @endforeach
            @for($i = 0; $i < $month->dayOfWeek; $i++)
                <span aria-hidden="true"></span>
            @endfor
            @for($i = 1; $i <= $month->daysInMonth; $i++)
                @php
                    $date = $month->day($i);
                    $code = $days->get($i)?->attendance_code;
                    $label = $labels[$code] ?? 'Unmarked';
                @endphp
                <time datetime="{{ $date->toDateString() }}" class="day {{ $tones[$code] ?? 'unmarked' }}"
                      @if($date->isToday()) aria-current="date" @endif>
                    <span>{{ $i }}</span>
                    <span class="mark-label" title="{{ $label }}">{{ $codes[$code]['short'] ?? '—' }}</span>
                    <span class="visually-hidden">{{ $label }}</span>
                </time>
            @endfor
        </div>
        <footer class="d-flex flex-wrap gap-2 mt-3 pt-2 pb-1 border-top">
            @foreach($codes as $number => $code)
                <span class="key rounded-pill {{ $tones[$number] }}"><b>{{ $code['short'] }}</b> · {{ $labels[$number] }}</span>
            @endforeach
            <span class="key rounded-pill unmarked">— Unmarked</span>
        </footer>
    </section>
    <div class="attendance-summary mt-3" role="group" aria-label="Monthly attendance">
        <span class="present" title="Full days">P: {{ $presentCount }}</span>
        <span class="half" title="Half days">HD: {{ $halfDayCount }}</span>
        <span class="absent" title="Absent days">A: {{ $absent }}</span>
        <span class="extra" title="Days with overtime">OT: {{ $otCount }}</span>
        <span class="total" title="Total payable days">Total: {{ $units }} d</span>
    </div>
@endsection
