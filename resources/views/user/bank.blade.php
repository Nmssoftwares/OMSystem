@extends('user.layouts.app')
@section('title', 'Bank Account')
@section('content')
    <style>
        .payout .passbook {
            background:linear-gradient(115deg,#0f2a52,#224e7e);
            color:#fff;
            border-radius:12px;
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(min(100%,165px),1fr));
            gap:16px;
        }
        .payout dt {font-size:.78rem;font-weight:500;color:var(--muted)}
        .payout .passbook dt {color:#d2e5ff}
        .payout dd {margin:4px 0 0;font-weight:600;overflow-wrap:anywhere}
        .payout .detail {
            background:var(--inset);
            border:1px solid var(--edge);
            border-radius:10px;
            padding:10px 14px;
            min-width:0;
        }
        .payout .bank-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .payout .contact-note {font-size:.83rem;color:var(--muted);border-top:1px solid var(--edge)}
        @media(max-width:420px){.payout .bank-grid {grid-template-columns:1fr}}
    </style>
    @forelse($accounts as $account)
        <section class="payout mb-4">
            <header class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3">
                <h2 class="fs-6 fw-semibold d-flex align-items-center gap-2 mb-0">
                    <i class="bi bi-bank" aria-hidden="true"></i>Bank &amp; UPI Details
                </h2>
                <span class="badge rounded-pill px-3 py-2 {{ $account->is_verified ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                    <i class="bi {{ $account->is_verified ? 'bi-check-circle-fill' : 'bi-clock' }} me-1" aria-hidden="true"></i>
                    {{ $account->is_verified ? 'Verified' : 'Unverified' }}
                </span>
            </header>
            <div class="row g-3">
                <div class="col-lg-7">
                    <article class="card monthly-card rounded-3 shadow-sm p-3 p-md-4 h-100">
                        <h3 class="fs-6 fw-semibold mb-3"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Bank Account Details</h3>
                        <dl class="passbook p-3 mb-3">
                            <div><dt>Bank Name</dt><dd>{{ $account->bank_name ?? '—' }}</dd></div>
                            <div><dt>Account Number</dt><dd>{{ $account->account_number ?? '—' }}</dd></div>
                        </dl>
                        <dl class="bank-grid mb-0">
                            <div class="detail"><dt>Account Holder</dt><dd>{{ $account->account_holder_name ?? '—' }}</dd></div>
                            <div class="detail"><dt>IFSC Code</dt><dd>{{ $account->ifsc_code ?? '—' }}</dd></div>
                            <div class="detail"><dt>Branch</dt><dd>{{ $account->branch_name ?? '—' }}</dd></div>
                            <div class="detail">
                                <dt>Bank Proof</dt>
                                <dd class="d-flex flex-wrap gap-2 align-items-center">
                                    <span class="badge rounded-pill {{ $account->proof_available ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $account->proof_available ? 'On file' : 'Not uploaded' }}
                                    </span>
                                    @if($account->proof_available)
                                        <button type="button" class="btn btn-outline-primary circle p-0" aria-label="Preview bank proof"
                                                data-bs-toggle="modal" data-bs-target="#preview" data-title="Bank Proof"
                                                data-proof="{{ route('user.bank.proof', ['account' => $account->id]) }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </article>
                </div>
                <div class="col-lg-5">
                    <article class="card monthly-card rounded-3 shadow-sm p-3 p-md-4 h-100">
                        <h3 class="fs-6 fw-semibold mb-3"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>UPI Details</h3>
                        <dl class="d-grid gap-3">
                            <div class="detail"><dt>UPI ID</dt><dd>{{ $account->upi_id ?? '—' }}</dd></div>
                            <div class="detail"><dt>UPI Number</dt><dd>{{ $account->upi_number ?? '—' }}</dd></div>
                        </dl>
                        <p class="contact-note d-flex gap-2 mt-auto mb-0 pt-3">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            To update your bank or UPI details, please contact Admin.
                        </p>
                    </article>
                </div>
            </div>
        </section>
    @empty
        <section class="card monthly-card rounded-3 shadow-sm text-center px-3 py-5 align-items-center">
            <i class="bi bi-bank circle field-icon fs-5 mb-3" aria-hidden="true"></i>
            <p class="fw-semibold mb-0">Bank details not added yet. Please contact Admin.</p>
        </section>
    @endforelse
    @include('user.preview')
@endsection
