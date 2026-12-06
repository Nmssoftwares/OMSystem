@props(['label'])

<div class="card-edge-filter-wrap" data-am-table-filter>
    <button class="card-edge-filter-btn position-relative" type="button" id="customFilterToggleBtn"
            title="{{ $label }}" aria-label="{{ $label }}" aria-controls="customFilterMenu" aria-expanded="false">
        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
        <span class="position-absolute top-0 end-0 m-1 p-1 rounded-circle bg-warning" data-filter-indicator hidden>
            <span class="visually-hidden">Filters active</span>
        </span>
    </button>
    <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu">
        {{ $slot }}
        <button type="button" class="btn btn-sm btn-outline-secondary mt-3" data-filter-reset disabled>Reset</button>
    </div>
</div>

@pushOnce('scripts', 'am-table-filter')
<script>
    document.querySelectorAll('[data-am-table-filter]').forEach(filter => {
        const toggle = filter.querySelector('.card-edge-filter-btn');
        const menu = filter.querySelector('.custom-edge-dropdown');
        const fields = Array.from(menu.querySelectorAll('select'));
        const indicator = filter.querySelector('[data-filter-indicator]');
        const reset = menu.querySelector('[data-filter-reset]');
        const label = toggle.getAttribute('aria-label');

        function setOpen(open) {
            menu.classList.toggle('show', open);
            toggle.setAttribute('aria-expanded', String(open));
        }

        function syncActiveState() {
            const active = fields.some(field => field.value !== '');
            toggle.classList.toggle('active', active);
            toggle.setAttribute('aria-label', active ? label + ' (filters active)' : label);
            indicator.hidden = !active;
            reset.disabled = !active;
        }

        toggle.addEventListener('click', () => setOpen(!menu.classList.contains('show')));
        document.addEventListener('click', event => {
            if (!filter.contains(event.target)) {
                setOpen(false);
            }
        });
        filter.addEventListener('keydown', event => {
            if (event.key === 'Escape' && menu.classList.contains('show')) {
                setOpen(false);
                toggle.focus();
            }
        });
        filter.addEventListener('change', syncActiveState);
        reset.addEventListener('click', () => {
            fields.forEach(field => { field.value = ''; });
            fields[0].dispatchEvent(new Event('change', { bubbles: true }));
            fields[0].focus();
        });

        syncActiveState();
    });
</script>
@endPushOnce
