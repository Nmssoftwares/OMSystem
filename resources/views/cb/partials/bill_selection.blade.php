<div class="view-page-header d-flex flex-wrap align-items-center justify-content-end gap-2 mt-3">
    @if($drafts->isNotEmpty())
        <div class="dropdown me-auto">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                Recent Drafts
            </button>
            <ul class="dropdown-menu shadow-sm" style="max-width:min(85vw, 26rem)">
                @foreach($drafts as $draft)
                    <li>
                        <a class="dropdown-item text-truncate" href="{{ route('cb.bills.edit', $draft->id) }}">
                            #{{ $draft->id }} &middot; {{ $draft->project->project_name }}
                            @if($draft->bill_no) &middot; {{ $draft->bill_no }} @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    <button type="button" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#billingModal">
        <i class="bi bi-file-earmark-plus me-1"></i>Create Billing
    </button>
</div>
<div class="modal fade" id="billingModal" tabindex="-1" aria-labelledby="billingTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="billingForm" action="{{ route('cb.bills.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="billingTitle">Create Billing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-body-secondary small mb-2" id="selectionMessage" role="status"></div>
                <label for="project_id" class="form-label">Select Project *</label>
                <select class="form-select" id="project_id" name="project_id" required></select>
                <label for="letterpad_id" class="form-label mt-3">Select Billing (Letterpad) *</label>
                <select class="form-select" id="letterpad_id" name="letterpad_id" required></select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" disabled>Create Draft</button>
            </div>
        </form>
    </div>
</div>

@push('billingScripts')
<script>
$(function () {
    const form = $('#billingForm');
    const submit = form.find(':submit');
    const message = $('#selectionMessage');
    const projects = $('#project_id');
    const letterpads = $('#letterpad_id');

    $('#billingModal').on('show.bs.modal', function () {
        submit.prop('disabled', true);
        message.text('Loading projects and letterpads...');
        projects.empty().append(new Option('Select Project', ''));
        letterpads.empty().append(new Option('Select Billing (Letterpad)', ''));
        $.getJSON(@json(route('cb.bills.options'))).done(data => {
            data.projects.forEach(row => projects.append(new Option(row.project_name, row.id)));
            data.letterpads.forEach(row => letterpads.append(new Option(row.name + ' - ' + row.title, row.id)));
            const ready = data.projects.length && data.letterpads.length;
            message.text(ready ? '' : 'An active project and an active letterpad are required.');
            submit.prop('disabled', !ready);
        }).fail(() => message.text('Could not load the options. Close and reopen to retry.'));
    });

    form.on('submit', function (event) {
        event.preventDefault();
        submit.prop('disabled', true);
        $.post(this.action, form.serialize(), null, 'json')
            .done(result => window.location.assign(result.url))
            .fail(xhr => {
                message.text(xhr.responseJSON?.message || 'Could not create the draft. Please retry.');
                submit.prop('disabled', false);
            });
    });
});
</script>
@endpush
