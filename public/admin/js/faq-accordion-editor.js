(() => {
    const active = new Map();
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    let nextAnswerId = 1;

    function itemHtml(item) {
        const answerId = `faq-answer-${nextAnswerId++}`;
        return `<div class="border rounded p-3 mb-2" data-faq-item>
            <div class="d-flex align-items-center mb-2" style="gap: .4rem">
                <span data-faq-handle class="btn btn-sm btn-outline-secondary" aria-hidden="true" style="cursor: grab">☰</span>
                <strong data-faq-number></strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="up" aria-label="Move question up">↑</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-faq-action="down" aria-label="Move question down">↓</button>
                <button type="button" class="btn btn-sm btn-outline-danger ml-auto" data-faq-action="remove">Remove</button>
            </div>
            <label class="d-block form-group">Question
                <input class="form-control" data-faq-field="question" maxlength="1000" value="${escape(item.question)}">
            </label>
            <label class="d-block form-group">Short answer
                <input class="form-control" data-faq-field="short_answer" maxlength="2000" value="${escape(item.short_answer)}">
            </label>
            <div class="form-group mb-0">
                <label for="${answerId}">Full answer</label>
                <textarea id="${answerId}" class="form-control" data-faq-field="answer_html" rows="4" maxlength="20000">${escape(item.answer_html)}</textarea>
            </div>
        </div>`;
    }

    function render(blockId, content, maxItems) {
        return `<div data-faq-accordion-editor data-block-id="${escape(blockId)}" data-max-items="${maxItems}">
            <div data-faq-list>${(content.items ?? []).map(itemHtml).join('')}</div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-faq-action="add">+ Add FAQ</button>
        </div>`;
    }

    function bind() {
        for (const [root, state] of active) {
            if (root.isConnected) continue;
            state.sortable?.destroy();
            state.editors.forEach(editor => editor.destroy());
            active.delete(root);
        }

        document.querySelectorAll('[data-faq-accordion-editor]').forEach(root => {
            if (active.has(root)) return;
            const list = root.querySelector('[data-faq-list]');
            const add = root.querySelector('[data-faq-action="add"]');
            const state = { editors: new Map() };
            active.set(root, state);
            const changed = () => root.dispatchEvent(new Event('change', { bubbles: true }));

            function updateControls() {
                const rows = Array.from(list.children);
                add.disabled = rows.length >= Number(root.dataset.maxItems);
                rows.forEach((row, index) => {
                    row.querySelector('[data-faq-number]').textContent = `FAQ ${index + 1}`;
                    row.querySelector('[data-faq-action="up"]').disabled = index === 0;
                    row.querySelector('[data-faq-action="down"]').disabled = index === rows.length - 1;
                });
            }

            function mountAnswer(row) {
                if (!window.ClassicEditor) return;
                const field = row.querySelector('textarea');
                window.ClassicEditor.create(field, {
                    toolbar: ['bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
                    link: { defaultProtocol: 'https://' },
                }).then(editor => {
                    if (!field.isConnected) {
                        editor.destroy();
                        return;
                    }
                    state.editors.set(field, editor);
                    editor.model.document.on('change:data', () => {
                        field.value = editor.getData();
                        changed();
                    });
                }).catch(() => {
                    if (field.isConnected) field.hidden = false;
                });
            }

            if (window.Sortable) {
                state.sortable = new window.Sortable(list, {
                    handle: '[data-faq-handle]',
                    animation: 150,
                    onEnd() { updateControls(); changed(); },
                });
            }

            Array.from(list.children).forEach(mountAnswer);
            updateControls();
            root.addEventListener('click', event => {
                const button = event.target.closest('[data-faq-action]');
                if (!button || button.disabled) return;
                const row = button.closest('[data-faq-item]');
                switch (button.dataset.faqAction) {
                    case 'add':
                        list.insertAdjacentHTML('beforeend', itemHtml({}));
                        mountAnswer(list.lastElementChild);
                        list.lastElementChild.querySelector('input').focus();
                        break;
                    case 'remove': {
                        const field = row.querySelector('textarea');
                        state.editors.get(field)?.destroy();
                        state.editors.delete(field);
                        const next = row.nextElementSibling || row.previousElementSibling;
                        row.remove();
                        (next?.querySelector('input') || add).focus();
                        break;
                    }
                    case 'up':
                        list.insertBefore(row, row.previousElementSibling);
                        break;
                    case 'down':
                        list.insertBefore(row.nextElementSibling, row);
                        break;
                }
                updateControls();
                changed();
            });
        });
    }

    function collect(root) {
        return {
            items: Array.from(root.querySelectorAll('[data-faq-item]'), item =>
                Object.fromEntries(Array.from(item.querySelectorAll('[data-faq-field]'), field =>
                    [field.dataset.faqField, field.value]))),
        };
    }

    window.FaqAccordionEditor = { render, bind, collect };
})();
