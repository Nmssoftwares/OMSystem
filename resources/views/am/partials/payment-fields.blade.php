@php
$prefix =$prefix ?? 'am-pay';
$amountName =$amountName ?? 'paid_amount';
$amountId = $amountId ?? ($prefix . '-paid-amount');
$amountLabel =$amountLabel ?? 'Paid Amount (&#8377;)';
$amountRequired =$amountRequired ?? false;
$modeId =$modeId ?? ($prefix . '-payment-mode');$accountId = $accountId ?? ($prefix . '-bank-account-id');
$hintId =$hintId ?? ($prefix . '-payment-bank-hint');$refId = $refId ?? ($prefix . '-payment-ref');
$notesId = $notesId ?? ($prefix . '-payment-notes');
$statusHintId =$statusHintId ?? null;
$wrapperClass =$wrapperClass ?? '';
@endphp

<div class="row g-3 {{ $wrapperClass }}" id="{{ $prefix }}-payment-section">
    <div class="col-md-4">
        <div class="input-floating-wrap">
            <input type="number"
                name="{{ $amountName }}"
                id="{{ $amountId }}"
                class="form-control"
                min="0"
                max="999999999.99"
                step="0.01"
                placeholder=" "
                @if($amountRequired) required @endif>
            <label class="form-label-joint" for="{{ $amountId }}">{{ $amountLabel }}@if($amountRequired)*@endif</label>
        </div>
        @if($statusHintId)
        <div class="small text-muted mt-1" id="{{ $statusHintId }}"></div>
        @endif
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <select name="payment_mode" id="{{ $modeId }}" class="form-select">
                @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey =>$modeLabel)
                <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                @endforeach
            </select>
            <label class="form-label-joint" for="{{ $modeId }}">Payment Mode</label>
        </div>
    </div>

    <div class="col-md-4">
        <div class="input-floating-wrap">
            <select name="bank_account_id" id="{{ $accountId }}" class="form-select">
                <option value="" data-balance="">Select Account</option>
            </select>
            <label class="form-label-joint" for="{{ $accountId }}">Account (Cash / Bank)</label>
        </div>
        <div class="small text-muted mt-1" id="{{ $hintId }}"></div>
    </div>

    <div class="col-md-6">
        <div class="input-floating-wrap">
            <input type="text" name="payment_reference_no" id="{{ $refId }}" class="form-control" maxlength="120" placeholder=" ">
            <label class="form-label-joint" for="{{ $refId }}">Reference / Txn No.</label>
        </div>
    </div>

    <div class="col-md-6">
        <div class="input-floating-wrap">
            <input type="text" name="payment_notes" id="{{ $notesId }}" class="form-control" maxlength="500" placeholder=" ">
            <label class="form-label-joint" for="{{ $notesId }}">Payment Notes</label>
        </div>
    </div>
</div>