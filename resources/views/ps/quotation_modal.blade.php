<style>
    #quotationManager { --qm-navy: #0f2a52; --qm-accent: #0f2a52; }
    [data-theme="dark"] #quotationManager { --qm-accent: #a9ccff; }
    #quotationManager > .modal-dialog {
        width: 95vw;
        max-width: min(95vw, 1140px);
        margin-inline: auto;
    }
    #quotationManager .modal-header, #quotationManager .modal-footer { flex-shrink: 0; }
    #quotationManager .modal-body, #quotationManager #qmEditor { min-width: 0; }
    #quotationManager .modal-content { border-radius: 1rem; overflow: hidden; }
    #quotationManager .modal-header, #quotationManager .modal-footer { padding: .9rem 1.25rem; }
    #quotationManager .modal-title { color: var(--qm-accent); min-width: 0; font-size: 1.08rem; }
    #quotationManager .qm-solid { background: var(--qm-navy); border-color: var(--qm-navy); color: white; }
    #quotationManager .qm-outline { color: var(--qm-accent); border-color: var(--qm-accent); }
    #quotationManager .qm-outline:hover, #quotationManager .qm-solid:hover { background: #193e70; color: white; }
    #quotationManager .qm-grid {
        max-height: 48vh;
        overflow-y: auto;
        overflow-x: hidden;
        scroll-padding-top: 3rem;
        border: 1px solid var(--bs-border-color);
        border-radius: .65rem;
    }
    #quotationManager table { width: 100%; table-layout: fixed; }
    #quotationManager thead { position: sticky; top: 0; z-index: 2; }
    #quotationManager th {
        font-size: .72rem;
        letter-spacing: .045em;
        color: var(--qm-accent);
        background: var(--bs-tertiary-bg);
        box-shadow: inset 0 -1px var(--bs-border-color);
    }
    #quotationManager td, #quotationManager th { padding: .65rem clamp(.4rem, 1vw, .8rem); }
    #quotationManager td:nth-child(5) { text-align: center; }
    #quotationManager td :is(select, input) { width: 100%; min-width: 0; text-overflow: ellipsis; }
    #quotationManager #qmAdd { flex: 0 0 auto; white-space: nowrap; }
    #quotationManager #qmHistory { white-space: normal; }
    @media (max-width: 767.98px) {
        #quotationManager .qm-grid { overflow-x: auto; }
        #quotationManager table { min-width: 680px; }
    }
    #quotationManager tr:last-child td { border-bottom: 0; }
    #quotationManager td { overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
    #quotationManager :is(.form-select,.form-control) { color: var(--bs-body-color); background-color: var(--bs-body-bg); border-color: var(--bs-border-color); }
    #quotationManager #qmVersions { max-width: 43%; }
    #quotationManager .qm-pad { flex: 0 1 25rem; min-width: 0; }
    #quotationManager [hidden] { display: none !important; }
    #quotationManager #qmNotice { font-size: .875rem; max-width: 100%; }
</style>
<div class="modal fade" id="quotationManager" tabindex="-1" aria-labelledby="qmTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content shadow" id="qmForm">
            @csrf
            <div class="modal-header gap-2">
                <h2 class="modal-title fw-bold text-truncate" id="qmTitle">Quotation</h2>
                <span class="badge rounded-pill qm-solid" id="qmBadge"></span>
                <select class="form-select form-select-sm w-auto ms-auto" id="qmVersions" aria-label="Quotation revision"></select>
                <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div id="qmLoading" class="py-4 text-center" role="status">Loading quotation…</div>
                <fieldset id="qmEditor" hidden>
                    <div class="d-flex align-items-end justify-content-between gap-3 flex-nowrap mb-3">
                        <div class="qm-pad">
                            <label class="form-label small fw-semibold" for="qmPad">Letterpad</label>
                            <select class="form-select" id="qmPad" required></select>
                        </div>
                        <span class="badge bg-secondary-subtle text-body py-2" id="qmHistory" hidden>
                            <i class="bi bi-lock me-1"></i>Viewing historical revision (Read-only)
                        </span>
                        <button class="btn qm-outline btn-sm" type="button" id="qmLatest" hidden>Open Latest</button>
                        <button class="btn qm-outline btn-sm" type="button" id="qmAdd">+ Add Category</button>
                    </div>
                    <div class="table-responsive qm-grid">
                        <table class="table align-middle mb-0">
                            <thead><tr>
                                <th style="width:32%">CATEGORY</th><th style="width:22%">CUSTOM CATEGORY</th>
                                <th style="width:18%">UNIT</th><th class="text-end" style="width:18%">PRICE (₹)</th>
                                <th id="qmActions" style="width:10%"><span class="visually-hidden">Remove</span></th>
                            </tr></thead>
                            <tbody id="qmRows"></tbody>
                        </table>
                    </div>
                    <p class="small text-body-secondary mt-3 mb-0" id="qmHint"></p>
                </fieldset>
            </div>
            <div class="modal-footer gap-2">
                <div role="status" aria-live="polite" class="me-auto" id="qmNotice"></div>
                <button type="button" class="btn btn-sm btn-outline-danger" id="qmDelete" hidden>Delete Revision</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn qm-outline" id="qmRevise" hidden>+ New Revision</button>
                <button type="submit" class="btn qm-solid" id="qmSave" hidden>Save Quotation</button>
            </div>
        </form>
    </div>
