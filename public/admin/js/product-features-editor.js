(() => {
    const active = new Map();
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);

    function imageField(key, label, url) {
        return `<div class="form-group" data-feature-image-field>
            <label class="d-block">${label}
                <input type="text" class="form-control form-control-sm" data-feature-field="${key}" value="${escape(url)}" maxlength="2048">
            </label>
            <img ${url ? `src="${escape(url)}"` : 'hidden'} alt=""
                style="width: auto; max-width: 100%; height: 64px; object-fit: contain">
            <label class="btn btn-sm btn-outline-primary mb-0">Upload
                <input type="file" accept="image/*" data-feature-upload hidden>
            </label>
            <small data-feature-upload-status role="status"></small>
        </div>`;
    }

    function itemHtml(item) {
        return `<article data-feature-item class="border rounded bg-white p-3 mb-2">
            <div class="d-flex align-items-center flex-wrap mb-3" style="gap: 6px">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-feature-handle
                    aria-label="Drag to reorder feature" style="cursor: grab; touch-action: none">☰</button>
                <strong class="mr-2" data-feature-number></strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-feature-action="up" aria-label="Move feature up">↑</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-feature-action="down" aria-label="Move feature down">↓</button>
                <button type="button" class="btn btn-sm btn-outline-danger ml-auto" data-feature-action="remove">Remove</button>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <label class="d-block form-group">Title
                        <input class="form-control form-control-sm" data-feature-field="title" value="${escape(item.title)}" maxlength="255">
                    </label>
                    <label class="d-block form-group">Card label (optional)
                        <input class="form-control form-control-sm" data-feature-field="label" value="${escape(item.label)}" maxlength="80">
                    </label>
                    ${imageField('image_url', 'Feature image', item.image_url)}
                </div>
                <div class="col-md-6">
                    <label class="d-block form-group">Image Alt Text
                        <input class="form-control form-control-sm" data-feature-field="alt" value="${escape(item.alt)}" maxlength="500">
                    </label>
                    <label class="d-block form-group">Card image link (optional)
                        <input class="form-control form-control-sm" data-feature-field="link_url" value="${escape(item.link_url)}" maxlength="2048">
                    </label>
                    ${imageField('number_image_url', 'Custom number image (optional)', item.number_image_url)}
                </div>
            </div>
            <div class="form-group mb-0">
                <label>Description</label>
                <textarea class="form-control" aria-label="Description" data-feature-field="description" rows="4" maxlength="50000">${escape(item.description)}</textarea>
            </div>
        </article>`;
    }

    function updateNumbers(list) {
        Array.from(list.children).forEach((row, index, rows) => {
            row.querySelector('[data-feature-number]').textContent = `Feature ${index + 1}`;
            row.querySelector('[data-feature-action="up"]').disabled = index === 0;
            row.querySelector('[data-feature-action="down"]').disabled = index === rows.length - 1;
        });
    }

    function bind(uploadImage) {
        for (const [root, state] of active) {
            if (root.isConnected) continue;
            state.sortable?.destroy();
            state.editors.forEach(editor => editor?.destroy());
            active.delete(root);
        }

        document.querySelectorAll('[data-product-features-editor]').forEach(root => {
            if (active.has(root)) return;
            const list = root.querySelector('[data-feature-list]');
            const editors = new Map();
            const changed = () => root.dispatchEvent(new Event('change', { bubbles: true }));
            const state = { editors };
            active.set(root, state);

            function mountDescription(row) {
                if (!window.ClassicEditor) return;
                const textarea = row.querySelector('textarea');
                editors.set(textarea, null);
                ClassicEditor.create(textarea, {
                    toolbar: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
                    link: { defaultProtocol: 'https://' },
                }).then(editor => {
                    if (!root.contains(textarea) || !root.isConnected) {
                        editor.destroy();
                        return;
                    }
                    editors.set(textarea, editor);
                    editor.model.document.on('change:data', () => {
                        textarea.value = editor.getData();
                        textarea.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                }).catch(() => {
                    editors.delete(textarea);
                    if (root.contains(textarea)) root.querySelector('[data-feature-editor-status]').textContent = 'Rich text editor unavailable. You can still edit the description.';
                });
            }

            state.sortable = window.Sortable ? new Sortable(list, {
                handle: '[data-feature-handle]',
                draggable: '[data-feature-item]',
                animation: 150,
                forceFallback: true,
                fallbackOnBody: true,
                onEnd() { updateNumbers(list); changed(); },
            }) : null;
            Array.from(list.children).forEach(mountDescription);
            updateNumbers(list);

            root.addEventListener('click', event => {
                const button = event.target.closest('[data-feature-action]');
                if (!button || button.disabled) return;
                const row = button.closest('[data-feature-item]');
                switch (button.dataset.featureAction) {
                    case 'add':
                        list.insertAdjacentHTML('beforeend', itemHtml({}));
                        mountDescription(list.lastElementChild);
                        list.lastElementChild.querySelector('[data-feature-field="title"]').focus();
                        break;
                    case 'remove': {
                        const textarea = row.querySelector('textarea');
                        editors.get(textarea)?.destroy();
                        editors.delete(textarea);
                        row.remove();
                        break;
                    }
                    case 'up':
                        list.insertBefore(row, row.previousElementSibling);
                        break;
                    case 'down':
                        list.insertBefore(row.nextElementSibling, row);
                        break;
                }
                updateNumbers(list);
                changed();
            });

            root.addEventListener('input', event => {
                const field = event.target.closest('[data-feature-image-field]');
                if (!field || !event.target.matches('[data-feature-field]')) return;
                const image = field.querySelector('img');
                const url = event.target.value.trim();
                image.hidden = !url;
                if (url) image.src = url;
                else image.removeAttribute('src');
            });

            root.addEventListener('change', async event => {
                const input = event.target;
                if (!input.matches('[data-feature-upload]') || !input.files.length) return;
                const field = input.closest('[data-feature-image-field]');
                const status = field.querySelector('[data-feature-upload-status]');
                input.disabled = true;
                status.textContent = 'Uploading...';
                try {
                    const url = await uploadImage(input.files[0]);
                    const target = field.querySelector('[data-feature-field]');
                    target.value = url;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    status.textContent = 'Uploaded';
                } catch (error) {
                    status.textContent = error.message || 'Upload failed';
                } finally {
                    input.disabled = false;
                    input.value = '';
                }
            });
        });
    }

    function collect(root) {
        const editors = active.get(root)?.editors;
        return {
            appearance: root.querySelector('[data-feature-appearance]').value,
            number_color: root.querySelector('[data-feature-color]').value,
            items: Array.from(root.querySelectorAll('[data-feature-item]'), item => Object.fromEntries(
                Array.from(item.querySelectorAll('[data-feature-field]'), input => [
                    input.dataset.featureField, editors?.get(input)?.getData() ?? input.value,
                ])
            )),
        };
    }

    window.ProductFeaturesEditor = {
        bind,
        collect,
        render(blockId, content, defaultColor) {
            return `<div data-product-features-editor data-block-id="${escape(blockId)}" class="border rounded bg-light p-3">
                <label class="mb-2">Appearance
                    <select class="form-control form-control-sm" data-feature-appearance>
                        <option value="split">Numbered features</option>
                        <option value="cards" ${content.appearance === 'cards' ? 'selected' : ''}>Two-column cards</option>
                    </select>
                </label>
                <label class="mb-2">Number color
                    <input type="color" class="form-control form-control-sm" data-feature-color value="${escape(content.number_color || defaultColor)}">
                </label>
                <div data-feature-editor-status role="status"></div>
                <div data-feature-list>${(content.items ?? []).map(itemHtml).join('')}</div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-feature-action="add">+ Add feature</button>
            </div>`;
        },
    };
})();
