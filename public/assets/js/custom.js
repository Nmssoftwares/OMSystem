if ($.fn.dataTable) {
    Object.assign($.fn.dataTable.ext.classes, {
        sFilterInput: 'form-control',
        sLengthSelect: 'form-select'
    });

    $(document).on('preInit.dt', function (event, settings) {
        const table = new $.fn.dataTable.Api(settings);
        const search = $(table.table().container()).find('.dataTables_filter');
        const label = search.children('label');
        const input = label.children('input[type="search"]');

        if (!input.length || label.hasClass('view-page-search')) {
            return;
        }

        label.addClass('view-page-search view-page-search-label')
            .prepend('<i class="bi bi-search" aria-hidden="true"></i>');

        if (!input.attr('placeholder')) {
            input.attr('placeholder', 'Search…');
        }
    });
}

window.OmsTableUI = {
    mountToolbar(api, toolsSelector = '#viewPageActions .view-page-tools') {
        const $tools = $(toolsSelector);
        if (!api || !$tools.length) return;

        const search = $(api.table().container()).find('.dataTables_filter');
        const exports = api.buttons().container();

        exports.find('.buttons-excel').each(function () {
            if (!$(this).find('.bi-file-earmark-excel').length) {
                $(this).prepend('<i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>');
            }
        });

        exports.find('.buttons-pdf').each(function () {
            if (!$(this).find('.bi-file-earmark-pdf').length) {
                $(this).prepend('<i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>');
            }
        });

        $tools.prepend(search, exports).attr('data-controls-mounted', '1');
    },

    bindSearch(table, inputSelector = '#customTableSearch', delay = 250) {
        const $input = $(inputSelector);
        if (!$input.length || !table) return;

        let timer = null;
        $input.on('keyup input', function () {
            const val = $(this).val();
            clearTimeout(timer);
            timer = setTimeout(() => {
                table.search(val).draw();
            }, delay);
        });
    },

    bindExcel(table, buttonSelector = '#customExcelBtn', buttonClass = '.buttons-excel') {
        $(document).on('click', buttonSelector, function () {
            if (table) {
                table.button(buttonClass).trigger();
            }
        });
    },

    bindPdf(baseUrl, filterMap = {}, buttonSelector = '#customPdfBtn') {
        $(document).on('click', buttonSelector, function () {
            const params = new URLSearchParams();
            Object.entries(filterMap).forEach(([paramKey, selector]) => {
                const val = $(selector).val();
                if (val !== undefined && val !== null && String(val) !== '') {
                    params.set(paramKey, val);
                }
            });
            const query = params.toString();
            window.location.href = query ? `${baseUrl}?${query}` : baseUrl;
        });
    },

    bindEdgeFilter(options = {}) {
        const toggleSelector = options.toggleSelector || '#customFilterToggleBtn';
        const menuSelector = options.menuSelector || '#customFilterMenu';
        const changeSelectors = options.changeSelectors || '';
        const onChangeCallback = options.onChange || null;

        $(document).on('click', toggleSelector, function (e) {
            e.stopPropagation();
            $(menuSelector).toggleClass('show');
        });

        $(document).on('click', menuSelector, function (e) {
            e.stopPropagation();
        });

        $(document).on('click', function () {
            $(menuSelector).removeClass('show');
        });

        if (changeSelectors && typeof onChangeCallback === 'function') {
            $(document).on('change', changeSelectors, function () {
                onChangeCallback();
            });
        }
    }
};

// Global Custom Alert Function for OMSystem Enterprise
function showAlert(type, message) {
    $('.custom-alert').remove();
    const alertBox = `
        <div class="alert alert-${type} custom-alert alert-dismissible fade show text-start" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 999999; min-width: 320px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); border-radius: 10px;">
            <div class="d-flex align-items-center gap-2">
                <i class="bi ${type === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger'} fs-5"></i>
                <span class="fw-medium">${message}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
    $('body').append(alertBox);
    $('.custom-alert').fadeIn();
    setTimeout(function () {
        $('.custom-alert').fadeOut(function () {
            $(this).remove();
        });
    }, 4000);
}

$('.toggle-sidebar-btn').on('click', function (e) {
    e.preventDefault();
    $('body').toggleClass('toggle-sidebar');
});

function applyOmsTheme(theme) {
    const selectedTheme = theme === 'dark' ? 'dark' : 'light';
    const root = document.documentElement;
    root.setAttribute('data-theme', selectedTheme);
    root.setAttribute('data-bs-theme', selectedTheme);
    root.style.colorScheme = selectedTheme;

    try {
        localStorage.setItem('omsystem-theme', selectedTheme);
    } catch (error) { }

    const toggle = document.getElementById('sidebarThemeToggle');
    if (toggle) {
        toggle.querySelectorAll('.sidebar-theme-choice').forEach(function (choice) {
            choice.setAttribute('aria-pressed', String(choice.dataset.themeChoice === selectedTheme));
        });
    }
}

$(function () {
    const currentTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    applyOmsTheme(currentTheme);

    $(document).on('click', '#sidebarThemeToggle .sidebar-theme-choice', function () {
        applyOmsTheme(this.dataset.themeChoice);
    });
});

$(document).on('keydown paste', '.no-type-date', function (e) {
    if (e.key === 'Tab' || e.key === 'Escape') {
        return;
    }
    e.preventDefault();
});

$(document).on('click', '.no-type-date', function () {
    if (typeof this.showPicker === 'function') {
        try {
            this.showPicker();
        } catch (err) {
            // Ignore if browser blocks showPicker() on non-gesture or unsupported state
        }
    }
});