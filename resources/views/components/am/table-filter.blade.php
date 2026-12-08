@props(['id', 'label'])

<div class="card-edge-filter-wrap" data-am-table-filter>
    <button class="card-edge-filter-btn position-relative" type="button" data-am-filter-toggle
            title="{{ $label }}" aria-label="{{ $label }}" aria-controls="{{ $id }}" aria-expanded="false">
        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
        <span class="position-absolute top-0 end-0 m-1 p-1 rounded-circle bg-warning" data-am-filter-indicator hidden>
            <span class="visually-hidden">Filters active</span>
        </span>
    </button>
    <div class="custom-edge-dropdown shadow-lg" id="{{ $id }}" data-am-filter-menu>
        {{ $slot }}
    </div>
</div>

@pushOnce('scripts', 'am-table-filter')
<script>
    document.querySelectorAll('[data-am-table-filter]').forEach(filterControl => {
        const filterToggle = filterControl.querySelector('[data-am-filter-toggle]');
        const filterMenu = filterControl.querySelector('[data-am-filter-menu]');
        const filterFields = Array.from(filterMenu.querySelectorAll('select'));
        const activeIndicator = filterControl.querySelector('[data-am-filter-indicator]');
        const filterLabel = filterToggle.getAttribute('aria-label');

        function setFilterOpen(isOpen) {
            filterMenu.classList.toggle('show', isOpen);
            filterToggle.setAttribute('aria-expanded', String(isOpen));
        }

        function syncFilterIndicator() {
            const hasActiveFilters = filterFields.some(field => field.value !== '');
            filterToggle.classList.toggle('active', hasActiveFilters);
            filterToggle.setAttribute('aria-label', hasActiveFilters ? filterLabel + ' (filters active)' : filterLabel);
            activeIndicator.hidden = !hasActiveFilters;
        }

        filterToggle.addEventListener('click', () => setFilterOpen(!filterMenu.classList.contains('show')));
        document.addEventListener('click', event => {
            if (!filterControl.contains(event.target)) {
                setFilterOpen(false);
            }
        });
        filterControl.addEventListener('keydown', event => {
            if (event.key === 'Escape' && filterMenu.classList.contains('show')) {
                setFilterOpen(false);
                filterToggle.focus();
            }
        });
        filterControl.addEventListener('change', syncFilterIndicator);

        syncFilterIndicator();
    });
</script>
@endPushOnce
