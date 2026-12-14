@extends('pdf.master_layout')

@section('title', 'Bank List Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Bank List &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="34%">Bank Name</th>
            <th width="16%">Type</th>
            <th width="16%">Short Code</th>
            <th width="16%">IFSC Prefix</th>
            <th width="12%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($banks as $index => $bank)
        @php
        $isCustom = (int) $bank->company_id === (int) ($companyId ?? 0);
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td><strong>{{ $bank->name }}</strong></td>
            <td>
                @if($isCustom)
                <span style="color: #1d4ed8; font-weight: bold;">Custom</span>
                @else
                <span style="color: #475569; font-weight: bold;">Global</span>
                @endif
            </td>
            <td>{{ $bank->short_code ?: '-' }}</td>
            <td>{{ $bank->ifsc_prefix ?: '-' }}</td>
            <td style="text-align: center;">
                @if($bank->is_active)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #991b1b; font-weight: bold;">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No banks found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection