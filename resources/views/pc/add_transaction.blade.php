@extends('pc.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-wallet2 text-primary me-2"></i>Record Multi-Worker Cash / Advance</h5>
                        <small class="text-muted">Cash in Hand (Galla): <strong class="text-success">₹ {{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</strong></small>
                    </div>
                    <a href="{{ route('pc.transactions.index') }}" class="btn btn-outline-secondary btn-sm px-3" style="border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>

                <form id="addTransactionForm" novalidate>
                    @csrf

                    <!-- Common Date Selection -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control" id="common_transaction_date" name="common_transaction_date" value="{{ date('Y-m-d') }}" required>
                                <label class="form-label-joint">Common Transaction Date*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="common_transaction_date_error"></small>
                        </div>
                    </div>

                    <div id="transactionRowsContainer">
                        <!-- Initial Row -->
                        <div class="transaction-row row g-3 align-items-center mb-3 pb-3 border-bottom position-relative">
                            <!-- Select Worker / Labour -->
                            <div class="col-md-3">
                                <div class="input-floating-wrap">
                                    <select name="entries[0][user_id]" class="form-select worker-select" required>
                                        <option value="">Choose worker...</option>
                                        @foreach($workers as $worker)
                                        <option value="{{ $worker->id }}">{{ $worker->first_name }} {{ $worker->last_name }} ({{ $worker->phone }})</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label-joint">Worker / Labour*</label>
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
                                        <option value="cash">Cash (Galla: ₹{{ number_format((float) ($cashInHandBalance ?? 0), 0) }})</option>
                                        @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->bank_name }} ({{ $acc->account_number }}) — ₹{{ number_format($acc->current_balance, 0) }}</option>
                                        @endforeach
                                    </select>
                                    <label class="form-label-joint">Paid From*</label>
                                </div>
                            </div>

                            <!-- Amount -->
                            <div class="col-md-2">
                                <div class="input-floating-wrap">
                                    <input type="number" step="1" min="1" class="form-control" name="entries[0][amount]" placeholder=" " required>
                                    <label class="form-label-joint">Amount (₹)*</label>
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
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:none; align-items:center; justify-content:center; margin:auto;"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- Add More Row Button -->
                    <div class="mb-4 mt-2">
                        <button type="button" class="btn btn-outline-primary btn-sm px-3" id="addRowBtn" style="border-radius: 6px; font-weight: 600;">
                            <i class="bi bi-plus-lg me-1"></i> Add Another Worker
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <button type="button" class="btn btn-danger px-4 py-2" id="clearBtn" style="border-radius:6px; font-weight:600; font-size:13px;">CLEAR</button>
                        <button type="submit" class="btn px-5 py-2" id="saveBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">SAVE ALL ENTRIES</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<a href="{{ route('pc.transactions.index') }}" title="View Transactions" class="floating-action-btn">
    <i class="bi bi-eye-fill"></i>
</a>
@endsection

@section('scripts')
<script>
    let rowIndex = 0;

    let workerOptions = `<option value="">Choose worker...</option>`;
    @foreach($workers as $worker)
    workerOptions += `<option value="{{ $worker->id }}">{{ $worker->first_name }} {{ $worker->last_name }} ({{ $worker->phone }})</option>`;
    @endforeach

    let typeOptions = `<option value="">Select type...</option>`;
    @foreach($transactionTypes as $type)
    typeOptions += `<option value="{{ $type->id }}">{{ $type->type_name }}</option>`;
    @endforeach

    let accountOptions = `<option value="cash">Cash (Galla: ₹{{ number_format((float) ($cashInHandBalance ?? 0), 0) }})</option>`;
    @foreach($bankAccounts as $acc)
    accountOptions += `<option value="{{ $acc->id }}">{{ $acc->bank_name }} ({{ $acc->account_number }}) — ₹{{ number_format($acc->current_balance, 0) }}</option>`;
    @endforeach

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
                <div class="transaction-row row g-3 align-items-center mb-3 pb-3 border-bottom position-relative">
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][user_id]" class="form-select worker-select" required>
                                ${workerOptions}
                            </select>
                            <label class="form-label-joint">Worker / Labour*</label>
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
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:none; align-items:center; justify-content:center; margin:auto;"><i class="bi bi-trash"></i></button>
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

        function toggleRemoveButtons() {
            let rowCount = $('.transaction-row').length;
            if (rowCount > 1) {
                $('.removeRowBtn').show();
            } else {
                $('.removeRowBtn').hide();
            }
        }

        $('#addTransactionForm').on('submit', function(e) {
            e.preventDefault();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            let isValid = true;
            if (!$('#common_transaction_date').val()) {
                $('#common_transaction_date_error').text('Date is required.');
                $('#common_transaction_date').addClass('is-invalid');
                isValid = false;
            }

            $('.transaction-row').each(function() {
                let worker = $(this).find('.worker-select').val();
                let type = $(this).find('.type-select').val();
                let account = $(this).find('.account-select').val();
                let amount = $(this).find('input[name*="[amount]"]').val();

                if (!worker) {
                    $(this).find('.worker-select').addClass('is-invalid');
                    isValid = false;
                }
                if (!type) {
                    $(this).find('.type-select').addClass('is-invalid');
                    isValid = false;
                }
                if (!account) {
                    $(this).find('.account-select').addClass('is-invalid');
                    isValid = false;
                }
                if (!amount || amount <= 0) {
                    $(this).find('input[name*="[amount]"]').addClass('is-invalid');
                    isValid = false;
                }
            });

            if (!isValid) {
                if (typeof showAlert === 'function') {
                    showAlert('danger', 'Please fill out all required fields properly.');
                }
                return false;
            }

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
                        } else {
                            alert(response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('pc.transactions.index') }}";
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                        if (typeof showAlert === 'function') {
                            showAlert('danger', response.message || 'Something went wrong.');
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }

                    let errorMsg = xhr.responseJSON?.message || 'Error recording transactions.';
                    if (typeof showAlert === 'function') {
                        showAlert('danger', errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                }
            });
        });

        $('#clearBtn').on('click', () => {
            $('#addTransactionForm')[0].reset();
            $('.transaction-row:not(:first)').remove();
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });
    });
</script>
@endsection