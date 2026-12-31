@extends('shared.layouts.app')

@section('styles')
<style>
    #psQuotes { --q-ink: #0f2a52; --q-edge: #dce4ef; --q-bg: #fff; --q-soft: #eff4fb; min-width: 0; }
    [data-theme="dark"] #psQuotes { --q-ink: #c8dfff; --q-edge: #3a4b61; --q-bg: #1b2838; --q-soft: #263950; }
    #psQuotes.q-panel { background: var(--q-bg); border: 1px solid var(--q-edge); border-radius: 12px; box-shadow: 0 2px 8px #0f2a5209; }
    #psQuotes .q-heading { min-width: 0; flex: 1 1 14rem; }
    #psQuotes h1 { color: var(--q-ink); }
    #psQuotes .q-back { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; flex-shrink: 0; }
    #psQuotes #qBadge { padding: .42rem .7rem; }
    #psQuotes .q-create-pad {
        background: #f1f5f9; border: 1px solid #cbd5e1; color: #0f2a52;
        font-size: .8125rem; font-weight: 600; white-space: nowrap;
    }
    [data-theme="dark"] #psQuotes .q-create-pad {
        background: #1b2838; border-color: #526881; color: #c8dfff;
    }
    #psQuotes .q-create-pad:is(:hover,:focus-visible) { border-color: currentColor; }
    #psQuotes #qSave[title]:disabled { pointer-events: auto; cursor: not-allowed; }
    #psQuotes .q-header .btn, #psQuotes .q-footer .btn { padding: .43rem .8rem; border-radius: .5rem; }
    #psQuotes .q-header .q-back { padding: 0; }
    #psQuotes #qVersions { min-height: 35px; border-radius: .5rem; }
    #psQuotes #qSave { padding-inline: 1rem; }
    #psQuotes #qSave:disabled { opacity: .5; }
    #psQuotes .q-search i { left: .75rem; font-size: .85rem; pointer-events: none; }
    #psQuotes #qSearch { padding-left: 2rem; }
    #psQuotes .q-controls :is(input,select) { min-height: 34px; border-radius: .5rem; }
    #psQuotes table :is(input,select,.input-group-text) { height: 38px; border-color: var(--q-edge); }
    #psQuotes table :is(select,[data-custom]) { border-radius: .55rem; }
    #psQuotes table .input-group-text { color: var(--q-ink); background: var(--q-soft); border-radius: .55rem 0 0 .55rem; padding-inline: .7rem; }
    #psQuotes table [data-price] { border-radius: 0 .55rem .55rem 0; padding-right: .7rem; }
    #psQuotes table :is(input,select):focus { border-color: #7397c7; box-shadow: 0 0 0 .16rem rgba(82,130,193,.15); }
    #psQuotes .q-primary { color: #fff; background: #0f2a52; border: 1px solid #54739b; }
    #psQuotes .q-outline { color: var(--q-ink); border-color: var(--q-ink); }
    #psQuotes :is(.q-primary,.q-outline):hover { background: #193f71; color: white; }
    #psQuotes .btn { font-size: .82rem; font-weight: 600; white-space: nowrap; }
    #psQuotes :is(input,select) { min-width: 0; font-size: .86rem; }
    #psQuotes .q-header { border-bottom: 1px solid var(--q-edge); }
    #psQuotes .q-controls { background: var(--q-soft); border-bottom: 1px solid var(--q-edge); }
    #psQuotes .q-pad { min-width: 0; max-width: 100%; }
    #psQuotes #qPad { width: min(260px, 50vw); }
    #psQuotes .q-search { flex: 0 1 15rem; min-width: 0; }
    #psQuotes .q-category { display: flex; gap: .5rem; }
    #psQuotes .q-category > * { flex: 1 1 0; }
    #psQuotes table:not(:has(.q-delete:not([hidden]))) :is(th, td):last-child { display: none; }
    #psQuotes tbody tr:last-child td { border-bottom: 0; }
    #psQuotes .q-count { color: var(--q-ink); background: var(--q-bg); border: 1px solid var(--q-edge); }
    #psQuotes table { width: 100%; table-layout: fixed; --bs-table-bg: transparent; --bs-table-hover-bg: color-mix(in srgb, var(--q-soft) 65%, var(--q-bg)); --bs-table-border-color: var(--q-edge); }
    #psQuotes th { background: var(--q-bg); color: var(--q-ink); letter-spacing: .04em; font-size: .72rem; padding: .75rem clamp(.65rem, 1.6vw, 1.5rem); }
    #psQuotes td { padding: 1rem clamp(.65rem, 1.6vw, 1.5rem); overflow-wrap: anywhere; font-size: .875rem; vertical-align: middle; }
    #psQuotes td:last-child, #psQuotes th:last-child { text-align: center; padding-inline: .25rem; }
    #psQuotes th:first-child, #psQuotes td:first-child { padding-left: 1.5rem; }
    #psQuotes .q-tools { max-width: 100%; }
    #psQuotes .q-delete { width: 32px; height: 32px; display: inline-flex; justify-content: center; align-items: center; }
    #psQuotes .q-footer { position: sticky; bottom: 0; z-index: 5; background: var(--q-bg); border-top: 1px solid var(--q-edge); border-radius: 0 0 12px 12px; }
    #psQuotes .q-message { flex: 1 1 16rem; font-size: .81rem; }
    #psQuotes [hidden] { display: none !important; }
    #psQuotes [data-price] { font-variant-numeric: tabular-nums; }
    #psQuotes tr { scroll-margin-bottom: 9rem; }
    @media (max-width: 767.98px) {
        #psQuotes .q-tools { width: 100%; }
        #psQuotes .q-tools .q-search { flex: 1 1 0; }
        #psQuotes td:first-child { padding-left: .4rem; }
        #psQuotes thead { display: none; }
        #psQuotes :is(table,tbody) { display: block; }
        #psQuotes tbody tr { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); padding: .5rem; border-top: 1px solid var(--q-edge); }
        #psQuotes td { display: block; border: 0; padding: .4rem; min-width: 0; }
        #psQuotes td::before { content: attr(data-label); display: block; margin-bottom: .3rem; font-size: .72rem; color: var(--q-ink); }
        #psQuotes td:last-child { grid-column: 1 / -1; text-align: right; }
        #psQuotes td:first-child { grid-column: 1 / -1; }
        #psQuotes td:last-child:has(button[hidden]) { display: none; }
        #psQuotes .q-category { flex-wrap: wrap; }
        #psQuotes .q-category > * { flex-basis: 9rem; }
    }
