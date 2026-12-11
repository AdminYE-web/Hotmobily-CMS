(() => {
    const modal = document.getElementById('layout-assistant');
    const form = modal.querySelector('form');
    const status = form.querySelector('[data-assistant-status]');
    const answer = form.querySelector('[data-assistant-answer]');
    const submit = form.querySelector('[type="submit"]');
    const enabled = !submit.disabled;
    const file = form.elements.imageFile;
    const preview = form.querySelector('[data-assistant-image]');
    let screenshot = null;
    let previewUrl = null;
    let context = {};
    let pending = null;
    let importModal = null;

    function attach(image) {
        if (image && (!['image/png', 'image/jpeg', 'image/webp'].includes(image.type) || image.size > 5 * 1024 * 1024)) {
            status.textContent = 'Choose a PNG, JPEG or WebP image up to 5 MB.';
            file.value = '';
            return;
        }
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        screenshot = image;
        previewUrl = image ? URL.createObjectURL(image) : null;
        const thumbnail = preview.querySelector('img');
        if (previewUrl) thumbnail.src = previewUrl;
        else thumbnail.removeAttribute('src');
        preview.hidden = !image;
        status.textContent = '';
    }

    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-open-layout-assistant]');
        if (!opener) return;
        context = opener.dataset;
        const open = () => {
            modal.showModal();
            form.elements.question.focus();
        };
        const importDialog = opener.closest('.modal.show');
        if (importDialog && window.jQuery) {
            importModal = window.jQuery(importDialog);
            importModal.one('hidden.bs.modal', open).modal('hide');
        } else {
            open();
        }
    });
    form.querySelector('[data-assistant-close]').addEventListener('click', () => modal.close());
    file.addEventListener('change', () => attach(file.files[0] || null));
    preview.querySelector('[data-assistant-remove]').addEventListener('click', () => {
        file.value = '';
        attach(null);
    });
    modal.addEventListener('paste', event => {
        const image = Array.from(event.clipboardData?.files || []).find(item => item.type.startsWith('image/'));
        if (!image) return;
        event.preventDefault();
        attach(image);
    });
    modal.addEventListener('close', () => {
        pending?.abort();
        pending = null;
        form.reset();
        attach(null);
        answer.hidden = true;
        submit.disabled = !enabled;
        importModal?.modal('show');
        importModal = null;
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending || !enabled) return;
        const question = form.elements.question.value.trim();
        if (!question && !screenshot) {
            status.textContent = 'Enter a question or attach a screenshot.';
            return;
        }
        const body = new FormData();
        if (question) body.append('question', question);
        if (screenshot) body.append('image', screenshot);
        if (context.importToken) body.append('import_token', context.importToken);
        if (context.layoutId) body.append('layout_id', context.layoutId);

        const request = new AbortController();
        pending = request;
        submit.disabled = true;
        answer.hidden = true;
        status.textContent = 'Reading the screenshot and component catalog…';
        try {
            const response = await fetch(modal.dataset.endpoint, {
                method: 'POST', body, signal: request.signal,
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Could not get a response.');
            if (pending !== request) return;
            const components = answer.querySelector('[data-assistant-components]');
            components.replaceChildren(...data.components.map(({label, guide}) => {
                const item = document.createElement('li');
                const title = document.createElement('strong');
                title.textContent = label;
                item.append(title, ' — ' + guide);
                return item;
            }));
            components.hidden = data.components.length === 0;
            answer.querySelectorAll('[data-assistant-field]').forEach(field => {
                field.textContent = data[field.dataset.assistantField];
            });
            status.textContent = '';
            answer.hidden = false;
        } catch (error) {
            if (pending === request) status.textContent = error.message;
        } finally {
            if (pending === request) {
                pending = null;
                submit.disabled = false;
            }
        }
    });
})();
