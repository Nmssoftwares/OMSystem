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
