<script>
    const amFormValidation = (() => {
        function clearField(field) {
            const feedbackId = field.dataset.amFeedback;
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
            delete field.dataset.amFeedback;
        }

        function clear(scope) {
            scope.querySelectorAll('[data-am-feedback]').forEach(clearField);
            scope.querySelector('[data-am-form-error]')?.remove();
        }

        function fieldError(field, message) {
            clearField(field);
            const feedback = document.createElement('small');
            feedback.id = field.form.id + '-' + field.name + '-feedback';
            feedback.className = 'invalid-feedback d-block';
            feedback.textContent = message;
            (field.closest('.input-floating-wrap') || field).after(feedback);
            field.dataset.amFeedback = feedback.id;
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
            const description = field.getAttribute('aria-describedby');
            field.setAttribute('aria-describedby', description ? description + ' ' + feedback.id : feedback.id);
        }

        function formError(scope, message) {
            const existing = scope.querySelector('[data-am-form-error]');
            if (existing) {
                existing.textContent = message;
                return;
            }

            const feedback = document.createElement('div');
            feedback.className = 'alert alert-danger mb-3';
            feedback.setAttribute('role', 'alert');
            feedback.dataset.amFormError = '';
            feedback.textContent = message;
            (scope.querySelector('.modal-body') || scope).prepend(feedback);
        }

        function validate(form) {
            clear(form);
            const invalid = Array.from(form.elements).filter(field =>
                field.willValidate && (!field.validity.valid || (field.required && !field.value.trim()))
            );
            invalid.forEach(field => fieldError(field, field.validationMessage || 'Please fill out this field.'));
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
                    const field = scope.elements?.namedItem(name);
                    const message = messages[0];
                    if (!message) continue;
                    if (field && field.willValidate) {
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

        $(document).on('input change', '[data-am-feedback]', function() {
            clearField(this);
        });
        $(document).on('hidden.bs.modal', '.modal', function() {
            clear(this);
        });

        return { clear, fieldError, formError, requestError, validate };
    })();
</script>
