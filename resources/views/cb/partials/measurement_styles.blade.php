<style>
    #cbSheet { color: #1e293b; font-size: 14px; font-variant-numeric: tabular-nums; }
    #cbSheet [x-cloak], #cbSheet .bill-print-value, #billPaper .metadata-copy { display: none; }
    #cbSheet section { padding: 24px 0; border-top: 1px solid #e2e8f0; }
    #cbSheet h2 { margin: 0; font-size: 18px; color: #0f172a !important; }
    #cbSheet .flex { display: flex; }
    #cbSheet .inline-flex { display: inline-flex; }
    #cbSheet .items-center { align-items: center; }
    #cbSheet .items-end { align-items: flex-end; }
    #cbSheet .justify-between { justify-content: space-between; }
    #cbSheet .justify-end { justify-content: flex-end; }
    #cbSheet .grid { display: grid; min-width: 0; }
    #cbSheet .flex-1 { flex: 1 1 280px; }
    #cbSheet .font-bold { font-weight: 700; }
    #cbSheet .font-semibold { font-weight: 600; }
    #cbSheet .text-right { text-align: right; }
    #cbSheet .w-full { width: 100%; }
    #cbSheet .w-16 { width: 64px; }
    #cbSheet .w-20 { width: 76px; }
    #cbSheet .w-28 { width: 104px; }
    #cbSheet .w-32 { width: 132px; }
    #cbSheet :is(button, input, select) {
        background: #fff; color: #1e293b; border: 1px solid #cbd5e1; border-radius: 6px;
        padding: 7px 9px; line-height: 1.4; font-size: 13px; min-width: 0;
    }
    #cbSheet :is(button, input, select):focus-visible { outline: 2px solid #0f766e; outline-offset: 1px; }
    #cbSheet button { white-space: nowrap; padding: 8px 11px; }
    #cbSheet button:hover { background: #f1f5f9; }
    #cbSheet .text-teal-800 { color: #115e59; border-color: #0f766e; }
    #cbSheet .bg-teal-800 { background: #115e59; border-color: #115e59; }
    #cbSheet .bg-teal-800:hover { background: #134e4a; }
    #cbSheet .text-red-700, #cbSheet .text-red-800 { color: #b91c1c; }
    #cbSheet .text-slate-400 { color: #64748b; }
    #cbSheet section > .bill-no-print.mb-4 { background: #f8fafc; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; }
    #cbSheet small { color: #64748b; font-weight: 400; }
    #cbSheet input[type=file] { padding: 0; }
    #cbSheet input::file-selector-button { background: #e2e8f0; padding: 9px 12px; margin-right: 12px; border: 0; font-weight: 600; }
    #cbSheet [role=status] p { padding: 8px; margin: 10px 0 0; }
    #cbSheet .bg-red-50 { background: #fef2f2; }
    #cbSheet .bill-table-wrap { overflow-x: auto; border-radius: 8px; border: 1px solid #e2e8f0; }
    #cbSheet table { width: 100%; min-width: 790px; border-collapse: collapse; color: #1e293b; }
    #cbSheet section:last-of-type table { min-width: 650px; }
    #cbSheet :is(td, th) { padding: 9px 6px; vertical-align: middle; }
    #cbSheet thead th { padding-block: 12px; background: #f1f5f9; text-transform: uppercase; color: #334155; font-size: 11px; letter-spacing: .04em; white-space: nowrap; }
    #cbSheet tr + tr { border-top: 1px solid #e2e8f0; }
    #cbSheet .bg-teal-50 { background: #f0fdfa; color: #134e4a; }
    #cbSheet .bg-slate-50 { background: #f8fafc; }
    #cbSheet input:disabled { visibility: hidden; }
    #cbSheet input[type=text] { min-width: 130px; width: 100%; }
    #cbSheet input[type=number] { text-align: right; appearance: textfield; padding-inline: 5px; }
    #cbSheet input::-webkit-inner-spin-button { appearance: none; }
    #cbSheet table button { font-size: 12px; padding: 5px 7px; margin-inline: 2px; }
    #cbSheet table select { font-size: 12px; padding-inline: 4px; }
    #cbSheet .cb-choices {
        margin-top: 4px; max-height: 11rem; overflow-y: auto; padding: 3px;
        border: 1px solid #cbd5e1; background: #fff; border-radius: 7px;
    }
    #cbSheet .cb-choices button {
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
        text-align: left; width: 100%; margin: 0; border: 0; white-space: normal; overflow-wrap: anywhere;
    }
    #cbSheet .cb-choices button:is(:hover,[aria-selected="true"]) { background: #e8eff9; color: #0f2a52; }
    #cbSheet output { font-weight: 600; }
    #cbSheet .bill-grand-total td { background: #0f2a52; color: white; padding: 13px 10px; font-size: 16px; text-transform: uppercase; white-space: nowrap; }
    #cbSheet .save-bill { background: #0f2a52; color: white; padding: 10px 20px; font-weight: 600; }
    #cbSheet .save-bill:hover { background: #1d3557; }
    #cbSheet button:disabled { opacity: .6; cursor: wait; }
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        body:has(#cbSheet) :is(#sidebar, #header, .view-page-header, #notice, .bill-no-print, .modal, .back-to-top),
        #billPaper :is(input, select, textarea, button) { display: none !important; }
        body:has(#cbSheet), #main:has(#cbSheet), #billPaper, #billPaper .letter-paper, #billPaper .letter-sheet {
            margin: 0 !important; padding: 0 !important; max-width: none !important; width: 100% !important;
            border: 0; box-shadow: none; overflow: visible; background: white !important;
        }
        #cbSheet .bill-table-wrap { overflow: visible; border: 0; }
        #cbSheet section table, #cbSheet section:last-of-type table { min-width: 0; font-size: 10pt; }
        #cbSheet tr, #cbSheet .bill-section-row { break-inside: avoid; }
        #cbSheet .bill-section-row, #cbSheet h2 { break-after: avoid; }
        #cbSheet tfoot { display: table-row-group; }
        #cbSheet .bill-print-value, #billPaper .metadata-copy { display: block; white-space: pre-wrap; overflow-wrap: anywhere; }
        #cbSheet .bill-grand-total td { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        #cbSheet section { padding: 12pt 0; }
    }
</style>
