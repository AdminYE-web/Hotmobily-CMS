@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Option Group' : 'Add Option Group')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">{{ $isEditing ? 'Edit Option Group' : 'Add Option Group' }}</h1>
                <p class="text-muted mb-0">Standalone shared configuration; product assignment will be added later.</p>
            </div>

            <a href="{{ route('admin.option-groups.index') }}" class="btn btn-outline-secondary">&larr; Back</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ $isEditing ? route('admin.option-groups.update', $optionGroup) : route('admin.option-groups.store') }}">
                    @csrf
                    @if ($isEditing)
                        @method('PUT')
                    @endif

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="group_code">Group Code <span class="text-danger">*</span></label>
                            <input id="group_code" name="group_code" type="text" value="{{ old('group_code', $optionGroup->group_code) }}" class="form-control @error('group_code') is-invalid @enderror" maxlength="100" pattern="[A-Za-z0-9_\-]+" autocapitalize="none" spellcheck="false" required>
                            <small class="form-text text-muted">Spaces become underscores and letters become lowercase. The code must be unique and can contain letters, numbers, underscores, and hyphens.</small>
                            @error('group_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group col-md-6">
                            <label for="group_name">Group Name <span class="text-danger">*</span></label>
                            <input id="group_name" name="group_name" type="text" value="{{ old('group_name', $optionGroup->group_name) }}" class="form-control @error('group_name') is-invalid @enderror" maxlength="255" required>
                            @error('group_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="display_type">Display Type <span class="text-danger">*</span></label>
                        <select id="display_type" name="display_type" class="form-control @error('display_type') is-invalid @enderror">
                            <option value="button" @selected(old('display_type', $optionGroup->display_type) === 'button')>Button</option>
                            <option value="button_group" @selected(old('display_type', $optionGroup->display_type) === 'button_group')>Button group</option>
                            <option value="image_card" @selected(old('display_type', $optionGroup->display_type) === 'image_card')>Image card</option>
                            <option value="image_grid" @selected(old('display_type', $optionGroup->display_type) === 'image_grid')>Image grid</option>
                            <option value="color_card_grid" @selected(old('display_type', $optionGroup->display_type) === 'color_card_grid')>Color Card Grid</option>
                            <option value="paper_preview" @selected(old('display_type', $optionGroup->display_type) === 'paper_preview')>Paper preview</option>
                            <option value="previous_order" @selected(old('display_type', $optionGroup->display_type) === 'previous_order')>Previous order (いいえ / はい)</option>
                            <option value="radio_list" @selected(old('display_type', $optionGroup->display_type) === 'radio_list')>Radio list</option>
                            <option value="switch" @selected(old('display_type', $optionGroup->display_type) === 'switch')>Switch</option>
                            <option value="quantity_input" @selected(old('display_type', $optionGroup->display_type) === 'quantity_input')>Quantity input</option>
                            <option value="option_quantity" @selected(old('display_type', $optionGroup->display_type) === 'option_quantity')>Option Quantity</option>
                        </select>
                        <small class="form-text text-muted">Quantity input sets the order quantity. Option Quantity sets the number of attachments or other options per product. Link it to an assigned option group in Steps &amp; Options.</small>
                        @error('display_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group" id="color-card-settings" @if(old('display_type', $optionGroup->display_type) !== 'color_card_grid') hidden @endif>
                        <label for="color_card_columns">Cards per row</label>
                        <input id="color_card_columns" type="number" min="1" max="8" step="1" name="color_card_columns" class="form-control @error('color_card_columns') is-invalid @enderror" value="{{ old('color_card_columns', $optionGroup->color_card_columns ?? 5) }}">
                        <small class="form-text text-muted">Set 1 to 8 cards per row. Mobile displays up to 3 per row. Each card uses its first image, or its Color Code when no image is set.</small>
                        @error('color_card_columns')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @php($isImageGrid = old('display_type', $optionGroup->display_type) === 'image_grid')
                    <fieldset id="image-grid-settings" class="form-group" @if(!$isImageGrid) hidden disabled @endif>
                        <label for="image_grid_layout">Image grid layout</label>
                        <select id="image_grid_layout" name="image_grid_layout" class="form-control @error('image_grid_layout') is-invalid @enderror">
                            <option value="compact" @selected(old('image_grid_layout', $optionGroup->image_grid_layout ?? 'compact') === 'compact')>Compact</option>
                            <option value="large" @selected(old('image_grid_layout', $optionGroup->image_grid_layout) === 'large')>Large cards (2 per row)</option>
                        </select>
                        <small class="form-text text-muted mb-2">Large cards show the option name above the image and the price below.</small>
                        @error('image_grid_layout')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <input type="hidden" name="image_grid_show_name" value="0">
                        <div class="custom-control custom-checkbox">
                            <input id="image_grid_show_name" name="image_grid_show_name" type="checkbox" value="1" class="custom-control-input" @checked(old('image_grid_show_name', $optionGroup->image_grid_show_name))>
                            <label class="custom-control-label" for="image_grid_show_name">Show name above image in Compact layout</label>
                        </div>
                        @error('image_grid_show_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </fieldset>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="5" class="form-control @error('description') is-invalid @enderror" maxlength="50000">{{ old('description', $optionGroup->description) }}</textarea>
                        <small class="form-text text-muted">Displayed above this Option Group's choices on the product page.</small>
                        <small class="form-text text-muted">Use the Help Text button to link selected text to the help set in each product's Steps &amp; Options.</small>
                        @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <p class="small text-muted">Set Help Text and Remark Text in each product's Steps &amp; Options, under its Option Group preset settings.</p>

                    <div class="form-row mb-4">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <div class="custom-control custom-checkbox">
                                <input id="is_main_price_group" name="is_main_price_group" type="checkbox" value="1" class="custom-control-input" @checked(old('is_main_price_group', $optionGroup->is_main_price_group))>
                                <label class="custom-control-label" for="is_main_price_group">Main Price Group</label>
                            </div>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <div class="custom-control custom-checkbox">
                                <input id="is_required" name="is_required" type="checkbox" value="1" class="custom-control-input" @checked(old('is_required', $optionGroup->is_required))>
                                <label class="custom-control-label" for="is_required">Required</label>
                            </div>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <div class="custom-control custom-checkbox">
                                <input id="show_in_order_summary" name="show_in_order_summary" type="checkbox" value="1" class="custom-control-input" @checked(old('show_in_order_summary', $optionGroup->show_in_order_summary))>
                                <label class="custom-control-label" for="show_in_order_summary">Show in order summary</label>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="custom-control custom-checkbox">
                                <input id="is_active" name="is_active" type="checkbox" value="1" class="custom-control-input" @checked(old('is_active', $optionGroup->is_active))>
                                <label class="custom-control-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">{{ $isEditing ? 'Update Option Group' : 'Add Option Group' }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .ck-editor__editable_inline { min-height: 280px; }
        .ck-content .image-style-align-left { float: left; margin-right: 1.5em; }
        .ck-content .image-style-align-right { float: right; margin-left: 1.5em; }
        .ck-content figure.horizontal-line { clear: both; width: 100%; box-sizing: border-box; margin: 1em 0; }
        .ck-content hr { clear: both; width: 100%; box-sizing: border-box; margin: 1em 0; }
        .ck-content figure.horizontal-line hr,
        .ck-content hr { margin-left: 0; border: 0; border-top: 1px solid #d0d0d0; }
        .option-group-help-preview img { max-width: 100%; height: auto; }
        .ck-content a[href="#option-group-help"] { color: #00f; text-decoration: none; }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/super-build/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const groupCode = document.getElementById('group_code');
            const normalizeGroupCode = event => {
                if (event.isComposing) return;
                const normalized = groupCode.value.replace(/[A-Z\s]/g, character => /\s/.test(character) ? '_' : character.toLowerCase());
                if (normalized === groupCode.value) return;

                const { selectionStart, selectionEnd, selectionDirection } = groupCode;
                groupCode.value = normalized;
                groupCode.setSelectionRange(selectionStart, selectionEnd, selectionDirection);
            };
            groupCode.addEventListener('input', normalizeGroupCode);
            groupCode.addEventListener('compositionend', normalizeGroupCode);

            const displayType = document.getElementById('display_type');
            const colorCardSettings = document.getElementById('color-card-settings');
            const imageGridSettings = document.getElementById('image-grid-settings');
            const syncDisplayTypeSettings = () => {
                colorCardSettings.hidden = displayType.value !== 'color_card_grid';
                colorCardSettings.querySelector('input').disabled = colorCardSettings.hidden;
                imageGridSettings.hidden = displayType.value !== 'image_grid';
                imageGridSettings.disabled = imageGridSettings.hidden;
            };
            displayType.addEventListener('change', syncDisplayTypeSettings);
            syncDisplayTypeSettings();

            const textareas = document.querySelectorAll('#description');
            const Editor = window.CKEDITOR && window.CKEDITOR.ClassicEditor;
            if (!textareas.length || !Editor) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            class OptionGroupUploadAdapter {
                constructor(loader) {
                    this.loader = loader;
                    this.controller = new AbortController();
                }

                upload() {
                    return this.loader.file.then(function (file) {
                        const formData = new FormData();
                        formData.append('upload', file);

                        return fetch(@json(url('api/v1/admin/option-groups/upload-image')), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: formData,
                        });
                    }).then(async function (response) {
                        const result = await response.json();
                        if (!response.ok) throw result;
                        return { default: result.url };
                    });
                }

                abort() {
                    this.controller.abort();
                }
            }

            textareas.forEach(function (textarea) {
            Editor.create(textarea, {
                licenseKey: 'GPL',
                toolbar: {
                    items: [
                        'heading', '|', 'bold', 'italic', 'link',
                        'bulletedList', 'numberedList', '|',
                        'uploadImage', 'blockQuote', 'insertTable', 'horizontalLine', '|',
                        'undo', 'redo',
                    ],
                    shouldNotGroupWhenFull: true,
                },
                image: {
                    toolbar: [
                        'imageTextAlternative', '|',
                        'imageStyle:wrapText', 'imageStyle:breakText',
                    ],
                },
                removePlugins: [
                    'AIAssistant',
                    'CKBox',
                    'CKFinder',
                    'EasyImage',
                    'ExportPdf',
                    'ExportWord',
                    'MultiLevelList',
                    'RealTimeCollaborativeComments',
                    'RealTimeCollaborativeTrackChanges',
                    'RealTimeCollaborativeRevisionHistory',
                    'PresenceList',
                    'Comments',
                    'TrackChanges',
                    'TrackChangesData',
                    'RevisionHistory',
                    'Pagination',
                    'WProofreader',
                    'MathType',
                    'SlashCommand',
                    'Template',
                    'DocumentOutline',
                    'FormatPainter',
                    'TableOfContents',
                    'PasteFromOfficeEnhanced',
                    'CaseChange',
                ],
            }).then(function (editor) {
                if (textarea.id === 'description') {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'ck ck-button ck-off ck-button_with-text';
                    button.setAttribute('aria-label', 'Help Text button');
                    button.title = 'Turn selected text into a Help Text button, or remove it';
                    button.innerHTML = '<span class="ck ck-button__label">Help Text button</span>';
                    const command = editor.commands.get('link');
                    const updateButton = function () {
                        const active = command.value === '#option-group-help';
                        button.disabled = !command.isEnabled || (editor.model.document.selection.isCollapsed && !active);
                        button.classList.toggle('ck-on', active);
                        button.classList.toggle('ck-off', !active);
                        button.setAttribute('aria-pressed', String(active));
                    };
                    button.addEventListener('mousedown', function (event) { event.preventDefault(); });
                    button.addEventListener('click', function () {
                        if (button.disabled) return;
                        editor.execute(command.value === '#option-group-help' ? 'unlink' : 'link', '#option-group-help');
                        editor.editing.view.focus();
                        updateButton();
                    });
                    editor.ui.view.toolbar.element.querySelector('.ck-toolbar__items').appendChild(button);
                    editor.model.document.selection.on('change:range', updateButton);
                    command.on('change:value', updateButton);
                    command.on('change:isEnabled', updateButton);
                    updateButton();
                }
                editor.model.document.on('change:data', function () {
                    textarea.value = editor.getData();
                });
                textarea.form.addEventListener('submit', function () {
                    editor.updateSourceElement();
                });
                editor.plugins.get('FileRepository').createUploadAdapter = function (loader) {
                    return new OptionGroupUploadAdapter(loader);
                };
            }).catch(function (error) {
                console.error('Option Group ' + textarea.id + ' CKEditor error:', error);
            });
            });
        });
    </script>
@endpush
