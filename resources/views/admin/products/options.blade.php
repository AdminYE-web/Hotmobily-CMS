@extends('admin.layouts.app')

@section('title', 'Manage Options')

@section('content')
    <div class="container-fluid product-options-manager">
        <div class="mb-4">
            <h1 class="h3 mb-1">Manage Options</h1>
            <p class="text-muted mb-0">{{ $product->name }} <span class="mx-1">/</span> {{ $product->slug }}</p>
        </div>

        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary mb-4">&larr; Back</a>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <div>Unable to save the Option Steps. Please try again.</div>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <details id="option-dependencies" class="manage-options-accordion mb-4">
            <summary>
                <span class="manage-options-accordion-title">Option Dependencies ({{ $dependencies->count() }})</span>
                <span class="manage-options-accordion-description">Configure what happens when a customer selects an option on this product.</span>
            </summary>
            <div class="manage-options-accordion-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <a href="{{ route('admin.option-dependencies.index') }}">View all rules</a>
                    @if($canCreateDependency)
                        <a href="{{ route('admin.option-dependencies.create', ['product' => $product->id]) }}" class="btn btn-outline-primary">+ Add Option Dependency</a>
                    @else
                        <small class="text-muted">Assign and save an option before adding a rule.</small>
                    @endif
                </div>
                @include('admin.option-dependencies.table', ['dependencyOffset' => 0, 'dependencyProduct' => $product])
            </div>
        </details>

        <form id="manage-product-options" method="POST" action="{{ route('admin.products.options.update', $product) }}">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-lg-9 mb-4">
                    <details class="manage-options-accordion option-steps-accordion mb-4">
                        <summary>
                            <span class="manage-options-accordion-title">Option Steps</span>
                            <span class="manage-options-accordion-description">Select a Step, then add its Option Groups from the right-hand list.</span>
                        </summary>
                        <div class="manage-options-accordion-body">
                            <div class="d-flex justify-content-end align-items-center mb-3">
                                <button id="add-step" type="button" class="btn btn-outline-primary">+ Add Step</button>
                            </div>
                            <div id="step-tabs" class="step-tabs mb-3"></div>
                            <div id="assigned-groups" class="assigned-groups"></div>
                        </div>
                    </details>

                    <details class="manage-options-accordion summary-builder mt-4">
                        <summary>
                            <span class="manage-options-accordion-title">Order Summary Settings</span>
                            <span class="manage-options-accordion-description">Detailed summary and Production charges are used when a page’s corresponding list is empty at save.</span>
                        </summary>
                        <div class="summary-builder-body">
                            <div class="summary-config-grid">
                                <details class="summary-config-panel manage-options-accordion">
                                    <summary>
                                        <span class="manage-options-accordion-title">Preview summary (top)</span>
                                        <span class="manage-options-accordion-description">The compact table above the Step navigation.</span>
                                    </summary>
                                    <div class="summary-config-panel-body">
                                        <div class="d-flex justify-content-end mb-2">
                                            <button id="generate-preview-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                            <button id="add-preview-custom-row" type="button" class="btn btn-sm btn-outline-secondary ml-2">+ Add Custom Row</button>
                                        </div>
                                        <div class="summary-choice-heading">
                                    <strong>Available option fields</strong>
                                    <span class="text-muted small">Choose fields for this section.</span>
                                        </div>
                                        <input type="hidden" name="preview_summary_field_keys_present" value="1">
                                        <div id="preview-summary-option-choices" class="summary-option-choices"></div>
                                        <div id="preview-summary-groups" class="summary-groups"></div>
                                    </div>
                                </details>
                                <details class="summary-config-panel manage-options-accordion">
                                    <summary>
                                        <span class="manage-options-accordion-title">Detailed summary (bottom)</span>
                                        <span class="manage-options-accordion-description">Choose the fields shown in the Product Specification table on the storefront.</span>
                                    </summary>
                                    <div class="summary-config-panel-body">
                                        <div class="d-flex justify-content-end mb-2">
                                            <button id="generate-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                        </div>
                                        <div class="summary-step-control">
                                    <label for="summary-step-key" class="mb-0">Display summary in</label>
                                    <select id="summary-step-key" name="summary_step_key" class="form-control form-control-sm"></select>
                                        </div>
                                        <div class="summary-choice-heading">
                                    <strong>Available specification fields</strong>
                                    <span class="text-muted small">Choose fields for the Product Specification table.</span>
                                        </div>
                                        <input type="hidden" name="summary_field_keys_present" value="1">
                                        <div id="summary-option-choices" class="summary-option-choices"></div>
                                        <div id="summary-groups" class="summary-groups"></div>
                                    </div>
                                </details>
                                <details class="summary-config-panel manage-options-accordion">
                                    <summary>
                                        <span class="manage-options-accordion-title">Production charges (price)</span>
                                        <span class="manage-options-accordion-description">Configure the displayed name. Prices are taken automatically from the related Product Option.</span>
                                    </summary>
                                    <div class="summary-config-panel-body">
                                        <div class="d-flex justify-content-end mb-2">
                                            <button id="generate-price-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                        </div>
                                        <div class="summary-choice-heading">
                                    <strong>Available price fields</strong>
                                    <span class="text-muted small">Choose fields for the Production Charges table.</span>
                                        </div>
                                        <input type="hidden" name="price_summary_field_keys_present" value="1">
                                        <div id="price-summary-option-choices" class="summary-option-choices"></div>
                                        <div id="price-summary-groups" class="summary-groups"></div>
                                    </div>
                                </details>
                                <details class="summary-config-panel manage-options-accordion">
                                    <summary>
                                        <span class="manage-options-accordion-title">PDF export - Product specification</span>
                                        <span class="manage-options-accordion-description">Leave this list empty to use Detailed summary (bottom).</span>
                                    </summary>
                                    <div class="summary-config-panel-body">
                                        <div class="d-flex flex-wrap justify-content-end gap-2 mb-2">
                                            <button id="generate-pdf-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                            <button id="add-pdf-custom-row" type="button" class="btn btn-sm btn-outline-secondary">+ Add Custom Row</button>
                                        </div>
                                        <div class="summary-choice-heading">
                                    <strong>Available PDF fields</strong>
                                    <span class="text-muted small">Choose fields for the Product Specification table in the PDF.</span>
                                        </div>
                                        <input type="hidden" name="pdf_summary_field_keys_present" value="1">
                                        <div id="pdf-summary-option-choices" class="summary-option-choices"></div>
                                        <div id="pdf-summary-groups" class="summary-groups"></div>
                                    </div>
                                </details>
                                <details class="summary-config-panel manage-options-accordion">
                                    <summary>
                                        <span class="manage-options-accordion-title">PDF export - Production charges</span>
                                        <span class="manage-options-accordion-description">Choose which option charges appear in the PDF price table and in what order.</span>
                                    </summary>
                                    <div class="summary-config-panel-body">
                                        <label for="pdf-price-summary-mode">Price fields</label>
                                        <select id="pdf-price-summary-mode" name="pdf_price_summary_mode" class="form-control form-control-sm mb-2" style="max-width:360px">
                                            <option value="order_summary" @selected(empty($product->pdf_price_summary_fields))>Use Production charges (price)</option>
                                            <option value="custom" @selected(!empty($product->pdf_price_summary_fields))>Choose price fields separately</option>
                                        </select>
                                        <p class="text-muted small mb-2">The base product price and totals are included automatically. Leave a display name blank to use the group name or the selected option name for attachments and backing cards.</p>
                                        <div id="pdf-price-summary-editor" @if (empty($product->pdf_price_summary_fields)) hidden @endif>
                                            <div class="d-flex justify-content-end mb-2">
                                                <button id="generate-pdf-price-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                            </div>
                                            <div class="summary-choice-heading"><strong>Available price fields</strong></div>
                                            <div id="pdf-price-summary-option-choices" class="summary-option-choices"></div>
                                            <div id="pdf-price-summary-groups" class="summary-groups"></div>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </details>

                    <details class="summary-config-panel manage-options-accordion confirm-page-settings mt-4">
                        <summary>
                            <span class="manage-options-accordion-title">Confirm page</span>
                            <span class="manage-options-accordion-description">Configure the Product specification shown on the final Confirm page.</span>
                        </summary>
                        <div class="summary-config-panel-body">
                            <div class="d-flex flex-wrap justify-content-end gap-2 mb-2">
                                <button id="generate-confirm-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                <button id="add-confirm-custom-row" type="button" class="btn btn-sm btn-outline-secondary">+ Add Custom Row</button>
                            </div>
                            <div class="summary-choice-heading">
                                <strong>Product specification</strong>
                                <span class="text-muted small">Choose fields, display names, order, and custom rows for the Confirm page.</span>
                            </div>
                            <input type="hidden" name="confirm_summary_field_keys_present" value="1">
                            <div id="confirm-summary-option-choices" class="summary-option-choices"></div>
                            <div id="confirm-summary-groups" class="summary-groups"></div>

                            <details class="summary-config-panel manage-options-accordion mt-3">
                                <summary>
                                    <span class="manage-options-accordion-title">Production charges (price)</span>
                                    <span class="manage-options-accordion-description">Configure the price rows shown on the Confirm page independently from the storefront price summary.</span>
                                </summary>
                                <div class="summary-config-panel-body">
                                    <div class="d-flex justify-content-end mb-2">
                                        <button id="generate-confirm-price-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                    </div>
                                    <div class="summary-choice-heading">
                                        <strong>Available price fields</strong>
                                        <span class="text-muted small">Choose fields for the Production Charges table on the Confirm page.</span>
                                    </div>
                                    <input type="hidden" name="confirm_price_summary_field_keys_present" value="1">
                                    <div id="confirm-price-summary-option-choices" class="summary-option-choices"></div>
                                    <div id="confirm-price-summary-groups" class="summary-groups"></div>
                                </div>
                            </details>
                        </div>
                    </details>

                    @php
                        $completeHeadText = old('complete_head_text', $product->complete_head_text ?? null);
                        if ($completeHeadText === null || trim((string) $completeHeadText) === '') {
                            $completeProductName = e($product->name);
                            $completeHeadText = <<<HTML
<p>この度はホットモバイリーのショッピングサイトのご利用誠にありがとうございます。</p>
<p>{$completeProductName}の製作開始までにお願いしたい事項がございます。大変お手数ですが、下記内容をご一読頂きますようお願い致します。</p>
<p><strong>【１．ご注文内容のご確認】</strong><br>本メールにご注文内容を記載しておりますので、お間違いないかご確認ください。</p>
<p><strong>【２．製品完成図（完成イメージ）のご確認】</strong><br>ご入稿デザインを元に製品完成図を作成します。製品完成図はご入稿デザインをご送付頂いた日の翌営業日までにメールにてお送りいたしますので、ご確認ください。</p>
<p><strong>【３．製作料金のお振込み】</strong><br>製品完成図をご確認いただき、間違いなければ製作料金をご入金ください。<br>（※ご入金後は、メールにてご連絡ください。）<br>（※クレジットカードで決済頂いた方は、ご入金は不要です。）</p>
<p><strong>【４．製作開始】</strong><br>弊社にてお支払いの確認ができましたら、製作を進行させていただきます。</p>
HTML;
                        }
                    @endphp
                    <details class="summary-config-panel manage-options-accordion complete-page-settings mt-4">
                        <summary>
                            <span class="manage-options-accordion-title">Complete page</span>
                            <span class="manage-options-accordion-description">Configure the email/template head text, Product specification, and Production charges shown after an order is completed.</span>
                        </summary>
                        <div class="summary-config-panel-body">
                            <div class="complete-head-text-editor mb-4">
                                <label for="complete_head_text" class="font-weight-bold">Head text</label>
                                <textarea
                                    id="complete_head_text"
                                    name="complete_head_text"
                                    rows="10"
                                    maxlength="20000"
                                    class="form-control @error('complete_head_text') is-invalid @enderror"
                                    placeholder="Text shown before the Complete page specification and price tables..."
                                >{{ $completeHeadText }}</textarea>
                                @error('complete_head_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="form-text text-muted">Use the editor to change the introductory text and insert images in the Complete page template.</small>
                            </div>

                            <div class="d-flex flex-wrap justify-content-end gap-2 mb-2">
                                <button id="generate-complete-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                <button id="add-complete-custom-row" type="button" class="btn btn-sm btn-outline-secondary">+ Add Custom Row</button>
                            </div>
                            <div class="summary-choice-heading">
                                <strong>Product specification</strong>
                                <span class="text-muted small">Choose fields, display names, order, and custom rows for the Complete page.</span>
                            </div>
                            <input type="hidden" name="complete_summary_field_keys_present" value="1">
                            <div id="complete-summary-option-choices" class="summary-option-choices"></div>
                            <div id="complete-summary-groups" class="summary-groups"></div>

                            <details class="summary-config-panel manage-options-accordion mt-3">
                                <summary>
                                    <span class="manage-options-accordion-title">Production charges (price)</span>
                                    <span class="manage-options-accordion-description">Configure the price rows shown in the Complete page template independently from the other sections.</span>
                                </summary>
                                <div class="summary-config-panel-body">
                                    <div class="d-flex justify-content-end mb-2">
                                        <button id="generate-complete-price-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                    </div>
                                    <div class="summary-choice-heading">
                                        <strong>Available price fields</strong>
                                        <span class="text-muted small">Choose fields for the Production Charges table on the Complete page.</span>
                                    </div>
                                    <input type="hidden" name="complete_price_summary_field_keys_present" value="1">
                                    <div id="complete-price-summary-option-choices" class="summary-option-choices"></div>
                                    <div id="complete-price-summary-groups" class="summary-groups"></div>
                                </div>
                            </details>
                        </div>
                    </details>

                    <details class="summary-config-panel manage-options-accordion admin-order-detail-settings mt-4">
                        <summary>
                            <span class="manage-options-accordion-title">Admin order detail</span>
                            <span class="manage-options-accordion-description">Configure the Product specification and Production charges shown on the admin order detail page.</span>
                        </summary>
                        <div class="summary-config-panel-body">
                            <div class="d-flex flex-wrap justify-content-end gap-2 mb-2">
                                <button id="generate-admin-order-detail-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                            </div>
                            <div class="summary-choice-heading">
                                <strong>Product specification</strong>
                                <span class="text-muted small">Choose fields, display names, and order for Admin order detail.</span>
                            </div>
                            <input type="hidden" name="admin_order_detail_summary_field_keys_present" value="1">
                            <div id="admin-order-detail-summary-option-choices" class="summary-option-choices"></div>
                            <div id="admin-order-detail-summary-groups" class="summary-groups"></div>

                            <details class="summary-config-panel manage-options-accordion mt-3">
                                <summary>
                                    <span class="manage-options-accordion-title">Production charges (price)</span>
                                    <span class="manage-options-accordion-description">Choose the price rows and display names for Admin order detail.</span>
                                </summary>
                                <div class="summary-config-panel-body">
                                    <div class="d-flex justify-content-end mb-2">
                                        <button id="generate-admin-order-detail-price-summary" type="button" class="btn btn-sm btn-outline-primary">+ Generate List</button>
                                    </div>
                                    <div class="summary-choice-heading">
                                        <strong>Available price fields</strong>
                                        <span class="text-muted small">Choose fields for the Production charges table.</span>
                                    </div>
                                    <input type="hidden" name="admin_order_detail_price_summary_field_keys_present" value="1">
                                    <div id="admin-order-detail-price-summary-option-choices" class="summary-option-choices"></div>
                                    <div id="admin-order-detail-price-summary-groups" class="summary-groups"></div>
                                </div>
                            </details>
                        </div>
                    </details>

                    @php
                        $showNotice = filter_var(old('show_notice', $product->show_notice ?? false), FILTER_VALIDATE_BOOLEAN);
                    @endphp
                    <details class="manage-options-accordion product-notice-settings mt-4">
                        <summary>
                            <span class="manage-options-accordion-title">Product Notice</span>
                            <span class="manage-options-accordion-description">Show a rich-text notice on the product page.</span>
                        </summary>
                        <div class="manage-options-accordion-body">
                            <div class="custom-control custom-checkbox mb-3">
                                <input type="hidden" name="show_notice" value="0">
                                <input
                                    id="show_notice"
                                    name="show_notice"
                                    type="checkbox"
                                    value="1"
                                    class="custom-control-input"
                                    @checked($showNotice)
                                >
                                <label class="custom-control-label font-weight-bold" for="show_notice">Show Notice</label>
                            </div>

                            <div id="notice-text-editor-wrapper" @if (! $showNotice) hidden @endif>
                                <label for="notice_text">Notice Text</label>
                                <textarea
                                    id="notice_text"
                                    name="notice_text"
                                    rows="8"
                                    maxlength="20000"
                                    class="form-control @error('notice_text') is-invalid @enderror"
                                    placeholder="Enter the notice shown on the product page..."
                                >{{ old('notice_text', $product->notice_text ?? '') }}</textarea>
                                @error('notice_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="form-text text-muted">You can format the text and insert images from the editor toolbar.</small>
                            </div>
                        </div>
                    </details>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary px-4">Save Steps &amp; Options</button>
                    </div>
                </div>

                <aside class="col-lg-3 mb-4">
                    <details class="card shadow-sm option-group-picker manage-options-accordion">
                        <summary class="card-header">Available Option Groups</summary>
                        <div class="card-body p-2">
                            <input id="option-group-search" type="search" class="form-control mb-2" placeholder="Search option group...">
                            <div id="available-groups" class="available-groups"></div>
                        </div>
                    </details>
                </aside>
            </div>
        </form>
        <template id="zero-quantity-option-picker-template">
            @include('admin.partials.searchable-select', [
                'selectId' => '__ZERO_QUANTITY_SELECT__',
                'labelId' => '__ZERO_QUANTITY_SELECT__-label',
                'searchLabel' => 'Search zero-quantity options by name or code',
            ])
        </template>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('admin/css/searchable-select.css') }}?v={{ filemtime(public_path('admin/css/searchable-select.css')) }}">
    <style>
        .product-options-manager { max-width: 1500px; }
        .step-tabs { display: flex; flex-wrap: wrap; gap: .7rem; }
        .step-tab { min-width: 145px; padding: .8rem 1rem; border: 1px solid #dce1e9; border-radius: .65rem; background: #fff; color: #435169; text-align: left; cursor: pointer; }
        .step-tab:hover { border-color: #8cb4ee; background: #f6f9ff; }
        .step-tab.is-active { border-color: #2674d9; background: #eaf3ff; box-shadow: inset 0 0 0 1px #2674d9; color: #174d98; }
        .step-tab strong, .step-tab small { display: block; }
        .step-tab small { margin-top: .2rem; color: #7a8797; }
        .assigned-groups { min-height: 120px; }
        .step-content { display: none; border: 1px solid #dce1e9; border-radius: .75rem; background: #fff; overflow: hidden; }
        .step-content.is-active { display: block; }
        .step-content-header { display: flex; align-items: center; gap: .8rem; padding: .9rem 1rem; background: #f8f9fc; border-bottom: 1px solid #e3e7ee; }
        .step-content-header label { margin: 0; font-size: .85rem; font-weight: 600; white-space: nowrap; }
        .step-name-input { max-width: 360px; }
        .step-content-body { padding: 1rem; }
        .option-group-card { border: 1px solid #dce1e9; border-radius: .75rem; margin-bottom: 1rem; overflow: hidden; }
        .option-group-card:last-child { margin-bottom: 0; }
        .option-group-card .admin-searchable-dropdown { position: static; margin-top: .25rem; }
        .option-group-card.is-dragging { opacity: .45; }
        .option-group-header { display: flex; align-items: center; gap: .75rem; padding: 1rem; background: #f8f9fc; border-bottom: 1px solid #e3e7ee; }
        .option-group-handle { cursor: grab; border: 1px solid #d9dee7; border-radius: .45rem; background: #fff; color: #728096; padding: .25rem .48rem; line-height: 1; }
        .option-group-title { flex: 1; min-width: 0; }
        .option-group-title strong { display: block; font-size: 1.02rem; }
        .option-group-toggle { display: flex; align-items: center; gap: .65rem; border: 0; background: transparent; color: inherit; padding: .2rem 0; text-align: left; cursor: pointer; }
        .option-group-toggle:focus-visible { outline: 2px solid #2674d9; outline-offset: 3px; border-radius: .2rem; }
        .option-group-toggle::before { content: ''; width: .5rem; height: .5rem; flex: none; border: solid #728096; border-width: 0 2px 2px 0; transform: rotate(-45deg); }
        .option-group-toggle[aria-expanded="true"]::before { transform: rotate(45deg); }
        .option-group-card:not(.is-expanded) .option-group-header { border-bottom: 0; }
        .option-group-meta { color: #7a8797; font-size: .8rem; }
        .option-group-actions { display: flex; gap: .35rem; align-items: center; }
        .move-step-select { width: 155px; }
        .option-group-options { padding: .85rem 1rem 1rem; }
        .og-preset-picker { flex: 1 1 230px; min-width: 0; }
        .og-preset-picker[open] { flex-basis: 100%; }
        .og-preset-picker > summary { cursor: pointer; height: auto; overflow-wrap: anywhere; }
        .og-preset-menu { display: grid; grid-template-columns: minmax(120px, 1fr) minmax(0, 3fr); gap: .75rem; }
        .og-preset-list, .og-preset-example { min-width: 0; max-height: 320px; overflow: auto; }
        .og-preset-list button { width: 100%; text-align: left; overflow-wrap: anywhere; }
        .og-preset-list button:hover, .og-preset-list button:focus-visible, .og-preset-list button[aria-pressed="true"] { background: #e8f2ff; }
        .og-preview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(95px, 1fr)); gap: .5rem; }
        .og-preview-card { border: 1px solid #dce1e9; border-radius: .5rem; padding: .45rem; text-align: center; overflow-wrap: anywhere; }
        .og-preview-card--default { border-color: #e5a522; background: #fff9e9; }
        .og-preview-card img, .og-preview-swatch { display: block; width: 100%; max-width: 100px; aspect-ratio: 1; object-fit: contain; margin: 0 auto .35rem; }
        @media (max-width: 575px) {
            .og-preset-menu { grid-template-columns: minmax(0, 1fr); }
            .og-preset-list { max-height: 140px; }
        }
        .option-row { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(140px, 1.5fr) auto; gap: .75rem; align-items: center; padding: .7rem .25rem; border-bottom: 1px solid #edf0f4; cursor: grab; transition: opacity .16s ease, transform .16s ease; }
        .option-row:last-child { border-bottom: 0; }
        .option-row.is-dragging { opacity: .45; }
        .option-row-placeholder { height: 0; margin: 0; border-top: 0 solid #2674d9; background: rgba(38, 116, 217, .08); opacity: 0; pointer-events: none; transition: height .16s ease, margin .16s ease, border-width .16s ease, opacity .16s ease; }
        .option-row-placeholder.is-visible { height: 10px; margin: .2rem 0; border-top-width: 3px; opacity: 1; }
        .option-row-handle { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; margin-right: .4rem; padding: 0; border: 1px solid #d9dee7; border-radius: .35rem; background: #fff; color: #728096; cursor: grab; line-height: 1; vertical-align: middle; }
        .option-row-thumbnail { width: 40px; height: 40px; margin-inline: .3rem; border: 1px solid #d9dee7; border-radius: .25rem; background: #fff; object-fit: contain; vertical-align: middle; }
        .option-settings { grid-column: 1 / -1; display: grid; grid-template-columns: 120px 120px minmax(180px, 1fr) repeat(3, minmax(110px, 1fr)); gap: .75rem; align-items: end; padding: .8rem; border: 1px solid #dce1e9; border-radius: .6rem; background: #f7f9fc; }
        .option-settings label { margin: 0; font-size: .83rem; font-weight: 600; }
        .option-settings .form-control { min-width: 0; }
        .option-settings .option-remark-text { grid-column: 1 / -1; }
        .option-color { width: 20px; height: 20px; border: 1px solid #c8ced8; border-radius: 50%; display: inline-block; vertical-align: middle; margin-right: .35rem; }
        .available-group { width: 100%; text-align: left; border: 0; border-bottom: 1px solid #e8ebf0; background: #fff; padding: .8rem .7rem; cursor: pointer; }
        .available-group:hover { background: #f4f8ff; }
        .available-group:disabled { cursor: default; color: #9aa4b2; background: #f8f9fa; }
        .available-group small { display: block; color: #788596; margin-top: .15rem; }
        .option-group-picker { position: sticky; top: 1rem; }
        .empty-options { padding: 2rem; text-align: center; color: #7a8797; border: 1px dashed #cbd3df; border-radius: .75rem; background: #fafbfc; }
        .manage-options-accordion { border: 1px solid #dce1e9; border-radius: .75rem; background: #f8f9fc; overflow: hidden; }
        .manage-options-accordion > summary { display: flex; align-items: center; gap: .6rem; padding: .9rem 1rem; cursor: pointer; list-style: none; }
        .manage-options-accordion > summary::-webkit-details-marker { display: none; }
        .manage-options-accordion > summary::after { margin-left: auto; color: #728096; content: '+'; font-size: 1.1rem; font-weight: 700; }
        .manage-options-accordion[open] > summary::after { content: '-'; }
        .manage-options-accordion-title { color: #26364d; font-weight: 700; }
        .manage-options-accordion-description { color: #7a8797; font-size: .8rem; }
        .manage-options-accordion-body { padding: 1rem; background: #fff; border-top: 1px solid #e3e7ee; }
        .summary-builder { padding: 0; }
        .summary-builder-body { padding: 1rem; }
        .summary-config-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        .summary-config-panel { min-width: 0; padding: 0; border-radius: .6rem; background: #fff; }
        .summary-config-panel > summary { padding: .85rem; background: #fff; }
        .summary-config-panel[open] > summary { border-bottom: 1px solid #e3e7ee; background: #f8f9fc; }
        .summary-config-panel-body { padding: .85rem; }
        .summary-config-panel h3 { color: #26364d; }
        .summary-step-control { display: flex; align-items: center; gap: .7rem; max-width: 480px; margin: .75rem 0 .35rem; }
        .summary-step-control label { flex: 0 0 auto; font-size: .85rem; font-weight: 600; }
        .summary-step-control select { max-width: 280px; }
        .summary-choice-heading { display: flex; flex-wrap: wrap; align-items: baseline; gap: .4rem .75rem; margin-top: .75rem; }
        .summary-choice-search { max-width: 340px; margin-top: .5rem; }
        .summary-option-choice[hidden], .summary-choice-no-results[hidden] { display: none !important; }
        .summary-option-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: .45rem; max-width: 850px; margin-top: .45rem; }
        .summary-option-choice { display: flex; align-items: flex-start; gap: .5rem; padding: .55rem .7rem; border: 1px solid #dce1e9; border-radius: .45rem; background: #fff; cursor: pointer; }
        .summary-option-choice:hover { border-color: #8cb4ee; background: #f6f9ff; }
        .summary-option-choice input { margin-top: .2rem; }
        .summary-option-choice-content { min-width: 0; }
        .summary-option-choice-content strong, .summary-option-choice-content small { display: block; }
        .summary-option-choice-content small { margin-top: .15rem; color: #7a8797; overflow-wrap: anywhere; }
        .summary-groups { max-width: 640px; }
        .summary-row { display: flex; align-items: center; gap: .7rem; margin-top: .45rem; padding: .65rem .75rem; border: 1px solid #dce1e9; border-radius: .45rem; background: #fff; cursor: grab; transition: opacity .16s ease; }
        .summary-row.is-dragging { opacity: .45; }
        .summary-row-handle { color: #728096; cursor: grab; }
        .option-group-handle, .option-row-handle, .summary-row-handle { touch-action: none; }
        body.option-order-dragging { user-select: none; cursor: grabbing; }
        .option-order-drag-label { position: fixed; z-index: 11000; max-width: min(360px, 80vw); padding: 8px 12px; border: 1px solid #8aa6cf; border-radius: 6px; background: #fff; color: #263b55; box-shadow: 0 4px 12px #0002; pointer-events: none; font-size: 13px; }
        .option-order-drop-target { outline: 2px solid #79a6e0; outline-offset: -2px; }
        .summary-row-name { flex: 1; }
        .summary-row-parent { display: block; margin-top: .15rem; color: #7a8797; font-size: .75rem; }
        .summary-label-editor { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem .55rem; margin-top: .35rem; color: #7a8797; font-size: .75rem; font-weight: 600; }
        .summary-label-editor input { width: min(100%, 320px); padding: .25rem .45rem; border: 1px solid #cbd3df; border-radius: .3rem; font: inherit; font-weight: 400; color: #435169; }
        .summary-custom-editor { align-items: flex-start; }
        .summary-custom-editor textarea { box-sizing: border-box; width: min(100%, 520px); min-height: 70px; padding: .35rem .45rem; border: 1px solid #cbd3df; border-radius: .3rem; font: inherit; font-weight: 400; color: #435169; resize: vertical; }
        .product-notice-settings .ck-editor__editable_inline { min-height: 260px; }
        .product-notice-settings .ck-content figure.image { max-width: 100%; }
        .product-notice-settings .ck-content figure.image img { max-width: 100%; height: auto; }
        .complete-page-settings .ck-editor__editable_inline { min-height: 280px; }
        .complete-page-settings .ck-content figure.image { max-width: 100%; }
        .complete-page-settings .ck-content figure.image img { max-width: 100%; height: auto; }
        .summary-empty { padding: .9rem; border: 1px dashed #cbd3df; border-radius: .45rem; color: #7a8797; background: #fff; }
        .summary-config-panel .gap-2 { gap: .5rem; }
        .option-group-picker > summary { background: #f8f9fc; color: #26364d; font-weight: 700; }
        @media (max-width: 767.98px) {
            .summary-config-grid { grid-template-columns: 1fr; }
            .step-content-header, .option-group-header { align-items: flex-start; flex-wrap: wrap; }
            .step-name-input, .option-group-actions { width: 100%; max-width: none; }
            .option-row { grid-template-columns: 1fr; gap: .25rem; }
            .option-settings { grid-template-columns: 1fr 1fr; }
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('admin/js/searchable-select.js') }}?v={{ filemtime(public_path('admin/js/searchable-select.js')) }}"></script>
    <script src="{{ asset('admin/js/option-group-presets.js') }}?v={{ filemtime(public_path('admin/js/option-group-presets.js')) }}"></script>
    <script src="{{ asset('admin/js/option-order-drag.js') }}?v={{ filemtime(public_path('admin/js/option-order-drag.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.location.hash === '#option-dependencies') {
                document.getElementById('option-dependencies').open = true;
            }
            const textarea = document.getElementById('complete_head_text');
            const Editor = window.CKEDITOR && window.CKEDITOR.ClassicEditor;
            let completeHeadEditor = null;

            if (!textarea || !Editor) return;

            textarea.form?.addEventListener('submit', function () {
                if (completeHeadEditor) textarea.value = completeHeadEditor.getData();
            });

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            class CompleteHeadTextUploadAdapter {
                constructor(loader) {
                    this.loader = loader;
                    this.controller = new AbortController();
                }

                upload() {
                    const controller = this.controller;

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
                            signal: controller.signal,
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
                    'AIAssistant', 'CKBox', 'CKFinder', 'EasyImage',
                    'ExportPdf', 'ExportWord', 'MultiLevelList',
                    'RealTimeCollaborativeComments', 'RealTimeCollaborativeTrackChanges',
                    'RealTimeCollaborativeRevisionHistory', 'PresenceList', 'Comments',
                    'TrackChanges', 'TrackChangesData', 'RevisionHistory', 'Pagination',
                    'WProofreader', 'MathType', 'SlashCommand', 'Template',
                    'DocumentOutline', 'FormatPainter', 'TableOfContents',
                    'PasteFromOfficeEnhanced', 'CaseChange',
                ],
            }).then(function (editor) {
                completeHeadEditor = editor;
                editor.plugins.get('FileRepository').createUploadAdapter = function (loader) {
                    return new CompleteHeadTextUploadAdapter(loader);
                };
            }).catch(function (error) {
                console.error('Complete page CKEditor error:', error);
            });
        });
    </script>
@endpush

@push('scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/super-build/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('form[action="{{ route('admin.products.options.update', $product) }}"]');
            const checkbox = document.getElementById('show_notice');
            const editorWrapper = document.getElementById('notice-text-editor-wrapper');
            const textarea = document.getElementById('notice_text');
            let noticeEditor = null;

            if (!form || !checkbox || !editorWrapper || !textarea) return;

            const toggleNoticeEditor = function () {
                editorWrapper.hidden = !checkbox.checked;
            };

            checkbox.addEventListener('change', toggleNoticeEditor);
            toggleNoticeEditor();

            form.addEventListener('submit', function () {
                if (noticeEditor) textarea.value = noticeEditor.getData();
            });

            const Editor = window.CKEDITOR && window.CKEDITOR.ClassicEditor;
            if (!Editor) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            class ProductOptionTextUploadAdapter {
                constructor(loader) {
                    this.loader = loader;
                    this.controller = new AbortController();
                }

                upload() {
                    const controller = this.controller;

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
                            signal: controller.signal,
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

            const createOptionTextEditor = source => Editor.create(source, {
                licenseKey: 'GPL',
                toolbar: {
                    items: [
                        'heading', '|', 'bold', 'italic',
                        ...(source.matches('[data-og-help-text]') ? ['fontColor'] : []), 'link',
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
                editor.plugins.get('FileRepository').createUploadAdapter = function (loader) {
                    return new ProductOptionTextUploadAdapter(loader);
                };
                return editor;
            });

            window.OptionGroupPresets.createHelpEditor = createOptionTextEditor;
            createOptionTextEditor(textarea).then(function (editor) {
                noticeEditor = editor;
            }).catch(function (error) {
                console.error('Product Notice CKEditor error:', error);
            });
        });
    </script>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('manage-product-options').addEventListener('formdata', function (event) {
                const formData = event.formData;
                const payload = Object.create(null);
                const fieldNames = new Set();

                // Keep the native submit and redirect, but send the settings in one field to avoid PHP's max_input_vars.
                for (const [name, value] of formData) {
                    if (name === '_token' || name === '_method') continue;

                    const path = name.replace(/\]/g, '').split('[');
                    const key = path.pop();
                    let target = payload;
                    for (let index = 0; index < path.length; index++) {
                        target = target[path[index]] ??= (index === path.length - 1 && key === '' ? [] : Object.create(null));
                    }
                    if (key === '') target.push(value);
                    else target[key] = value;
                    fieldNames.add(name);
                }

                fieldNames.forEach(name => formData.delete(name));
                formData.set('settings_payload', JSON.stringify(payload));
            });

            const groups = @json($optionGroups);
            const summarySearchAliases = @json($summarySearchAliases ?? []);
            const summaryDefaultLabels = @json($summaryDefaultLabels ?? []);
            let selectedIds = @json($selectedIds).map(Number);
            let selectedGroupSteps = @json($selectedGroupSteps);
            let summaryFieldKeys = @json($summaryFieldKeys);
            let previewSummaryFieldKeys = @json($previewSummaryFieldKeys);
            const previewSummaryCustomRows = @json($product->preview_summary_custom_rows ?? []);
            let priceSummaryFieldKeys = @json($priceSummaryFieldKeys);
            let confirmPriceSummaryFieldKeys = @json($confirmPriceSummaryFieldKeys);
            let completePriceSummaryFieldKeys = @json($completePriceSummaryFieldKeys);
            let pdfSummaryFieldKeys = @json($pdfSummaryFieldKeys);
            const pdfPriceSummaryFields = @json($product->pdf_price_summary_fields ?? []);
            let pdfPriceSummaryFieldKeys = pdfPriceSummaryFields.map(field => field.key);
            let confirmSummaryFieldKeys = @json($confirmSummaryFieldKeys);
            let completeSummaryFieldKeys = @json($completeSummaryFieldKeys);
            let adminOrderDetailSummaryFieldKeys = @json($adminOrderDetailSummaryFieldKeys ?? []);
            let adminOrderDetailPriceSummaryFieldKeys = @json($adminOrderDetailPriceSummaryFieldKeys ?? []);
            let pdfSummaryCustomRows = @json($pdfSummaryCustomRows ?? []);
            if (!Array.isArray(pdfSummaryCustomRows)) pdfSummaryCustomRows = Object.values(pdfSummaryCustomRows || {});
            let confirmSummaryCustomRows = @json($confirmSummaryCustomRows ?? []);
            if (!Array.isArray(confirmSummaryCustomRows)) confirmSummaryCustomRows = Object.values(confirmSummaryCustomRows || {});
            let completeSummaryCustomRows = @json($completeSummaryCustomRows ?? []);
            if (!Array.isArray(completeSummaryCustomRows)) completeSummaryCustomRows = Object.values(completeSummaryCustomRows || {});
            let summaryStepKey = @json($summaryStepKey);
            let steps = @json($steps).map(function (step) {
                return { id: step.id, key: step.key, name: step.name, isSummaryStep: Boolean(step.is_summary_step) };
            });
            let activeStepKey = steps[0]?.key || null;
            let draggingId = null;
            let draggingOption = null;
            let optionDropPlaceholder = null;
            let draggingSummaryKey = null;
            let draggingPreviewSummaryKey = null;
            let draggingPriceSummaryKey = null;
            let draggingConfirmPriceSummaryKey = null;
            let draggingCompletePriceSummaryKey = null;
            let draggingPdfSummaryKey = null;
            let draggingPdfPriceSummaryKey = null;
            let draggingConfirmSummaryKey = null;
            let draggingCompleteSummaryKey = null;
            let draggingAdminOrderDetailSummaryKey = null;
            let draggingAdminOrderDetailPriceSummaryKey = null;
            let nextStepNumber = steps.length + 1;

            const stepTabs = document.getElementById('step-tabs');
            const assigned = document.getElementById('assigned-groups');
            const expandedOptionGroups = new Set();
            const available = document.getElementById('available-groups');
            const search = document.getElementById('option-group-search');
            const summaryStepSelect = document.getElementById('summary-step-key');
            const previewSummaryOptionChoices = document.getElementById('preview-summary-option-choices');
            const previewSummaryGroups = document.getElementById('preview-summary-groups');
            const summaryOptionChoices = document.getElementById('summary-option-choices');
            const summaryGroups = document.getElementById('summary-groups');
            const priceSummaryOptionChoices = document.getElementById('price-summary-option-choices');
            const priceSummaryGroups = document.getElementById('price-summary-groups');
            const confirmPriceSummaryOptionChoices = document.getElementById('confirm-price-summary-option-choices');
            const confirmPriceSummaryGroups = document.getElementById('confirm-price-summary-groups');
            const completePriceSummaryOptionChoices = document.getElementById('complete-price-summary-option-choices');
            const completePriceSummaryGroups = document.getElementById('complete-price-summary-groups');
            const pdfSummaryOptionChoices = document.getElementById('pdf-summary-option-choices');
            const pdfSummaryGroups = document.getElementById('pdf-summary-groups');
            const pdfPriceSummaryGroups = document.getElementById('pdf-price-summary-groups');
            const pdfPriceSummaryMode = document.getElementById('pdf-price-summary-mode');
            const confirmSummaryOptionChoices = document.getElementById('confirm-summary-option-choices');
            const confirmSummaryGroups = document.getElementById('confirm-summary-groups');
            const completeSummaryOptionChoices = document.getElementById('complete-summary-option-choices');
            const completeSummaryGroups = document.getElementById('complete-summary-groups');
            const adminOrderDetailSummaryOptionChoices = document.getElementById('admin-order-detail-summary-option-choices');
            const adminOrderDetailSummaryGroups = document.getElementById('admin-order-detail-summary-groups');
            const adminOrderDetailPriceSummaryOptionChoices = document.getElementById('admin-order-detail-price-summary-option-choices');
            const adminOrderDetailPriceSummaryGroups = document.getElementById('admin-order-detail-price-summary-groups');

            const escapeHtml = function (value) {
                const element = document.createElement('div');
                element.textContent = String(value ?? '');
                return element.innerHTML;
            };

            const captureSummarySources = function () {
                [
                    [priceSummaryGroups, 'data-price-summary-source-key', 'priceSummarySourceKey', 'price_summary_option_id'],
                    [confirmPriceSummaryGroups, 'data-confirm-price-summary-source-key', 'confirmPriceSummarySourceKey', 'confirm_price_summary_option_id'],
                    [completePriceSummaryGroups, 'data-complete-price-summary-source-key', 'completePriceSummarySourceKey', 'complete_price_summary_option_id'],
                    [adminOrderDetailPriceSummaryGroups, 'data-admin-order-detail-price-summary-source-key', 'adminOrderDetailPriceSummarySourceKey', 'admin_order_detail_price_summary_option_id'],
                ].forEach(function (definition) {
                    const container = definition[0];
                    if (!container) return;

                    container.querySelectorAll('[' + definition[1] + ']').forEach(function (input) {
                        const field = summaryFieldForKey(input.dataset[definition[2]]);
                        if (!field) return;
                        const sourceId = input.value.trim() === '' ? null : Number(input.value);
                        if (field.option) field.option[definition[3]] = Number.isFinite(sourceId) ? sourceId : null;
                        else if (field.group) field.group[definition[3]] = Number.isFinite(sourceId) ? sourceId : null;
                    });
                });
            };

            const captureSummaryLabels = function () {
                captureSummarySources();
                previewSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (!field) return;
                    if (field.custom) field.custom.label = input.value;
                    else if (field.option) field.option.preview_summary_label = input.value;
                    else field.group.preview_summary_label = input.value;
                });
                summaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field && !field.custom) field.option
                        ? field.option.summary_label = input.value
                        : field.group.summary_label = input.value;
                });
                priceSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field) field.option
                        ? field.option.price_summary_label = input.value
                        : field.group.price_summary_label = input.value;
                });
                confirmPriceSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field) field.option
                        ? field.option.confirm_price_summary_label = input.value
                        : field.group.confirm_price_summary_label = input.value;
                });
                completePriceSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field) field.option
                        ? field.option.complete_price_summary_label = input.value
                        : field.group.complete_price_summary_label = input.value;
                });
                pdfSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (!field) return;
                    if (field.custom) field.custom.label = input.value;
                    else if (field.option) field.option.pdf_summary_label = input.value;
                    else field.group.pdf_summary_label = input.value;
                });
                pdfSummaryGroups?.querySelectorAll('[data-pdf-custom-content-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.pdfCustomContentKey);
                    if (field?.custom) field.custom.content = input.value;
                });
                confirmSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (!field) return;
                    if (field.custom) field.custom.label = input.value;
                    else if (field.option) field.option.confirm_summary_label = input.value;
                    else field.group.confirm_summary_label = input.value;
                });
                confirmSummaryGroups?.querySelectorAll('[data-confirm-custom-content-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.confirmCustomContentKey);
                    if (field?.custom) field.custom.content = input.value;
                });
                completeSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (!field) return;
                    if (field.custom) field.custom.label = input.value;
                    else if (field.option) field.option.complete_summary_label = input.value;
                    else field.group.complete_summary_label = input.value;
                });
                completeSummaryGroups?.querySelectorAll('[data-complete-custom-content-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.completeCustomContentKey);
                    if (field?.custom) field.custom.content = input.value;
                });
                adminOrderDetailSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field) field.option
                        ? field.option.admin_order_detail_summary_label = input.value
                        : field.group.admin_order_detail_summary_label = input.value;
                });
                adminOrderDetailPriceSummaryGroups?.querySelectorAll('[data-summary-field-label-key]').forEach(function (input) {
                    const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                    if (field) field.option
                        ? field.option.admin_order_detail_price_summary_label = input.value
                        : field.group.admin_order_detail_price_summary_label = input.value;
                });
            };

            const newStep = function () {
                const key = `new-step-${nextStepNumber}`;
                steps.push({ id: null, key: key, name: `Step ${nextStepNumber}` });
                if (!summaryStepKey) summaryStepKey = key;
                nextStepNumber += 1;
                return key;
            };

            if (!steps.length) activeStepKey = newStep();
            if (!summaryStepKey && steps.length) summaryStepKey = steps[0].key;

            selectedIds.forEach(function (groupId) {
                if (!selectedGroupSteps[groupId]) selectedGroupSteps[groupId] = activeStepKey;
            });

            const groupById = function (id) {
                return groups.find(function (group) { return Number(group.id) === Number(id); });
            };

            const summaryFieldForKey = function (fieldKey) {
                const key = String(fieldKey);
                if (key.startsWith('preview-custom-')) {
                    const custom = previewSummaryCustomRows.find(row => row.key === key);
                    return custom ? { key, group: null, option: null, custom } : null;
                }
                if (key.startsWith('custom-') || key.startsWith('confirm-custom-') || key.startsWith('complete-custom-')) {
                    const customRows = key.startsWith('confirm-custom-')
                        ? confirmSummaryCustomRows
                        : (key.startsWith('complete-custom-') ? completeSummaryCustomRows : pdfSummaryCustomRows);
                    const custom = customRows.find(function (row) {
                        return row.key === String(fieldKey);
                    });
                    return custom ? { key: String(fieldKey), group: null, option: null, custom: custom } : null;
                }

                const match = /^(option|group)-(\d+)$/.exec(String(fieldKey));
                if (!match) return null;

                const type = match[1];
                const id = Number(match[2]);
                if (type === 'group') {
                    const group = groupById(id);
                    return group ? { key: String(fieldKey), group: group, option: null } : null;
                }

                for (const group of groups) {
                    const option = group.options.find(function (candidate) {
                        return Number(candidate.id) === id;
                    });
                    if (option) return { key: String(fieldKey), group: group, option: option };
                }

                return null;
            };

            const groupsForStep = function (stepKey) {
                return selectedIds
                    .filter(function (id) { return selectedGroupSteps[id] === stepKey; })
                    .map(groupById)
                    .filter(Boolean);
            };

            const groupFlags = function (group) {
                const flags = [];
                if (group.is_main_price_group) flags.push('<span class="badge badge-primary">Main Price</span>');
                if (group.is_required) flags.push('<span class="badge badge-warning">Required</span>');
                if (!group.is_active) flags.push('<span class="badge badge-secondary">Inactive</span>');
                return flags.join(' ');
            };

            const captureFormState = function () {
                captureSummaryLabels();
                steps.forEach(function (step) {
                    const nameInput = document.querySelector(`[data-step-name="${step.key}"]`);
                    if (nameInput) step.name = nameInput.value;
                });

                groups.forEach(function (group) {
                    const minInput = document.querySelector(`input[name="quantity_limits[${group.id}][min]"]`);
                    const maxInput = document.querySelector(`input[name="quantity_limits[${group.id}][max]"]`);
                    if (minInput) group.quantity_min = minInput.value;
                    if (maxInput) group.quantity_max = maxInput.value;
                    const saveOrderDefaults = document.querySelector(`input[name="save_option_order_defaults[${group.id}]"]`);
                    if (saveOrderDefaults) group.save_order_defaults = saveOrderDefaults.checked;
                    if (group.display_type === 'option_quantity') {
                        const fields = document.querySelectorAll(`[name^="option_quantity_settings[${group.id}]"]`);
                        if (fields.length) group.option_quantity = Object.fromEntries(Array.from(fields, field => [field.dataset.optionQuantitySetting, field.value]));
                    }
                    for (const key of ['help_text', 'remark_text']) {
                        const input = document.querySelector(`textarea[name="option_group_text[${group.id}][${key}]"]`);
                        if (input) group[key] = input.value;
                    }
                    group.options.forEach(function (option) {
                        const selected = document.querySelector(`input[name="option_ids[${group.id}][]"][value="${option.id}"]`);
                        if (!selected) return;
                        option.is_selected = selected.checked;
                        option.is_default = document.querySelector(`input[name="option_config[${option.id}][is_default]"]`)?.checked || false;
                        option.is_active = document.querySelector(`input[name="option_config[${option.id}][is_active]"]`)?.checked || false;
                        option.save_as_default = document.querySelector(`input[name="option_config[${option.id}][save_as_default]"]`)?.checked || false;
                        option.quantity_rule = document.querySelector(`select[name="option_config[${option.id}][quantity_rule]"]`)?.value || 'no_limit';
                        option.min_qty = document.querySelector(`input[name="option_config[${option.id}][min_qty]"]`)?.value || '';
                        option.max_qty = document.querySelector(`input[name="option_config[${option.id}][max_qty]"]`)?.value || '';
                        option.exact_qty = document.querySelector(`input[name="option_config[${option.id}][exact_qty]"]`)?.value || '';
                        option.remark_text = document.querySelector(`textarea[name="option_config[${option.id}][remark_text]"]`)?.value || '';
                    });
                });
            };

            const optionRows = function (group) {
                if (group.display_type === 'option_quantity') {
                    const settings = group.option_quantity ?? {};
                    const candidates = groups.filter(candidate => selectedIds.includes(Number(candidate.id))
                        && !['quantity_input', 'option_quantity', 'switch'].includes(candidate.display_type) && candidate.options.length);
                    const source = candidates.find(candidate => Number(candidate.id) === Number(settings.group_id));
                    const zeroOptionId = `zero-quantity-option-${group.id}`;
                    const picker = document.getElementById('zero-quantity-option-picker-template').innerHTML
                        .replaceAll('__ZERO_QUANTITY_SELECT__', zeroOptionId);
                    const field = (key, label, options) => `<label class="col-md-6">${label}
                        <select class="form-control form-control-sm" name="option_quantity_settings[${group.id}][${key}]" data-option-quantity-setting="${key}" ${key === 'group_id' ? 'required' : ''}>${options}</select></label>`;
                    const option = (id, label, selected) => `<option value="${id}" ${Number(id) === Number(selected) ? 'selected' : ''}>${escapeHtml(label)}</option>`;
                    const number = (name, key, label, value) => `<label class="col-md-4">${label}
                        <input type="number" min="1" max="10000" step="1" class="form-control form-control-sm" name="${name}[${group.id}][${key}]" ${name === 'option_quantity_settings' ? 'data-option-quantity-setting="default"' : ''} value="${escapeHtml(value)}"></label>`;
                    return `<div class="form-row">
                        ${field('group_id', 'Linked option group', option('', 'Choose an assigned group') + candidates.map(candidate => option(candidate.id, candidate.group_name, settings.group_id)).join(''))}
                        <div class="col-md-6 mb-2">
                            <label id="${zeroOptionId}-label" for="${zeroOptionId}">Zero-quantity option</label>
                            <select id="${zeroOptionId}" class="form-control form-control-sm" name="option_quantity_settings[${group.id}][none_option_id]" data-option-quantity-setting="none_option_id" data-searchable-include-empty>
                                ${option('', 'No zero-quantity option')}${(source?.options ?? []).map(item => option(item.id, [item.option_name, item.option_code].filter(Boolean).join(' | '), settings.none_option_id)).join('')}
                            </select>
                            ${picker}
                        </div>
                        </div><div class="form-row">
                        ${number('quantity_limits', 'min', 'Minimum per product', group.quantity_min ?? 1)}
                        ${number('quantity_limits', 'max', 'Maximum per product', group.quantity_max ?? 10)}
                        ${number('option_quantity_settings', 'default', 'Default per product', settings.default ?? 1)}
                        </div>`;
                }
                if (group.display_type === 'quantity_input') {
                    return `<div class="text-muted small py-2">This group renders a product-quantity field. Product Options are not required.</div>
                        <div class="form-row mt-2">
                            <div class="form-group col-md-6"><label for="quantity-min-${group.id}">Minimum quantity</label><input id="quantity-min-${group.id}" type="number" min="1" max="2147483647" step="1" name="quantity_limits[${group.id}][min]" value="${escapeHtml(group.quantity_min ?? '')}" class="form-control form-control-sm" placeholder="1"></div>
                            <div class="form-group col-md-6"><label for="quantity-max-${group.id}">Maximum quantity</label><input id="quantity-max-${group.id}" type="number" min="1" max="2147483647" step="1" name="quantity_limits[${group.id}][max]" value="${escapeHtml(group.quantity_max ?? '')}" class="form-control form-control-sm" placeholder="No maximum"></div>
                        </div><small class="text-muted">Leave blank for a minimum of 1 and no maximum. Selected Product Option quantity rules also apply.</small>`;
                }
                if (!group.options.length) return '<div class="text-muted small py-2">No active Product Options in this Option Group.</div>';

                const selectedCount = group.options.filter(option => option.is_selected).length;
                return group.options.map(function (option) {
                    const color = option.color_code
                        ? `<span class="option-color" style="background:${escapeHtml(option.color_code)}"></span><code>${escapeHtml(option.color_code)}</code>`
                        : '-';
                    const detail = option.option_detail
                        ? `<span class="text-muted small">${escapeHtml(option.option_detail)}</span>`
                        : '<span class="text-muted small">-</span>';
                    const thumbnail = option.preview_image_url
                        ? `<img class="option-row-thumbnail" src="${escapeHtml(option.preview_image_url)}" alt="" width="40" height="40" loading="lazy" draggable="false">`
                        : '';
                    const ruleOptions = [
                        ['no_limit', 'No limit'],
                        ['minimum_only', 'Minimum only'],
                        ['maximum_only', 'Maximum only'],
                        ['exact_quantity_only', 'Exact quantity only'],
                        ['min_max_range', 'Min - Max range']
                    ].map(function (rule) {
                        return `<option value="${rule[0]}" ${option.quantity_rule === rule[0] ? 'selected' : ''}>${rule[1]}</option>`;
                    }).join('');

                    return `<div class="option-row" draggable="true" data-group-id="${group.id}" data-option-id="${option.id}">
                        <div>
                            <button type="button" class="option-row-handle" title="Drag to reorder" aria-label="Drag to reorder">&#9776;</button><label class="mb-0"><input type="checkbox" name="option_ids[${group.id}][]" value="${option.id}" ${option.is_selected ? 'checked' : ''}> ${thumbnail}<strong>${escapeHtml(option.option_name)}</strong></label>
                            <code class="small ml-1">${escapeHtml(option.option_code)}</code>
                        </div>
                        <div>${detail}</div>
                        <div>
                            <span class="text-nowrap">${color} <span class="text-muted small ml-1">${option.image_count} image(s)</span></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary ml-2 btn-move-after-selected"
                                title="Move below the last selected option in this group"
                                ${selectedCount <= Number(Boolean(option.is_selected)) ? 'disabled' : ''}>Move after last selected</button>
                        </div>
                        <div class="option-settings">
                            <label><input type="checkbox" name="option_config[${option.id}][is_default]" value="1" ${option.is_default ? 'checked' : ''}> Default</label>
                            <label><input type="checkbox" name="option_config[${option.id}][is_active]" value="1" ${option.is_active ? 'checked' : ''}> Active</label>
                            <label>Quantity Rule<select name="option_config[${option.id}][quantity_rule]" class="form-control form-control-sm mt-1">${ruleOptions}</select></label>
                            <label>Min Qty<input type="number" min="0" name="option_config[${option.id}][min_qty]" value="${escapeHtml(option.min_qty)}" class="form-control form-control-sm mt-1"></label>
                            <label>Max Qty<input type="number" min="0" name="option_config[${option.id}][max_qty]" value="${escapeHtml(option.max_qty)}" class="form-control form-control-sm mt-1"></label>
                            <label>Exact Qty<input type="number" min="0" name="option_config[${option.id}][exact_qty]" value="${escapeHtml(option.exact_qty)}" class="form-control form-control-sm mt-1"></label>
                            <label class="option-remark-text">Remark Text<textarea name="option_config[${option.id}][remark_text]" maxlength="2000" rows="2" class="form-control form-control-sm mt-1" placeholder="Shown below this option on the product page">${escapeHtml(option.remark_text)}</textarea></label>
                            <label class="option-remark-text"><input type="checkbox" name="option_config[${option.id}][save_as_default]" value="1" ${option.save_as_default ? 'checked' : ''}> Use this quantity rule and remark as defaults for new products</label>
                        </div>
                    </div>`;
                }).join('');
            };

            const reorderStepGroups = function (stepKey, orderedIds) {
                let cursor = 0;
                selectedIds = selectedIds.map(function (id) {
                    if (selectedGroupSteps[id] !== stepKey) return id;
                    return orderedIds[cursor++];
                });
            };

            const reorderGroupOptions = function (groupId, orderedIds) {
                const group = groupById(groupId);
                if (!group) return;

                const optionsById = new Map(group.options.map(function (option) {
                    return [Number(option.id), option];
                }));
                group.options = orderedIds
                    .map(function (optionId) { return optionsById.get(Number(optionId)); })
                    .filter(Boolean);
            };

            const renderSummary = function () {
                captureSummaryLabels();
                summaryGroupIds = summaryGroupIds.filter(function (groupId) {
                    const group = groupById(groupId);
                    return selectedIds.includes(Number(groupId)) && Boolean(group);
                });

                if (!summaryGroupIds.length) {
                    summaryGroups.innerHTML = '<div class="summary-empty">No summary items yet. Click Generate Summary List to add the selected Option Groups marked “Show in order summary”.</div>';
                    return;
                }

                summaryGroups.innerHTML = summaryGroupIds.map(function (groupId, index) {
                    const group = groupById(groupId);
                    if (!group) return '';
                    return `<div class="summary-row" draggable="true" data-summary-group-id="${group.id}">
                        <input type="hidden" name="summary_group_ids[]" value="${group.id}">
                        <span class="summary-row-handle" title="Drag to reorder" aria-hidden="true">&#9776;</span>
                        <span class="badge badge-light border">${index + 1}</span>
                        <span class="summary-row-name">
                            <strong>${escapeHtml(group.group_name)}</strong> <code class="small ml-1">${escapeHtml(group.group_code)}</code>
                            <label class="summary-label-editor">
                                <span>Display name</span>
                                <input type="text" name="summary_group_labels[${group.id}]" data-summary-label-id="${group.id}" value="${escapeHtml(group.summary_label || '')}" placeholder="${escapeHtml(group.group_name)}" maxlength="255">
                            </label>
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-summary" data-summary-group-id="${group.id}">Remove</button>
                    </div>`;
                }).join('');

                summaryGroups.querySelectorAll('.summary-row').forEach(bindSummaryDragEvents);
                summaryGroups.querySelectorAll('[data-summary-label-id]').forEach(function (input) {
                    input.addEventListener('input', function () {
                        const group = groupById(input.dataset.summaryLabelId);
                        if (group) group.summary_label = input.value;
                    });
                });
                summaryGroups.querySelectorAll('.btn-remove-summary').forEach(function (button) {
                    button.addEventListener('click', function () {
                        summaryGroupIds = summaryGroupIds.filter(function (id) { return id !== Number(button.dataset.summaryGroupId); });
                        renderSummaryChoices();
                        renderSummary();
                    });
                });
            };

            const renderSummaryChoices = function () {
                if (!summaryOptionChoices) return;

                const availableGroups = selectedIds
                    .map(groupById)
                    .filter(Boolean);

                if (!availableGroups.length) {
                    summaryOptionChoices.innerHTML = '<div class="summary-empty">Add an Option Group first to choose summary fields.</div>';
                    return;
                }

                summaryOptionChoices.innerHTML = availableGroups.map(function (group) {
                    const optionNames = group.options.length
                        ? group.options.map(function (option) { return option.option_name; }).join(' / ')
                        : 'Quantity input';
                    const isChecked = summaryGroupIds.includes(Number(group.id));

                    return `<label class="summary-option-choice">
                        <input type="checkbox" data-summary-choice-id="${group.id}" ${isChecked ? 'checked' : ''}>
                        <span class="summary-option-choice-content">
                            <strong>${escapeHtml(group.group_name)} <code class="small ml-1">${escapeHtml(group.group_code)}</code></strong>
                            <small>${escapeHtml(optionNames)}</small>
                        </span>
                    </label>`;
                }).join('');

                summaryOptionChoices.querySelectorAll('[data-summary-choice-id]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        const groupId = Number(checkbox.dataset.summaryChoiceId);
                        if (checkbox.checked) {
                            if (!summaryGroupIds.includes(groupId)) summaryGroupIds.push(groupId);
                        } else {
                            summaryGroupIds = summaryGroupIds.filter(function (id) { return id !== groupId; });
                        }
                        renderSummary();
                    });
                });
            };

            const renderPreviewSummary = function () {
                captureSummaryLabels();
                previewSummaryGroupIds = previewSummaryGroupIds.filter(function (groupId) {
                    const group = groupById(groupId);
                    return selectedIds.includes(Number(groupId)) && Boolean(group);
                });

                if (!previewSummaryGroupIds.length) {
                    previewSummaryGroups.innerHTML = '<div class="summary-empty">No preview items yet. Select fields above or click Generate List.</div>';
                    return;
                }

                previewSummaryGroups.innerHTML = previewSummaryGroupIds.map(function (groupId, index) {
                    const group = groupById(groupId);
                    if (!group) return '';

                    return '<div class="summary-row" draggable="true" data-preview-summary-group-id="' + group.id + '">'
                        + '<input type="hidden" name="preview_summary_group_ids[]" value="' + group.id + '">'
                        + '<span class="summary-row-handle" title="Drag to reorder" aria-hidden="true">&#9776;</span>'
                        + '<span class="badge badge-light border">' + (index + 1) + '</span>'
                        + '<span class="summary-row-name">'
                        + '<strong>' + escapeHtml(group.group_name) + '</strong> <code class="small ml-1">' + escapeHtml(group.group_code) + '</code>'
                        + '<label class="summary-label-editor">'
                        + '<span>Display name</span>'
                        + '<input type="text" name="preview_summary_group_labels[' + group.id + ']" data-preview-summary-label-id="' + group.id + '" value="' + escapeHtml(group.preview_summary_label || '') + '" placeholder="' + escapeHtml(group.group_name) + '" maxlength="255">'
                        + '</label>'
                        + '</span>'
                        + '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-preview-summary" data-preview-summary-group-id="' + group.id + '">Remove</button>'
                        + '</div>';
                }).join('');

                previewSummaryGroups.querySelectorAll('.summary-row').forEach(bindPreviewSummaryDragEvents);
                previewSummaryGroups.querySelectorAll('[data-preview-summary-label-id]').forEach(function (input) {
                    input.addEventListener('input', function () {
                        const group = groupById(input.dataset.previewSummaryLabelId);
                        if (group) group.preview_summary_label = input.value;
                    });
                });
                previewSummaryGroups.querySelectorAll('.btn-remove-preview-summary').forEach(function (button) {
                    button.addEventListener('click', function () {
                        previewSummaryGroupIds = previewSummaryGroupIds.filter(function (id) {
                            return id !== Number(button.dataset.previewSummaryGroupId);
                        });
                        renderPreviewSummaryChoices();
                        renderPreviewSummary();
                    });
                });
            };

            const renderPreviewSummaryChoices = function () {
                if (!previewSummaryOptionChoices) return;

                const availableGroups = selectedIds
                    .map(groupById)
                    .filter(Boolean);

                if (!availableGroups.length) {
                    previewSummaryOptionChoices.innerHTML = '<div class="summary-empty">Add an Option Group first to choose preview fields.</div>';
                    return;
                }

                previewSummaryOptionChoices.innerHTML = availableGroups.map(function (group) {
                    const optionNames = group.options.length
                        ? group.options.map(function (option) { return option.option_name; }).join(' / ')
                        : 'Quantity input';
                    const isChecked = previewSummaryGroupIds.includes(Number(group.id));

                    return '<label class="summary-option-choice">'
                        + '<input type="checkbox" data-preview-summary-choice-id="' + group.id + '"' + (isChecked ? ' checked' : '') + '>'
                        + '<span class="summary-option-choice-content">'
                        + '<strong>' + escapeHtml(group.group_name) + ' <code class="small ml-1">' + escapeHtml(group.group_code) + '</code></strong>'
                        + '<small>' + escapeHtml(optionNames) + '</small>'
                        + '</span>'
                        + '</label>';
                }).join('');

                previewSummaryOptionChoices.querySelectorAll('[data-preview-summary-choice-id]').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        const groupId = Number(checkbox.dataset.previewSummaryChoiceId);
                        if (checkbox.checked) {
                            if (!previewSummaryGroupIds.includes(groupId)) previewSummaryGroupIds.push(groupId);
                        } else {
                            previewSummaryGroupIds = previewSummaryGroupIds.filter(function (id) {
                                return id !== groupId;
                            });
                        }
                        renderPreviewSummary();
                    });
                });
            };

            const summaryListConfig = function (mode) {
                if (mode === 'pdf-price') {
                    return {
                        getKeys: function () { return pdfPriceSummaryFieldKeys; },
                        setKeys: function (keys) { pdfPriceSummaryFieldKeys = keys; },
                        container: pdfPriceSummaryGroups,
                        choices: document.getElementById('pdf-price-summary-option-choices'),
                        labelProperty: 'pdf_price_summary_label',
                        keysInputName: 'pdf_price_summary_field_keys[]',
                        labelsInputName: 'pdf_price_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-pdf-price-summary-choice-key',
                        removeClass: 'btn-remove-pdf-price-summary-field',
                        emptyMessage: 'An empty list uses Production charges (price).',
                    };
                }
                const isPreview = mode === true || mode === 'preview';

                if (isPreview) {
                    return {
                        isPreview: true,
                        isPrice: false,
                        isCustom: true,
                        getKeys: function () { return previewSummaryFieldKeys; },
                        setKeys: function (keys) { previewSummaryFieldKeys = keys; },
                        container: previewSummaryGroups,
                        choices: previewSummaryOptionChoices,
                        labelProperty: 'preview_summary_label',
                        keysInputName: 'preview_summary_field_keys[]',
                        labelsInputName: 'preview_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-preview-summary-choice-key',
                        rowDataAttribute: 'data-preview-summary-field-key',
                        removeClass: 'btn-remove-preview-summary-field',
                        emptyMessage: 'No preview items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'price') {
                    return {
                        isPreview: false,
                        isPrice: true,
                        isPdf: false,
                        getKeys: function () { return priceSummaryFieldKeys; },
                        setKeys: function (keys) { priceSummaryFieldKeys = keys; },
                        container: priceSummaryGroups,
                        choices: priceSummaryOptionChoices,
                        labelProperty: 'price_summary_label',
                        keysInputName: 'price_summary_field_keys[]',
                        labelsInputName: 'price_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-price-summary-choice-key',
                        rowDataAttribute: 'data-price-summary-field-key',
                        sourceInputName: 'price_summary_sources',
                        sourceProperty: 'price_summary_option_id',
                        sourceDataAttribute: 'data-price-summary-source-key',
                        removeClass: 'btn-remove-price-summary-field',
                        emptyMessage: 'No price items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'confirm-price') {
                    return {
                        isPreview: false,
                        isPrice: true,
                        isConfirmPrice: true,
                        isPdf: false,
                        getKeys: function () { return confirmPriceSummaryFieldKeys; },
                        setKeys: function (keys) { confirmPriceSummaryFieldKeys = keys; },
                        container: confirmPriceSummaryGroups,
                        choices: confirmPriceSummaryOptionChoices,
                        labelProperty: 'confirm_price_summary_label',
                        keysInputName: 'confirm_price_summary_field_keys[]',
                        labelsInputName: 'confirm_price_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-confirm-price-summary-choice-key',
                        rowDataAttribute: 'data-confirm-price-summary-field-key',
                        sourceInputName: 'confirm_price_summary_sources',
                        sourceProperty: 'confirm_price_summary_option_id',
                        sourceDataAttribute: 'data-confirm-price-summary-source-key',
                        removeClass: 'btn-remove-confirm-price-summary-field',
                        emptyMessage: 'No Confirm price items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'complete-price') {
                    return {
                        isPreview: false,
                        isPrice: true,
                        isCompletePrice: true,
                        isPdf: false,
                        getKeys: function () { return completePriceSummaryFieldKeys; },
                        setKeys: function (keys) { completePriceSummaryFieldKeys = keys; },
                        container: completePriceSummaryGroups,
                        choices: completePriceSummaryOptionChoices,
                        labelProperty: 'complete_price_summary_label',
                        keysInputName: 'complete_price_summary_field_keys[]',
                        labelsInputName: 'complete_price_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-complete-price-summary-choice-key',
                        rowDataAttribute: 'data-complete-price-summary-field-key',
                        sourceInputName: 'complete_price_summary_sources',
                        sourceProperty: 'complete_price_summary_option_id',
                        sourceDataAttribute: 'data-complete-price-summary-source-key',
                        removeClass: 'btn-remove-complete-price-summary-field',
                        emptyMessage: 'No Complete price items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'admin-detail-price') {
                    return {
                        isPreview: false,
                        isPrice: true,
                        isAdminOrderDetailPrice: true,
                        isPdf: false,
                        getKeys: function () { return adminOrderDetailPriceSummaryFieldKeys; },
                        setKeys: function (keys) { adminOrderDetailPriceSummaryFieldKeys = keys; },
                        container: adminOrderDetailPriceSummaryGroups,
                        choices: adminOrderDetailPriceSummaryOptionChoices,
                        labelProperty: 'admin_order_detail_price_summary_label',
                        keysInputName: 'admin_order_detail_price_summary_field_keys[]',
                        labelsInputName: 'admin_order_detail_price_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-admin-order-detail-price-summary-choice-key',
                        rowDataAttribute: 'data-admin-order-detail-price-summary-field-key',
                        sourceInputName: 'admin_order_detail_price_summary_sources',
                        sourceProperty: 'admin_order_detail_price_summary_option_id',
                        sourceDataAttribute: 'data-admin-order-detail-price-summary-source-key',
                        removeClass: 'btn-remove-admin-order-detail-price-summary-field',
                        emptyMessage: 'No Admin order detail price items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'admin-detail') {
                    return {
                        isPreview: false,
                        isPrice: false,
                        isAdminOrderDetail: true,
                        isPdf: false,
                        getKeys: function () { return adminOrderDetailSummaryFieldKeys; },
                        setKeys: function (keys) { adminOrderDetailSummaryFieldKeys = keys; },
                        container: adminOrderDetailSummaryGroups,
                        choices: adminOrderDetailSummaryOptionChoices,
                        labelProperty: 'admin_order_detail_summary_label',
                        keysInputName: 'admin_order_detail_summary_field_keys[]',
                        labelsInputName: 'admin_order_detail_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-admin-order-detail-summary-choice-key',
                        rowDataAttribute: 'data-admin-order-detail-summary-field-key',
                        removeClass: 'btn-remove-admin-order-detail-summary-field',
                        emptyMessage: 'No Admin order detail specification items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'pdf') {
                    return {
                        isPreview: false,
                        isPrice: false,
                        isPdf: true,
                        isCustom: true,
                        getKeys: function () { return pdfSummaryFieldKeys; },
                        setKeys: function (keys) { pdfSummaryFieldKeys = keys; },
                        container: pdfSummaryGroups,
                        choices: pdfSummaryOptionChoices,
                        labelProperty: 'pdf_summary_label',
                        keysInputName: 'pdf_summary_field_keys[]',
                        labelsInputName: 'pdf_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-pdf-summary-choice-key',
                        rowDataAttribute: 'data-pdf-summary-field-key',
                        removeClass: 'btn-remove-pdf-summary-field',
                        emptyMessage: 'No PDF specification items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'confirm') {
                    return {
                        isPreview: false,
                        isPrice: false,
                        isPdf: false,
                        isConfirm: true,
                        isCustom: true,
                        getKeys: function () { return confirmSummaryFieldKeys; },
                        setKeys: function (keys) { confirmSummaryFieldKeys = keys; },
                        container: confirmSummaryGroups,
                        choices: confirmSummaryOptionChoices,
                        labelProperty: 'confirm_summary_label',
                        keysInputName: 'confirm_summary_field_keys[]',
                        labelsInputName: 'confirm_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-confirm-summary-choice-key',
                        rowDataAttribute: 'data-confirm-summary-field-key',
                        removeClass: 'btn-remove-confirm-summary-field',
                        emptyMessage: 'No Confirm specification items yet. Select fields above or click Generate List.',
                    };
                }

                if (mode === 'complete') {
                    return {
                        isPreview: false,
                        isPrice: false,
                        isPdf: false,
                        isComplete: true,
                        isCustom: true,
                        getKeys: function () { return completeSummaryFieldKeys; },
                        setKeys: function (keys) { completeSummaryFieldKeys = keys; },
                        container: completeSummaryGroups,
                        choices: completeSummaryOptionChoices,
                        labelProperty: 'complete_summary_label',
                        keysInputName: 'complete_summary_field_keys[]',
                        labelsInputName: 'complete_summary_field_labels',
                        labelDataAttribute: 'data-summary-field-label-key',
                        choiceDataAttribute: 'data-complete-summary-choice-key',
                        rowDataAttribute: 'data-complete-summary-field-key',
                        removeClass: 'btn-remove-complete-summary-field',
                        emptyMessage: 'No Complete specification items yet. Select fields above or click Generate List.',
                    };
                }

                return {
                    isPreview: false,
                    isPrice: false,
                    isPdf: false,
                    getKeys: function () { return summaryFieldKeys; },
                    setKeys: function (keys) { summaryFieldKeys = keys; },
                    container: summaryGroups,
                    choices: summaryOptionChoices,
                    labelProperty: 'summary_label',
                    keysInputName: 'summary_field_keys[]',
                    labelsInputName: 'summary_field_labels',
                    labelDataAttribute: 'data-summary-field-label-key',
                    choiceDataAttribute: 'data-summary-choice-key',
                    rowDataAttribute: 'data-summary-field-key',
                    removeClass: 'btn-remove-summary-field',
                    emptyMessage: 'No option fields selected. Choose fields above or click Generate List.',
                };
            };

            const availableSummaryFields = function () {
                return selectedIds
                    .map(groupById)
                    .filter(Boolean)
                    .reduce(function (fields, group) {
                        if (group.display_type === 'switch' && group.options.length) {
                            group.options
                                .filter(function (option) { return option.is_selected !== false; })
                                .forEach(function (option) {
                                    fields.push(summaryFieldForKey('option-' + option.id));
                                });
                        } else {
                            fields.push(summaryFieldForKey('group-' + group.id));
                        }

                        return fields;
                    }, [])
                    .filter(Boolean);
            };

            const summaryChoicesForMode = function (mode) {
                const optionFields = availableSummaryFields();
                if (mode === 'pdf-price') {
                    return optionFields.filter(field => field.group.display_type !== 'quantity_input');
                }
                if (mode !== false) return optionFields;

                return optionFields.concat(previewSummaryFieldKeys
                    .filter(key => key.startsWith('preview-custom-'))
                    .map(summaryFieldForKey).filter(Boolean));
            };

            const renderOptionSummaryList = function (mode) {
                const config = summaryListConfig(mode);
                const customType = config.isPreview ? 'preview' : (config.isConfirm ? 'confirm' : (config.isComplete ? 'complete' : 'pdf'));
                captureSummaryLabels();
                const keys = config.getKeys().filter(function (fieldKey) {
                    const field = summaryFieldForKey(fieldKey);
                    if (!field) return false;
                    if (field.custom) return mode === false
                        ? previewSummaryFieldKeys.includes(fieldKey) && fieldKey.startsWith('preview-custom-')
                        : config.isCustom === true;

                    return selectedIds.includes(Number(field.group.id))
                        && (mode !== 'pdf-price' || field.group.display_type !== 'quantity_input')
                        && (!field.option || field.group.display_type === 'switch')
                        && (!field.option || field.option.is_selected !== false);
                });
                config.setKeys(keys);
                if (config.isPreview) {
                    renderOptionSummaryChoices(false);
                    renderOptionSummaryList(false);
                }

                if (!keys.length) {
                    config.container.innerHTML = '<div class="summary-empty">' + config.emptyMessage + '</div>';
                    return;
                }

                config.container.innerHTML = keys.map(function (fieldKey, index) {
                    const field = summaryFieldForKey(fieldKey);
                    if (!field) return '';
                    const inherited = mode === false && field.custom;
                    const itemName = inherited ? (field.custom.label || 'Custom Preview row') : field.custom
                        ? (config.isPreview ? 'Custom Preview row' : (config.isConfirm ? 'Custom Confirm row' : (config.isComplete ? 'Custom Complete row' : 'Custom PDF row')))
                        : (field.option ? field.option.option_name : field.group.group_name);
                    const itemCode = field.custom ? 'custom' : (field.option ? field.option.option_code : field.group.group_code);
                    const parentName = field.option ? field.group.group_name : '';
                    const defaultLabel = field.custom ? '' : (field.option ? field.option.option_name : field.group.group_name);
                    const currentLabel = field.custom
                        ? (field.custom.label || '')
                        : (field.option
                            ? (field.option[config.labelProperty] || field.option.option_name)
                            : (field.group[config.labelProperty] || field.group.group_name));
                    const labelValue = mode === 'pdf-price'
                        ? ((field.option ?? field.group)[config.labelProperty] ?? '')
                        : (field.custom || currentLabel !== defaultLabel ? currentLabel : '');
                    const customEditor = inherited
                        ? '<div class="text-break" style="white-space:pre-wrap">' + escapeHtml(field.custom.content || '') + '</div>'
                            + '<small class="text-muted">Edit in Preview summary (top).</small>'
                        : field.custom
                        ? '<label class="summary-label-editor summary-custom-editor">'
                            + '<span>Heading</span>'
                            + '<input type="text" name="' + customType + '_summary_custom_rows[' + escapeHtml(field.key) + '][label]" data-summary-field-label-key="' + escapeHtml(field.key) + '" data-' + customType + '-custom-label-key="' + escapeHtml(field.key) + '" value="' + escapeHtml(currentLabel) + '" placeholder="Heading" maxlength="255" required>'
                            + '</label>'
                            + '<label class="summary-label-editor summary-custom-editor">'
                            + '<span>Text</span>'
                            + '<textarea name="' + customType + '_summary_custom_rows[' + escapeHtml(field.key) + '][content]" data-' + customType + '-custom-content-key="' + escapeHtml(field.key) + '" rows="3" maxlength="5000" placeholder="' + (config.isPreview ? 'Text shown above the order steps' : (config.isConfirm ? 'Text shown on the Confirm page' : (config.isComplete ? 'Text shown on the Complete page' : 'Text shown in the PDF'))) + '">' + escapeHtml(field.custom.content || '') + '</textarea>'
                            + '</label>'
                        : '<label class="summary-label-editor">'
                            + '<span>Display name</span>'
                            + '<input type="text" name="' + config.labelsInputName + '[' + escapeHtml(field.key) + ']" ' + config.labelDataAttribute + '="' + escapeHtml(field.key) + '" value="' + escapeHtml(labelValue) + '" placeholder="' + escapeHtml(defaultLabel) + '" maxlength="255">'
                            + '</label>';
                    const priceSourceEditor = config.sourceInputName && !field.custom
                        ? '<label class="summary-label-editor">'
                            + '<span>Price source</span>'
                            + '<select name="' + config.sourceInputName + '[' + escapeHtml(field.key) + ']" ' + config.sourceDataAttribute + '="' + escapeHtml(field.key) + '" class="form-control form-control-sm" style="width:min(100%, 360px);">'
                            + '<option value="">Group total (all selected options)</option>'
                            + (field.group.options || []).map(function (option) {
                                const sourceValue = field.option && field.option[config.sourceProperty] !== null && field.option[config.sourceProperty] !== undefined
                                    ? Number(field.option[config.sourceProperty])
                                    : (field.option ? Number(field.option.id) : Number(field.group[config.sourceProperty] || 0));
                                return '<option value="' + escapeHtml(option.id) + '"' + (sourceValue === Number(option.id) ? ' selected' : '') + '>'
                                    + escapeHtml(option.option_name) + ' (' + escapeHtml(option.option_code) + ')'
                                    + '</option>';
                            }).join('')
                            + '</select>'
                            + '</label>'
                        : '';

                    return '<div class="summary-row" draggable="true" data-summary-field-key="' + escapeHtml(field.key) + '">'
                        + '<input type="hidden" name="' + config.keysInputName + '" value="' + escapeHtml(field.key) + '">'
                        + '<span class="summary-row-handle" title="Drag to reorder" aria-hidden="true">&#9776;</span>'
                        + '<span class="badge badge-light border">' + (index + 1) + '</span>'
                        + '<span class="summary-row-name">'
                        + '<strong>' + escapeHtml(itemName) + '</strong> <code class="small ml-1">' + escapeHtml(itemCode) + '</code>'
                        + (parentName ? '<small class="summary-row-parent">' + escapeHtml(parentName) + '</small>' : '')
                        + customEditor
                        + priceSourceEditor
                        + '</span>'
                        + '<button type="button" class="btn btn-sm btn-outline-danger ' + config.removeClass + '" data-summary-field-key="' + escapeHtml(field.key) + '">Remove</button>'
                        + '</div>';
                }).join('');

                config.container.querySelectorAll('.summary-row').forEach(function (row) {
                    bindOptionSummaryDragEvents(row, mode);
                });
                config.container.querySelectorAll('[' + config.labelDataAttribute + ']').forEach(function (input) {
                    input.addEventListener('input', function () {
                        const field = summaryFieldForKey(input.dataset.summaryFieldLabelKey);
                        if (!field) return;
                        if (field.custom) field.custom.label = input.value;
                        else if (field.option) field.option[config.labelProperty] = input.value;
                        else field.group[config.labelProperty] = input.value;
                        if (config.isPreview && field.custom) {
                            renderOptionSummaryChoices(false);
                            renderOptionSummaryList(false);
                        }
                    });
                });
                if (config.isCustom) {
                    const contentAttribute = 'data-' + customType + '-custom-content-key';
                    config.container.querySelectorAll('[' + contentAttribute + ']').forEach(function (input) {
                        input.addEventListener('input', function () {
                            const field = summaryFieldForKey(input.getAttribute(contentAttribute));
                            if (field?.custom) field.custom.content = input.value;
                            if (config.isPreview) renderOptionSummaryList(false);
                        });
                    });
                }
                config.container.querySelectorAll('.' + config.removeClass).forEach(function (button) {
                    button.addEventListener('click', function () {
                        config.setKeys(config.getKeys().filter(function (key) {
                            return key !== button.dataset.summaryFieldKey;
                        }));
                        renderOptionSummaryChoices(mode);
                        renderOptionSummaryList(mode);
                    });
                });
            };

            const summaryChoiceFilters = new WeakMap();
            const normalizeSummarySearch = value => value.normalize('NFKC').toLocaleLowerCase();
            const summaryChoiceSearchText = function (field) {
                if (field.custom) return normalizeSummarySearch([field.custom.label, field.custom.content, 'Custom Preview row'].join(' '));
                const names = [field.group.group_name, field.group.group_code, field.option?.option_name, field.option?.option_code];
                const labels = Object.entries(field.option ?? field.group)
                    .filter(([key, value]) => key.endsWith('summary_label') && typeof value === 'string')
                    .map(([, value]) => value);
                return normalizeSummarySearch([...names, ...labels, ...(summarySearchAliases[field.key] ?? [])].filter(Boolean).join(' '));
            };
            const applyDefaultSummaryLabel = function (field, config) {
                if (!field || field.custom) return;
                const target = field.option ?? field.group;
                const defaultLabel = summaryDefaultLabels[field.key]?.[config.labelProperty];
                if (target[config.labelProperty] == null && defaultLabel) {
                    target[config.labelProperty] = defaultLabel;
                }
            };
            const generatedSummaryFields = function (mode) {
                const config = summaryListConfig(mode);
                const selected = new Set(config.getKeys());
                return summaryChoicesForMode(mode).map(field => {
                    if (!selected.has(field.key)) applyDefaultSummaryLabel(field, config);
                    return field.key;
                });
            };
            const bindSummaryChoiceFilter = function (choices) {
                if (summaryChoiceFilters.has(choices)) return summaryChoiceFilters.get(choices);

                const input = document.createElement('input');
                input.type = 'search';
                input.className = 'summary-choice-search form-control form-control-sm';
                input.placeholder = 'Search by name, code, or display name…';
                input.setAttribute('aria-controls', choices.id);
                const sectionName = choices.closest('details')?.querySelector(':scope > summary .manage-options-accordion-title')?.textContent.trim();
                input.setAttribute('aria-label', sectionName ? 'Search fields for ' + sectionName : 'Search summary fields');
                choices.before(input);

                const empty = document.createElement('p');
                empty.className = 'summary-choice-no-results small text-muted mt-2 mb-0';
                empty.setAttribute('role', 'status');
                empty.textContent = 'No matching fields.';
                empty.hidden = true;
                choices.after(empty);

                const filter = function () {
                    const terms = normalizeSummarySearch(input.value.trim()).split(/\s+/).filter(Boolean);
                    const items = choices.querySelectorAll('.summary-option-choice');
                    let visible = 0;
                    items.forEach(item => {
                        const field = terms.length ? summaryFieldForKey(item.dataset.summarySearchKey) : null;
                        const searchText = field ? summaryChoiceSearchText(field) : '';
                        item.hidden = !terms.every(term => searchText.includes(term));
                        if (!item.hidden) visible++;
                    });
                    input.disabled = items.length === 0;
                    empty.hidden = items.length === 0 || visible > 0;
                };

                input.addEventListener('input', filter);
                input.addEventListener('keydown', event => {
                    if (event.key === 'Enter' && !event.isComposing) event.preventDefault();
                });
                summaryChoiceFilters.set(choices, filter);
                return filter;
            };

            const renderOptionSummaryChoices = function (mode) {
                const config = summaryListConfig(mode);
                if (!config.choices) return;
                const filter = bindSummaryChoiceFilter(config.choices);

                const fields = summaryChoicesForMode(mode);
                if (!fields.length) {
                    config.choices.innerHTML = '<div class="summary-empty">Add an Option Group first to choose summary fields.</div>';
                    filter();
                    return;
                }

                config.choices.innerHTML = fields.map(function (field) {
                    const itemName = field.custom ? (field.custom.label || 'Custom Preview row') : (field.option ? field.option.option_name : field.group.group_name);
                    const itemCode = field.custom ? 'custom' : (field.option ? field.option.option_code : field.group.group_code);
                    const parentName = field.option ? field.group.group_name : '';
                    const isChecked = config.getKeys().includes(field.key);

                    return '<label class="summary-option-choice" data-summary-search-key="' + escapeHtml(field.key) + '">'
                        + '<input type="checkbox" ' + config.choiceDataAttribute + '="' + escapeHtml(field.key) + '"' + (isChecked ? ' checked' : '') + '>'
                        + '<span class="summary-option-choice-content">'
                        + '<strong>' + escapeHtml(itemName) + ' <code class="small ml-1">' + escapeHtml(itemCode) + '</code></strong>'
                        + (parentName ? '<small>' + escapeHtml(parentName) + '</small>' : '')
                        + '</span>'
                        + '</label>';
                }).join('');
                filter();

                config.choices.querySelectorAll('[' + config.choiceDataAttribute + ']').forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        const fieldKey = checkbox.getAttribute(config.choiceDataAttribute);
                        const keys = config.getKeys();
                        if (checkbox.checked) {
                            if (!keys.includes(fieldKey)) {
                                applyDefaultSummaryLabel(summaryFieldForKey(fieldKey), config);
                                config.setKeys(keys.concat(fieldKey));
                            }
                        } else {
                            config.setKeys(keys.filter(function (key) { return key !== fieldKey; }));
                        }
                        renderOptionSummaryList(mode);
                    });
                });
            };

            const renderSummaryStepSelect = function () {
                if (!summaryStepSelect) return;

                if (!steps.some(function (step) { return step.key === summaryStepKey; })) {
                    summaryStepKey = steps[0]?.key || '';
                }

                summaryStepSelect.innerHTML = steps.map(function (step, index) {
                    return `<option value="${escapeHtml(step.key)}">Step ${index + 1}: ${escapeHtml(step.name)}</option>`;
                }).join('');
                summaryStepSelect.value = summaryStepKey;
            };

            const renderStepTabs = function () {
                stepTabs.innerHTML = steps.map(function (step, index) {
                    return `<button type="button" class="step-tab ${step.key === activeStepKey ? 'is-active' : ''}" data-step-key="${step.key}">
                        <strong>Step ${index + 1}</strong><small>${escapeHtml(step.name)} &middot; ${groupsForStep(step.key).length} group(s)</small>
                    </button>`;
                }).join('');

                stepTabs.querySelectorAll('.step-tab').forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        activeStepKey = tab.dataset.stepKey;
                        renderStepTabs();
                        assigned.querySelectorAll('.step-content').forEach(function (content) {
                            content.classList.toggle('is-active', content.dataset.stepKey === activeStepKey);
                        });
                    });
                });
            };

            const groupCard = function (group, step, index) {
                const expanded = expandedOptionGroups.has(String(group.id));
                const optionsId = `option-group-options-${group.id}`;
                const allSelected = group.options.every(option => option.is_selected);
                const stepOptions = steps.map(function (candidate) {
                    return `<option value="${candidate.key}" ${candidate.key === step.key ? 'selected' : ''}>${escapeHtml(candidate.name)}</option>`;
                }).join('');

                return `<section class="option-group-card${expanded ? ' is-expanded' : ''}" draggable="true" data-group-id="${group.id}" data-step-key="${step.key}">
                    <input type="hidden" name="option_group_ids[]" value="${group.id}">
                    <input type="hidden" name="option_group_steps[${group.id}]" value="${step.key}">
                    <input type="hidden" name="option_group_sort_orders[${group.id}]" value="${index + 1}">
                    <header class="option-group-header">
                        <button type="button" class="option-group-handle" title="Drag to reorder" aria-label="Drag to reorder">&#9776;</button>
                        <button type="button" class="option-group-title option-group-toggle" draggable="false" aria-expanded="${expanded}" aria-controls="${optionsId}">
                            <span><strong>${escapeHtml(group.group_name)}</strong><span class="option-group-meta"><code>${escapeHtml(group.group_code)}</code> &middot; ${group.options.length} option(s) ${groupFlags(group)}</span></span>
                        </button>
                        <div class="option-group-actions">
                            <select class="form-control form-control-sm move-step-select" data-group-id="${group.id}" aria-label="Move to Step">${stepOptions}</select>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-move-top" data-group-id="${group.id}" ${index === 0 ? 'disabled' : ''}>move to top</button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-group" data-group-id="${group.id}">remove</button>
                        </div>
                    </header>
                    <div id="${optionsId}" class="option-group-options" ${expanded ? '' : 'hidden'}>
                        ${group.display_type !== 'quantity_input' && group.options.length ? `<div class="mb-2"><button type="button" class="btn btn-sm btn-outline-primary btn-select-all-options" data-group-id="${group.id}">${allSelected ? 'Deselect all' : 'Select all'}</button></div>` : ''}
                        ${group.options.length && !['quantity_input', 'option_quantity'].includes(group.display_type) ? `<label class="small d-block mb-2"><input type="checkbox" name="save_option_order_defaults[${group.id}]" value="1" ${group.save_order_defaults ? 'checked' : ''}> Use this option order and Default selections for new products</label>` : ''}
                        ${window.OptionGroupPresets.panel(group)}
                        ${optionRows(group)}
                    </div>
                </section>`;
            };

            const setOptionGroupExpanded = function (card, expanded) {
                const id = card.dataset.groupId;
                if (expanded) expandedOptionGroups.add(id);
                else expandedOptionGroups.delete(id);
                card.classList.toggle('is-expanded', expanded);
                card.querySelector('.option-group-toggle').setAttribute('aria-expanded', String(expanded));
                card.querySelector('.option-group-options').hidden = !expanded;
            };

            assigned.addEventListener('click', function (event) {
                const toggle = event.target.closest('.option-group-toggle');
                if (toggle) {
                    setOptionGroupExpanded(toggle.closest('.option-group-card'), toggle.getAttribute('aria-expanded') !== 'true');
                    return;
                }

                const moveButton = event.target.closest('.btn-move-after-selected');
                if (!moveButton || moveButton.disabled) return;
                const row = moveButton.closest('.option-row');
                const groupId = Number(row.dataset.groupId);
                const optionId = Number(row.dataset.optionId);
                captureFormState();
                const options = groupById(groupId).options.filter(option => Number(option.id) !== optionId);
                const lastSelected = options.findLastIndex(option => option.is_selected);
                if (lastSelected === -1) return;

                const orderedIds = options.map(option => Number(option.id));
                orderedIds.splice(lastSelected + 1, 0, optionId);
                reorderGroupOptions(groupId, orderedIds);
                render();

                const movedRow = assigned.querySelector(`.option-row[data-group-id="${groupId}"][data-option-id="${optionId}"]`);
                movedRow.scrollIntoView({ block: 'center', inline: 'nearest' });
                movedRow.querySelector('.btn-move-after-selected').focus({ preventScroll: true });
            });

            assigned.addEventListener('change', function (event) {
                if (!event.target.matches('input[type="checkbox"][name^="option_ids["]')) return;
                const card = event.target.closest('.option-group-card');
                const button = card.querySelector('.btn-select-all-options');
                button.textContent = card.querySelector('input[name^="option_ids["]:not(:checked)')
                    ? 'Select all'
                    : 'Deselect all';
                const selectedCount = card.querySelectorAll('input[name^="option_ids["]:checked').length;
                card.querySelectorAll('.btn-move-after-selected').forEach(function (moveButton) {
                    const row = moveButton.closest('.option-row');
                    const checked = row.querySelector('input[name^="option_ids["]').checked;
                    moveButton.disabled = selectedCount <= Number(checked);
                });
            });

            let revealingInvalidOption = false;
            assigned.addEventListener('invalid', function (event) {
                const card = event.target.closest('.option-group-card');
                if (!card || revealingInvalidOption) return;
                revealingInvalidOption = true;
                queueMicrotask(() => { revealingInvalidOption = false; });
                activeStepKey = card.dataset.stepKey;
                renderStepTabs();
                assigned.querySelectorAll('.step-content').forEach(content => {
                    content.classList.toggle('is-active', content.dataset.stepKey === activeStepKey);
                });
                assigned.closest('.option-steps-accordion').open = true;
                setOptionGroupExpanded(card, true);
            }, true);

            assigned.addEventListener('change', function (event) {
                if (!event.target.matches('[data-option-quantity-setting="group_id"]')) return;
                captureFormState();
                const group = groupById(Number(event.target.closest('.option-group-card').dataset.groupId));
                group.option_quantity.none_option_id = '';
                render();
                assigned.querySelector(`[name="option_quantity_settings[${group.id}][group_id]"]`)?.focus();
            });

            const renderAssigned = function () {
                const stepInputs = steps.map(function (step) {
                    return `<input type="hidden" name="steps[${step.key}][key]" value="${step.key}"><input type="hidden" name="steps[${step.key}][id]" value="${step.id ?? ''}">`;
                }).join('');

                assigned.innerHTML = stepInputs + steps.map(function (step, stepIndex) {
                    const stepGroups = groupsForStep(step.key);
                    const cards = stepGroups.length
                        ? stepGroups.map(function (group, index) { return groupCard(group, step, index); }).join('')
                        : '<div class="empty-options">Select an Option Group from the right-hand list to add it to this Step.</div>';
                    return `<section class="step-content ${step.key === activeStepKey ? 'is-active' : ''}" data-step-key="${step.key}">
                        <header class="step-content-header">
                            <label for="step-name-${step.key}">Step ${stepIndex + 1} name</label>
                            <input id="step-name-${step.key}" data-step-name="${step.key}" name="steps[${step.key}][name]" type="text" class="form-control step-name-input" value="${escapeHtml(step.name)}" maxlength="255" required>
                            <button type="button" class="btn btn-sm btn-outline-danger ml-auto btn-remove-step" data-step-key="${step.key}" ${steps.length === 1 ? 'disabled title="At least one Step is required"' : ''}>Remove Step</button>
                        </header>
                        <div class="step-content-body">${cards}</div>
                    </section>`;
                }).join('');

                assigned.querySelectorAll('.option-group-card').forEach(bindDragEvents);
                assigned.querySelectorAll('[data-option-quantity-setting="none_option_id"]').forEach(window.bindAdminSearchableSelect);
                assigned.querySelectorAll('.option-row').forEach(bindOptionDragEvents);
                assigned.querySelectorAll('.btn-select-all-options').forEach(function (button) {
                    button.addEventListener('click', function () {
                        captureFormState();
                        const group = groupById(Number(button.dataset.groupId));
                        if (!group) return;
                        const selectAll = !group.options.every(option => option.is_selected);
                        group.options.forEach(function (option) {
                            option.is_selected = selectAll;
                        });
                        render();
                        assigned.querySelector(`.btn-select-all-options[data-group-id="${group.id}"]`)?.focus();
                    });
                });
                assigned.querySelectorAll('.btn-remove-group').forEach(function (button) {
                    button.addEventListener('click', function () {
                        captureFormState();
                        const groupId = Number(button.dataset.groupId);
                        selectedIds = selectedIds.filter(function (id) { return Number(id) !== groupId; });
                        expandedOptionGroups.delete(String(groupId));
                        delete selectedGroupSteps[groupId];
                        render();
                    });
                });
                assigned.querySelectorAll('.btn-move-top').forEach(function (button) {
                    button.addEventListener('click', function () {
                        captureFormState();
                        const groupId = Number(button.dataset.groupId);
                        const stepKey = selectedGroupSteps[groupId];
                        const ids = groupsForStep(stepKey).map(function (group) { return Number(group.id); });
                        reorderStepGroups(stepKey, [groupId].concat(ids.filter(function (id) { return id !== groupId; })));
                        render();
                    });
                });
                assigned.querySelectorAll('.move-step-select').forEach(function (select) {
                    select.addEventListener('change', function () {
                        captureFormState();
                        selectedGroupSteps[Number(select.dataset.groupId)] = select.value;
                        activeStepKey = select.value;
                        render();
                    });
                });
                assigned.querySelectorAll('.btn-remove-step:not(:disabled)').forEach(function (button) {
                    button.addEventListener('click', function () {
                        captureFormState();
                        const removedKey = button.dataset.stepKey;
                        const destination = steps.find(function (step) { return step.key !== removedKey; });
                        groupsForStep(removedKey).forEach(function (group) { selectedGroupSteps[group.id] = destination.key; });
                        if (summaryStepKey === removedKey) summaryStepKey = destination.key;
                        steps = steps.filter(function (step) { return step.key !== removedKey; });
                        activeStepKey = destination.key;
                        render();
                    });
                });
            };

            const renderAvailable = function () {
                const keyword = search.value.trim().toLowerCase();
                const groupsToShow = groups.filter(function (group) {
                    return group.is_active && `${group.group_code} ${group.group_name}`.toLowerCase().includes(keyword);
                });
                available.innerHTML = groupsToShow.length
                    ? groupsToShow.map(function (group) {
                        const isSelected = selectedIds.includes(Number(group.id));
                        return `<button type="button" class="available-group" data-group-id="${group.id}" ${isSelected ? 'disabled' : ''}><strong>${escapeHtml(group.group_name)}</strong><small><code>${escapeHtml(group.group_code)}</code> &middot; ${group.options.length} option(s)${isSelected ? ' &middot; Added' : ''}</small></button>`;
                    }).join('')
                    : '<p class="text-muted small p-2 mb-0">No Option Groups found.</p>';
                available.querySelectorAll('.available-group:not(:disabled)').forEach(function (button) {
                    button.addEventListener('click', function () {
                        captureFormState();
                        const groupId = Number(button.dataset.groupId);
                        selectedIds.push(groupId);
                        selectedGroupSteps[groupId] = activeStepKey;
                        render();
                    });
                });
            };

            const bindDragEvents = function (card) {
                card.addEventListener('dragstart', function () {
                    draggingId = Number(card.dataset.groupId);
                    card.classList.add('is-dragging');
                });
                card.addEventListener('dragend', function () {
                    draggingId = null;
                    card.classList.remove('is-dragging');
                });
                card.addEventListener('dragover', function (event) { event.preventDefault(); });
                card.addEventListener('drop', function (event) {
                    event.preventDefault();
                    const targetId = Number(card.dataset.groupId);
                    const stepKey = card.dataset.stepKey;
                    if (!draggingId || draggingId === targetId || selectedGroupSteps[draggingId] !== stepKey) return;
                    captureFormState();
                    const ids = groupsForStep(stepKey).map(function (group) { return Number(group.id); });
                    const from = ids.indexOf(draggingId);
                    const to = ids.indexOf(targetId);
                    ids.splice(from, 1);
                    ids.splice(to, 0, draggingId);
                    reorderStepGroups(stepKey, ids);
                    render();
                });
            };

            const bindOptionDragEvents = function (row) {
                row.addEventListener('dragstart', function (event) {
                    draggingOption = {
                        groupId: Number(row.dataset.groupId),
                        optionId: Number(row.dataset.optionId),
                    };
                    optionDropPlaceholder = document.createElement('div');
                    optionDropPlaceholder.className = 'option-row-placeholder';
                    event.stopPropagation();
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', function () {
                    draggingOption = null;
                    optionDropPlaceholder?.remove();
                    optionDropPlaceholder = null;
                    row.classList.remove('is-dragging');
                });
                row.addEventListener('dragover', function (event) {
                    if (!draggingOption || draggingOption.groupId !== Number(row.dataset.groupId)) return;
                    event.preventDefault();
                    event.stopPropagation();
                    if (draggingOption.optionId === Number(row.dataset.optionId)) return;

                    const bounds = row.getBoundingClientRect();
                    const insertAfter = event.clientY > bounds.top + (bounds.height / 2);
                    row.parentElement.insertBefore(optionDropPlaceholder, insertAfter ? row.nextSibling : row);
                    requestAnimationFrame(function () { optionDropPlaceholder?.classList.add('is-visible'); });
                });
                row.addEventListener('drop', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    const targetGroupId = Number(row.dataset.groupId);
                    const targetOptionId = Number(row.dataset.optionId);
                    if (!draggingOption || draggingOption.groupId !== targetGroupId || draggingOption.optionId === targetOptionId) return;

                    captureFormState();
                    const group = groupById(targetGroupId);
                    const optionIds = group.options
                        .map(function (option) { return Number(option.id); })
                        .filter(function (optionId) { return optionId !== draggingOption.optionId; });
                    const nextRow = Array.from(row.parentElement.children)
                        .slice(Array.from(row.parentElement.children).indexOf(optionDropPlaceholder) + 1)
                        .find(function (element) {
                            return element.classList.contains('option-row')
                                && Number(element.dataset.optionId) !== draggingOption.optionId;
                        });
                    const insertAt = nextRow ? optionIds.indexOf(Number(nextRow.dataset.optionId)) : optionIds.length;
                    optionIds.splice(insertAt, 0, draggingOption.optionId);
                    reorderGroupOptions(targetGroupId, optionIds);
                    optionDropPlaceholder?.remove();
                    optionDropPlaceholder = null;
                    render();
                });
            };

            const bindSummaryDragEvents = function (row) {
                row.addEventListener('dragstart', function (event) {
                    draggingSummaryId = Number(row.dataset.summaryGroupId);
                    event.stopPropagation();
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', function () {
                    draggingSummaryId = null;
                    row.classList.remove('is-dragging');
                });
                row.addEventListener('dragover', function (event) {
                    if (draggingSummaryId && draggingSummaryId !== Number(row.dataset.summaryGroupId)) event.preventDefault();
                });
                row.addEventListener('drop', function (event) {
                    event.preventDefault();
                    const targetId = Number(row.dataset.summaryGroupId);
                    if (!draggingSummaryId || draggingSummaryId === targetId) return;
                    const from = summaryGroupIds.indexOf(draggingSummaryId);
                    const targetIndex = summaryGroupIds.indexOf(targetId);
                    const insertAfter = event.clientY > row.getBoundingClientRect().top + (row.getBoundingClientRect().height / 2);
                    summaryGroupIds.splice(from, 1);
                    const insertAt = targetIndex - (from < targetIndex ? 1 : 0) + (insertAfter ? 1 : 0);
                    summaryGroupIds.splice(insertAt, 0, draggingSummaryId);
                    renderSummary();
                });
            };

            const bindPreviewSummaryDragEvents = function (row) {
                row.addEventListener('dragstart', function (event) {
                    draggingPreviewSummaryId = Number(row.dataset.previewSummaryGroupId);
                    event.stopPropagation();
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', function () {
                    draggingPreviewSummaryId = null;
                    row.classList.remove('is-dragging');
                });
                row.addEventListener('dragover', function (event) {
                    if (draggingPreviewSummaryId && draggingPreviewSummaryId !== Number(row.dataset.previewSummaryGroupId)) event.preventDefault();
                });
                row.addEventListener('drop', function (event) {
                    event.preventDefault();
                    const targetId = Number(row.dataset.previewSummaryGroupId);
                    if (!draggingPreviewSummaryId || draggingPreviewSummaryId === targetId) return;
                    const from = previewSummaryGroupIds.indexOf(draggingPreviewSummaryId);
                    const targetIndex = previewSummaryGroupIds.indexOf(targetId);
                    const insertAfter = event.clientY > row.getBoundingClientRect().top + (row.getBoundingClientRect().height / 2);
                    previewSummaryGroupIds.splice(from, 1);
                    const insertAt = targetIndex - (from < targetIndex ? 1 : 0) + (insertAfter ? 1 : 0);
                    previewSummaryGroupIds.splice(insertAt, 0, draggingPreviewSummaryId);
                    renderPreviewSummary();
                });
            };

            const bindOptionSummaryDragEvents = function (row, mode) {
                const isPreview = mode === true || mode === 'preview';
                const isPrice = mode === 'price';
                const isConfirmPrice = mode === 'confirm-price';
                const isCompletePrice = mode === 'complete-price';
                const isAdminOrderDetailPrice = mode === 'admin-detail-price';
                const isAdminOrderDetail = mode === 'admin-detail';
                const isPdf = mode === 'pdf';
                const isConfirm = mode === 'confirm';
                const isComplete = mode === 'complete';
                const getDraggingKey = function () {
                    if (isPreview) return draggingPreviewSummaryKey;
                    if (isCompletePrice) return draggingCompletePriceSummaryKey;
                    if (isAdminOrderDetailPrice) return draggingAdminOrderDetailPriceSummaryKey;
                    if (isAdminOrderDetail) return draggingAdminOrderDetailSummaryKey;
                    if (isConfirmPrice) return draggingConfirmPriceSummaryKey;
                    if (isPrice) return draggingPriceSummaryKey;
                    if (mode === 'pdf-price') return draggingPdfPriceSummaryKey;
                    if (isPdf) return draggingPdfSummaryKey;
                    if (isComplete) return draggingCompleteSummaryKey;
                    if (isConfirm) return draggingConfirmSummaryKey;
                    return draggingSummaryKey;
                };
                const setDraggingKey = function (value) {
                    if (isPreview) draggingPreviewSummaryKey = value;
                    else if (isCompletePrice) draggingCompletePriceSummaryKey = value;
                    else if (isAdminOrderDetailPrice) draggingAdminOrderDetailPriceSummaryKey = value;
                    else if (isAdminOrderDetail) draggingAdminOrderDetailSummaryKey = value;
                    else if (isConfirmPrice) draggingConfirmPriceSummaryKey = value;
                    else if (isPrice) draggingPriceSummaryKey = value;
                    else if (mode === 'pdf-price') draggingPdfPriceSummaryKey = value;
                    else if (isPdf) draggingPdfSummaryKey = value;
                    else if (isComplete) draggingCompleteSummaryKey = value;
                    else if (isConfirm) draggingConfirmSummaryKey = value;
                    else draggingSummaryKey = value;
                };

                row.addEventListener('dragstart', function (event) {
                    setDraggingKey(row.dataset.summaryFieldKey);
                    event.stopPropagation();
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', function () {
                    setDraggingKey(null);
                    row.classList.remove('is-dragging');
                });
                row.addEventListener('dragover', function (event) {
                    const draggingKey = getDraggingKey();
                    if (draggingKey && draggingKey !== row.dataset.summaryFieldKey) event.preventDefault();
                });
                row.addEventListener('drop', function (event) {
                    event.preventDefault();
                    const draggingKey = getDraggingKey();
                    const targetKey = row.dataset.summaryFieldKey;
                    if (!draggingKey || draggingKey === targetKey) return;

                    const config = summaryListConfig(mode);
                    const keys = config.getKeys();
                    const from = keys.indexOf(draggingKey);
                    const targetIndex = keys.indexOf(targetKey);
                    if (from < 0 || targetIndex < 0) return;

                    const insertAfter = event.clientY > row.getBoundingClientRect().top + (row.getBoundingClientRect().height / 2);
                    keys.splice(from, 1);
                    const insertAt = targetIndex - (from < targetIndex ? 1 : 0) + (insertAfter ? 1 : 0);
                    keys.splice(insertAt, 0, draggingKey);
                    config.setKeys(keys);
                    renderOptionSummaryList(mode);
                });
            };

            const render = function () {
                renderStepTabs();
                renderAssigned();
                renderAvailable();
                renderSummaryStepSelect();
                renderOptionSummaryChoices(true);
                renderOptionSummaryChoices(false);
                renderOptionSummaryChoices('price');
                renderOptionSummaryChoices('confirm-price');
                renderOptionSummaryChoices('complete-price');
                renderOptionSummaryChoices('admin-detail');
                renderOptionSummaryChoices('admin-detail-price');
                renderOptionSummaryChoices('pdf');
                renderOptionSummaryChoices('pdf-price');
                renderOptionSummaryChoices('confirm');
                renderOptionSummaryChoices('complete');
                renderOptionSummaryList(true);
                renderOptionSummaryList(false);
                renderOptionSummaryList('price');
                renderOptionSummaryList('confirm-price');
                renderOptionSummaryList('complete-price');
                renderOptionSummaryList('admin-detail');
                renderOptionSummaryList('admin-detail-price');
                renderOptionSummaryList('pdf');
                renderOptionSummaryList('pdf-price');
                renderOptionSummaryList('confirm');
                renderOptionSummaryList('complete');
                window.OptionGroupPresets.bind({groups, capture: captureFormState, render});
            };

            pdfPriceSummaryFields.forEach(field => {
                const choice = summaryFieldForKey(field.key);
                const target = choice?.option ?? choice?.group;
                if (target) target.pdf_price_summary_label = field.label;
            });
            pdfPriceSummaryMode.addEventListener('change', function () {
                document.getElementById('pdf-price-summary-editor').hidden = this.value !== 'custom';
            });
            document.getElementById('generate-pdf-price-summary').addEventListener('click', function () {
                pdfPriceSummaryFieldKeys = generatedSummaryFields('pdf-price');
                renderOptionSummaryChoices('pdf-price');
                renderOptionSummaryList('pdf-price');
            });

            document.getElementById('add-step').addEventListener('click', function () {
                captureFormState();
                activeStepKey = newStep();
                render();
            });
            search.addEventListener('input', renderAvailable);
            summaryStepSelect?.addEventListener('change', function () {
                summaryStepKey = summaryStepSelect.value;
            });
            document.getElementById('generate-preview-summary').addEventListener('click', function () {
                captureFormState();
                const customKeys = previewSummaryFieldKeys.filter(key => key.startsWith('preview-custom-'));
                previewSummaryFieldKeys = generatedSummaryFields(true).concat(customKeys);
                renderOptionSummaryChoices(true);
                renderOptionSummaryList(true);
            });
            document.getElementById('add-preview-custom-row').addEventListener('click', function () {
                captureFormState();
                const key = 'preview-custom-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                previewSummaryCustomRows.push({key, label: '', content: ''});
                previewSummaryFieldKeys.push(key);
                summaryFieldKeys.push(key);
                renderOptionSummaryList(true);
                previewSummaryGroups.querySelector('[data-preview-custom-label-key="' + key + '"]')?.focus();
            });
            document.getElementById('generate-summary').addEventListener('click', function () {
                captureFormState();
                summaryFieldKeys = generatedSummaryFields(false);
                renderOptionSummaryChoices(false);
                renderOptionSummaryList(false);
            });
            document.getElementById('generate-price-summary').addEventListener('click', function () {
                captureFormState();
                priceSummaryFieldKeys = generatedSummaryFields('price');
                renderOptionSummaryChoices('price');
                renderOptionSummaryList('price');
            });
            document.getElementById('generate-confirm-price-summary').addEventListener('click', function () {
                captureFormState();
                confirmPriceSummaryFieldKeys = generatedSummaryFields('confirm-price');
                renderOptionSummaryChoices('confirm-price');
                renderOptionSummaryList('confirm-price');
            });
            document.getElementById('generate-complete-price-summary').addEventListener('click', function () {
                captureFormState();
                completePriceSummaryFieldKeys = generatedSummaryFields('complete-price');
                renderOptionSummaryChoices('complete-price');
                renderOptionSummaryList('complete-price');
            });
            document.getElementById('generate-admin-order-detail-summary').addEventListener('click', function () {
                captureFormState();
                adminOrderDetailSummaryFieldKeys = generatedSummaryFields('admin-detail');
                renderOptionSummaryChoices('admin-detail');
                renderOptionSummaryList('admin-detail');
            });
            document.getElementById('generate-admin-order-detail-price-summary').addEventListener('click', function () {
                captureFormState();
                adminOrderDetailPriceSummaryFieldKeys = generatedSummaryFields('admin-detail-price');
                renderOptionSummaryChoices('admin-detail-price');
                renderOptionSummaryList('admin-detail-price');
            });
            document.getElementById('generate-pdf-summary').addEventListener('click', function () {
                captureFormState();
                const customKeys = pdfSummaryFieldKeys.filter(function (fieldKey) {
                    return String(fieldKey).startsWith('custom-');
                });
                pdfSummaryFieldKeys = generatedSummaryFields('pdf').concat(customKeys);
                renderOptionSummaryChoices('pdf');
                renderOptionSummaryList('pdf');
            });
            document.getElementById('add-pdf-custom-row').addEventListener('click', function () {
                captureFormState();
                const customKey = 'custom-new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                pdfSummaryCustomRows.push({ id: null, key: customKey, label: '', content: '', sort_order: 0 });
                pdfSummaryFieldKeys = pdfSummaryFieldKeys.concat(customKey);
                renderOptionSummaryList('pdf');
                window.requestAnimationFrame(function () {
                    pdfSummaryGroups.querySelector('[data-pdf-custom-label-key="' + customKey + '"]')?.focus();
                });
            });
            document.getElementById('generate-confirm-summary').addEventListener('click', function () {
                captureFormState();
                const customKeys = confirmSummaryFieldKeys.filter(function (fieldKey) {
                    return String(fieldKey).startsWith('confirm-custom-');
                });
                confirmSummaryFieldKeys = generatedSummaryFields('confirm').concat(customKeys);
                renderOptionSummaryChoices('confirm');
                renderOptionSummaryList('confirm');
            });
            document.getElementById('add-confirm-custom-row').addEventListener('click', function () {
                captureFormState();
                const customKey = 'confirm-custom-new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                confirmSummaryCustomRows.push({ id: null, key: customKey, label: '', content: '', sort_order: 0 });
                confirmSummaryFieldKeys = confirmSummaryFieldKeys.concat(customKey);
                renderOptionSummaryList('confirm');
                window.requestAnimationFrame(function () {
                    confirmSummaryGroups.querySelector('[data-confirm-custom-label-key="' + customKey + '"]')?.focus();
                });
            });
            document.getElementById('generate-complete-summary').addEventListener('click', function () {
                captureFormState();
                const customKeys = completeSummaryFieldKeys.filter(function (fieldKey) {
                    return String(fieldKey).startsWith('complete-custom-');
                });
                completeSummaryFieldKeys = generatedSummaryFields('complete').concat(customKeys);
                renderOptionSummaryChoices('complete');
                renderOptionSummaryList('complete');
            });
            document.getElementById('add-complete-custom-row').addEventListener('click', function () {
                captureFormState();
                const customKey = 'complete-custom-new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                completeSummaryCustomRows.push({ id: null, key: customKey, label: '', content: '', sort_order: 0 });
                completeSummaryFieldKeys = completeSummaryFieldKeys.concat(customKey);
                renderOptionSummaryList('complete');
                window.requestAnimationFrame(function () {
                    completeSummaryGroups.querySelector('[data-complete-custom-label-key="' + customKey + '"]')?.focus();
                });
            });
            render();
        });
    </script>
@endpush
