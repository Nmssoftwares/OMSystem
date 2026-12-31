@extends('shared.layouts.app')

@section('content')
<style>
    .pc-form-card {
        padding: 16px;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .pc-form-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .pc-form-title {
        margin: 0;
        color: #0f172a;
        font-size: 1rem;
        font-weight: 800;
    }

    .pc-balance-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        color: #15803d;
        font-size: 0.78rem;
        font-weight: 700;
    }

    [data-theme="dark"] .pc-form-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }

    [data-theme="dark"] .pc-form-head {
        border-bottom-color: rgba(255, 255, 255, 0.12);
    }

    [data-theme="dark"] .pc-form-title {
        color: #f1f5f9;
    }

    [data-theme="dark"] .pc-form-card .input-floating-wrap .form-control,
    [data-theme="dark"] .pc-form-card .input-floating-wrap .form-select {
        background-color: #1e293b;
        border-color: #475569;
        color: #f1f5f9;
    }

    [data-theme="dark"] .pc-form-card .input-floating-wrap .form-label-joint {
        background: var(--bs-body-bg);
        color: #cbd5e1;
    }

    [data-theme="dark"] .pc-form-card .input-floating-wrap .form-control:focus,
    [data-theme="dark"] .pc-form-card .input-floating-wrap .form-select:focus {
        border-color: #6b8eb5;
        box-shadow: 0 0 0 3px rgba(107, 142, 181, 0.2);
    }
</style>

@php
$tx = $transaction ?? null;
$selectedPaymentSource = ($tx && $tx->payment_mode === 'bank' && $tx->bank_account_id)
? (string) $tx->bank_account_id
: 'cash';
$formattedDate = ($tx && $tx->transaction_date)
? \Carbon\Carbon::parse($tx->transaction_date)->format('Y-m-d')
: '';
@endphp

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="pc-form-card position-relative">
                <div class="pc-form-head">
                    <div>
                        <h5 class="pc-form-title"><i class="bi bi-pencil-square text-primary me-1" aria-hidden="true"></i>Edit Petty Cash Entry</h5>
                        <span class="pc-balance-pill"><i class="bi bi-cash-stack" aria-hidden="true"></i>Cash on Hand: &#8377; {{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</span>
                    </div>
                    <a href="{{ route('pc.transactions.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="border-radius: 8px;">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to List
                    </a>
                </div>
                <form id="editTransactionForm" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="row g-2 mb-3">
                        <!-- Select Worker -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <select name="user_id" id="user_id" class="form-select" required>
                                    <option value="">Choose worker...</option>
                                    @foreach($workers ?? [] as $worker)
                                    <option value="{{ $worker->id }}" {{ ($tx && (int) $tx->user_id === (int) $worker->id) ? 'selected' : '' }}>
                                        {{ $worker->first_name }} {{ $worker->last_name }} ({{ $worker->phone }})
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="user_id">Select Worker*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="user_id_error"></small>
                        </div>

                        <!-- Transaction Type (From DB) -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <select name="transaction_type" id="transaction_type" class="form-select" required>
                                    <option value="">Select type...</option>
                                    @foreach($transactionTypes ?? [] as $type)
                                    <option value="{{ $type->id }}" {{ ($tx && (int) $tx->transaction_type === (int) $type->id) ? 'selected' : '' }}>
                                        {{ $type->type_name }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="transaction_type">Transaction Type*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="transaction_type_error"></small>
                        </div>

                        <!-- Paid From (Cash or Bank Account) -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <select name="payment_source" id="payment_source" class="form-select" required>
                                    <option value="cash" {{ $selectedPaymentSource === 'cash' ? 'selected' : '' }}>Cash (Available: &#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 0) }})</option>
                                    @foreach($bankAccounts ?? [] as $acc)
                                    <option value="{{ $acc->id }}" {{ $selectedPaymentSource === (string) $acc->id ? 'selected' : '' }}>
                                        {{ $acc->bank_name }} ({{ $acc->account_number }}) — &#8377;{{ number_format((float) $acc->current_balance, 0) }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="payment_source">Paid From*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="payment_source_error"></small>
                        </div>

                        <!-- Amount -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <input type="number" step="1" min="1" class="form-control" id="amount" name="amount" value="{{ $tx ? (int) $tx->amount : '' }}" placeholder=" " required>
                                <label class="form-label-joint" for="amount">Amount (&#8377;)*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="amount_error"></small>
                        </div>

                        <!-- Transaction Date -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control" id="transaction_date" name="transaction_date" value="{{ $formattedDate }}" required>
                                <label class="form-label-joint" for="transaction_date">Transaction Date*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="transaction_date_error"></small>
                        </div>

                        <!-- Notes / Remarks -->
                        <div class="col-lg-4">
                            <div class="input-floating-wrap">
                                <textarea class="form-control" id="notes" name="notes" rows="1" placeholder=" ">{{ $tx->notes ?? '' }}</textarea>
                                <label class="form-label-joint" for="notes">Notes / Remarks (Optional)</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="notes_error"></small>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-end align-items-center mt-2 pt-3 border-top gap-2">
                        <a href="{{ route('pc.transactions.index') }}" class="btn btn-outline-secondary px-4" style="border-radius:8px; font-weight:600; font-size:13px;">CANCEL</a>
                        <button type="submit" class="btn px-5" id="updateBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 8px; font-weight: 600; font-size: 13px;">UPDATE ENTRY</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        $('input, select, textarea').on('input change', function() {
            $(this).removeClass('is-invalid');
            let nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#' + nameAttr + '_error').html('');
            }
        });

        $('#editTransactionForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;
            let isValid = true;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            if (!$('#user_id').val()) {
                $('#user_id_error').text('Worker is required.');
                $('#user_id').addClass('is-invalid');
                isValid = false;
            }

            if (!$('#transaction_type').val()) {
                $('#transaction_type_error').text('Transaction Type is required.');
                $('#transaction_type').addClass('is-invalid');
                isValid = false;
            }

            if (!$('#payment_source').val()) {
                $('#payment_source_error').text('Payment Source is required.');
                $('#payment_source').addClass('is-invalid');
                isValid = false;
            }

            if (!$('#amount').val() || $('#amount').val() <= 0) {
                $('#amount_error').text('Amount must be greater than zero.');
                $('#amount').addClass('is-invalid');
                isValid = false;
            }

            if (!$('#transaction_date').val()) {
                $('#transaction_date_error').text('Transaction date is required.');
                $('#transaction_date').addClass('is-invalid');
                isValid = false;
            }

            if (!isValid) {
                $('html, body').animate({
                    scrollTop: $('.is-invalid').first().offset().top - 100
                }, 300);
                return false;
            }

            const btn = $('#updateBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>UPDATING...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('pc.transactions.update', ['id' => $tx->id ?? 0]) }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('pc.transactions.index') }}";
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).text('UPDATE ENTRY');
                        if (typeof formValidation !== 'undefined') {
                            formValidation.formError(form, response.message || 'Something went wrong.');
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('UPDATE ENTRY');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error updating transaction.');
                    }
                }
            });
        });
    });
</script>
@endsection