function mountAmTableControls(dataTable, { excelColumns, pdfUrl, formatExcelCell = stripAmExcelMarkup }) {
    if (!dataTable || !dataTable.table) {
        return;
    }

    const tableElement = dataTable.table().node();
    const section = tableElement ? tableElement.closest('section') : null;
    const toolbar = section ? section.querySelector('[data-am-table-toolbar]') : null;

    if (!toolbar) {
        return;
    }

    // Prevent duplicate buttons if initComplete runs more than once
    if (toolbar.dataset.amControlsMounted === '1') {
        toolbar.classList.remove('d-none');
        toolbar.style.opacity = '1';
        toolbar.style.visibility = 'visible';
        return;
    }

    const searchControl = $(dataTable.table().container()).find('.dataTables_filter');

    const exportButtons = new $.fn.dataTable.Buttons(dataTable, {
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel text-success me-1" aria-hidden="true"></i>Excel',
                titleAttr: 'Export this page to Excel',
                exportOptions: {
                    columns: excelColumns,
                    format: { body: formatExcelCell }
                }
            },
            {
                text: '<i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>PDF',
                titleAttr: 'Export to PDF',
                action: function () {
                    const reportUrl = new URL(pdfUrl, window.location.href);
                    toolbar.querySelectorAll('[data-am-report-filter]').forEach((filter) => {
                        if (filter.value !== '') {
                            reportUrl.searchParams.set(filter.dataset.amReportFilter, filter.value);
                        }
                    });
                    window.location.href = reportUrl.href;
                }
            }
        ]
    });

    $(toolbar).prepend(searchControl, exportButtons.container());
    toolbar.dataset.amControlsMounted = '1';

    // Show toolbar only after search and export controls are mounted
    toolbar.classList.remove('d-none');
    toolbar.style.opacity = '1';
    toolbar.style.visibility = 'visible';
}

function stripAmExcelMarkup(cellValue) {
    return String(cellValue ?? '')
        .replace(/<br\s*\/?>/gi, ' ')
        .replace(/<[^>]*>?/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}