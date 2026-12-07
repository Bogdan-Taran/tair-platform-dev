(() => {
    const openDialog = (dialog) => {
        if (!dialog || dialog.open) return;
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
    };
    const closeDialog = (dialog) => {
        if (!dialog) return;
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
    };

    document.querySelectorAll('dialog[data-open]').forEach((dialog) => {
        dialog.removeAttribute('open');
        openDialog(dialog);
    });

    document.addEventListener('click', async (event) => {
        const target = event.target.closest('[data-dialog], [data-close-dialog], [data-copy], [data-variable]');
        if (!target) return;

        if (target.dataset.dialog) {
            openDialog(document.getElementById(target.dataset.dialog));
        } else if (target.hasAttribute('data-close-dialog')) {
            closeDialog(target.closest('dialog'));
        } else if (target.dataset.copy) {
            const field = document.getElementById(target.dataset.copy);
            const status = target.closest('dialog').querySelector('[data-copy-status]');
            try {
                await navigator.clipboard.writeText(field.value);
                status.textContent = 'Ссылка скопирована.';
            } catch {
                field.focus();
                field.select();
                status.textContent = 'Ссылка выделена. Скопируйте её вручную.';
            }
        } else if (target.dataset.variable) {
            const textarea = document.querySelector('textarea[name="body"]');
            textarea.setRangeText(target.dataset.variable, textarea.selectionStart, textarea.selectionEnd, 'end');
            closeDialog(target.closest('dialog'));
            textarea.focus();
        }
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('cancel', (event) => {
            const back = dialog.querySelector('a.ct-close');
            if (back) {
                event.preventDefault();
                window.location.assign(back.href);
            }
        });
    });

    document.querySelectorAll('[data-code-box]').forEach((box) => {
        const input = box.querySelector('input');
        const digits = [...box.querySelectorAll('.code-digits span')];
        const update = () => {
            input.value = input.value.replace(/[^0-9]/g, '').slice(0, 6);
            digits.forEach((digit, index) => { digit.textContent = input.value[index] || '—'; });
        };
        box.dataset.ready = '';
        input.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('[data-date]').forEach((input) => {
        input.addEventListener('blur', () => {
            if (/^[0-9]{8}$/.test(input.value)) input.value = input.value.replace(/^(..)(..)(....)$/, '$1.$2.$3');
        });
    });

    const sign = document.querySelector('[data-sign-form]');
    if (sign) {
        const childFields = sign.querySelector('[data-child-fields]');
        const update = () => {
            const forChild = sign.querySelector('[name="signs_for"]:checked')?.value === 'child';
            childFields.hidden = !forChild;
            childFields.querySelectorAll('input, select').forEach((field) => { field.disabled = !forChild; });
        };
        sign.querySelectorAll('[name="signs_for"]').forEach((input) => input.addEventListener('change', update));
        sign.querySelector('[data-child-picker]')?.addEventListener('change', (event) => {
            const option = event.target.selectedOptions[0];
            sign.elements.namedItem('child_name').value = option.dataset.name || '';
            sign.elements.namedItem('child_birth_date').value = option.dataset.birth || '';
        });
        update();
    }

    document.querySelectorAll('[data-auto-filter] select').forEach((select) => {
        select.addEventListener('change', () => select.form.requestSubmit());
    });
})();