</style>
@endsection

@section('content')
<section class="section q-panel" id="psQuotes">
    <header class="q-header d-flex flex-wrap align-items-center gap-3 px-4 py-3">
        <div class="q-heading d-flex align-items-center gap-2">
            <a class="btn q-back rounded-circle q-outline btn-sm" href="{{ route('ps.projects.index') }}" title="Back to Projects" aria-label="Back to Projects"><i class="bi bi-arrow-left"></i></a>
            <h1 class="fs-5 fw-bold text-truncate mb-0" title="{{ $project->name }}">{{ $project->name }}</h1>
            <span class="badge rounded-pill q-primary" id="qBadge"></span>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <select class="form-select form-select-sm w-auto" id="qVersions" aria-label="Switch revision"></select>
            <a class="btn btn-outline-success btn-sm" id="qExcel" title="Export saved rates to Excel"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a class="btn btn-outline-danger btn-sm" id="qPdf" title="Export saved rates to PDF"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            <button type="button" id="qAdd" class="btn q-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
        </div>
    </header>
    <form id="qForm" novalidate>
        @csrf
        <div>
            <div class="q-controls px-4 py-2 d-flex flex-wrap align-items-center gap-2">
                <div class="q-pad d-flex align-items-center gap-2 me-auto">
                    @if($letterpads->isEmpty())
                        <a class="btn btn-sm rounded-pill px-3 q-create-pad" href="{{ route('cb.letterpads.index') }}"
                           title="Create or activate a letterpad in Client Billing">No Letterpad &middot; Create &rarr;</a>
                    @else
                        <label for="qPad" class="small fw-semibold">Letterpad</label>
                        <select id="qPad" class="form-select form-select-sm" required></select>
                    @endif
                </div>
                <div class="q-tools d-flex align-items-center gap-2">
                    <div class="q-search position-relative">
                        <label for="qSearch" class="visually-hidden">Find category</label>
                        <i class="bi bi-search position-absolute top-50 translate-middle-y text-body-secondary" aria-hidden="true"></i>
                        <input id="qSearch" class="form-control form-control-sm" type="search" placeholder="Search category...">
                    </div>
                    <span id="qCount" class="badge rounded-pill q-count py-2 px-3" aria-live="polite"></span>
                </div>
            </div>
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th style="width:45%">CATEGORY</th><th style="width:25%">UNIT</th>
                    <th class="text-end" style="width:20%">PRICE (₹)</th><th style="width:10%">ACTION</th>
                </tr></thead>
                <tbody id="qRows"></tbody>
            </table>
            <p id="qEmpty" class="p-4 text-center text-body-secondary mb-0" hidden></p>
        </div>
        <footer class="q-footer d-flex flex-wrap gap-2 px-4 py-3 align-items-center justify-content-between">
            <div class="q-message">
                <div id="qNotice" role="status" class="alert py-1 px-2 mb-1" hidden></div>
                <div id="qHint" class="text-body-secondary"></div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-danger" id="qDelete">Delete Revision</button>
                <button type="button" class="btn btn-sm q-outline" id="qRevise">+ New Revision</button>
                <button type="submit" class="btn btn-sm q-primary" id="qSave" @if($letterpads->isEmpty()) disabled title="Activate a letterpad first" @endif>Save Quotation</button>
            </div>
        </footer>
    </form>
    <template id="qLine">
        <tr>
            <td data-label="Category">
                <div class="q-category">
                    <select class="form-select form-select-sm" data-category aria-label="Category"></select>
                    <input class="form-control form-control-sm" data-custom aria-label="Custom category" maxlength="255" placeholder="Category name">
                </div>
            </td>
            <td data-label="Unit"><select class="form-select form-select-sm" required data-unit aria-label="Unit"></select></td>
            <td data-label="Price (₹)" class="text-end">
                <div class="input-group input-group-sm flex-nowrap">
                    <span class="input-group-text" aria-hidden="true">₹</span>
                    <input type="number" class="form-control text-end" required data-price aria-label="Price in rupees" min="0" step="0.01" max="9999999999999.99" placeholder="0.00">
                </div>
            </td>
            <td><button type="button" class="btn btn-outline-danger rounded-circle q-delete" title="Delete category" aria-label="Delete category"><i class="bi bi-trash"></i></button></td>
        </tr>
    </template>
