    const base = @json(route('cb.letterpads.index'));
    const headers = {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json'};
    const form = $('#letterpadForm');
    const editor = bootstrap.Modal.getOrCreateInstance('#letterpadModal');
    let editing, currentLogo, localLogo;

    function notice(message, failed = false, container = $('#notice')) {
        clearTimeout(container.data('timer'));
        const alert = $('<div class="alert alert-dismissible fade show" role="alert">')
            .addClass(failed ? 'alert-danger' : 'alert-success').text(message)
            .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
        container.empty().append(alert);
        const timer = setTimeout(() => bootstrap.Alert.getOrCreateInstance(alert[0]).close(), 3000);
        container.data('timer', timer);
        alert.one('close.bs.alert', () => clearTimeout(timer));
    }

    function logo(selector, url) {
        $(selector).toggleClass('d-none', !url).attr('src', url || null);
    }

    const previewName = document.getElementById('previewName');

    function fitPreviewName() {
        if (!previewName.clientWidth) return;
        previewName.style.fontSize = '';
        const size = parseFloat(getComputedStyle(previewName).fontSize);
        if (previewName.scrollWidth > previewName.clientWidth) {
            const scale = previewName.clientWidth / previewName.scrollWidth;
            previewName.style.fontSize = Math.max(14, Math.floor(size * scale)) + 'px';
        }
    }

    $('#previewModal').on('shown.bs.modal', fitPreviewName);
    $(window).on('resize', fitPreviewName);

    function renderLetterhead(row) {
        logo('#previewLogo', row.logo_url);
        const words = row.name.match(/[\p{L}\p{M}\p{N}]+/gu) || [];
        const initials = words.slice(0, 2).map(word => Array.from(word)[0]).join('');
        $('#previewInitials').text(initials.toUpperCase()).toggleClass('d-none', !!row.logo_url);
        $('#previewName').text(row.name);
        $('#previewTagline').text(row.title);
        $('#previewAddress').text(row.address);
        $('#previewPan').text(row.pan_no ? 'PAN: ' + row.pan_no : '');
        $('#previewPrimary').text(row.mobile_primary);
        $('#previewSecondary').text(row.mobile_secondary || '').parent().toggleClass('d-none', !row.mobile_secondary);
        fitPreviewName();
    }

    function openEditor(row = null) {
        editing = row?.id;
        currentLogo = row?.logo_url;
        form[0].reset();
        form.find('.is-invalid').removeClass('is-invalid');
        clearTimeout($('#formNotice').data('timer'));
        $('#formNotice').empty();
        $('#editorTitle').text(editing ? 'Edit Letterpad' : 'Add Letterpad');
        if (row) form.find('[name]:not([type=file])').each(function () { $(this).val(row[this.name]); });
        logo('#logoSample', currentLogo);
        editor.show();
    }

    $('#addLetterpad').on('click', () => openEditor());
    $('#letterpadModal').on('hidden.bs.modal', () => URL.revokeObjectURL(localLogo));
    $('#logo').on('change', function () {
        URL.revokeObjectURL(localLogo);
        const file = this.files[0];
        if (file && (file.size > 2097152 || !/\.(jpe?g|png|webp)$/i.test(file.name))) {
            this.value = '';
            notice('Choose a JPG, PNG or WebP image up to 2 MB.', true, $('#formNotice'));
        }
        localLogo = this.files.length ? URL.createObjectURL(file) : null;
        logo('#logoSample', localLogo || currentLogo);
    });

    form.on('submit', function (event) {
        event.preventDefault();
        form.find('.is-invalid').removeClass('is-invalid');
        const data = new FormData(this);
        if (editing) data.append('_method', 'PUT');
        form.find('button').prop('disabled', true);
        $.ajax({
            headers, method: 'POST', data, processData: false, contentType: false,
            url: base + (editing ? '/update/' + editing : '/store')
        }).done(row => {
            editor.hide();
            letterpadSaved(row);
        }).fail(xhr => {
            const errors = xhr.responseJSON?.errors;
            $.each(errors || {}, (key, messages) => {
                $(this.elements.namedItem(key)).addClass('is-invalid').next('.invalid-feedback').text(messages[0]);
            });
            form.find('.is-invalid').first().trigger('focus');
            notice(errors ? 'Check the highlighted fields.' : 'Could not save this letterpad.', true, $('#formNotice'));
        }).always(() => form.find('button').prop('disabled', false));
    });
