(() => {
    const api = '/api/v1/admin/option-group-presets';
    const states = new Map();
    const helpEditors = new Map();
    const openTextPanels = new Set();
    const previewRequests = new Map();
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const stateFor = id => {if (!states.has(Number(id))) states.set(Number(id), {name:'', selected:'', status:'', error:false, busy:false}); return states.get(Number(id));};
    let presets = [], pending;
    async function request(url, method = 'GET', body) {
        const response = await fetch(url, {method, credentials:'same-origin', headers:{Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || '', ...(body ? {'Content-Type':'application/json'} : {})}, ...(body ? {body:JSON.stringify(body)} : {})});
        const result = await response.json();
        if (!response.ok) throw Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Preset request failed.');
        return result.data;
    }
    function options(id, selected) {
        return presets.filter(preset => Number(preset.option_group_id) === Number(id)).map(preset => `
            <button type="button" class="btn btn-sm" data-og-choice="${esc(preset.id)}" aria-pressed="${String(preset.id) === selected}">${esc(preset.name)}</button>
        `).join('') || '<p class="small text-muted mb-0">No saved presets for this group.</p>';
    }
    function selectedLabel(id, selected) {
        return presets.find(preset => Number(preset.option_group_id) === Number(id) && String(preset.id) === selected)?.name
            || 'Choose a saved preset...';
    }
    async function showPreview(panel, group, id) {
        const example = panel.querySelector('[data-og-example]');
        if (example.dataset.presetId === id) return;
        example.dataset.presetId = id;
        example.textContent = 'Loading preview…';

        let pendingPreview = previewRequests.get(id);
        if (!pendingPreview) {
            pendingPreview = request(api + '/' + id);
            previewRequests.set(id, pendingPreview);
        }
        const isCurrent = () => example.isConnected && example.dataset.presetId === id;
        try {
            const preset = await pendingPreview;
            if (!isCurrent() || Number(preset.option_group_id) !== Number(group.id)) return;

            const saved = preset.content_json;
            const available = new Map(group.options.map(option => [Number(option.id), option]));
            const cards = saved.options.filter(option => option.is_selected).map(option => {
                const details = available.get(Number(option.id));
                const color = details?.color_code;
                const image = details?.preview_image_url
                    ? `<img src="${esc(details.preview_image_url)}" alt="" loading="lazy">`
                    : /^#[\da-f]{3}([\da-f]{3})?$/i.test(color || '') ? `<span class="og-preview-swatch" aria-hidden="true" style="background-color:${color}"></span>` : '';
                return `<div class="og-preview-card${option.is_default && option.is_active ? ' og-preview-card--default' : ''}">
                    ${image}<strong class="small">${esc(details?.option_name ?? 'Unavailable option')}</strong>
                    ${option.is_default && option.is_active ? '<span class="badge badge-warning d-block">Default</span>' : ''}
                    ${!option.is_active ? '<span class="badge badge-secondary d-block">Inactive</span>' : ''}
                </div>`;
            });
            const empty = ['quantity_input', 'option_quantity'].includes(group.display_type)
                ? `Minimum: ${esc(saved.quantity_min ?? '—')} · Maximum: ${esc(saved.quantity_max ?? '—')}`
                : 'No options selected in this preset.';
            example.innerHTML = `<strong class="d-block mb-2">${esc(preset.name)}</strong>
                ${cards.length ? `<div class="og-preview-grid">${cards.join('')}</div>` : `<p class="small text-muted mb-0">${empty}</p>`}`;
        } catch (error) {
            if (previewRequests.get(id) === pendingPreview) previewRequests.delete(id);
            if (!isCurrent()) return;
            delete example.dataset.presetId;
            example.textContent = error.message;
        }
    }
    function refresh(force = false) {
        if (force) previewRequests.clear();
        if (!pending || force) pending = request(api).then(data => {
            presets = data;
            document.querySelectorAll('[data-og-preset]').forEach(panel => {
                const state = stateFor(panel.dataset.ogPreset);
                if (!presets.some(p => String(p.id) === state.selected)) state.selected = '';
                panel.querySelector('[data-og-list]').innerHTML = options(panel.dataset.ogPreset, state.selected);
                panel.querySelector('[data-og-picker] > summary').textContent = selectedLabel(panel.dataset.ogPreset, state.selected);
                const example = panel.querySelector('[data-og-example]');
                delete example.dataset.presetId;
                example.textContent = 'Hover over or focus a preset to preview it.';
            });
        }).catch(error => {pending = null; throw error;});
        return pending;
    }
    const nullableNumber = value => value === '' || value == null ? null : Number(value);
    function snapshot(group) {
        return {
            quantity_min: nullableNumber(group.quantity_min), quantity_max: nullableNumber(group.quantity_max),
            help_text: group.help_text ?? '',
            remark_text: group.remark_text ?? '',
            options: group.options.map(option => ({
                id:Number(option.id), is_selected:!!option.is_selected, is_default:!!option.is_default, is_active:!!option.is_active,
                quantity_rule:option.quantity_rule || 'no_limit', min_qty:nullableNumber(option.min_qty), max_qty:nullableNumber(option.max_qty), exact_qty:nullableNumber(option.exact_qty), remark_text:option.remark_text ?? '',
            })),
        };
    }
    function bindDisplayText(panel, id) {
        const details = panel.querySelector('[data-og-display-text]');
        const textarea = details.querySelector('[data-og-help-text]');
        const mount = () => {
            if (!details.open || helpEditors.has(textarea) || !window.OptionGroupPresets.createHelpEditor) return;
            helpEditors.set(textarea, null);
            window.OptionGroupPresets.createHelpEditor(textarea).then(editor => {
                if (!textarea.isConnected) {
                    helpEditors.delete(textarea);
                    return editor.destroy();
                }
                helpEditors.set(textarea, editor);
                editor.model.document.on('change:data', () => { textarea.value = editor.getData(); });
                textarea.value = editor.getData();
            }).catch(error => {
                helpEditors.delete(textarea);
                console.error('Option Group Help Text editor:', error);
            });
        };
        details.addEventListener('toggle', () => {
            if (!details.isConnected) return;
            if (details.open) openTextPanels.add(id);
            else openTextPanels.delete(id);
            mount();
        });
        mount();
    }
    window.OptionGroupPresets = {
        panel(group) {
            const state = stateFor(group.id);
            return `<div class="border rounded p-3 mb-3" data-og-preset="${group.id}" draggable="false">
                <details class="mb-3" data-og-display-text ${openTextPanels.has(Number(group.id)) ? 'open' : ''}>
                    <summary class="font-weight-bold">Help Text &amp; Remark Text</summary>
                    <div class="form-group mt-2">
                        <label for="option-group-help-${group.id}">Help Text</label>
                        <textarea id="option-group-help-${group.id}" name="option_group_text[${group.id}][help_text]" class="form-control" rows="4" maxlength="10000" data-og-help-text>${esc(group.help_text)}</textarea>
                        <small class="form-text text-muted">Shown when the customer opens Help. Leave blank to hide it for this product.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="option-group-remark-${group.id}">Remark Text</label>
                        <textarea id="option-group-remark-${group.id}" name="option_group_text[${group.id}][remark_text]" class="form-control" rows="2" maxlength="2000">${esc(group.remark_text)}</textarea>
                        <small class="form-text text-muted">Shown below the choices in red. Leave blank to hide it for this product.</small>
                    </div>
                </details>
                <strong>Reusable presets</strong>
                <div class="d-flex flex-wrap mt-2" style="gap:8px"><input class="form-control form-control-sm" style="flex:1;min-width:150px" data-og-name maxlength="150" aria-label="Preset name" placeholder="Preset name" value="${esc(state.name)}">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-og-action="save" ${state.busy?'disabled':''}>Save as preset</button></div>
                <div class="d-flex flex-wrap align-items-start my-2" style="gap:8px">
                    <details class="og-preset-picker" data-og-picker>
                        <summary class="form-control form-control-sm">${esc(selectedLabel(group.id,state.selected))}</summary>
                        <div class="og-preset-menu border rounded mt-1 p-2 bg-white">
                            <div class="og-preset-list" data-og-list role="group" aria-label="Saved presets">${options(group.id,state.selected)}</div>
                            <div class="og-preset-example" data-og-example aria-live="polite">Hover over or focus a preset to preview it.</div>
                        </div>
                    </details>
                    ${[['load','Load preset','primary'],['update','Update preset','secondary'],['delete','Delete preset','danger']].map(([action,label,color])=>`<button type="button" class="btn btn-sm btn-outline-${color}" data-og-action="${action}" ${state.busy?'disabled':''}>${label}</button>`).join('')}</div>
                <small class="text-muted">Reuse selected options, order, Default / Active settings, quantity rules, per-option remarks, Help Text and group Remark Text across products. Use Save Steps &amp; Options to apply a loaded preset.</small>
                <div class="small mt-1 ${state.error?'text-danger':''}" data-og-status role="status" aria-live="polite">${esc(state.status)}</div>
            </div>`;
        },
        bind({groups, capture, render}) {
            for (const [textarea, editor] of helpEditors) {
                if (textarea.isConnected) continue;
                helpEditors.delete(textarea);
                editor?.destroy().catch(error => console.error('Option Group Help Text editor:', error));
            }
            document.querySelectorAll('[data-og-preset]').forEach(panel => {
                if (panel.dataset.bound) return;
                panel.dataset.bound = '1';
                const id = Number(panel.dataset.ogPreset), state = stateFor(id);
                bindDisplayText(panel, id);
                panel.querySelector('[data-og-name]').addEventListener('input', event => state.name = event.target.value);
                const group = groups.find(candidate => Number(candidate.id) === id);
                const picker = panel.querySelector('[data-og-picker]');
                const summary = picker.querySelector('summary');
                const previewOption = event => {
                    const choice = event.target.closest('[data-og-choice]');
                    if (choice && group) showPreview(panel, group, choice.dataset.ogChoice);
                };
                picker.addEventListener('pointerover', previewOption);
                picker.addEventListener('focusin', previewOption);
                picker.addEventListener('keydown', event => {
                    if (event.key !== 'Escape' || !picker.open) return;
                    event.preventDefault();
                    picker.open = false;
                    summary.focus();
                });
                refresh().catch(error => {panel.querySelector('[data-og-status]').textContent = 'Could not load presets: ' + error.message;});
                panel.addEventListener('click', async event => {
                    const choice = event.target.closest('[data-og-choice]');
                    if (choice && !state.busy) {
                        state.selected = choice.dataset.ogChoice;
                        summary.textContent = selectedLabel(id, state.selected);
                        picker.querySelectorAll('[data-og-choice]').forEach(option => option.setAttribute('aria-pressed', String(option === choice)));
                        picker.open = false;
                        summary.focus();
                        return;
                    }
                    const button = event.target.closest('[data-og-action]');
                    if (!button || state.busy) return;
                    capture();
                    const group = groups.find(g => Number(g.id) === id);
                    const action = button.dataset.ogAction, selected = presets.find(p => String(p.id) === state.selected && Number(p.option_group_id) === id);
                    let loaded = false;
                    state.busy = true; state.status = ''; state.error = false;
                    panel.querySelectorAll('[data-og-action]').forEach(el => el.disabled = true);
                    try {
                        if (action !== 'save' && !selected) throw Error('Choose a saved preset first.');
                        if (action === 'save' || action === 'update') {
                            if (action === 'save' && !state.name.trim()) throw Error('Enter a preset name.');
                            if (action === 'update' && !confirm(`Update preset "${selected.name}"? Existing products remain unchanged.`)) return;
                            const result = await request(action === 'save' ? api : api+'/'+selected.id, action === 'save' ? 'POST' : 'PUT', {name:state.name.trim() || selected.name, option_group_id:id, content:snapshot(group)});
                            await refresh(true);
                            state.selected = String(result.id); state.name = ''; state.status = 'Preset saved. Available for this Option Group in other products.';
                        } else if (action === 'load') {
                            if (!confirm('Load the selected options, order, quantity settings, per-option remarks and any saved group display text from this preset?')) return;
                            const result = await request(api+'/'+selected.id);
                            if (Number(result.option_group_id) !== id) throw Error('This preset belongs to another Option Group.');
                            const saved = result.content_json;
                            capture();
                            const available = new Map(group.options.map(option => [Number(option.id), option]));
                            if (saved.options.some(option => !available.has(Number(option.id)))) throw Error('Some preset options are no longer available. Update or recreate the preset before loading it. Current settings were kept.');
                            const ordered = saved.options.map(option => ({...available.get(Number(option.id)), ...option}));
                            group.options = ordered.concat(group.options.filter(option => !saved.options.some(item => Number(item.id) === Number(option.id))).map(option => ({...option, is_selected:false, is_default:false})));
                            group.quantity_min = saved.quantity_min; group.quantity_max = saved.quantity_max;
                            for (const key of ['help_text', 'remark_text']) {
                                if (Object.hasOwn(saved, key)) group[key] = saved[key] ?? '';
                            }
                            loaded = true;
                            state.status = 'Preset loaded. Click Save Steps & Options to apply it.';
                        } else if (action === 'delete') {
                            if (!confirm(`Delete preset "${selected.name}"? Existing product settings remain unchanged.`)) return;
                            await request(api+'/'+selected.id, 'DELETE'); await refresh(true);
                            state.status = 'Preset deleted. Product settings were not changed.';
                        }
                    } catch (error) {state.error = true; state.status = error.message;}
                    finally {if (!loaded) capture(); state.busy = false; render();}
                });
            });
        },
    };
})();
