(() => {
    const modal = document.getElementById('importProductModal');
    const form = modal.querySelector('form');
    const url = form.elements.url;
    const slug = form.elements.slug;
    const submit = form.querySelector('[type="submit"]');
    const preview = form.querySelector('[data-import-preview]');
    const contentPreview = form.querySelector('[data-import-content-preview]');
    const result = form.querySelector('[data-import-result]');
    const status = form.querySelector('[data-import-status]');
    let token = null;

    function list(selector, items) {
        form.querySelector(selector).replaceChildren(...items.map(message => {
            const item = document.createElement('li');
            item.textContent = message;
            return item;
        }));
    }

    function resetPreview() {
        token = null;
        contentPreview.removeAttribute('href');
        preview.hidden = true;
        result.hidden = true;
        slug.disabled = true;
        status.textContent = '';
        submit.textContent = 'Import Preview';
        submit.disabled = false;
    }
    url.addEventListener('input', resetPreview);

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const creating = Boolean(token);
        submit.disabled = true;
        url.readOnly = true;
        slug.readOnly = true;
        status.classList.remove('text-danger');
        status.textContent = creating ? 'Creating draft and importing images…' : 'Reading product page…';
        let created = false;
        try {
            const response = await fetch(modal.dataset.api + '/' + (token || 'preview'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(creating ? {slug: slug.value.trim()} : {url: url.value.trim()}),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Import failed.');
            }
            if (creating) {
                created = true;
                preview.hidden = true;
                slug.disabled = true;
                result.hidden = false;
                form.querySelector('[data-import-layout]').href = data.layout_url;
                form.querySelector('[data-import-content]').href = data.content_url;
                form.querySelector('[data-import-assistant-result]').dataset.layoutId = data.layout_id;
                form.querySelector('[data-import-warnings]').hidden = data.warnings.length === 0;
                list('[data-import-warnings] ul', data.warnings);
                status.textContent = 'Product draft created.';
                document.dispatchEvent(new Event('product-url-imported'));
                return;
            }

            token = data.token;
            contentPreview.href = data.content_preview_url;
            form.querySelector('[data-import-assistant-preview]').dataset.importToken = token;
            slug.value = data.slug;
            slug.disabled = false;
            form.querySelector('[data-import-name]').textContent = data.name;
            form.querySelector('[data-import-image-count]').textContent = data.image_count + ' images detected.';
            list('[data-import-summary]', Object.entries(data.summary).map(([type, count]) => {
                const label = data.component_labels?.[type] || type.replaceAll('_', ' ');
                return label + ' · ' + count;
            }));
            form.querySelector('[data-import-notes-title]').hidden = data.notes.length === 0;
            list('[data-import-notes]', data.notes.map(({section, message}) => section + ' — ' + message));
            preview.hidden = false;
            submit.textContent = 'Create Draft';
            status.textContent = 'Review the components and draft slug.';
        } catch (error) {
            status.classList.add('text-danger');
            status.textContent = error.message;
        } finally {
            url.readOnly = false;
            slug.readOnly = false;
            submit.disabled = created;
        }
    });
})();