</section>

<div class="modal fade" id="deleteRevisionModal" tabindex="-1" aria-labelledby="deleteRevisionTitle"
    aria-describedby="deleteRevisionMessage" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" style="--dialog-width: 23rem">
        <div class="modal-content shadow">
            <div class="modal-body text-center pt-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger-emphasis mb-3"
                    style="width: 48px; height: 48px" aria-hidden="true">
                    <i class="bi bi-trash3 fs-5"></i>
                </span>
                <h2 class="modal-title mb-2" id="deleteRevisionTitle">Delete Revision?</h2>
                <p class="text-body-secondary mb-0" id="deleteRevisionMessage"></p>
            </div>
            <div class="modal-footer justify-content-center gap-2">
                <button type="button" class="btn btn-outline-secondary" id="cancelRevisionDelete" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmRevisionDelete">
                    <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true"></span>
                    <span data-caption>Yes, Delete</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const initial = {{ Illuminate\Support\Js::from(compact('project', 'letterpads', 'cs_categories', 'cs_units', 'revisions', 'current', 'store_url')) }};
    const get = name => document.getElementById('q' + name);
    const form = get('Form'), rows = get('Rows'), search = get('Search'), versions = get('Versions'), pad = get('Pad');
    let state, current, historical, base, dirty, busy = false, timer;
    const removed = new Set();
    const lines = () => Array.from(rows.rows);
    const field = (row, name) => row.querySelector('[data-' + name + ']');

    function notice(message, failed = false) {
        const box = get('Notice');
        clearTimeout(timer);
        box.className = 'alert py-1 px-2 mb-1 ' + (failed ? 'alert-danger' : 'alert-success');
        box.textContent = message;
        box.hidden = false;
        timer = setTimeout(() => box.hidden = true, 3000);
    }

    function options(select, list, placeholder, value) {
        select.replaceChildren(new Option(placeholder, ''));
        list.forEach(item => select.add(new Option(item.name, item.id)));
        select.value = value ?? '';
    }

    function selectedIds() {
        return new Set(lines().map(row => field(row, 'category').value).filter(Boolean));
    }

    function excludeUsed(select, used) {
        for (const option of select.options) {
            option.hidden = option.disabled = !!option.value && option.value !== select.value && used.has(option.value);
        }
    }

    function filter() {
        const term = search.value.trim().toLowerCase();
        let visible = 0;
        for (const row of rows.rows) {
            const category = field(row, 'category');
            const name = category.value ? category.selectedOptions[0].text : field(row, 'custom').value;
            row.hidden = !name.toLowerCase().includes(term);
            if (!row.hidden) visible++;
        }
        get('Empty').hidden = visible > 0;
        get('Empty').textContent = rows.rows.length ? 'No matching categories.' : 'No categories in this revision.';
    }

    function refresh() {
        const used = selectedIds();
        for (const row of rows.rows) excludeUsed(field(row, 'category'), used);
        const remaining = state.cs_categories.length - used.size;
        get('Count').textContent = remaining + ' remaining';
        get('Save').hidden = !!pad && (base ? !dirty : historical);
        filter();
    }

    function addLine(item = null) {
        const row = get('Line').content.firstElementChild.cloneNode(true);
        const category = field(row, 'category'), custom = field(row, 'custom'), unit = field(row, 'unit'), price = field(row, 'price');
        const locked = !!item && (base || historical);
        row.dataset.locked = locked ? '1' : '0';
        options(category, state.cs_categories, 'Custom category', item?.category_id);
        options(unit, state.cs_units, 'Choose unit', item?.unit_id);
        custom.value = item?.custom_category_name ?? '';
        price.value = item ? Number(item.price).toFixed(2) : '';
        category.disabled = !!item;
        custom.readOnly = !!item;
        price.readOnly = unit.disabled = locked;
        function sync() {
            custom.disabled = custom.hidden = !!category.value;
            custom.required = !category.value;
        }
        sync();
        category.onchange = () => { sync(); dirty = true; refresh(); };
        category.onfocus = category.onpointerdown = () => excludeUsed(category, selectedIds());
        const remove = row.querySelector('button');
        remove.hidden = !!item && !current.can_remove;
        remove.onclick = () => {
            if (item) removed.add(item.id);
            row.remove();
            dirty = true;
            refresh();
        };
        rows.append(row);
        return category;
    }

    function render(data) {
        state = data;
        current = state.current;
        historical = !!current && !current.is_latest;
        base = Number(current?.sr_no) === 1 && current.items.length > 0;
        dirty = false;
        removed.clear();
        search.value = '';
        get('Badge').textContent = 'SR No. #' + (current?.sr_no ?? 1);
        versions.replaceChildren();
        for (const rev of state.revisions) {
            const mode = rev.is_latest ? 'Latest' : Number(rev.sr_no) === 1 ? 'Add only' : 'View Only';
            versions.add(new Option('SR No. #' + rev.sr_no + ' · ' + mode, rev.id));
        }
        if (!current) versions.add(new Option('SR No. #1 · New', ''));
        versions.value = current?.id ?? '';
        for (const [name, url] of [['Excel', current?.excel_url], ['Pdf', current?.pdf_url]]) {
            const link = get(name);
            link.classList.toggle('disabled', !url);
            link.setAttribute('aria-disabled', String(!url));
            if (url) link.href = url;
            else link.removeAttribute('href');
        }
        if (pad) {
            options(pad, state.letterpads, 'Select letterpad', current?.letterpad_id);
            if (current && !pad.value) pad.options[0].text = (current.letterpad_name || 'Letterpad') + ' (inactive)';
            pad.disabled = historical || base || current?.sr_no > 1;
        }
        get('Add').hidden = historical && !base;
        get('Delete').hidden = !current;
        get('Revise').hidden = !current?.items.length;
        rows.replaceChildren();
        const items = current?.items.length ? current.items : current?.preview_items ?? [];
        items.forEach(addLine);
        if (!historical && !items.length) addLine();
        get('Hint').textContent = current?.preview_sr_no
            ? 'Unsaved preview from SR #' + current.preview_sr_no + '. Save to keep these rates.'
            : historical && !base ? 'Historical revision · View only. Select Latest to edit rates.'
            : base ? (current.can_remove ? 'Add or remove categories. Use + New Revision to change saved prices.' : 'Add only · Existing rates are locked. New categories apply to SR #1 only.')
            : !state.letterpads.length ? ''
            : 'Saves changes to current SR. Use + New Revision for a new SR No.';
        refresh();
    }

    function pageUrl(id) {
        const url = new URL(location.href);
        if (id) url.searchParams.set('quotation_id', id);
        else url.searchParams.delete('quotation_id');
        return url;
    }

    async function send(url, method, body) {
        if (busy) return;
        busy = true;
        form.inert = versions.disabled = get('Add').disabled = true;
        try {
            const response = await fetch(url, {
                method, headers: {Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value},
                body: JSON.stringify(body),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat()[0] || data.message || 'Could not save the quotation.');
            render(data);
            history.replaceState(null, '', pageUrl(current?.id));
            notice(data.message);
        } catch (error) {
            notice(error instanceof SyntaxError ? 'Refresh your session and try again.' : error.message, true);
        } finally {
            busy = false;
            form.inert = versions.disabled = get('Add').disabled = false;
        }
    }

    versions.onchange = () => {
        if (dirty && !confirm('Discard unsaved changes and switch revision?')) {
            versions.value = current?.id ?? '';
            return;
        }
        location.assign(pageUrl(versions.value));
    };
    get('Add').onclick = () => {
        search.value = '';
        const select = addLine();
        dirty = true;
        refresh();
        select.focus();
    };
    search.oninput = filter;
    form.oninput = event => {
        if (event.target !== search) dirty = true;
    };
    form.onsubmit = event => {
        event.preventDefault();
        if (!pad) return;
        if (historical && !base) return;
        const editable = lines().filter(row => row.dataset.locked === '0');
        if (!editable.length && !removed.size) return notice('Add a category before saving.', true);
        if (!form.checkValidity()) {
            search.value = '';
            filter();
            form.reportValidity();
            return;
        }
        const items = editable.map(row => {
            const id = field(row, 'category').value;
            return {category_id: id || null, custom_category_name: id ? null : field(row, 'custom').value.trim(),
                unit_id: field(row, 'unit').value, price: field(row, 'price').value};
        });
        send(current?.update_url ?? state.store_url, current ? 'PUT' : 'POST', {
            letterpad_id: pad.disabled ? current.letterpad_id : pad.value, items,
            append_only: base, remove_ids: Array.from(removed),
        });
    };
    get('Revise').onclick = () => {
        if (dirty) return notice('Save changes before copying this revision.', true);
        send(current.revise_url, 'POST', {});
    };
    const dialog = document.getElementById('deleteRevisionModal');
    const deleteModal = bootstrap.Modal.getOrCreateInstance(dialog);
    const cancelDelete = document.getElementById('cancelRevisionDelete');
    const confirmDelete = document.getElementById('confirmRevisionDelete');
    let pendingRevision = null;

    get('Delete').onclick = () => {
        if (busy || !current) return;
        pendingRevision = current;
        document.getElementById('deleteRevisionMessage').textContent =
            'Delete SR No. #' + pendingRevision.sr_no + '? This action cannot be undone.';
        confirmDelete.disabled = true;
        deleteModal.show();
    };
    dialog.addEventListener('shown.bs.modal', () => {
        confirmDelete.disabled = false;
        cancelDelete.focus();
    });
    dialog.addEventListener('hide.bs.modal', event => {
        if (cancelDelete.disabled) event.preventDefault();
    });
    dialog.addEventListener('hidden.bs.modal', () => {
        pendingRevision = null;
        (get('Delete').hidden ? versions : get('Delete')).focus();
    });
    confirmDelete.onclick = async () => {
        if (busy || !pendingRevision || pendingRevision !== current) return;
        confirmDelete.disabled = cancelDelete.disabled = true;
        confirmDelete.setAttribute('aria-busy', 'true');
        confirmDelete.querySelector('.spinner-border').classList.remove('d-none');
        confirmDelete.querySelector('[data-caption]').textContent = 'Deleting…';
        try {
            await send(pendingRevision.delete_url, 'DELETE');
        } finally {
            confirmDelete.disabled = cancelDelete.disabled = false;
            confirmDelete.removeAttribute('aria-busy');
            confirmDelete.querySelector('.spinner-border').classList.add('d-none');
            confirmDelete.querySelector('[data-caption]').textContent = 'Yes, Delete';
            deleteModal.hide();
        }
    };
    render(initial);
})();
</script>
@endsection
