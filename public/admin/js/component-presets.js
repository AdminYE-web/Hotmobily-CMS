(() => {
    function create(type, label, details, hasPreview = false) {
        const url = '/api/v1/admin/' + type + '-presets';
        const selector = `[data-component-presets="${type}"]`;
        const presets = new Map();
        const previewRequests = new Map();
        let listRequest = null;

        function updateMenu(panel, selected = panel.querySelector('select').value) {
            const select = panel.querySelector('select');
            const sorted = [...presets.values()].sort((a, b) => a.name.localeCompare(b.name));
            select.replaceChildren(new Option('Choose a saved preset...', ''),
                ...sorted.map(preset => new Option(preset.name, String(preset.id))));
            select.value = presets.has(selected) ? selected : '';
            if (hasPreview) {
                const picker = panel.querySelector('[data-preset-picker]');
                const options = picker.querySelector('[data-preset-options]');
                picker.querySelector('summary').textContent = presets.get(select.value)?.name || 'Choose a saved preset...';
                options.replaceChildren(...sorted.map(preset => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-light d-block w-100 text-left text-break mb-1';
                    button.dataset.presetChoice = String(preset.id);
                    button.textContent = preset.name;
                    button.setAttribute('aria-pressed', String(String(preset.id) === select.value));
                    return button;
                }));
                if (!sorted.length) options.textContent = 'No saved presets.';
            }
        }

        function bindPreview(panel, request, renderPreview) {
            const picker = panel.querySelector('[data-preset-picker]');
            const select = panel.querySelector('select');
            const example = picker.querySelector('[data-preset-example]');
            async function show(id) {
                if (example.dataset.previewId === id) return;
                example.dataset.previewId = id;
                example.textContent = 'Loading preview…';
                if (!previewRequests.has(id)) {
                    previewRequests.set(id, request(`${url}/${id}`).catch(error => {
                        previewRequests.delete(id);
                        throw error;
                    }));
                }
                try {
                    const preset = await previewRequests.get(id);
                    if (picker.isConnected && picker.open && example.dataset.previewId === id) {
                        renderPreview(example, preset.content_json);
                    }
                } catch {
                    if (example.dataset.previewId === id) {
                        delete example.dataset.previewId;
                        example.textContent = 'Could not load this preview.';
                    }
                }
            }
            for (const eventName of ['pointerover', 'focusin']) {
                picker.addEventListener(eventName, event => {
                    const choice = event.target.closest('[data-preset-choice]');
                    if (choice) show(choice.dataset.presetChoice);
                });
            }
            picker.addEventListener('click', event => {
                const choice = event.target.closest('[data-preset-choice]');
                if (!choice || select.disabled) return;
                select.value = choice.dataset.presetChoice;
                picker.querySelector('summary').textContent = choice.textContent;
                picker.querySelectorAll('[data-preset-choice]').forEach(button => {
                    button.setAttribute('aria-pressed', String(button === choice));
                });
                // Keep the preview open for touch users.
                show(choice.dataset.presetChoice);
            });
            picker.addEventListener('toggle', () => {
                delete example.dataset.previewId;
                example.textContent = 'Point to or select a preset to see its preview.';
                if (picker.open && select.value) show(select.value);
            });
        }

        function loadList(request) {
            listRequest ??= request(url).then(items => {
                items.forEach(item => presets.set(String(item.id), item));
                document.querySelectorAll(selector).forEach(panel => updateMenu(panel));
            }).catch(error => {
                listRequest = null;
                throw error;
            });
            return listRequest;
        }

        return {
            panel() {
                return `<div class="border rounded p-3 mb-3" data-component-presets="${type}">
                    <strong>Reusable presets</strong>
                    <div class="d-flex flex-wrap align-items-center mt-2 mb-2" style="gap:8px">
                        <input class="form-control flex-fill w-auto" maxlength="150" aria-label="${label} preset name" placeholder="Preset name">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preset-action="save">Save as preset</button>
                    </div>
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap:8px">
                        <select class="form-control flex-fill w-auto" aria-label="Saved ${label} presets" ${hasPreview ? 'hidden' : ''}></select>
                        ${hasPreview ? `<details class="flex-fill component-preset-picker" data-preset-picker>
                            <summary class="form-control">Choose a saved preset...</summary>
                            <div class="component-preset-menu border rounded p-2 mt-1">
                                <div data-preset-options role="group" aria-label="Saved ${label} presets"></div>
                                <div data-preset-example role="region" aria-label="Preset preview">Point to or select a preset to see its preview.</div>
                            </div>
                        </details>` : ''}
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preset-action="load">Load preset</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-preset-action="update">Update preset</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-preset-action="delete">Delete preset</button>
                    </div>
                    <small class="text-muted">${details} Loading replaces this block with a copy.</small>
                    <div class="small mt-1" role="status" aria-live="polite"></div>
                </div>`;
            },

            bind(root, request, {collect, replace, isCurrent, isUploading = () => false, renderPreview}) {
                if (!request) return;
                const panel = root.querySelector(selector);
                const select = panel.querySelector('select');
                const name = panel.querySelector('input');
                const status = panel.querySelector('[role="status"]');
                const controls = panel.querySelectorAll('button, select, input');
                let busy = false;
                const message = (text, failed = false) => {
                    status.textContent = text;
                    status.classList.toggle('text-danger', failed);
                };

                updateMenu(panel);
                if (hasPreview) bindPreview(panel, request, renderPreview);
                loadList(request).catch(error => message(error.message, true));
                panel.addEventListener('click', async event => {
                    const button = event.target.closest('[data-preset-action]');
                    if (!button || busy) return;
                    const action = button.dataset.presetAction;
                    const id = select.value;
                    const selected = presets.get(id);
                    const presetName = name.value.trim();
                    if (action !== 'save' && !selected) {
                        message('Choose a saved preset first.', true);
                        return;
                    }
                    if (action === 'save' && !presetName) {
                        message('Enter a preset name.', true);
                        return;
                    }
                    if (action !== 'delete' && isUploading()) {
                        message('Wait for uploads to finish before using the preset.', true);
                        return;
                    }
                    if (action === 'load' && !confirm(`Replace the current ${label} block with this preset?`)) return;
                    if (action === 'update' && !confirm(`Update preset "${selected.name}"?`)) return;
                    if (action === 'delete' && !confirm(`Delete preset "${selected.name}"?`)) return;

                    const content = action === 'save' || action === 'update' ? collect() : null;
                    busy = true;
                    controls.forEach(control => { control.disabled = true; });
                    message('');
                    try {
                        if (action === 'load') {
                            const preset = await request(`${url}/${id}`);
                            if (!root.isConnected || !isCurrent()) return;
                            if (isUploading()) {
                                message('Wait for uploads to finish before loading the preset.', true);
                                return;
                            }
                            replace(preset.content_json);
                            root.dispatchEvent(new Event('change', {bubbles: true}));
                            message('Preset loaded. Save or publish the product to apply it.');
                            return;
                        }

                        await loadList(request);
                        let next = '';
                        if (action === 'delete') {
                            await request(`${url}/${id}`, 'DELETE');
                            presets.delete(id);
                            previewRequests.delete(id);
                            message('Preset deleted.');
                        } else {
                            const preset = await request(action === 'save' ? url : `${url}/${id}`,
                                action === 'save' ? 'POST' : 'PUT', {name: presetName || selected.name, content});
                            next = String(preset.id);
                            presets.set(next, preset);
                            previewRequests.set(next, Promise.resolve(preset));
                            name.value = '';
                            message('Preset saved.');
                        }
                        document.querySelectorAll(selector).forEach(other => {
                            updateMenu(other, other === panel ? next : undefined);
                            if (!hasPreview) return;
                            const picker = other.querySelector('[data-preset-picker]');
                            if (picker.open) picker.open = false;
                        });
                    } catch (error) {
                        message(error.message, true);
                    } finally {
                        busy = false;
                        controls.forEach(control => { control.disabled = false; });
                    }
                });
            },
        };
    }

    window.ComponentPresets = {create};
})();
