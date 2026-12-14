(() => {
    const states = new Map();
    const descriptionEditors = new Map();
    const clone = value => JSON.parse(JSON.stringify(value));
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const uid = () => 'opt_' + [...crypto.getRandomValues(new Uint8Array(12))].map(x=>x.toString(16).padStart(2,'0')).join('');
    const meta = {title:'Section title', table_title:'Table title', note:'Note / tax / currency', empty_message:'Empty state message'};
    const hasContent = variant => variant.rows.length || Object.keys(variant.price_rules || {}).length;
    const taxOptions = [
        {id:'product',label:'Use product Price Display'},
        {id:'with_tax',label:'With Tax'},
        {id:'without_tax',label:'Without Tax'},
        {id:'both',label:'With Tax + Without Tax (2 lines) — 1,075 / 978(税抜)'},
        {id:'both_yen',label:'With Tax + Without Tax (2 lines) — 1,075円 / 978円（税抜）'},
    ];
    const formatPrice = new Intl.NumberFormat('en-US', {maximumFractionDigits: 2});
    const taxMode = state => state.data.tax_display === 'product' ? state.productTaxDisplay : state.data.tax_display;
    const showsBoth = state => ['both', 'both_yen'].includes(taxMode(state));
    const withTaxText = (state, amount) => formatPrice.format(amount) + (taxMode(state) === 'both_yen' ? '円' : '');
    const withoutTaxText = (state, amount) => formatPrice.format(amount) + (taxMode(state) === 'both_yen' ? '円（税抜）' : '(税抜)');

    function linkedPrice(state, ruleId, quantity) {
        const rule = state.rules.get(String(ruleId));
        if (!rule) return {value:'', warning:'Price rule unavailable'};
        const tier = state.resolveTier(rule, quantity);
        if (!tier) return {value:'', warning:quantity ? 'No price tier for this quantity' : ''};
        if (tier.max_quantity != null) return {value:'', warning:'Fixed total tiers can be displayed in a Custom Table'};
        const taxDisplay = taxMode(state);
        if (showsBoth(state) && tier.unit_price_with_tax != null && tier.unit_price != null) {
            return {value:withTaxText(state, tier.unit_price_with_tax), secondary:withoutTaxText(state, tier.unit_price), warning:''};
        }
        const value = tier[taxDisplay === 'without_tax' ? 'unit_price' : 'unit_price_with_tax'];
        return {value:value == null ? '' : String(Number(value)), warning:''};
    }

    function renderPriceSource(state, variant, size) {
        if (!state.canLink) return '';
        const selected = String(variant.price_rules?.[size.id] ?? '');
        const rules = [...state.rules.values()];
        if (selected && !state.rules.has(selected)) rules.unshift({id:selected,label:'Price rule unavailable'});
        return `<label class="small mb-0 mt-1 d-block">Price source
            <select class="form-control form-control-sm" data-pm-price-rule="${esc(size.id)}" aria-label="Price source for ${esc(size.label)}">
                <option value="">Manual</option>${selectOptions(rules,selected)}
            </select>
        </label>`;
    }

    function renderPriceInput(state, variant, row, size, index) {
        const rule = variant.price_rules?.[size.id];
        const manual = row.prices[size.id] ?? '';
        const price = rule ? linkedPrice(state,rule,row.quantity) : {value:manual,warning:''};
        const twoLines = showsBoth(state);
        const showLinkedPair = rule && twoLines;
        const showManualPair = !rule && twoLines;
        const withTax = row.prices_with_tax?.[size.id] ?? '';
        const cellLabel = `${index + 1} ${esc(size.label)}`;
        const amountInput = 'type="number" min="0" max="999999999.99" step="0.01"';
        return `<td>${showManualPair ? `<input ${amountInput} class="form-control form-control-sm mb-1"
            aria-label="With tax ${cellLabel}" placeholder="With tax" data-pm-with-tax value="${esc(withTax)}">` : ''}
            <input ${showLinkedPair ? 'type="text"' : amountInput} class="form-control form-control-sm"
            aria-label="${showManualPair ? 'Without tax' : 'Price'} ${cellLabel}" ${showManualPair ? 'placeholder="Without tax"' : ''}
            data-pm-price="${esc(size.id)}" data-pm-manual="${esc(manual)}" data-pm-saved-with-tax="${esc(withTax)}"
            value="${esc(price.value)}" ${rule ? 'readonly placeholder="—"' : ''}>
            ${showLinkedPair ? `<small class="d-block" data-pm-secondary-price>${esc(price.secondary)}</small>` : ''}
            ${rule ? `<small class="text-danger" data-pm-rule-warning>${esc(price.warning)}</small>` : ''}
        </td>`;
    }
    function prepareDescription(data) {
        if (data.description_format !== 'html') {
            data.description = data.description ? '<p>' + esc(data.description).replace(/\r?\n/g, '<br>') + '</p>' : '';
            data.description_format = 'html';
        }
    }
    function initDescription(root) {
        const id = root.dataset.blockId;
        const textarea = root.querySelector('[data-pm-meta="description"]');
        const previous = descriptionEditors.get(id);
        if (!textarea || previous?.textarea === textarea || !window.ClassicEditor) return;
        previous?.editor?.destroy();
        const entry = {textarea, editor:null};
        descriptionEditors.set(id, entry);
        ClassicEditor.create(textarea, {
            toolbar: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'blockQuote', '|', 'undo', 'redo'],
            link: {defaultProtocol:'https://', addTargetToExternalLinks:true},
        }).then(editor => {
            if (descriptionEditors.get(id) !== entry || !textarea.isConnected) {
                editor.destroy();
                return;
            }
            entry.editor = editor;
            editor.setData(textarea.value);
            editor.model.document.on('change:data', () => {
                textarea.value = editor.getData();
                textarea.dispatchEvent(new Event('input', {bubbles:true}));
            });
            textarea.value = editor.getData();
        }).catch(error => {
            descriptionEditors.delete(id);
            console.error('Price Matrix Description CKEditor error:', error);
        });
    }
    function upgrade(data) {
        data.tax_display ??= 'product';
        if (!Array.isArray(data.option_groups)) {
            data.option_groups = [
                {id:'delivery', label:data.delivery_label, options:data.deliveries, default_option:data.default_delivery},
                {id:'print', label:data.print_label, options:data.prints, default_option:data.default_print},
            ];
            data.variants = data.variants.map(v=>({selections:{delivery:v.delivery_id,print:v.print_id},rows:v.rows}));
        }
        data.option_groups.forEach(group=>{
            group.display_type ??= 'horizontal';
            if (!group.options.some(o=>o.id===group.default_option)) group.default_option=group.options[0].id;
        });
        for (const key of ['deliveries','prints','delivery_label','print_label','default_delivery','default_print']) delete data[key];
        prepareDescription(data);
        return data;
    }
    const matches = (state, variant) => state.data.option_groups.every(g=>variant.selections[g.id]===state.selected[g.id]);
    function activeVariant(state) {
        let variant=state.data.variants.find(v=>matches(state,v));
        if(!variant){
            state.data.variants=state.data.variants.filter(hasContent);
            variant={selections:{...state.selected},rows:[],price_rules:{}};
            state.data.variants.push(variant);
        }
        return variant;
    }
    function pull(root) {
        const state=states.get(root.dataset.blockId),data=state.data;
        root.querySelectorAll('[data-pm-meta]').forEach(el=>data[el.dataset.pmMeta]=el.value);
        root.querySelectorAll('[data-pm-dimension]').forEach(element=>{
            const group=data.option_groups.find(g=>g.id===element.dataset.pmDimension);
            group.label=element.querySelector('[data-pm-group-label]').value;
            group.display_type=element.querySelector('[data-pm-group-display-type]').value;
            group.options=[...element.querySelectorAll('.pm-option')].map(row=>({id:row.dataset.optionId,label:row.querySelector('[data-pm-label]').value}));
            group.default_option=element.querySelector('input[type=radio]:checked')?.value||group.options[0].id;
        });
        const widthInputs = [...root.querySelectorAll('[data-pm-column-width]')];
        const widthByColumn = new Map(widthInputs.map(input => [input.dataset.pmColumnWidth, input.value || null]));
        data.quantity_width_percent = widthInputs[0].value || null;
        data.sizes=[...root.querySelectorAll('[data-pm-group="sizes"] .pm-option')].map(row=>({
            id:row.dataset.optionId,
            label:row.querySelector('[data-pm-label]').value,
            width_percent:widthByColumn.get(row.dataset.optionId) ?? null,
        }));
        const variant = activeVariant(state);
        variant.rows=[...root.querySelectorAll('[data-pm-row]')].map(tr=>({
            quantity:tr.querySelector('[data-pm-quantity]').value,
            prices:Object.fromEntries([...tr.querySelectorAll('[data-pm-price]')].map(input=>{
                const value=input.readOnly ? input.dataset.pmManual : input.value;
                return [input.dataset.pmPrice,value===''?null:value];
            })),
            prices_with_tax:Object.fromEntries([...tr.querySelectorAll('[data-pm-price]')].map(input => [
                input.dataset.pmPrice,
                input.parentElement.querySelector('[data-pm-with-tax]')?.value ?? input.dataset.pmSavedWithTax,
            ]).filter(([, value]) => value !== '')),
        }));
        if(state.canLink){
            variant.price_rules=Object.fromEntries([...root.querySelectorAll('[data-pm-price-rule]')]
                .filter(select=>select.value).map(select=>[select.dataset.pmPriceRule,Number(select.value)]));
        }
        return data;
    }
    const selectOptions=(items,selected)=>items.map(item=>`<option value="${esc(item.id)}" ${item.id===selected?'selected':''}>${esc(item.label)}</option>`).join('');
    function optionRows(id, group, sizes=false) {
        const items=sizes?group:group.options;
        return items.map((item,index)=>`<div class="pm-option" data-option-id="${esc(item.id)}">
            ${sizes?'':`<input type="radio" aria-label="Default ${esc(item.label)}" name="pm-${esc(id)}-${esc(group.id)}" value="${esc(item.id)}" ${group.default_option===item.id?'checked':''}>`}
            <input class="form-control form-control-sm" data-pm-label value="${esc(item.label)}" maxlength="255" aria-label="Option label ${index+1}">
            <button type="button" class="btn btn-sm btn-light" data-pm-action="up-option" title="Move up" ${index===0?'disabled':''}>↑</button>
            <button type="button" class="btn btn-sm btn-light" data-pm-action="down-option" title="Move down" ${index===items.length-1?'disabled':''}>↓</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-pm-action="remove-option" title="Remove option" ${items.length===1?'disabled':''}>×</button>
        </div>`).join('')+`<button type="button" class="btn btn-sm btn-outline-secondary" data-pm-action="add-option" ${items.length>=20?'disabled':''}>+ Add option</button>`;
    }
    function previewTable(state, variant) {
        const {data} = state;
        const widths = [data.quantity_width_percent, ...data.sizes.map(size => size.width_percent)];
        const specified = widths.filter(width => width != null && width !== '').map(Number);
        const total = specified.reduce((sum, width) => sum + Math.round(width * 100), 0);
        const hasAuto = specified.length < widths.length;
        const invalid = specified.some(width => !Number.isFinite(width) || width < 0.01 || width > 100)
            || (hasAuto ? total >= 10000 : total !== 10000);
        const widthMessage = invalid
            ? 'Column widths must add up to 100%. Leave a column blank to share the remaining width.'
            : '';

        const format = (row, id) => {
            const ruleId = variant.price_rules?.[id];
            if (ruleId) {
                const {value, secondary} = linkedPrice(state, ruleId, row.quantity);
                return value === '' ? '—' : (secondary ? value + '\n' + secondary : value);
            }
            const manual = row.prices[id] ?? '';
            const withTax = row.prices_with_tax?.[id];
            if (showsBoth(state) && withTax != null && withTax !== '') {
                const primary = withTaxText(state, withTax);
                return manual === '' ? primary : primary + '\n' + withoutTaxText(state, manual);
            }
            return manual === '' ? '—' : manual;
        };

        return `<p class="small text-danger mb-2" role="status" ${invalid ? '' : 'hidden'}>${widthMessage}</p>
            <div class="price-matrix-scroll"><table>
                <colgroup>${widths.map(width => !invalid && Number(width) > 0 ? `<col style="width:${Number(width)}%">` : '<col>').join('')}</colgroup>
                <thead><tr><th scope="col">${esc(data.quantity_label)}</th>${data.sizes.map(size => `<th scope="col">${esc(size.label)}</th>`).join('')}</tr></thead>
                <tbody>${variant.rows.filter(row => Number(row.quantity) >= 1).map(row => `<tr>
                    <th scope="row">${esc(row.quantity)}</th>${data.sizes.map(size => `<td>${esc(format(row, size.id))}</td>`).join('')}
                </tr>`).join('')}</tbody>
            </table></div>`;
    }
    function widthInput(label, key, value) {
        return `<label class="pm-width-field"><span>${esc(label)} (%)</span>
            <input type="number" min="0.01" max="100" step="0.01" placeholder="Auto"
                class="form-control form-control-sm" data-pm-column-width="${esc(key)}" value="${esc(value)}">
        </label>`;
    }
    function contents(id) {
        const state=states.get(id),data=state.data,current=activeVariant(state);
        return `<div class="pm-editor-error" role="alert" hidden></div>
            <div class="pm-editor-toolbar"><strong>Price Matrix</strong><button type="button" class="btn btn-sm btn-outline-primary" data-pm-action="preset">Load Acrylic prices</button>
            <small>Reference: <a href="https://hotmobily.jp/products/acrylic/" target="_blank" rel="noopener">Acrylic</a> · captured 2026-10-15. Review prices before publishing.</small></div>
            <div class="row">${Object.entries(meta).map(([key,label])=>`<div class="col-md-6 form-group"><label>${label}</label><input class="form-control" data-pm-meta="${key}" maxlength="2000" value="${esc(data[key])}"></div>`).join('')}</div>
            <label class="form-group d-block">Price display format
                <select class="form-control" data-pm-meta="tax_display">${selectOptions(taxOptions,data.tax_display)}</select>
                <small class="text-muted">For two-line manual prices, enter both amounts. Cells with only one amount keep their single-line display.</small>
            </label>
            <div class="form-group pm-description-field"><label for="pm-description-${esc(id)}">Description</label><textarea id="pm-description-${esc(id)}" class="form-control" data-pm-meta="description" rows="6" maxlength="50000">${esc(data.description)}</textarea></div>
            <div class="pm-editor-toolbar"><h5>Option groups</h5><button type="button" class="btn btn-sm btn-outline-primary" data-pm-action="add-group" ${data.option_groups.length>=12?'disabled':''}>+ Add option group</button></div>
            <small class="d-block text-muted">Create groups such as Delivery, Print, or Material. Radio buttons select the storefront defaults. Up to 12 groups and 20 options per group.</small>
            <div class="pm-dimensions">${data.option_groups.map((group,index)=>`<div class="pm-dimension" data-pm-dimension="${esc(group.id)}">
                <label>Group label<input class="form-control" data-pm-group-label value="${esc(group.label)}" maxlength="255"></label>
                <label>Option layout<select class="form-control" data-pm-group-display-type>
                    <option value="horizontal" ${group.display_type === 'horizontal' ? 'selected' : ''}>Horizontal</option>
                    <option value="vertical" ${group.display_type === 'vertical' ? 'selected' : ''}>Vertical list</option>
                </select></label>
                <div class="pm-editor-toolbar"><button type="button" class="btn btn-sm btn-light" data-pm-action="up-group" ${index===0?'disabled':''}>Move up</button><button type="button" class="btn btn-sm btn-light" data-pm-action="down-group" ${index===data.option_groups.length-1?'disabled':''}>Move down</button><button type="button" class="btn btn-sm btn-outline-danger" data-pm-action="remove-group">Remove group</button></div>
                ${optionRows(id,group)}
            </div>`).join('')}</div>
            <div data-pm-group="sizes"><h5>Size columns</h5>${optionRows(id,data.sizes,true)}</div>
            <hr><h5>Edit prices for this combination</h5>
            <div class="pm-editor-toolbar">${data.option_groups.map(group=>`<label class="pm-combination-select">${esc(group.label)}<select class="form-control" data-pm-select="${esc(group.id)}" aria-label="Edit ${esc(group.label)}">${selectOptions(group.options,state.selected[group.id])}</select></label>`).join('')}
                ${data.option_groups.length?'':'<span>No option groups. Edit the base price table below.</span>'}
                <label class="pm-combination-select">Copy prices from<select class="form-control" data-pm-copy aria-label="Copy prices from"><option value="">Copy from another combination…</option>${data.variants.map((v,i)=>v===current||!v.rows.length?'':`<option value="${i}">${esc(data.option_groups.map(g=>g.options.find(o=>o.id===v.selections[g.id])?.label).join(' / '))}</option>`).join('')}</select></label><button type="button" class="btn btn-sm btn-outline-secondary" data-pm-action="copy">Copy</button>
            </div>
            <div class="pm-preview">
                <div class="pm-editor-toolbar"><h5 class="m-0">Table preview</h5><button type="button" class="btn btn-sm btn-outline-secondary" data-pm-action="equal-widths">Equal widths</button></div>
                <small class="d-block text-muted mb-2">Set the storefront column widths as percentages. Auto columns share the remaining space.</small>
                <div class="pm-column-widths">
                    ${widthInput((data.quantity_label ?? '').trim() || 'Quantity', '', data.quantity_width_percent)}
                    ${data.sizes.map(size => widthInput(size.label, size.id, size.width_percent)).join('')}
                </div>
                <div class="price-matrix" data-pm-table-preview>${previewTable(state, current)}</div>
            </div>
            <small class="form-text text-muted mb-2">Edit column headings directly in the header row.</small>
            <div class="table-responsive"><table class="table table-bordered mb-2"><thead><tr>
                <th><input class="form-control form-control-sm" data-pm-meta="quantity_label" value="${esc(data.quantity_label)}" maxlength="255" aria-label="Quantity column heading"></th>
                ${data.sizes.map(s=>`<th data-pm-size-header="${esc(s.id)}"><input class="form-control form-control-sm" data-pm-size-label="${esc(s.id)}" value="${esc(s.label)}" maxlength="255" aria-label="Size column heading ${esc(s.label)}">${renderPriceSource(state,current,s)}</th>`).join('')}
                <th><input class="form-control form-control-sm" data-pm-meta="actions_label" value="${esc(data.actions_label)}" maxlength="255" aria-label="Actions column heading"></th>
            </tr></thead><tbody>${current.rows.map((row,i)=>`<tr data-pm-row="${i}"><td><input type="number" min="1" max="1000000" step="1" class="form-control form-control-sm" aria-label="Quantity ${i+1}" data-pm-quantity value="${esc(row.quantity)}"></td>
                ${data.sizes.map(s=>renderPriceInput(state,current,row,s,i)).join('')}
                <td class="text-nowrap"><button type="button" class="btn btn-sm btn-light" data-pm-action="up-row" ${i===0?'disabled':''} title="Move row up">↑</button><button type="button" class="btn btn-sm btn-light" data-pm-action="down-row" ${i===current.rows.length-1?'disabled':''} title="Move row down">↓</button><button type="button" class="btn btn-sm btn-outline-danger" data-pm-action="remove-row" title="Remove row">×</button></td></tr>`).join('')}</tbody></table></div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-pm-action="add-row">+ Add quantity row</button>
            ${state.canLink ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-pm-action="import-quantities"
                ${Object.values(current.price_rules || {}).some(id=>state.rules.has(String(id))) ? '' : 'disabled'}>Import quantities from rules</button>` : ''}
            <small class="form-text text-muted">Enter unit prices. Press Enter to move down in the same column. At the last row, Enter adds a new row. Blank cells display —; 0 is a valid price. Each combination can have different quantities. Up to 500 priced combinations.</small>`;
    }
    function refresh(root) {
        const id=root.dataset.blockId,field=root.querySelector('.pm-description-field'),entry=descriptionEditors.get(id),description=states.get(id).data.description;
        field?.remove();root.innerHTML=contents(id);
        if(field){root.querySelector('.pm-description-field').replaceWith(field);if(entry?.editor){if(entry.editor.getData()!==description)entry.editor.setData(description);}else field.querySelector('textarea').value=description;}
        initDescription(root);
    }
    function resetSelection(state) {state.selected=Object.fromEntries(state.data.option_groups.map(g=>[g.id,g.default_option]));}
    function insertRow(state, index) {
        const rows=activeVariant(state).rows;
        if(rows.length>=100)throw Error('Maximum 100 rows per combination.');
        if(!hasContent(activeVariant(state))&&state.data.variants.filter(hasContent).length>=500)throw Error('Maximum 500 priced combinations.');
        rows.splice(index,0,{quantity:'',prices:{}});
    }
    function importQuantities(state, variant) {
        const quantities=new Set();
        Object.values(variant.price_rules || {}).forEach(id=>{
            const rule=state.rules.get(String(id));
            Object.entries(rule?.tiers || {}).forEach(([key, tier]) => {
                const quantity = Number(key);
                if (tier.max_quantity == null && quantity >= 1 && quantity <= 1000000) quantities.add(quantity);
            });
        });
        variant.rows.forEach(row=>quantities.delete(Number(row.quantity)));
        if(variant.rows.length+quantities.size>100)throw Error('Import would exceed 100 rows per combination.');
        [...quantities].sort((a,b)=>a-b).forEach(quantity=>variant.rows.push({quantity,prices:{}}));
    }
    function bind() {
        document.querySelectorAll('[data-pm-editor]').forEach(root=>{
            initDescription(root);if(root.dataset.pmBound)return;root.dataset.pmBound='1';
            root.addEventListener('keydown',event=>{
                if(event.key!=='Enter'||event.isComposing||event.ctrlKey||event.altKey||event.metaKey||event.shiftKey)return;
                const cellInputs = '[data-pm-quantity], [data-pm-price], [data-pm-with-tax]';
                if(!event.target.matches(cellInputs))return;
                event.preventDefault();
                if(event.repeat)return;
                const state=states.get(root.dataset.blockId);
                const currentRow=event.target.closest('[data-pm-row]');
                const index=Number(currentRow.dataset.pmRow)+1;
                const column=[...currentRow.querySelectorAll(cellInputs)].indexOf(event.target);
                const nextRow=currentRow.nextElementSibling;
                if(nextRow){
                    nextRow.querySelectorAll(cellInputs)[column].focus();
                    return;
                }
                try {
                    pull(root);insertRow(state,index);refresh(root);
                    root.querySelectorAll('[data-pm-row]')[index].querySelectorAll(cellInputs)[column].focus();
                    root.dispatchEvent(new Event('change',{bubbles:true}));
                }catch(error){const box=root.querySelector('.pm-editor-error');box.hidden=false;box.textContent=error.message;}
            });
            root.addEventListener('input',event=>{
                if(event.target.matches('[data-pm-quantity]')){
                    const state=states.get(root.dataset.blockId),variant=activeVariant(state);
                    event.target.closest('[data-pm-row]').querySelectorAll('[data-pm-price][readonly]').forEach(input=>{
                        const price=linkedPrice(state,variant.price_rules[input.dataset.pmPrice],event.target.value);
                        input.value=price.value;
                        const secondary = input.parentElement.querySelector('[data-pm-secondary-price]');
                        if (secondary) secondary.textContent = price.secondary ?? '';
                        input.parentElement.querySelector('[data-pm-rule-warning]').textContent=price.warning;
                    });
                }else if(event.target.matches('[data-pm-size-label]')){
                    root.querySelectorAll('[data-pm-group="sizes"] [data-option-id]').forEach(row=>{if(row.dataset.optionId===event.target.dataset.pmSizeLabel)row.querySelector('[data-pm-label]').value=event.target.value;});
                }else if(event.target.matches('[data-pm-group="sizes"] [data-pm-label]')){
                    const id=event.target.closest('[data-option-id]').dataset.optionId;
                    root.querySelectorAll('[data-pm-size-label]').forEach(input=>{if(input.dataset.pmSizeLabel===id)input.value=event.target.value;});
                }
                if(event.target.matches('[data-pm-column-width], [data-pm-quantity], [data-pm-price], [data-pm-with-tax]')){
                    const state = states.get(root.dataset.blockId);
                    pull(root);
                    root.querySelector('[data-pm-table-preview]').innerHTML = previewTable(state, activeVariant(state));
                }
            });
            root.addEventListener('change',event=>{
                const state=states.get(root.dataset.blockId);pull(root);
                if(event.target.matches('[data-pm-select]')){state.selected[event.target.dataset.pmSelect]=event.target.value;refresh(root);}
                else if(event.target.matches('[data-pm-label], [data-pm-size-label], [data-pm-group-label], [data-pm-price-rule], [data-pm-meta="quantity_label"], [data-pm-meta="tax_display"]'))refresh(root);
            });
            root.addEventListener('click',async event=>{
                const button=event.target.closest('[data-pm-action]');if(!button||button.disabled)return;
                const state=states.get(root.dataset.blockId),data=pull(root),action=button.dataset.pmAction;
                const dimension=button.closest('[data-pm-dimension]'),group=dimension?data.option_groups.find(g=>g.id===dimension.dataset.pmDimension):null;
                const items=group?group.options:data.sizes;
                const option=button.closest('[data-option-id]')?.dataset.optionId,index=items.findIndex(x=>x.id===option),groupIndex=data.option_groups.indexOf(group);
                const rowIndex=Number(button.closest('[data-pm-row]')?.dataset.pmRow),rows=activeVariant(state).rows;
                try {
                    if(action==='preset'){
                        if(data.variants.some(hasContent)&&!confirm('Replace this Price Matrix with the Acrylic reference prices?'))return;
                        button.disabled=true;const response=await fetch('/admin/data/acrylic-price-matrix.json',{headers:{Accept:'application/json'}});
                        if(!response.ok)throw Error('Failed to load Acrylic prices.');state.data=upgrade(await response.json());resetSelection(state);
                    }else if(action==='equal-widths'){
                        data.quantity_width_percent = null;
                        data.sizes.forEach(size=>{ size.width_percent = null; });
                    }else if(action==='add-group'){
                        if(data.option_groups.length>=12)throw Error('Maximum 12 option groups.');
                        const id=uid(),optionId=uid();data.option_groups.push({id,label:'New group',display_type:'horizontal',options:[{id:optionId,label:'New option'}],default_option:optionId});
                        data.variants.forEach(v=>v.selections[id]=optionId);state.selected[id]=optionId;
                    }else if(action==='remove-group'){
                        const keep=state.selected[group.id],label=group.options.find(o=>o.id===keep)?.label;
                        if(!confirm(`Remove this group? Keep prices for "${label}" and discard prices for the other options in this group.`))return;
                        data.variants=data.variants.filter(v=>v.selections[group.id]===keep);data.variants.forEach(v=>delete v.selections[group.id]);
                        data.option_groups.splice(groupIndex,1);delete state.selected[group.id];
                    }else if(action==='up-group'||action==='down-group'){
                        const target=groupIndex+(action==='up-group'?-1:1);[data.option_groups[groupIndex],data.option_groups[target]]=[data.option_groups[target],data.option_groups[groupIndex]];
                    }else if(action==='add-option'){
                        if(items.length>=20)throw Error('Maximum 20 options.');items.push({id:uid(),label:group?'New option':'New size'});
                    }else if(action==='remove-option'){
                        if(items.length<=1)return;if(!confirm('Remove this option and its associated prices?'))return;items.splice(index,1);
                        if(!group)data.variants.forEach(v=>{
                            if (v.price_rules) delete v.price_rules[option];
                            v.rows.forEach(row=>{
                                delete row.prices[option];
                                if (row.prices_with_tax) delete row.prices_with_tax[option];
                            });
                        });
                        else{data.variants=data.variants.filter(v=>v.selections[group.id]!==option);if(group.default_option===option)group.default_option=items[0].id;if(state.selected[group.id]===option)state.selected[group.id]=items[0].id;}
                    }else if(action==='up-option'||action==='down-option'){
                        const target=index+(action==='up-option'?-1:1);[items[index],items[target]]=[items[target],items[index]];
                    }else if(action==='add-row'){
                        insertRow(state,rows.length);
                    }else if(action==='import-quantities'){
                        importQuantities(state,activeVariant(state));
                    }else if(action==='remove-row')rows.splice(rowIndex,1);
                    else if(action==='up-row'||action==='down-row'){
                        const target=rowIndex+(action==='up-row'?-1:1);[rows[rowIndex],rows[target]]=[rows[target],rows[rowIndex]];
                    }else if(action==='copy'){
                        const source=root.querySelector('[data-pm-copy]').value;if(source==='')return;
                        if(rows.length&&!confirm('Replace prices in this combination?'))return;
                        if(!hasContent(activeVariant(state))&&data.variants.filter(hasContent).length>=500)throw Error('Maximum 500 priced combinations.');
                        activeVariant(state).rows=clone(data.variants[Number(source)].rows);
                    }
                    refresh(root);root.dispatchEvent(new Event('change',{bubbles:true}));
                }catch(error){const box=root.querySelector('.pm-editor-error');box.hidden=false;box.textContent=error.message;button.disabled=false;}
            });
        });
    }
    window.PriceMatrixEditor={
        render(id,content,defaults,pricing=null){
            descriptionEditors.get(id)?.editor?.destroy();descriptionEditors.delete(id);
            const state={
                data:upgrade({...clone(defaults),...clone(content)}),
                canLink:pricing!==null,
                productTaxDisplay:pricing?.taxDisplay ?? 'with_tax',
                resolveTier:pricing?.resolveTier ?? (() => null),
                rules:new Map((pricing?.rules ?? []).map(rule=>[String(rule.id),{...rule,id:String(rule.id)}])),
            };
            resetSelection(state);states.set(id,state);
            return `<div class="pm-editor" data-pm-editor data-block-id="${esc(id)}">${contents(id)}</div>`;
        },bind,
        collect(root){const data=clone(pull(root));data.variants=data.variants.filter(hasContent);return data;},
    };
})();
