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

    .pc-entry-row {
        margin-right: 0;
        margin-left: 0;
        padding: 10px 6px 12px;
        border: 1px solid #e2e8f0 !important;
        border-radius: 10px;
        background: #f8fafc;
    }

    .pc-add-row-btn {
        border-color: #334e68;
        color: #334e68;
        border-radius: 8px;
        font-weight: 600;
    }

    .pc-add-row-btn:hover {
        background: #334e68;
        color: #ffffff;
    }

    [data-theme="dark"] .pc-form-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }

    [data-theme="dark"] .pc-form-title {
        color: #f1f5f9;
    }

    [data-theme="dark"] .pc-form-head {
        border-bottom-color: rgba(255, 255, 255, 0.12);
    }

    [data-theme="dark"] .pc-entry-row {
        background: rgba(255, 255, 255, 0.03);
        border-color: rgba(255, 255, 255, 0.12) !important;
    }

    [data-theme="dark"] .pc-add-row-btn {
        border-color: #6b8eb5;
        color: #cbd5e1;
    }

    [data-theme="dark"] .pc-add-row-btn:hover {
        background: #334e68;
        color: #ffffff;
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

    [data-theme="dark"] .pc-form-card .input-floating-wrap input::placeholder,
    [data-theme="dark"] .pc-form-card .input-floating-wrap textarea::placeholder {
        color: #94a3b8;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="pc-form-card position-relative">
                <div class="pc-form-head">
                    <div>
                        <h5 class="pc-form-title"><i class="bi bi-wallet2 text-primary me-1" aria-hidden="true"></i>Record Multi-Worker Cash / Advance</h5>
                        <span class="pc-balance-pill"><i class="bi bi-cash-stack" aria-hidden="true"></i>Cash on Hand: &#8377; {{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</span>
                    </div>
                    <a href="{{ route('pc.transactions.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="border-radius: 8px;">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to List
                    </a>
                </div>

                <form id="addTransactionForm" novalidate>
                    @csrf

                    <!-- Common Date Selection -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control" id="common_transaction_date" name="common_transaction_date" value="{{ date('Y-m-d') }}" required>
                                <label class="form-label-joint" for="common_transaction_date">Common Transaction Date*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="common_transaction_date_error"></small>
                        </div>
                    </div>

                    <div id="transactionRowsContainer">
                        <!-- Initial Row -->
                        <div class="transaction-row pc-entry-row row g-2 align-items-center mb-2 position-relative">
                            <!-- Select Worker -->
                            <div class="col-md-3">
                                <div class="input-floating-wrap">
                                    <select name="entries[0][user_id]" class="form-select worker-select" required>
                                        <option value="">Choose worker...</option>
                                        @foreach($workers as $worker)
                                        <option value="{{ $worker->id }}">{{ $worker->first_name }} {{ $worker->last_name }} ({{ $worker->phone }})</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label-joint">Worker*</label>
                                </div>
                            </div>

                            <!-- Transaction Type (From DB) -->
                            <div class="col-md-2">
                                <div class="input-floating-wrap">
                                    <select name="entries[0][transaction_type]" class="form-select type-select" required>
                                        <option value="">Select type...</option>
                                        @foreach($transactionTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->type_name }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label-joint">Type*</label>
                                </div>
                            </div>

                            <!-- Paid From (Cash or Bank Account) -->
                            <div class="col-md-3">
                                <div class="input-floating-wrap">
                                    <select name="entries[0][payment_source]" class="form-select account-select" required>
                                        <option value="cash">Cash (Available: &#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 0) }})</option>
                                        @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->bank_name }} ({{ $acc->account_number }}) — &#8377;{{ number_format((float) $acc->current_balance, 0) }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label-joint">Paid From*</label>
                                </div>
                            </div>

                            <!-- Amount -->
                            <div class="col-md-2">
                                <div class="input-floating-wrap">
                                    <input type="number" step="1" min="1" class="form-control" name="entries[0][amount]" placeholder=" " required>
                                    <label class="form-label-joint">Amount (&#8377;)*</label>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="col-md-1">
                                <div class="input-floating-wrap">
                                    <input type="text" class="form-control" name="entries[0][notes]" placeholder=" ">
                                    <label class="form-label-joint">Notes</label>
                                </div>
                            </div>

                            <!-- Remove Row Button -->
                            <div class="col-md-1 text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:none; align-items:center; justify-content:center; margin:auto;"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- Add More Row Button -->
                    <div class="mb-3 mt-2">
                        <button type="button" class="btn btn-outline-primary btn-sm px-3 pc-add-row-btn" id="addRowBtn">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Another Worker
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-end align-items-center pt-3 border-top gap-2">
                        <button type="button" class="btn btn-outline-secondary px-4" id="clearBtn" style="border-radius: 8px; font-weight: 600; font-size: 13px;">CLEAR</button>
                        <button type="submit" class="btn px-5" id="saveBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 8px; font-weight: 600; font-size: 13px;">SAVE ALL ENTRIES</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
@php
$workerOptionHtml = '<option value="">Choose worker...</option>';
foreach ($workers as $worker) {
$workerOptionHtml .= '<option value="' . e($worker->id) . '">' . e(trim($worker->first_name . ' ' . ($worker->last_name ?? ''))) . ' (' . e($worker->phone ?? '') . ')</option>';
}

$typeOptionHtml = '<option value="">Select type...</option>';
foreach ($transactionTypes as $type) {
$typeOptionHtml .= '<option value="' . e($type->id) . '">' . e($type->type_name) . '</option>';
}

$accountOptionHtml = '<option value="cash">Cash (Available: ₹' . number_format((float) ($cashInHandBalance ?? 0), 0) . ')</option>';
foreach ($bankAccounts as $acc) {
$accountOptionHtml .= '<option value="' . e($acc->id) . '">' . e($acc->bank_name) . ' (' . e($acc->account_number) . ') — ₹' . number_format((float) $acc->current_balance, 0) . '</option>';
}
@endphp
<script>
    let rowIndex = 0;

    const workerOptions = @json($workerOptionHtml);
    const typeOptions = @json($typeOptionHtml);
    const accountOptions = @json($accountOptionHtml);

    function syncWorkerDropdowns() {
        let selectedIds = [];
        $('.worker-select').each(function() {
            let val = $(this).val();
            if (val) {
                selectedIds.push(val);
            }
        });

        $('.worker-select').each(function() {
            let currentSelect = $(this);
            let currentVal = currentSelect.val();

            currentSelect.find('option').each(function() {
                let optVal = $(this).val();
                if (!optVal) return;

                if (selectedIds.includes(optVal) && optVal !== currentVal) {
                    $(this).prop('disabled', true).hide();
                } else {
                    $(this).prop('disabled', false).show();
                }
            });
        });
    }

    function toggleRemoveButtons() {
        let rowCount = $('.transaction-row').length;
        if (rowCount > 1) {
            $('.removeRowBtn').css('display', 'flex');
        } else {
            $('.removeRowBtn').hide();
        }
    }

    $(document).ready(function() {
        $(document).on('change', '.worker-select', function() {
            $(this).removeClass('is-invalid');
            syncWorkerDropdowns();
        });

        $(document).on('change input', '.type-select, .account-select, input[name*="[amount]"]', function() {
            $(this).removeClass('is-invalid');
        });

        $('#addRowBtn').on('click', function() {
            rowIndex++;
            let newRow = `
                <div class="transaction-row pc-entry-row row g-2 align-items-center mb-2 position-relative">
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][user_id]" class="form-select worker-select" required>
                                ${workerOptions}
                            </select>
                            <label class="form-label-joint">Worker*</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][transaction_type]" class="form-select type-select" required>
                                ${typeOptions}
                            </select>
                            <label class="form-label-joint">Type*</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][payment_source]" class="form-select account-select" required>
                                ${accountOptions}
                            </select>
                            <label class="form-label-joint">Paid From*</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="input-floating-wrap">
                            <input type="number" step="1" min="1" class="form-control" name="entries[${rowIndex}][amount]" placeholder=" " required>
                            <label class="form-label-joint">Amount (₹)*</label>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control" name="entries[${rowIndex}][notes]" placeholder=" ">
                            <label class="form-label-joint">Notes</label>
                        </div>
                    </div>
                    <div class="col-md-1 text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:none; align-items:center; justify-content:center; margin:auto;"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </div>
                </div>`;

            $('#transactionRowsContainer').append(newRow);
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        $(document).on('click', '.removeRowBtn', function() {
            $(this).closest('.transaction-row').remove();
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        $('#addTransactionForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;
            const btn = $('#saveBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>SAVING ALL...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('pc.transactions.store') }}",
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
                        btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                        if (typeof formValidation !== 'undefined') {
                            formValidation.formError(form, response.message || 'Something went wrong.');
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error recording transactions.');
                    }
                }
            });
        });

        $('#clearBtn').on('click', function() {
            $('#addTransactionForm')[0].reset();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            $('.transaction-row:not(:first)').remove();
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });
    });
</script>
@endsection