    <div class="modal fade" id="preview" tabindex="-1" aria-labelledby="previewName">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header gap-2"><i class="bi bi-eye"></i><h2 class="fs-6 fw-semibold mb-0" id="previewName"></h2></div>
                <div class="modal-body"></div>
                <div class="modal-footer"><button class="btn btn-primary px-4 rounded-pill" data-bs-dismiss="modal">Close</button></div>
            </div>
        </div>
    </div>
@push('scripts')
<script>
    const modal = document.getElementById('preview');
    const body = modal.querySelector('.modal-body');
    modal.addEventListener('show.bs.modal', event => {
        const data = event.relatedTarget.dataset;
        document.getElementById('previewName').textContent = data.title;
        body.replaceChildren();
        for (const side of ['proof', 'front', 'back']) {
            if (!data[side]) continue;
            const frame = document.createElement('iframe');
            frame.title = data.title + ' ' + side;
            frame.src = data[side];
            frame.className = 'rounded-3 bg-body-tertiary';
            frame.style.cssText = 'width:100%;height:62vh;border:0';
            const label = document.createElement('div');
            label.className = 'small fw-semibold my-2';
            label.textContent = side === 'front' ? 'Front' : 'Back';
            if (side !== 'proof') body.append(label);
            body.append(frame);
        }
        if (!body.childElementCount) body.textContent = 'No preview available.';
    });
    modal.addEventListener('hidden.bs.modal', () => body.replaceChildren());
</script>
@endpush
