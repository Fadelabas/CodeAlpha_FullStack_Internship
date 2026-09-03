import '../css/public-order-final.css';

const form = document.querySelector('[data-checkout-form]');

if (form) {
    form.noValidate = true;

    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = 'submission_token';
    token.value = crypto.randomUUID();
    form.append(token);

    let active = false;
    let completed = false;
    const dialog = form.closest('[data-checkout-dialog]');
    const copy = dialog?.querySelector('.checkout-copy');
    const success = dialog?.querySelector('[data-order-success]');
    const resetForNextOrder = () => {
        completed = false;
        active = false;
        form.reset();
        form.hidden = false;
        if (copy) copy.hidden = false;
        if (success) success.hidden = true;
        const old = form.querySelector('[name="submission_token"]');
        if (old) old.value = crypto.randomUUID();
    };

    form.addEventListener('submit', event => {
        if (active) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }

        active = true;
        const button = form.querySelector('button[type="submit"]');
        if (button) button.textContent = 'PLACING ORDER...';
        const observer = new MutationObserver(() => {
            if (!form.hidden && button && !button.disabled) {
                active = false;
                observer.disconnect();
            }
        });
        if (button) observer.observe(button, { attributes: true, attributeFilter: ['disabled'] });
    }, { capture: true });

    form.addEventListener('submit', event => {
        if (completed) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, { capture: true });

    new MutationObserver(() => {
        if (form.hidden && !completed) {
            completed=true;
            if (copy) copy.hidden=true;
            form.querySelectorAll('input,select,textarea,button').forEach(field => field.disabled=true);
            requestAnimationFrame(() => success?.classList.add('is-visible'));
        }
    }).observe(form, { attributes: true, attributeFilter: ['hidden'] });

    dialog?.querySelector('[data-order-done]')?.addEventListener('click', () => {
        success?.classList.remove('is-visible');
        form.querySelectorAll('input,select,textarea,button').forEach(field => field.disabled = false);
        setTimeout(resetForNextOrder, 0);
    });

    dialog?.querySelector('[data-checkout-close]')?.addEventListener('click', event => {
        if (!completed) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        dialog.close();
        document.body.style.overflow = '';
        success?.classList.remove('is-visible');
        form.querySelectorAll('input,select,textarea,button').forEach(field => field.disabled = false);
        resetForNextOrder();
    }, { capture: true });

    form.querySelectorAll('[name]').forEach(field => field.addEventListener('input', () => field.classList.remove('field-error')));
}
