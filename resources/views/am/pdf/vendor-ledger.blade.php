@extends('pdf.master_layout')

@section('title', 'Vendor Ledger Statement')

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 14px;">
    Vendor Ledger Statement &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>
<p style="color: #555; font-size: 11px; margin-top: 0; margin-bottom: 12px;">
    <strong>Vendor:</strong> {{ $vendor->vendor_name }}
    @if(!empty($vendor->vendor_code))
    ({{ $vendor->vendor_code }})
    @endif
    @if(!empty($vendor->phone))
    &nbsp;|&nbsp; <strong>Phone:</strong> {{ $vendor->phone }}
    @endif
    &nbsp;|&nbsp; <strong>Generated:</strong> {{ now()->format('d-M-Y H:i') }}
</p>

<table class="report-table" style="margin-bottom: 14px;">
    <thead>
        <tr>
            <th style="text-align: right;">Total Billed (&#8377;)</th>
            <th style="text-align: right;">Total Paid (&#8377;)</th>
            <th style="text-align: right;">Balance Due (&#8377;)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="text-align: right; font-weight: bold;">{{ number_format((float) ($summary['total_billed'] ?? 0), 2) }}</td>
            <td style="text-align: right; font-weight: bold; color: #065f46;">{{ number_format((float) ($summary['total_paid'] ?? 0), 2) }}</td>
            <td style="text-align: right; font-weight: bold; color: #991b1b;">{{ number_format((float) ($summary['balance_due'] ?? 0), 2) }}</td>
        </tr>
    </tbody>
</table>

<h4 style="color: #334e68; font-size: 12px; margin-bottom: 6px;">Bills (Purchases, Returns &amp; Completed Repairs)</h4>
<table class="report-table" style="margin-bottom: 14px;">
    <thead>
        <tr>
            <th width="14%">Date</th>
            <th width="14%">Type</th>
            <th width="16%">Invoice No.</th>
            <th width="28%">Asset / Machine</th>
            <th width="10%" style="text-align: center;">Qty</th>
            <th width="18%" style="text-align: right;">Amount (&#8377;)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($bills ?? [] as $tx)
        @php
        $txType = (int) $tx->type;
        $isPurchase = $txType === \App\Models\AmAssetTransaction::TYPE_PURCHASE;
        $isReturn = $txType === \App\Models\AmAssetTransaction::TYPE_PURCHASE_RETURN;
        $isRepair = $txType === \App\Models\AmAssetTransaction::TYPE_REPAIR;

        $amount = match (true) {
        $isPurchase => round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2),
        $isReturn => -round((float) $tx->quantity * (float) ($tx->unit_cost ?? 0), 2),
        $isRepair && $tx->closed_on => round((float) ($tx->repair_cost ?? 0), 2),
        default => 0.00,
        };
        $typeLabel = \App\Models\AmAssetTransaction::TYPE_LABELS[$txType] ?? 'Transaction';
        @endphp
        <tr>
            <td>{{ ($tx->closed_on ?? $tx->opened_on)?->format('d-M-Y') ?? '-' }}</td>
            <td>{{ $typeLabel }}</td>
            <td>{{ $tx->invoice_number ?: '-' }}</td>
            <td>{{ $tx->asset?->asset_name ?? 'Asset' }}</td>
            <td style="text-align: center;">{{ $isReturn ? '-' : '' }}{{ (int) $tx->quantity }}</td>
            <td style="text-align: right; font-weight: bold; {{ $isReturn ? 'color: #0369a1;' : '' }}">
                {{ $amount < 0 ? '-' : '' }}{{ number_format(abs($amount), 2) }}
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 12px;">No bills recorded.</td>
        </tr>
        @endforelse
    </tbody>
</table>

<h4 style="color: #334e68; font-size: 12px; margin-bottom: 6px;">Payments Recorded</h4>
<table class="report-table">
    <thead>
        <tr>
            <th width="14%">Date</th>
            <th width="14%">Mode</th>
            <th width="20%">Account / Ref</th>
            <th width="34%">Notes</th>
            <th width="18%" style="text-align: right;">Paid (&#8377;)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payments ?? [] as $payment)
        @php
        $modeKey = (int) $payment->payment_mode;
        $bankAcc = $payment->bankAccount;
        $accNo = $bankAcc ? (string) $bankAcc->account_number : '';
        $maskedAcc = $accNo !== '' ? (strlen($accNo) > 4 ? '••' . substr($accNo, -4) : $accNo) : null;
        $balAfter = $payment->bankTransaction?->balance_after;
        @endphp
        <tr>
            <td>{{ $payment->payment_date?->format('d-M-Y') ?? '-' }}</td>
            <td>{{ $paymentModes[$modeKey] ?? 'Cash' }}</td>
            <td>
                @if($bankAcc)
                <div><strong>{{ $bankAcc->bank_name }}</strong>@if($maskedAcc) ({{ $maskedAcc }})@endif</div>
                @endif
                <div>Ref: {{ $payment->reference_no ?: '-' }}</div>
                @if($balAfter !== null)
                <div style="color: #666; font-size: 10px;">Bal After: &#8377;{{ number_format((float) $balAfter, 2) }}</div>
                @endif
            </td>
            <td>{{ $payment->notes ?: '-' }}</td>
            <td style="text-align: right; font-weight: bold; color: #065f46;">{{ number_format((float) $payment->amount, 2) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="5" style="text-align: center; color: #777; padding: 12px;">No payments recorded.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection