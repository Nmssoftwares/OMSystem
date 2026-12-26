@extends('cs.layouts.settings')

@php($prefix = strtolower($label))
@section('styles')
<style>
    #{{ $prefix }}Fab {
        position: fixed;
        right: max(1.5rem, env(safe-area-inset-right));
        bottom: calc(1.5rem + env(safe-area-inset-bottom));
        z-index: 1035;
        display: flex;
        flex-direction: column-reverse;
        align-items: center;
        gap: .8rem;
    }
    #{{ $prefix }}Fab .fab-circle {
        display: grid;
        place-items: center;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        border: 1px solid #ffffff45;
        background: var(--fab-color, #0f2a52);
        color: white;
        font-size: 1.15rem;
        box-shadow: 0 5px 14px rgba(15,42,82,.22);
        transition: transform .18s ease, filter .18s ease;
    }
    #{{ $prefix }}Fab .fab-circle:hover { transform: translateY(-2px); filter: brightness(1.12); }
    #{{ $prefix }}Fab .fab-circle:focus-visible { outline: 3px solid #83b9ff; outline-offset: 3px; }
    #{{ $prefix }}Fab #{{ $prefix }}FabToggle { width: 56px; height: 56px; font-size: 1.65rem; }
    #{{ $prefix }}FabToggle i { display: grid; transition: transform .22s ease; }
    #{{ $prefix }}FabToggle[aria-expanded="true"] i { transform: rotate(45deg); }
    #{{ $prefix }}Tools {
        display: flex;
        flex-direction: column;
        gap: .75rem;
        visibility: hidden;
        opacity: 0;
        transform: translateY(14px);
        transition: opacity .18s, transform .18s, visibility .18s;
    }
    #{{ $prefix }}FabToggle[aria-expanded="true"] + #{{ $prefix }}Tools { visibility: visible; opacity: 1; transform: none; }
    [data-theme="dark"] #{{ $prefix }}Fab .fab-circle { border-color: #ffffff60; box-shadow: 0 4px 16px #0005; }
    #upload{{ $heading }}Modal .btn-import { background: #0f2a52; color: white; border: 1px solid #ffffff40; }
    @media (prefers-reduced-motion: reduce) {
        #{{ $prefix }}Fab *, #{{ $prefix }}Fab .fab-circle { transition: none; }
    }
</style>
@endsection

@section('settingTools')
<div id="{{ $prefix }}Fab">
    <button type="button" id="{{ $prefix }}FabToggle" class="fab-circle" aria-label="{{ $label }} actions"
        aria-controls="{{ $prefix }}Tools" aria-expanded="false">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
    </button>
    <div id="{{ $prefix }}Tools" role="group" aria-label="{{ $label }} actions" inert>
        <a href="{{ route('cs.'.$resource.'.download-template') }}" class="fab-circle" style="--fab-color:#2563eb"
            title="Download Excel Format" aria-label="Download Excel Format" data-bs-placement="left">
            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
        </a>
        <button type="button" class="fab-circle" style="--fab-color:#15803d" id="upload{{ $heading }}"
            title="Upload Excel" aria-label="Upload Excel" data-bs-placement="left">
            <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
        </button>
    </div>
</div>

<div class="modal fade" id="upload{{ $heading }}Modal" tabindex="-1" aria-labelledby="{{ $prefix }}UploadTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="{{ $prefix }}Import" class="modal-content" action="{{ route('cs.'.$resource.'.import') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="{{ $prefix }}UploadTitle">Import {{ $resource }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="{{ $prefix }}ImportError" class="alert alert-danger small" role="alert" hidden></div>
                @if($hasShortName)
                    <p class="small">Enter <strong>Unit Name</strong>, <strong>Short Name</strong> and <strong>Sorting</strong> in that order.
                        Replace the example row with your units. Duplicate names and short names are skipped.</p>
                @else
                    <p class="small">Use <strong>Sorting</strong> and <strong>Category Name</strong> as the first two columns.
                        Duplicate categories are skipped.</p>
                @endif
                <label for="{{ $prefix }}File" class="form-label">Excel or CSV file</label>
                <input id="{{ $prefix }}File" name="file" type="file" class="form-control" accept="{{ $hasShortName ? '.xlsx,.xls,.csv,.txt' : '.xlsx,.csv,.txt' }}" required>
                <div class="form-text">{{ $hasShortName ? '.xlsx, .xls (first worksheet)' : '.xlsx (first worksheet)' }} or UTF-8 CSV · Up to 5 MB</div>
                <a class="d-inline-block small mt-3" href="{{ route('cs.'.$resource.'.download-template') }}">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Download Excel Format
                </a>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-import">Import {{ $resource }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('settingToolsScript')
    const fab = document.getElementById('{{ $prefix }}Fab');
    const toggle = document.getElementById('{{ $prefix }}FabToggle');
    const tools = document.getElementById('{{ $prefix }}Tools');
    const upload = document.getElementById('upload{{ $heading }}Modal');
    const uploadModal = bootstrap.Modal.getOrCreateInstance(upload);
    const importForm = document.getElementById('{{ $prefix }}Import');
    const errorBox = document.getElementById('{{ $prefix }}ImportError');
    const tips = Array.from(tools.children, el => new bootstrap.Tooltip(el, {container: 'body'}));

    function expandTools(open) {
        toggle.setAttribute('aria-expanded', String(open));
        tools.inert = !open;
        if (!open) tips.forEach(tip => tip.hide());
    }
    toggle.onclick = () => expandTools(tools.inert);
    tools.addEventListener('click', () => expandTools(false));
    document.addEventListener('click', event => {
        if (!fab.contains(event.target) && !tools.inert) expandTools(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !tools.inert) {
            expandTools(false);
            toggle.focus();
        }
    });
    document.getElementById('upload{{ $heading }}').onclick = () => {
        importForm.reset();
        errorBox.hidden = true;
        uploadModal.show();
    };
    upload.addEventListener('hidden.bs.modal', () => toggle.focus());
    upload.addEventListener('hide.bs.modal', event => {
        if (importForm.hasAttribute('aria-busy')) event.preventDefault();
    });
    importForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (importForm.hasAttribute('aria-busy')) return;
        errorBox.hidden = true;
        importForm.setAttribute('aria-busy', 'true');
        const submit = importForm.querySelector('[type="submit"]');
        submit.disabled = true;
        submit.textContent = 'Importing…';
        try {
            const response = await fetch(importForm.action, {method: 'POST', headers, body: new FormData(importForm)});
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.file?.[0] || result.message || 'Import failed.');
            importForm.removeAttribute('aria-busy');
            uploadModal.hide();
            table.ajax.reload();
            notice(result.message);
        } catch (error) {
            errorBox.textContent = error instanceof SyntaxError ? 'Could not read the response. Refresh and retry.' : error.message;
            errorBox.hidden = false;
        } finally {
            importForm.removeAttribute('aria-busy');
            submit.disabled = false;
            submit.textContent = 'Import {{ $resource }}';
        }
    });
@endsection
