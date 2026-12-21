<style>
    :is(#previewModal, #billPaper) .modal-content { box-shadow: 0 16px 48px rgb(15 42 82 / 16%); }
    :is(#previewModal, #billPaper) .modal-body { padding: clamp(12px, 2.5vw, 24px); }
    :is(#previewModal, #billPaper) .letter-paper {
        color-scheme: light;
        color: #0f2a52;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 4px 16px rgb(15 42 82 / 7%);
        overflow: hidden;
    }
    :is(#previewModal, #billPaper) .letter-paper::before {
        content: "";
        display: block;
        height: 5px;
        background: #0f2a52;
    }
    :is(#previewModal, #billPaper) .letter-sheet { padding: clamp(14px, 3vw, 28px); }
    :is(#previewModal, #billPaper) .letter-head { gap: 20px; }
    :is(#previewModal, #billPaper) .letter-mark {
        flex: 0 0 90px;
        width: 90px;
        height: 90px;
        display: grid;
        place-items: center;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
    }
    :is(#previewModal, #billPaper) #previewLogo { width: 100%; height: 100%; max-width: 90px; max-height: 90px; object-fit: contain; }
    :is(#previewModal, #billPaper) #previewInitials {
        display: grid;
        place-items: center;
        width: 100%;
        height: 100%;
        background: #f1f5f9;
        color: #0f2a52;
        font-size: 1.8rem;
        font-weight: 800;
        letter-spacing: .04em;
    }
    :is(#previewModal, #billPaper) .letter-identity { flex: 1 1 0; min-width: 0; text-align: center; overflow-wrap: anywhere; }
    :is(#previewModal, #billPaper) #previewName {
        margin: 0;
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f2a52 !important;
        line-height: 1.25;
        letter-spacing: .4px;
        white-space: nowrap;
        overflow-x: auto;
    }
    :is(#previewModal, #billPaper) #previewTagline { margin: 5px 0 7px; color: #334155; font-size: .9rem; font-weight: 600; }
    :is(#previewModal, #billPaper) .letter-address { margin: 0; font-size: .82rem; color: #64748b; line-height: 1.5; }
    :is(#previewModal, #billPaper) #previewAddress { white-space: pre-line; }
    :is(#previewModal, #billPaper) .letter-contact {
        flex: none;
        text-align: right;
        white-space: nowrap;
        font-size: .84rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        color: #0f2a52;
    }
    :is(#previewModal, #billPaper) .letter-phone { line-height: 1.85; }
    :is(#previewModal, #billPaper) .letter-phone i { margin-right: 7px; font-size: .74rem; }
    :is(#previewModal, #billPaper) #previewPan {
        display: inline-block;
        margin-top: 7px;
        padding: 4px 10px;
        border-radius: 20px;
        background: #eef2f7;
        color: #334155;
        font-size: .71rem;
        letter-spacing: .03em;
    }
    :is(#previewModal, #billPaper) #previewPan:empty { display: none; }
    :is(#previewModal, #billPaper) .letter-rule {
        margin: 22px 0 18px;
        border-top: 3px solid #0f2a52;
        border-bottom: 1px solid #cbd5e1;
        height: 7px;
    }
    :is(#previewModal, #billPaper) .bill-outline {
        padding: 15px 18px 17px;
        border: 1px dotted #cbd5e1;
        border-radius: 6px;
        background: #f8fafc;
        color: #76869a;
        font-size: .7rem;
        font-weight: 600;
        letter-spacing: .06em;
    }
    :is(#previewModal, #billPaper) .bill-caption { text-align: center; font-size: .8rem; letter-spacing: .2em; margin-bottom: 13px; }
    :is(#previewModal, #billPaper) .bill-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 8%; }
    :is(#previewModal, #billPaper) .bill-fields span { display: flex; align-items: baseline; gap: 9px; }
    :is(#previewModal, #billPaper) .bill-fields span::after { content: ""; flex: 1; border-bottom: 1px dotted #cbd5e1; }
    :is(#previewModal, #billPaper) .bill-fields span:nth-child(n+3) { grid-column: 1 / -1; }
    @media (max-width: 700px) {
        :is(#previewModal, #billPaper) .letter-head { flex-direction: column; gap: 12px; }
        :is(#previewModal, #billPaper) .letter-mark { flex-basis: 72px; width: 72px; height: 72px; }
        :is(#previewModal, #billPaper) .letter-identity { width: 100%; flex: none; }
        :is(#previewModal, #billPaper) .letter-contact { text-align: center; max-width: 100%; overflow-x: auto; }
        :is(#previewModal, #billPaper) .bill-fields { grid-template-columns: 1fr; }
    }
</style>
