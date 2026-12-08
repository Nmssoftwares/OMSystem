function mountAmTableControls(dataTable, { excelColumns, pdfUrl, formatExcelCell = stripAmExcelMarkup }) {
    const tableElement = dataTable.table().node();
    const toolbar = tableElement.closest('section').querySelector('[data-am-table-toolbar]');
    const searchControl = $(dataTable.table().container()).find('.dataTables_filter');

    const exportButtons = new $.fn.dataTable.Buttons(dataTable, {
        buttons: [{
            extend: 'excelHtml5',
            text: '<i class="bi bi-file-earmark-excel text-success me-1" aria-hidden="true"></i>Excel',
            titleAttr: 'Export this page to Excel',
            exportOptions: {
                columns: excelColumns,
                format: { body: formatExcelCell }
            }
        }, {
            text: '<i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>PDF',
            titleAttr: 'Export to PDF',
            action: function() {
                const reportUrl = new URL(pdfUrl, window.location.href);
                toolbar.querySelectorAll('[data-am-report-filter]').forEach(filter => {
                    if (filter.value !== '') {
                        reportUrl.searchParams.set(filter.dataset.amReportFilter, filter.value);
                    }
                });
                window.location.href = reportUrl.href;
            }
        }]
    });

    $(toolbar).prepend(searchControl, exportButtons.container());
}

function stripAmExcelMarkup(cellValue) {
    return String(cellValue ?? '').replace(/<[^>]*>?/g, ' ').replace(/\s+/g, ' ').trim();
}
