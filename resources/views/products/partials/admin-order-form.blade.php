@php
    $pricesExcludeTax = ($orderPricing['price_display_type'] ?? null) === 'without_tax';
    $usesCart = $product->order_flow === 'cart';
    $cartEditId = $usesCart && is_string(request()->query('cart_item')) && \Illuminate\Support\Str::isUuid(request()->query('cart_item'))
        ? request()->query('cart_item') : null;
    $cartEdit = $cartEditId ? session('configured_cart.items.'.$cartEditId) : null;
    if (($cartEdit['product_id'] ?? null) !== $product->id) {
        $cartEdit = null;
        $cartEditId = null;
    }
    $cartItemId = $usesCart ? ($cartEditId ?? old('item_id', (string) \Illuminate\Support\Str::uuid())) : null;
    $previousSelectedOptionIds = old('selected_option_ids', $cartEdit['selected_option_ids'] ?? null);
    $hasPreviousSelectedOptionIds = is_array($previousSelectedOptionIds);
    $previousSelectedOptionIds = collect($previousSelectedOptionIds ?? [])
        ->map(static fn ($id): int => (int) $id)
        ->all();
@endphp

<style>
    /* Shared order-form foundations; product-specific legacy CSS may not be loaded. */
    #order-form.admin-configured-order-form .step-container { display: flex; justify-content: space-between; padding-bottom: 10px; }
    #order-form.admin-configured-order-form .step-box { width: 33%; }
    #order-form.admin-configured-order-form .step-box:not(.step-list) span { width: 100%; line-height: 1.5; }
    #order-form.admin-configured-order-form .step-list { width: 100%; }
    #order-form.admin-configured-order-form .step-box img { width: 100%; height: auto; max-width: 135px; }
    #order-form.admin-configured-order-form .step-box .table_rubber td:nth-child(odd) { width: 45%; }
    #order-form.admin-configured-order-form .step-total { display: grid; text-align: right; }
    #order-form.admin-configured-order-form .total-price { font-size: 26px; font-weight: 700; color: #d90000; }
    #order-form.admin-configured-order-form .prd_total { font-size: 34px; }
    #order-form.admin-configured-order-form .part-container { display: grid; width: 100%; }
    #order-form.admin-configured-order-form .part-content { display: grid; width: 99%; border: 2px solid #f0f0f0; margin: 10px 0; border-radius: 5px; }
    #order-form.admin-configured-order-form label.part-name { display: flex; position: relative; align-items: center; padding: 10px 10px 10px 45px; vertical-align: middle; user-select: none; cursor: pointer; }
    #order-form.admin-configured-order-form .part-name input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; cursor: pointer; }
    #order-form.admin-configured-order-form .checkmark { position: absolute; top: 5px; left: 5px; width: 25px; height: 25px; background: #fff; border: 1px solid lightgray; border-radius: 50%; }
    #order-form.admin-configured-order-form .checkmark::after { content: ''; position: absolute; display: none; top: 2px; left: 2px; width: 21px; height: 21px; border: 0; border-radius: 50%; background: #f7b516; transform: none; }
    #order-form.admin-configured-order-form .part-name:hover input[type="radio"] ~ .checkmark { background: #eee; }
    #order-form.admin-configured-order-form .part-name input[type="radio"]:checked ~ .checkmark { background: #fff; }
    #order-form.admin-configured-order-form .part-name input[type="radio"]:checked ~ .checkmark::after { display: block; }
    #order-form.admin-configured-order-form .part-name input[type="radio"]:focus-visible ~ .checkmark { outline: 2px solid #1e90ff; outline-offset: 2px; }
    #order-form.admin-configured-order-form .btn-back,
    #order-form.admin-configured-order-form .btn-next { width: 35%; padding: 12px 0; border-radius: 5px; background: #1e6077; color: #fff; }
    #order-form.admin-configured-order-form .btn-back { background: linear-gradient(to bottom, #f7f8fa, #e7e9ec); color: #000; border: 1px solid; }
    #order-form.admin-configured-order-form .fixed-contrainer { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; justify-content: space-between; height: 45px; background: #fff; }
    @media (max-width: 576px) {
        #order-form.admin-configured-order-form .step-box { width: 100%; }
        #order-form.admin-configured-order-form .step-container.line1 { display: inline-table; min-width: 96%; }
        #order-form.admin-configured-order-form .step-box:not(.step-list) { width: 100%; display: inherit; }
        #order-form.admin-configured-order-form .step-box.line2 { width: 50%; display: inline-block; }
        #order-form.admin-configured-order-form .total-price { font-size: 4vw; }
        #order-form.admin-configured-order-form .prd_total { font-size: 5vw; }
        #order-form.admin-configured-order-form .fixed-contrainer { top: 45px; }
    }
    #order-form.admin-configured-order-form .configured-option-description { margin: 5px 0 0; color: #281600; font-size: 13px; font-weight: 500; line-height: normal; overflow-wrap: anywhere; }
    #order-form.admin-configured-order-form .configured-option-description p { margin: 0; font-size: inherit; line-height: inherit; }
    #order-form.admin-configured-order-form .configured-option-description img { max-width: 100%; height: auto; }
    #order-form.admin-configured-order-form .configured-option-description figure.table { overflow-x: auto; }
    #order-form.admin-configured-order-form .configured-option-description table { width: 100%; border-collapse: collapse; }
    #order-form.admin-configured-order-form .configured-option-description td,
    #order-form.admin-configured-order-form .configured-option-description th { border: 1px solid #ccc; padding: 5px; }
    #order-form.admin-configured-order-form .configured-option-description .configured-help-button { display: inline; min-width: 0; margin: 0; padding: 0; border: 0; border-radius: 0; background: transparent; box-shadow: none; color: #00f; font: inherit; text-align: inherit; text-decoration: none; vertical-align: baseline; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-option-description .configured-help-button:hover { background: transparent; color: #00f; text-decoration: underline; }
    /* Keep the legacy order-form structure; only option values come from Admin. */
    #order-form.admin-configured-order-form { margin-top: 24px; }
    #order-form.admin-configured-order-form .configured-summary-table { width: 100%; border-collapse: collapse; }
    #order-form.admin-configured-order-form .configured-summary-table td { padding: 5px 12px; border: 1px solid #ddd; }
    #order-form.admin-configured-order-form .configured-summary-table td:first-child { width: 112px; background: #f3f3f3; text-align: center; }
    #order-form.admin-configured-order-form .configured-top-summary .configured-summary-table td { text-align: center; vertical-align: middle; }
    #order-form.admin-configured-order-form .configured-step-summary { margin: 0 0 20px; padding: 10px; border: 1px solid #d9d9d9; background: #fff; }
    #order-form.admin-configured-order-form .configured-step-summary .configured-summary-table { margin: 0; }
    #order-form.admin-configured-order-form .configured-top-summary:empty { display: none; }
    #order-form.admin-configured-order-form .configured-detailed-summary { margin: 24px 0 16px; }
    #order-form.admin-configured-order-form .configured-detailed-summary-columns { display: flex; align-items: flex-start; gap: 10px; }
    #order-form.admin-configured-order-form .configured-detailed-summary-column { flex: 1 1 0; min-width: 0; }
    #order-form.admin-configured-order-form .configured-detailed-summary-column > h3 { margin: 0 0 8px; text-align: center; }
    #order-form.admin-configured-order-form .configured-detail-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    #order-form.admin-configured-order-form .configured-detail-table td { padding: 4px 7px; border: 1px solid #4b7299; line-height: 1.25; }
    #order-form.admin-configured-order-form .configured-detail-table td:first-child { width: 34%; background: #f3f3f3; text-align: center; word-break: break-word; }
    #order-form.admin-configured-order-form .configured-price-table td:first-child { background: #429cf1; color: #fff; font-weight: 500; }
    #order-form.admin-configured-order-form .configured-price-table td:last-child { text-align: right; white-space: nowrap; }
    #order-form.admin-configured-order-form .configured-summary-image { width: 135px; height: 135px; object-fit: contain; }
    #order-form.admin-configured-order-form .configured-summary-image:not([src]) { visibility: hidden; }
    #order-form.admin-configured-order-form [data-configured-preview-image][src] {
        box-sizing: border-box;
        width: min(135px, calc(100% - 10px));
        height: auto;
        margin: 5px;
        border: 1px solid #d3d3d3;
        background: #fff;
        box-shadow: 1px 1px 5px #d3d3d3;
    }
    /* Match the original rubberstrap progress indicator. */
    #order-form.admin-configured-order-form .configured-step-list ul { display: flex; align-items: flex-start; justify-content: space-around; margin: auto !important; padding: 0; list-style: none; }
    #order-form.admin-configured-order-form .configured-step-list li { position: relative; display: inline-grid; width: 30%; color: #222; text-align: center; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-step-list li::after { position: absolute; top: 12px; left: -62%; z-index: -1; width: 110%; height: 4px; background-color: #ddd; content: ''; }
    #order-form.admin-configured-order-form .configured-step-list li:first-child::after { content: none; }
    #order-form.admin-configured-order-form .configured-step-list li.completed { color: #1e90ff; }
    #order-form.admin-configured-order-form .configured-step-list li.completed::after { background-color: #1e90ff; }
    #order-form.admin-configured-order-form .configured-step-list li.completed .configured-step-number { background: #1e90ff; color: #fff; }
    #order-form.admin-configured-order-form .configured-step-list li.active { color: #1e90ff; }
    #order-form.admin-configured-order-form .configured-step-list li.active::after { background-color: #1e90ff; }
    #order-form.admin-configured-order-form .configured-step-number { width: 25px; height: 25px; margin: auto; border: 2px solid #add8e6; border-radius: 15px; background: #fff; color: #222; line-height: 1.8; text-align: center; }
    #order-form.admin-configured-order-form .configured-step-list li.active .configured-step-number { background: #1e90ff; color: #fff; }
    #order-form.admin-configured-order-form .configured-step-label { display: block; margin-top: 10px; font-size: 12px; line-height: normal; vertical-align: top; }
    #order-form.admin-configured-order-form .configured-estimate-content { display: none; }
    #order-form.admin-configured-order-form .configured-estimate-content.active { display: block; }
    #order-form.admin-configured-order-form .configured-step-actions { display: flex; justify-content: space-around; margin: 10px auto 0; text-align: center; }
    #order-form.admin-configured-order-form .configured-step-actions[hidden],
    #order-form.admin-configured-order-form .configured-step-actions .btn[hidden] { display: none !important; }
    #order-form.admin-configured-order-form .configured-step-actions .btn { width: 35%; border: 0; cursor: pointer; font: inherit; }
    #order-form.admin-configured-order-form .configured-step-actions .btn-back { border: 1px solid #aaa; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final { align-items: stretch; justify-content: space-between; gap: 7px; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action { box-sizing: border-box; width: auto; min-width: 0; min-height: 50px; padding: 10px 6px; border: 1px solid transparent; border-radius: 3px; font-size: 14px; font-weight: 700; line-height: 1.4; white-space: nowrap; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--small { flex: 15 1 0; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--estimate { flex: 20 1 0; background: #6f7d89; color: #fff; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--order { flex: 30 1 0; background: #cc3f44; color: #fff; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--add-to-cart { background: #00A301; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--clear { border-color: #111; background: #fff; color: #111; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--edit { border-color: #111; background: linear-gradient(to bottom, #f7f8fa, #e7e9ec); color: #111; }
    #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action:hover { opacity: .78; }
    #order-form.admin-configured-order-form .configured-customer-details { margin: 18px auto 0; text-align: center; }
    #order-form.admin-configured-order-form .configured-customer-details[hidden] { display: none !important; }
    #order-form.admin-configured-order-form .configured-customer-table { width: 100%; border-collapse: collapse; background: #f3f3f3; }
    #order-form.admin-configured-order-form .configured-customer-table td { padding: 2px 4px; border: 1px solid #ddd; line-height: 1.25; }
    #order-form.admin-configured-order-form .configured-customer-table .configured-customer-label { width: 30%; text-align: center; white-space: nowrap; }
    #order-form.admin-configured-order-form .configured-customer-table .configured-customer-field { background: #fff; text-align: left; }
    #order-form.admin-configured-order-form .configured-customer-table input { box-sizing: border-box; width: 100%; height: 22px; padding: 1px 5px; border: 1px solid #777; border-radius: 1px; background: #fff; font: inherit; }
    #order-form.admin-configured-order-form .configured-customer-postal { display: grid; gap: 2px; }
    #order-form.admin-configured-order-form .configured-customer-postal button {  height: 24px; padding: 1px 5px; border: 1px solid #777; border-radius: 1px; background: #eee; color: #111; cursor: pointer; font: inherit; }
    #order-form.admin-configured-order-form .configured-customer-postal button:hover { background: #e2e2e2; }
    #order-form.admin-configured-order-form .configured-customer-error { display: block; min-height: 0; color: #f00; line-height: 1.35; }
    #order-form.admin-configured-order-form .configured-customer-error:empty { display: none; }
    #order-form.admin-configured-order-form .configured-customer-submit { width: 254px; max-width: 100%; height: 34px; margin: 10px auto 0; border: 1px solid #777; border-radius: 2px; background: #eee; color: #f00; cursor: pointer; font: inherit; }
    #order-form.admin-configured-order-form .configured-customer-submit:hover { background: #e2e2e2; }
    #order-form.admin-configured-order-form .configured-customer-note { margin: 3px 0 0; color: #111; line-height: 1.35; }
    #order-form.admin-configured-order-form .configured-option-group { margin-bottom: 20px; }
    #order-form.admin-configured-order-form .is-configured-hidden { display: none !important; }
    #order-form.admin-configured-order-form .is-configured-locked :is(.part-name, .configured-image-choice, .configured-button-choice) {
        opacity: .52;
        cursor: not-allowed;
    }
    #order-form.admin-configured-order-form .configured-quantity-input .part-content { box-sizing: border-box; width: 100%; margin: 0; }
    #order-form.admin-configured-order-form .configured-quantity-input .part-name { gap: 16px; padding: 10px; cursor: default; }
    #order-form.admin-configured-order-form .configured-quantity-label { flex: 0 0 auto; line-height: 1.5; }
    #order-form.admin-configured-order-form .configured-quantity-label br { display: none; }
    #order-form.admin-configured-order-form .configured-quantity-input input[type="number"] { box-sizing: border-box; flex: 0 1 210px; width: 210px; max-width: 100%; min-width: 0; height: 32px; margin: 0; padding: 3px 7px; border: 1px solid #555; border-radius: 2px; background: #fff; color: #281600; font: inherit; text-align: right; }
    #order-form.admin-configured-order-form .configured-quantity-guidance { margin: 0 10px 6px; color: #f00; font-size: 13px; line-height: 1.5; }
    #order-form.admin-configured-order-form .configured-quantity-input input[type="number"]:read-only { background-color: #f3f4f6; color: #555; cursor: not-allowed; }
    #order-form.admin-configured-order-form .configured-option-quantity input[type="number"] { flex-basis: 33%; width: 33%; min-width: 6rem; }
    #order-form.admin-configured-order-form .configured-quantity-error { display: block; margin: 5px 0 0 12px; color: #c00; }
    #order-form.admin-configured-order-form .configured-option-heading h3 { margin: 0; padding: 0; color: #281600; font-size: 16px; font-weight: 500; line-height: normal; }
    #order-form.admin-configured-order-form label.part-name { color: #281600; font-size: 16px; font-weight: 400; line-height: normal; }
    #order-form.admin-configured-order-form .configured-help-button { display: block; min-width: 58px; margin: 5px 0 8px; padding: 3px 10px; border: 1px solid #c8c8c8; border-radius: 3px; background: #fff; color: #333; font-size: 13px; line-height: 1.35; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-help-button:hover { border-color: #999; background: #f5f5f5; }
    #order-form.admin-configured-order-form .configured-option-help { margin: 0; color: #111; font-size: 14px; line-height: 1.8; white-space: normal; }
    #order-form.admin-configured-order-form .configured-option-help::after { display: block; clear: both; content: ''; }
    #order-form.admin-configured-order-form .configured-option-help > :first-child { margin-top: 0; }
    #order-form.admin-configured-order-form .configured-option-help h1,
    #order-form.admin-configured-order-form .configured-option-help h2,
    #order-form.admin-configured-order-form .configured-option-help h3,
    #order-form.admin-configured-order-form .configured-option-help h4,
    #order-form.admin-configured-order-form .configured-option-help h5,
    #order-form.admin-configured-order-form .configured-option-help h6 { margin: 0 0 10px; line-height: 1.35; }
    #order-form.admin-configured-order-form .configured-option-help p { margin: 0 0 8px; }
    #order-form.admin-configured-order-form .configured-option-help figure.image { box-sizing: border-box; max-width: 100%; margin: 0 0 8px; }
    #order-form.admin-configured-order-form .configured-option-help figure.image img { display: block; max-width: 100%; height: auto; }
    #order-form.admin-configured-order-form .configured-option-help figure.image.image-style-align-left,
    #order-form.admin-configured-order-form .configured-option-help figure.image.image-style-wrap-text { float: left; margin: 0 25px 8px 0; }
    #order-form.admin-configured-order-form .configured-option-help figure.image.image-style-align-right,
    #order-form.admin-configured-order-form .configured-option-help figure.image.image-style-break-text { float: right; margin: 0 0 8px 25px; }
    #order-form.admin-configured-order-form .configured-option-help figure.horizontal-line { clear: both; margin: 20px 0; }
    #order-form.admin-configured-order-form .configured-option-help figure.horizontal-line hr,
    #order-form.admin-configured-order-form .configured-option-help hr { clear: both; margin: 0; border: 0; border-top: 1px solid #d0d0d0; }
    #order-form.admin-configured-order-form .configured-required { margin-left: 7px; color: #e60000; font-size: 12px; }
    #order-form.admin-configured-order-form .configured-option-remark { margin: 8px 0 0; color: #e60000; font-size: 13px; line-height: 1.45; white-space: pre-line; }
    #order-form.admin-configured-order-form .configured-option-shell { min-width: 0; }
    #order-form.admin-configured-order-form .configured-option-disable-text { display: flex; align-items: flex-start; gap: 10px; margin: 8px 0 0; padding: 0 4px; color: #e60000; font-size: 13px; line-height: 1.35; }
    #order-form.admin-configured-order-form .configured-option-disable-text[hidden] { display: none !important; }
    #order-form.admin-configured-order-form .configured-option-disable-indicator { flex: 0 0 20px; width: 20px; height: 20px; margin-top: 1px; border-radius: 50%; background: #d71920; box-shadow: 0 0 0 0 rgba(215, 25, 32, .4); content: ''; animation: configured-disable-pulse 1.2s ease-in-out infinite; }
    #order-form.admin-configured-order-form .configured-option-disable-content { flex: 1 1 auto; min-width: 0; line-height: 1.35; white-space: pre-line; }
    #order-form.admin-configured-order-form .configured-option-disable-content p { margin: 0 0 4px; }
    #order-form.admin-configured-order-form .configured-option-disable-content p:last-child { margin-bottom: 0; }
    #order-form.admin-configured-order-form .configured-option-disable-content ul,
    #order-form.admin-configured-order-form .configured-option-disable-content ol { margin: 0 0 4px 18px; padding: 0; }
    @keyframes configured-disable-pulse {
        0%, 100% { opacity: 1; transform: scale(1); box-shadow: 0 0 0 0 rgba(215, 25, 32, .4); }
        50% { opacity: .62; transform: scale(.86); box-shadow: 0 0 0 5px rgba(215, 25, 32, 0); }
    }
    @media (prefers-reduced-motion: reduce) {
        #order-form.admin-configured-order-form .configured-option-disable-indicator { animation: none; }
    }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-option-shell { box-sizing: border-box; flex: 0 0 20%; max-width: 20%; padding: 0; text-align: center; }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-option-shell .configured-image-choice { box-sizing: border-box; width: 100%; max-width: 100%; padding: 0; }
    #order-form.admin-configured-order-form .configured-radio-list .part-container { display: block; }
    #order-form.admin-configured-order-form .configured-radio-list .part-content { margin-bottom: 7px; }
    #order-form.admin-configured-order-form .configured-previous-order { margin-top: 14px; }
    #order-form.admin-configured-order-form .configured-previous-order-label { margin: 0 0 10px; color: #281600; font-size: 16px; font-weight: 500; line-height: normal; }
    #order-form.admin-configured-order-form .configured-previous-order-field { padding: 10px 14px; border: 1px solid #ececec; border-radius: 4px; }
    #order-form.admin-configured-order-form .configured-previous-order input { box-sizing: border-box; width: 100%; max-width: none; height: 30px; padding: 4px 7px; border: 1px solid #777; border-radius: 2px; }
    #order-form.admin-configured-order-form .configured-button-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); gap: 8px; }
    #order-form.admin-configured-order-form .configured-button-choice { position: relative; margin: 0; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-button-choice input { position: absolute; opacity: 0; pointer-events: none; }
    #order-form.admin-configured-order-form .configured-button-choice span { display: block; padding: 10px 7px; border: 1px solid #9e9e9e; background: #fff; color: #111; text-align: center; }
    #order-form.admin-configured-order-form .configured-button-choice input:checked + span,
    #order-form.admin-configured-order-form .configured-button-choice:hover span { border-color: #f7b516; background: #f7b516; color: #fff; }
    #order-form.admin-configured-order-form .configured-image-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 10px; }
    #order-form.admin-configured-order-form .configured-image-choice { position: relative; display: block; padding: 6px; border: 1px solid transparent; text-align: center; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-image-choice input { position: absolute; opacity: 0; pointer-events: none; }
    #order-form.admin-configured-order-form .configured-image-choice img { display: block; width: 100%; height: 100px; object-fit: contain; }
    #order-form.admin-configured-order-form .configured-image-choice input:checked + img { outline: 3px solid #f7b516; outline-offset: 4px; }
    /* The Image Grid is the same five-across attachment picker used by rubberstrap. */
    #order-form.admin-configured-order-form .configured-image-grid--priced { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 0; }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-image-choice { box-sizing: border-box; flex: 0 0 20%; max-width: 20%; padding: 0; }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-image-choice img { box-sizing: border-box; width: 95px; height: 95px; margin: 0 auto 8px; outline: .5px solid #f8f8f8; outline-offset: -1px; box-shadow: 0 1px 5px rgba(0, 0, 0, .14); }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-image-choice input:checked + img { outline: 2px solid #1e90ff; outline-offset: -2px; box-shadow: none; }
    #order-form.admin-configured-order-form .configured-image-grid--priced .configured-option-price { display: block; width: 100%; margin: 0 auto; color: #111; font-size: 14px; line-height: 1.2; text-align: center; white-space: nowrap; }
    #order-form.admin-configured-order-form .configured-image-grid-name { display: block; padding: 0 3px; color: #111; font-size: 12px; line-height: 1.25; overflow-wrap: anywhere; }
    #order-form.admin-configured-order-form .configured-image-grid--large { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px; align-items: start; }
    #order-form.admin-configured-order-form .configured-image-grid--large .configured-image-choice { width: min(100%, 252px); margin: 0 auto; padding: 0; border: 0; }
    #order-form.admin-configured-order-form .configured-large-image-card { display: block; overflow: hidden; border: 1px solid #d1d1d1; background: #fff; box-shadow: 0 1px 5px rgba(0, 0, 0, .14); }
    #order-form.admin-configured-order-form .configured-large-image-card .configured-image-grid-name { padding: 8px 4px 5px; border-bottom: 1px solid #f5f5f5; }
    #order-form.admin-configured-order-form .configured-large-image-card img { width: 100%; height: auto; aspect-ratio: 8 / 5; object-fit: contain; }
    #order-form.admin-configured-order-form .configured-image-choice input:checked + .configured-large-image-card { outline: 2px solid #348bff; outline-offset: -2px; }
    #order-form.admin-configured-order-form .configured-image-choice input:focus-visible + .configured-large-image-card { outline: 2px solid #005fb8; outline-offset: 2px; }
    #order-form.admin-configured-order-form .configured-image-grid--large .configured-option-price { display: block; margin-top: 5px; line-height: 1.2; }
    /* Match the original scrollable paper-pattern picker. */
    #order-form.admin-configured-order-form .configured-paper-preview { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 5px; max-height: 380px; overflow-y: auto; scroll-behavior: smooth; }
    #order-form.admin-configured-order-form .configured-paper-preview .configured-image-choice { padding: 0; }
    #order-form.admin-configured-order-form .configured-paper-preview .configured-image-choice img { width: 100%; height: auto; min-height: 0; object-fit: initial; }
    #order-form.admin-configured-order-form .configured-paper-preview .configured-image-choice input:checked + img { outline: 2px solid #1e90ff; outline-offset: -2px; }
    #order-form.admin-configured-order-form .configured-option-name { display: block; margin-top: 6px; }
    #order-form.admin-configured-order-form .configured-color-card-grid {
        grid-template-columns: repeat(var(--color-card-columns, 5), minmax(0, 1fr));
        gap: 16px;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice {
        box-sizing: border-box;
        padding: clamp(4px, 1.25vw, 11px);
        background: #e4eff1;
        border: 1px solid transparent;
        border-radius: 8px;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-color-card-sample,
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice img {
        width: 100%;
        height: auto;
        aspect-ratio: 1;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-color-card-sample {
        display: grid;
        place-items: center;
        background: var(--sample-background, #fff);
        color: var(--sample-text, #111);
        font-size: clamp(12px, 2.3vw, 30px);
        overflow-wrap: anywhere;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-option-name {
        margin-top: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice:has(input:checked) {
        background: #f1b128;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice input:checked ~ .configured-option-name {
        color: #fff;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice input:checked + img { outline: none; }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice:has(input:focus-visible) {
        outline: 2px solid #1769aa;
        outline-offset: 3px;
    }
    #order-form.admin-configured-order-form .configured-color-card-grid .configured-image-choice:has(input:disabled) {
        opacity: .55;
        cursor: not-allowed;
    }
    #order-form.admin-configured-order-form .configured-option-detail { display: block; margin-top: 3px; color: #666; font-size: 11px; white-space: pre-line; }
    #order-form.admin-configured-order-form .configured-color { display: inline-block; width: 11px; height: 11px; margin-right: 4px; border: 1px solid rgba(0, 0, 0, .3); border-radius: 50%; vertical-align: -1px; }
    #order-form.admin-configured-order-form .configured-switch-row { padding: 0 !important; }
    #order-form.admin-configured-order-form .switch_off_button { position: relative; flex: 0 0 72px; box-sizing: border-box; width: 72px; height: 32px; margin: 5px; overflow: hidden; border: 1px solid lightgray; border-radius: 2px; }
    #order-form.admin-configured-order-form .switch_off_button .checkbox { position: absolute; inset: 0; z-index: 3; width: 100%; height: 100%; margin: 0; padding: 0; opacity: 0; cursor: pointer; }
    #order-form.admin-configured-order-form .switch_off_button .knobs,
    #order-form.admin-configured-order-form .switch_off_button .layer { position: absolute; inset: 0; width: 100%; height: 100%; }
    #order-form.admin-configured-order-form .switch_off_button .layer { background: #ebf7fc; }
    #order-form.admin-configured-order-form .switch_off_button .knobs { z-index: 1; }
    #order-form.admin-configured-order-form .switch_off .knobs::before,
    #order-form.admin-configured-order-form .switch_off .knobs::after { position: absolute; top: 0; bottom: 0; display: grid; place-items: center; box-sizing: border-box; width: 50%; height: 100%; padding: 0; border-radius: 0; color: #fff; font-size: 13px; font-weight: 700; line-height: normal; }
    #order-form.admin-configured-order-form .switch_off .knobs::before { content: 'あり'; left: 0; right: auto; background: #1e6077; }
    #order-form.admin-configured-order-form .switch_off .knobs::after { content: 'なし'; right: 0; left: auto; background: #ccc; }
    #order-form.admin-configured-order-form .switch_off .knobs span { position: absolute; z-index: 1; top: 0; bottom: 0; left: 0; right: auto; box-sizing: border-box; width: 50%; height: 100%; padding: 0; border: 1px solid lightgray; border-radius: 2px; background: #fff; transform: translateX(0); transition: transform .2s ease; }
    #order-form.admin-configured-order-form .switch_off .checkbox:checked + .knobs span { left: 0; transform: translateX(100%); }
    #order-form.admin-configured-order-form .switch_off .checkbox:checked ~ .layer { background: #fcebeb; }
    #order-form.admin-configured-order-form .switch_off .checkbox:focus-visible + .knobs { outline: 2px solid #1e90ff; outline-offset: -2px; }
    #order-form.admin-configured-order-form .configured-switch-quantity-warning { margin: 0 5px 8px; color: #f00; font-size: 13px; line-height: 1.5; }
    #order-form.admin-configured-order-form .configured-switch-row.is-quantity-unavailable,
    #order-form.admin-configured-order-form .switch_off_button .checkbox:disabled { cursor: not-allowed; }
    #order-form.admin-configured-order-form .configured-help-modal { position: fixed; z-index: 10000; display: none; align-items: center; justify-content: center; inset: 0; padding: 20px; background: rgba(0, 0, 0, .9); }
    #order-form.admin-configured-order-form .configured-help-modal.is-open { display: flex; }
    #order-form.admin-configured-order-form .configured-help-dialog { position: relative; width: min(900px, 100%); max-height: calc(100vh - 62px); overflow-y: auto; padding: 22px 40px 28px; border-radius: 5px; background: #fff; box-shadow: 0 4px 20px rgba(0, 0, 0, .35); }
    #order-form.admin-configured-order-form .configured-help-close { position: absolute; top: 7px; right: 12px; width: 30px; height: 30px; padding: 0; border: 0; background: transparent; color: #f00; font-size: 30px; line-height: 30px; cursor: pointer; }
    #order-form.admin-configured-order-form .configured-product-notice-dialog { width: min(742px, 100%); padding: 14px 40px 20px; }
    #order-form.admin-configured-order-form .configured-product-notice-content { max-height: calc(100vh - 150px); overflow-y: auto; color: #111; font-size: 14px; line-height: 1.45; }
    #order-form.admin-configured-order-form .configured-product-notice-content p { margin: 0 0 8px; }
    #order-form.admin-configured-order-form .configured-product-notice-content p:last-child { margin-bottom: 0; }
    #order-form.admin-configured-order-form .configured-product-notice-content figure { max-width: 100%; margin: 10px 0; }
    #order-form.admin-configured-order-form .configured-product-notice-content img { display: block; max-width: 100%; height: auto; }
    #order-form.admin-configured-order-form .configured-product-notice-ok { display: block; width: 100px; height: 50px; margin: 10px auto 0; border: 1px solid #111; border-radius: 3px; background: linear-gradient(to bottom, #fff, #e7e7e7); color: #111; cursor: pointer; font: inherit; font-weight: 700; }
    #order-form.admin-configured-order-form .configured-product-notice-ok:hover { background: #eee; }
    #order-form.admin-configured-order-form .configured-product-notice-modal.is-open { animation: configured-notice-fade-in .24s ease-out both; }
    #order-form.admin-configured-order-form .configured-product-notice-modal.is-open .configured-product-notice-dialog { animation: configured-notice-slide-down .3s ease-out both; }
    @keyframes configured-notice-fade-in {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes configured-notice-slide-down {
        from { opacity: 0; transform: translateY(-28px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @media (prefers-reduced-motion: reduce) {
        #order-form.admin-configured-order-form .configured-product-notice-modal.is-open,
        #order-form.admin-configured-order-form .configured-product-notice-modal.is-open .configured-product-notice-dialog { animation: none; }
    }
    body.configured-help-modal-open { overflow: hidden; }
    @media (max-width: 600px) {
        #order-form.admin-configured-order-form .configured-step-actions.is-final { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action { width: 100%; white-space: normal; overflow-wrap: anywhere; }
        #order-form.admin-configured-order-form .configured-step-actions.is-final .configured-final-action--order { grid-column: 1 / -1; }
        #order-form.admin-configured-order-form .configured-step-list li::after { display: none; }
        #order-form.admin-configured-order-form .configured-step-label { min-height: 32px; font-size: 10px; }
        #order-form.admin-configured-order-form .configured-image-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #order-form.admin-configured-order-form .configured-color-card-grid {
            grid-template-columns: repeat(var(--color-card-mobile-columns, 3), minmax(0, 1fr));
            gap: 8px;
        }
        #order-form.admin-configured-order-form .configured-image-grid--priced .configured-image-choice { flex-basis: 33.333%; max-width: 33.333%; }
        #order-form.admin-configured-order-form .configured-paper-preview { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        #order-form.admin-configured-order-form .configured-detailed-summary-columns { flex-direction: column; }
        #order-form.admin-configured-order-form .configured-detailed-summary-column { width: 100%; }
    }
</style>

<br>
<div id="order-form" class="admin-configured-order-form">
    <h2 id="est-order">ご注文・見積書作成</h2>
    @if ($usesCart && ($errors ?? null)?->any())
        <ul class="red" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <div style="overflow: unset!important;">
        <div class="fixed-contrainer">
            <h3 class="red">【{{ $product->name }}】</h3>
            <span class="total-price"><span class="prd_total">0</span>円（税込）</span>
        </div>
        <div style="clear: both;"></div>

        @php
            $orderSummaryGroups = collect($orderSteps)
                ->flatMap(fn (array $step) => $step['groups'])
                ->values();
            $buildSummaryFields = \App\Support\OrderSummaryFields::build(...);
            $previewSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_preview_summary', 'preview_summary_sort_order', 'preview_summary_label')
                ->concat($product->preview_summary_custom_rows ?? [])->sortBy('sort_order')->values();
            $summaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_order_summary', 'summary_sort_order', 'summary_label');
            $summaryFields = collect(\App\Support\OrderSummaryFields::appendPreviewRows(
                $summaryFields->all(), \App\Support\OrderSummaryFields::detailedPreviewRows($product->preview_summary_custom_rows ?? [])->all(), 'content'
            ))->sortBy('sort_order')->values();
            $priceSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_price_summary', 'price_summary_sort_order', 'price_summary_label', 'price_summary_option_id');
            $pdfSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_pdf_summary', 'pdf_summary_sort_order', 'pdf_summary_label');
            $confirmSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_confirm_summary', 'confirm_summary_sort_order', 'confirm_summary_label');
            $confirmPriceSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_confirm_price_summary', 'confirm_price_summary_sort_order', 'confirm_price_summary_label', 'confirm_price_summary_option_id');
            $completeSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_complete_summary', 'complete_summary_sort_order', 'complete_summary_label');
            $completePriceSummaryFields = $buildSummaryFields($orderSummaryGroups, 'show_in_complete_price_summary', 'complete_price_summary_sort_order', 'complete_price_summary_label', 'complete_price_summary_option_id');
            $pdfSummaryCustomRows = collect($pdfSummaryCustomRows ?? []);
            $pdfSummaryFieldRows = $pdfSummaryFields
                ->map(static fn (array $field): array => [
                    ...$field,
                    'is_custom' => false,
                    'content' => null,
                ])
                ->concat($pdfSummaryCustomRows->map(static fn (array $row): array => [
                    'key' => $row['key'],
                    'group_id' => null,
                    'option_id' => null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'label' => $row['label'],
                    'price_option_id' => null,
                    'is_custom' => true,
                    'content' => $row['content'] ?? '',
                ]))
                ->sortBy('sort_order')
                ->values();
            if ($pdfSummaryFieldRows->isEmpty()) {
                $pdfSummaryFieldRows = $summaryFields->map(static fn (array $field): array => [
                    ...$field, 'is_custom' => array_key_exists('content', $field),
                ]);
            }
            $confirmSummaryCustomRows = collect($confirmSummaryCustomRows ?? []);
            $confirmSummaryFieldRows = $confirmSummaryFields
                ->map(static fn (array $field): array => [
                    ...$field,
                    'is_custom' => false,
                    'content' => null,
                ])
                ->concat($confirmSummaryCustomRows->map(static fn (array $row): array => [
                    'key' => $row['key'],
                    'group_id' => null,
                    'option_id' => null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'label' => $row['label'],
                    'price_option_id' => null,
                    'is_custom' => true,
                    'content' => $row['content'] ?? '',
                ]))
                ->sortBy('sort_order')
                ->values();
            $completeSummaryCustomRows = collect($completeSummaryCustomRows ?? []);
            $completeSummaryFieldRows = $completeSummaryFields
                ->map(static fn (array $field): array => [
                    ...$field,
                    'is_custom' => false,
                    'content' => null,
                ])
                ->concat($completeSummaryCustomRows->map(static fn (array $row): array => [
                    'key' => $row['key'],
                    'group_id' => null,
                    'option_id' => null,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'label' => $row['label'],
                    'price_option_id' => null,
                    'is_custom' => true,
                    'content' => $row['content'] ?? '',
                ]))
                ->sortBy('sort_order')
                ->values();
            $summaryStepIndex = collect($orderSteps)
                ->search(fn (array $step): bool => !empty($step['is_summary_step']));
            $summaryStepIndex = $summaryStepIndex === false ? 0 : $summaryStepIndex;
            $productNoticeHtml = '';
            if ((bool) ($product->show_notice ?? false) && trim((string) ($product->notice_text ?? '')) !== '') {
                $productNoticeHtml = (string) (app(\App\Support\RichTextSanitizer::class)->sanitize($product->notice_text) ?? '');
            }
            $hasProductNotice = trim($productNoticeHtml) !== '';
        @endphp

        @if ($pdfSummaryFieldRows->isNotEmpty())
            <div hidden data-configured-pdf-summary-container>
                <table><tbody>
                    @foreach ($pdfSummaryFieldRows as $field)
                        <tr>
                            <td>{{ $field['label'] }}</td>
                            @if ($field['is_custom'])
                                <td data-configured-pdf-summary="{{ $field['key'] }}">{{ $field['content'] }}</td>
                            @else
                                <td data-configured-pdf-summary="{{ $field['key'] }}" data-configured-summary-group="{{ $field['group_id'] }}" data-configured-summary-option="{{ $field['option_id'] ?? '' }}">-</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody></table>
            </div>
        @endif

        @if ($confirmSummaryFieldRows->isNotEmpty())
            <div hidden data-configured-confirm-summary-container>
                <table><tbody>
                    @foreach ($confirmSummaryFieldRows as $field)
                        <tr>
                            <td>{{ $field['label'] }}</td>
                            @if ($field['is_custom'])
                                <td data-configured-confirm-summary="{{ $field['key'] }}">{{ $field['content'] }}</td>
                            @else
                                <td data-configured-confirm-summary="{{ $field['key'] }}" data-configured-summary-group="{{ $field['group_id'] }}" data-configured-summary-option="{{ $field['option_id'] ?? '' }}">-</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody></table>
            </div>
        @endif

        @if ($completeSummaryFieldRows->isNotEmpty())
            <div hidden data-configured-complete-summary-container>
                <table><tbody>
                    @foreach ($completeSummaryFieldRows as $field)
                        <tr>
                            <td>{{ $field['label'] }}</td>
                            @if ($field['is_custom'])
                                <td data-configured-complete-summary="{{ $field['key'] }}">{{ $field['content'] }}</td>
                            @else
                                <td data-configured-complete-summary="{{ $field['key'] }}" data-configured-summary-group="{{ $field['group_id'] }}" data-configured-summary-option="{{ $field['option_id'] ?? '' }}">-</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody></table>
            </div>
        @endif

        @if ($confirmPriceSummaryFields->isNotEmpty())
            <div hidden data-configured-confirm-price-container>
                <table class="configured-confirm-price-table"><tbody>
                    <tr><td>商品代金</td><td data-configured-price-row="product">0円</td></tr>
                    @foreach ($confirmPriceSummaryFields as $field)
                        <tr>
                            <td>{{ $field['label'] }}</td>
                            <td data-configured-price-field="{{ $field['key'] }}" @if ($field['price_option_id'] !== null) data-configured-price-option="{{ $field['price_option_id'] }}" @else data-configured-price-group="{{ $field['group_id'] }}" @endif>0円</td>
                        </tr>
                    @endforeach
                    <tr><td>{{ $pricesExcludeTax ? '小計(税抜)' : '小計(税込)' }}</td><td data-configured-price-row="subtotal">0円</td></tr>
                    <tr><td>お値引き</td><td data-configured-price-row="discount">0円</td></tr>
                    <tr><td>{{ $pricesExcludeTax ? '送料(税抜)' : '送料(税込)' }}</td><td data-configured-price-row="shipping">0円</td></tr>
                    @if ($pricesExcludeTax)
                        <tr><td>消費税(10%)</td><td data-configured-price-row="tax">0円</td></tr>
                    @endif
                    <tr><td>合計(税込)</td><td data-configured-price-row="total">0円</td></tr>
                </tbody></table>
            </div>
        @endif

        @if ($completePriceSummaryFields->isNotEmpty())
            <div hidden data-configured-complete-price-container>
                <table class="configured-complete-price-table"><tbody>
                    <tr><td>商品代金</td><td data-configured-price-row="product">0円</td></tr>
                    @foreach ($completePriceSummaryFields as $field)
                        <tr>
                            <td>{{ $field['label'] }}</td>
                            <td data-configured-price-field="{{ $field['key'] }}" @if ($field['price_option_id'] !== null) data-configured-price-option="{{ $field['price_option_id'] }}" @else data-configured-price-group="{{ $field['group_id'] }}" @endif>0円</td>
                        </tr>
                    @endforeach
                    <tr><td>{{ $pricesExcludeTax ? '小計(税抜)' : '小計(税込)' }}</td><td data-configured-price-row="subtotal">0円</td></tr>
                    <tr><td>お値引き</td><td data-configured-price-row="discount">0円</td></tr>
                    <tr><td>{{ $pricesExcludeTax ? '送料(税抜)' : '送料(税込)' }}</td><td data-configured-price-row="shipping">0円</td></tr>
                    @if ($pricesExcludeTax)
                        <tr><td>消費税(10%)</td><td data-configured-price-row="tax">0円</td></tr>
                    @endif
                    <tr><td>合計(税込)</td><td data-configured-price-row="total">0円</td></tr>
                </tbody></table>
            </div>
        @endif

        <div class="step-container line1" style="padding: 5px;border: 1px solid lightgray;margin-bottom: 5px;">
            @if ($previewSummaryFields->isNotEmpty())
                <div class="step-box configured-top-summary">
                    <table class="configured-summary-table"><tbody>
                        @foreach ($previewSummaryFields as $field)
                            <tr>
                                <td>{{ $field['label'] }}</td>
                                @if (array_key_exists('content', $field))
                                    <td>{!! nl2br(e($field['content'])) !!}</td>
                                @else
                                    <td data-configured-preview-summary="{{ $field['key'] }}" data-configured-summary-group="{{ $field['group_id'] }}" data-configured-summary-option="{{ $field['option_id'] ?? '' }}">-</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody></table>
                </div>
            @endif
            <div class="step-box line2" style="text-align: center;">
                <img width="135" height="135" class="configured-summary-image" data-configured-preview-image alt="">
                <br><span data-configured-preview-name>-</span>
            </div>
            <div class="step-box line2" style="text-align: center;">
                <img width="135" height="135" class="configured-summary-image" data-configured-paper-preview-image alt="">
                <br>台紙:<span data-configured-paper-preview-name>なし</span>
            </div>
        </div>

        <div class="step-container">
            <div class="step-box step-list configured-step-list"><ul>
                @foreach ($orderSteps as $stepIndex => $step)
                    <li class="{{ $stepIndex === 0 ? 'active' : '' }}" data-configured-step-link="{{ $stepIndex }}">
                        <div class="configured-step-number">{{ $stepIndex + 1 }}</div><span class="configured-step-label">{{ $step['name'] }}</span>
                    </li>
                @endforeach
            </ul></div>
        </div>

        <form action="" method="post" name="configured-order-form" id="configured-order-form">
            @foreach ($orderSteps as $stepIndex => $step)
                <div class="estimate-content configured-estimate-content {{ $stepIndex === 0 ? 'active' : '' }}" data-configured-step="{{ $stepIndex }}">
                    @foreach ($step['groups'] as $group)
                        @php
                            $displayType = $group['display_type'];
                            $groupCode = strtolower((string) ($group['code'] ?? ''));
                            $isColorCardGrid = $displayType === 'color_card_grid';
                            $showImageGridName = $displayType === 'image_grid' && !empty($group['image_grid_show_name']);
                            $largeImageGrid = $displayType === 'image_grid' && ($group['image_grid_layout'] ?? 'compact') === 'large';
                            $isImageType = in_array($displayType, ['image_card', 'image_grid', 'paper_preview'], true) || $isColorCardGrid;
                            $colorCardColumns = max(1, min(8, (int) ($group['color_card_columns'] ?? 5)));
                            $isRadioList = in_array($displayType, ['radio_list', 'previous_order'], true);
                            $defaultOption = collect($group['options'])->firstWhere('is_default', true);
                            $defaultOptionId = $defaultOption['id'] ?? null;
                            $inputName = 'product_options['.$group['id'].']';
                            $optionQuantitySettings = $group['option_quantity'] ?? [];
                            $hasDescriptionHelpLink = preg_match('/<a\b[^>]*\bhref\s*=\s*(["\'])#option-group-help\1/i', (string) ($group['description'] ?? '')) === 1;
                        @endphp
                        <section class="configured-option-group" data-configured-group="{{ $group['id'] }}" data-configured-display-type="{{ $displayType }}" data-configured-group-name="{{ $group['name'] }}"
                            @if($groupCode === 'part') data-configured-part-group @endif
                            @if($groupCode === 'pedestal') data-configured-pedestal-group @endif>
                            @if ($displayType !== 'paper_preview')
                                <div class="configured-option-heading">
                                    <h3>{{ $group['name'] }}@if ($group['is_required'])<span class="configured-required" hidden aria-live="polite">必須</span>@endif</h3>
                                    @if ($group['help_text'] !== null && $group['help_text'] !== '' && !$hasDescriptionHelpLink)
                                        <button type="button" class="configured-help-button" data-configured-help-open="configured-help-modal-{{ $group['id'] }}">詳細</button>
                                    @endif
                                </div>
                            @endif

                            @if (!empty($group['description']))
                                <div class="configured-option-description ck-content">{!! $group['description'] !!}</div>
                            @endif

                            @if ($displayType === 'quantity_input')
                                <div class="part-container configured-quantity-input">
                                    <div class="part-content">
                                        <label class="part-name" for="configured-quantity-{{ $group['id'] }}">
                                            <span class="configured-quantity-label">ご注文・御見積<br>数量</span>
                                            <input id="configured-quantity-{{ $group['id'] }}" type="number" name="quantity" value="{{ old('quantity', $cartEdit['quantity'] ?? '') }}" min="{{ $group['quantity_min'] ?? 1 }}" @if (isset($group['quantity_max'])) max="{{ $group['quantity_max'] }}" @endif data-quantity-min="{{ $group['quantity_min'] ?? '' }}" data-quantity-max="{{ $group['quantity_max'] ?? '' }}" aria-describedby="configured-quantity-guidance-{{ $group['id'] }}" step="1" inputmode="numeric" @if ($group['is_required']) required @endif>
                                        </label>
                                        <p id="configured-quantity-guidance-{{ $group['id'] }}" class="configured-quantity-guidance" hidden>ご注文は{{ number_format($group['quantity_min'] ?? 1) }}以上@if(isset($group['quantity_max'])){{ number_format($group['quantity_max']) }}以下@endifでお願いします。</p>
                                        @error('quantity')<span class="configured-quantity-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            @elseif ($displayType === 'option_quantity')
                                <div class="part-container configured-quantity-input configured-option-quantity">
                                    <div class="part-content">
                                        <div class="part-name">
                                            <input type="number" name="option_quantities[{{ $group['id'] }}]"
                                                value="{{ old('option_quantities.'.$group['id'], $cartEdit['option_quantities'][$group['id']] ?? $optionQuantitySettings['default']) }}"
                                                min="{{ $group['quantity_min'] }}" max="{{ $group['quantity_max'] }}"
                                                step="1" inputmode="numeric" aria-label="{{ $group['name'] }}"
                                                data-option-quantity="{{ $group['id'] }}" data-linked-group="{{ $optionQuantitySettings['group_id'] }}"
                                                data-zero-option="{{ $optionQuantitySettings['none_option_id'] ?? '' }}"
                                                data-default-quantity="{{ $optionQuantitySettings['default'] }}" data-min-quantity="{{ $group['quantity_min'] }}">
                                        </div>
                                        @error('option_quantities.'.$group['id'])<span class="configured-quantity-error">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            @elseif ($displayType === 'switch')
                                <div class="part-container">
                                    @foreach ($group['options'] as $option)
                                        @php $inputId = 'configured-option-'.$group['id'].'-'.$option['id']; @endphp
                                        <div class="configured-option-shell" data-configured-option="{{ $option['id'] }}" data-quantity-rule="{{ $option['quantity_rule'] ?? 'no_limit' }}" data-min-qty="{{ $option['min_qty'] ?? '' }}" data-max-qty="{{ $option['max_qty'] ?? '' }}" data-exact-qty="{{ $option['exact_qty'] ?? '' }}">
                                            <div class="part-content">
                                                <label class="part-name configured-switch-row" for="{{ $inputId }}">
                                                    <div class="switch_off_button b2 switch_off">
                                                        <input type="hidden" name="{{ $inputName }}" value="なし">
                                                        <input id="{{ $inputId }}" type="checkbox" class="checkbox" name="{{ $inputName }}" value="あり" @checked($hasPreviousSelectedOptionIds ? in_array((int) $option['id'], $previousSelectedOptionIds, true) : $option['is_default']) data-option-id="{{ $option['id'] }}" data-option-name="{{ $option['name'] }}" data-option-image="{{ $option['images'][0] ?? '' }}" data-option-disabled="{{ !empty($option['is_disabled']) ? '1' : '0' }}">
                                                        <div class="knobs" aria-hidden="true"><span></span></div><div class="layer" aria-hidden="true"></div>
                                                    </div>
                                                    {{ $option['name'] }}
                                                </label>
                                                <div id="configured-switch-quantity-{{ $option['id'] }}" class="configured-switch-quantity-warning" data-switch-quantity-warning role="status" aria-live="polite" hidden></div>
                                                @if ($option['detail'] !== null && $option['detail'] !== '')<span class="configured-option-detail">{{ $option['detail'] }}</span>@endif
                                            </div>
                                            @if (!empty($option['is_disabled']) && trim((string) ($option['disable_text'] ?? '')) !== '')<div class="configured-option-disable-text" data-configured-disable-text hidden><span class="configured-option-disable-indicator" aria-hidden="true"></span><div class="configured-option-disable-content">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($option['disable_text']) !!}</div></div>@endif
                                            @if (isset($option['remark_text']) && trim((string) $option['remark_text']) !== '')<div class="configured-option-remark">{!! nl2br(e($option['remark_text'])) !!}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($isImageType)
                                <div @class([
                                    'configured-image-grid',
                                    'configured-image-grid--priced' => $displayType === 'image_grid' && !$largeImageGrid,
                                    'configured-image-grid--large' => $largeImageGrid,
                                    'configured-paper-preview' => $displayType === 'paper_preview',
                                    'configured-color-card-grid' => $isColorCardGrid,
                                ])
                                    @if($isColorCardGrid) style="--color-card-columns: {{ $colorCardColumns }}; --color-card-mobile-columns: {{ min($colorCardColumns, 3) }};" @endif>
                                    @foreach ($group['options'] as $optionIndex => $option)
                                        @php
                                            $inputId = 'configured-option-'.$group['id'].'-'.$option['id'];
                                            $image = $option['images'][0] ?? null;
                                            $isChecked = $hasPreviousSelectedOptionIds
                                                ? in_array((int) $option['id'], $previousSelectedOptionIds, true)
                                                : ($defaultOptionId !== null && $defaultOptionId === $option['id']);
                                        @endphp
                                        <div class="configured-option-shell" data-configured-option="{{ $option['id'] }}" data-quantity-rule="{{ $option['quantity_rule'] ?? 'no_limit' }}" data-min-qty="{{ $option['min_qty'] ?? '' }}" data-max-qty="{{ $option['max_qty'] ?? '' }}" data-exact-qty="{{ $option['exact_qty'] ?? '' }}">
                                            <label class="configured-image-choice" for="{{ $inputId }}">
                                                @if ($showImageGridName && !$largeImageGrid && $image !== null)
                                                    <span class="configured-image-grid-name">{{ $option['name'] }}</span>
                                                @endif
                                                <input id="{{ $inputId }}" type="radio" name="{{ $inputName }}" value="{{ $option['id'] }}" @checked($isChecked) @if ($group['is_required'] && $optionIndex === 0) required @endif data-option-id="{{ $option['id'] }}" data-option-name="{{ $option['name'] }}" data-option-image="{{ $image ?? '' }}" data-option-disabled="{{ !empty($option['is_disabled']) ? '1' : '0' }}">
                                                @if ($largeImageGrid)
                                                    <span class="configured-large-image-card">
                                                        <span class="configured-image-grid-name">{{ $option['name'] }}</span>
                                                        @if ($image !== null)
                                                            <img src="{{ asset('product-options/'.rawurlencode($image)) }}" alt="" loading="lazy">
                                                        @endif
                                                    </span>
                                                @elseif ($image !== null)
                                                    <img src="{{ asset('product-options/'.rawurlencode($image)) }}" alt="{{ $isColorCardGrid || $showImageGridName ? '' : $option['name'] }}" loading="lazy">
                                                @elseif ($isColorCardGrid)
                                                    @php
                                                        $hex = (string) ($option['color_code'] ?? '');
                                                        $hex = preg_match('/^#[a-f0-9]{3}([a-f0-9]{3})?$/i', $hex) ? substr($hex, 1) : 'ffffff';
                                                        if (strlen($hex) === 3) {
                                                            $hex = implode('', array_map(fn ($digit) => str_repeat($digit, 2), str_split($hex)));
                                                        }
                                                        [$red, $green, $blue] = array_map(hexdec(...), str_split($hex, 2));
                                                        $sampleText = (299 * $red + 587 * $green + 114 * $blue) >= 150000 ? '#111' : '#fff';
                                                    @endphp
                                                    <span class="configured-color-card-sample" aria-hidden="true" style="--sample-background: #{{ $hex }}; --sample-text: {{ $sampleText }};">{{ $option['name'] }}</span>
                                                @endif
                                                @if ($largeImageGrid || ($displayType === 'image_grid' && $image !== null))
                                                    <span class="configured-option-price" data-configured-option-price="{{ $option['id'] }}">+0円</span>
                                                @elseif ($displayType !== 'paper_preview' || $image === null)
                                                    <span class="configured-option-name">{{ $option['name'] }}</span>
                                                @endif
                                                @if ($displayType !== 'paper_preview' && $option['detail'] !== null && $option['detail'] !== '')<span class="configured-option-detail">{{ $option['detail'] }}</span>@endif
                                            </label>
                                            @if (!empty($option['is_disabled']) && trim((string) ($option['disable_text'] ?? '')) !== '')<div class="configured-option-disable-text" data-configured-disable-text hidden><span class="configured-option-disable-indicator" aria-hidden="true"></span><div class="configured-option-disable-content">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($option['disable_text']) !!}</div></div>@endif
                                            @if (isset($option['remark_text']) && trim((string) $option['remark_text']) !== '')<div class="configured-option-remark">{!! nl2br(e($option['remark_text'])) !!}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($displayType === 'button_group')
                                <div class="configured-button-group">
                                    @foreach ($group['options'] as $optionIndex => $option)
                                        @php
                                            $inputId = 'configured-option-'.$group['id'].'-'.$option['id'];
                                            $isChecked = $hasPreviousSelectedOptionIds
                                                ? in_array((int) $option['id'], $previousSelectedOptionIds, true)
                                                : ($defaultOptionId !== null && $defaultOptionId === $option['id']);
                                        @endphp
                                        <div class="configured-option-shell" data-configured-option="{{ $option['id'] }}" data-quantity-rule="{{ $option['quantity_rule'] ?? 'no_limit' }}" data-min-qty="{{ $option['min_qty'] ?? '' }}" data-max-qty="{{ $option['max_qty'] ?? '' }}" data-exact-qty="{{ $option['exact_qty'] ?? '' }}">
                                            <label class="configured-button-choice" for="{{ $inputId }}">
                                                <input id="{{ $inputId }}" type="radio" name="{{ $inputName }}" value="{{ $option['id'] }}" @checked($isChecked) @if ($group['is_required'] && $optionIndex === 0) required @endif data-option-id="{{ $option['id'] }}" data-option-name="{{ $option['name'] }}" data-option-image="{{ $option['images'][0] ?? '' }}" data-option-disabled="{{ !empty($option['is_disabled']) ? '1' : '0' }}">
                                                <span>@if ($option['color_code'])<i class="configured-color" style="background-color: {{ $option['color_code'] }}"></i>@endif{{ $option['name'] }}</span>
                                            </label>
                                            @if (!empty($option['is_disabled']) && trim((string) ($option['disable_text'] ?? '')) !== '')<div class="configured-option-disable-text" data-configured-disable-text hidden><span class="configured-option-disable-indicator" aria-hidden="true"></span><div class="configured-option-disable-content">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($option['disable_text']) !!}</div></div>@endif
                                            @if (isset($option['remark_text']) && trim((string) $option['remark_text']) !== '')<div class="configured-option-remark">{!! nl2br(e($option['remark_text'])) !!}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="part-container {{ $isRadioList ? 'configured-radio-list' : '' }}">
                                    @foreach ($group['options'] as $optionIndex => $option)
                                        @php
                                            $inputId = 'configured-option-'.$group['id'].'-'.$option['id'];
                                            $isChecked = $hasPreviousSelectedOptionIds
                                                ? in_array((int) $option['id'], $previousSelectedOptionIds, true)
                                                : ($defaultOptionId !== null && $defaultOptionId === $option['id']);
                                            $isPreviousOrderYes = $displayType === 'previous_order'
                                                && ($option['name'] === 'はい' || strtolower($option['name']) === 'yes');
                                        @endphp
                                        <div class="configured-option-shell" data-configured-option="{{ $option['id'] }}" data-quantity-rule="{{ $option['quantity_rule'] ?? 'no_limit' }}" data-min-qty="{{ $option['min_qty'] ?? '' }}" data-max-qty="{{ $option['max_qty'] ?? '' }}" data-exact-qty="{{ $option['exact_qty'] ?? '' }}">
                                            <div class="part-content">
                                                <label class="part-name" for="{{ $inputId }}">
                                                    <input id="{{ $inputId }}" type="radio" name="{{ $inputName }}" value="{{ $option['id'] }}" @checked($isChecked) @if ($group['is_required'] && $optionIndex === 0) required @endif data-option-id="{{ $option['id'] }}" data-option-name="{{ $option['name'] }}" data-option-image="{{ $option['images'][0] ?? '' }}" data-option-disabled="{{ !empty($option['is_disabled']) ? '1' : '0' }}" data-previous-order-yes="{{ $isPreviousOrderYes ? '1' : '0' }}">
                                                    {{ $option['name'] }} <span class="checkmark"></span>
                                                </label>
                                                @if ($option['detail'] !== null && $option['detail'] !== '')<span class="configured-option-detail">{{ $option['detail'] }}</span>@endif
                                            </div>
                                            @if (!empty($option['is_disabled']) && trim((string) ($option['disable_text'] ?? '')) !== '')<div class="configured-option-disable-text" data-configured-disable-text hidden><span class="configured-option-disable-indicator" aria-hidden="true"></span><div class="configured-option-disable-content">{!! app(\App\Support\RichTextSanitizer::class)->sanitize($option['disable_text']) !!}</div></div>@endif
                                            @if (isset($option['remark_text']) && trim((string) $option['remark_text']) !== '')<div class="configured-option-remark">{!! nl2br(e($option['remark_text'])) !!}</div>@endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($displayType === 'previous_order')
                                <div class="configured-previous-order" data-configured-previous-order hidden>
                                    <p class="configured-previous-order-label">前回ご注文の管理番号等がもしおわかりでしたら、ご入力ください。</p>
                                    <div class="configured-previous-order-field">
                                        <input type="text" name="product_options[{{ $group['id'] }}][previous_order_number]" value="{{ old('previous_order_number', $cartEdit['previous_order_number'] ?? '') }}" maxlength="255" autocomplete="off">
                                    </div>
                                </div>
                            @endif

                            @if (isset($group['remark_text']) && trim((string) $group['remark_text']) !== '')
                                <div class="configured-option-remark">{!! nl2br(e($group['remark_text'])) !!}</div>
                            @endif

                            @if ($group['help_text'] !== null && $group['help_text'] !== '')
                                <div id="configured-help-modal-{{ $group['id'] }}" class="configured-help-modal" data-configured-help-modal role="dialog" aria-modal="true" aria-labelledby="configured-help-title-{{ $group['id'] }}">
                                    <div class="configured-help-dialog">
                                        <button type="button" class="configured-help-close" data-configured-help-close aria-label="閉じる">&times;</button>
                                        <div id="configured-help-title-{{ $group['id'] }}" class="sr-only">{{ $group['name'] }}</div>
                                        <div class="configured-option-help">{!! $group['help_text'] !!}</div>
                                    </div>
                                </div>
                            @endif
                        </section>
                    @endforeach
                    @if ($summaryStepIndex === $stepIndex && ($summaryFields->isNotEmpty() || $priceSummaryFields->isNotEmpty()))
                        <section class="configured-detailed-summary" data-configured-detailed-summary>
                            <div class="configured-detailed-summary-columns">
                                @if ($summaryFields->isNotEmpty())
                                    <div class="configured-detailed-summary-column">
                                        <h3>製品仕様</h3>
                                        <table class="configured-detail-table configured-spec-table"><tbody>
                                            @foreach ($summaryFields as $field)
                                                <tr>
                                                    <td>{{ $field['label'] }}</td>
                                                    @if (array_key_exists('content', $field))
                                                        <td>{!! nl2br(e($field['content'])) !!}</td>
                                                    @else
                                                        <td data-configured-detail-summary="{{ $field['key'] }}" data-configured-summary-group="{{ $field['group_id'] }}" data-configured-summary-option="{{ $field['option_id'] ?? '' }}">-</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                @endif
                                @if ($priceSummaryFields->isNotEmpty())
                                    <div class="configured-detailed-summary-column">
                                        <h3>製作料金</h3>
                                        <table class="configured-detail-table configured-price-table"><tbody>
                                            <tr><td>商品代金</td><td data-configured-price-row="product">0円</td></tr>
                                            @foreach ($priceSummaryFields as $field)
                                                <tr><td>{{ $field['label'] }}</td><td data-configured-price-field="{{ $field['key'] }}" @if ($field['price_option_id'] !== null) data-configured-price-option="{{ $field['price_option_id'] }}" @else data-configured-price-group="{{ $field['group_id'] }}" @endif>0円</td></tr>
                                            @endforeach
                                            <tr><td>{{ $pricesExcludeTax ? '小計(税抜)' : '小計(税込)' }}</td><td data-configured-price-row="subtotal">0円</td></tr>
                                            <tr><td>お値引き</td><td data-configured-price-row="discount">0円</td></tr>
                                            <tr><td>{{ $pricesExcludeTax ? '送料(税抜)' : '送料(税込)' }}</td><td data-configured-price-row="shipping">0円</td></tr>
                                            @if ($pricesExcludeTax)
                                                <tr><td>消費税(10%)</td><td data-configured-price-row="tax">0円</td></tr>
                                            @endif
                                            <tr><td>合計(税込)</td><td data-configured-price-row="total">0円</td></tr>
                                        </tbody></table>
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif
                </div>
            @endforeach
            <div id="acrylic-btn" class="btn-container configured-step-actions">
                <button type="button" class="btn btn-back" data-configured-step-back hidden>戻る</button>
                <button type="button" class="btn btn-next" data-configured-step-next>次へ</button>
                <button type="button" class="btn configured-final-action configured-final-action--small configured-final-action--clear" data-configured-final-action data-configured-clear hidden>CLEAR</button>
                <button type="button" class="btn configured-final-action configured-final-action--small configured-final-action--edit" data-configured-final-action data-configured-jump-step="0" hidden>製作条件修正</button>
                <button type="button" class="btn configured-final-action configured-final-action--small configured-final-action--edit" data-configured-final-action data-configured-jump-step="1" hidden>ｱﾀｯﾁﾒﾝﾄ修正</button>
                <button type="button" class="btn configured-final-action configured-final-action--estimate" data-configured-final-action data-configured-show-estimate hidden>見積書</button>
                <button type="button" class="btn configured-final-action configured-final-action--order{{ $usesCart && !$cartEdit ? ' configured-final-action--add-to-cart' : '' }}" data-configured-final-action data-configured-order-info hidden>{{ $cartEdit ? 'カートの商品を更新' : ($usesCart ? 'カートに入れる' : 'ご注文情報入力へ') }}</button>
            </div>
        </form>
        @if ($hasProductNotice)
            <div id="configured-product-notice-modal" class="configured-help-modal configured-product-notice-modal" data-configured-notice-modal role="dialog" aria-modal="true" aria-label="Product notice">
                <div class="configured-help-dialog configured-product-notice-dialog">
                    <button type="button" class="configured-help-close" data-configured-notice-close aria-label="Close">&times;</button>
                    <div class="configured-product-notice-content">{!! $productNoticeHtml !!}</div>
                    <button type="button" class="configured-product-notice-ok" data-configured-notice-ok>OK</button>
                </div>
            </div>
        @endif
        <section class="configured-customer-details" data-configured-customer-details hidden>
            <table class="configured-customer-table"><tbody>
                <tr>
                    <td class="configured-customer-label">お名前（姓）</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[last_name]" maxlength="100" data-estimate-customer="last_name" autocomplete="family-name"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">お名前（名）</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[first_name]" maxlength="100" data-estimate-customer="first_name" autocomplete="given-name"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">法人名</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[company]" maxlength="100" data-estimate-customer="company" autocomplete="organization"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">郵便番号</td>
                    <td class="configured-customer-field">
                        <div class="configured-customer-postal">
                            <input type="text" name="estimate_customer[postal_code]" maxlength="8" inputmode="numeric" data-estimate-customer="postal_code" autocomplete="postal-code">
                            <button type="button" data-estimate-address-lookup>住所に変換</button>
                        </div>
                        <span class="configured-customer-error" data-estimate-address-error></span>
                    </td>
                </tr>
                <tr>
                    <td class="configured-customer-label">都道府県</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[prefecture]" data-estimate-customer="prefecture" autocomplete="address-level1"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">以降の住所</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[address]" data-estimate-customer="address" autocomplete="address-line1"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">番地、建物名、部屋番号</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[address_street]" data-estimate-customer="address_street" autocomplete="address-line2"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">TELハイフンなし</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[tel]" maxlength="30" inputmode="tel" data-estimate-customer="tel" autocomplete="tel"></td>
                </tr>
                <tr>
                    <td class="configured-customer-label">お客様メモ欄</td>
                    <td class="configured-customer-field"><input type="text" name="estimate_customer[comment]" maxlength="1000" data-estimate-customer="comment"></td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 10px 4px; border: 0; background: #fff;">
                        <button type="button" class="configured-customer-submit" data-estimate-customer-submit>御社情報確定（PDF出力）</button>
                        <p class="configured-customer-note">※社名や会社名の入力は任意です</p>
                    </td>
                </tr>
            </tbody></table>
        </section>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const orderForm = document.querySelector('#order-form.admin-configured-order-form');
            if (!orderForm) return;
            const stepLinks = Array.from(orderForm.querySelectorAll('[data-configured-step-link]'));
            const backButton = orderForm.querySelector('[data-configured-step-back]');
            const nextButton = orderForm.querySelector('[data-configured-step-next]');
            const finalActionButtons = Array.from(orderForm.querySelectorAll('[data-configured-final-action]'));
            const dependencies = @json($orderDependencies ?? []);
            const pricing = @json($orderPricing ?? ['product_rules' => [], 'option_rules' => []]);
            const discountSchedule = pricing.discount_schedule;
            const activeDiscountRate = function () {
                if (!discountSchedule) return pricing.discount_basis_points ?? 0;
                const seconds = Date.now() / 1000;
                const started = discountSchedule.starts_at === null || seconds >= discountSchedule.starts_at;
                const notEnded = discountSchedule.ends_at === null || seconds < discountSchedule.ends_at;
                return started && notEnded ? discountSchedule.basis_points : 0;
            };
            const pricesExcludeTax = pricing.price_display_type === 'without_tax';
            const productPriceField = pricesExcludeTax ? 'unit_price' : 'unit_price_with_tax';
            const optionPriceField = pricesExcludeTax ? 'additional_price' : 'additional_price_with_tax';
            let priceTotals = {};
            let priceBreakdown = { productTotal: 0, chargesByPriceType: new Map() };
            const addPriceTotals = function (addField) {
                Object.entries(priceTotals).forEach(function ([key, amount]) {
                    addField(key + '_amount', amount);
                });
            };
            const estimatePdfUrl = @json(route('products.estimate.pdf', ['productPath' => $product->slug]));
            const pdfPriceFields = {{ \Illuminate\Support\Js::from($product->pdf_price_summary_fields ?: $priceSummaryFields->all()) }};
            const customerDetailsStoreUrl = @json(route($usesCart ? 'cart.add' : 'products.customer.store', ['productPath' => $product->slug]));
            const cartItemId = @json($cartItemId);
            const cartEditing = @json($cartEditId !== null);
            const estimateCsrfToken = @json(csrf_token());
            const customerDetails = orderForm.querySelector('[data-configured-customer-details]');
            const orderInfoButton = orderForm.querySelector('[data-configured-order-info]');
            const quantityInput = orderForm.querySelector('input[name="quantity"]');
            const optionQuantityInputs = Array.from(orderForm.querySelectorAll('[data-option-quantity]'));
            const optionCounts = new Map();
            const previewOptionQuantityLabel = @json($product->slug === 'acrylic/tsumehodai' ? '詰め放題1枚あたり' : '1枚あたり');
            const optionQuantitySummary = function (input) {
                const count = Number(input?.value) || 0;
                return '1枚あたり' + count + '個（合計' + (count * getOrderQuantity()) + '個）';
            };
            const syncOptionQuantities = function () {
                optionCounts.clear();
                optionQuantityInputs.forEach(function (input) {
                    const sourceGroup = orderForm.querySelector('[data-configured-group="' + input.dataset.linkedGroup + '"]');
                    const selected = sourceGroup?.querySelector('input:checked:not(:disabled)[data-option-id]');
                    const active = Boolean(selected && selected.dataset.optionId !== input.dataset.zeroOption);
                    if (!active) input.value = '0';
                    else if (input.readOnly) input.value = input.dataset.defaultQuantity;
                    input.readOnly = !active;
                    input.required = active;
                    input.min = active ? input.dataset.minQuantity : '0';
                    if (selected) optionCounts.set(Number(selected.dataset.optionId), active ? (Number(input.value) || 0) * getOrderQuantity() : 0);
                });
            };
            const addOptionQuantities = function (addField) {
                optionQuantityInputs.forEach(input => addField(input.name, input.value));
            };
            let quantityValidationAttempted = false;
            const noticeModal = orderForm.querySelector('[data-configured-notice-modal]');
            const hideCustomerDetails = function () {
                if (customerDetails) customerDetails.hidden = true;
            };
            const showCustomerDetails = function () {
                if (!customerDetails) return;

                customerDetails.hidden = false;
                customerDetails.scrollIntoView({ behavior: 'smooth', block: 'start' });
                customerDetails.querySelector('input')?.focus({ preventScroll: true });
            };
            const closeNoticeModal = function () {
                if (!noticeModal) return;

                noticeModal.classList.remove('is-open');
                if (!orderForm.querySelector('[data-configured-help-modal].is-open')) {
                    document.body.classList.remove('configured-help-modal-open');
                }
            };
            const openNoticeModal = function () {
                if (!noticeModal) return false;

                noticeModal.classList.add('is-open');
                document.body.classList.add('configured-help-modal-open');
                noticeModal.querySelector('[data-configured-notice-ok]')?.focus();

                return true;
            };
            const continueToCustomerDetails = function () {
                closeNoticeModal();
                goToCustomerDetails();
            };
            let currentStep = 0;

            const currentStepHasDisabledOption = function () {
                const step = orderForm.querySelector('[data-configured-step="' + currentStep + '"]');
                return Boolean(step?.querySelector('input:checked:not(:disabled)[data-option-disabled="1"]'));
            };
            const updateDisabledOptionMessages = function () {
                orderForm.querySelectorAll('[data-configured-option]').forEach(function (option) {
                    const input = option.querySelector('input[data-option-id]');
                    const message = option.querySelector('[data-configured-disable-text]');
                    const isSelected = Boolean(input && !input.disabled && input.checked);
                    const isDisabled = input?.dataset.optionDisabled === '1';

                    option.classList.toggle('is-configured-disabled-selection', isSelected && isDisabled);
                    if (message) message.hidden = !(isSelected && isDisabled);
                });
            };
            const updateStepActions = function () {
                const hasNextStep = currentStep < stepLinks.length - 1;
                const isFinalStep = !hasNextStep;

                orderForm.querySelector('.configured-step-actions')?.classList.toggle('is-final', isFinalStep);
                if (backButton) backButton.hidden = currentStep === 0 || isFinalStep;
                if (nextButton) {
                    nextButton.hidden = isFinalStep;
                    nextButton.disabled = hasNextStep && currentStepHasDisabledOption();
                    if (hasNextStep) {
                        const label = stepLinks[currentStep + 1].querySelector('.configured-step-label')?.textContent.trim() || '次へ';
                        nextButton.textContent = label + 'へ';
                    }
                }

                finalActionButtons.forEach(function (button) { button.hidden = !isFinalStep; });
            };
            const showStep = function (index, shouldScroll) {
                currentStep = Math.max(0, Math.min(index, stepLinks.length - 1));
                orderForm.querySelectorAll('[data-configured-step]').forEach(function (step) {
                    step.classList.toggle('active', Number(step.dataset.configuredStep) === currentStep);
                });
                orderForm.querySelectorAll('[data-configured-step-link]').forEach(function (link) {
                    const stepIndex = Number(link.dataset.configuredStepLink);
                    link.classList.toggle('active', stepIndex === currentStep);
                    link.classList.toggle('completed', stepIndex < currentStep);
                });
                updateStepActions();
                if (shouldScroll) orderForm.querySelector('.configured-step-list')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            };
            const updateSummary = function () {
                syncOptionQuantities();
                const summaryValueForGroup = function (group) {
                    if (group.dataset.configuredDisplayType === 'option_quantity') {
                        return optionQuantitySummary(group.querySelector('[data-option-quantity]'));
                    }
                    if (group.dataset.configuredDisplayType === 'quantity_input') {
                        return group.querySelector('input[type="number"]:not(:disabled)')?.value || '-';
                    }
                    if (group.dataset.configuredDisplayType === 'switch') {
                        return Array.from(group.querySelectorAll('input[type="checkbox"]'))
                            .filter(function (input) { return !input.disabled && input.checked; })
                            .map(function (input) { return input.dataset.optionName || ''; })
                            .filter(Boolean)
                            .join('\u3001') || '\u306A\u3057';
                    }

                    return Array.from(group.querySelectorAll('input:checked:not(:disabled)'))
                        .map(function (input) { return input.dataset.optionName || ''; })
                        .filter(Boolean)
                        .join('\u3001') || '-';
                };
                orderForm.querySelectorAll('[data-configured-preview-summary], [data-configured-detail-summary], [data-configured-pdf-summary], [data-configured-confirm-summary], [data-configured-complete-summary]').forEach(function (cell) {
                    const group = orderForm.querySelector('[data-configured-group="' + cell.dataset.configuredSummaryGroup + '"]');
                    if (!group) return;

                    if (group.dataset.configuredDisplayType === 'option_quantity' && cell.hasAttribute('data-configured-preview-summary')) {
                        const count = Number(group.querySelector('[data-option-quantity]')?.value) || 0;
                        cell.replaceChildren(
                            previewOptionQuantityLabel + count + '個',
                            document.createElement('br'),
                            '（合計数量：' + (count * getOrderQuantity()) + '）'
                        );
                        return;
                    }

                    const optionId = Number(cell.dataset.configuredSummaryOption || 0);
                    if (optionId > 0) {
                        const input = group.querySelector('input[data-option-id="' + optionId + '"]');
                        const isSelected = Boolean(input && !input.disabled && input.checked);
                        cell.textContent = group.dataset.configuredDisplayType === 'switch'
                            ? (isSelected ? '\u3042\u308A' : '\u306A\u3057')
                            : (isSelected ? (input.dataset.optionName || '-') : '-');
                        return;
                    }

                    cell.textContent = summaryValueForGroup(group);
                });
                orderForm.querySelectorAll('[data-configured-group]').forEach(function (group) {
                    const summaryCells = orderForm.querySelectorAll(
                        '[data-configured-preview-summary="' + group.dataset.configuredGroup + '"], [data-configured-detail-summary="' + group.dataset.configuredGroup + '"], [data-configured-pdf-summary="group-' + group.dataset.configuredGroup + '"], [data-configured-confirm-summary="group-' + group.dataset.configuredGroup + '"], [data-configured-complete-summary="group-' + group.dataset.configuredGroup + '"]'
                    );
                    const setSummaryValue = function (value) {
                        summaryCells.forEach(function (cell) {
                            cell.textContent = value;
                        });
                    };
                    const summary = {
                        set textContent (value) {
                            setSummaryValue(value);
                        },
                    };
                    if (group.dataset.configuredDisplayType === 'quantity_input') {
                        setSummaryValue(group.querySelector('input[type="number"]')?.value || '-');
                        return;
                    }
                    if (group.dataset.configuredDisplayType === 'option_quantity') {
                        setSummaryValue(optionQuantitySummary(group.querySelector('[data-option-quantity]')));
                        return;
                    }
                    if (group.dataset.configuredDisplayType === 'switch') {
                        if (summary) summary.textContent = group.querySelector('input[type="checkbox"]')?.checked ? 'あり' : 'なし';
                        return;
                    }

                    const selected = Array.from(group.querySelectorAll('input:checked:not(:disabled)'));
                    const names = selected.map(function (input) { return input.dataset.optionName || ''; }).filter(Boolean);
                    if (summary) summary.textContent = names.join('、') || '-';
                });
                orderForm.querySelectorAll('[data-configured-previous-order]').forEach(function (detail) {
                    const group = detail.closest('[data-configured-group]');
                    const isYes = group?.querySelector('input:checked[data-previous-order-yes="1"]') !== null;
                    detail.hidden = !isYes;
                    const field = detail.querySelector('input[type="text"]');
                    if (field) field.disabled = !isYes;
                });
                const selectedOptionForDisplayType = function (displayType) {
                    const group = Array.from(orderForm.querySelectorAll('[data-configured-group]')).find(function (candidate) {
                        return candidate.dataset.configuredDisplayType === displayType;
                    });
                    return Array.from(group?.querySelectorAll('input:checked[data-option-name]') || []).find(function (input) {
                        return input.dataset.optionImage && !input.disabled;
                    });
                };
                const previewGroup = orderForm.querySelector('[data-configured-part-group]')
                    ?? orderForm.querySelector('[data-configured-pedestal-group]');
                const previewOption = previewGroup?.querySelector('input:checked:not(:disabled)[data-option-name]');
                const paperPreviewOption = selectedOptionForDisplayType('paper_preview');
                const previewName = orderForm.querySelector('[data-configured-preview-name]');
                const previewImage = orderForm.querySelector('[data-configured-preview-image]');
                const paperPreviewName = orderForm.querySelector('[data-configured-paper-preview-name]');
                const paperPreviewImage = orderForm.querySelector('[data-configured-paper-preview-image]');
                if (previewName) previewName.textContent = previewOption?.dataset.optionName || '-';
                if (paperPreviewName) paperPreviewName.textContent = paperPreviewOption?.dataset.optionName || 'なし';
                for (const [image, option] of [[previewImage, previewOption], [paperPreviewImage, paperPreviewOption]]) {
                    if (!image) continue;
                    const filename = option?.dataset.optionImage;
                    if (filename) image.src = '/product-options/' + encodeURIComponent(filename);
                    else image.removeAttribute('src');
                }
            };
            const formatPrice = function (amount) {
                return Math.round(Number(amount) || 0).toLocaleString('ja-JP') + '円';
            };
            const getOrderQuantity = function () {
                const input = quantityInput;
                const quantity = Number(input?.value || 1);
                return Number.isFinite(quantity) && quantity > 0 ? Math.floor(quantity) : 1;
            };
            const selectedOptionIds = function () {
                return new Set(Array.from(orderForm.querySelectorAll('input:checked:not(:disabled)[data-option-id]'))
                    .map(function (input) { return Number(input.dataset.optionId); })
                    .filter(function (id) { return Number.isFinite(id) && id > 0; }));
            };
            const updateSwitchQuantityAvailability = function () {
                if (!quantityInput) return false;
                const quantity = quantityInput.value.trim() === '' ? NaN : Number(quantityInput.value);
                let selectionChanged = false;
                orderForm.querySelectorAll('.configured-switch-row input[type="checkbox"][data-option-id]').forEach(function (input) {
                    const option = input.closest('[data-configured-option]');
                    const rule = option.dataset.quantityRule || 'no_limit';
                    const min = Number.parseInt(option.dataset.minQty, 10);
                    const max = Number.parseInt(option.dataset.maxQty, 10);
                    const exact = Number.parseInt(option.dataset.exactQty, 10);
                    const hasMin = ['minimum_only', 'min_max_range'].includes(rule) && Number.isFinite(min);
                    const hasMax = ['maximum_only', 'min_max_range'].includes(rule) && Number.isFinite(max);
                    const hasExact = rule === 'exact_quantity_only' && Number.isFinite(exact);
                    const validQuantity = Number.isInteger(quantity) && quantity >= 1;
                    const unavailable = (hasMin || hasMax || hasExact) && (!validQuantity || (hasMin && quantity < min) || (hasMax && quantity > max) || (hasExact && quantity !== exact));
                    if (input.dataset.configuredOriginalDisabled === undefined) input.dataset.configuredOriginalDisabled = input.disabled ? '1' : '0';
                    input.dataset.configuredQuantityDisabled = unavailable ? '1' : '0';
                    input.disabled = unavailable || input.dataset.configuredOriginalDisabled === '1' || input.dataset.configuredDependencyDisabled === '1';
                    input.closest('.configured-switch-row').classList.toggle('is-quantity-unavailable', unavailable);
                    if (unavailable && input.checked) {input.checked = false; selectionChanged = true;}
                    const warning = option.querySelector('[data-switch-quantity-warning]');
                    if (warning) {
                        warning.hidden = !unavailable;
                        input.setAttribute('aria-describedby', warning.id);
                        if (unavailable) {
                            const name = (input.dataset.optionName || '').replace(/[（(]\s*[\d,]+\s*個[^)）]*[)）]/g, '').trim();
                            const format = value => Number(value).toLocaleString('ja-JP');
                            warning.textContent = hasExact
                                ? name + 'は' + format(exact) + '個のご注文のみ受付'
                                : hasMin && (!validQuantity || quantity < min)
                                    ? name + 'は' + format(min) + '個以上のご注文から受付'
                                    : name + 'は' + format(max) + '個以下のご注文で受付';
                        }
                    }
                });
                return selectionChanged;
            };
            const applyQuantityRules = function () {
                if (!quantityInput) return { min: 1, max: null, hasRule: false, conflict: false };
                if (updateSwitchQuantityAvailability()) applyDependencies();

                const groupMin = Number.parseInt(quantityInput.dataset.quantityMin, 10);
                const groupMax = Number.parseInt(quantityInput.dataset.quantityMax, 10);
                let min = Number.isFinite(groupMin) ? Math.max(1, groupMin) : 1;
                let max = Number.isFinite(groupMax) ? groupMax : null;
                let hasRule = Number.isFinite(groupMin) || Number.isFinite(groupMax);
                let exactQuantity = null;
                let hasConflictingExactValues = false;

                Array.from(orderForm.querySelectorAll('input:checked:not(:disabled)[data-option-id]')).forEach(function (input) {
                    const option = input.closest('[data-configured-option]');
                    if (!option) return;

                    const rule = option.dataset.quantityRule || 'no_limit';
                    const configuredMin = Number.parseInt(option.dataset.minQty, 10);
                    const configuredMax = Number.parseInt(option.dataset.maxQty, 10);
                    const exact = Number.parseInt(option.dataset.exactQty, 10);

                    if (rule === 'minimum_only' || rule === 'min_max_range') {
                        if (Number.isFinite(configuredMin)) {
                            min = Math.max(min, configuredMin);
                            hasRule = true;
                        }
                    }
                    if (rule === 'maximum_only' || rule === 'min_max_range') {
                        if (Number.isFinite(configuredMax)) {
                            max = max === null ? configuredMax : Math.min(max, configuredMax);
                            hasRule = true;
                        }
                    }
                    if (rule === 'exact_quantity_only' && Number.isFinite(exact)) {
                        if (exactQuantity !== null && exactQuantity !== exact) {
                            hasConflictingExactValues = true;
                        } else {
                            exactQuantity = exact;
                        }
                        min = Math.max(min, exact);
                        max = max === null ? exact : Math.min(max, exact);
                        hasRule = true;
                    }
                });

                const conflict = hasConflictingExactValues || (max !== null && min > max);
                const lockToExactQuantity = exactQuantity !== null && !hasConflictingExactValues;
                quantityInput.min = String(min);
                if (max === null) quantityInput.removeAttribute('max');
                else quantityInput.max = String(max);
                quantityInput.readOnly = lockToExactQuantity;
                quantityInput.setAttribute('aria-readonly', lockToExactQuantity ? 'true' : 'false');
                if (lockToExactQuantity) quantityInput.value = String(exactQuantity);
                quantityInput.setCustomValidity(conflict ? '選択したオプションの数量条件が一致しません。' : '');
                const guidance = quantityInput.closest('.configured-quantity-input')?.querySelector('.configured-quantity-guidance');
                if (guidance) {
                    const formatQuantity = value => Number(value).toLocaleString('ja-JP');
                    guidance.textContent = conflict
                        ? '選択したオプションの数量条件が一致しません。'
                        : (min === max
                            ? 'ご注文は' + formatQuantity(min) + 'でお願いします。'
                            : 'ご注文は' + formatQuantity(min) + '以上' + (max === null ? '' : formatQuantity(max) + '以下') + 'でお願いします。');
                    guidance.hidden = !quantityValidationAttempted || quantityInput.validity.valid;
                }

                return { min: min, max: max, hasRule: hasRule, conflict: conflict };
            };
            const goToCustomerDetails = function () {
                const transferForm = document.createElement('form');
                transferForm.method = 'POST';
                transferForm.action = customerDetailsStoreUrl;
                transferForm.style.display = 'none';

                const addField = function (name, value) {
                    const field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = name;
                    field.value = value == null ? '' : String(value);
                    transferForm.appendChild(field);
                };
                const amountFromText = function (value) {
                    const amount = Number(String(value || '').replace(/[^0-9.-]/g, ''));
                    return Number.isFinite(amount) ? Math.round(amount) : 0;
                };
                const priceRowKey = function (marker) {
                    if (marker?.dataset.configuredPriceField) return marker.dataset.configuredPriceField;
                    if (marker?.dataset.configuredPriceOption) return 'option-' + marker.dataset.configuredPriceOption;
                    if (marker?.dataset.configuredPriceGroup) return 'group-' + marker.dataset.configuredPriceGroup;
                    return '';
                };

                addField('_token', estimateCsrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '');
                addField('quantity', getOrderQuantity());
                addOptionQuantities(addField);
                selectedOptionIds().forEach(function (id) {
                    addField('selected_option_ids[]', id);
                });
                if (cartItemId) {
                    addField('item_id', cartItemId);
                    addField('editing', cartEditing ? '1' : '0');
                    const previousOrder = orderForm.querySelector('input:not(:disabled)[name$="[previous_order_number]"]');
                    if (previousOrder) addField('previous_order_number', previousOrder.value);
                    document.body.appendChild(transferForm);
                    transferForm.submit();
                    return;
                }
                addPriceTotals(addField);

                const orderValues = [];
                orderForm.querySelectorAll('#configured-order-form input, #configured-order-form select, #configured-order-form textarea').forEach(function (control) {
                    if (!control.name || control.disabled) return;
                    if ((control.type === 'checkbox' || control.type === 'radio') && !control.checked) return;
                    orderValues.push({ name: control.name, value: control.value });
                });
                addField('order_values', JSON.stringify(orderValues));

                addField('confirm_summary_present', '1');
                addField('confirm_price_rows_present', '1');
                addField('complete_summary_present', '1');
                addField('complete_price_rows_present', '1');

                Array.from(orderForm.querySelectorAll('[data-configured-pdf-summary]')).forEach(function (cell, index) {
                    const label = cell.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || '';
                    addField('summary[' + index + '][key]', cell.dataset.configuredPdfSummary || '');
                    addField('summary[' + index + '][label]', label);
                    addField('summary[' + index + '][value]', cell.textContent.trim());
                });

                Array.from(orderForm.querySelectorAll('[data-configured-detail-summary]')).forEach(function (cell, index) {
                    const label = cell.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || '';
                    addField('order_summary[' + index + '][key]', cell.dataset.configuredDetailSummary || '');
                    addField('order_summary[' + index + '][label]', label);
                    addField('order_summary[' + index + '][value]', cell.textContent.trim());
                });

                Array.from(orderForm.querySelectorAll('[data-configured-confirm-summary]')).forEach(function (cell, index) {
                    const label = cell.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || '';
                    addField('confirm_summary[' + index + '][key]', cell.dataset.configuredConfirmSummary || '');
                    addField('confirm_summary[' + index + '][label]', label);
                    addField('confirm_summary[' + index + '][value]', cell.textContent.trim());
                });

                Array.from(orderForm.querySelectorAll('[data-configured-complete-summary]')).forEach(function (cell, index) {
                    const label = cell.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || '';
                    addField('complete_summary[' + index + '][key]', cell.dataset.configuredCompleteSummary || '');
                    addField('complete_summary[' + index + '][label]', label);
                    addField('complete_summary[' + index + '][value]', cell.textContent.trim());
                });

                Array.from(orderForm.querySelectorAll('.configured-confirm-price-table tbody tr')).forEach(function (row, index) {
                    const cells = Array.from(row.children);
                    const valueCell = cells[1];
                    const marker = valueCell?.matches('[data-configured-price-row]')
                        ? valueCell
                        : valueCell?.querySelector('[data-configured-price-row]');
                    addField('confirm_price_rows[' + index + '][key]', priceRowKey(marker));
                    addField('confirm_price_rows[' + index + '][label]', cells[0]?.textContent.trim() || '');
                    addField('confirm_price_rows[' + index + '][amount]', amountFromText(valueCell?.textContent));
                    addField('confirm_price_rows[' + index + '][kind]', marker?.dataset.configuredPriceRow || 'charge');
                });

                Array.from(orderForm.querySelectorAll('.configured-complete-price-table tbody tr')).forEach(function (row, index) {
                    const cells = Array.from(row.children);
                    const valueCell = cells[1];
                    const marker = valueCell?.matches('[data-configured-price-row]')
                        ? valueCell
                        : valueCell?.querySelector('[data-configured-price-row]');
                    addField('complete_price_rows[' + index + '][key]', priceRowKey(marker));
                    addField('complete_price_rows[' + index + '][label]', cells[0]?.textContent.trim() || '');
                    addField('complete_price_rows[' + index + '][amount]', amountFromText(valueCell?.textContent));
                    addField('complete_price_rows[' + index + '][kind]', marker?.dataset.configuredPriceRow || 'charge');
                });

                Array.from(orderForm.querySelectorAll('.configured-price-table tbody tr')).forEach(function (row, index) {
                    const cells = Array.from(row.children);
                    const valueCell = cells[1];
                    const marker = valueCell?.matches('[data-configured-price-row]')
                        ? valueCell
                        : valueCell?.querySelector('[data-configured-price-row]');
                    const label = cells[0]?.textContent.trim() || '';
                    const kind = marker?.dataset.configuredPriceRow || (label === '商品代金' ? 'product' : 'charge');
                    addField('price_rows[' + index + '][key]', priceRowKey(marker));
                    addField('price_rows[' + index + '][label]', label);
                    addField('price_rows[' + index + '][amount]', amountFromText(valueCell?.textContent));
                    addField('price_rows[' + index + '][kind]', kind);
                });

                if (orderInfoButton) orderInfoButton.disabled = true;
                document.body.appendChild(transferForm);
                transferForm.submit();
            };
            const matchingTier = function (tiers, quantity, allowDisplayFallback = true) {
                const usableTiers = (Array.isArray(tiers) ? tiers : [])
                    .filter(function (tier) { return Number(tier.quantity) > 0; });
                if (!usableTiers.length) return null;

                const fixedTiers = usableTiers.filter(tier => tier.max_quantity != null);
                const fixedTier = fixedTiers
                    .filter(tier => Number(tier.quantity) <= quantity && quantity <= Number(tier.max_quantity))
                    .sort((left, right) => right.quantity - left.quantity)[0];
                if (fixedTier) return fixedTier;

                const unitTiers = usableTiers.filter(tier => tier.max_quantity == null);
                const eligibleTiers = unitTiers.filter(tier => Number(tier.quantity) <= quantity);
                if (eligibleTiers.length) {
                    return eligibleTiers.reduce(function (selected, tier) {
                        return Number(tier.quantity) > Number(selected.quantity) ? tier : selected;
                    });
                }

                return !allowDisplayFallback || fixedTiers.length ? null : (unitTiers.find(tier => tier.is_display) || unitTiers[0]);
            };
            const ruleMatches = function (rule, selectedIds) {
                return (Array.isArray(rule.conditions) ? rule.conditions : []).every(function (optionId) {
                    return selectedIds.has(Number(optionId));
                });
            };
            const findProductTier = function (quantity, selectedIds) {
                const productRules = Array.isArray(pricing.product_rules) ? pricing.product_rules : [];
                const matchingRules = productRules.filter(rule => ruleMatches(rule, selectedIds));
                const defaultRule = matchingRules.find(rule => rule.conditions.length === 0);
                const hasDefaultTier = Boolean(matchingTier(defaultRule?.tiers, quantity, false));
                const match = matchingRules
                    .sort((left, right) => right.conditions.length - left.conditions.length)
                    .map(rule => ({rule, tier: matchingTier(rule.tiers, quantity, !hasDefaultTier)}))
                    .find(price => price.tier);
                return {
                    tier: match?.tier,
                    rule: match?.rule,
                    missing: !match && matchingRules.some(rule => rule.tiers.some(tier => tier.max_quantity != null)),
                };
            };
            const updatePricing = function () {
                const quantity = getOrderQuantity();
                const selectedIds = selectedOptionIds();
                const optionRules = Array.isArray(pricing.option_rules) ? pricing.option_rules : [];
                const {tier: productTier, rule: productRule} = findProductTier(quantity, selectedIds);
                const isFixedTotal = productTier?.max_quantity != null;
                const unitPrice = Number(productTier?.[productPriceField]) || 0;
                const surchargeField = pricesExcludeTax ? 'unit_surcharge' : 'unit_surcharge_with_tax';
                const unitSurcharge = Number(productRule?.[surchargeField]) || 0;
                const productAmount = (isFixedTotal ? unitPrice : unitPrice * quantity) + unitSurcharge * quantity;
                const productTotal = Math.round(productAmount);
                const chargesByGroup = new Map();
                const chargesByOption = new Map();
                const chargesByPriceType = new Map();
                const optionDisplayPrices = new Map();

                optionRules.forEach(function (rule) {
                    const targetOptionId = Number(rule.target_option_id);
                    if (!targetOptionId) return;

                    const tier = matchingTier(rule.tiers, quantity);
                    if (!tier) return;

                    const tierPrice = Number(tier[optionPriceField]) || 0;
                    // Show each option's unit price as soon as the form loads.
                    // The option itself is treated as the preview selection so
                    // conditions that include the target option still match.
                    const displayConditionIds = new Set(selectedIds);
                    displayConditionIds.add(targetOptionId);
                    if (rule.is_global && optionRules.some(candidate => !candidate.is_global
                        && Number(candidate.target_option_id) === targetOptionId
                        && ruleMatches(candidate, displayConditionIds)
                        && matchingTier(candidate.tiers, quantity))) return;
                    if (ruleMatches(rule, displayConditionIds)) {
                        optionDisplayPrices.set(
                            targetOptionId,
                            (optionDisplayPrices.get(targetOptionId) || 0) + tierPrice
                        );
                    }

                    // Only selected options contribute to the order total.
                    if (!selectedIds.has(targetOptionId) || !ruleMatches(rule, selectedIds)) return;

                    const perPiece = rule.price_type === 'per_piece';
                    const count = optionCounts.get(targetOptionId) ?? quantity;
                    const charge = count === 0 ? 0 : Math.round(perPiece ? tierPrice * count : tierPrice);
                    chargesByOption.set(targetOptionId, (chargesByOption.get(targetOptionId) || 0) + charge);

                    const priceType = perPiece ? 'per_piece' : 'per_order';
                    const optionCharges = chargesByPriceType.get(targetOptionId) ?? new Map();
                    const line = optionCharges.get(priceType) ?? { amount: 0, unitPrice: 0 };
                    line.amount += charge;
                    line.unitPrice += count === 0 ? 0 : (perPiece ? tierPrice : charge);
                    optionCharges.set(priceType, line);
                    chargesByPriceType.set(targetOptionId, optionCharges);

                    const groupId = Number(rule.target_group_id);
                    if (groupId > 0) chargesByGroup.set(groupId, (chargesByGroup.get(groupId) || 0) + charge);
                });

                const optionChargeTotal = Array.from(chargesByOption.values()).reduce(function (total, amount) {
                    return total + amount;
                }, 0);
                const subtotal = productTotal + optionChargeTotal;
                const discount = Math.floor(Math.max(0, subtotal) * activeDiscountRate() / 10000);
                const freeMinimum = pricing.shipping_free_minimum;
                const productAmountWithTax = pricesExcludeTax ? Math.round(productAmount * 1.1) : productTotal;
                const shippingFee = freeMinimum != null && productAmountWithTax >= Number(freeMinimum)
                    ? 0 : (Number(pricing.shipping_fee ?? 800) || 0);
                const shipping = pricesExcludeTax ? shippingFee : Math.round(shippingFee * 1.1);
                const amountBeforeTax = subtotal - discount + shipping;
                const tax = pricesExcludeTax ? Math.floor(amountBeforeTax / 10) : 0;
                const total = amountBeforeTax + tax;
                priceTotals = { subtotal, discount, shipping, total };
                if (pricesExcludeTax) priceTotals.tax = tax;
                priceBreakdown = { productTotal, isFixedTotal, chargesByPriceType };

                orderForm.querySelectorAll('[data-configured-price-row="shipping"]').forEach(function (cell) {
                    cell.textContent = formatPrice(shipping);
                });

                orderForm.querySelectorAll('[data-configured-price-row="product"]').forEach(function (cell) {
                    cell.textContent = formatPrice(productTotal);
                });
                orderForm.querySelectorAll('[data-configured-price-group]').forEach(function (cell) {
                    cell.textContent = formatPrice(chargesByGroup.get(Number(cell.dataset.configuredPriceGroup)) || 0);
                });
                orderForm.querySelectorAll('[data-configured-price-option]').forEach(function (cell) {
                    cell.textContent = formatPrice(chargesByOption.get(Number(cell.dataset.configuredPriceOption)) || 0);
                });
                orderForm.querySelectorAll('[data-configured-price-row="subtotal"]').forEach(function (cell) {
                    cell.textContent = formatPrice(subtotal);
                });
                orderForm.querySelectorAll('[data-configured-price-row="discount"]').forEach(function (cell) {
                    cell.textContent = formatPrice(discount);
                });
                orderForm.querySelectorAll('[data-configured-price-row="tax"]').forEach(function (cell) {
                    cell.textContent = formatPrice(tax);
                });
                orderForm.querySelectorAll('[data-configured-price-row="total"]').forEach(function (cell) {
                    cell.textContent = formatPrice(total);
                });
                orderForm.querySelectorAll('.prd_total').forEach(function (element) {
                    element.textContent = Math.round(total).toLocaleString('ja-JP');
                });
                orderForm.querySelectorAll('[data-configured-option-price]').forEach(function (element) {
                    element.textContent = '+' + formatPrice(optionDisplayPrices.get(Number(element.dataset.configuredOptionPrice)) || 0);
                });
            };
            const updateDependencyStates = function () {
                const targetStates = new Map();
                const checkedOptions = new Set(Array.from(orderForm.querySelectorAll('input:checked[data-option-id]'), function (input) {
                    return Number(input.dataset.optionId);
                }));

                dependencies.forEach(function (dependency) {
                    const targetKey = dependency.target_type + ':' + dependency.target_id;
                    const state = targetStates.get(targetKey) || {
                        type: dependency.target_type,
                        id: dependency.target_id,
                        showMatches: [],
                        unlockMatches: [],
                        hide: false,
                        lock: false,
                        disable: false,
                    };
                    const isTriggered = checkedOptions.has(Number(dependency.trigger_option_id));

                    if (dependency.action_type === 'show') state.showMatches.push(isTriggered);
                    if (dependency.action_type === 'unlock') state.unlockMatches.push(isTriggered);
                    if (dependency.action_type === 'hide' && isTriggered) state.hide = true;
                    if (dependency.action_type === 'lock' && isTriggered) state.lock = true;
                    if (dependency.action_type === 'disable' && isTriggered) state.disable = true;
                    targetStates.set(targetKey, state);
                });

                const controlStates = new Map();
                targetStates.forEach(function (state) {
                    const target = state.type === 'group'
                        ? orderForm.querySelector('[data-configured-group="' + state.id + '"]')
                        : orderForm.querySelector('[data-configured-option="' + state.id + '"]');
                    if (!target) return;

                    const isVisible = !state.hide && (state.showMatches.length === 0 || state.showMatches.some(Boolean));
                    const isLocked = state.lock || (state.unlockMatches.length > 0 && !state.unlockMatches.some(Boolean));
                    const isDisabled = !isVisible || isLocked || state.disable;
                    target.classList.toggle('is-configured-hidden', !isVisible);
                    target.classList.toggle('is-configured-locked', isLocked);
                    target.setAttribute('aria-hidden', isVisible ? 'false' : 'true');

                    target.querySelectorAll('input, select, textarea, button').forEach(function (control) {
                        const controlState = controlStates.get(control) || {disabled: false, locked: false};
                        controlState.disabled ||= isDisabled;
                        controlState.locked ||= isLocked;
                        controlStates.set(control, controlState);
                    });
                });

                controlStates.forEach(function (state, control) {
                    if (control.dataset.configuredOriginalDisabled === undefined) {
                        control.dataset.configuredOriginalDisabled = control.disabled ? '1' : '0';
                    }
                    control.dataset.configuredDependencyDisabled = state.disabled ? '1' : '0';
                    control.disabled = state.disabled || control.dataset.configuredOriginalDisabled === '1' || control.dataset.configuredQuantityDisabled === '1';
                });

                return controlStates;
            };
            const applyDependencies = function () {
                // A replacement can trigger another rule. Keep checking until no
                // checked choice is locked, and never retry a rejected choice.
                const rejected = new Set();
                const radioGroups = new Set();
                while (true) {
                    const controlStates = updateDependencyStates();
                    let cleared = false;
                    controlStates.forEach(function (state, control) {
                        if (!state.locked || !control.checked || !control.hasAttribute('data-option-id')) return;
                        control.checked = false;
                        rejected.add(control);
                        cleared = true;
                        if (control.type === 'radio') radioGroups.add(control.closest('[data-configured-group]'));
                    });

                    // Recompute with the locked choices removed before picking a replacement.
                    if (cleared) continue;

                    let replaced = false;
                    for (const group of radioGroups) {
                        if (!group || group.classList.contains('is-configured-hidden') || group.querySelector('input[type="radio"]:checked:not(:disabled)')) continue;
                        const replacement = Array.from(group.querySelectorAll('input[type="radio"]:not(:disabled)[data-option-id]')).find(function (input) {
                            return !rejected.has(input) && input.dataset.optionDisabled !== '1';
                        });
                        if (replacement) {
                            replacement.checked = true;
                            replaced = true;
                        }
                    }
                    if (!replaced) return;
                }
            };
            const missingRequiredRadioChoice = function (group) {
                if (group.classList.contains('is-configured-hidden') || !group.querySelector('input[type="radio"][required]')) return false;
                const radios = Array.from(group.querySelectorAll('input[type="radio"]'));
                return radios.some(input => !input.disabled || input.closest('.is-configured-locked'))
                    && !radios.some(input => input.checked && !input.disabled);
            };
            const attemptedSteps = new Set();
            const updateRequiredMessages = function () {
                orderForm.querySelectorAll('[data-configured-step]').forEach(function (step) {
                    const attempted = attemptedSteps.has(Number(step.dataset.configuredStep));
                    step.querySelectorAll('.configured-option-group').forEach(function (group) {
                        const message = group.querySelector('.configured-required');
                        if (!message) return;
                        const missing = missingRequiredRadioChoice(group)
                            || (!group.classList.contains('is-configured-hidden') && Array.from(group.querySelectorAll('input[required]:not([type="radio"]):not(:disabled), select[required]:not(:disabled), textarea[required]:not(:disabled)')).some(input => !input.validity.valid));
                        message.hidden = !attempted || !missing;
                    });
                });
            };
            const currentStepIsValid = function () {
                const step = orderForm.querySelector('[data-configured-step="' + currentStep + '"]');
                if (!step) return true;
                attemptedSteps.add(currentStep);
                const missingRadioGroup = Array.from(orderForm.querySelectorAll('[data-configured-group]')).find(function (group) {
                    return Number(group.closest('[data-configured-step]')?.dataset.configuredStep) <= currentStep
                        && missingRequiredRadioChoice(group);
                });
                if (missingRadioGroup) {
                    const missingStep = Number(missingRadioGroup.closest('[data-configured-step]').dataset.configuredStep);
                    attemptedSteps.add(missingStep);
                    if (missingStep !== currentStep) showStep(missingStep, true);
                    updateRequiredMessages();
                    const available = missingRadioGroup.querySelector('input[type="radio"]:not(:disabled)');
                    if (available) available.focus();
                    else missingRadioGroup.scrollIntoView({block: 'center'});
                    return false;
                }
                updateRequiredMessages();

                const disabledInput = step.querySelector('input:checked:not(:disabled)[data-option-disabled="1"]');
                if (disabledInput) {
                    updateDisabledOptionMessages();
                    disabledInput.focus();
                    return false;
                }

                const quantityIsInThisStep = quantityInput && !quantityInput.disabled && step.contains(quantityInput);
                const isFinalStep = currentStep === stepLinks.length - 1;
                const invalidOptionQuantity = optionQuantityInputs.find(input => !input.disabled
                    && (isFinalStep || step.contains(input)) && !input.validity.valid);
                if (invalidOptionQuantity) {
                    if (!step.contains(invalidOptionQuantity)) {
                        showStep(Number(invalidOptionQuantity.closest('[data-configured-step]').dataset.configuredStep), true);
                    }
                    invalidOptionQuantity.reportValidity();
                    invalidOptionQuantity.focus();
                    return false;
                }
                if (quantityInput && !quantityInput.disabled && (quantityIsInThisStep || isFinalStep)) {
                    quantityValidationAttempted = true;
                    const bounds = applyQuantityRules();
                    const submittedQuantity = quantityInput.value.trim() === '' ? 1 : Number(quantityInput.value);
                    const isOutsideConfiguredBounds = bounds.hasRule
                        && (submittedQuantity < bounds.min || (bounds.max !== null && submittedQuantity > bounds.max));

                    if (isOutsideConfiguredBounds && !bounds.conflict) {
                        const message = bounds.min === bounds.max
                            ? 'ご注文数量は' + bounds.min + '個で入力してください。'
                            : (submittedQuantity < bounds.min
                                ? 'ご注文数量は' + bounds.min + '個以上で入力してください。'
                                : 'ご注文数量は' + bounds.max + '個以下で入力してください。');
                        quantityInput.setCustomValidity(message);
                    } else if (isFinalStep && quantityInput.validity.valid && findProductTier(submittedQuantity, selectedOptionIds()).missing) {
                        quantityInput.setCustomValidity('この数量に対応する製作料金がありません。');
                        if (!quantityIsInThisStep) {
                            showStep(Number(quantityInput.closest('[data-configured-step]').dataset.configuredStep), true);
                        }
                    }

                    const quantityGuidance = quantityInput.closest('.configured-quantity-input')?.querySelector('.configured-quantity-guidance');
                    if (quantityGuidance) quantityGuidance.hidden = quantityInput.validity.valid;

                    if (!quantityInput.checkValidity()) {
                        quantityInput.reportValidity();
                        quantityInput.focus();
                        return false;
                    }
                }

                const requiredInputs = Array.from(step.querySelectorAll('input[required]:not([type="radio"]):not(:disabled), select[required]:not(:disabled), textarea[required]:not(:disabled)'));
                for (const input of requiredInputs) {
                    if (input.checkValidity()) continue;

                    input.reportValidity();
                    input.focus();
                    return false;
                }

                return true;
            };
            stepLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    const targetStep = Number(link.dataset.configuredStepLink);
                    if (targetStep > currentStep && !currentStepIsValid()) return;
                    showStep(targetStep, false);
                });
            });
            nextButton?.addEventListener('click', function () {
                if (currentStepIsValid()) showStep(currentStep + 1, true);
            });
            backButton?.addEventListener('click', function () { showStep(currentStep - 1, true); });
            orderForm.querySelectorAll('[data-configured-jump-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    hideCustomerDetails();
                    showStep(Number(button.dataset.configuredJumpStep), true);
                });
            });
            orderForm.querySelector('[data-configured-clear]')?.addEventListener('click', function () {
                attemptedSteps.clear();
                quantityValidationAttempted = false;
                orderForm.querySelector('#configured-order-form')?.reset();
                updateRequiredMessages();
                customerDetails?.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                hideCustomerDetails();
                applyDependencies();
                applyQuantityRules();
                updateDisabledOptionMessages();
                updateSummary();
                updatePricing();
                showStep(0, true);
            });
            orderForm.querySelector('[data-configured-show-estimate]')?.addEventListener('click', function () {
                if (!currentStepIsValid()) return;

                updateSummary();
                updatePricing();

                if (!customerDetails) return;
                const shouldShow = customerDetails.hidden;
                customerDetails.hidden = !shouldShow;
                if (shouldShow) {
                    customerDetails.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    customerDetails.querySelector('input')?.focus({ preventScroll: true });
                }
            });
            orderInfoButton?.addEventListener('click', function () {
                if (!currentStepIsValid()) return;

                updateSummary();
                updatePricing();

                if (openNoticeModal()) return;
                goToCustomerDetails();
            });
            noticeModal?.addEventListener('click', function (event) {
                if (event.target === noticeModal || event.target.closest('[data-configured-notice-close]')) {
                    closeNoticeModal();
                    return;
                }

                if (event.target.closest('[data-configured-notice-ok]')) continueToCustomerDetails();
            });
            orderForm.querySelector('[data-estimate-address-lookup]')?.addEventListener('click', async function () {
                const postalInput = orderForm.querySelector('[data-estimate-customer="postal_code"]');
                const prefectureInput = orderForm.querySelector('[data-estimate-customer="prefecture"]');
                const addressInput = orderForm.querySelector('[data-estimate-customer="address"]');
                const error = orderForm.querySelector('[data-estimate-address-error]');
                const button = this;
                const postalCode = String(postalInput?.value || '').replace(/[^0-9]/g, '');

                if (postalCode.length !== 7) {
                    if (error) error.textContent = '郵便番号を7桁で入力してください。';
                    return;
                }

                if (error) error.textContent = '';
                button.disabled = true;
                try {
                    const response = await fetch('https://zipcloud.ibsnet.co.jp/api/search?zipcode=' + postalCode);
                    const data = await response.json();
                    const result = data.results?.[0];
                    if (!result) throw new Error('not-found');
                    if (prefectureInput) prefectureInput.value = result.address1 || '';
                    if (addressInput) addressInput.value = (result.address2 || '') + (result.address3 || '');
                } catch (errorResponse) {
                    if (error) error.textContent = '自動変換できませんでした。都道府県、以降の住所をご入力下さい';
                    if (prefectureInput) prefectureInput.value = '';
                    if (addressInput) addressInput.value = '';
                } finally {
                    button.disabled = false;
                }
            });
            orderForm.querySelector('[data-estimate-customer-submit]')?.addEventListener('click', function () {
                if (!currentStepIsValid()) return;

                const downloadFrameName = 'configured_estimate_download_' + Date.now();
                const downloadFrame = document.createElement('iframe');
                downloadFrame.name = downloadFrameName;
                downloadFrame.title = 'PDF download';
                downloadFrame.hidden = true;
                downloadFrame.setAttribute('aria-hidden', 'true');
                document.body.appendChild(downloadFrame);

                const exportForm = document.createElement('form');
                exportForm.method = 'POST';
                exportForm.action = estimatePdfUrl;
                exportForm.target = downloadFrameName;
                exportForm.style.display = 'none';

                const addField = function (name, value) {
                    const field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = name;
                    field.value = value == null ? '' : String(value);
                    exportForm.appendChild(field);
                };
                addField('_token', estimateCsrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '');
                addField('quantity', getOrderQuantity());
                addOptionQuantities(addField);
                const selectedIds = selectedOptionIds();
                selectedIds.forEach(function (id) {
                    addField('selected_option_ids[]', id);
                });
                addPriceTotals(addField);

                orderForm.querySelectorAll('[data-estimate-customer]').forEach(function (input) {
                    addField(input.name, input.value.trim());
                });

                const pdfPriceRows = [
                    { label: '商品代金', amount: priceBreakdown.productTotal, kind: 'product', price_type: priceBreakdown.isFixedTotal ? 'per_order' : 'per_piece' },
                    { label: pricesExcludeTax ? '送料(税抜)' : '送料(税込)', amount: priceTotals.shipping, kind: 'shipping' },
                ];
                orderForm.querySelectorAll('[data-configured-pdf-summary]').forEach(function (cell, index) {
                    const label = cell.closest('tr')?.querySelector('td:first-child')?.textContent.trim() || '';
                    addField('summary[' + index + '][key]', cell.dataset.configuredPdfSummary || '');
                    addField('summary[' + index + '][label]', label);
                    addField('summary[' + index + '][value]', cell.textContent.trim());
                });
                const priceFields = pdfPriceFields.map(function (field) {
                    const [type, id] = field.key.split('-');
                    return {
                        groupId: type === 'group' ? Number(id) : null,
                        optionId: type === 'option' ? Number(id) : null,
                        label: field.label,
                        priceOptionId: field.price_option_id ?? null,
                    };
                });

                priceFields.forEach(function ({ groupId, optionId, label, priceOptionId }) {
                    const option = optionId ? orderForm.querySelector('input[data-option-id="' + optionId + '"]') : null;
                    const group = groupId
                        ? orderForm.querySelector('[data-configured-group="' + groupId + '"]')
                        : option?.closest('[data-configured-group]');
                    if (!group) return;

                    const selectedInputs = Array.from(group.querySelectorAll('input:checked:not(:disabled)[data-option-id]'))
                        .filter(input => !optionId || Number(input.dataset.optionId) === optionId);
                    const priceOptionIds = priceOptionId === null
                        ? selectedInputs.map(input => Number(input.dataset.optionId))
                        : [Number(priceOptionId)];
                    if (!selectedInputs.length && !priceOptionIds.some(id => priceBreakdown.chargesByPriceType.has(id))) return;

                    const useSelectedOptionName = group.dataset.configuredDisplayType === 'paper_preview'
                        || group.hasAttribute('data-configured-part-group');
                    const selectedNames = selectedInputs.map(input => input.dataset.optionName?.trim()).filter(Boolean).join('、');
                    const defaultPriceLabel = optionId || useSelectedOptionName ? selectedNames : group.dataset.configuredGroupName;
                    const priceLabel = label || defaultPriceLabel || group.dataset.configuredGroupName;
                    if (!priceLabel) return;

                    const lines = new Map();
                    priceOptionIds.forEach(function (id) {
                        priceBreakdown.chargesByPriceType.get(id)?.forEach(function (charge, priceType) {
                            const line = lines.get(priceType) ?? { amount: 0, unitPrice: 0 };
                            line.amount += charge.amount;
                            line.unitPrice += charge.unitPrice;
                            lines.set(priceType, line);
                        });
                    });
                    if (!lines.size) lines.set('per_piece', { amount: 0, unitPrice: 0 });

                    lines.forEach(function (line, priceType) {
                        pdfPriceRows.push({
                            label: priceLabel, amount: line.amount, kind: 'charge', selected: '1',
                            key: optionId ? 'option-' + optionId : 'group-' + group.dataset.configuredGroup,
                            price_type: priceType, unit_price: line.unitPrice.toFixed(2),
                        });
                    });
                });

                pdfPriceRows.forEach(function (row, index) {
                    Object.entries(row).forEach(function ([key, value]) {
                        addField('price_rows[' + index + '][' + key + ']', value);
                    });
                });

                document.body.appendChild(exportForm);
                exportForm.submit();
                exportForm.remove();
                window.setTimeout(function () {
                    downloadFrame.remove();
                }, 30000);
            });
            const closeHelpModal = function (modal) {
                modal?.classList.remove('is-open');
                document.body.classList.remove('configured-help-modal-open');
            };
            orderForm.querySelectorAll('.configured-option-description a[href="#option-group-help"]').forEach(function (link) {
                const group = link.closest('.configured-option-group');
                const modal = group?.querySelector('[data-configured-help-modal]');
                if (!modal) {
                    link.replaceWith(...link.childNodes);
                    return;
                }
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'configured-help-button';
                while (link.firstChild) button.appendChild(link.firstChild);
                button.dataset.configuredHelpOpen = modal.id;
                button.setAttribute('aria-haspopup', 'dialog');
                button.setAttribute('aria-controls', modal.id);
                link.replaceWith(button);
            });
            orderForm.querySelectorAll('[data-configured-help-open]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const modal = document.getElementById(button.dataset.configuredHelpOpen);
                    if (!modal) return;
                    modal.classList.add('is-open');
                    document.body.classList.add('configured-help-modal-open');
                    modal.querySelector('[data-configured-help-close]')?.focus();
                });
            });
            orderForm.querySelectorAll('[data-configured-help-modal]').forEach(function (modal) {
                modal.addEventListener('click', function (event) {
                    if (event.target === modal || event.target.closest('[data-configured-help-close]')) closeHelpModal(modal);
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                orderForm.querySelectorAll('[data-configured-help-modal].is-open').forEach(closeHelpModal);
                if (noticeModal?.classList.contains('is-open')) closeNoticeModal();
            });
            orderForm.querySelectorAll('input').forEach(function (input) {
                input.addEventListener('change', function () {
                    applyDependencies();
                    applyQuantityRules();
                    updateDisabledOptionMessages();
                    updateSummary();
                    updatePricing();
                    updateStepActions();
                    updateRequiredMessages();
                });
                if (input.type === 'number') input.addEventListener('input', function () {
                    if (input === quantityInput) applyQuantityRules();
                    updateDisabledOptionMessages();
                    updateSummary();
                    updatePricing();
                    updateStepActions();
                    updateRequiredMessages();
                });
            });
            applyDependencies();
            applyQuantityRules();
            updateDisabledOptionMessages();
            updateSummary();
            updatePricing();
            if (discountSchedule) {
                const updateAtDiscountBoundary = function () {
                    const nextBoundary = [discountSchedule.starts_at, discountSchedule.ends_at]
                        .find(time => time !== null && time * 1000 > Date.now());
                    if (nextBoundary === undefined) return;
                    const delay = Math.min(Math.max(1, nextBoundary * 1000 - Date.now()), 2147483647);
                    setTimeout(function () {
                        updatePricing();
                        updateAtDiscountBoundary();
                    }, delay);
                };
                updateAtDiscountBoundary();
            }
            showStep(0, false);
        });
    </script>
@endpush