</div>
<template id="qmRow">
    <tr>
        <td><select class="form-select" name="category_id" aria-label="Category"></select></td>
        <td><input class="form-control" name="custom_category_name" aria-label="Custom category" placeholder="Category name" maxlength="255"></td>
        <td><select class="form-select" name="unit_id" aria-label="Unit" required></select></td>
        <td><input class="form-control text-end" name="price" aria-label="Price" type="number" min="0" max="9999999999999.99" step="0.01" placeholder="0.00" required></td>
        <td><button class="btn btn-sm btn-outline-danger" type="button" title="Remove" aria-label="Remove category"><i class="bi bi-trash"></i></button></td>
    </tr>
</template>
<script>
(() => {
    const modal = document.getElementById('quotationManager');
    const get = key => modal.querySelector('#qm' + key);
    const form = get('Form'), rows = get('Rows'), versions = get('Versions'), pad = get('Pad');
    const editor = get('Editor'), save = get('Save'), revise = get('Revise'), removeRevision = get('Delete');
    let url, state, busy = false, dirty = false, timer, generation = 0;

    function notice(text = '', error = false) {
        clearTimeout(timer);
        const box = get('Notice');
        box.textContent = text;
        box.className = 'me-auto m-0 ' + (text ? 'alert py-2 px-3 alert-' + (error ? 'danger' : 'success') : '');
        if (text) timer = setTimeout(() => notice(), 3000);
    }

    function options(select, list, placeholder, value) {
        select.replaceChildren(new Option(placeholder, ''));
        for (const entry of list) select.add(new Option(entry.name, entry.id));
        select.value = value ?? '';
    }

    function savedBase(quote) {
        return Number(quote?.sr_no) === 1 && quote.items.length > 0;
    }

    function syncBaseActions() {
        if (!savedBase(state.current)) return;
        const adding = !!rows.querySelector('input');
        save.hidden = !adding;
        revise.hidden = adding || !state.current.items.length;
        dirty = adding;
    }

    function addRow(item = null) {
        const existing = !!item;
        item ??= {};
        const row = document.getElementById('qmRow').content.firstElementChild.cloneNode(true);
        const [category, custom, unit, price] = row.querySelectorAll('select,input');
        options(category, state.cs_categories, 'Custom category', item.category_id);
        options(unit, state.cs_units, 'Select unit', item.unit_id);
        custom.value = item.custom_category_name ?? '';
        price.value = item.price ?? '';
        function sync() {
            custom.hidden = custom.disabled = !!category.value;
            custom.required = !category.value;
        }
        sync();
        if (existing && state.current?.sr_no > 1) {
            category.disabled = true;
            custom.readOnly = true;
            row.querySelector('button').hidden = true;
        }
        category.addEventListener('change', sync);
        row.querySelector('button').onclick = () => {
            row.remove();
            if (!rows.children.length && state.current?.is_latest !== false) addRow();
            dirty = true;
            syncBaseActions();
        };
        rows.append(row);
        syncBaseActions();
        return category;
    }

    function render(data) {
        state = data;
        dirty = false;
        const quote = data.current;
        const historical = !!quote && !quote.is_latest;
        get('Title').textContent = data.project.name;
        get('Badge').textContent = 'SR No. #' + (quote?.sr_no ?? 1);
        versions.replaceChildren();
        for (const version of data.revisions) {
            versions.add(new Option('SR No. #' + version.sr_no + (version.is_latest ? ' · Latest' : Number(version.sr_no) === 1 ? ' · Add only' : ' · View Only'), version.id));
        }
        if (!quote) versions.add(new Option('SR No. #1 · New', ''));
        versions.value = quote?.id ?? '';
        options(pad, data.letterpads, 'Select letterpad', quote?.letterpad_id);
        if (quote && !pad.value) {
            pad.options[0].text = (quote.letterpad_name || 'Letterpad') + ' (inactive)';
            pad.value = '';
        }
        const priceOnly = quote?.sr_no > 1;
        const baseAppend = savedBase(quote);
        pad.disabled = historical || priceOnly || baseAppend;
        get('History').hidden = !historical && !baseAppend;
        get('History').textContent = baseAppend ? 'Base revision · Saved rates locked' : 'Viewing historical revision (Read-only)';
        get('Latest').hidden = !historical || baseAppend;
        get('Actions').hidden = get('Add').hidden = historical && !baseAppend;
        save.hidden = historical || baseAppend;
        revise.hidden = !quote || !quote.items.length;
        removeRevision.hidden = !quote || (!quote.is_latest && data.revisions.length < 2);
        rows.replaceChildren();
        const label = (list, id) => list.find(entry => entry.id == id)?.name ?? '—';
        const items = quote?.items?.length ? quote.items : (quote?.preview_items ?? []);
        for (const item of items) {
            if (!historical && !baseAppend) {
                addRow(item);
                continue;
            }
            const row = rows.insertRow();
            row.insertCell().textContent = item.category_id ? label(data.cs_categories, item.category_id) : 'Custom';
            row.insertCell().textContent = item.custom_category_name || '—';
            row.insertCell().textContent = label(data.cs_units, item.unit_id);
            const price = row.insertCell();
            price.className = 'text-end fw-semibold';
            price.textContent = Number(item.price).toFixed(2);
            if (baseAppend) row.insertCell();
        }
        if (!historical && !rows.children.length) addRow();
        get('Hint').textContent = quote?.preview_sr_no
            ? 'Unsaved preview from SR #' + quote.preview_sr_no + '. Save Quotation to keep these rates.'
            : baseAppend
            ? 'Add categories to SR #1 only. Existing prices and later revisions will stay unchanged.'
            : historical
            ? (quote.items.length ? 'New Revision copies these saved rates into a new draft.' : 'No saved rates.')
            : !data.letterpads.length ? 'Activate a letterpad in Client Billing before saving.'
            : quote?.items.length ? 'Saves changes to the current revision. Use + New Revision to create a new SR No.' : '';
        get('Loading').hidden = true;
        editor.hidden = false;
    }

    async function send(endpoint, method = 'GET', body) {
        if (busy) return;
        const token = ++generation;
        busy = editor.disabled = versions.disabled = save.disabled = removeRevision.disabled = revise.disabled = true;
        notice();
        try {
            const response = await fetch(endpoint, {
                method, cache: 'no-store',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value },
                body: JSON.stringify(body),
            });
            if (token !== generation) return;
            const data = await response.json();
            if (token !== generation) return;
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Quotation request failed.');
            render(data);
            notice(data.message);
        } catch (error) {
            if (token !== generation) return;
            if (state) versions.value = state.current?.id ?? '';
            else get('Loading').textContent = 'Unable to load the quotation. Close and try again.';
            notice(error instanceof SyntaxError ? 'Refresh your session and try again.' : error.message, true);
        } finally {
            if (token === generation) busy = editor.disabled = versions.disabled = save.disabled = removeRevision.disabled = revise.disabled = false;
        }
    }

    function submit(newRevision) {
        if (busy || !state) return;
        const current = state.current;
        if (newRevision) {
            if (!current?.items.length) return;
            if (dirty) return notice('Save changes before copying the saved rates.', true);
            return send(current.revise_url, 'POST', {});
        }
        const appendOnly = savedBase(current);
        if ((current && !current.is_latest && !appendOnly) || !form.reportValidity()) return;
        const items = Array.from(rows.rows).filter(row => row.querySelector('input')).map(row => {
            const [category, custom, unit, price] = row.querySelectorAll('select,input');
            return {category_id: category.value || null, custom_category_name: category.value ? null : custom.value.trim(),
                unit_id: unit.value, price: price.value};
        });
        if (appendOnly && !items.length) return;
        const endpoint = current ? current.update_url : state.store_url;
        send(endpoint, current ? 'PUT' : 'POST', {letterpad_id: pad.disabled ? current.letterpad_id : pad.value, items, append_only: !!appendOnly});
    }

    modal.addEventListener('show.bs.modal', event => {
        url = event.relatedTarget.dataset.url;
        state = null;
        dirty = false;
        get('Title').textContent = 'Quotation';
        get('Badge').textContent = '';
        versions.replaceChildren();
        editor.hidden = save.hidden = removeRevision.hidden = revise.hidden = true;
        get('Loading').hidden = false;
        get('Loading').textContent = 'Loading quotation…';
        send(url);
    });
    modal.addEventListener('hide.bs.modal', event => {
        if (busy && state || dirty && !confirm('Discard unsaved quotation changes?')) {
            event.preventDefault();
            return;
        }
        generation++;
        busy = false;
        notice();
    });
    versions.onchange = () => {
        if (dirty && !confirm('Discard unsaved changes and switch revision?')) {
            versions.value = state.current?.id ?? '';
            return;
        }
        const endpoint = new URL(url, location.href);
        endpoint.searchParams.set('quotation_id', versions.value);
        send(endpoint);
    };
    get('Latest').onclick = () => send(url);
    editor.oninput = () => dirty = true;
    get('Add').onclick = () => {
        dirty = true;
        addRow().focus();
    };
    form.onsubmit = event => {
        event.preventDefault();
        submit(false);
    };
    revise.onclick = () => submit(true);
    removeRevision.onclick = () => {
        const quote = state?.current;
        if (!busy && quote && confirm('Delete SR No. #' + quote.sr_no + '? This cannot be undone.')) {
            send(quote.delete_url, 'DELETE');
        }
    };
})();
</script>
