@extends('shared.layouts.app')

@if(!$project)
@section('styles')
<style>
    #projectBills .bill-group { border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); }
    #projectBills .bill-toggle {
        display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(10rem, auto) auto;
        align-items: center; gap: 1rem; width: 100%; padding: 1rem 1.25rem;
        background: transparent; border: 0; text-align: left; font-size: 1rem;
        color: #0f2a52; line-height: 1.4;
    }
    [data-bs-theme="dark"] #projectBills .bill-toggle { color: var(--bs-body-color); }
    #projectBills .bill-toggle:hover { background: var(--bs-tertiary-bg); }
    #projectBills .bill-toggle:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: -3px; }
    #projectBills .project-name { overflow-wrap: anywhere; }
    #projectBills .bill-value { font-variant-numeric: tabular-nums; }
    #projectBills .bill-value small, #projectBills .bill-value .small { font-size: .74rem; }
    #projectBills .bi-chevron-down { font-size: .85rem; color: var(--bs-secondary-color); transition: transform .18s; }
    #projectBills [aria-expanded="true"] .bi-chevron-down { transform: rotate(180deg); }
    #projectBills :is(td, th) { padding: .6rem .85rem; }
    #projectBills thead { --bs-table-bg: var(--bs-tertiary-bg); }
    @media (max-width: 600px) {
        #projectBills .bill-toggle { grid-template-columns: 1fr auto auto; gap: .5rem; padding: .85rem; }
        #projectBills .project-name { grid-column: 1 / 3; }
        #projectBills .bill-count { grid-row: 2; justify-self: start; }
        #projectBills .bill-value { grid-row: 2; }
        #projectBills .bi-chevron-down { grid-column: 3; grid-row: 1 / 3; }
    }
</style>
@endsection
@endif


