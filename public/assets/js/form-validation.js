const formValidation = (() => {
    let feedbackSequence = 0;

    function clearField(field) {
        const feedbackId = field.dataset.inlineFeedback;
        if (!feedbackId) return;

        document.getElementById(feedbackId)?.remove();
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
        const descriptions = (field.getAttribute('aria-describedby') || '').split(/\s+/)
            .filter(id => id && id !== feedbackId);
        if (descriptions.length) {
            field.setAttribute('aria-describedby', descriptions.join(' '));
        } else {
            field.removeAttribute('aria-describedby');
        }
        delete field.dataset.inlineFeedback;
    }

    function clear(scope) {
        scope.querySelectorAll('[data-inline-feedback]').forEach(clearField);
        scope.querySelector('[data-inline-form-error]')?.remove();
        if (scope instanceof HTMLFormElement) {
            scope.querySelectorAll('.error[id$="_error"]').forEach(error => { error.textContent = ''; });
        }
    }

    function fieldError(field, message) {
        clearField(field);
        const feedback = document.createElement('small');
        feedback.id = field.form.id
            ? field.form.id + '-' + (field.name || field.id) + '-feedback'
            : 'inline-feedback-' + ++feedbackSequence;
        feedback.className = 'invalid-feedback d-block';
        feedback.textContent = message;
        (field.closest('.input-floating-wrap') || field).after(feedback);
        field.dataset.inlineFeedback = feedback.id;
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
        const description = field.getAttribute('aria-describedby');
        field.setAttribute('aria-describedby', description ? description + ' ' + feedback.id : feedback.id);
    }

    function formError(scope, message) {
        const existing = scope.querySelector('[data-inline-form-error]');
        if (existing) {
            existing.textContent = message;
            existing.focus();
            return;
        }

        const feedback = document.createElement('div');
        feedback.className = 'alert alert-danger mb-3';
        feedback.setAttribute('role', 'alert');
        feedback.tabIndex = -1;
        feedback.dataset.inlineFormError = '';
        feedback.textContent = message;
        (scope.querySelector('.modal-body') || scope).prepend(feedback);
        feedback.focus();
    }

    function nameFromKey(key) {
        const name = key.split(/[.\[\]]+/).filter(part => part && !/^\d+$/.test(part)).at(-1) || '';
        return name.replace(/[_-]+/g, ' ').replace(/\b\w/g, letter => letter.toUpperCase());
    }

    function fieldName(field) {
        const labelledBy = field.getAttribute('aria-labelledby')?.split(/\s+/)
            .map(id => document.getElementById(id)?.textContent).filter(Boolean).join(' ');
        const label = field.labels?.[0] || field.parentElement.querySelector(':scope > label') ||
            field.closest('.input-group')?.parentElement.querySelector(':scope > label');
        const name = labelledBy || field.getAttribute('aria-label') || label?.textContent;
        return name?.replace(/\*/g, '').replace(/\s*\((?:optional|required)\)\s*$/i, '')
            .replace(/:\s*$/, '').replace(/\s+/g, ' ').trim() || nameFromKey(field.name || field.id);
    }

    function validationText(field) {
        const name = fieldName(field);
        const validity = field.validity;
        const calendar = ['date', 'datetime-local', 'month', 'time', 'week'].includes(field.type);

        if (validity.badInput) {
            return name + (field.type === 'number' ? ' must be a number.' : ' must contain a valid date or time.');
        }
        if (validity.valueMissing || (field.required && !field.value.trim())) return name + ' is required.';
        if (validity.typeMismatch && field.type === 'email') return name + ' must be a valid email address.';
        if (validity.typeMismatch && field.type === 'url') return name + ' must be a valid URL.';
        if (validity.tooShort) return name + ' must be at least ' + field.minLength + ' characters.';
        if (validity.tooLong) return name + ' cannot exceed ' + field.maxLength + ' characters.';
        if (validity.rangeUnderflow) return name + (calendar ? ' must be on or after ' : ' must be at least ') + field.min + '.';
        if (validity.rangeOverflow) {
            const unit = field.dataset.maxUnit ? ' ' + field.dataset.maxUnit : '';
            return name + (calendar ? ' must be on or before ' : ' cannot exceed ') + field.max + unit + '.';
        }
        if (validity.stepMismatch && field.type === 'number') {
            return name + (Number(field.step || 1) === 1 && Number.isInteger(Number(field.min))
                ? ' must be a whole number.'
                : ' must use increments of ' + field.step + '.');
        }
        return name + ' must match the required format.';
    }

    function validate(form) {
        clear(form);
        const invalid = Array.from(form.elements).filter(field =>
            field.willValidate && field.getClientRects().length > 0 &&
                (!field.validity.valid || (field.required && !field.value.trim()))
        );
        invalid.forEach(field => fieldError(field, validationText(field)));
        for (const field of form.querySelectorAll('[data-confirm-field]')) {
            const original = form.elements.namedItem(field.dataset.confirmField);
            if (field.value && original && field.value !== original.value && !invalid.includes(field)) {
                fieldError(field, fieldName(field) + ' must match ' + fieldName(original) + '.');
                invalid.push(field);
            }
        }
        invalid[0]?.focus();
        return invalid.length === 0;
    }

    function requestError(scope, xhr, fallback) {
        clear(scope);
        const response = xhr.responseJSON;
        const unmapped = [];
        let firstField;

        if (xhr.status === 422 && response?.errors) {
            for (const [name, messages] of Object.entries(response.errors)) {
                const [root, ...parts] = name.split('.');
                const inputName = root + parts.map(part => '[' + part + ']').join('');
                const field = scope.elements?.namedItem(inputName);
                const visible = field?.willValidate && field.getClientRects().length > 0;
                const label = visible ? fieldName(field) : nameFromKey(name);
                const message = (Array.isArray(messages) ? messages : [messages])
                    .filter(value => typeof value === 'string' && value.trim())
                    .map(value => label && !value.toLowerCase().includes(label.toLowerCase()) ? label + ': ' + value : value)
                    .join(' ');
                if (!message) continue;
                if (visible) {
                    fieldError(field, message);
                    firstField ??= field;
                } else {
                    unmapped.push(message);
                }
            }
        }

        if (unmapped.length || !firstField) {
            const message = xhr.status >= 500 ? fallback : response?.message || fallback;
            formError(scope, unmapped.length ? unmapped.join(' ') : message);
        }
        firstField?.focus();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form').forEach(form => { form.noValidate = true; });
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.hasAttribute('action') &&
            !event.submitter?.formNoValidate && !validate(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
    document.addEventListener('input', event => {
        if (event.target.matches('[data-inline-feedback]')) clearField(event.target);
    });
    document.addEventListener('change', event => {
        if (event.target.matches('[data-inline-feedback]')) clearField(event.target);
    });
    $(document).on('hidden.bs.modal', '.modal', function() {
        clear(this);
    });
    if ($.fn.dataTable) {
        $.fn.dataTable.ext.errMode = function(settings) {
            const table = settings.nTable;
            formError(table.closest('.card-soft') || settings.nTableWrapper || table.parentElement,
                'Unable to load the table. Please try again.');
        };
    }

    return { clear, fieldError, formError, requestError, validate };
})();
