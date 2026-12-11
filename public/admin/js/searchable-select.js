window.bindAdminSearchableSelect = function (select) {
    const picker = document.getElementById(select.id + '-picker');
    const label = select.labels[0];
    const toggle = picker.querySelector('button');
    const value = toggle.querySelector('span');
    const popup = picker.querySelector('[data-searchable-popup]');
    const search = popup.querySelector('input');
    const list = popup.querySelector('[data-searchable-results]');
    const empty = popup.querySelector('[role="status"]');
    const normalize = text => text.normalize('NFKC').toLocaleLowerCase();

    function updateValue() {
        value.textContent = select.selectedOptions[0]?.textContent.trim() ?? '';
        const invalid = select.classList.contains('is-invalid');
        toggle.classList.toggle('is-invalid', invalid);
        toggle.setAttribute('aria-invalid', String(invalid));
    }

    function render() {
        const terms = normalize(search.value.trim()).split(/\s+/);
        list.replaceChildren();

        for (const option of select.options) {
            if (option.disabled || (option.value === '' && !select.hasAttribute('data-searchable-include-empty'))) continue;
            const text = option.textContent.trim();
            if (!terms.every(term => normalize(text).includes(term))) continue;

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'dropdown-item rounded';
            button.classList.toggle('active', option.selected);
            button.dataset.value = option.value;
            button.textContent = text;
            list.append(button);
        }

        empty.hidden = list.childElementCount > 0;
    }

    function setOpen(open) {
        popup.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            search.value = '';
            render();
            search.focus();
        }
    }

    label.htmlFor = toggle.id;
    select.classList.add('d-none');
    picker.hidden = false;
    updateValue();

    toggle.addEventListener('click', () => setOpen(popup.hidden));
    search.addEventListener('input', render);
    list.addEventListener('click', event => {
        const button = event.target.closest('button[data-value]');
        if (!button) return;

        select.value = button.dataset.value;
        select.classList.remove('is-invalid');
        select.dispatchEvent(new Event('change', {bubbles: true}));
        setOpen(false);
        toggle.focus();
    });
    select.addEventListener('change', () => {
        updateValue();
        if (!popup.hidden) render();
    });
    select.addEventListener('invalid', event => {
        event.preventDefault();
        select.classList.add('is-invalid');
        updateValue();
        if (select.form?.querySelector(':invalid') === select) setOpen(true);
    });
    picker.addEventListener('keydown', event => {
        if (event.isComposing || popup.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
            toggle.focus();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const results = [...list.children];
            const index = results.indexOf(document.activeElement);
            if (event.key === 'ArrowUp' && index <= 0) search.focus();
            else results[Math.min(results.length - 1, index + (event.key === 'ArrowDown' ? 1 : -1))]?.focus();
        } else if (event.key === 'Enter' && event.target === search) {
            event.preventDefault();
            list.firstElementChild?.click();
        }
    });
    picker.addEventListener('focusout', event => {
        if (!picker.contains(event.relatedTarget)) setOpen(false);
    });
};