@section('content')
<section class="section">
    <header class="view-page-header shadow-sm mb-3 d-flex align-items-center justify-content-between gap-2">
        <h1 class="view-page-title mb-0 text-nowrap flex-shrink-0"><i class="bi bi-receipt text-primary me-1" aria-hidden="true"></i>Client Bills</h1>
        @if($project)
            <span class="small text-body-secondary text-truncate me-auto">{{ $project->project_name }}</span>
            <a class="btn btn-sm btn-outline-secondary text-nowrap" href="{{ route('ps.client-bills.index') }}">All Bills</a>
        @endif
        <div class="view-page-search" style="width: 280px; min-width: 0;">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" class="form-control" id="customTableSearch" placeholder="{{ $project ? 'Search bills...' : 'Search project or bill no.' }}" aria-label="{{ $project ? 'Search bills' : 'Search projects or bill numbers' }}">
        </div>
    </header>
    @if($project)
    <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
        <div class="table-responsive">
            <table id="clientBills" class="table table-hover align-middle w-100 mb-0">
                <thead>
                    <tr>
                        <th>Bill No.</th><th>Date</th><th>Project</th><th>Letterpad</th><th>To</th>
                        <th class="text-end">Amount</th><th>Status</th><th class="text-center">Action</th><th>ID</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
    @else
    <div id="billNotice" aria-live="polite"></div>
    <div id="projectBills" class="d-grid gap-3">
        @foreach($projects as $group)
            @php($count = $group->clientBills->count())
            <article class="bill-group card-soft shadow-sm overflow-hidden">
                <h2 class="m-0">
                    <button type="button" class="bill-toggle collapsed" data-bs-toggle="collapse"
                            data-bs-target="#bills-{{ $group->id }}" aria-controls="bills-{{ $group->id }}" aria-expanded="false">
                        <span class="project-name fw-semibold">{{ $group->project_name }}</span>
                        <span class="bill-count badge rounded-pill bg-primary-subtle text-primary-emphasis">
                            {{ $count }} {{ $count === 1 ? 'Bill' : 'Bills' }}
                        </span>
                        <span class="bill-value text-end">
                            <span class="d-block small text-body-secondary">Total billed</span>
                            <strong class="bill-total">&#8377;{{ number_format($group->clientBills->sum('total_amount'), 2) }}</strong>
                        </span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                </h2>
                <div class="collapse" id="bills-{{ $group->id }}">
                    <div class="table-responsive border-top">
                        <table class="table table-sm table-hover align-middle mb-0" aria-label="Bills for {{ $group->project_name }}">
                            <thead class="text-uppercase small text-nowrap">
                                <tr>
                                    <th>Bill No</th><th>Date</th><th>Letterpad</th><th>To</th>
                                    <th class="text-end">Amount (&#8377;)</th><th>Status</th><th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group->clientBills as $bill)
                                    @php($number = $bill->bill_no ?? '#'.$bill->id)
                                    <tr data-amount="{{ $bill->total_amount ?? 0 }}">
                                        <td class="bill-number fw-semibold text-nowrap">{{ $number }}</td>
                                        <td class="text-nowrap">{{ $bill->bill_date ? date('d-m-Y', strtotime($bill->bill_date)) : '-' }}</td>
                                        <td>{{ $bill->letterpad->name }}</td>
                                        <td>{{ $bill->to_name ?? '-' }}</td>
                                        <td class="text-end text-nowrap fw-semibold">{{ $bill->total_amount === null ? '-' : number_format($bill->total_amount, 2) }}</td>
                                        <td><span class="badge bg-body-secondary text-body">{{ ucfirst($bill->status) }}</span></td>
                                        <td class="text-center text-nowrap">
                                            <a class="btn btn-sm btn-outline-primary rounded-circle" href="{{ route('ps.client-bills.view', $bill->id) }}"
                                               title="View" aria-label="View bill {{ $number }}"><i class="bi bi-eye"></i></a>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle delete-bill"
                                                    data-url="{{ route('ps.client-bills.destroy', $bill->id) }}" title="Delete"
                                                    aria-label="Delete bill {{ $number }}"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
    <div id="noBills" class="card-soft p-4 text-center text-body-secondary" role="status" @if($projects->isNotEmpty()) hidden @endif>No client bills found.</div>
    @endif

</section>
@endsection

@section('scripts')
<script>
$(function () {
    @if($project)
    const table = $('#clientBills').DataTable({
        processing: true,
        serverSide: true,
        ajax: @json(url()->current()),
        dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center p-3 gap-2"lip>',
        order: [[1, 'desc'], [8, 'desc']],
        columns: [
            {data: 'bill_no', name: 'cb_bills.bill_no', className: 'fw-semibold'},
            {data: 'bill_date', name: 'cb_bills.bill_date', className: 'text-nowrap'},
            {data: 'project_name', name: 'projects.project_name'},
            {data: 'letterpad_name', name: 'cb_letterpads.name'},
            {data: 'to_name', name: 'cb_bills.to_name', defaultContent: '-'},
            {data: 'total_amount', name: 'cb_bills.total_amount', className: 'text-end text-nowrap fw-semibold'},
            {data: 'status', name: 'cb_bills.status'},
            {data: 'action', searchable: false, orderable: false, className: 'text-center text-nowrap'},
            {data: 'id', name: 'cb_bills.id', visible: false, searchable: false}
        ],
        language: {emptyTable: 'No client bills found.'}
    });
    $('#customTableSearch').on('input', function () { table.search(this.value).draw(); });
    @else
    const groups = $('#projectBills');
    const search = $('#customTableSearch');
    let noticeTimer;

    function notify(message, failed = false) {
        clearTimeout(noticeTimer);
        const banner = $('<div class="alert alert-dismissible fade show" role="alert">')
            .addClass(failed ? 'alert-danger' : 'alert-success').text(message)
            .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
        $('#billNotice').empty().append(banner);
        noticeTimer = setTimeout(() => bootstrap.Alert.getOrCreateInstance(banner[0]).close(), 3000);
        banner.one('close.bs.alert', () => clearTimeout(noticeTimer));
    }

    function filterBills() {
        const term = search.val().trim().toLowerCase();
        let matches = 0;
        groups.find('.bill-group').each(function () {
            const group = $(this);
            const projectMatch = group.find('.project-name').text().toLowerCase().includes(term);
            const rows = group.find('tbody tr');
            rows.each(function () {
                this.hidden = !projectMatch && !$(this).find('.bill-number').text().toLowerCase().includes(term);
            });
            this.hidden = !rows.filter(':not([hidden])').length;
            if (!this.hidden) matches++;

            const panel = group.find('.collapse, .collapsing')[0];
            if (term && !projectMatch && !this.hidden) {
                if (!panel.classList.contains('show')) panel.dataset.searchOpen = 'true';
                bootstrap.Collapse.getOrCreateInstance(panel, {toggle: false}).show();
            } else if (panel.dataset.searchOpen) {
                delete panel.dataset.searchOpen;
                bootstrap.Collapse.getOrCreateInstance(panel, {toggle: false}).hide();
            }
        });
        $('#noBills').prop('hidden', matches > 0);
    }

    function updateGroup(group) {
        const rows = group.find('tbody tr');
        if (!rows.length) {
            group.remove();
        } else {
            group.find('.bill-count').text(rows.length + (rows.length === 1 ? ' Bill' : ' Bills'));
            let paise = 0n;
            rows.each(function () {
                const [whole, fraction = ''] = this.dataset.amount.split('.');
                paise += BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
            });
            group.find('.bill-total').text('\u20b9' + (paise / 100n).toLocaleString('en-US') + '.' +
                String(paise % 100n).padStart(2, '0'));
        }
        filterBills();
    }

    search.on('input', filterBills);
    groups.on('click', '.delete-bill', function () {
        const row = $(this).closest('tr');
        const group = row.closest('.bill-group');
        const number = row.find('.bill-number').text();
        if (!confirm('Delete bill ' + number + ' and all its measurements and extras? This cannot be undone.')) return;
        this.disabled = true;
        $.ajax({
            url: this.dataset.url,
            method: 'DELETE',
            dataType: 'json',
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json'}
        }).done(result => {
            row.remove();
            updateGroup(group);
            notify(result.message);
        }).fail(() => {
            this.disabled = false;
            notify('Could not delete this bill. Refresh the list and try again.', true);
        });
    });
    @endif
});
</script>
@endsection
