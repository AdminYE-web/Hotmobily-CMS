@extends('admin.layouts.app')

@php
    $isProductDataContent = ($contentEditorMode ?? 'product') === 'product_data';
    $isCustomPageContent = ($contentEditorMode ?? 'product') === 'custom_page';
    $isGuideContent = ($contentEditorMode ?? 'product') === 'guide';
    $isCmsContent = $isProductDataContent || $isCustomPageContent || $isGuideContent;
    $customTablePriceRules = $isCmsContent ? [] : \App\Support\CustomTablePrices::editorRules($product->id);
    $hasVisualEditor = true;
    $visualEditorPreviewRoute = match ($contentEditorMode ?? 'product') {
        'guide' => 'admin.guides.content.preview',
        'custom_page' => 'admin.custom-pages.content.preview',
        'product_data' => 'admin.product-data.content.preview',
        default => 'admin.products.content.preview',
    };
    $contentApiBase = $contentApiBase ?? '/api/v1/admin/products';
    $contentIndexUrl = $contentIndexUrl ?? route('admin.products.index');
    $contentEntityTitle = $isGuideContent
        ? 'Guide'
        : ($isCustomPageContent
        ? 'Custom Page'
        : ($isProductDataContent ? 'Product Data' : 'Product'));
@endphp

@section('title', $contentEntityTitle.' Content')

@section('content')

<div class="container-fluid content-editor-page">

    <div class="content-editor-header mb-4">

        <div class="content-editor-heading">

            <a href="{{ $contentIndexUrl }}">
                ← {{ $isGuideContent ? 'Guides' : ($isCustomPageContent ? 'Custom Pages' : ($isProductDataContent ? 'Product Data' : 'Products')) }}
            </a>

            <h1 class="h3 mt-2 mb-1">
                {{ $product->name }}
            </h1>

            <small class="text-muted">
                {{ $isGuideContent ? 'Guide Content Editor' : ($isCustomPageContent ? 'Custom Page Content Editor' : ($isProductDataContent ? 'Product Data Content Editor' : 'Product Content Editor')) }}
            </small>

        </div>


        <div class="content-editor-actions">

            @unless ($isCmsContent)
                <div class="content-editor-status">
                    <span id="content-current-versions" class="text-muted small" aria-live="polite"></span>
                </div>
            @endunless

            <div class="content-editor-buttons">
            @unless ($isCmsContent)
                <button type="button" class="btn btn-outline-secondary mr-2" id="content-revisions"
                    data-list-url="{{ url('/api/v1/admin/products/'.$product->id.'/revisions') }}"
                    data-preview-url="{{ route('admin.products.revisions.preview', [$product, '__REVISION__']) }}">
                    Revisions
                </button>
            @endunless

            @if ($hasVisualEditor)
                <button type="button" id="ve-toggle" class="btn btn-primary mr-2" aria-pressed="false">
                    Visual Editor <span id="ve-mode-label">OFF</span>
                </button>
            @endif

            </div>

        </div>

    </div>

    <div class="content-editor-save-actions" role="group" aria-label="Content publishing">
        <span id="save-status" class="text-muted" role="status"></span>
        <button type="button" class="btn btn-secondary" id="save-draft">Save Draft</button>
        <button type="button" class="btn btn-success" id="publish-product">Publish</button>
    </div>


    <div
        id="layout-info"
        class="alert alert-info d-none"
    ></div>


    <div
        id="loading"
        class="text-center py-5"
    >
        Loading...
    </div>


    <div
        id="content-editor"
        class="d-none"
    >

        @if ($hasVisualEditor)
            @include('admin.products.partials.visual-editor')
        @endif

        <div class="card shadow-sm">

            <div class="card-header">

                <strong>
                    {{ $isGuideContent ? 'Guide Content' : ($isCustomPageContent ? 'Custom Page Content' : ($isProductDataContent ? 'Product Data Page Content' : 'Product Page Content')) }}
                </strong>

            </div>


            <div class="card-body editor-canvas">

                <div id="layout-canvas"></div>

            </div>

        </div>

    </div>

</div>

@unless ($isCmsContent)
    @include('admin.products.partials.revisions')
@endunless

@endsection


@push('styles')
<link rel="stylesheet" href="{{ asset('css/shipping-summary.css') }}?v={{ filemtime(public_path('css/shipping-summary.css')) }}">
<link rel="stylesheet" href="{{ asset('css/price-matrix.css') }}?v={{ filemtime(public_path('css/price-matrix.css')) }}">
<link rel="stylesheet" href="{{ asset('css/attachment-gallery.css') }}?v={{ filemtime(public_path('css/attachment-gallery.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom-table.css') }}?v={{ filemtime(public_path('css/custom-table.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-detail-pair.css') }}?v={{ filemtime(public_path('css/image-detail-pair.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-swatches.css') }}?v={{ filemtime(public_path('css/image-swatches.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom-table-business-days.css') }}?v={{ filemtime(public_path('css/custom-table-business-days.css')) }}">
<script src="{{ asset('js/shipping-date-calculator.js') }}?v={{ filemtime(public_path('js/shipping-date-calculator.js')) }}"></script>
<script defer src="{{ asset('js/custom-table-business-days.js') }}?v={{ filemtime(public_path('js/custom-table-business-days.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/heading-editor.css') }}?v={{ filemtime(public_path('css/heading-editor.css')) }}">
<link rel="stylesheet" href="{{ asset('css/button-group.css') }}?v={{ filemtime(public_path('css/button-group.css')) }}">
<link rel="stylesheet" href="{{ asset('css/youtube-tags.css') }}?v={{ filemtime(public_path('css/youtube-tags.css')) }}">
<link rel="stylesheet" href="{{ asset('css/product-anatomy.css') }}?v={{ filemtime(public_path('css/product-anatomy.css')) }}">
<link rel="stylesheet" href="{{ asset('css/gallery-showcase.css') }}?v={{ filemtime(public_path('css/gallery-showcase.css')) }}">
<link rel="stylesheet" href="{{ asset('css/usage-examples.css') }}">
<link rel="stylesheet" href="{{ asset('css/product-catalog.css') }}">
<link rel="stylesheet" href="{{ asset('css/custom-faq.css') }}">
<link rel="stylesheet" href="{{ asset('css/x-posts.css') }}?v={{ filemtime(public_path('css/x-posts.css')) }}">

@if ($hasVisualEditor)
    <link rel="stylesheet" href="{{ asset('admin/css/product-content-visual-editor.css') }}">
@endif

<style>

.content-editor-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    gap: 16px 24px;
    padding-top: 8px;
}
.content-editor-page {
    padding-bottom: 112px;
}
.content-editor-save-actions {
    position: fixed;
    right: max(16px, env(safe-area-inset-right));
    bottom: max(16px, env(safe-area-inset-bottom));
    z-index: 1030;
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
    max-width: calc(100% - 32px);
    padding: 8px 10px;
    background: #fff;
    border: 1px solid #d9e0e7;
    border-radius: 8px;
    box-shadow: 0 4px 18px rgba(0, 0, 0, .15);
}
.content-editor-save-actions #save-status {
    overflow-wrap: anywhere;
}
.content-editor-save-actions #save-status:empty {
    display: none;
}
.content-editor-save-actions .btn {
    white-space: nowrap;
}
.content-editor-heading {
    flex: 1 1 520px;
    min-width: 0;
}
.content-editor-heading h1 {
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.content-editor-actions {
    flex: 0 0 auto;
    max-width: 100%;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 8px;
}
.content-editor-status {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-items: center;
    gap: 6px 12px;
    min-height: 16px;
    font-size: 12px;
}
.content-editor-status > span {
    margin-right: 0 !important;
}
.content-editor-status > span:empty {
    display: none;
}
.content-editor-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.content-editor-buttons > .btn {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 38px;
    margin-right: 0 !important;
    white-space: nowrap;
}
@media (max-width: 991px) {
    .content-editor-heading { flex-basis: 100%; }
    .content-editor-actions { width: 100%; }
}
@media (max-width: 575px) {
    .content-editor-heading h1 { font-size: 22px; }
    .content-editor-actions { align-items: stretch; }
    .content-editor-status { justify-content: flex-start; }
    .content-editor-buttons { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .content-editor-buttons > .btn:last-child:nth-child(odd) { grid-column: 1 / -1; }
}

/* ============================================================
   Main
============================================================ */

.editor-canvas {
    background: #eef0f3;
}


.product-data-heading-background-color-input {
    width: 84px;
    height: 38px;
    padding: 3px;
}


.product-data-button-color-input {
    width: 84px;
    height: 38px;
    padding: 3px;
}


/* ============================================================
   Layout
============================================================ */

.editor-row {
    display: flex;
    flex-wrap: wrap;

    margin: 0 -8px 20px;
}


.editor-row-order-position {
    flex: 0 0 calc(100% - 16px);

    margin: 0 8px 10px;
    padding: 8px 12px;

    color: #842029;

    background: #fff3cd;

    border: 1px solid #ffda6a;
    border-radius: 4px;

    font-size: 12px;
    font-weight: 700;
}


.editor-column {
    flex: 0 0 var(--column-width);
    max-width: var(--column-width);

    padding: 0 8px;
}


.editor-column-inner {
    min-height: 80px;

    padding: 12px;

    background: #fff;

    border: 1px solid #ddd;
    border-radius: 5px;
}


/* ============================================================
   Content Block
============================================================ */

.content-block {
    margin-bottom: 15px;

    padding: 15px;

    background: #fff;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.content-block:last-child {
    margin-bottom: 0;
}


.content-block-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;

    margin-bottom: 15px;
    padding-bottom: 8px;

    border-bottom: 1px solid #eee;
}


.content-block-name {
    font-weight: 700;
}


.content-block-id {
    font-size: 10px;
}


.content-block-toggle {
    display: inline-flex;
    align-items: center;

    gap: 8px;

    min-width: 0;

    padding: 0;

    background: transparent;
    color: inherit;

    border: 0;

    text-align: left;

    cursor: pointer;
}


.content-block-toggle:focus {
    outline: 2px solid rgba(0, 123, 255, .35);
    outline-offset: 3px;
}


.content-block-toggle-icon {
    display: inline-block;

    width: 9px;
    height: 9px;

    flex: 0 0 auto;

    border-right: 2px solid #59636e;
    border-bottom: 2px solid #59636e;

    transform: rotate(45deg);

    transition: transform .2s ease;
}


.content-block.is-collapsed > .content-block-header {
    margin-bottom: 0;
    padding-bottom: 0;

    border-bottom-color: transparent;
}


.content-block.is-collapsed
> .content-block-header
.content-block-toggle-icon {
    transform: rotate(-45deg);
}


.content-block.is-collapsed > .content-block-body {
    display: none;
}


/* ============================================================
   Rich Text Editor
============================================================ */

.rich-text-editor {
    border: 1px solid #ced4da;
    border-radius: 4px;

    overflow: hidden;
}


.rich-text-toolbar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;

    gap: 5px;

    padding: 7px;

    background: #f5f6f8;

    border-bottom: 1px solid #ced4da;
}


.rich-text-display-size-control {
    padding: 8px;

    background: #f5f6f8;

    border-bottom: 1px solid #ced4da;
}


.rich-text-display-size-control label {
    display: block;

    margin-bottom: 4px;
}


.rich-text-display-size-control select {
    max-width: 240px;
}


.rich-text-toolbar .btn {
    min-width: 32px;

    padding: 3px 8px;
}


.rich-text-toolbar select {
    width: 135px;
    height: 31px;

    padding: 2px 6px;
}


.rich-text-toolbar input[type="color"] {
    width: 38px;
    height: 31px;

    padding: 2px;
}


.product-header-background-color-input,
.product-header-text-color-input,
.product-highlight-title-color-input,
.info-card-title-color-input {
    display: inline-block;

    width: 64px !important;
    height: 38px;

    padding: 2px;

    cursor: pointer;
}


.rich-text-surface {
    min-height: 170px;
    max-height: 420px;

    overflow-y: auto;

    padding: 12px;

    background: #fff;

    line-height: 1.7;

    outline: 0;
}


.rich-text-surface:focus {
    box-shadow: inset 0 0 0 2px rgba(0, 123, 255, .15);
}

.rich-text-surface.flex-cell-rich-text-surface {
    min-height: 64px;
}

.rich-text-surface img {
    max-width: 100%;
    height: auto;
}

.rich-text-surface table.rich-text-image-row {
    width: 100%;
    margin: 8px 0;
    table-layout: fixed;
    border-collapse: collapse;
}

.rich-text-surface table.rich-text-image-row th,
.rich-text-surface table.rich-text-image-row td {
    padding: 5px;
    border: 1px dashed #cbd3df;
    text-align: center;
    vertical-align: top;
}

.rich-text-surface table.rich-text-image-row th {
    border-bottom: 0;
}

.rich-text-surface table.rich-text-image-row td {
    border-top: 0;
}

.rich-text-surface table.rich-text-image-row td img {
    display: block;
    width: 100%;
    max-width: 100%;
    height: auto;
    margin: 0 auto;
}

.rich-text-surface.is-image-drop-target {
    outline: 2px dashed #007bff;
    outline-offset: -2px;
    background-color: #eef6ff;
}


.rich-text-surface-small {
    font-size: 12px;
    line-height: 1.4;
}


.rich-text-surface .rich-text-file-link {
    color: #06c !important;
    cursor: pointer;
    text-decoration: underline !important;
}


/* ============================================================
   System
============================================================ */

.system-component {
    padding: 18px;

    border: 1px dashed #adb5bd;

    background: #f8f9fa;

    color: #6c757d;
}


/* ============================================================
   Accordion
============================================================ */

.accordion-editor {
    padding: 15px;

    background: #f8f9fa;

    border: 1px solid #d5d9dd;
    border-radius: 5px;
}


.accordion-children {
    padding: 10px;

    background: #eef0f3;

    border-radius: 5px;
}


/* ============================================================
   Gallery
============================================================ */

.gallery-list {
    display: flex;
    flex-direction: column;

    gap: 10px;
}


.gallery-image-row {
    display: flex;
    align-items: center;

    gap: 12px;

    padding: 10px;

    background: #f8f9fa;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.gallery-image-preview {
    width: 90px;
    height: 90px;

    flex-shrink: 0;

    overflow: hidden;

    background: #eee;

    border: 1px solid #ddd;
    border-radius: 4px;
}

.gallery-drag-handle {
    flex: 0 0 auto;
    cursor: grab;
    touch-action: none;
    user-select: none;
}

.gallery-image-row.is-dragging {
    opacity: .55;
    outline: 2px dashed #007bff;
}

.gallery-image-row.is-dragging .gallery-drag-handle {
    cursor: grabbing;
}


.gallery-image-preview img {
    width: 100%;
    height: 100%;

    display: block;

    object-fit: cover;
}


.gallery-image-info {
    flex: 1;

    min-width: 0;
}


.gallery-image-name {
    font-weight: 600;

    word-break: break-all;
}


.gallery-image-url {
    color: #888;

    font-size: 11px;

    word-break: break-all;
}


.gallery-empty {
    margin-top: 10px;

    padding: 30px;

    text-align: center;

    color: #999;

    background: #fafafa;

    border: 2px dashed #ddd;
    border-radius: 5px;
}


.gallery-upload-status {
    font-size: 12px;
}


/* ============================================================
   Multi Photo
============================================================ */

.multi-photo-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}


.multi-photo-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px;
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 5px;
}


.multi-photo-preview {
    width: 105px;
    height: 105px;
    flex: 0 0 105px;
    overflow: hidden;
    background: #eee;
    border: 1px solid #ddd;
    border-radius: 4px;
}


.multi-photo-preview img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: contain;
}


.multi-photo-fields {
    flex: 1;
    min-width: 0;
}


.multi-photo-empty {
    margin-top: 10px;
    padding: 24px;
    color: #999;
    text-align: center;
    background: #fafafa;
    border: 2px dashed #ddd;
    border-radius: 5px;
}


.multi-photo-upload-status {
    min-height: 18px;
    color: #6c757d;
    font-size: 12px;
}


/* ============================================================
   Info Card Image
============================================================ */

.info-card-image-preview-wrapper {
    display: flex;
    align-items: center;

    gap: 12px;

    padding: 10px;

    background: #f8f9fa;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.info-card-image-preview {
    width: 120px;
    height: 90px;

    flex-shrink: 0;

    overflow: hidden;

    background: #eee;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.info-card-image-preview img {
    width: 100%;
    height: 100%;

    object-fit: cover;
}


.info-card-image-detail {
    flex: 1;

    min-width: 0;
}


.info-card-image-name {
    font-weight: 600;

    word-break: break-all;
}


.info-card-image-url {
    color: #888;

    font-size: 11px;

    word-break: break-all;
}


.info-card-image-empty {
    padding: 30px;

    text-align: center;

    color: #999;

    background: #fafafa;

    border: 2px dashed #ddd;
    border-radius: 5px;
}


.info-card-image-status {
    font-size: 12px;
}


/* ============================================================
   Template Button
============================================================ */

.template-file-card {
    display: flex;
    align-items: center;

    gap: 12px;

    padding: 12px;

    background: #f8f9fa;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.template-file-icon {
    flex-shrink: 0;

    font-size: 28px;
}


.template-file-detail {
    flex: 1;

    min-width: 0;
}


.template-file-name {
    font-weight: 600;

    word-break: break-all;
}


.template-file-url {
    color: #888;

    font-size: 11px;

    word-break: break-all;
}


.template-file-empty {
    padding: 24px;

    text-align: center;

    color: #999;

    background: #fafafa;

    border: 2px dashed #ddd;
    border-radius: 5px;
}


.template-file-status {
    font-size: 12px;
}


/* ============================================================
   Text Link
============================================================ */

.text-link-editor {
    padding: 15px;

    background: #f8f9fa;

    border: 1px solid #d8dde2;
    border-radius: 6px;
}


.text-link-preview {
    margin-top: 15px;

    padding: 15px;

    background: #fff;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.text-link-preview a {
    color: #007bff;

    text-decoration: underline;

    cursor: pointer;
}

.text-link-preview a:hover {
    color: #0056b3;
    text-decoration: underline;
}


/* ============================================================
   Link URL Input with Block Picker & Jump
============================================================ */

.link-url-group {
    position: relative;
}


.link-url-group .form-text {
    margin-top: 4px;

    font-size: 11px;
    color: #6c757d;
}


.link-url-block-picker {
    display: flex;
    align-items: center;
    gap: 6px;

    margin-top: 6px;
}


.link-url-block-picker select {
    flex: 1;

    font-size: 12px;

    padding: 4px 8px;

    border: 1px solid #ced4da;
    border-radius: 4px;

    background: #fff;

    color: #495057;

    min-width: 0;
}


.link-url-block-picker .btn-sm {
    font-size: 11px;
    padding: 4px 10px;
    white-space: nowrap;
}

.link-block-dropdown {
    position: relative;
    flex: 1;
    min-width: 0;
}
.link-block-dropdown summary {
    padding: 4px 8px;
    border: 1px solid #ced4da;
    border-radius: 4px;
    background: #fff;
    font-size: 12px;
    cursor: pointer;
    overflow-wrap: anywhere;
}
.link-block-dropdown-menu {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1050;
    padding: 8px;
    background: #fff;
    border: 1px solid #ced4da;
    border-radius: 4px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .15);
}
.link-block-dropdown-menu select {
    display: block;
    width: 100%;
    margin-top: 6px;
}


@keyframes blockHighlightPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7);
        outline: 2px solid #007bff;
    }
    50% {
        box-shadow: 0 0 0 10px rgba(0, 123, 255, 0.25);
        outline: 2px solid #007bff;
        background-color: #f0f7ff;
    }
    100% {
        box-shadow: 0 0 0 0 rgba(0, 123, 255, 0);
        outline: 2px solid transparent;
        background-color: transparent;
    }
}


.content-block-highlighted {
    animation: blockHighlightPulse 1.2s ease-in-out 2 !important;
    border-color: #007bff !important;
}


/* ============================================================
   Flexible Table V2
============================================================ */

.flex-table-editor {
    padding: 15px;

    background: #f8f9fa;

    border: 1px solid #d8dde2;
    border-radius: 6px;
}


.flex-table-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;

    margin-bottom: 15px;
}


.flex-table-topbar-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;

    gap: 6px;
}

.custom-table-preset-panel {
    background: #f8fafc;
}

.custom-table-preset-panel .custom-table-preset-name,
.custom-table-preset-picker {
    flex: 1 1 280px;
    min-width: 180px;
}

.custom-table-preset-picker > summary {
    cursor: pointer;
    display: list-item;
    height: auto;
    overflow-wrap: anywhere;
}

.custom-table-preset-picker[open] {
    flex-basis: 100%;
}

.custom-table-preset-menu {
    display: grid;
    grid-template-columns: minmax(125px, 1fr) minmax(0, 3fr);
    gap: .75rem;
    padding: .75rem;
    background: #fff;
}

.custom-table-preset-list,
.custom-table-preset-example {
    min-width: 0;
    max-height: 320px;
    overflow: auto;
}

.custom-table-preset-option {
    width: 100%;
    text-align: left;
    overflow-wrap: anywhere;
}

.custom-table-preset-option:hover,
.custom-table-preset-option:focus-visible,
.custom-table-preset-option[aria-pressed="true"] {
    background: #e8f2ff;
}

@media (max-width: 575px) {
    .custom-table-preset-menu {
        grid-template-columns: minmax(0, 1fr);
    }
    .custom-table-preset-list {
        max-height: 150px;
    }
}

.custom-table-preset-panel [data-custom-table-preset-action] {
    white-space: nowrap;
}

.flex-table-context-menu {
    position: fixed;
    z-index: 1060;
    min-width: min(180px, calc(100vw - 16px));
    max-height: calc(100vh - 16px);
    overflow-y: auto;
    padding: 4px;
    background: #fff;
    border: 1px solid #d6dee8;
    border-radius: 6px;
    box-shadow: 0 4px 16px #17283e26;
}

.flex-table-context-menu button {
    display: block;
    width: 100%;
    padding: 5px 10px;
    text-align: left;
    white-space: nowrap;
}

.flex-table-context-menu button:not(:disabled):hover,
.flex-table-context-menu button:focus-visible {
    background: #edf4ff;
}


.flex-table-row-count-control {
    display: inline-flex;
    align-items: center;

    gap: 5px;
}


.flex-table-row-count-control label {
    margin: 0;

    color: #555;

    font-size: 11px;
}


.flex-table-row-count-input {
    width: 68px;
    height: 31px;

    padding: 3px 7px;

    font-size: 12px;
}


.flex-table-row-editor {
    margin-bottom: 15px;

    padding: 12px;

    background: #fff;

    border: 1px solid #ccd2d8;
    border-radius: 6px;
}


.flex-table-row-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;

    margin-bottom: 12px;
    padding-bottom: 8px;

    border-bottom: 1px solid #eee;
}


.flex-table-row-actions {
    display: flex;
    flex-wrap: wrap;

    gap: 4px;
}


.flex-table-row-actions .btn {
    padding: 2px 7px;

    font-size: 11px;
}


.flex-table-cell-count-control {
    display: inline-flex;
    align-items: center;

    gap: 5px;

    margin-right: 3px;
}


.flex-table-cell-count-control label {
    margin: 0;

    color: #555;

    font-size: 11px;
}


.flex-table-cell-count-input {
    width: 62px;
    height: 27px;

    padding: 2px 6px;

    font-size: 12px;
}


.flex-table-cell-editor {
    margin-bottom: 10px;

    padding: 12px;

    background: #f8f9fa;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.flex-table-cell-editor:last-child {
    margin-bottom: 0;
}


.flex-table-cell-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 10px;

    margin-bottom: 10px;
}


.flex-table-cell-actions {
    display: flex;
    flex-wrap: wrap;

    gap: 4px;
}


.flex-table-cell-actions .btn {
    padding: 2px 7px;

    font-size: 11px;
}


.flex-table-width-ok {
    margin-left: 8px;

    color: #198754;

    font-size: 11px;
    font-weight: 600;
}


.flex-table-width-error {
    margin-left: 8px;

    color: #dc3545;

    font-size: 11px;
    font-weight: 600;
}


.flex-table-row-detail {
    margin-top: 3px;

    color: #777;

    font-size: 10px;
}


.flex-table-row-height {
    display: flex;
    align-items: center;

    gap: 6px;

    margin-top: 7px;
}


.flex-table-row-height label {
    margin: 0;

    color: #555;

    font-size: 11px;
}


.flex-table-row-height input {
    width: 90px;
    height: 30px;

    padding: 3px 7px;
}


.flex-table-row-background {
    display: flex;
    align-items: center;
    flex-wrap: wrap;

    gap: 7px;

    margin-top: 7px;
}


.flex-table-row-background label {
    margin: 0;

    color: #555;

    font-size: 11px;
}


.flex-table-row-background input[type="color"] {
    width: 50px;
    height: 30px;

    padding: 2px;
}


.flex-table-empty-row {
    padding: 15px;

    text-align: center;

    color: #888;

    border: 1px dashed #ccc;
    border-radius: 5px;
}


.flex-table-color-control {
    display: flex;
    align-items: center;

    gap: 7px;
}


.flex-table-color-control input[type="color"] {
    width: 50px;
    height: 38px;

    padding: 2px;
}


.flex-table-help {
    margin-top: 10px;

    font-size: 11px;

    color: #777;
}


/* ============================================================
   Flexible Table Preview
============================================================ */

.flex-table-preview {
    margin-top: 20px;
    scroll-margin-top: 16px;

    padding: 15px;

    overflow-x: auto;

    background: #fff;

    border: 1px solid #ddd;
    border-radius: 6px;
}

.flex-table-advanced.is-cell-focused .flex-table-row-editor:not(.is-edit-target),
.flex-table-advanced.is-cell-focused .flex-table-cell-editor:not(.is-edit-target) {
    display: none;
}

.flex-table-preview-structure {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 8px 16px;
    margin-bottom: 12px;
}

.flex-table-preview-structure label {
    margin: 0;
}

.flex-table-preview-select-cell {
    display: none;
    position: absolute;
    inset: 0;
    z-index: 3;
    width: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}

.flex-table-preview.is-selecting .flex-table-preview-select-cell {
    display: block;
    touch-action: none;
}

.flex-table-preview.is-selecting .flex-table-preview-input,
.flex-table-preview.is-selecting .flex-table-preview-actions,
.flex-table-preview.is-selecting .flex-table-preview-resize,
.flex-table-preview.is-selecting .flex-table-preview-resize-width {
    visibility: hidden;
}

.flex-table-preview-select-cell[aria-pressed="true"] {
    background: rgb(13 110 253 / 16%);
    box-shadow: inset 0 0 0 2px #0d6efd;
}


.flex-table-preview-cell {
    position: relative;
    cursor: text;
}

.flex-table-preview-cell:hover,
.flex-table-preview-cell:focus-within {
    outline: 2px solid #0d6efd;
    outline-offset: -2px;
}

.flex-table-preview-width-label,
.flex-table-preview-height-label {
    position: absolute;
    left: 3px;
    z-index: 2;
    padding: 1px 5px;
    border-radius: 3px;
    background: #173b65;
    color: #fff;
    font: 600 11px/1.4 system-ui, sans-serif;
    white-space: nowrap;
    pointer-events: none;
    opacity: 0;
}

.flex-table-preview-width-label {
    top: 3px;
}

.flex-table-preview-height-label {
    bottom: calc(100% + 2px);
}

.flex-table-preview.is-resizing .flex-table-preview-resize:focus > .flex-table-preview-height-label {
    opacity: 1;
}

.flex-table-preview-cell:hover > .flex-table-preview-width-label,
.flex-table-preview-cell:has(:focus-visible) > .flex-table-preview-width-label,
.flex-table-preview.is-resizing-width .flex-table-preview-cell:focus-within > .flex-table-preview-width-label {
    opacity: 1;
}

.flex-table-preview-actions {
    position: absolute;
    top: 2px;
    right: 2px;
    z-index: 1;
    display: flex;
    gap: 3px;
}

.flex-table-preview-action {
    display: inline-grid;
    place-items: center;
    width: 24px;
    height: 24px;
    padding: 0;
    border: 1px solid #b8c5d5;
    border-radius: 4px;
    background: #fff;
    color: #24466a;
    cursor: pointer;
}

.flex-table-preview-actions,
.flex-table-preview-resize,
.flex-table-preview-resize-width {
    opacity: 0;
}

.flex-table-preview-cell:hover > .flex-table-preview-actions,
.flex-table-preview-cell:focus-within > .flex-table-preview-actions,
.flex-table-preview-cell:hover > .flex-table-preview-resize,
.flex-table-preview-cell:focus-within > .flex-table-preview-resize,
.flex-table-preview-cell:hover > .flex-table-preview-resize-width,
.flex-table-preview-cell:focus-within > .flex-table-preview-resize-width {
    opacity: 1;
}

@media (hover: none) {
    .flex-table-preview-actions,
    .flex-table-preview-resize,
    .flex-table-preview-resize-width {
        opacity: 1;
    }
}

.flex-table-preview-action:hover,
.flex-table-preview-action:focus-visible {
    background: #eaf3ff;
    color: #0d6efd;
}

.flex-table-preview-days-dialog,
.flex-table-preview-image-dialog,
.flex-table-preview-style-dialog,
.flex-table-preview-layout-dialog {
    padding: 20px;
    border: 1px solid #b8c5d5;
    border-radius: 6px;
    color: inherit;
}

.flex-table-preview-days-dialog,
.flex-table-preview-height-dialog,
.flex-table-preview-style-dialog {
    width: min(320px, calc(100% - 32px));
}

.flex-table-preview-layout-dialog {
    width: min(560px, calc(100% - 32px));
    max-height: calc(100% - 32px);
    overflow-y: auto;
}

.flex-table-preview-image-dialog {
    width: min(480px, calc(100% - 32px));
}

.flex-table-preview-image-dialog img {
    max-width: 100%;
    max-height: 180px;
    object-fit: contain;
}

.flex-table-preview-days-dialog::backdrop,
.flex-table-preview-image-dialog::backdrop,
.flex-table-preview-style-dialog::backdrop,
.flex-table-preview-layout-dialog::backdrop {
    background: rgb(0 0 0 / 35%);
}

.flex-table-layout-cell {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 8px;
    padding: 6px 0;
}

.flex-table-layout-cell strong {
    grid-column: 1 / -1;
    overflow-wrap: anywhere;
}

.flex-table-preview-text {
    position: relative;
}

.flex-table-preview-text:focus-within .flex-table-preview-text-mirror {
    visibility: hidden;
    min-height: 1.5em;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.flex-table-preview-text:focus-within .flex-table-preview-text-mirror::after {
    content: '\200b';
}

.flex-table-preview-input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    min-height: 0;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: inherit;
    resize: none;
    opacity: 0;
}

.flex-table-preview-input:focus {
    opacity: 1;
    outline: none;
}

.flex-table-preview-rich-content {
    min-height: 1.5em;
    cursor: text;
}

.flex-table-preview-rich-content:focus {
    outline: 1px solid #0d6efd;
    outline-offset: 2px;
}

.flex-table-preview-resize {
    position: absolute;
    inset: auto 0 0;
    z-index: 2;
    display: grid;
    place-items: end center;
    width: 100%;
    height: 10px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: ns-resize;
    touch-action: none;
}

.flex-table-preview-resize::after {
    content: '';
    width: min(32px, 100%);
    height: 3px;
    border-radius: 2px;
    background: #0d6efd;
}

.flex-table-preview.is-resizing {
    user-select: none;
    cursor: ns-resize;
}

.flex-table-preview-resize-width {
    position: absolute;
    inset: 0 0 10px auto;
    z-index: 2;
    display: grid;
    place-items: center end;
    width: 10px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: ew-resize;
    touch-action: none;
}

.flex-table-preview-resize-width::after {
    content: '';
    width: 3px;
    height: min(32px, 100%);
    border-radius: 2px;
    background: #0d6efd;
}

.flex-table-preview.is-resizing-width {
    user-select: none;
    cursor: ew-resize;
}

.flex-table-preview-error {
    margin-bottom: 10px;
}


/* ============================================================
   Shipping Days
============================================================ */

.shipping-days-group .input-group {
    max-width: 360px;
}


.shipping-date-preview .alert {
    border-left: 4px solid #17a2b8;
}


.shipping-preview-date {
    font-size: 16px;
}


.shipping-preview-detail {
    margin-top: 6px;

    font-size: 12px;
}


.shipping-preview-skipped {
    margin-top: 8px;
    padding-top: 8px;

    border-top: 1px solid rgba(0, 0, 0, .08);

    font-size: 11px;
}


.shipping-preview-skipped-item {
    display: inline-block;

    margin: 2px 4px 2px 0;
    padding: 2px 6px;

    border-radius: 10px;

    background: rgba(0, 0, 0, .06);
}


/* ============================================================
   Shipping Schedule
============================================================ */

.shipping-schedule-editor {
    padding: 15px;

    background: #f8f9fa;

    border: 1px solid #d8dde2;
    border-radius: 6px;
}


.shipping-schedule-main {
    padding-bottom: 15px;
    margin-bottom: 15px;

    border-bottom: 1px solid #ddd;
}


.shipping-schedule-items-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    margin-bottom: 12px;
}


.shipping-schedule-item {
    margin-bottom: 12px;

    padding: 14px;

    background: #fff;

    border: 1px solid #d7dce1;
    border-radius: 6px;
}


.shipping-schedule-item-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    margin-bottom: 12px;
    padding-bottom: 8px;

    border-bottom: 1px solid #eee;
}


.shipping-schedule-item-actions {
    display: flex;

    gap: 4px;
}


.shipping-schedule-item-actions .btn {
    padding: 2px 7px;

    font-size: 11px;
}


.schedule-live-preview {
    margin-top: 18px;

    padding: 15px;

    background: #fff;

    border: 1px solid #d7dce1;
    border-radius: 6px;
}


.schedule-live-preview-title {
    margin-bottom: 14px;

    color: #ef7a00;

    font-size: 18px;
    font-weight: 600;
}

.schedule-live-preview th,
.schedule-live-preview td {
    color: #000;
}


.schedule-label-row {
    display: flex;
    align-items: center;

    gap: 10px;

    margin-bottom: 6px;
}


.schedule-label-badge {
    min-width: 215px;

    padding: 8px 15px;

    text-align: center;

    font-weight: 700;

    border-radius: 7px;
}


.schedule-theme-blue {
    background: #a8dbef;
}


.schedule-theme-pink {
    background: #ed7cf0;
}


.schedule-theme-cyan {
    background: #75e8e9;
}


.schedule-theme-orange {
    background: #ffc778;
}


.schedule-theme-gray {
    background: #dedede;
}


.schedule-days-label {
    color: #1472bb;

    font-size: 18px;
    font-weight: 700;
}


.schedule-result-table {
    width: 100%;

    margin-top: 14px;

    border-collapse: collapse;

    text-align: center;
}


.schedule-result-table th,
.schedule-result-table td {
    padding: 7px 10px;

    border: 1px solid #333;
}


.schedule-result-start {
    background: #b5dcf8;
}


.schedule-result-end {
    background: #f9c8ca;
}


.schedule-result-date {
    font-size: 20px;

    font-weight: 700;
}


.schedule-stacked-item {
    margin-bottom: 25px;
}


.schedule-footer-note {
    margin-top: 10px;

    white-space: pre-line;

    font-size: 13px;
}


/* ============================================================
   Responsive
============================================================ */

@media (max-width: 767px) {

    .editor-column {
        flex: 0 0 100% !important;
        max-width: 100% !important;

        margin-bottom: 15px;
    }


    .gallery-image-row,
    .multi-photo-row,
    .info-card-image-preview-wrapper {
        align-items: flex-start;
    }


    .multi-photo-row {
        flex-direction: column;
    }


    .multi-photo-preview {
        width: 100%;
        max-width: 180px;
        flex-basis: auto;
    }


    .schedule-label-row {
        align-items: flex-start;
        flex-direction: column;
    }


    .schedule-label-badge {
        min-width: 100%;
    }


    .flex-table-topbar,
    .flex-table-row-header,
    .flex-table-cell-header {
        align-items: flex-start;
        flex-direction: column;
    }

}


/* ============================================================
   OptionCardGrid Dynamic Editor
============================================================ */

.option-card-grid-container {
    width: 100%;
}

.option-grid-nav-wrapper {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

.option-grid-tab-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.btn-xs {
    padding: 0.15rem 0.45rem;
    font-size: 0.75rem;
    line-height: 1.2;
    border-radius: 0.2rem;
}

.bg-warning-light {
    background-color: #fffdf5;
    border-bottom: 1px solid #ffeeba;
}

.option-part-item-card {
    transition: all 0.2s ease;
}

.option-part-item-card:hover {
    border-color: #cbd5e1 !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06) !important;
}

.option-card-item-card {
    transition: all 0.2s ease;
}

.option-card-item-card:hover {
    border-color: #cbd5e1 !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06) !important;
}

</style>

@endpush


@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script src="{{ asset('admin/js/custom-table-description-editor.js') }}?v={{ filemtime(public_path('admin/js/custom-table-description-editor.js')) }}"></script>
<script src="{{ asset('admin/js/heading-editor.js') }}?v={{ filemtime(public_path('admin/js/heading-editor.js')) }}"></script>
<script src="{{ asset('admin/js/component-presets.js') }}?v={{ filemtime(public_path('admin/js/component-presets.js')) }}"></script>
<script src="{{ asset('admin/js/button-group-editor.js') }}?v={{ filemtime(public_path('admin/js/button-group-editor.js')) }}"></script>
<script src="{{ asset('admin/js/youtube-tags-editor.js') }}?v={{ filemtime(public_path('admin/js/youtube-tags-editor.js')) }}"></script>
<script src="{{ asset('admin/js/price-matrix-editor.js') }}?v={{ filemtime(public_path('admin/js/price-matrix-editor.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="{{ asset('admin/js/product-anatomy-editor.js') }}?v={{ filemtime(public_path('admin/js/product-anatomy-editor.js')) }}"></script>
<script src="{{ asset('admin/js/gallery-showcase-editor.js') }}?v={{ filemtime(public_path('admin/js/gallery-showcase-editor.js')) }}"></script>
<script src="{{ asset('admin/js/attachment-gallery-editor.js') }}?v={{ filemtime(public_path('admin/js/attachment-gallery-editor.js')) }}"></script>
<script src="{{ asset('admin/js/related-blogs-presets.js') }}?v={{ filemtime(public_path('admin/js/related-blogs-presets.js')) }}"></script>
<script src="{{ asset('admin/js/usage-examples-editor.js') }}?v={{ filemtime(public_path('admin/js/usage-examples-editor.js')) }}"></script>
<script src="{{ asset('admin/js/product-features-editor.js') }}?v={{ filemtime(public_path('admin/js/product-features-editor.js')) }}"></script>
<script src="{{ asset('admin/js/product-catalog-editor.js') }}?v={{ filemtime(public_path('admin/js/product-catalog-editor.js')) }}"></script>
<script src="{{ asset('admin/js/custom-faq-editor.js') }}"></script>
<script src="{{ asset('admin/js/faq-accordion-editor.js') }}?v={{ filemtime(public_path('admin/js/faq-accordion-editor.js')) }}"></script>
<script src="{{ asset('admin/js/x-posts-editor.js') }}?v={{ filemtime(public_path('admin/js/x-posts-editor.js')) }}"></script>
<script src="{{ asset('admin/js/product-details-price-editor.js') }}?v={{ filemtime(public_path('admin/js/product-details-price-editor.js')) }}"></script>
<script src="{{ asset('admin/js/text-link-download-editor.js') }}?v={{ filemtime(public_path('admin/js/text-link-download-editor.js')) }}"></script>

@if ($hasVisualEditor)
    <script src="{{ asset('admin/js/product-content-visual-editor.js') }}?v={{ filemtime(public_path('admin/js/product-content-visual-editor.js')) }}"></script>
@endif

<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        /*
        |--------------------------------------------------------------------------
        | Config
        |--------------------------------------------------------------------------
        |
        | Custom Table ใช้ 200 grid units
        |
        | 200 units = 100%
        | 1 unit    = 0.5%
        |
        */

        const FLEX_TABLE_TOTAL_UNITS =
            200;


        const productId =
            {{ $product->id }};


        const contentApiBase =
            @json($contentApiBase);


        const isProductDataContent =
            @json($isCmsContent);
        const customTablePriceRules = @json($customTablePriceRules);
        const customTableRulesById = new Map(customTablePriceRules.map(rule => [String(rule.id), rule]));
        const customTablePriceFormatter = new Intl.NumberFormat('en-US', {maximumFractionDigits: 2});
        const resolveProductPriceTier = (rule, rawQuantity) => {
            const quantity = Number(rawQuantity);
            if (!rule || !Number.isInteger(quantity) || quantity < 1) return null;

            const tiers = Object.entries(rule.tiers).filter(([minimum]) => Number(minimum) <= quantity);
            tiers.sort(([left], [right]) => Number(right) - Number(left));
            const fixed = tiers.find(([, tier]) => tier.max_quantity != null && quantity <= tier.max_quantity);
            const match = fixed ?? tiers.find(([, tier]) => tier.max_quantity == null);
            return match?.[1] ?? null;
        };

        const resolveCustomTablePrice = (rule, rawQuantity, format = 'detailed', tax = 'with_tax') => {
            const tier = resolveProductPriceTier(rule, rawQuantity);
            if (!tier) return null;

            const quantity = Number(rawQuantity);
            const fixed = tier.max_quantity != null;
            const beforeTax = Number(tier.unit_price);
            const withTax = Number(tier.unit_price_with_tax);
            const totalBeforeTax = fixed ? beforeTax : beforeTax * quantity;
            const totalWithTax = fixed ? withTax : withTax * quantity;
            const yen = value => customTablePriceFormatter.format(value) + '円';
            if (format === 'unit_inline' || format === 'unit_two_lines') {
                const withTaxLabel = yen(fixed ? totalWithTax : withTax);
                const beforeTaxLabel = yen(fixed ? totalBeforeTax : beforeTax);
                return format === 'unit_two_lines'
                    ? `${withTaxLabel}\n${beforeTaxLabel}（税抜）`
                    : `${withTaxLabel}（税抜${beforeTaxLabel}）`;
            }
            if (format === 'total_and_unit') {
                const unit = tax === 'without_tax' ? beforeTax : withTax;
                const total = '¥' + customTablePriceFormatter.format(tax === 'without_tax' ? totalBeforeTax : totalWithTax);
                return fixed ? total : total + '\n@¥' + customTablePriceFormatter.format(unit);
            }
            return [
                yen(totalWithTax),
                fixed ? '-' : yen(withTax),
                yen(totalBeforeTax) + '(税抜)',
                fixed ? '-' : yen(beforeTax) + '(税抜)',
            ].join('\n');
        };


        const contentPageSuffix =
            @json($isCmsContent ? '/content' : '/page');


        const contentPublishSuffix =
            @json($isCmsContent ? '/content/publish' : '/page/publish');


        const csrf =
            document
                .querySelector(
                    'meta[name="csrf-token"]'
                )
                ?.getAttribute(
                    'content'
                );


        let layout =
            null;


        let contents =
            {};


        let faqProducts =
            [];


        let reviewProductTypes =
            [];


        const collapsedContentBlockIds =
            new Set();

        const customTablePresetStates = new Map();
        let customTablePresets = [];
        let customTablePresetsPromise = null;
        const customTablePresetPreviewRequests = new Map();
        const customTablePresetsUrl = '/api/v1/admin/custom-table-presets';


        let shippingHolidays =
            new Map();


        let shippingHolidayLoadPromise =
            null;


        /*
        |--------------------------------------------------------------------------
        | Load Editor
        |--------------------------------------------------------------------------
        */

        async function loadEditor()
        {
            try {

                const response =
                    await fetch(
                        `${contentApiBase}/${productId}${contentPageSuffix}`,
                        {
                            credentials:
                                'same-origin',

                            headers: {
                                'Accept':
                                    'application/json',
                            },
                        }
                    );


                const result =
                    await response.json();


                if (
                    !response.ok
                ) {

                    throw result;

                }


                layout =
                    result
                        .data
                        .product_layout
                        .layout;


                contents =
                    result
                        .data
                        .content
                        ?.blocks
                    ?? {};


                faqProducts =
                    result
                        .data
                        .faq_products
                    ?? [];


                reviewProductTypes =
                    result
                        .data
                        .review_product_types
                    ?? [];


                collapseAllContentBlocks(
                    layout
                );


                const info =
                    document.getElementById(
                        'layout-info'
                    );


                info.innerHTML = `

                    Layout:

                    <strong>

                        ${escapeHtml(
                            result
                                .data
                                .product_layout
                                .name
                        )}

                    </strong>

                    &nbsp;

                    <span
                        class="
                            badge
                            ${
                                result
                                    .data
                                    .product_layout
                                    .status
                                === 'published'

                                ? 'badge-success'

                                : 'badge-warning'
                            }
                        "
                    >

                        ${escapeHtml(
                            result
                                .data
                                .product_layout
                                .status
                        )}

                    </span>

                `;


                info.classList.remove(
                    'd-none'
                );


                renderLayout();


                document
                    .getElementById(
                        'loading'
                    )
                    .classList
                    .add(
                        'd-none'
                    );


                document
                    .getElementById(
                        'content-editor'
                    )
                    .classList
                    .remove(
                        'd-none'
                    );

            } catch (error) {

                console.error(
                    error
                );


                document
                    .getElementById(
                        'loading'
                    )
                    .innerHTML = `

                        <div class="alert alert-danger">

                            ${escapeHtml(
                                formatError(
                                    error
                                )
                            )}

                        </div>

                    `;

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Render Layout
        |--------------------------------------------------------------------------
        */

        const nonContentBlockFields = new Set([
            'content_format',
            'text_format',
            'text_size',
            'text_appearance',
            'bubble_color',
            'open_in_modal',
            'campaign_enabled',
            'campaign_starts_at',
            'campaign_ends_at',
            'main_image_action',
            'detail_image_action',
            'show_share',
            'target',
            'new_tab',
            'text_color',
            'background_color',
            'border_radius',
        ]);

        document.addEventListener('change', function (event) {
            if (!event.target.matches('[data-image-campaign-toggle]')) return;
            event.target.closest('[data-image-campaign]')
                .querySelector('[data-image-campaign-dates]').hidden = !event.target.checked;
        });

        const automaticallyFilledBlockTypes = new Set([
            'price_accordion',
            'production_schedule',
            'guide_main',
            'divider',
            'spacer',
        ]);

        function hasMeaningfulBlockValue(
            value,
            field = ''
        )
        {
            if (nonContentBlockFields.has(field)) {
                return false;
            }

            if (value === null || value === undefined) {
                return false;
            }

            if (typeof value === 'string') {
                const text = value
                    .replace(/<[^>]*>/g, '')
                    .replace(/&nbsp;|&#160;/gi, '')
                    .trim();

                return text !== '';
            }

            if (typeof value === 'boolean') {
                return value;
            }

            if (typeof value === 'number') {
                return value !== 0;
            }

            if (Array.isArray(value)) {
                return value.some(function(item) {
                    return hasMeaningfulBlockValue(item);
                });
            }

            if (typeof value === 'object') {
                return Object.entries(value).some(function([key, item]) {
                    return hasMeaningfulBlockValue(item, key);
                });
            }

            return false;
        }

        function blockHasContent(block)
        {
            if (!block || typeof block !== 'object') {
                return false;
            }

            if (automaticallyFilledBlockTypes.has(block.type)) {
                return true;
            }

            if (block.type === 'accordion') {
                const children = Array.isArray(block.children)
                    ? block.children
                    : [];

                if (!children.length) {
                    return false;
                }

                const accordionContent =
                    contents[block.id]
                    ?? {};

                const accordionTitle =
                    accordionContent.title
                    ?? block.settings?.title
                    ?? '';

                return hasMeaningfulBlockValue(accordionTitle)
                    && children.every(blockHasContent);
            }

            return hasMeaningfulBlockValue(
                contents[block.id]
                ?? {}
            );
        }

        function collapseAllContentBlocks(
            layoutData
        )
        {
            collapsedContentBlockIds.clear();


            const addBlocks =
                function (blocks) {

                    (
                        Array.isArray(
                            blocks
                        )
                            ? blocks
                            : []
                    )
                    .forEach(
                        function (block) {

                            if (
                                !block
                                ||
                                typeof block
                                !== 'object'
                            ) {

                                return;

                            }


                            if (
                                block.id
                                !== undefined
                                &&
                                block.id
                                !== null
                                &&
                                blockHasContent(block)
                            ) {

                                collapsedContentBlockIds.add(
                                    String(
                                        block.id
                                    )
                                );

                            }


                            addBlocks(
                                block.children
                            );

                        }
                    );

                };


            (
                layoutData?.rows
                ?? []
            )
            .forEach(
                function (row) {

                    (
                        row?.columns
                        ?? []
                    )
                    .forEach(
                        function (column) {

                            addBlocks(
                                column?.blocks
                            );

                        }
                    );

                }
            );
        }

        function renderLayout()
        {
            const canvas =
                document.getElementById(
                    'layout-canvas'
                );


            canvas.innerHTML =
                '';


            (
                layout?.rows
                ?? []
            )
            .forEach(
                function (row) {

                    const rowElement =
                        document.createElement(
                            'div'
                        );


                    rowElement.className =
                        'editor-row';


                    if (
                        row.region
                        === 'after_order'
                    ) {

                        rowElement.innerHTML = `

                            <div class="editor-row-order-position">
                                ↓ This row is displayed after the Order Form
                            </div>

                        `;

                    }


                    (
                        row.columns
                        ?? []
                    )
                    .forEach(
                        function (column) {

                            const columnElement =
                                document.createElement(
                                    'div'
                                );


                            columnElement.className =
                                'editor-column';


                            const width =
                                (
                                    Number(
                                        column.width
                                    )
                                    /
                                    12
                                    *
                                    100
                                );


                            columnElement
                                .style
                                .setProperty(
                                    '--column-width',
                                    width + '%'
                                );


                            columnElement.innerHTML = `

                                <div class="editor-column-inner">

                                    ${(
                                        column.blocks
                                        ?? []
                                    )
                                    .map(
                                        renderBlockEditor
                                    )
                                    .join('')}

                                </div>

                            `;


                            rowElement.appendChild(
                                columnElement
                            );

                        }
                    );


                    canvas.appendChild(
                        rowElement
                    );

                }
            );


            bindGalleryButtons();
            window.HeadingEditor.bind(csrf);
            window.ButtonGroupEditor.bind(`${contentApiBase}/${productId}`, csrf, uploadSingleImageFile, requestComponentPreset);
            window.YoutubeTagsEditor.bind();
            window.PriceMatrixEditor.bind();
            window.ProductAnatomyEditor.bind(uploadSingleImageFile, sanitizeRichTextEditorHtml);
            window.GalleryShowcaseEditor.bind(uploadSingleImageFile);
            window.AttachmentGalleryEditor.bind(uploadSingleImageFile, csrf);
            window.UsageExamplesEditor.bind(uploadSingleImageFile, requestComponentPreset);
            window.ProductFeaturesEditor.bind(uploadSingleImageFile);
            window.ProductCatalogEditor.bind(uploadSingleImageFile, contentApiBase);
            window.CustomFaqEditor.bind(contentApiBase);
            window.FaqAccordionEditor.bind();
            window.XPostsEditor.bind();
            window.ProductDetailsPriceEditor.bind(renderCustomTableRuleOptions, (ruleId, quantity) =>
                resolveCustomTablePrice(customTableRulesById.get(ruleId), quantity, 'unit_inline'));

            bindMultiPhotoEditors();

            bindInfoCardImageUploaders();

            bindTemplateFileUploaders();

            bindTextLinkEditors();
            window.TextLinkDownloadEditor.bind(`${contentApiBase}/${productId}`, csrf);

            bindLinkUrlPickers();

            bindFlexibleTableEditors();

            bindShippingDays();

            bindShippingScheduleEditors();

            bindOptionCardGridEditors();

            bindSingleImageUploaders();
            bindImageDetailPairEditors();
            bindImageSwatchesEditors();

            bindRelatedBlogEditors();

            bindRichTextEditors();

            bindContentBlockAccordions();
        }


        /*
        |--------------------------------------------------------------------------
        | Render Block
        |--------------------------------------------------------------------------
        */

        function renderBlockEditor(
            block
        )
        {
            const blockContent =
                contents[
                    block.id
                ]
                ?? {};


            let fields =
                '';


            const isCollapsed =
                collapsedContentBlockIds.has(
                    String(
                        block.id
                    )
                );


            switch (
                block.type
            ) {

                case 'product_header':

                    const backgroundColor =
                        normalizeHexColor(
                            blockContent.background_color,
                            '#ffffff'
                        );

                    const headerTextColor = normalizeHexColor(blockContent.text_color, '#000000');


                    fields = `

                        ${textInput(
                            block.id,
                            'title',
                            'Product Title',
                            blockContent.title
                            ?? ''
                        )}

                        <div class="form-group">
                            <label for="header-appearance-${escapeHtml(block.id)}">Title style</label>
                            <select id="header-appearance-${escapeHtml(block.id)}" class="form-control product-field" data-block-id="${block.id}" data-field="title_appearance">
                                <option value="default">Default</option>
                                <option value="compact_bar" ${blockContent.title_appearance === 'compact_bar' ? 'selected' : ''}>Compact bar</option>
                            </select>
                        </div>

                        ${textInput(
                            block.id,
                            'updated_date',
                            'Updated Date',
                            blockContent.updated_date
                            ?? ''
                        )}


                        <div class="form-group">

                            <label>
                                Background Color
                            </label>

                            <input
                                type="color"
                                class="
                                    form-control
                                    product-field
                                    product-header-background-color-input
                                "
                                data-block-id="${block.id}"
                                data-field="background_color"
                                value="${backgroundColor}"
                                title="Product Header background color"
                            >

                        </div>


                        <div class="form-group">
                            <label for="header-text-color-${escapeHtml(block.id)}">Text Color</label>
                            <input id="header-text-color-${escapeHtml(block.id)}" type="color"
                                class="form-control product-field product-header-text-color-input"
                                data-block-id="${escapeHtml(block.id)}" data-field="text_color"
                                value="${headerTextColor}" title="Product Header text color">
                        </div>

                        <div class="form-check">

                            <input
                                type="checkbox"
                                class="
                                    form-check-input
                                    product-field
                                "
                                data-block-id="${block.id}"
                                data-field="show_share"
                                ${
                                    blockContent.show_share
                                    ? 'checked'
                                    : ''
                                }
                            >

                            <label class="form-check-label">
                                Show Share Buttons
                            </label>

                        </div>

                    `;

                    break;


                case 'product_gallery':

                    fields =
                        galleryEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'multi_photo':

                    fields =
                        multiPhotoEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'product_details':

                    const highlightTitleColor =
                        normalizeHexColor(
                            blockContent.highlight_title_color,
                            '#f59420'
                        );


                    fields = `
                        ${window.ProductDetailsPriceEditor.render(block.id, blockContent, isProductDataContent ? null : renderCustomTableRuleOptions)}
                        <div data-pdp-legacy ${blockContent.price_table_enabled ? 'hidden' : ''}>

                        ${textInput(
                            block.id,
                            'reference_price',
                            'Reference Price',
                            blockContent.reference_price
                            ?? ''
                        )}


                        ${textInput(
                            block.id,
                            'total_price',
                            'Total Price',
                            blockContent.total_price
                            ?? ''
                        )}


                        </div>
                        ${shippingDaysInput(
                            block.id,
                            blockContent.shipping_days
                            ?? ''
                        )}


                        ${window.ProductDetailsPriceEditor.renderShippingNote(block.id, blockContent)}


                        ${textareaInput(
                            block.id,
                            'highlight_title',
                            'Highlight Title',
                            blockContent.highlight_title
                            ?? '',
                            3
                        )}


                        <div class="form-group">

                            <label>
                                Highlight Title Text Color
                            </label>

                            <input
                                type="color"
                                class="
                                    form-control
                                    product-field
                                    product-highlight-title-color-input
                                "
                                data-block-id="${block.id}"
                                data-field="highlight_title_color"
                                value="${highlightTitleColor}"
                                title="Highlight Title text color"
                            >

                        </div>

                    `;

                    break;


                case 'template_button':

                    fields = `

                        ${textInput(
                            block.id,
                            'text',
                            'Button Text',
                            blockContent.text
                            ?? ''
                        )}


                        ${templateFileUploader(
                            block.id,
                            blockContent.template_url
                            ?? '',
                            blockContent.template_name
                            ?? ''
                        )}

                    `;

                    if (isProductDataContent) {
                        const templateButtonTextColor =
                            normalizeHexColor(
                                blockContent.text_color,
                                '#000000'
                            );

                        const templateButtonBackgroundColor =
                            normalizeHexColor(
                                blockContent.background_color,
                                '#f79647'
                            );

                        const templateButtonBorderRadiusValue =
                            Number(
                                blockContent.border_radius
                            );

                        const templateButtonBorderRadius =
                            Number.isFinite(
                                templateButtonBorderRadiusValue
                            )
                                ? Math.max(
                                    0,
                                    Math.min(
                                        999,
                                        templateButtonBorderRadiusValue
                                    )
                                )
                                : 6;

                        fields += `

                            <div class="form-group">

                                <label>
                                    Text Color
                                </label>

                                <input
                                    type="color"
                                    class="
                                        form-control
                                        product-field
                                        product-data-button-color-input
                                    "
                                    data-block-id="${block.id}"
                                    data-field="text_color"
                                    value="${templateButtonTextColor}"
                                    title="Template button text color"
                                >

                            </div>


                            <div class="form-group">

                                <label>
                                    Background Color
                                </label>

                                <input
                                    type="color"
                                    class="
                                        form-control
                                        product-field
                                        product-data-button-color-input
                                    "
                                    data-block-id="${block.id}"
                                    data-field="background_color"
                                    value="${templateButtonBackgroundColor}"
                                    title="Template button background color"
                                >

                            </div>


                            <div class="form-group">

                                <label>
                                    Border Radius (px)
                                </label>

                                <input
                                    type="number"
                                    class="form-control product-field"
                                    data-block-id="${block.id}"
                                    data-field="border_radius"
                                    min="0"
                                    max="999"
                                    step="1"
                                    value="${templateButtonBorderRadius}"
                                >

                            </div>

                        `;
                    }

                    break;


                case 'head_section':

                    fields =
                        textInput(
                            block.id,
                            'text',
                            'Head Section',
                            blockContent.text
                            ?? ''
                        );

                    break;


                case 'head_sub_section':

                    fields =
                        textInput(
                            block.id,
                            'text',
                            'Head Sub Section',
                            blockContent.text
                            ?? ''
                        );

                    break;


                case 'heading':
                    fields = window.HeadingEditor.render(block.id, blockContent, @json(\App\Support\HeadingContent::defaults()), isProductDataContent);
                    break;

                case 'rich_text':

                    fields =
                        richTextEditor(
                            block.id,
                            blockContent.content
                            ?? '',
                            blockContent.content_format
                            ?? 'plain',
                            blockContent.text_size
                            ?? 'normal',
                            'content',
                            blockContent
                        );

                    break;


                case 'step_information':

                    fields = `

                        ${imageUploaderInput(
                            block.id,
                            'image_url',
                            'Step Image',
                            blockContent.image_url
                            ?? ''
                        )}


                        ${textInput(
                            block.id,
                            'image_alt',
                            'Image Alt Text',
                            blockContent.image_alt
                            ?? ''
                        )}


                        ${richTextEditor(
                            block.id,
                            blockContent.text
                            ?? '',
                            blockContent.text_format
                            ?? blockContent.content_format
                            ?? 'plain',
                            blockContent.text_size
                            ?? 'normal',
                            'text'
                        )}

                    `;

                    break;


                case 'image':

                    fields = `

                        ${imageUploaderInput(
                            block.id,
                            'url',
                            'Image URL / Path',
                            blockContent.url
                            ?? ''
                        )}


                        ${textInput(
                            block.id,
                            'alt',
                            'Alt Text',
                            blockContent.alt
                            ?? ''
                        )}

                        ${linkUrlInput(
                            block.id,
                            'image_link_url',
                            'Image Link URL (optional)',
                            blockContent.image_link_url ?? ''
                        )}

                        <div class="form-check mb-3">

                            <input
                                type="checkbox"
                                class="form-check-input product-field"
                                data-block-id="${block.id}"
                                data-field="open_in_modal"
                                ${blockContent.open_in_modal ? 'checked' : ''}
                                id="image-modal-${block.id}"
                            >

                            <label
                                class="form-check-label"
                                for="image-modal-${block.id}"
                            >
                                Open image in modal gallery
                            </label>
                            <small class="form-text text-muted">Applies when no image link is set.</small>

                        </div>

                        <div class="mb-3" data-image-campaign>
                            <div class="form-check">
                                <input type="checkbox" id="image-campaign-${escapeHtml(block.id)}"
                                    class="form-check-input product-field" data-block-id="${escapeHtml(block.id)}"
                                    data-field="campaign_enabled" data-image-campaign-toggle
                                    ${blockContent.campaign_enabled ? 'checked' : ''}>
                                <label class="form-check-label" for="image-campaign-${escapeHtml(block.id)}">Campaign</label>
                            </div>
                            <div data-image-campaign-dates ${blockContent.campaign_enabled ? '' : 'hidden'}>
                                <div class="form-row mt-2">
                                    <label class="col-sm-6">
                                        Start date and time
                                        <input type="datetime-local" class="form-control product-field"
                                            data-block-id="${escapeHtml(block.id)}" data-field="campaign_starts_at"
                                            value="${escapeHtml(blockContent.campaign_starts_at ?? '')}">
                                    </label>
                                    <label class="col-sm-6">
                                        End date and time
                                        <input type="datetime-local" class="form-control product-field"
                                            data-block-id="${escapeHtml(block.id)}" data-field="campaign_ends_at"
                                            value="${escapeHtml(blockContent.campaign_ends_at ?? '')}">
                                    </label>
                                </div>
                                <small class="text-muted">Japan Standard Time (JST, UTC+9). The image is visible from the start time until the end time.</small>
                            </div>
                        </div>

                    `;

                    break;


                case 'image_detail_pair':
                    fields = imageDetailPairEditor(block, blockContent);
                    break;

                case 'image_swatches':
                    fields = imageSwatchesEditor(block, blockContent);
                    break;

                case 'youtube':

                    fields = `

                        ${isProductDataContent ? textInput(block.id, 'title', 'YouTube Title', blockContent.title ?? '') : ''}


                        ${textInput(
                            block.id,
                            'youtube_url',
                            'YouTube URL',
                            blockContent.youtube_url
                            || (
                                blockContent.youtube_id
                                ? `https://www.youtube.com/watch?v=${blockContent.youtube_id}`
                                : 'https://www.youtube.com/watch?v=5KK0a4b1C9Q'
                            )
                        )}


                        ${imageUploaderInput(
                            block.id,
                            'thumbnail_url',
                            'Video Thumbnail (optional)',
                            blockContent.thumbnail_url ?? ''
                        )}


                        ${textInput(
                            block.id,
                            'link_text',
                            'Detail Link Text (optional)',
                            blockContent.link_text ?? ''
                        )}


                        ${linkUrlInput(
                            block.id,
                            'link_url',
                            'Detail Link URL (optional)',
                            blockContent.link_url
                            ?? ''
                        )}

                        <small class="d-block text-muted mb-3">Leave either Detail Link field blank to hide the link below the video.</small>
                        ${window.YoutubeTagsEditor.render(block.id, blockContent, @json(\App\Support\YoutubeTagsContent::defaults()))}

                    `;

                    break;


                case 'related_blogs':

                    fields = relatedBlogsEditor(
                        block,
                        blockContent
                    );

                    break;


                case 'guide_main':

                    fields = systemMessage(
                        'Guide Main is configured in the Guide Main settings page.'
                    );

                    break;


                case 'faq':

                    const selectedFaqProductId =
                        String(
                            blockContent.faq_product_id
                            ?? ''
                        );


                    const faqOptions =
                        faqProducts
                            .map(
                                function (faqProduct, index) {
                                    const id =
                                        String(
                                            faqProduct?.id
                                            ?? ''
                                        );


                                    if (!id) {
                                        return '';
                                    }


                                    const material =
                                        String(
                                            faqProduct?.material
                                            ?? ''
                                        ).trim();


                                    const title =
                                        String(
                                            faqProduct?.question_name
                                            ?? ''
                                        ).trim();


                                    const label =
                                        [
                                            material,
                                            title,
                                        ]
                                        .filter(Boolean)
                                        .join(' - ')
                                        ||
                                        `Product FAQ No. ${index + 1}`;


                                    const status =
                                        faqProduct?.is_active === false
                                            ? ' (Inactive)'
                                            : '';


                                    return `

                                        <option
                                            value="${escapeHtml(id)}"
                                            ${
                                                selectedFaqProductId === id
                                                    ? 'selected'
                                                    : ''
                                            }
                                        >
                                            ${escapeHtml(label + status)}
                                        </option>

                                    `;
                                }
                            )
                            .join('');


                    fields = `

                        <div class="form-group">

                            <label>
                                Product FAQ Category
                            </label>

                            <select
                                class="form-control product-field"
                                data-block-id="${escapeHtml(block.id)}"
                                data-field="faq_product_id"
                            >

                                <option value="">
                                    -- Select Product FAQ --
                                </option>

                                ${
                                    faqOptions
                                    ||
                                    `
                                        <option value="" disabled>
                                            No Product FAQ has been created yet.
                                        </option>
                                    `
                                }

                            </select>

                            <small class="form-text text-muted">
                                Select a Product entry from FAQ management. Its FAQ items will be shown on the public Product page.
                            </small>

                        </div>

                    `;

                    break;


                case 'review':

                    const selectedReviewProductType =
                        String(
                            blockContent.review_product_type
                            ?? ''
                        ).trim();


                    const reviewOptions =
                        reviewProductTypes
                            .map(
                                function (productType) {
                                    const value =
                                        String(
                                            productType
                                            ?? ''
                                        ).trim();


                                    if (!value) {
                                        return '';
                                    }


                                    return `

                                        <option
                                            value="${escapeHtml(value)}"
                                            ${
                                                selectedReviewProductType === value
                                                    ? 'selected'
                                                    : ''
                                            }
                                        >
                                            ${escapeHtml(value)}
                                        </option>

                                    `;
                                }
                            )
                            .join('');


                    fields = `

                        <div class="form-group">

                            <label>
                                Product Review Type
                            </label>

                            <select
                                class="form-control product-field"
                                data-block-id="${escapeHtml(block.id)}"
                                data-field="review_product_type"
                            >

                                <option value="">
                                    -- Select Product Review Type --
                                </option>

                                ${
                                    reviewOptions
                                    ||
                                    `
                                        <option value="" disabled>
                                            No review product type has been imported yet.
                                        </option>
                                    `
                                }

                            </select>

                            <small class="form-text text-muted">
                                Select the product_type used by reviews_hm. The latest 3 matching reviews will be shown on the public Product page.
                            </small>

                        </div>

                    `;

                    break;


                case 'button':
                    fields = window.ButtonGroupEditor.render(block.id, blockContent, @json(\App\Support\ButtonGroupContent::defaults()), @json(['solid'=>\App\Support\ButtonGroupContent::appearance(), 'card'=>\App\Support\ButtonGroupContent::appearance('card')]), @json(\App\Support\ButtonGroupContent::icons()), isProductDataContent);
                    break;

                case 'text_link':

                    fields =
                        textLinkEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'custom_table':

                    fields =
                        flexibleTableEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'info_card':

                    const infoCardTitleColor =
                        normalizeHexColor(
                            blockContent.title_color,
                            '#281600'
                        );


                    fields = `

                        ${textInput(
                            block.id,
                            'title',
                            'Title',
                            blockContent.title
                            ?? ''
                        )}


                        <div class="form-group">

                            <label>
                                Title Text Color
                            </label>

                            <input
                                type="color"
                                class="
                                    form-control
                                    product-field
                                    info-card-title-color-input
                                "
                                data-block-id="${block.id}"
                                data-field="title_color"
                                value="${infoCardTitleColor}"
                                title="Info Card title text color"
                            >

                        </div>


                        ${infoCardImageUploader(
                            block.id,
                            blockContent.image_url
                            ?? '',
                            blockContent.image_alt
                            ?? ''
                        )}

                        ${linkUrlInput(
                            block.id,
                            'image_link_url',
                            'Image Link URL (optional)',
                            Object.prototype.hasOwnProperty.call(blockContent, 'image_link_url')
                                ? (blockContent.image_link_url ?? '')
                                : (blockContent.link_url ?? '')
                        )}


                        ${textareaInput(
                            block.id,
                            'description',
                            'Description',
                            blockContent.description
                            ?? '',
                            5
                        )}


                        ${textInput(
                            block.id,
                            'link_text',
                            'Link Text',
                            blockContent.link_text
                            ?? ''
                        )}


                        ${linkUrlInput(
                            block.id,
                            'link_url',
                            'Link URL',
                            blockContent.link_url
                            ?? ''
                        )}

                    `;

                    break;


                case 'accordion':

                    return accordionEditor(
                        block,
                        blockContent
                    );


                case 'option_card_grid':

                    fields =
                        optionCardGridEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'shipping_schedule':

                    fields =
                        shippingScheduleEditor(
                            block,
                            blockContent
                        );

                    break;


                case 'usage_examples':
                    fields = window.UsageExamplesEditor.render(block.id, blockContent, @json(\App\Support\UsageExamplesContent::defaults()));
                    break;

                case 'product_features':
                    fields = window.ProductFeaturesEditor.render(block.id, blockContent, @json(\App\Support\ProductFeaturesContent::DEFAULT_NUMBER_COLOR));
                    break;

                case 'product_catalog':
                    fields = window.ProductCatalogEditor.render(block.id, blockContent, @json(\App\Support\ProductCatalogContent::defaults()));
                    break;

                case 'custom_faq':
                    fields = window.CustomFaqEditor.render(block.id, blockContent, @json(\App\Support\CustomFaqContent::defaults()), @json(\App\Support\CustomFaqContent::icons()), @json(\App\Support\CustomFaqContent::presets()));
                    break;

                case 'faq_accordion':
                    fields = window.FaqAccordionEditor.render(block.id, blockContent, @json(\App\Support\FaqAccordionContent::MAX_ITEMS));
                    break;

                case 'x_posts':
                    fields = window.XPostsEditor.render(block.id, blockContent, @json(\App\Support\XPostsContent::defaults()), block.settings?.x_columns);
                    break;

                case 'product_anatomy':
                    fields = window.ProductAnatomyEditor.render(block.id, blockContent, @json(\App\Support\ProductAnatomyContent::defaults()), @json(\App\Support\ProductAnatomyContent::example()));
                    break;

                case 'gallery_showcase':
                    fields = window.GalleryShowcaseEditor.render(block.id, blockContent, {...@json(\App\Support\GalleryShowcaseContent::defaults()), ...(block.settings?.showcase || {})});
                    break;

                case 'attachment_gallery':
                    fields = window.AttachmentGalleryEditor.render(block.id, blockContent, @json(\App\Support\AttachmentGalleryContent::defaults()));
                    break;

                case 'price_matrix':
                    fields = window.PriceMatrixEditor.render(block.id, blockContent, @json(\App\Support\PriceMatrixContent::defaults()),
                        isProductDataContent ? null : {rules: customTablePriceRules, taxDisplay: @json($product->price_display_type ?? 'with_tax'), resolveTier: resolveProductPriceTier});
                    break;

                case 'price_accordion':

                    fields =
                        systemMessage(
                            'Price data will be generated by the system.'
                        );

                    break;


                case 'production_schedule':

                    fields =
                        systemMessage(
                            'Production schedule will be generated automatically.'
                        );

                    break;


                case 'divider':

                    fields =
                        systemMessage(
                            'Divider does not require content.'
                        );

                    break;


                case 'spacer':

                    fields =
                        systemMessage(
                            'Spacer does not require content.'
                        );

                    break;


                default:

                    fields =
                        systemMessage(
                            `Unknown component: ${block.type}`
                        );

                    break;
            }


            return `

                <div
                    class="content-block ${isCollapsed ? 'is-collapsed' : ''}"
                    data-block-id="${block.id}"
                >

                    <div class="content-block-header">

                        <button
                            type="button"
                            class="content-block-toggle"
                            aria-expanded="${isCollapsed ? 'false' : 'true'}"
                            title="Expand or collapse this block"
                        >

                            <span
                                class="content-block-toggle-icon"
                                aria-hidden="true"
                            ></span>


                            <span class="content-block-name">

                                ${escapeHtml(
                                    getBlockName(
                                        block.type
                                    )
                                )}

                            </span>

                        </button>


                        <span
                            class="
                                badge
                                badge-light
                                content-block-id
                            "
                        >

                            #${escapeHtml(
                                getEffectiveBlockId(
                                    block
                                )
                            )}

                        </span>

                    </div>


                    <div class="content-block-body">

                        ${fields}

                    </div>

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Accordion
        |--------------------------------------------------------------------------
        */

        function accordionEditor(
            block,
            content
        )
        {
            const title =
                content.title
                ??
                block.settings
                    ?.title
                ??
                'Accordion Title';


            const isCollapsed =
                collapsedContentBlockIds.has(
                    String(
                        block.id
                    )
                );


            return `

                <div
                    class="
                        content-block
                        accordion-editor
                        ${isCollapsed ? 'is-collapsed' : ''}
                    "
                    data-block-id="${block.id}"
                >

                    <div class="content-block-header">

                        <button
                            type="button"
                            class="content-block-toggle"
                            aria-expanded="${isCollapsed ? 'false' : 'true'}"
                            title="Expand or collapse this block"
                        >

                            <span
                                class="content-block-toggle-icon"
                                aria-hidden="true"
                            ></span>


                            <span class="content-block-name">
                                Accordion
                            </span>

                        </button>


                        <span
                            class="
                                badge
                                badge-light
                                content-block-id
                            "
                        >

                            #${escapeHtml(
                                getEffectiveBlockId(
                                    block
                                )
                            )}

                        </span>

                    </div>


                    <div class="content-block-body">

                        ${textInput(
                            block.id,
                            'title',
                            'Accordion Title',
                            title
                        )}


                    <label>
                        Accordion Content
                    </label>


                        <div class="accordion-children">

                        ${
                            (
                                block.children
                                ?? []
                            ).length

                            ? (
                                block.children
                                ?? []
                            )
                            .map(
                                renderBlockEditor
                            )
                            .join('')

                            : `

                                <div class="text-muted text-center py-3">

                                    This Accordion has no child components.

                                </div>

                            `
                        }

                        </div>

                    </div>

                </div>

            `;
        }


        function bindContentBlockAccordions()
        {
            document
                .querySelectorAll(
                    '.content-block-toggle'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const block =
                                    this.closest(
                                        '.content-block'
                                    );


                                if (
                                    !block
                                ) {

                                    return;

                                }


                                const blockId =
                                    String(
                                        block.dataset
                                            .blockId
                                        ?? ''
                                    );


                                const isCollapsed =
                                    block.classList.toggle(
                                        'is-collapsed'
                                    );


                                this.setAttribute(
                                    'aria-expanded',
                                    isCollapsed
                                        ? 'false'
                                        : 'true'
                                );


                                if (
                                    blockId
                                ) {

                                    if (
                                        isCollapsed
                                    ) {

                                        collapsedContentBlockIds.add(
                                            blockId
                                        );

                                    } else {

                                        collapsedContentBlockIds.delete(
                                            blockId
                                        );

                                    }

                                }

                            };

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | OptionCardGrid Dynamic Tab & Content Manager
        |--------------------------------------------------------------------------
        */

        const optionCardGridStore = new Map();
        const optionCardGridPresetsUrl = '/api/v1/admin/option-card-grid-presets';
        let optionCardGridPresets = [];
        let optionCardGridPresetListRequest;

        function renderOptionCardGridPresets()
        {
            return `
                <div class="border rounded bg-light p-3 mb-3" data-option-grid-presets>
                    <strong>Reusable OptionCardGrid presets</strong>
                    <div class="input-group mt-2">
                        <input class="form-control" data-option-grid-preset-name maxlength="150" placeholder="Preset name" aria-label="OptionCardGrid preset name">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary" data-option-grid-preset-action="save">Save as preset</button>
                        </div>
                    </div>
                    <div class="flex-table-topbar-actions mt-2">
                        <select class="form-control flex-fill w-auto" data-option-grid-preset-select aria-label="Saved OptionCardGrid presets"></select>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-option-grid-preset-action="load" disabled>Load</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-option-grid-preset-action="update" disabled>Update</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-option-grid-preset-action="delete" disabled>Delete</button>
                    </div>
                    <small class="text-muted d-block mt-2">Presets include the title, intro, tabs, cards, images, and links. Load a copy, then save the product content to apply it.</small>
                    <div class="small mt-1" data-option-grid-preset-status role="status" aria-live="polite"></div>
                </div>`;
        }

        function syncOptionCardGridPresetControls(panel)
        {
            const select = panel.querySelector('[data-option-grid-preset-select]');
            const busy = panel.getAttribute('aria-busy') === 'true';
            select.disabled = busy;
            panel.querySelectorAll('[data-option-grid-preset-action]').forEach(button => {
                button.disabled = busy || (button.dataset.optionGridPresetAction !== 'save' && !select.value);
            });
        }

        function updateOptionCardGridPresetList(panel, selectedId)
        {
            const select = panel.querySelector('[data-option-grid-preset-select]');
            const selected = selectedId ?? select.value;
            select.replaceChildren(new Option('Choose a saved preset...', ''),
                ...optionCardGridPresets.map(preset => new Option(preset.name, String(preset.id))));
            select.value = optionCardGridPresets.some(preset => String(preset.id) === selected) ? selected : '';
            syncOptionCardGridPresetControls(panel);
        }

        function refreshOptionCardGridPresetPanels(activePanel, selectedId)
        {
            optionCardGridPresets.sort((left, right) => left.name.localeCompare(right.name));
            document.querySelectorAll('[data-option-grid-presets]').forEach(panel =>
                updateOptionCardGridPresetList(panel, panel === activePanel ? selectedId : undefined));
        }

        function loadOptionCardGridPresets()
        {
            if (!optionCardGridPresetListRequest) {
                optionCardGridPresetListRequest = requestComponentPreset(optionCardGridPresetsUrl)
                    .then(presets => {
                        optionCardGridPresets = presets;
                        refreshOptionCardGridPresetPanels();
                    })
                    .catch(error => {
                        optionCardGridPresetListRequest = null;
                        throw error;
                    });
            }
            return optionCardGridPresetListRequest;
        }

        function bindOptionCardGridPresets(container, blockId)
        {
            const panel = container.querySelector('[data-option-grid-presets]');
            if (panel.dataset.bound) return;
            panel.dataset.bound = '1';
            const select = panel.querySelector('[data-option-grid-preset-select]');
            const name = panel.querySelector('[data-option-grid-preset-name]');
            const status = panel.querySelector('[data-option-grid-preset-status]');
            const message = (text, isError = false) => {
                status.textContent = text;
                status.classList.toggle('text-danger', isError);
            };

            updateOptionCardGridPresetList(panel);
            loadOptionCardGridPresets().catch(error => message(error.message, true));
            select.addEventListener('change', () => syncOptionCardGridPresetControls(panel));
            panel.addEventListener('click', async event => {
                const button = event.target.closest('[data-option-grid-preset-action]');
                if (!button || button.disabled) return;
                const action = button.dataset.optionGridPresetAction;
                const id = select.value;
                const selected = optionCardGridPresets.find(preset => String(preset.id) === id);
                const presetName = name.value.trim();
                if (action !== 'save' && !selected) return;
                if (action === 'save' && !presetName) {
                    message('Enter a preset name.', true);
                    name.focus();
                    return;
                }
                if (action === 'load' && !confirm(`Replace this block with "${selected.name}"?`)) return;
                if (action === 'update' && !confirm(`Update preset "${selected.name}"?`)) return;
                if (action === 'delete' && !confirm(`Delete preset "${selected.name}"?`)) return;

                panel.setAttribute('aria-busy', 'true');
                syncOptionCardGridPresetControls(panel);
                message('Working…');
                try {
                    await loadOptionCardGridPresets();
                    const endpoint = id ? `${optionCardGridPresetsUrl}/${id}` : optionCardGridPresetsUrl;
                    if (action === 'load') {
                        const preset = await requestComponentPreset(endpoint);
                        if (container.isConnected) {
                            optionCardGridStore.set(blockId, normalizeOptionCardGridContent(preset.content_json));
                            rerenderOptionCardGrid(blockId);
                            container.dispatchEvent(new Event('change', {bubbles: true}));
                        }
                        message('Preset loaded. Save the product content to apply it.');
                    } else if (action === 'delete') {
                        await requestComponentPreset(endpoint, 'DELETE');
                        optionCardGridPresets = optionCardGridPresets.filter(preset => String(preset.id) !== id);
                        refreshOptionCardGridPresetPanels(panel, '');
                        message('Preset deleted.');
                    } else {
                        const preset = await requestComponentPreset(action === 'save' ? optionCardGridPresetsUrl : endpoint,
                            action === 'save' ? 'POST' : 'PUT', {
                                name: presetName || selected.name,
                                content: collectOptionCardGridData(blockId),
                            });
                        optionCardGridPresets = optionCardGridPresets.filter(item => item.id !== preset.id);
                        optionCardGridPresets.push({id: preset.id, name: preset.name});
                        refreshOptionCardGridPresetPanels(panel, String(preset.id));
                        name.value = '';
                        message('Preset saved. Available in other OptionCardGrid blocks.');
                    }
                } catch (error) {
                    message(error.message, true);
                } finally {
                    panel.removeAttribute('aria-busy');
                    syncOptionCardGridPresetControls(panel);
                }
            });
        }

        let optionTabCounter = 1;
        function optionCardGridPriceWithTax(value)
        {
            const symbols = {'＋': '+', '－': '-', '，': ',', '￥': '¥', '（': '(', '）': ')', '　': ' '};
            const price = String(value ?? '')
                .replace(/[０-９]/g, digit => String(digit.charCodeAt(0) - 0xFF10))
                .replace(/[＋－，￥（）　]/g, symbol => symbols[symbol])
                .trim();
            const match = price.match(/^([+-]?)\s*¥?\s*([0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)\s*円?\s*(?:\(税抜\))?$/u);
            if (!match) return '';

            const digits = match[2].replaceAll(',', '');
            if (digits.length > 12) return '';
            const base = Number(match[1] + digits);
            const withTax = base + Math.floor(base / 10);
            return (withTax >= 0 ? '+' : '') + withTax.toLocaleString('ja-JP') + '円';
        }

        function generateOptionTabId()
        {
            return 'tab_' + Date.now() + '_' + (optionTabCounter++);
        }

        function normalizeOptionCardGridContent(content)
        {
            const defaultTabs = [
                {
                    id: 'tab_attachment',
                    title: 'アタッチメント',
                    type: 'parts',
                    banner_image_url: '/products/images/accessories.webp',
                    banner_link_url: '/products/rubberkeyholder/#part_keyholder',
                    items: [
                        { image_url: '/products/images/HM_part1.webp', title: '通常松葉+カニカン', price: '+0円', zoom_url: '/products/images/HM_part1.webp' },
                        { image_url: '/products/images/HM_part2.webp', title: 'ゴム松葉+カニカン', price: '+0円', zoom_url: '/products/images/HM_part2.webp' },
                        { image_url: '/products/images/HM_part14.webp', title: 'ボールチェーンシルバー', price: '+0円', zoom_url: '/products/images/HM_part14.webp' },
                        { image_url: '/products/images/HM_part3.webp', title: '通常松葉+カニカン+スマホプラグ', price: '+10円', zoom_url: '/products/images/HM_part3.webp' },
                        { image_url: '/products/images/HM_part9.webp', title: 'ボールチェーン黄色', price: '+10円', zoom_url: '/products/images/HM_part9.webp' },
                        { image_url: '/products/images/HM_part10.webp', title: 'ボールチェーン赤色', price: '+10円', zoom_url: '/products/images/HM_part10.webp' },
                        { image_url: '/products/images/HM_part11.webp', title: 'ボールチェーン青色', price: '+10円', zoom_url: '/products/images/HM_part11.webp' },
                        { image_url: '/products/images/HM_part12.webp', title: 'ボールチェーンピンク色', price: '+10円', zoom_url: '/products/images/HM_part12.webp' },
                        { image_url: '/products/images/HM_part13.webp', title: 'ボールチェーン緑色', price: '+10円', zoom_url: '/products/images/HM_part13.webp' }
                    ]
                },
                {
                    id: 'tab_processing',
                    title: '加工方法',
                    type: 'cards',
                    items: [
                        {
                            image_url: '/products/images/rubberstrap/v2/rubber_guide02.webp',
                            title: 'ぷっくり凹凸タイプ・フラットタイプ',
                            description: 'あなたのデザインを最高のラバーキーホルダーに！キャラクターに最適な「ぷっくり凹凸タイプ」や、ドット絵・ロゴ向きの「フラットタイプ」が選べます。',
                            link_text: '詳細はこちら',
                            link_url: '/lp/rubber-guide-structure.php'
                        },
                        {
                            image_url: '/products/images/rubberstrap/v2/rubber_guide07.webp',
                            title: '特殊加工',
                            description: '曲面加工や貼り合わせ半立体、貫通穴（中抜き）加工などの特殊加工もご用意！デザインをより活かす特別なラバーストラップを製作できます。',
                            link_text: '詳細はこちら',
                            link_url: '/lp/rubber-guide-structure.php?sec=special_processing'
                        }
                    ]
                },
                {
                    id: 'tab_options',
                    title: 'オプション',
                    type: 'cards',
                    items: [
                        {
                            image_url: '/products/images/rubberstrap/v2/rubber_strap_protect.webp',
                            title: '汚れ防止加工オプション',
                            description: '業界唯一の汚れ防止加工オプションをご用意！あなたの大切なラバーストラップをキレイに保ちます。',
                            link_text: '詳細はこちら',
                            link_url: 'https://hotmobily.jp/faq/details/rubberstrap/q4'
                        },
                        {
                            image_url: '/products/images/rubberstrap/v2/rubberstrap_special.webp',
                            title: '特殊素材',
                            description: '金銀、蓄光、ラメ、蛍光、半透明素材の5種の特殊素材をご用意！',
                            link_text: '詳細はこちら',
                            link_url: '/lp/rubber-guide-special.php'
                        },
                        {
                            image_url: '/products/images/rubberstrap/v2/rubber_guide11.webp',
                            title: 'データ作成代行サービス',
                            description: '入稿データをご自身で作成するのが難しい方は、データ作成代行サービスをぜひご利用ください。',
                            link_text: '詳細はこちら',
                            link_url: '/lp/rubber-guide-data.php'
                        },
                        {
                            image_url: '/products/images/rubberstrap/v2/daishi_rubberstrap.webp',
                            title: '台紙封入サービス',
                            description: '台紙封入サービスをご用意しております。当店のテンプレートデザイン、またはお客様のオリジナルデザインの台紙を封入します。',
                            link_text: '詳細はこちら',
                            link_url: 'https://hotmobily.jp/products/daishi.html'
                        }
                    ]
                }
            ];

            let tabs = null;
            if (Array.isArray(content.tabs) && content.tabs.length > 0) {
                tabs = content.tabs.map((tab, idx) => ({
                    id: tab.id || ('tab_' + idx),
                    title: String(tab.title ?? ('Tab ' + (idx + 1))),
                    type: tab.type === 'parts' ? 'parts' : 'cards',
                    banner_image_url: String(tab.banner_image_url ?? ''),
                    banner_link_url: String(tab.banner_link_url ?? ''),
                    items: Array.isArray(tab.items) ? tab.items.map(item => ({
                        image_url: String(item.image_url ?? ''),
                        title: String(item.title ?? ''),
                        price: String(item.price ?? ''),
                        zoom_url: String(item.zoom_url ?? ''),
                        description: String(item.description ?? ''),
                        link_text: String(item.link_text ?? ''),
                        link_url: String(item.link_url ?? '')
                    })) : []
                }));
            } else {
                tabs = JSON.parse(JSON.stringify(defaultTabs));
            }

            return {
                title: String(content.title ?? 'アタッチメント・加工・オプション'),
                intro: String(content.intro ?? '当店ラバーストラップのアタッチメント・加工・オプションのご紹介です。'),
                activeTabIndex: 0,
                tabs: tabs
            };
        }

        async function uploadSingleImageFile(file)
        {
            validateImageFile(file);

            const formData = new FormData();
            formData.append('image', file);

            const response = await fetch(
                `${contentApiBase}/${productId}/images`,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: formData,
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result?.message || 'Upload failed');
            }

            return result?.data?.url || result?.url;
        }

        function optionCardGridEditor(block, content)
        {
            const data = normalizeOptionCardGridContent(content);
            optionCardGridStore.set(block.id, data);

            return `
                <div class="option-card-grid-container" data-option-grid-block="${block.id}">
                    ${renderOptionCardGridPresets()}
                    <div data-option-grid-fields>${renderOptionCardGridInner(block.id, data)}</div>
                </div>
            `;
        }

        function renderOptionCardGridInner(blockId, data)
        {
            const activeIndex = Math.min(Math.max(0, data.activeTabIndex || 0), Math.max(0, data.tabs.length - 1));
            data.activeTabIndex = activeIndex;
            const activeTab = data.tabs[activeIndex] || null;

            return `
                <div class="card mb-3 border-0 bg-transparent">
                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark">Section Title</label>
                        <input type="text" class="form-control option-grid-title-field" data-block-id="${blockId}" value="${escapeHtml(data.title)}" placeholder="アタッチメント・加工・オプション">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Intro Description</label>
                        <textarea class="form-control option-grid-intro-field" data-block-id="${blockId}" rows="2" placeholder="当店ラバーストラップのアタッチメント・加工・オプションのご紹介です。">${escapeHtml(data.intro)}</textarea>
                    </div>

                    <!-- Tabs Management Bar -->
                    <div class="option-grid-nav-wrapper p-3 bg-white rounded border shadow-sm mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold mb-0 text-dark">
                                <i class="fas fa-folder-open text-warning mr-1"></i> Tabs List (${data.tabs.length} Tabs)
                            </label>
                            <button type="button" class="btn btn-sm btn-success font-weight-bold btn-add-option-tab" data-block-id="${blockId}">
                                <i class="fas fa-plus mr-1"></i> + Add Tab
                            </button>
                        </div>

                        <div class="option-grid-tab-pills">
                            ${data.tabs.map((tab, idx) => `
                                <button type="button" class="btn btn-sm ${idx === activeIndex ? 'btn-warning shadow-sm font-weight-bold' : 'btn-outline-secondary'} btn-switch-option-tab" data-block-id="${blockId}" data-tab-index="${idx}">
                                    <span class="mr-1">${idx + 1}. ${escapeHtml(tab.title || 'Untitled')}</span>
                                    <span class="badge ${tab.type === 'parts' ? 'badge-success' : 'badge-primary'}">${tab.type === 'parts' ? 'Parts' : 'Card Info'}</span>
                                    <span class="badge badge-light border ml-1">${(tab.items || []).length}</span>
                                </button>
                            `).join('')}
                        </div>
                    </div>

                    <!-- Active Tab Settings & Items -->
                    ${activeTab ? renderActiveTabPanel(blockId, activeTab, activeIndex, data.tabs.length) : '<div class="alert alert-info">No tabs created. Click "+ Add Tab" to get started.</div>'}
                </div>
            `;
        }

        function renderActiveTabPanel(blockId, tab, tabIndex, totalTabs)
        {
            const isParts = tab.type === 'parts';

            return `
                <div class="card shadow-sm border-warning">
                    <div class="card-header bg-warning-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px; flex: 1; min-width: 260px;">
                            <span class="badge badge-dark">Tab #${tabIndex + 1}</span>
                            <div class="input-group input-group-sm" style="max-width: 250px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold">Tab Name:</span>
                                </div>
                                <input type="text" class="form-control option-tab-title-edit" data-block-id="${blockId}" data-tab-index="${tabIndex}" value="${escapeHtml(tab.title)}" placeholder="Tab Title">
                            </div>

                            <div class="input-group input-group-sm" style="max-width: 290px;">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold">Type:</span>
                                </div>
                                <select class="form-control option-tab-type-edit" data-block-id="${blockId}" data-tab-index="${tabIndex}">
                                    <option value="parts" ${isParts ? 'selected' : ''}>📦 Parts Grid (images, prices, zoom images)</option>
                                    <option value="cards" ${!isParts ? 'selected' : ''}>🗂️ Card Info (images, descriptions, links)</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-move-tab" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-direction="up" ${tabIndex === 0 ? 'disabled' : ''} title="Move up">
                                <i class="fas fa-arrow-up"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-move-tab" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-direction="down" ${tabIndex === totalTabs - 1 ? 'disabled' : ''} title="Move down">
                                <i class="fas fa-arrow-down"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete-tab" data-block-id="${blockId}" data-tab-index="${tabIndex}" ${totalTabs <= 1 ? 'disabled' : ''} title="Delete this tab">
                                <i class="fas fa-trash-alt mr-1"></i> Delete Tab
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-3 bg-white">
                        ${isParts
                            ? renderPartsTabEditor(blockId, tab, tabIndex)
                            : renderCardsTabEditor(blockId, tab, tabIndex)
                        }
                    </div>
                </div>
            `;
        }

        function renderPartsTabEditor(blockId, tab, tabIndex)
        {
            const items = tab.items || [];

            return `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 font-weight-bold text-success">
                        <i class="fas fa-cubes mr-1"></i> Parts Items (${items.length} items)
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-success font-weight-bold btn-add-part-item" data-block-id="${blockId}" data-tab-index="${tabIndex}">
                        <i class="fas fa-plus mr-1"></i> + Add Part
                    </button>
                </div>

                <div class="row option-parts-grid-admin">
                    ${items.map((item, itemIdx) => `
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="card h-100 border shadow-none bg-light option-part-item-card">
                                <div class="card-body p-2 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge badge-secondary">#${itemIdx + 1}</span>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-delete-part-item" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" title="Delete part">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>

                                    <div class="text-center mb-2 bg-white p-1 border rounded" style="height: 70px; display: flex; align-items: center; justify-content: center;">
                                        <img src="${escapeHtml(item.image_url || '/products/images/HM_part1.webp')}" class="img-fluid part-img-preview" style="max-height: 60px; object-fit: contain;" onerror="this.src='/products/images/HM_part1.webp'">
                                    </div>

                                    <div class="form-group mb-1">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="small text-muted mb-0 font-weight-bold">Image URL / Path:</label>
                                            <span class="small font-weight-bold part-upload-status" style="font-size: 11px;"></span>
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-sm part-field-image" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.image_url)}" placeholder="/products/images/HM_part1.webp">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-primary btn-upload-part-img" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" title="Upload image">
                                                    <i class="fas fa-upload mr-1"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                        <input type="file" class="d-none part-file-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                                    </div>

                                    <div class="form-group mb-1">
                                        <label class="small text-muted mb-0 font-weight-bold">Product Title:</label>
                                        <input type="text" class="form-control form-control-sm part-field-title" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.title)}" placeholder="通常松葉+カニカン">
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group col-sm-6 mb-1">
                                            <label class="small text-muted mb-0 font-weight-bold">Price before tax (JPY)</label>
                                            <input type="text" class="form-control form-control-sm part-field-price" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.price)}" placeholder="10 or +10円" aria-label="Price before tax">
                                        </div>
                                        <div class="form-group col-sm-6 mb-1">
                                            <label class="small text-muted mb-0 font-weight-bold">Price including 10% tax</label>
                                            <input type="text" class="form-control form-control-sm part-field-price-with-tax" value="${escapeHtml(optionCardGridPriceWithTax(item.price))}" placeholder="—" readonly aria-label="Price including 10% tax">
                                        </div>
                                    </div>

                                    <div class="form-group mb-1">
                                        <label class="small text-muted mb-0 font-weight-bold">Description:</label>
                                        <textarea class="form-control form-control-sm part-field-description" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" rows="3" placeholder="Enter part details...">${escapeHtml(item.description ?? '')}</textarea>
                                    </div>

                                    <div class="form-group mb-0 mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="small text-muted mb-0 font-weight-bold">Zoom Image URL:</label>
                                            <span class="small font-weight-bold part-zoom-upload-status" style="font-size: 11px;"></span>
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-sm part-field-zoom" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.zoom_url || item.image_url)}" placeholder="Leave blank to use the main image">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary btn-upload-zoom-img" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" title="Upload zoom image">
                                                    <i class="fas fa-upload mr-1"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                        <input type="file" class="d-none part-zoom-file-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>

                <!-- Bottom Banner Section for Parts Tab -->
                <div class="card mt-3 border-secondary bg-white">
                    <div class="card-header py-1 px-3 bg-light d-flex justify-content-between align-items-center">
                        <small class="font-weight-bold text-muted">
                            <i class="fas fa-image mr-1"></i> Bottom Banner (Optional)
                        </small>
                    </div>
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="small font-weight-bold text-muted mb-0">Banner Image URL:</label>
                                    <span class="small font-weight-bold banner-upload-status" style="font-size: 11px;"></span>
                                </div>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm part-banner-image-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" value="${escapeHtml(tab.banner_image_url)}" placeholder="/products/images/accessories.webp">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary btn-upload-banner-img" data-block-id="${blockId}" data-tab-index="${tabIndex}" title="Upload banner">
                                            <i class="fas fa-upload mr-1"></i> Upload
                                        </button>
                                    </div>
                                </div>
                                <input type="file" class="d-none banner-file-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="small font-weight-bold text-muted">Banner Link URL:</label>
                                <input type="text" class="form-control form-control-sm part-banner-link-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" value="${escapeHtml(tab.banner_link_url)}" placeholder="/products/rubberkeyholder/#part_keyholder">
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderCardsTabEditor(blockId, tab, tabIndex)
        {
            const items = tab.items || [];

            return `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 font-weight-bold text-primary">
                        <i class="fas fa-id-card mr-1"></i> Card Info Items (${items.length} items)
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold btn-add-card-item" data-block-id="${blockId}" data-tab-index="${tabIndex}">
                        <i class="fas fa-plus mr-1"></i> + Add Card
                    </button>
                </div>

                <div class="option-cards-list-admin">
                    ${items.map((item, itemIdx) => `
                        <div class="card mb-3 border shadow-none bg-light option-card-item-card">
                            <div class="card-header py-1 px-3 bg-white d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold small text-dark">
                                    <i class="fas fa-file-alt mr-1 text-primary"></i> Card #${itemIdx + 1} ${item.title ? '— ' + escapeHtml(item.title) : ''}
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-card-item" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" title="Delete this card">
                                    <i class="fas fa-times mr-1"></i> Delete Card
                                </button>
                            </div>
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-md-4 text-center mb-2">
                                        <div class="bg-white p-2 border rounded mb-2" style="height: 120px; display: flex; align-items: center; justify-content: center;">
                                            <img src="${escapeHtml(item.image_url || '/products/images/rubberstrap/v2/rubber_guide02.webp')}" class="img-fluid rounded card-img-preview" style="max-height: 110px; object-fit: contain;" onerror="this.src='/products/images/rubberstrap/v2/rubber_guide02.webp'">
                                        </div>
                                        <div class="form-group mb-0 text-left">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="small text-muted font-weight-bold mb-0">Card Image URL:</label>
                                                <span class="small font-weight-bold card-upload-status" style="font-size: 11px;"></span>
                                            </div>
                                            <div class="input-group input-group-sm">
                                                <input type="text" class="form-control form-control-sm card-field-image" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.image_url)}" placeholder="/products/images/rubberstrap/v2/rubber_guide02.webp">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-primary btn-upload-card-img" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" title="Upload card image">
                                                        <i class="fas fa-upload mr-1"></i> Upload
                                                    </button>
                                                </div>
                                            </div>
                                            <input type="file" class="d-none card-file-input" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-group mb-2">
                                            <label class="small text-muted font-weight-bold mb-1">Card Title:</label>
                                            <input type="text" class="form-control form-control-sm card-field-title" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.title)}" placeholder="ぷっくり凹凸タイプ・フラットタイプ">
                                        </div>

                                        <div class="form-group mb-2">
                                            <label class="small text-muted font-weight-bold mb-1">Description:</label>
                                            <textarea class="form-control form-control-sm card-field-desc" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" rows="3" placeholder="Enter features or details...">${escapeHtml(item.description)}</textarea>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-5 mb-2">
                                                <label class="small text-muted font-weight-bold mb-1">Link Text:</label>
                                                <input type="text" class="form-control form-control-sm card-field-link-text" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.link_text || '詳細はこちら')}" placeholder="詳細はこちら">
                                            </div>
                                            <div class="col-md-7 mb-2">
                                                <label class="small text-muted font-weight-bold mb-1">Link URL (URL or #block-id):</label>
                                                <input type="text" class="form-control form-control-sm card-field-link-url" data-block-id="${blockId}" data-tab-index="${tabIndex}" data-item-index="${itemIdx}" value="${escapeHtml(item.link_url)}" placeholder="/lp/... or #block-id">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        function rerenderOptionCardGrid(blockId)
        {
            const container = document.querySelector(`.option-card-grid-container[data-option-grid-block="${blockId}"]`);
            if (!container) return;
            const data = optionCardGridStore.get(blockId);
            container.querySelector('[data-option-grid-fields]').innerHTML = renderOptionCardGridInner(blockId, data);
            bindOptionCardGridEvents(container, blockId);
            bindLinkUrlPickers();
        }

        function bindOptionCardGridEvents(container, blockId)
        {
            const data = optionCardGridStore.get(blockId);
            if (!data) return;

            // Section title & intro sync
            const titleInput = container.querySelector(`.option-grid-title-field[data-block-id="${blockId}"]`);
            if (titleInput) {
                titleInput.addEventListener('input', function () {
                    data.title = this.value;
                });
            }

            const introInput = container.querySelector(`.option-grid-intro-field[data-block-id="${blockId}"]`);
            if (introInput) {
                introInput.addEventListener('input', function () {
                    data.intro = this.value;
                });
            }

            // Switch tab
            container.querySelectorAll('.btn-switch-option-tab').forEach(btn => {
                btn.addEventListener('click', function () {
                    const idx = Number(this.dataset.tabIndex);
                    data.activeTabIndex = idx;
                    rerenderOptionCardGrid(blockId);
                });
            });

            // Add Tab
            const addTabBtn = container.querySelector('.btn-add-option-tab');
            if (addTabBtn) {
                addTabBtn.addEventListener('click', function () {
                    const newIdx = data.tabs.length + 1;
                    data.tabs.push({
                        id: generateOptionTabId(),
                        title: 'Tab ' + newIdx,
                        type: 'cards',
                        banner_image_url: '',
                        banner_link_url: '',
                        items: [
                            {
                                image_url: '',
                                title: 'Card 1',
                                description: '',
                                link_text: '詳細はこちら',
                                link_url: ''
                            }
                        ]
                    });
                    data.activeTabIndex = data.tabs.length - 1;
                    rerenderOptionCardGrid(blockId);
                });
            }

            // Delete Tab
            const delTabBtn = container.querySelector('.btn-delete-tab');
            if (delTabBtn) {
                delTabBtn.addEventListener('click', function () {
                    const idx = Number(this.dataset.tabIndex);
                    if (data.tabs.length <= 1) return;
                    if (!confirm(`Delete tab "${data.tabs[idx]?.title || ''}"?`)) return;

                    data.tabs.splice(idx, 1);
                    data.activeTabIndex = Math.max(0, idx - 1);
                    rerenderOptionCardGrid(blockId);
                });
            }

            // Move Tab
            container.querySelectorAll('.btn-move-tab').forEach(btn => {
                btn.addEventListener('click', function () {
                    const idx = Number(this.dataset.tabIndex);
                    const dir = this.dataset.direction;
                    const targetIdx = dir === 'up' ? idx - 1 : idx + 1;
                    if (targetIdx < 0 || targetIdx >= data.tabs.length) return;

                    const temp = data.tabs[idx];
                    data.tabs[idx] = data.tabs[targetIdx];
                    data.tabs[targetIdx] = temp;
                    data.activeTabIndex = targetIdx;
                    rerenderOptionCardGrid(blockId);
                });
            });

            // Tab Title Edit
            const tabTitleInput = container.querySelector('.option-tab-title-edit');
            if (tabTitleInput) {
                tabTitleInput.addEventListener('input', function () {
                    const idx = Number(this.dataset.tabIndex);
                    if (data.tabs[idx]) {
                        data.tabs[idx].title = this.value;
                    }
                });
            }

            // Tab Type Edit
            const tabTypeSelect = container.querySelector('.option-tab-type-edit');
            if (tabTypeSelect) {
                tabTypeSelect.addEventListener('change', function () {
                    const idx = Number(this.dataset.tabIndex);
                    const newType = this.value;
                    if (data.tabs[idx]) {
                        data.tabs[idx].type = newType;
                        if (newType === 'parts' && (!data.tabs[idx].items || data.tabs[idx].items.length === 0)) {
                            data.tabs[idx].items = [{ image_url: '', title: '', price: '+0円', zoom_url: '' }];
                        } else if (newType === 'cards' && (!data.tabs[idx].items || data.tabs[idx].items.length === 0)) {
                            data.tabs[idx].items = [{ image_url: '', title: '', description: '', link_text: '詳細はこちら', link_url: '' }];
                        }
                    }
                    rerenderOptionCardGrid(blockId);
                });
            }

            // Add Part Item
            const addPartBtn = container.querySelector('.btn-add-part-item');
            if (addPartBtn) {
                addPartBtn.addEventListener('click', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    if (!data.tabs[tabIdx].items) data.tabs[tabIdx].items = [];
                    data.tabs[tabIdx].items.push({
                        image_url: '',
                        title: '',
                        price: '+0円',
                        zoom_url: ''
                    });
                    rerenderOptionCardGrid(blockId);
                });
            }

            // Delete Part Item
            container.querySelectorAll('.btn-delete-part-item').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items) {
                        data.tabs[tabIdx].items.splice(itemIdx, 1);
                        rerenderOptionCardGrid(blockId);
                    }
                });
            });

            // Part Item Fields
            container.querySelectorAll('.part-field-image').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].image_url = this.value;
                        const card = this.closest('.option-part-item-card');
                        const img = card?.querySelector('.part-img-preview');
                        if (img) img.src = this.value || '/products/images/HM_part1.webp';
                    }
                });
            });

            container.querySelectorAll('.part-field-title').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].title = this.value;
                    }
                });
            });

            container.querySelectorAll('.part-field-price').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].price = this.value;
                        this.closest('.form-row').querySelector('.part-field-price-with-tax').value = optionCardGridPriceWithTax(this.value);
                    }
                });
            });

            container.querySelectorAll('.part-field-description').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].description = this.value;
                    }
                });
            });

            container.querySelectorAll('.part-field-zoom').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].zoom_url = this.value;
                    }
                });
            });

            // Banner inputs
            const bannerImgInput = container.querySelector('.part-banner-image-input');
            if (bannerImgInput) {
                bannerImgInput.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    if (data.tabs[tabIdx]) {
                        data.tabs[tabIdx].banner_image_url = this.value;
                    }
                });
            }

            const bannerLinkInput = container.querySelector('.part-banner-link-input');
            if (bannerLinkInput) {
                bannerLinkInput.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    if (data.tabs[tabIdx]) {
                        data.tabs[tabIdx].banner_link_url = this.value;
                    }
                });
            }

            // Add Card Item
            const addCardBtn = container.querySelector('.btn-add-card-item');
            if (addCardBtn) {
                addCardBtn.addEventListener('click', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    if (!data.tabs[tabIdx].items) data.tabs[tabIdx].items = [];
                    data.tabs[tabIdx].items.push({
                        image_url: '',
                        title: '',
                        description: '',
                        link_text: '詳細はこちら',
                        link_url: ''
                    });
                    rerenderOptionCardGrid(blockId);
                });
            }

            // Delete Card Item
            container.querySelectorAll('.btn-delete-card-item').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items) {
                        data.tabs[tabIdx].items.splice(itemIdx, 1);
                        rerenderOptionCardGrid(blockId);
                    }
                });
            });

            // Card Item Fields
            container.querySelectorAll('.card-field-image').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].image_url = this.value;
                        const card = this.closest('.option-card-item-card');
                        const img = card?.querySelector('.card-img-preview');
                        if (img) img.src = this.value || '/products/images/rubberstrap/v2/rubber_guide02.webp';
                    }
                });
            });

            container.querySelectorAll('.card-field-title').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].title = this.value;
                    }
                });
            });

            container.querySelectorAll('.card-field-desc').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].description = this.value;
                    }
                });
            });

            container.querySelectorAll('.card-field-link-text').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].link_text = this.value;
                    }
                });
            });

            container.querySelectorAll('.card-field-link-url').forEach(input => {
                input.addEventListener('input', function () {
                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                        data.tabs[tabIdx].items[itemIdx].link_url = this.value;
                    }
                });
            });

            // Upload Part Image
            container.querySelectorAll('.btn-upload-part-img').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = this.dataset.tabIndex;
                    const itemIdx = this.dataset.itemIndex;
                    const fileInput = container.querySelector(`.part-file-input[data-tab-index="${tabIdx}"][data-item-index="${itemIdx}"]`);
                    fileInput?.click();
                });
            });

            container.querySelectorAll('.part-file-input').forEach(input => {
                input.addEventListener('change', async function () {
                    const file = this.files?.[0];
                    if (!file) return;

                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    const card = this.closest('.option-part-item-card');
                    const status = card?.querySelector('.part-upload-status');
                    const btn = card?.querySelector('.btn-upload-part-img');

                    try {
                        if (status) {
                            status.className = 'small font-weight-bold part-upload-status text-warning';
                            status.textContent = '⏳ Uploading...';
                        }
                        if (btn) btn.disabled = true;

                        const url = await uploadSingleImageFile(file);

                        if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                            data.tabs[tabIdx].items[itemIdx].image_url = url;
                            if (!data.tabs[tabIdx].items[itemIdx].zoom_url) {
                                data.tabs[tabIdx].items[itemIdx].zoom_url = url;
                                const zoomInput = card?.querySelector('.part-field-zoom');
                                if (zoomInput) zoomInput.value = url;
                            }
                        }

                        const textInput = card?.querySelector('.part-field-image');
                        if (textInput) textInput.value = url;

                        const img = card?.querySelector('.part-img-preview');
                        if (img) img.src = url;

                        if (status) {
                            status.className = 'small font-weight-bold part-upload-status text-success';
                            status.textContent = '✓ Uploaded';
                            setTimeout(() => { if (status && status.textContent === '✓ Uploaded') status.textContent = ''; }, 3000);
                        }
                    } catch (err) {
                        alert(err?.message || 'Upload failed');
                        if (status) {
                            status.className = 'small font-weight-bold part-upload-status text-danger';
                            status.textContent = '❌ Upload failed';
                        }
                    } finally {
                        if (btn) btn.disabled = false;
                        this.value = '';
                    }
                });
            });

            // Upload Zoom Image
            container.querySelectorAll('.btn-upload-zoom-img').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = this.dataset.tabIndex;
                    const itemIdx = this.dataset.itemIndex;
                    const fileInput = container.querySelector(`.part-zoom-file-input[data-tab-index="${tabIdx}"][data-item-index="${itemIdx}"]`);
                    fileInput?.click();
                });
            });

            container.querySelectorAll('.part-zoom-file-input').forEach(input => {
                input.addEventListener('change', async function () {
                    const file = this.files?.[0];
                    if (!file) return;

                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    const card = this.closest('.option-part-item-card');
                    const status = card?.querySelector('.part-zoom-upload-status');
                    const btn = card?.querySelector('.btn-upload-zoom-img');

                    try {
                        if (status) {
                            status.className = 'small font-weight-bold part-zoom-upload-status text-warning';
                            status.textContent = '⏳ Uploading...';
                        }
                        if (btn) btn.disabled = true;

                        const url = await uploadSingleImageFile(file);

                        if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                            data.tabs[tabIdx].items[itemIdx].zoom_url = url;
                        }

                        const zoomInput = card?.querySelector('.part-field-zoom');
                        if (zoomInput) zoomInput.value = url;

                        if (status) {
                            status.className = 'small font-weight-bold part-zoom-upload-status text-success';
                            status.textContent = '✓ Uploaded';
                            setTimeout(() => { if (status && status.textContent === '✓ Uploaded') status.textContent = ''; }, 3000);
                        }
                    } catch (err) {
                        alert(err?.message || 'Upload failed');
                        if (status) {
                            status.className = 'small font-weight-bold part-zoom-upload-status text-danger';
                            status.textContent = '❌ Upload failed';
                        }
                    } finally {
                        if (btn) btn.disabled = false;
                        this.value = '';
                    }
                });
            });

            // Upload Banner Image
            container.querySelectorAll('.btn-upload-banner-img').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = this.dataset.tabIndex;
                    const fileInput = container.querySelector(`.banner-file-input[data-tab-index="${tabIdx}"]`);
                    fileInput?.click();
                });
            });

            container.querySelectorAll('.banner-file-input').forEach(input => {
                input.addEventListener('change', async function () {
                    const file = this.files?.[0];
                    if (!file) return;

                    const tabIdx = Number(this.dataset.tabIndex);
                    const parent = this.closest('.col-md-6') || this.parentElement;
                    const status = parent?.querySelector('.banner-upload-status');
                    const btn = parent?.querySelector('.btn-upload-banner-img');

                    try {
                        if (status) {
                            status.className = 'small font-weight-bold banner-upload-status text-warning';
                            status.textContent = '⏳ Uploading...';
                        }
                        if (btn) btn.disabled = true;

                        const url = await uploadSingleImageFile(file);

                        if (data.tabs[tabIdx]) {
                            data.tabs[tabIdx].banner_image_url = url;
                        }

                        const bannerInput = container.querySelector('.part-banner-image-input');
                        if (bannerInput) bannerInput.value = url;

                        if (status) {
                            status.className = 'small font-weight-bold banner-upload-status text-success';
                            status.textContent = '✓ Uploaded';
                            setTimeout(() => { if (status && status.textContent === '✓ Uploaded') status.textContent = ''; }, 3000);
                        }
                    } catch (err) {
                        alert(err?.message || 'Upload failed');
                        if (status) {
                            status.className = 'small font-weight-bold banner-upload-status text-danger';
                            status.textContent = '❌ Upload failed';
                        }
                    } finally {
                        if (btn) btn.disabled = false;
                        this.value = '';
                    }
                });
            });

            // Upload Card Image
            container.querySelectorAll('.btn-upload-card-img').forEach(btn => {
                btn.addEventListener('click', function () {
                    const tabIdx = this.dataset.tabIndex;
                    const itemIdx = this.dataset.itemIndex;
                    const fileInput = container.querySelector(`.card-file-input[data-tab-index="${tabIdx}"][data-item-index="${itemIdx}"]`);
                    fileInput?.click();
                });
            });

            container.querySelectorAll('.card-file-input').forEach(input => {
                input.addEventListener('change', async function () {
                    const file = this.files?.[0];
                    if (!file) return;

                    const tabIdx = Number(this.dataset.tabIndex);
                    const itemIdx = Number(this.dataset.itemIndex);
                    const card = this.closest('.option-card-item-card');
                    const status = card?.querySelector('.card-upload-status');
                    const btn = card?.querySelector('.btn-upload-card-img');

                    try {
                        if (status) {
                            status.className = 'small font-weight-bold card-upload-status text-warning';
                            status.textContent = '⏳ Uploading...';
                        }
                        if (btn) btn.disabled = true;

                        const url = await uploadSingleImageFile(file);

                        if (data.tabs[tabIdx]?.items?.[itemIdx]) {
                            data.tabs[tabIdx].items[itemIdx].image_url = url;
                        }

                        const textInput = card?.querySelector('.card-field-image');
                        if (textInput) textInput.value = url;

                        const img = card?.querySelector('.card-img-preview');
                        if (img) img.src = url;

                        if (status) {
                            status.className = 'small font-weight-bold card-upload-status text-success';
                            status.textContent = '✓ Uploaded';
                            setTimeout(() => { if (status && status.textContent === '✓ Uploaded') status.textContent = ''; }, 3000);
                        }
                    } catch (err) {
                        alert(err?.message || 'Upload failed');
                        if (status) {
                            status.className = 'small font-weight-bold card-upload-status text-danger';
                            status.textContent = '❌ Upload failed';
                        }
                    } finally {
                        if (btn) btn.disabled = false;
                        this.value = '';
                    }
                });
            });
        }

        function bindOptionCardGridEditors()
        {
            document
                .querySelectorAll(
                    '.option-card-grid-container'
                )
                .forEach(
                    function (container) {

                        const blockId =
                            container.dataset
                                .optionGridBlock;

                        if (blockId) {
                            bindOptionCardGridEvents(container, blockId);
                            bindOptionCardGridPresets(container, blockId);
                        }

                    }
                );
        }

        function collectOptionCardGridData(blockId)
        {
            const data = optionCardGridStore.get(blockId) ?? normalizeOptionCardGridContent({});

            const titleInput = document.querySelector(`.option-grid-title-field[data-block-id="${blockId}"]`);
            if (titleInput) {
                data.title = titleInput.value;
            }

            const introInput = document.querySelector(`.option-grid-intro-field[data-block-id="${blockId}"]`);
            if (introInput) {
                data.intro = introInput.value;
            }

            return {
                title: data.title,
                intro: data.intro,
                tabs: data.tabs
            };
        }


        /*
        |--------------------------------------------------------------------------
        | Text Link
        |--------------------------------------------------------------------------
        */

        function textLinkEditor(
            block,
            content
        )
        {
            const target =
                [
                    '_self',
                    '_blank',
                ].includes(
                    content.target
                )
                    ? content.target
                    : '_self';


            const textColor =
                normalizeHexColor(
                    content.text_color,
                    '#111111'
                );


            return `

                <div
                    class="text-link-editor"
                    data-text-link-block="${block.id}"
                >

                    ${window.TextLinkDownloadEditor.render(block.id, content)}
                    ${textInput(
                        block.id,
                        'text',
                        'Link Text',
                        content.text
                        ?? ''
                    )}


                    <div data-tld-normal>
                    ${linkUrlInput(
                        block.id,
                        'url',
                        'Link URL',
                        content.url
                        ?? ''
                    )}


                    </div>
                    <div class="form-group">

                        <label>
                            Text Color
                        </label>


                        <div class="flex-table-color-control">

                            <input
                                type="color"
                                class="
                                    form-control
                                    product-field
                                    text-link-color-input
                                "
                                data-block-id="${block.id}"
                                data-field="text_color"
                                value="${textColor}"
                            >

                            <code class="text-link-color-value">
                                ${textColor}
                            </code>

                        </div>

                    </div>


                    <div class="form-group mb-0" data-tld-normal>

                        <label>
                            Open Link
                        </label>


                        <select
                            class="
                                form-control
                                product-field
                            "
                            data-block-id="${block.id}"
                            data-field="target"
                        >

                            <option
                                value="_self"
                                ${
                                    target === '_self'
                                    ? 'selected'
                                    : ''
                                }
                            >
                                Same Window
                            </option>

                            <option
                                value="_blank"
                                ${
                                    target === '_blank'
                                    ? 'selected'
                                    : ''
                                }
                            >
                                New Tab
                            </option>

                        </select>

                    </div>


                    <div class="text-link-preview">

                        <small class="text-muted d-block mb-1">
                            Preview
                        </small>


                        <a href="#">

                            ${escapeHtml(
                                content.text
                                || 'Text Link Example'
                            )}

                        </a>

                    </div>

                </div>

            `;
        }


        function bindTextLinkEditors()
        {
            document
                .querySelectorAll(
                    '.text-link-editor'
                )
                .forEach(
                    function (editor) {

                        const blockId =
                            editor.dataset
                                .textLinkBlock;


                        const input =
                            editor.querySelector(
                                `[data-block-id="${blockId}"][data-field="text"]`
                            );


                        const preview =
                            editor.querySelector(
                                '.text-link-preview a'
                            );


                        const colorInput =
                            editor.querySelector(
                                `[data-block-id="${blockId}"][data-field="text_color"]`
                            );


                        const colorValue =
                            editor.querySelector(
                                '.text-link-color-value'
                            );


                        if (
                            !input
                            ||
                            !preview
                        ) {

                            return;

                        }


                        input.addEventListener(
                            'input',
                            function () {

                                preview.textContent =
                                    input.value
                                    ||
                                    'Text Link Example';

                            }
                        );


                        const applyTextColor =
                            function () {

                                const color =
                                    normalizeHexColor(
                                        colorInput
                                            ?.value,
                                        '#111111'
                                    );


                                preview.style.color =
                                    color;


                                if (
                                    colorValue
                                ) {

                                    colorValue.textContent =
                                        color;

                                }

                            };


                        applyTextColor();


                        if (
                            colorInput
                        ) {

                            colorInput.addEventListener(
                                'input',
                                applyTextColor
                            );

                        }


                        preview.addEventListener(
                            'click',
                            function (event) {

                                event.preventDefault();

                                const urlInput =
                                    editor.querySelector(
                                        `[data-block-id="${blockId}"][data-field="url"]`
                                    );

                                if (
                                    urlInput
                                    &&
                                    urlInput.value
                                ) {

                                    scrollToBlock(
                                        urlInput.value
                                    );

                                }

                            }
                        );

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Flexible Custom Table V2
        |--------------------------------------------------------------------------
        |
        | รองรับ:
        |
        | - จำนวน Cell ต่อ Row ไม่เท่ากัน
        | - Width %
        | - Row Span
        | - Background Color
        | - Text Color
        | - Text Align
        | - Vertical Align
        | - Bold
        | - Padding
        |
        */

        function flexibleTableEditor(
            block,
            content
        )
        {
            if (!customTablePresetStates.has(String(block.id))) {
                customTablePresetStates.set(String(block.id), {id:'', name:'', status:'', error:''});
            }
            const data =
                normalizeFlexibleTableContent(
                    content
                );


            return `

                <div
                    class="flex-table-editor"
                    data-flex-table-block="${block.id}"
                >

                    ${renderFlexibleTableInner(
                        block.id,
                        data
                    )}

                </div>

            `;
        }


        function renderCustomTablePresetPanel(blockId)
        {
            const state = customTablePresetStates.get(String(blockId)) || {id:'', name:'', status:'', error:''};

            return `
                <div class="custom-table-preset-panel border rounded p-3 mb-3" data-custom-table-preset-panel>
                    <strong>Reusable table presets</strong>
                    <div class="flex-table-topbar-actions mt-2">
                        <input class="form-control custom-table-preset-name" maxlength="150" placeholder="Preset name" aria-label="Custom Table preset name" value="${escapeHtml(state.name)}">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-custom-table-preset-action="save">Save as preset</button>
                    </div>
                    <div class="flex-table-topbar-actions mt-2">
                        <details class="custom-table-preset-picker">
                            <summary class="form-control">${escapeHtml(customTablePresetLabel(state))}</summary>
                            <div class="custom-table-preset-menu border rounded mt-1">
                                <div class="custom-table-preset-list" role="group" aria-label="Saved Custom Table presets">${renderCustomTablePresetOptions(state)}</div>
                                <div class="custom-table-preset-example" aria-live="polite">Hover over or focus a preset to preview it.</div>
                            </div>
                        </details>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-custom-table-preset-action="load" ${state.id ? '' : 'disabled'}>Load</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-custom-table-preset-action="update" ${state.id ? '' : 'disabled'}>Update</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-custom-table-preset-action="delete" ${state.id ? '' : 'disabled'}>Delete</button>
                    </div>
                    <small class="text-muted d-block mt-2">Presets include the title, description, business days settings, and all rows, cells, formatting, and values. Loading creates an independent copy for this table.</small>
                    <div class="small mt-1 text-success" data-custom-table-preset-status role="status" aria-live="polite">${escapeHtml(state.status)}</div>
                    <div class="small text-danger" data-custom-table-preset-error role="alert">${escapeHtml(state.error)}</div>
                </div>
            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Normalize Table
        |--------------------------------------------------------------------------
        */

        function flexibleTableSettings(content) {
            return {
                typography: content.typography === 'quantity_price' ? 'quantity_price' : 'default',
                description: String(content.description ?? ''),
                pin_first_column: Boolean(content.pin_first_column ?? false),
                calculate_shipping_dates: Boolean(content.calculate_shipping_dates ?? false),
                enable_business_days_switch: Boolean(content.enable_business_days_switch ?? false),
                business_days_label: String(content.business_days_label ?? '営業日数を表示'),
                business_days_group: String(content.business_days_group ?? '').trim(),
                show_business_days: Boolean(content.show_business_days ?? true),
            };
        }

        function normalizeFlexibleTableContent(
            content
        )
        {
            /*
             * Flexible Table V2
             */
            if (
                Array.isArray(
                    content.rows
                )
                &&
                content.rows.some(
                    row =>
                        row
                        &&
                        typeof row === 'object'
                        &&
                        !Array.isArray(
                            row
                        )
                        &&
                        Array.isArray(
                            row.cells
                        )
                )
            ) {

                return {
                    ...flexibleTableSettings(content),

                    title:
                        String(
                            content.title
                            ?? ''
                        ),

                    rows:
                        content.rows.map(
                            normalizeFlexibleTableRow
                        ),

                };

            }


            /*
             * Compatibility กับ Custom Table เก่า
             *
             * {
             *   headers: [],
             *   rows: [[], []]
             * }
             */
            const headers =
                Array.isArray(
                    content.headers
                )
                    ? content.headers
                    : [];


            const oldRows =
                Array.isArray(
                    content.rows
                )
                    ? content.rows.filter(
                        Array.isArray
                    )
                    : [];


            const rows =
                [];


            if (
                headers.length
            ) {

                rows.push(
                    makeFlexibleRowFromValues(
                        headers,
                        true
                    )
                );

            }


            oldRows.forEach(
                function (row) {

                    rows.push(
                        makeFlexibleRowFromValues(
                            row,
                            false
                        )
                    );

                }
            );


            /*
             * New empty table
             */
            if (
                rows.length === 0
            ) {

                rows.push({

                    id:
                        generateFlexRowId(),

                    height:
                        0,

                    background_color:
                        '',

                    cells: [

                        defaultFlexibleCell(
                            50
                        ),

                        defaultFlexibleCell(
                            50
                        ),

                    ],

                });

            }


            return {
                    ...flexibleTableSettings(content),

                title:
                    String(
                        content.title
                        ?? ''
                    ),

                rows:
                    rows,

            };
        }


        function normalizeFlexibleTableRow(
            row
        )
        {
            return {

                id:
                    String(
                        row?.id
                        ||
                        generateFlexRowId()
                    ),

                height:
                    normalizeFlexRowHeight(
                        row?.height
                        ?? 0
                    ),

                background_color:
                    normalizeOptionalHexColor(
                        row?.background_color
                        ?? ''
                    ),

                cells:
                    Array.isArray(
                        row?.cells
                    )
                        ? row.cells.map(
                            normalizeFlexibleTableCell
                        )
                        : [],

            };
        }


        function normalizeFlexibleTableCell(
            cell
        )
        {
            return {
                business_days: cell?.business_days === null || cell?.business_days === undefined ? '' : String(cell.business_days),
                calculate_shipping_date: Boolean(cell?.calculate_shipping_date ?? false),
                price_rule_id: String(cell?.price_rule_id || ''),
                price_quantity: String(cell?.price_quantity || ''),
                price_display_format: ['unit_inline', 'unit_two_lines', 'total_and_unit'].includes(cell?.price_display_format) ? cell.price_display_format : 'detailed',
                price_display_tax: cell?.price_display_tax === 'without_tax' ? 'without_tax' : 'with_tax',
                modal_image_url: String(cell?.modal_image_url ?? ''),
                modal_image_label: String(cell?.modal_image_label ?? ''),
                content_format: cell?.content_format === 'html' ? 'html' : 'plain',
                font_size: Number.isInteger(Number(cell?.font_size)) && Number(cell.font_size) >= 8 && Number(cell.font_size) <= 72
                    ? Number(cell.font_size) : null,

                id:
                    String(
                        cell?.id
                        ||
                        generateFlexCellId()
                    ),

                content:
                    String(
                        cell?.content
                        ?? ''
                    ),

                width:
                    normalizeFlexWidth(
                        cell?.width
                        ?? 100
                    ),

                rowspan:
                    normalizeFlexRowspan(
                        cell?.rowspan
                        ?? 1
                    ),

                background_color:
                    normalizeHexColor(
                        cell?.background_color,
                        '#ffffff'
                    ),

                text_color:
                    normalizeHexColor(
                        cell?.text_color,
                        '#000000'
                    ),

                align:
                    [
                        'left',
                        'center',
                        'right',
                    ].includes(
                        cell?.align
                    )
                        ? cell.align
                        : 'center',

                vertical_align:
                    [
                        'top',
                        'middle',
                        'bottom',
                    ].includes(
                        cell?.vertical_align
                    )
                        ? cell.vertical_align
                        : 'middle',

                font_weight: [400, 600, 700].includes(Number(cell?.font_weight))
                    ? Number(cell.font_weight) : (cell?.bold ? 700 : 400),

                padding:
                    normalizeFlexPadding(
                        cell?.padding
                        ?? 8
                    ),

            };
        }


        function defaultFlexibleCell(
            width = 100
        )
        {
            return {
                business_days: '',

                id:
                    generateFlexCellId(),

                content:
                    '',

                width:
                    normalizeFlexWidth(
                        width
                    ),

                rowspan:
                    1,

                background_color:
                    '#ffffff',

                text_color:
                    '#000000',

                align:
                    'center',

                vertical_align:
                    'middle',

                font_weight: 400,

                padding:
                    8,

            };
        }


        /*
        |--------------------------------------------------------------------------
        | Convert old table
        |--------------------------------------------------------------------------
        */

        function makeFlexibleRowFromValues(
            values,
            isHeader
        )
        {
            const safeValues =
                values.length
                    ? values
                    : [''];


            const widths =
                distributeWidthUnits(
                    FLEX_TABLE_TOTAL_UNITS,
                    safeValues.length
                );


            return {

                id:
                    generateFlexRowId(),

                height:
                    0,

                background_color:
                    '',

                cells:
                    safeValues.map(
                        function (
                            value,
                            index
                        ) {

                            return {

                                ...defaultFlexibleCell(
                                    unitsToPercent(
                                        widths[
                                            index
                                        ]
                                    )
                                ),

                                content:
                                    String(
                                        value
                                        ?? ''
                                    ),

                                background_color:
                                    isHeader
                                    ? '#d9e7f3'
                                    : '#ffffff',

                                bold:
                                    isHeader,

                            };

                        }
                    ),

            };
        }


        /*
        |--------------------------------------------------------------------------
        | Render Table Editor
        |--------------------------------------------------------------------------
        */

        function renderFlexibleTableInner(
            blockId,
            data
        )
        {
            const tableLayout =
                buildFlexibleTableLayout(
                    data
                );


            return `

                <button type="button" class="btn btn-sm btn-outline-primary mb-3" data-flex-table-go-to-preview>
                    Go to Preview
                </button>

                ${renderCustomTablePresetPanel(blockId)}

                <div class="form-group">

                    <label>
                        Table Title
                    </label>

                    <input
                        type="text"
                        class="
                            form-control
                            flex-table-title
                        "
                        value="${escapeHtml(
                            data.title
                        )}"
                        placeholder="Optional table title"
                    >

                </div>


                <div class="form-group"><label>Description</label><textarea class="form-control flex-table-description" rows="4" maxlength="50000">${escapeHtml(data.description)}</textarea><small class="text-muted">Displayed above the table. When enabled, the business days switch appears to its right.</small></div>
                <label class="form-group d-block">Table typography
                    <select class="form-control flex-table-typography">
                        <option value="default">Default</option>
                        <option value="quantity_price" ${data.typography === 'quantity_price' ? 'selected' : ''}>Quantity price table</option>
                    </select>
                </label>
                <label class="d-block mb-3"><input type="checkbox" class="flex-table-pin-first-column" ${data.pin_first_column ? 'checked' : ''}> Pin first column when scrolling horizontally</label>
                <fieldset class="border rounded p-3 mb-3">
                    <legend class="h6 w-auto px-1">Shipping dates and business days</legend>
                    <label class="d-block"><input type="checkbox" class="flex-table-calculate-shipping-dates" ${data.calculate_shipping_dates ? 'checked' : ''}> Enable calculated shipping dates</label>
                    <label class="d-block"><input type="checkbox" class="flex-table-days-enabled" ${data.enable_business_days_switch?'checked':''}> Enable business days switch on the storefront</label>
                    <div class="form-group"><label>Switch label</label><input class="form-control flex-table-days-label" maxlength="255" value="${escapeHtml(data.business_days_label)}"></div>
                    <div class="form-group">
                        <label>Shared switch group</label>
                        <input class="form-control flex-table-days-group" maxlength="80" value="${escapeHtml(data.business_days_group)}" placeholder="e.g. shipping">
                        <small class="text-muted">Use the same group name on each table. Enable the storefront switch on the table where it should appear. Leave blank for an independent switch.</small>
                    </div>
                    <label class="d-block"><input type="checkbox" class="flex-table-days-default" ${data.show_business_days?'checked':''}> Show business days by default</label>
                    <small class="text-muted">Use the calendar icon on a preview cell to enter business days and choose whether to calculate its shipping date. The storefront switch only hides the day count.</small>
                </fieldset>
                <div
                    class="flex-table-preview"
                    data-flex-table-preview="${blockId}"
                    tabindex="-1"
                    role="region"
                    aria-label="Custom Table preview"
                ></div>

                <details class="flex-table-advanced mt-3">
                <summary class="mb-3">Advanced row and cell settings</summary>
                <div class="flex-table-topbar">

                    <div>

                        <strong>
                            Flexible Table
                        </strong>

                        <div class="text-muted small">

                            Customize cells, widths, row spans,
                            colors, and alignment for each row.

                        </div>

                    </div>


                    <div class="flex-table-topbar-actions">

                        <div class="flex-table-row-count-control">

                            <label>
                                Rows
                            </label>


                            <input
                                type="number"
                                class="form-control flex-table-row-count-input"
                                min="1"
                                max="100"
                                step="1"
                                value="${data.rows.length}"
                                data-block-id="${blockId}"
                                title="Set the number of rows in this table"
                            >

                        </div>


                        <button
                            type="button"
                            class="
                                btn
                                btn-sm
                                btn-outline-primary
                                flex-table-add-row
                            "
                            data-block-id="${blockId}"
                        >
                            + Add Row
                        </button>

                    </div>

                </div>


                <div class="flex-table-rows">

                    ${data.rows
                        .map(
                            function (
                                row,
                                rowIndex
                            ) {

                                return renderFlexibleTableRowEditor(

                                    blockId,

                                    row,

                                    rowIndex,

                                    data.rows.length,

                                    tableLayout
                                        .rowMeta[
                                            rowIndex
                                        ]

                                );

                            }
                        )
                        .join('')
                    }

                </div>


                <div class="flex-table-help">

                    Cell widths in this row

                    +

                    Widths occupied by row spans from previous rows

                    must add up to

                    <strong>
                        100%
                    </strong>

                </div>


                </details>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Render Row Editor
        |--------------------------------------------------------------------------
        */

        function renderFlexibleTableRowEditor(
            blockId,
            row,
            rowIndex,
            rowTotal,
            meta
        )
        {
            const inherited =
                meta?.inheritedWidth
                ?? 0;


            const own =
                meta?.ownWidth
                ?? calculateOwnFlexibleRowWidth(
                    row
                );


            const coverage =
                meta?.coverageWidth
                ?? own;


            const valid =
                Boolean(
                    meta?.valid
                );


            return `

                <div
                    class="flex-table-row-editor"
                    data-row-index="${rowIndex}"
                    data-flex-row-id="${escapeHtml(
                        row.id
                    )}"
                >

                    <input
                        type="hidden"
                        class="flex-row-id"
                        value="${escapeHtml(
                            row.id
                        )}"
                    >


                    <div class="flex-table-row-header">

                        <div>

                            <strong>
                                Row #${rowIndex + 1}
                            </strong>


                            <span
                                class="
                                    ${
                                        valid
                                        ? 'flex-table-width-ok'
                                        : 'flex-table-width-error'
                                    }
                                    flex-table-row-width-status
                                "
                            >

                                ${formatFlexibleRowStatus(
                                    inherited,
                                    own,
                                    coverage,
                                    valid
                                )}

                            </span>


                            <div class="flex-table-row-detail">

                                ${
                                    inherited > 0

                                    ? `Row Span from above: ${formatPercentNumber(
                                        inherited
                                    )}%`

                                    : 'No Row Span from above'
                                }

                            </div>


                            <div class="flex-table-row-height">

                                <label>
                                    Row Height (px)
                                </label>


                                <input
                                    type="number"
                                    class="form-control flex-row-height-input"
                                    min="0"
                                    max="1000"
                                    step="1"
                                    value="${escapeHtml(
                                        normalizeFlexRowHeight(
                                            row.height
                                            ?? 0
                                        )
                                    )}"
                                    title="Use 0 for automatic height"
                                >


                                <small class="text-muted">
                                    0 = Auto
                                </small>

                            </div>


                            <div class="flex-table-row-background">

                                <label>
                                    <input
                                        type="checkbox"
                                        class="flex-row-background-enabled"
                                        ${
                                            normalizeOptionalHexColor(
                                                row.background_color
                                                ?? ''
                                            )
                                            ? 'checked'
                                            : ''
                                        }
                                    >

                                    Apply Background to Entire Row
                                </label>


                                <input
                                    type="color"
                                    class="form-control flex-row-background-input"
                                    value="${escapeHtml(
                                        normalizeOptionalHexColor(
                                            row.background_color
                                            ?? ''
                                        )
                                        || '#ffffff'
                                    )}"
                                    title="Row background color"
                                >

                            </div>

                        </div>


                        <div class="flex-table-row-actions">

                            <div class="flex-table-cell-count-control">

                                <label>
                                    Cells
                                </label>


                                <input
                                    type="number"
                                    class="form-control flex-table-cell-count-input"
                                    min="0"
                                    max="30"
                                    step="1"
                                    value="${row.cells.length}"
                                    data-block-id="${blockId}"
                                    data-row-index="${rowIndex}"
                                    title="Set the number of cells in this row"
                                >

                            </div>

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-primary
                                    flex-table-add-cell
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                            >
                                + Cell
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    flex-table-move-row-up
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                                ${
                                    rowIndex === 0
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                ↑
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    flex-table-move-row-down
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                                ${
                                    rowIndex === rowTotal - 1
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                ↓
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-danger
                                    flex-table-delete-row
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                            >
                                Delete Row
                            </button>

                        </div>

                    </div>


                    <div class="flex-table-cells">

                        ${
                            row.cells.length

                            ? row.cells
                                .map(
                                    function (
                                        cell,
                                        cellIndex
                                    ) {

                                        return renderFlexibleTableCellEditor(

                                            blockId,

                                            cell,

                                            rowIndex,

                                            cellIndex,

                                            row.cells.length

                                        );

                                    }
                                )
                                .join('')

                            : `

                                <div class="flex-table-empty-row">

                                    No new cells in this Row.

                                    <br>

                                    This is valid when Row Span from
                                    previous rows fills 100%.

                                </div>

                            `
                        }

                    </div>

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Render Cell Editor
        |--------------------------------------------------------------------------
        */

        function renderFlexibleTableCellEditor(
            blockId,
            cell,
            rowIndex,
            cellIndex,
            cellTotal
        )
        {
            return `

                <div class="flex-table-cell-editor" data-cell-index="${cellIndex}">

                    <input
                        type="hidden"
                        class="flex-cell-id"
                        value="${escapeHtml(
                            cell.id
                        )}"
                    >


                    <div class="flex-table-cell-header">

                        <strong>
                            Cell #${cellIndex + 1}
                        </strong>


                        <div class="flex-table-cell-actions">

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    flex-table-move-cell-left
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                                data-cell-index="${cellIndex}"
                                ${
                                    cellIndex === 0
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                ←
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    flex-table-move-cell-right
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                                data-cell-index="${cellIndex}"
                                ${
                                    cellIndex === cellTotal - 1
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                →
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-danger
                                    flex-table-delete-cell
                                "
                                data-block-id="${blockId}"
                                data-row-index="${rowIndex}"
                                data-cell-index="${cellIndex}"
                            >
                                Delete Cell
                            </button>

                        </div>

                    </div>


                    ${richTextEditor(blockId, cell.content, cell.content_format, 'normal', 'content', null, true)}
                    <input type="hidden" class="flex-cell-field" data-field="modal_image_url" value="${escapeHtml(cell.modal_image_url ?? '')}">
                    <input type="hidden" class="flex-cell-field" data-field="modal_image_label" value="${escapeHtml(cell.modal_image_label ?? '')}">
                    ${!isProductDataContent ? `
                        <div class="form-row">
                            <label class="form-group col-md-5">
                                Price source
                                <select class="form-control flex-cell-field" data-field="price_rule_id">
                                    ${renderCustomTableRuleOptions(cell.price_rule_id, 'Manual')}
                                </select>
                            </label>
                            <label class="form-group col-md-3">
                                Price quantity
                                <input class="form-control flex-cell-field" data-field="price_quantity" type="number" min="1" max="1000000000" step="1" value="${escapeHtml(cell.price_quantity ?? '')}">
                            </label>
                            <label class="form-group col-md-4" data-custom-table-price-format ${cell.price_rule_id ? '' : 'hidden'}>
                                Price display format
                                <select class="form-control flex-cell-field" data-field="price_display_format">
                                    <option value="detailed">Detailed (4 lines)</option>
                                    <option value="unit_inline" ${cell.price_display_format === 'unit_inline' ? 'selected' : ''}>Unit price with tax breakdown</option>
                                    <option value="unit_two_lines" ${cell.price_display_format === 'unit_two_lines' ? 'selected' : ''}>Unit price with tax breakdown (2 lines)</option>
                                    <option value="total_and_unit" ${cell.price_display_format === 'total_and_unit' ? 'selected' : ''}>Total and unit price (2 lines)</option>
                                </select>
                            </label>
                            <label class="form-group col-md-4" data-custom-table-price-tax ${cell.price_rule_id && cell.price_display_format === 'total_and_unit' ? '' : 'hidden'}>
                                Tax display
                                <select class="form-control flex-cell-field" data-field="price_display_tax">
                                    <option value="with_tax">With tax</option>
                                    <option value="without_tax" ${cell.price_display_tax === 'without_tax' ? 'selected' : ''}>Without tax</option>
                                </select>
                            </label>
                        </div>
                    ` : ''}
                    <div class="form-group"><label>Business days (optional)</label><div class="input-group"><input type="number" min="0" max="3650" step="1" class="form-control flex-cell-field" data-field="business_days" value="${escapeHtml(cell.business_days ?? '')}" placeholder="e.g. 10"><div class="input-group-append"><span class="input-group-text">日</span></div></div><small class="text-muted">Leave blank for price and heading cells. Enter a whole number; 0 is allowed.</small></div>
                    <label class="d-block"><input type="checkbox" class="flex-cell-field" data-field="calculate_shipping_date" ${cell.calculate_shipping_date ? 'checked' : ''}> Calculate shipping date when enabled for this table</label>



                    <div class="row">

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>
                                    Width (%)
                                </label>

                                <input
                                    type="number"
                                    class="
                                        form-control
                                        flex-cell-field
                                    "
                                    data-field="width"
                                    min="0.5"
                                    max="100"
                                    step="0.5"
                                    value="${escapeHtml(
                                        cell.width
                                    )}"
                                >

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>
                                    Row Span
                                </label>

                                <div class="input-group">

                                    <input
                                        type="number"
                                        class="
                                            form-control
                                            flex-cell-field
                                        "
                                        data-field="rowspan"
                                        min="1"
                                        max="20"
                                        step="1"
                                        value="${escapeHtml(
                                            cell.rowspan
                                        )}"
                                    >


                                    <div class="input-group-append">

                                        <span class="input-group-text">
                                            rows
                                        </span>

                                    </div>

                                </div>

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>
                                    Background
                                </label>

                                <div class="flex-table-color-control">

                                    <input
                                        type="color"
                                        class="
                                            form-control
                                            flex-cell-field
                                        "
                                        data-field="background_color"
                                        value="${escapeHtml(
                                            cell.background_color
                                        )}"
                                    >

                                    <code>
                                        ${escapeHtml(
                                            cell.background_color
                                        )}
                                    </code>

                                </div>

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group">

                                <label>
                                    Text Color
                                </label>

                                <div class="flex-table-color-control">

                                    <input
                                        type="color"
                                        class="
                                            form-control
                                            flex-cell-field
                                        "
                                        data-field="text_color"
                                        value="${escapeHtml(
                                            cell.text_color
                                        )}"
                                    >

                                    <code>
                                        ${escapeHtml(
                                            cell.text_color
                                        )}
                                    </code>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="row">

                        <div class="col-lg-3 col-md-6">

                            <div class="form-group mb-lg-0">

                                <label>
                                    Text Align
                                </label>

                                <select
                                    class="
                                        form-control
                                        flex-cell-field
                                    "
                                    data-field="align"
                                >

                                    ${flexSelectOption(
                                        'left',
                                        'Left',
                                        cell.align
                                    )}

                                    ${flexSelectOption(
                                        'center',
                                        'Center',
                                        cell.align
                                    )}

                                    ${flexSelectOption(
                                        'right',
                                        'Right',
                                        cell.align
                                    )}

                                </select>

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group mb-lg-0">

                                <label>
                                    Vertical Align
                                </label>

                                <select
                                    class="
                                        form-control
                                        flex-cell-field
                                    "
                                    data-field="vertical_align"
                                >

                                    ${flexSelectOption(
                                        'top',
                                        'Top',
                                        cell.vertical_align
                                    )}

                                    ${flexSelectOption(
                                        'middle',
                                        'Middle',
                                        cell.vertical_align
                                    )}

                                    ${flexSelectOption(
                                        'bottom',
                                        'Bottom',
                                        cell.vertical_align
                                    )}

                                </select>

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group mb-lg-0">

                                <label>
                                    Padding (px)
                                </label>

                                <input
                                    type="number"
                                    class="
                                        form-control
                                        flex-cell-field
                                    "
                                    data-field="padding"
                                    min="0"
                                    max="50"
                                    step="1"
                                    value="${escapeHtml(
                                        cell.padding
                                    )}"
                                >

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-6">

                            <div class="form-group mb-0">

                                <label class="d-block">
                                    Font
                                </label>

                                <input type="number" class="form-control flex-cell-field" data-field="font_size"
                                    min="8" max="72" step="1" aria-label="Font size in pixels" placeholder="Default size"
                                    value="${cell.font_size ?? ''}">

                                <select class="form-control flex-cell-field mt-2" data-field="font_weight" aria-label="Font weight">
                                    <option value="400" ${cell.font_weight === 400 ? 'selected' : ''}>Normal</option>
                                    <option value="600" ${cell.font_weight === 600 ? 'selected' : ''}>Semi-bold</option>
                                    <option value="700" ${cell.font_weight === 700 ? 'selected' : ''}>Bold</option>
                                </select>

                            </div>

                        </div>

                    </div>

                </div>

            `;
        }


        function flexSelectOption(
            value,
            label,
            current
        )
        {
            return `

                <option
                    value="${value}"
                    ${
                        value === current
                        ? 'selected'
                        : ''
                    }
                >
                    ${label}
                </option>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Build Table Grid Layout
        |--------------------------------------------------------------------------
        |
        | ตัวนี้คือหัวใจของ rowspan
        |
        | ตัวอย่าง:
        |
        | Row 1
        | 100%
        |
        | Row 2
        | 20% rowspan=2
        | 80%
        |
        | Row 3
        | inherited 20%
        | + 40%
        | + 40%
        |
        | = 100%
        |
        */

        function buildFlexibleTableLayout(
            data
        )
        {
            const placements =
                [];


            const rowMeta =
                [];


            /*
             * Cell จากแถวก่อน
             * ที่ยัง span ลงมาถึงแถวปัจจุบัน
             */
            const spans =
                [];


            const totalRows =
                data.rows.length;


            data.rows.forEach(
                function (
                    row,
                    rowIndex
                ) {

                    const inheritedSpans =
                        spans.filter(
                            span =>
                                span.startRow
                                <
                                rowIndex
                                &&
                                span.endRow
                                >=
                                rowIndex
                        );


                    const inheritedRanges =
                        inheritedSpans.map(
                            span => ({

                                start:
                                    span.start,

                                end:
                                    span.end,

                            })
                        );


                    const inheritedUnits =
                        sumOccupiedUnits(
                            inheritedRanges
                        );


                    const occupied =
                        inheritedRanges.map(
                            range => ({
                                ...range
                            })
                        );


                    let ownUnits =
                        0;


                    const errors =
                        [];


                    row.cells.forEach(
                        function (
                            cell,
                            cellIndex
                        ) {

                            const widthUnits =
                                percentToGridUnits(
                                    cell.width
                                );


                            const rowspan =
                                normalizeFlexRowspan(
                                    cell.rowspan
                                );


                            ownUnits +=
                                widthUnits;


                            /*
                             * Rowspan ห้ามเกินจำนวน Row
                             */
                            if (
                                rowIndex
                                +
                                rowspan
                                >
                                totalRows
                            ) {

                                errors.push(
                                    `Cell #${cellIndex + 1} Row Span exceeds the last row.`
                                );

                            }


                            const start =
                                findFirstFreeGridPosition(

                                    occupied,

                                    widthUnits

                                );


                            if (
                                start === null
                            ) {

                                errors.push(
                                    `Cell #${cellIndex + 1} cannot fit because of Row Span from previous rows.`
                                );

                                return;

                            }


                            const end =
                                start
                                +
                                widthUnits;


                            occupied.push({

                                start:
                                    start,

                                end:
                                    end,

                            });


                            placements.push({

                                rowIndex:
                                    rowIndex,

                                cellIndex:
                                    cellIndex,

                                cell:
                                    cell,

                                startUnit:
                                    start,

                                widthUnits:
                                    widthUnits,

                                rowspan:
                                    rowspan,

                            });


                            if (
                                rowspan > 1
                            ) {

                                spans.push({

                                    start:
                                        start,

                                    end:
                                        end,

                                    startRow:
                                        rowIndex,

                                    endRow:
                                        rowIndex
                                        +
                                        rowspan
                                        -
                                        1,

                                });

                            }

                        }
                    );


                    const coverageUnits =
                        sumOccupiedUnits(
                            occupied
                        );


                    if (
                        coverageUnits
                        !==
                        FLEX_TABLE_TOTAL_UNITS
                    ) {

                        errors.push(
                            `Row coverage is ${unitsToPercent(
                                coverageUnits
                            )}%. It must be 100%.`
                        );

                    }


                    rowMeta.push({

                        inheritedWidth:
                            unitsToPercent(
                                inheritedUnits
                            ),

                        ownWidth:
                            unitsToPercent(
                                ownUnits
                            ),

                        coverageWidth:
                            unitsToPercent(
                                coverageUnits
                            ),

                        valid:
                            errors.length === 0,

                        errors:
                            errors,

                    });

                }
            );


            return {

                placements:
                    placements,

                rowMeta:
                    rowMeta,

                valid:
                    rowMeta.every(
                        meta =>
                            meta.valid
                    ),

            };
        }


        /*
        |--------------------------------------------------------------------------
        | Find Free Space
        |--------------------------------------------------------------------------
        */

        function findFirstFreeGridPosition(
            occupied,
            widthUnits
        )
        {
            if (
                widthUnits <= 0
                ||
                widthUnits
                >
                FLEX_TABLE_TOTAL_UNITS
            ) {

                return null;

            }


            const ranges =
                occupied
                    .map(
                        range => ({
                            ...range
                        })
                    )
                    .sort(
                        (
                            a,
                            b
                        ) =>
                            a.start
                            -
                            b.start
                    );


            let candidate =
                0;


            for (
                const range
                of ranges
            ) {

                if (
                    candidate
                    +
                    widthUnits
                    <=
                    range.start
                ) {

                    return candidate;

                }


                candidate =
                    Math.max(
                        candidate,
                        range.end
                    );

            }


            if (
                candidate
                +
                widthUnits
                <=
                FLEX_TABLE_TOTAL_UNITS
            ) {

                return candidate;

            }


            return null;
        }


        /*
        |--------------------------------------------------------------------------
        | Sum Occupied
        |--------------------------------------------------------------------------
        */

        function sumOccupiedUnits(
            ranges
        )
        {
            if (
                !ranges.length
            ) {

                return 0;

            }


            const sorted =
                ranges
                    .map(
                        range => ({
                            ...range
                        })
                    )
                    .sort(
                        (
                            a,
                            b
                        ) =>
                            a.start
                            -
                            b.start
                    );


            let total =
                0;


            let currentStart =
                sorted[0].start;


            let currentEnd =
                sorted[0].end;


            for (
                let index = 1;
                index < sorted.length;
                index++
            ) {

                const range =
                    sorted[
                        index
                    ];


                if (
                    range.start
                    <=
                    currentEnd
                ) {

                    currentEnd =
                        Math.max(
                            currentEnd,
                            range.end
                        );

                    continue;

                }


                total +=
                    currentEnd
                    -
                    currentStart;


                currentStart =
                    range.start;


                currentEnd =
                    range.end;

            }


            total +=
                currentEnd
                -
                currentStart;


            return total;
        }


        /*
        |--------------------------------------------------------------------------
        | Bind Flexible Table
        |--------------------------------------------------------------------------
        */

        async function requestComponentPreset(url, method = 'GET', body = null)
        {
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    ...(body ? {'Content-Type': 'application/json'} : {}),
                },
                ...(body ? {body: JSON.stringify(body)} : {}),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const messages = Object.values(result.errors || {}).flat();
                throw new Error(messages.join(' ') || result.message || `Preset request failed (${response.status}).`);
            }
            return result.data;
        }


        function customTablePresetLabel(state)
        {
            return customTablePresets.find(preset => String(preset.id) === String(state.id))?.name ?? 'Choose a saved preset...';
        }

        function renderCustomTablePresetOptions(state)
        {
            return customTablePresets.map(preset => `
                <button type="button" class="btn btn-sm custom-table-preset-option"
                    data-custom-table-preset-id="${escapeHtml(String(preset.id))}"
                    aria-pressed="${String(preset.id) === String(state.id)}">${escapeHtml(preset.name)}</button>
            `).join('') || '<p class="small text-muted mb-0">No saved presets.</p>';
        }

        async function showCustomTablePresetExample(picker, option)
        {
            const example = picker.querySelector('.custom-table-preset-example');
            const id = option.dataset.customTablePresetId;
            if (example.dataset.presetId === id) return;

            example.dataset.presetId = id;
            example.textContent = 'Loading preview…';
            let request = customTablePresetPreviewRequests.get(id);
            if (!request) {
                request = requestComponentPreset(`${customTablePresetsUrl}/${id}`);
                customTablePresetPreviewRequests.set(id, request);
            }

            const isCurrent = () => picker.isConnected && example.dataset.presetId === id;
            try {
                const preset = await request;
                if (!isCurrent()) return;
                const table = normalizeFlexibleTableContent(preset.content_json || {});
                const layout = buildFlexibleTableLayout(table);
                const cellStarts = new Map(layout.placements.map(cell => [`${cell.rowIndex}:${cell.cellIndex}`, cell.startUnit]));
                example.innerHTML = `
                    <strong class="d-block mb-2">${escapeHtml(preset.name)}</strong>
                    ${table.title ? `<div class="store-custom-table-title">${escapeHtml(table.title)}</div>` : ''}
                    <div class="store-custom-table-description mb-2" ${table.description ? '' : 'hidden'}></div>
                    <div class="store-table-scroll ${table.pin_first_column ? 'store-table-scroll--pinned' : ''}" tabindex="0" aria-label="Preset table preview">
                        <table class="store-custom-table ${table.typography === 'quantity_price' ? 'store-custom-table--quantity-price' : ''}" style="--custom-table-cells-per-row: ${Math.max(1, ...table.rows.map(row => row.cells.length))}">
                            <colgroup><col span="${FLEX_TABLE_TOTAL_UNITS}" style="width: 0.5%"></colgroup>
                            <tbody>${table.rows.map((row, rowIndex) => `
                                <tr style="height: ${row.height > 0 ? row.height + 'px' : 'auto'}">
                                    ${row.cells.map((cell, cellIndex) => renderFlexibleTablePreviewCell(row, cell, rowIndex, cellIndex, table, {
                                        start: cellStarts.get(`${rowIndex}:${cellIndex}`),
                                    }, true)).join('')}
                                </tr>`).join('')}</tbody>
                        </table>
                    </div>
                    <div class="small text-danger" data-preview-shipping-status hidden></div>`;
                if (table.description) {
                    renderFlexibleTablePreviewDescription(example.querySelector('.store-custom-table-description'), table.description);
                }
                renderFlexibleTableShippingDates(example);
            } catch {
                if (customTablePresetPreviewRequests.get(id) === request) customTablePresetPreviewRequests.delete(id);
                if (!isCurrent()) return;
                delete example.dataset.presetId;
                example.textContent = 'Could not load the preset preview.';
            }
        }

        function updateCustomTablePresetSelectors()
        {
            document.querySelectorAll('.flex-table-editor').forEach(editor => {
                const blockId = String(editor.dataset.flexTableBlock);
                const state = customTablePresetStates.get(blockId) || {id:'', name:'', status:'', error:''};
                customTablePresetStates.set(blockId, state);
                const picker = editor.querySelector('.custom-table-preset-picker');
                if (!picker) return;
                if (!customTablePresets.some(preset => String(preset.id) === String(state.id))) state.id = '';
                picker.querySelector('summary').textContent = customTablePresetLabel(state);
                picker.querySelector('.custom-table-preset-list').innerHTML = renderCustomTablePresetOptions(state);
                const example = picker.querySelector('.custom-table-preset-example');
                delete example.dataset.presetId;
                example.textContent = 'Hover over or focus a preset to preview it.';
                editor.querySelectorAll('[data-custom-table-preset-action]').forEach(control => {
                    control.disabled = control.dataset.customTablePresetAction !== 'save' && !state.id;
                });
            });
        }


        function loadCustomTablePresets(force = false)
        {
            if (force) {
                customTablePresetsPromise = null;
                customTablePresetPreviewRequests.clear();
            }
            if (!customTablePresetsPromise) {
                customTablePresetsPromise = requestComponentPreset(customTablePresetsUrl)
                    .then(data => { customTablePresets = data || []; updateCustomTablePresetSelectors(); return customTablePresets; })
                    .catch(reason => { customTablePresetsPromise = null; throw reason; });
            }
            return customTablePresetsPromise;
        }


        function setCustomTablePresetMessage(editor, status = '', error = '')
        {
            const state = customTablePresetStates.get(String(editor.dataset.flexTableBlock));
            if (state) { state.status = status; state.error = error; }
            const statusNode = editor.querySelector('[data-custom-table-preset-status]');
            const errorNode = editor.querySelector('[data-custom-table-preset-error]');
            if (statusNode) statusNode.textContent = status;
            if (errorNode) errorNode.textContent = error;
        }


        function bindCustomTablePresetEditors()
        {
            document.querySelectorAll('.flex-table-editor').forEach(editor => {
                const blockId = String(editor.dataset.flexTableBlock);
                if (!customTablePresetStates.has(blockId)) customTablePresetStates.set(blockId, {id:'', name:'', status:'', error:''});
                if (editor.dataset.customTablePresetBound) return;
                editor.dataset.customTablePresetBound = '1';

                editor.addEventListener('input', event => {
                    if (event.target.matches('.custom-table-preset-name')) customTablePresetStates.get(blockId).name = event.target.value;
                });
                const previewOption = event => {
                    const option = event.target.closest('[data-custom-table-preset-id]');
                    if (option) showCustomTablePresetExample(option.closest('.custom-table-preset-picker'), option);
                };
                editor.addEventListener('pointerover', previewOption);
                editor.addEventListener('focusin', previewOption);
                editor.addEventListener('keydown', event => {
                    const picker = event.target.closest('.custom-table-preset-picker[open]');
                    if (event.key !== 'Escape' || !picker) return;
                    event.preventDefault();
                    picker.open = false;
                    picker.querySelector('summary').focus();
                });
                editor.addEventListener('click', async event => {
                    const option = event.target.closest('[data-custom-table-preset-id]');
                    if (option) {
                        const state = customTablePresetStates.get(blockId);
                        const picker = option.closest('.custom-table-preset-picker');
                        const summary = picker.querySelector('summary');
                        state.id = option.dataset.customTablePresetId;
                        summary.textContent = customTablePresetLabel(state);
                        picker.querySelectorAll('[data-custom-table-preset-id]').forEach(item =>
                            item.setAttribute('aria-pressed', String(item === option)));
                        editor.querySelectorAll('[data-custom-table-preset-action]').forEach(control => control.disabled = false);
                        picker.open = false;
                        summary.focus();
                        return;
                    }
                    const button = event.target.closest('[data-custom-table-preset-action]');
                    if (!button || button.disabled) return;
                    const state = customTablePresetStates.get(blockId);
                    const action = button.dataset.customTablePresetAction;
                    state.name = editor.querySelector('.custom-table-preset-name')?.value || '';
                    const selected = customTablePresets.find(preset => String(preset.id) === String(state.id));
                    if (action !== 'save' && !selected) { setCustomTablePresetMessage(editor, '', 'Choose a saved preset first.'); return; }

                    const data = collectFlexibleTableData(blockId);
                    if (action === 'save' || action === 'update') {
                        if (action === 'save' && !state.name.trim()) { setCustomTablePresetMessage(editor, '', 'Enter a preset name.'); return; }
                        if (!data.rows.length) { setCustomTablePresetMessage(editor, '', 'Add at least one row before saving a preset.'); return; }
                        const invalidRow = buildFlexibleTableLayout(data).rowMeta.find(meta => !meta.valid);
                        if (invalidRow) { setCustomTablePresetMessage(editor, '', `Row #${invalidRow.index + 1}: ${invalidRow.errors.join(' ')}`); return; }
                        if (action === 'update' && !confirm(`Update preset "${selected.name}"? Existing tables will remain unchanged.`)) return;
                    }
                    if (action === 'load' && !confirm('Replace this table with the selected preset? Unsaved table changes will be replaced.')) return;
                    if (action === 'delete' && !confirm(`Delete preset "${selected.name}"? Existing tables will remain unchanged.`)) return;

                    editor.querySelectorAll('[data-custom-table-preset-action]').forEach(control => control.disabled = true);
                    setCustomTablePresetMessage(editor, 'Working...', '');
                    try {
                        await loadCustomTablePresets();
                        if (action === 'save' || action === 'update') {
                            const result = await requestComponentPreset(
                                action === 'save' ? customTablePresetsUrl : `${customTablePresetsUrl}/${state.id}`,
                                action === 'save' ? 'POST' : 'PUT',
                                {name: state.name.trim() || selected.name, content: data}
                            );
                            state.id = String(result.id);
                            state.name = '';
                            const nameInput = editor.querySelector('.custom-table-preset-name');
                            if (nameInput) nameInput.value = '';
                            await loadCustomTablePresets(true);
                            setCustomTablePresetMessage(editor, 'Preset saved and available in other tables.', '');
                        } else if (action === 'load') {
                            const result = await requestComponentPreset(`${customTablePresetsUrl}/${state.id}`);
                            const table = normalizeFlexibleTableContent(result.content_json || {});
                            state.name = '';
                            setCustomTablePresetMessage(editor, 'Preset loaded. Save the product content to apply it.', '');
                            rerenderFlexibleTable(blockId, table);
                            editor.dispatchEvent(new Event('change', {bubbles:true}));
                        } else if (action === 'delete') {
                            await requestComponentPreset(`${customTablePresetsUrl}/${state.id}`, 'DELETE');
                            state.id = '';
                            await loadCustomTablePresets(true);
                            setCustomTablePresetMessage(editor, 'Preset deleted. Existing tables were not changed.', '');
                        }
                    } catch (reason) {
                        setCustomTablePresetMessage(editor, '', reason.message || 'Preset action failed.');
                    } finally {
                        editor.querySelectorAll('[data-custom-table-preset-action]').forEach(control => {
                            control.disabled = control.dataset.customTablePresetAction !== 'save' && !state.id;
                        });
                    }
                });

                loadCustomTablePresets().catch(reason => setCustomTablePresetMessage(editor, '', `Could not load presets: ${reason.message}`));
            });
        }

        function bindFlexibleTableEditors()
        {
            window.CustomTableDescriptionEditor.bind();
            bindCustomTablePresetEditors();
            bindFlexibleTablePreviewEditing();

            document.querySelectorAll('.flex-table-advanced').forEach(panel => {
                panel.ontoggle = () => {
                    if (!panel.open) panel.classList.remove('is-cell-focused');
                };
            });

            document.querySelectorAll('[data-flex-table-go-to-preview]').forEach(button => {
                button.onclick = () => {
                    const preview = button.closest('.flex-table-editor')?.querySelector('[data-flex-table-preview]');
                    if (!preview) return;

                    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    preview.focus({preventScroll: true});
                    preview.scrollIntoView({behavior: reduceMotion ? 'instant' : 'smooth', block: 'start'});
                };
            });
            /*
             * Set Row Count
             */
            document
                .querySelectorAll(
                    '.flex-table-row-count-input'
                )
                .forEach(
                    function (input) {

                        const applyRowCount =
                            function () {

                                resizeFlexibleTableRows(

                                    input.dataset
                                        .blockId,

                                    input.value,

                                    input

                                );

                            };


                        input.onchange =
                            applyRowCount;


                        input.onkeydown =
                            function (event) {

                                if (
                                    event.key
                                    === 'Enter'
                                ) {

                                    event.preventDefault();

                                    applyRowCount();

                                }

                            };

                    }
                );


            /*
             * Add Row
             */
            document
                .querySelectorAll(
                    '.flex-table-add-row'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const data =
                                    collectFlexibleTableData(
                                        blockId
                                    );


                                if (
                                    data.rows.length
                                    >= 100
                                ) {

                                    alert(
                                        'A table can contain up to 100 Rows.'
                                    );

                                    return;

                                }


                                data.rows.push({

                                    id:
                                        generateFlexRowId(),

                                    height:
                                        0,

                                    background_color:
                                        '',

                                    cells:
                                        [],

                                });


                                /*
                                 * ดูก่อนว่า Rowspan จากด้านบนกินกี่ %
                                 */
                                const layoutInfo =
                                    buildFlexibleTableLayout(
                                        data
                                    );


                                const rowIndex =
                                    data.rows.length - 1;


                                const inherited =
                                    layoutInfo
                                        .rowMeta[
                                            rowIndex
                                        ]
                                        ?.inheritedWidth
                                    ?? 0;


                                const available =
                                    100
                                    -
                                    inherited;


                                /*
                                 * ถ้ายังมีพื้นที่
                                 * สร้าง Cell ให้เติมพื้นที่ที่เหลือ
                                 */
                                if (
                                    available > 0
                                ) {

                                    data
                                        .rows[
                                            rowIndex
                                        ]
                                        .cells
                                        .push(
                                            defaultFlexibleCell(
                                                available
                                            )
                                        );

                                }


                                rerenderFlexibleTable(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            /*
             * Set Cell Count
             */
            document
                .querySelectorAll(
                    '.flex-table-cell-count-input'
                )
                .forEach(
                    function (input) {

                        const applyCellCount =
                            function () {

                                resizeFlexibleTableRowCells(

                                    input.dataset
                                        .blockId,

                                    Number(
                                        input.dataset
                                            .rowIndex
                                    ),

                                    input.value,

                                    input

                                );

                            };


                        input.onchange =
                            applyCellCount;


                        input.onkeydown =
                            function (event) {

                                if (
                                    event.key
                                    === 'Enter'
                                ) {

                                    event.preventDefault();

                                    applyCellCount();

                                }

                            };

                    }
                );


            /*
             * Add Cell
             */
            document
                .querySelectorAll(
                    '.flex-table-add-cell'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const rowIndex =
                                    Number(
                                        this.dataset
                                            .rowIndex
                                    );


                                const data =
                                    collectFlexibleTableData(
                                        blockId
                                    );


                                const row =
                                    data.rows[
                                        rowIndex
                                    ];


                                if (
                                    !row
                                ) {

                                    return;

                                }


                                if (
                                    row.cells.length
                                    >= 30
                                ) {

                                    alert(
                                        'A Row can contain up to 30 Cells.'
                                    );

                                    return;

                                }


                                const layoutInfo =
                                    buildFlexibleTableLayout(
                                        data
                                    );


                                const inherited =
                                    layoutInfo
                                        .rowMeta[
                                            rowIndex
                                        ]
                                        ?.inheritedWidth
                                    ?? 0;


                                const available =
                                    Math.max(
                                        0,
                                        100
                                        -
                                        inherited
                                    );


                                if (
                                    available <= 0
                                ) {

                                    alert(
                                        'This Row is already fully occupied by Row Span from previous rows.'
                                    );

                                    return;

                                }


                                const cellCount =
                                    row.cells.length
                                    +
                                    1;


                                const widths =
                                    distributeWidthUnits(

                                        percentToGridUnits(
                                            available
                                        ),

                                        cellCount

                                    );


                                row.cells.forEach(
                                    function (
                                        cell,
                                        index
                                    ) {

                                        cell.width =
                                            unitsToPercent(
                                                widths[
                                                    index
                                                ]
                                            );

                                    }
                                );


                                row.cells.push(
                                    defaultFlexibleCell(
                                        unitsToPercent(
                                            widths[
                                                cellCount - 1
                                            ]
                                        )
                                    )
                                );


                                rerenderFlexibleTable(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            /*
             * Delete Row
             */
            document
                .querySelectorAll(
                    '.flex-table-delete-row'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                if (
                                    !confirm(
                                        'Delete this Row?'
                                    )
                                ) {

                                    return;

                                }


                                const blockId =
                                    this.dataset
                                        .blockId;


                                const data =
                                    collectFlexibleTableData(
                                        blockId
                                    );


                                data.rows.splice(

                                    Number(
                                        this.dataset
                                            .rowIndex
                                    ),

                                    1

                                );


                                rerenderFlexibleTable(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            /*
             * Delete Cell
             */
            document
                .querySelectorAll(
                    '.flex-table-delete-cell'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const rowIndex =
                                    Number(
                                        this.dataset
                                            .rowIndex
                                    );


                                const cellIndex =
                                    Number(
                                        this.dataset
                                            .cellIndex
                                    );


                                const data =
                                    collectFlexibleTableData(
                                        blockId
                                    );


                                const row =
                                    data.rows[
                                        rowIndex
                                    ];


                                if (
                                    !row
                                ) {

                                    return;

                                }


                                row.cells.splice(
                                    cellIndex,
                                    1
                                );


                                /*
                                 * หา available width
                                 * ที่ไม่โดน rowspan จากด้านบน
                                 */
                                const layoutInfo =
                                    buildFlexibleTableLayout(
                                        data
                                    );


                                const inherited =
                                    layoutInfo
                                        .rowMeta[
                                            rowIndex
                                        ]
                                        ?.inheritedWidth
                                    ?? 0;


                                const available =
                                    Math.max(
                                        0,
                                        100
                                        -
                                        inherited
                                    );


                                if (
                                    row.cells.length > 0
                                ) {

                                    const widths =
                                        distributeWidthUnits(

                                            percentToGridUnits(
                                                available
                                            ),

                                            row.cells.length

                                        );


                                    row.cells.forEach(
                                        function (
                                            cell,
                                            index
                                        ) {

                                            cell.width =
                                                unitsToPercent(
                                                    widths[
                                                        index
                                                    ]
                                                );

                                        }
                                    );

                                }


                                rerenderFlexibleTable(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            bindFlexMoveButtons(

                '.flex-table-move-row-up',

                -1,

                'row'

            );


            bindFlexMoveButtons(

                '.flex-table-move-row-down',

                1,

                'row'

            );


            bindFlexMoveButtons(

                '.flex-table-move-cell-left',

                -1,

                'cell'

            );


            bindFlexMoveButtons(

                '.flex-table-move-cell-right',

                1,

                'cell'

            );


            /*
             * Live Preview
             */
            document
                .querySelectorAll(
                    '.flex-table-editor input:not([data-custom-table-days-toggle], [data-preview-business-days-input], [data-preview-calculate-shipping-date], [data-preview-shipping-reference]), .flex-table-editor textarea:not(.flex-table-preview-input), .flex-table-editor select:not([data-preview-selection])'
                )
                .forEach(
                    function (field) {

                        if (
                            field.dataset
                                .flexBound
                            === '1'
                        ) {

                            return;

                        }


                        field.dataset
                            .flexBound =
                                '1';


                        const refresh =
                            function () {
                                if (['price_rule_id', 'price_display_format'].includes(field.dataset.field)) {
                                    syncFlexibleTablePriceControls(field.closest('.flex-table-cell-editor'));
                                }

                                if (
                                    field.classList.contains(
                                        'flex-row-background-input'
                                    )
                                ) {

                                    const rowEditor =
                                        field.closest(
                                            '.flex-table-row-editor'
                                        );


                                    const enabled =
                                        rowEditor
                                            ?.querySelector(
                                                '.flex-row-background-enabled'
                                            );


                                    if (
                                        enabled
                                    ) {

                                        enabled.checked =
                                            true;

                                    }

                                }

                                const editor =
                                    field.closest(
                                        '.flex-table-editor'
                                    );


                                if (
                                    editor
                                ) {

                                    updateFlexibleTableLiveState(
                                        editor.dataset
                                            .flexTableBlock
                                    );

                                }

                            };


                        field.addEventListener(
                            'input',
                            refresh
                        );


                        field.addEventListener(
                            'change',
                            refresh
                        );

                    }
                );


            document
                .querySelectorAll(
                    '.flex-table-editor'
                )
                .forEach(
                    function (editor) {

                        updateFlexibleTableLiveState(
                            editor.dataset
                                .flexTableBlock
                        );

                    }
                );
        }


        function resizeFlexibleTableRows(
            blockId,
            requestedCount,
            input
        )
        {
            const data =
                collectFlexibleTableData(
                    blockId
                );


            const currentCount =
                data.rows.length;


            const desiredCount =
                Math.min(
                    100,
                    Math.max(
                        1,
                        Math.round(
                            Number(
                                requestedCount
                            )
                            || 1
                        )
                    )
                );


            if (
                desiredCount
                === currentCount
            ) {

                if (
                    input
                ) {

                    input.value =
                        currentCount;

                }


                return;

            }


            if (
                desiredCount
                < currentCount
                &&
                !window.confirm(
                    `Reduce this table from ${currentCount} to ${desiredCount} rows? Removed row content cannot be restored after saving.`
                )
            ) {

                if (
                    input
                ) {

                    input.value =
                        currentCount;

                }


                return;

            }


            if (
                desiredCount
                < currentCount
            ) {

                data.rows =
                    data.rows.slice(
                        0,
                        desiredCount
                    );


                data.rows.forEach(
                    function (
                        row,
                        rowIndex
                    ) {

                        const remainingRows =
                            desiredCount
                            - rowIndex;


                        row.cells.forEach(
                            function (cell) {

                                cell.rowspan =
                                    Math.min(
                                        normalizeFlexRowspan(
                                            cell.rowspan
                                        ),
                                        remainingRows
                                    );

                            }
                        );

                    }
                );

            }


            while (
                data.rows.length
                < desiredCount
            ) {

                data.rows.push({

                    id:
                        generateFlexRowId(),

                    height:
                        0,

                    background_color:
                        '',

                    cells:
                        [],

                });


                const rowIndex =
                    data.rows.length
                    - 1;


                const layoutInfo =
                    buildFlexibleTableLayout(
                        data
                    );


                const inherited =
                    layoutInfo
                        .rowMeta[
                            rowIndex
                        ]
                        ?.inheritedWidth
                    ?? 0;


                const available =
                    Math.max(
                        0,
                        100
                        - inherited
                    );


                if (
                    available > 0
                ) {

                    data.rows[
                        rowIndex
                    ]
                    .cells
                    .push(
                        defaultFlexibleCell(
                            available
                        )
                    );

                }

            }


            rerenderFlexibleTable(
                blockId,
                data
            );
        }

        function resizeFlexibleTableRowCells(
            blockId,
            rowIndex,
            requestedCount,
            input
        )
        {
            const data =
                collectFlexibleTableData(
                    blockId
                );


            const row =
                data.rows[
                    rowIndex
                ];


            if (
                !row
            ) {

                return;

            }


            const currentCount =
                row.cells.length;


            const desiredCount =
                Math.min(
                    30,
                    Math.max(
                        0,
                        Math.round(
                            Number(
                                requestedCount
                            )
                            || 0
                        )
                    )
                );


            if (
                desiredCount
                === currentCount
            ) {

                if (
                    input
                ) {

                    input.value =
                        currentCount;

                }


                return;

            }


            if (
                desiredCount
                < currentCount
                &&
                !window.confirm(
                    `Reduce this row from ${currentCount} to ${desiredCount} cells? Removed cell content cannot be restored after saving.`
                )
            ) {

                if (
                    input
                ) {

                    input.value =
                        currentCount;

                }


                return;

            }


            const layoutInfo =
                buildFlexibleTableLayout(
                    data
                );


            const inherited =
                layoutInfo
                    .rowMeta[
                        rowIndex
                    ]
                    ?.inheritedWidth
                ?? 0;


            const available =
                Math.max(
                    0,
                    100
                    - inherited
                );


            if (
                desiredCount > 0
                &&
                available <= 0
            ) {

                alert(
                    'This Row is already fully occupied by Row Span from previous rows.'
                );


                if (
                    input
                ) {

                    input.value =
                        currentCount;

                }


                return;

            }


            row.cells =
                row.cells.slice(
                    0,
                    desiredCount
                );


            while (
                row.cells.length
                < desiredCount
            ) {

                row.cells.push(
                    defaultFlexibleCell(
                        100
                    )
                );

            }


            if (
                desiredCount > 0
            ) {

                const widths =
                    distributeWidthUnits(

                        percentToGridUnits(
                            available
                        ),

                        desiredCount

                    );


                row.cells.forEach(
                    function (
                        cell,
                        index
                    ) {

                        cell.width =
                            unitsToPercent(
                                widths[
                                    index
                                ]
                            );

                    }
                );

            }


            rerenderFlexibleTable(
                blockId,
                data
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Move
        |--------------------------------------------------------------------------
        */

        function bindFlexMoveButtons(
            selector,
            direction,
            type
        )
        {
            document
                .querySelectorAll(
                    selector
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const rowIndex =
                                    Number(
                                        this.dataset
                                            .rowIndex
                                    );


                                const data =
                                    collectFlexibleTableData(
                                        blockId
                                    );


                                if (
                                    type === 'row'
                                ) {

                                    const newIndex =
                                        rowIndex
                                        +
                                        direction;


                                    if (
                                        newIndex < 0
                                        ||
                                        newIndex >= data.rows.length
                                    ) {

                                        return;

                                    }


                                    [
                                        data.rows[
                                            rowIndex
                                        ],
                                        data.rows[
                                            newIndex
                                        ]
                                    ] = [
                                        data.rows[
                                            newIndex
                                        ],
                                        data.rows[
                                            rowIndex
                                        ]
                                    ];

                                } else {

                                    const row =
                                        data.rows[
                                            rowIndex
                                        ];


                                    if (
                                        !row
                                    ) {

                                        return;

                                    }


                                    const cellIndex =
                                        Number(
                                            this.dataset
                                                .cellIndex
                                        );


                                    const newIndex =
                                        cellIndex
                                        +
                                        direction;


                                    if (
                                        newIndex < 0
                                        ||
                                        newIndex >= row.cells.length
                                    ) {

                                        return;

                                    }


                                    [
                                        row.cells[
                                            cellIndex
                                        ],
                                        row.cells[
                                            newIndex
                                        ]
                                    ] = [
                                        row.cells[
                                            newIndex
                                        ],
                                        row.cells[
                                            cellIndex
                                        ]
                                    ];

                                }


                                rerenderFlexibleTable(
                                    blockId,
                                    data
                                );

                            };

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Collect Table Data
        |--------------------------------------------------------------------------
        */

        function collectFlexibleTableData(
            blockId
        )
        {
            const editor =
                document.querySelector(
                    `[data-flex-table-block="${blockId}"]`
                );


            const result = {

                title:
                    '',

                rows:
                    [],

            };


            if (
                !editor
            ) {

                return result;

            }


            result.description = editor.querySelector('.flex-table-description')?.value ?? '';
            result.typography = editor.querySelector('.flex-table-typography')?.value ?? 'default';
            result.pin_first_column = editor.querySelector('.flex-table-pin-first-column')?.checked ?? false;
            result.calculate_shipping_dates = editor.querySelector('.flex-table-calculate-shipping-dates')?.checked ?? false;
            result.enable_business_days_switch = editor.querySelector('.flex-table-days-enabled')?.checked ?? false;
            result.business_days_label = editor.querySelector('.flex-table-days-label')?.value ?? '営業日数を表示';
            result.business_days_group = editor.querySelector('.flex-table-days-group')?.value.trim() ?? '';
            result.show_business_days = editor.querySelector('.flex-table-days-default')?.checked ?? true;

            result.title =
                editor
                    .querySelector(
                        '.flex-table-title'
                    )
                    ?.value
                ?? '';


            editor
                .querySelectorAll(
                    '.flex-table-row-editor'
                )
                .forEach(
                    function (rowElement) {

                        const row = {

                            id:
                                rowElement
                                    .querySelector(
                                        '.flex-row-id'
                                    )
                                    ?.value
                                ||
                                generateFlexRowId(),

                            height:
                                normalizeFlexRowHeight(
                                    rowElement
                                        .querySelector(
                                            '.flex-row-height-input'
                                        )
                                        ?.value
                                    ?? 0
                                ),

                            background_color:
                                rowElement
                                    .querySelector(
                                        '.flex-row-background-enabled'
                                    )
                                    ?.checked
                                    ? normalizeHexColor(
                                        rowElement
                                            .querySelector(
                                                '.flex-row-background-input'
                                            )
                                            ?.value,
                                        '#ffffff'
                                    )
                                    : '',

                            cells:
                                [],

                        };


                        rowElement
                            .querySelectorAll(
                                '.flex-table-cell-editor'
                            )
                            .forEach(
                                function (cellElement) {

                                    const cell =
                                        defaultFlexibleCell(
                                            100
                                        );


                                    cell.id =
                                        cellElement
                                            .querySelector(
                                                '.flex-cell-id'
                                            )
                                            ?.value
                                        ||
                                        generateFlexCellId();


                                    cellElement
                                        .querySelectorAll(
                                            '.flex-cell-field'
                                        )
                                        .forEach(
                                            function (field) {

                                                const key =
                                                    field.dataset
                                                        .field;


                                                if (
                                                    !key
                                                ) {

                                                    return;

                                                }


                                                let value;


                                                if (
                                                    field.type
                                                    === 'checkbox'
                                                ) {

                                                    value =
                                                        field.checked;

                                                } else {

                                                    value =
                                                        field.value;

                                                }


                                                switch (
                                                    key
                                                ) {

                                                    case 'price_quantity':
                                                        value = value !== '' && Number.isInteger(Number(value)) ? String(Number(value)) : value;
                                                        break;

                                                    case 'width':

                                                        value =
                                                            normalizeFlexWidth(
                                                                value
                                                            );

                                                        break;


                                                    case 'rowspan':

                                                        value =
                                                            normalizeFlexRowspan(
                                                                value
                                                            );

                                                        break;


                                                    case 'padding':

                                                        value =
                                                            normalizeFlexPadding(
                                                                value
                                                            );

                                                        break;


                                                    case 'background_color':

                                                        value =
                                                            normalizeHexColor(
                                                                value,
                                                                '#ffffff'
                                                            );

                                                        break;


                                                    case 'text_color':

                                                        value =
                                                            normalizeHexColor(
                                                                value,
                                                                '#000000'
                                                            );

                                                        break;

                                                }


                                                cell[
                                                    key
                                                ] =
                                                    value;

                                            }
                                        );


                                    row.cells.push(
                                        normalizeFlexibleTableCell(
                                            cell
                                        )
                                    );

                                }
                            );


                        result.rows.push(
                            row
                        );

                    }
                );

            return result;
        }


        /*
        |--------------------------------------------------------------------------
        | Rerender Table
        |--------------------------------------------------------------------------
        */

        function rerenderFlexibleTable(
            blockId,
            data
        )
        {
            const editor =
                document.querySelector(
                    `[data-flex-table-block="${blockId}"]`
                );


            if (
                !editor
            ) {

                return;

            }


            editor.innerHTML =
                renderFlexibleTableInner(
                    blockId,
                    data
                );

            bindRichTextEditors(editor);
            bindFlexibleTableEditors();
        }


        /*
        |--------------------------------------------------------------------------
        | Live Table State
        |--------------------------------------------------------------------------
        */

        function updateFlexibleTableLiveState(
            blockId
        )
        {
            const editor =
                document.querySelector(
                    `[data-flex-table-block="${blockId}"]`
                );


            if (
                !editor
            ) {

                return;

            }


            const data =
                collectFlexibleTableData(
                    blockId
                );


            const tableLayout =
                buildFlexibleTableLayout(
                    data
                );


            editor
                .querySelectorAll(
                    '.flex-table-row-editor'
                )
                .forEach(
                    function (
                        rowElement,
                        rowIndex
                    ) {

                        const meta =
                            tableLayout
                                .rowMeta[
                                    rowIndex
                                ];


                        const status =
                            rowElement.querySelector(
                                '.flex-table-row-width-status'
                            );


                        const detail =
                            rowElement.querySelector(
                                '.flex-table-row-detail'
                            );


                        if (
                            !meta
                            ||
                            !status
                        ) {

                            return;

                        }


                        status.className =
                            `${
                                meta.valid
                                ? 'flex-table-width-ok'
                                : 'flex-table-width-error'
                            } flex-table-row-width-status`;


                        status.textContent =
                            formatFlexibleRowStatus(

                                meta.inheritedWidth,

                                meta.ownWidth,

                                meta.coverageWidth,

                                meta.valid

                            );


                        if (
                            detail
                        ) {

                            detail.textContent =
                                meta.inheritedWidth > 0

                                ? `Row Span from above: ${formatPercentNumber(
                                    meta.inheritedWidth
                                )}%`

                                : 'No Row Span from above';

                        }

                    }
                );


            /*
             * Update color code
             */
            editor
                .querySelectorAll(
                    '.flex-table-color-control'
                )
                .forEach(
                    function (control) {

                        const input =
                            control.querySelector(
                                'input[type="color"]'
                            );


                        const code =
                            control.querySelector(
                                'code'
                            );


                        if (
                            input
                            &&
                            code
                        ) {

                            code.textContent =
                                input.value;

                        }

                    }
                );


            renderFlexibleTablePreview(
                blockId,
                data,
                tableLayout
            );
        }


        function formatFlexibleRowStatus(
            inherited,
            own,
            coverage,
            valid
        )
        {
            if (
                inherited > 0
            ) {

                return (

                    `${formatPercentNumber(
                        own
                    )}% + Row Span ${formatPercentNumber(
                        inherited
                    )}% = ${formatPercentNumber(
                        coverage
                    )}% ${valid ? '✓' : '⚠'}`

                );

            }


            return (

                `Width: ${formatPercentNumber(
                    coverage
                )}% ${valid ? '✓' : '⚠'}`

            );
        }


        /*
        |--------------------------------------------------------------------------
        | Table Preview
        |--------------------------------------------------------------------------
        */

        function renderFlexibleTablePreview(
            blockId,
            data,
            tableLayout = null
        )
        {
            const preview =
                document.querySelector(
                    `[data-flex-table-preview="${blockId}"]`
                );


            if (
                !preview
            ) {

                return;

            }


            if (
                !data.rows.length
            ) {
                preview.innerHTML = renderFlexibleTableStructureTools(preview, 0, 0);
                return;
            }


            tableLayout ??=
                buildFlexibleTableLayout(
                    data
                );


            const errorMessages =
                [];


            tableLayout
                .rowMeta
                .forEach(
                    function (
                        meta,
                        rowIndex
                    ) {

                        meta.errors.forEach(
                            function (error) {

                                errorMessages.push(
                                    `Row #${rowIndex + 1}: ${error}`
                                );

                            }
                        );

                    }
                );


            const title = data.title.trim();
            const description = data.description.trim();
            const scrollLeft = preview.querySelector('.store-table-scroll')?.scrollLeft ?? 0;
            const edges = flexibleTableColumnEdges(tableLayout);
            const edgeIndexes = new Map(edges.map((edge, index) => [edge, index]));
            const columns = new Map(tableLayout.placements.map(cell => [
                `${cell.rowIndex}:${cell.cellIndex}`,
                {
                    start: edgeIndexes.get(cell.startUnit),
                    right: errorMessages.length || cell.startUnit + cell.widthUnits === FLEX_TABLE_TOTAL_UNITS
                        ? null
                        : edgeIndexes.get(cell.startUnit + cell.widthUnits),
                },
            ]));
            preview.innerHTML = `
                ${errorMessages.length ? `
                    <div class="alert alert-warning flex-table-preview-error">
                        ${errorMessages.map(error => `<div>${escapeHtml(error)}</div>`).join('')}
                    </div>
                ` : ''}

                ${renderFlexibleTableStructureTools(preview, data.rows.length, edges.length - 1)}
                ${data.calculate_shipping_dates ? `
                    <label class="d-inline-flex align-items-center mb-2">
                        Preview reference date (JST)
                        <input type="date" class="form-control form-control-sm ml-2 w-auto" data-preview-shipping-reference value="${escapeHtml(preview.closest('.flex-table-editor').dataset.shippingReference || '')}">
                    </label>
                    <small class="text-muted ml-2">Leave blank to use the current time in Japan. A selected date is treated as before noon JST.</small>
                    <div class="small text-danger mb-2" data-preview-shipping-status role="status" hidden></div>
                ` : ''}
                <p class="small text-muted mb-2">Click to edit text. Double-click a linked price to switch it to manual text. To format several cells, click Select cells and drag across them.</p>
                <div data-custom-table-days data-custom-table-days-group="${escapeHtml(data.business_days_group)}">
                    ${title ? `<h3 class="store-custom-table-title">${escapeHtml(title)}</h3>` : ''}
                    ${description || data.enable_business_days_switch ? `
                        <div class="store-custom-table-intro ${description ? 'has-description' : ''} ${data.enable_business_days_switch ? 'has-switch' : ''}">
                            ${description ? '<div class="store-custom-table-description"></div>' : ''}
                            ${data.enable_business_days_switch ? `
                                <div class="store-custom-table-days-controls">
                                    <label class="store-custom-table-days-switch">
                                        <input type="checkbox" data-custom-table-days-toggle ${data.show_business_days ? 'checked' : ''}>
                                        <span class="store-custom-table-days-track" aria-hidden="true"></span>
                                        <span>${escapeHtml(data.business_days_label)}</span>
                                    </label>
                                </div>
                            ` : ''}
                        </div>
                    ` : ''}
                    <div class="store-table-scroll ${data.pin_first_column ? 'store-table-scroll--pinned' : ''}" ${data.pin_first_column ? 'tabindex="0" aria-label="Custom Table"' : ''}>
                    <table class="store-custom-table ${data.typography === 'quantity_price' ? 'store-custom-table--quantity-price' : ''}" style="--custom-table-cells-per-row: ${Math.max(1, ...data.rows.map(row => row.cells.length))}">
                        <colgroup><col span="${FLEX_TABLE_TOTAL_UNITS}" style="width: 0.5%;"></colgroup>
                        <tbody>
                            ${data.rows.map((row, rowIndex) => `
                                <tr data-preview-height-row="${rowIndex}" style="height: ${row.height > 0 ? row.height + 'px' : 'auto'};">
                                    ${row.cells.map((cell, cellIndex) => renderFlexibleTablePreviewCell(row, cell, rowIndex, cellIndex, data, columns.get(`${rowIndex}:${cellIndex}`))).join('')}
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    </div>
                </div>
                <dialog class="flex-table-preview-height-dialog" aria-label="Set row height">
                    <form method="dialog">
                        <p class="small text-muted" data-preview-height-summary></p>
                        <label class="d-block">Row height (px)
                            <input class="form-control mt-1" type="number" name="height" min="0" max="1000" step="1" required autofocus>
                        </label>
                        <small class="text-muted">Use 0 for automatic height.</small>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button" class="btn btn-sm btn-secondary mr-2" data-preview-height-cancel>Cancel</button>
                            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                        </div>
                    </form>
                </dialog>
                <dialog class="flex-table-preview-days-dialog" aria-label="Edit business days">
                    <form method="dialog">
                        <label class="d-block">
                            Business days
                            <input class="form-control mt-1" type="number" min="0" max="3650" step="1" data-preview-business-days-input autofocus>
                        </label>
                        ${data.calculate_shipping_dates ? '<label class="d-block"><input type="checkbox" data-preview-calculate-shipping-date> Calculate shipping date</label>' : ''}
                        <small class="text-muted">Leave blank to remove the day count and show the cell text.</small>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button" class="btn btn-sm btn-secondary mr-2" data-preview-business-days-cancel>Cancel</button>
                            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                        </div>
                    </form>
                </dialog>
                <dialog class="flex-table-preview-image-dialog" aria-label="Edit cell image">
                    <form method="dialog">
                        <label class="d-block">
                            Image URL
                            <input class="form-control mt-1" type="text" maxlength="2000" data-preview-cell-image-url autofocus>
                        </label>
                        <label class="btn btn-sm btn-outline-primary mb-2">
                            Upload image
                            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" data-preview-cell-image-file hidden>
                        </label>
                        <small class="d-block mb-2" data-preview-cell-image-status role="status">Clear the URL to remove the image.</small>
                        <img class="mb-2" data-preview-cell-image-thumb alt="Cell image preview" hidden>
                        <label class="d-block">
                            Button label
                            <input class="form-control mt-1" type="text" maxlength="40" data-preview-cell-image-label placeholder="MORE">
                        </label>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button" class="btn btn-sm btn-secondary mr-2" data-preview-cell-image-cancel>Cancel</button>
                            <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                        </div>
                    </form>
                </dialog>
                <dialog class="flex-table-preview-layout-dialog" aria-label="Row layout"></dialog>
                <dialog class="flex-table-preview-style-dialog" aria-label="Edit Content Style"></dialog>
            `;

            if (description) {
                renderFlexibleTablePreviewDescription(preview.querySelector('.store-custom-table-description'), description);
            }
            window.CustomTableBusinessDays?.refresh();
            preview.querySelector('.store-table-scroll').scrollLeft = scrollLeft;
            renderFlexibleTableShippingDates(preview);
        }

        let previewShippingCalendar;

        function loadPreviewShippingCalendar(from, calendarDays)
        {
            const to = addDaysToDateKey(from, calendarDays);
            const query = new URLSearchParams({from, to, calendar_type: 'normal'});
            const key = query.toString();
            if (previewShippingCalendar?.key === key) return previewShippingCalendar.promise;

            const promise = fetch(`/api/v1/holidays?${key}`, {headers: {'Accept': 'application/json'}})
                .then(response => {
                    if (!response.ok) throw new Error('Could not load the shipping calendar.');
                    return response.json();
                })
                .then(result => window.ShippingDateCalculator.holidayTypes(extractHolidayArray(result)))
                .catch(error => {
                    if (previewShippingCalendar?.promise === promise) previewShippingCalendar = null;
                    throw error;
                });
            previewShippingCalendar = {key, promise};
            return promise;
        }

        async function renderFlexibleTableShippingDates(preview)
        {
            const targets = Array.from(preview.querySelectorAll('[data-preview-shipping-days]'));
            if (!targets.length) return;

            const input = preview.querySelector('[data-preview-shipping-reference]');
            const reference = input?.value ?? '';
            const start = reference || getTokyoTodayKey();
            const hour = Number(new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Tokyo', hour: '2-digit', hourCycle: 'h23',
            }).format(new Date()));
            const afterCutoff = !reference && hour >= 12;
            const calculator = window.ShippingDateCalculator;
            const status = preview.querySelector('[data-preview-shipping-status]');
            const maxDays = targets.reduce((max, target) => {
                const days = Number(target.dataset.previewShippingDays);
                return Number.isInteger(days) && days >= 0 && days <= 3650 ? Math.max(max, days) : max;
            }, 0);
            const calendarDays = calculator.calendarDaysFor(maxDays);
            status.hidden = true;
            targets.forEach(target => { target.textContent = target.dataset.fallbackText || '—'; });

            const isCurrent = () => status.isConnected && (!input || input.value === reference);
            try {
                const holidays = await loadPreviewShippingCalendar(start, calendarDays);
                if (!isCurrent()) return;
                let missingDate = false;
                for (const target of targets) {
                    const days = Number(target.dataset.previewShippingDays);
                    if (!Number.isInteger(days) || days < 0 || days > 3650) continue;

                    const date = calculator.calculate(start, days, holidays, afterCutoff, calendarDays);
                    if (date) target.textContent = calculator.formatShort(date);
                    else missingDate = true;
                }
                if (missingDate) {
                    status.textContent = 'No shipping date found within the calendar range.';
                    status.hidden = false;
                }
            } catch (error) {
                if (!isCurrent()) return;
                status.textContent = 'Could not load the shipping calendar.';
                status.hidden = false;
            }
        }

        function flexibleTableColumnEdges(layout)
        {
            const edges = new Set([0, FLEX_TABLE_TOTAL_UNITS]);
            for (const cell of layout.placements) {
                edges.add(cell.startUnit);
                edges.add(cell.startUnit + cell.widthUnits);
            }
            return [...edges].sort((a, b) => a - b);
        }

        function renderFlexibleTableStructureTools(preview, rowCount, columnCount)
        {
            const editor = preview.closest('.flex-table-editor');
            const select = (name, count) => {
                const selected = Math.min(Number(editor.dataset[name] || 0), count - 1);
                return `<select class="form-control form-control-sm d-inline-block w-auto" aria-label="${name === 'previewRow' ? 'Row' : 'Column'}" data-preview-selection="${name}" ${count ? '' : 'disabled'}>
                    ${Array.from({length: count}, (_, index) => `<option value="${index}" ${index === selected ? 'selected' : ''}>${index + 1}</option>`).join('')}
                </select>`;
            };

            return `
                <div class="flex-table-preview-structure">
                    <div class="flex-table-topbar-actions">
                        <label>Row ${select('previewRow', rowCount)}</label>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preview-row-layout ${rowCount ? '' : 'disabled'}>Row layout</button>
                        ${!isProductDataContent ? `<select class="form-control form-control-sm w-auto" aria-label="Link prices" data-preview-price-axis ${rowCount ? '' : 'disabled'}>
                            <option value="">Link prices…</option>
                            <option value="row">Link price row</option>
                            <option value="column">Link price column</option>
                        </select>` : ''}
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preview-structure="add-cell" ${rowCount ? '' : 'disabled'}>Add cell to row</button>
                    </div>
                    <div class="flex-table-topbar-actions">
                        <label>Column ${select('previewColumn', columnCount)}</label>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-preview-open-context aria-haspopup="menu" aria-expanded="false">Row &amp; column actions</button>
                    </div>
                    <div class="flex-table-topbar-actions">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preview-select-mode aria-pressed="false" ${rowCount ? '' : 'disabled'}>Select cells</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-preview-style ${rowCount ? '' : 'disabled'}>Edit Content Style</button>
                        <button type="button" class="btn btn-sm btn-primary" data-preview-merge disabled>Merge cells</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-preview-delete-cells disabled>Delete cells</button>
                    </div>
                </div>
                <div class="small text-danger" data-preview-structure-error role="status"></div>
            `;
        }

        function editFlexibleTableStructure(preview, editor, action)
        {
            const error = preview.querySelector('[data-preview-structure-error]');
            error.textContent = '';
            const blockId = editor.dataset.flexTableBlock;
            const data = collectFlexibleTableData(blockId);
            const layout = buildFlexibleTableLayout(data);
            if (layout.rowMeta.some(row => !row.valid)) {
                error.textContent = 'Fix the row width or span errors before changing the table structure.';
                return;
            }

            const rowIndex = Number(preview.querySelector('[data-preview-selection="previewRow"]').value);
            const columnIndex = Number(preview.querySelector('[data-preview-selection="previewColumn"]').value);
            const isRowAction = action.endsWith('-row');
            const insertsRow = action === 'add-row' || action === 'copy-row';
            if (action.startsWith('delete-') && !window.confirm(`Delete ${isRowAction ? 'row ' + (rowIndex + 1) : 'column ' + (columnIndex + 1)}? Cells contained entirely in it will be removed.`)) {
                return;
            }

            let result;
            if (action === 'add-cell') {
                result = addFlexibleTableCellToRow(data, layout, rowIndex, columnIndex);
            } else if (action === 'add-column') {
                result = addFlexibleTableColumn(data, layout, columnIndex);
            } else if (isRowAction) {
                result = changeFlexibleTableRows(data, layout, rowIndex, insertsRow, action === 'copy-row');
            } else {
                result = deleteFlexibleTableColumn(data, layout, columnIndex);
            }
            if (result) {
                error.textContent = result;
                return;
            }
            if (data.rows.some(row => row.cells.length > 30)) {
                error.textContent = 'A row can contain up to 30 cells.';
                return;
            }
            if (buildFlexibleTableLayout(data).rowMeta.some(row => !row.valid)) {
                error.textContent = 'This change cannot preserve the current merged cells.';
                return;
            }

            if (insertsRow) editor.dataset.previewRow = Math.min(rowIndex + 1, data.rows.length - 1);
            if (action === 'add-column') editor.dataset.previewColumn = columnIndex + 1;
            rerenderFlexibleTableFromPreview(preview, editor, data, action === 'add-cell'
                ? '[data-preview-structure="add-cell"]' : '[data-preview-open-context]');
        }

        function rerenderFlexibleTableFromPreview(preview, editor, data, focusSelector)
        {
            const previewTop = preview.getBoundingClientRect().top;
            rerenderFlexibleTable(editor.dataset.flexTableBlock, data);
            const nextPreview = editor.querySelector('[data-flex-table-preview]');
            if (!nextPreview) return;
            window.scrollBy(0, nextPreview.getBoundingClientRect().top - previewTop);
            const button = nextPreview.querySelector(focusSelector);
            (button || nextPreview).focus({preventScroll: true});
        }

        function updateFlexibleTableSelection(preview)
        {
            const count = preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]').length;
            for (const [selector, label, minimum] of [
                ['[data-preview-merge]', 'Merge cells', 2],
                ['[data-preview-delete-cells]', 'Delete cells', 1],
                ['[data-preview-style]', 'Edit Content Style', 0],
            ]) {
                const button = preview.querySelector(selector);
                button.disabled = count < minimum || (minimum === 0 && !preview.querySelector('.flex-table-preview-cell'));
                button.textContent = count ? `${label} (${count})` : label;
            }
            preview.querySelector('[data-preview-structure-error]').textContent = '';
        }

        function equalizeFlexibleTableCellWidths(preview, editor)
        {
            const data = collectFlexibleTableData(editor.dataset.flexTableBlock);
            const layout = buildFlexibleTableLayout(data);
            const error = preview.querySelector('[data-preview-structure-error]');
            error.textContent = '';
            if (!layout.valid) {
                error.textContent = 'Fix the row width or span errors before equalizing cells.';
                return;
            }

            const selected = new Set(Array.from(
                preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]'),
                button => button.dataset.previewSelectCell,
            ));
            const rows = data.rows.map(() => []);
            for (const placement of layout.placements) {
                for (let row = placement.rowIndex; row < placement.rowIndex + placement.rowspan; row++) {
                    rows[row].push(placement);
                }
            }

            const expected = new Map();
            const spanError = 'These merged cells cannot be equalized without moving an unselected cell. Try selecting a different range.';
            for (const row of rows) {
                row.sort((left, right) => left.startUnit - right.startUnit);
                for (let start = 0; start < row.length;) {
                    let end = start + 1;
                    const first = row[start];
                    const isSelected = selected.has(`${first.rowIndex}:${first.cellIndex}`);
                    if (isSelected) {
                        while (end < row.length && selected.has(`${row[end].rowIndex}:${row[end].cellIndex}`)) end++;
                    }
                    const last = row[end - 1];
                    const widths = distributeWidthUnits(last.startUnit + last.widthUnits - first.startUnit, end - start);
                    let left = first.startUnit;
                    for (let index = start; index < end; index++) {
                        const {cell} = row[index];
                        const width = widths[index - start];
                        const previous = expected.get(cell);
                        if (previous && (previous.left !== left || previous.width !== width)) {
                            error.textContent = spanError;
                            return;
                        }
                        expected.set(cell, {left, width});
                        left += width;
                    }
                    start = end;
                }
            }

            for (const [cell, {width}] of expected) cell.width = unitsToPercent(width);
            const next = buildFlexibleTableLayout(data);
            if (!next.valid || next.placements.some(({cell, startUnit}) => expected.get(cell).left !== startUnit)) {
                error.textContent = spanError;
                return;
            }
            rerenderFlexibleTableFromPreview(preview, editor, data, '[data-preview-select-mode]');
            restoreFlexibleTableSelection(editor, selected);
        }

        function restoreFlexibleTableSelection(editor, selection)
        {
            if (!selection.size) return;
            const next = editor.querySelector('[data-flex-table-preview]');
            next.querySelector('[data-preview-select-mode]').click();
            next.querySelectorAll('[data-preview-select-cell]').forEach(button => {
                button.setAttribute('aria-pressed', String(selection.has(button.dataset.previewSelectCell)));
            });
            updateFlexibleTableSelection(next);
        }

        function openFlexibleTableContentStyle(preview, editor)
        {
            const data = collectFlexibleTableData(editor.dataset.flexTableBlock);
            const layout = buildFlexibleTableLayout(data);
            const selection = new Set(Array.from(
                preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]'),
                button => button.dataset.previewSelectCell,
            ));
            const row = Number(editor.dataset.previewRow ?? 0);
            const column = Number(editor.dataset.previewColumn ?? 0);
            const active = layout.placements.find(cell => row >= cell.rowIndex && row < cell.rowIndex + cell.rowspan
                && column >= cell.startUnit && column < cell.startUnit + cell.widthUnits);
            const targets = selection.size
                ? layout.placements.filter(cell => selection.has(`${cell.rowIndex}:${cell.cellIndex}`))
                : [active].filter(Boolean);
            if (!targets.length) return;

            const dialog = preview.querySelector('.flex-table-preview-style-dialog');
            dialog.innerHTML = `
                <form method="dialog">
                    <h4 class="h6">Edit Content Style</h4>
                    <p class="small text-muted">Apply formatting to ${targets.length} selected ${targets.length === 1 ? 'cell' : 'cells'}.</p>
                    <label class="d-block">Font size
                        <select name="size" class="form-control" autofocus>
                            <option value="">Keep current size</option>
                            <option value="default">Use table default</option>
                            ${[10, 12, 13, 14, 16, 18, 20, 24, 28, 32, 48].map(size => `<option value="${size}">${size} px</option>`).join('')}
                        </select>
                    </label>
                    <label class="d-block">Text color
                        <input name="color" class="form-control" type="text" pattern="#[0-9A-Fa-f]{6}"
                            maxlength="7" placeholder="Keep current color">
                        <small class="text-muted">Enter a hex color such as #000000.</small>
                    </label>
                    <label class="d-block">Font weight
                        <select name="weight" class="form-control">
                            <option value="">Keep current weight</option>
                            <option value="400">Normal</option>
                            <option value="600">Semi-bold</option>
                            <option value="700">Bold</option>
                        </select>
                    </label>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-sm btn-secondary mr-2" data-cancel-style>Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </div>
                </form>`;
            const form = dialog.querySelector('form');
            form.querySelector('[data-cancel-style]').onclick = () => dialog.close();
            form.onsubmit = event => {
                event.preventDefault();
                const {size, color, weight} = Object.fromEntries(new FormData(form));
                dialog.close();
                if (!size && !color && !weight) return;
                targets.forEach(({cell}) => {
                    if (size) cell.font_size = size === 'default' ? null : Number(size);
                    if (color) cell.text_color = color;
                    if (weight) cell.font_weight = Number(weight);
                });
                rerenderFlexibleTableFromPreview(preview, editor, data, '[data-preview-style]');
                restoreFlexibleTableSelection(editor, selection);
            };
            dialog.showModal();
        }

        function editFlexibleTableSelectedCells(preview, editor, action)
        {
            const data = collectFlexibleTableData(editor.dataset.flexTableBlock);
            const selected = new Set(Array.from(
                preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]'),
                button => button.dataset.previewSelectCell,
            ));
            const result = action === 'delete'
                ? deleteFlexibleTableCells(data, selected)
                : mergeFlexibleTableCells(data, selected);
            if (result.error) {
                preview.querySelector('[data-preview-structure-error]').textContent = result.error;
                return;
            }
            if (action === 'delete' && !window.confirm(`Delete ${selected.size} selected ${selected.size === 1 ? 'cell' : 'cells'} and their contents?`)) return;

            editor.dataset.previewRow = result.rowIndex;
            editor.dataset.previewColumn = result.columnIndex;
            rerenderFlexibleTableFromPreview(preview, editor, data, '[data-preview-select-mode]');
        }

        function mergeFlexibleTableCells(data, selected)
        {
            const layout = buildFlexibleTableLayout(data);
            if (layout.rowMeta.some(row => !row.valid)) {
                return {error: 'Fix the row width or span errors before merging cells.'};
            }

            const cells = layout.placements.filter(cell => selected.has(`${cell.rowIndex}:${cell.cellIndex}`));
            if (cells.length < 2) return {error: 'Select at least two cells to merge.'};

            const left = Math.min(...cells.map(cell => cell.startUnit));
            const right = Math.max(...cells.map(cell => cell.startUnit + cell.widthUnits));
            const top = Math.min(...cells.map(cell => cell.rowIndex));
            const bottom = Math.max(...cells.map(cell => cell.rowIndex + cell.rowspan));
            const rowspan = bottom - top;
            const width = right - left;
            const area = cells.reduce((sum, cell) => sum + cell.widthUnits * cell.rowspan, 0);
            if (area !== width * rowspan) return {error: 'Select adjacent cells that form one rectangle.'};
            if (rowspan > 20) return {error: 'A merged cell can cover up to 20 rows.'};

            cells.sort((a, b) => a.rowIndex - b.rowIndex || a.startUnit - b.startUnit);
            const priceLinks = new Set(cells.map(({cell}) => cell.price_rule_id ? `${cell.price_rule_id}:${cell.price_quantity}` : ''));
            if (priceLinks.size > 1 && cells.some(({cell}) => cell.price_rule_id)) {
                return {error: 'Remove the different price links before merging these cells.'};
            }
            const days = new Set(cells.map(({cell}) => String(cell.business_days ?? '')).filter(value => value !== ''));
            if (days.size > 1) return {error: 'The selected cells have different business day counts. Make the counts match before merging.'};
            const images = cells.map(({cell}) => cell).filter(cell => cell.modal_image_url);
            const imageLinks = new Set(images.map(cell => JSON.stringify([cell.modal_image_url, cell.modal_image_label || 'MORE'])));
            if (imageLinks.size > 1) return {error: 'Remove the different cell images before merging these cells.'};
            const richContent = cells.some(({cell}) => cell.content_format === 'html');
            const content = cells.filter(({cell}) => cell.content.trim() !== '')
                .map(({cell}) => richContent ? flexibleTableCellHtml(cell) : cell.content)
                .join(richContent ? '<br>' : '\n');
            if (content.length > 20000) return {error: 'The merged text would exceed 20,000 characters.'};

            const first = cells[0];
            const merged = {
                ...first.cell,
                width: unitsToPercent(width),
                rowspan,
                content,
                content_format: richContent ? 'html' : 'plain',
                modal_image_url: images[0]?.modal_image_url ?? '',
                modal_image_label: images[0]?.modal_image_label ?? '',
                business_days: days.values().next().value ?? '',
                calculate_shipping_date: cells.some(({cell}) => cell.calculate_shipping_date && String(cell.business_days ?? '') !== ''),
            };
            const merging = new Set(cells);
            const rows = data.rows.map(() => []);
            for (const placement of layout.placements) {
                if (!merging.has(placement)) rows[placement.rowIndex].push(placement);
            }
            rows[top].push({...first, cell: merged});
            rows.forEach((placements, index) => {
                data.rows[index].cells = placements.sort((a, b) => a.startUnit - b.startUnit).map(placement => placement.cell);
            });

            const next = buildFlexibleTableLayout(data);
            const expected = new Map(layout.placements.filter(cell => !merging.has(cell)).map(cell => [cell.cell, cell.startUnit]));
            expected.set(merged, left);
            if (next.rowMeta.some(row => !row.valid) || next.placements.some(placement => expected.get(placement.cell) !== placement.startUnit)) {
                return {error: 'These cells cannot be merged without moving another cell.'};
            }
            return {rowIndex: top, columnIndex: flexibleTableColumnEdges(next).indexOf(left)};
        }

        function deleteFlexibleTableCells(data, selected)
        {
            const layout = buildFlexibleTableLayout(data);
            if (layout.rowMeta.some(row => !row.valid)) {
                return {error: 'Fix the row width or span errors before deleting cells.'};
            }

            const firstRemoved = layout.placements.find(cell => selected.has(`${cell.rowIndex}:${cell.cellIndex}`));
            if (!firstRemoved) return {error: 'Select at least one cell to delete.'};

            const grid = data.rows.map(() => Array(FLEX_TABLE_TOTAL_UNITS).fill(null));
            const remaining = layout.placements
                .filter(cell => !selected.has(`${cell.rowIndex}:${cell.cellIndex}`))
                .map(cell => ({...cell, nextCell: {...cell.cell}}));
            for (const cell of remaining) {
                for (let row = cell.rowIndex; row < cell.rowIndex + cell.rowspan; row++) {
                    grid[row].fill(cell, cell.startUnit, cell.startUnit + cell.widthUnits);
                }
            }

            // A cell can grow sideways only into space free on every row it spans.
            const extend = (cell, start, end, fromLeft) => {
                if (!cell) return 0;
                let left = fromLeft ? start : end;
                let right = left;
                const free = unit => {
                    for (let row = cell.rowIndex; row < cell.rowIndex + cell.rowspan; row++) {
                        if (grid[row][unit]) return false;
                    }
                    return true;
                };
                if (fromLeft) {
                    while (right < end && free(right)) right++;
                } else {
                    while (left > start && free(left - 1)) left--;
                }
                if (left === right) return 0;

                for (let row = cell.rowIndex; row < cell.rowIndex + cell.rowspan; row++) {
                    grid[row].fill(cell, left, right);
                }
                cell.startUnit = Math.min(cell.startUnit, left);
                cell.widthUnits += right - left;
                return right - left;
            };

            let filled;
            do {
                filled = 0;
                for (const row of grid) {
                    let start = 0;
                    while (start < row.length) {
                        if (row[start]) {
                            start++;
                            continue;
                        }
                        let end = start + 1;
                        while (end < row.length && !row[end]) end++;
                        const added = extend(row[start - 1], start, end, true);
                        filled += added + extend(row[end], start + added, end, false);
                        start = end;
                    }
                }
            } while (filled && grid.some(row => row.includes(null)));

            if (grid.some(row => row.includes(null))) {
                return {error: 'These cells cannot be removed without leaving a gap. Keep an adjacent cell, or use Delete row to remove a whole row.'};
            }

            const rows = data.rows.map(row => ({...row, cells: []}));
            const expected = new Map();
            remaining.sort((a, b) => a.rowIndex - b.rowIndex || a.startUnit - b.startUnit);
            for (const cell of remaining) {
                cell.nextCell.width = unitsToPercent(cell.widthUnits);
                rows[cell.rowIndex].cells.push(cell.nextCell);
                expected.set(cell.nextCell, cell.startUnit);
            }

            const next = buildFlexibleTableLayout({...data, rows});
            if (next.rowMeta.some(row => !row.valid) || next.placements.some(cell => expected.get(cell.cell) !== cell.startUnit)) {
                return {error: 'These cells cannot be removed without changing the merged layout. Adjust the row spans in Row layout first.'};
            }

            data.rows = rows;
            const replacement = grid[firstRemoved.rowIndex][firstRemoved.startUnit];
            return {rowIndex: firstRemoved.rowIndex, columnIndex: flexibleTableColumnEdges(next).indexOf(replacement.startUnit)};
        }

        function renderCustomTableRuleOptions(selected, placeholder)
        {
            const missing = selected && !customTableRulesById.has(String(selected));
            return `<option value="">${escapeHtml(placeholder)}</option>
                ${missing ? `<option value="${escapeHtml(selected)}" selected>Price rule unavailable</option>` : ''}
                ${customTablePriceRules.map(rule => `<option value="${rule.id}" ${String(rule.id) === String(selected) ? 'selected' : ''}>${escapeHtml(rule.label)}</option>`).join('')}`;
        }

        function openFlexibleTablePriceLinks(preview, editor, axis)
        {
            const byColumn = axis === 'column';
            const selection = byColumn ? 'previewColumn' : 'previewRow';
            const selectedIndex = Number(preview.querySelector(`[data-preview-selection="${selection}"]`).value);
            const data = collectFlexibleTableData(editor.dataset.flexTableBlock);
            const dialog = preview.querySelector('.flex-table-preview-layout-dialog');
            if (!dialog) return;

            const layout = buildFlexibleTableLayout(data);
            const {placements} = layout;
            const covers = (placement, unit) => placement.startUnit <= unit && unit < placement.startUnit + placement.widthUnits;
            let cells;
            let quantityHint;

            if (byColumn) {
                const edges = flexibleTableColumnEdges(layout);
                const priceUnit = edges[selectedIndex];
                const quantityColumn = selectedIndex === 0 ? 1 : 0;
                const quantityUnit = edges.length > 2 ? edges[quantityColumn] : undefined;

                cells = placements.filter(placement => placement.startUnit === priceUnit
                    && placement.rowspan === 1 && !covers(placement, quantityUnit))
                    .map(placement => ({
                        cell: placement.cell,
                        label: `Row ${placement.rowIndex + 1}`,
                        quantityCell: placements.find(candidate =>
                            covers(candidate, quantityUnit) && candidate.rowIndex <= placement.rowIndex
                            && candidate.rowIndex + candidate.rowspan > placement.rowIndex)?.cell,
                    }));
                quantityHint = quantityUnit === undefined
                    ? 'Enter the quantity for each price cell.'
                    : `Quantities are suggested from column ${quantityColumn + 1} in the same row.`;
            } else {
                const row = data.rows[selectedIndex];
                if (!row) return;
                const rowCells = placements.filter(placement => placement.rowIndex === selectedIndex);
                const headingCells = placements.filter(cell => cell.rowIndex < selectedIndex && cell.rowIndex + cell.rowspan === selectedIndex);
                cells = row.cells.map((cell, index) => {
                    const placement = rowCells.find(item => item.cellIndex === index);
                    const center = placement ? placement.startUnit + placement.widthUnits / 2 : -1;
                    return {
                        cell,
                        label: `Cell ${index + 1}`,
                        quantityCell: headingCells.find(heading => covers(heading, center))?.cell,
                    };
                });
                quantityHint = 'Quantities are suggested from the row above.';
            }

            const linkedRule = cells.find(({cell}) => cell.price_rule_id)?.cell.price_rule_id || '';

            dialog.innerHTML = `
                <form>
                    <h4 class="h6">Link prices for ${axis} ${selectedIndex + 1}</h4>
                    <label class="d-block">Product Price Rule
                        <select name="rule" class="form-control">${renderCustomTableRuleOptions(linkedRule, 'Choose a price rule')}</select>
                    </label>
                    <p class="small text-muted">${quantityHint} Leave a quantity blank to keep that cell manual.</p>
                    ${cells.length ? '' : '<p class="small text-muted">There are no individual price cells in this selection.</p>'}
                    ${cells.map(({cell, label, quantityCell}) => {
                        const match = quantityCell && flexibleTableCellText(quantityCell).normalize('NFKC').trim().match(/^([0-9][0-9,]*)\s*(?:個|本)?$/);
                        const quantity = cell.price_quantity || (match ? match[1].replace(/,/g, '') : '');
                        return `<label class="d-block mb-2">${label}
                            <input class="form-control form-control-sm" type="number" min="1" max="1000000000" step="1" data-price-quantity value="${escapeHtml(quantity)}">
                            <span class="small text-danger" data-price-tier-warning></span>
                        </label>`;
                    }).join('')}
                    <p class="small text-danger" data-price-links-error role="status"></p>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-sm btn-outline-danger mr-2" data-unlink-prices ${linkedRule ? '' : 'disabled'}>Unlink ${axis}</button>
                        <button type="button" class="btn btn-sm btn-secondary mr-2" data-cancel-price-links>Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary" ${cells.length ? '' : 'disabled'}>Apply</button>
                    </div>
                </form>`;

            const form = dialog.querySelector('form');
            const quantities = Array.from(form.querySelectorAll('[data-price-quantity]'));
            const warnings = form.querySelectorAll('[data-price-tier-warning]');
            const close = () => {
                dialog.close();
                dialog.setAttribute('aria-label', 'Row layout');
            };
            const save = ruleId => {
                cells.forEach(({cell}, index) => {
                    cell.price_rule_id = ruleId && quantities[index].value ? ruleId : '';
                    cell.price_quantity = cell.price_rule_id ? String(Number(quantities[index].value)) : '';
                });
                close();
                rerenderFlexibleTableFromPreview(preview, editor, data, '[data-preview-price-axis]');
            };
            const updateWarnings = () => {
                const rule = customTableRulesById.get(form.elements.rule.value);
                quantities.forEach((input, index) => {
                    warnings[index].textContent = rule && input.value && resolveCustomTablePrice(rule, input.value) === null
                        ? 'No price tier for this quantity' : '';
                });
            };
            form.oninput = updateWarnings;
            form.querySelector('[data-cancel-price-links]').onclick = close;
            form.querySelector('[data-unlink-prices]').onclick = () => save('');
            form.onsubmit = event => {
                event.preventDefault();
                const ruleId = form.elements.rule.value;
                if (!customTableRulesById.has(ruleId) || !quantities.some(input => input.value)) {
                    form.querySelector('[data-price-links-error]').textContent = 'Choose an available price rule and enter at least one quantity.';
                    return;
                }
                save(ruleId);
            };
            updateWarnings();
            dialog.setAttribute('aria-label', `Link price ${axis}`);
            dialog.showModal();
        }

        function openFlexibleTablePreviewRowLayout(preview, editor)
        {
            const rowIndex = Number(preview.querySelector('[data-preview-selection="previewRow"]').value);
            const data = collectFlexibleTableData(editor.dataset.flexTableBlock);
            const row = data.rows[rowIndex];
            const dialog = preview.querySelector('.flex-table-preview-layout-dialog');
            if (!row || !dialog) return;
            dialog.setAttribute('aria-label', 'Row layout');

            const inherited = buildFlexibleTableLayout(data).rowMeta[rowIndex].inheritedWidth;
            const availableUnits = Math.round((100 - inherited) * 2);
            const maxCells = Math.min(30, availableUnits);
            const maxSpan = Math.min(20, data.rows.length - rowIndex);
            const originalCells = row.cells;
            const cells = originalCells.map(cell => ({...cell}));

            dialog.innerHTML = `
                <form>
                    <h4 class="h6">Row ${rowIndex + 1} layout</h4>
                    <p class="small text-muted mb-2">Set cell widths to a total of ${availableUnits / 2}% in this row. Row Span sets how many rows a cell covers, including this one.</p>
                    <div class="flex-table-topbar-actions mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-layout-action="add">Add cell</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-layout-action="remove">Remove last cell</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-layout-action="balance">Distribute widths evenly</button>
                    </div>
                    <div data-layout-cells></div>
                    <div class="flex-table-row-background">
                        <label><input type="checkbox" name="useBackground" ${row.background_color ? 'checked' : ''}> Apply background to entire row</label>
                        <input class="form-control" type="color" name="backgroundColor" aria-label="Row background color" value="${escapeHtml(row.background_color || '#ffffff')}">
                    </div>
                    <p class="small text-danger mt-2 mb-0" data-layout-error role="status"></p>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-sm btn-secondary mr-2" data-layout-action="cancel">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </div>
                </form>
            `;

            const form = dialog.querySelector('form');
            const list = form.querySelector('[data-layout-cells]');
            const error = form.querySelector('[data-layout-error]');
            const renderCells = () => {
                list.innerHTML = cells.map((cell, index) => `
                    <div class="flex-table-layout-cell">
                        <strong>Cell ${index + 1}${cell.content ? ' · ' + escapeHtml(flexibleTableCellText(cell).slice(0, 60)) : ''}</strong>
                        <label>Width (%) <input class="form-control form-control-sm" type="number" min="0.5" max="100" step="0.5" required data-layout-width value="${escapeHtml(cell.width)}"></label>
                        <label>Row Span <input class="form-control form-control-sm" type="number" min="1" max="${maxSpan}" step="1" required data-layout-span value="${escapeHtml(cell.rowspan)}"></label>
                    </div>
                `).join('');
                form.querySelector('[data-layout-action="add"]').disabled = cells.length >= maxCells;
                form.querySelector('[data-layout-action="remove"]').disabled = !cells.length;
                form.querySelector('[data-layout-action="balance"]').disabled = !cells.length || cells.length > maxCells;
            };
            const readCells = () => {
                list.querySelectorAll('.flex-table-layout-cell').forEach((item, index) => {
                    cells[index].width = item.querySelector('[data-layout-width]').valueAsNumber;
                    cells[index].rowspan = item.querySelector('[data-layout-span]').valueAsNumber;
                });
            };

            form.onclick = event => {
                const button = event.target.closest('[data-layout-action]');
                if (!button || button.disabled) return;
                const action = button.dataset.layoutAction;
                if (action === 'cancel') {
                    dialog.close();
                    return;
                }
                readCells();
                if (action === 'add') {
                    const existing = originalCells[cells.length];
                    cells.push(existing ? {...existing} : defaultFlexibleCell(100));
                }
                if (action === 'remove') cells.pop();
                if (cells.length && cells.length <= maxCells) {
                    const widths = distributeWidthUnits(availableUnits, cells.length);
                    cells.forEach((cell, index) => { cell.width = unitsToPercent(widths[index]); });
                }
                error.textContent = '';
                renderCells();
            };

            form.onsubmit = event => {
                event.preventDefault();
                readCells();
                row.cells = cells;
                row.background_color = form.elements.useBackground.checked ? form.elements.backgroundColor.value : '';
                const rowStatus = buildFlexibleTableLayout(data).rowMeta[rowIndex];
                if (!rowStatus.valid) {
                    error.textContent = rowStatus.errors.join(' ');
                    return;
                }
                if (cells.length < originalCells.length && !window.confirm('Remove the extra cells from this row?')) return;

                dialog.close();
                rerenderFlexibleTableFromPreview(preview, editor, data, '[data-preview-row-layout]');
            };

            renderCells();
            dialog.showModal();
        }

        function changeFlexibleTableRows(data, layout, rowIndex, isAdd, copy = false)
        {
            const placements = layout.placements;
            if (isAdd) {
                if (data.rows.length >= 100) return 'A table can contain up to 100 rows.';

                const insertAt = data.rows.length ? rowIndex + 1 : 0;
                const reference = placements.filter(cell => cell.rowIndex <= rowIndex && cell.rowIndex + cell.rowspan > rowIndex);
                if (reference.some(cell => cell.rowspan >= 20 && cell.rowIndex + cell.rowspan > insertAt)) {
                    return 'Adding a row here would make a merged cell span more than 20 rows.';
                }

                const cells = [];
                for (const placement of reference.sort((a, b) => a.startUnit - b.startUnit)) {
                    if (placement.rowIndex + placement.rowspan > insertAt) {
                        placement.cell.rowspan++;
                    } else if (copy) {
                        cells.push({...placement.cell, id: generateFlexCellId(), rowspan: 1});
                    } else {
                        cells.push(defaultFlexibleCell(unitsToPercent(placement.widthUnits)));
                    }
                }
                if (!data.rows.length) cells.push(defaultFlexibleCell(100));
                const source = copy ? data.rows[rowIndex] : null;
                data.rows.splice(insertAt, 0, {
                    id: generateFlexRowId(),
                    height: source?.height ?? 0,
                    background_color: source?.background_color ?? '',
                    cells,
                });
                return;
            }

            if (data.rows.length <= 1) return 'Keep at least one row.';
            const carried = [];
            for (const placement of placements) {
                if (placement.rowIndex < rowIndex && placement.rowIndex + placement.rowspan > rowIndex) {
                    placement.cell.rowspan--;
                }
                if (placement.rowIndex === rowIndex && placement.rowspan > 1) {
                    placement.cell.rowspan--;
                    carried.push(placement);
                }
            }
            if (carried.length) {
                const next = placements.filter(cell => cell.rowIndex === rowIndex + 1);
                data.rows[rowIndex + 1].cells = [...next, ...carried]
                    .sort((a, b) => a.startUnit - b.startUnit).map(placement => placement.cell);
            }
            data.rows.splice(rowIndex, 1);
        }

        function addFlexibleTableCellToRow(data, layout, rowIndex, columnIndex)
        {
            const row = data.rows[rowIndex];
            if (row.cells.length >= 30) return 'A row can contain up to 30 cells.';

            const start = flexibleTableColumnEdges(layout)[columnIndex];
            const placements = layout.placements.filter(cell => cell.rowIndex === rowIndex)
                .sort((a, b) => a.startUnit - b.startUnit);
            const candidates = placements.filter(cell => cell.rowspan === 1 && cell.widthUnits >= 2);
            const source = candidates.find(cell => cell.startUnit <= start && cell.startUnit + cell.widthUnits > start)
                ?? candidates.find(cell => cell.startUnit > start)
                ?? candidates.at(-1);
            if (!source) return 'There is no cell in this row that can be split. Use Row layout to adjust its widths or row spans.';

            const addedUnits = Math.floor(source.widthUnits / 2);
            source.cell.width = unitsToPercent(source.widthUnits - addedUnits);
            row.cells = placements.map(placement => placement.cell);
            row.cells.splice(placements.indexOf(source) + 1, 0, defaultFlexibleCell(unitsToPercent(addedUnits)));
        }

        function addFlexibleTableColumn(data, layout, columnIndex)
        {
            const edges = flexibleTableColumnEdges(layout);
            const widths = edges.slice(1).map((edge, index) => edge - edges[index]);
            if (widths.length >= FLEX_TABLE_TOTAL_UNITS) return 'The table has no room for another column.';

            const donor = widths[columnIndex] > 1 ? columnIndex : widths.indexOf(Math.max(...widths));
            const addedWidth = Math.floor(widths[donor] / 2);
            const boundary = edges[columnIndex + 1];
            const donorStart = edges[donor];
            const rows = data.rows.map(() => []);
            const covered = new Set();

            for (const placement of layout.placements) {
                const start = placement.startUnit;
                const end = start + placement.widthUnits;
                let width = placement.widthUnits;
                if (start <= donorStart && end > donorStart) width -= addedWidth;
                if (start < boundary && end > boundary) {
                    // Keep cells that already span this boundary merged.
                    width += addedWidth;
                    for (let row = placement.rowIndex; row < placement.rowIndex + placement.rowspan; row++) {
                        covered.add(row);
                    }
                }
                placement.cell.width = unitsToPercent(width);
                rows[placement.rowIndex].push(placement);
            }

            rows.forEach((placements, index) => {
                if (!covered.has(index)) {
                    placements.push({startUnit: boundary - 0.5, cell: defaultFlexibleCell(unitsToPercent(addedWidth))});
                }
                data.rows[index].cells = placements.sort((a, b) => a.startUnit - b.startUnit).map(placement => placement.cell);
            });
        }

        function deleteFlexibleTableColumn(data, layout, columnIndex)
        {
            const edges = flexibleTableColumnEdges(layout);
            const widths = edges.slice(1).map((edge, index) => edge - edges[index]);
            if (widths.length <= 1) return 'Keep at least one column.';

            const rows = data.rows.map(() => []);
            const edgeIndexes = new Map(edges.map((edge, index) => [edge, index]));
            const neighbor = columnIndex > 0 ? columnIndex - 1 : 1;
            widths[neighbor] += widths[columnIndex];
            widths[columnIndex] = 0;

            for (const placement of layout.placements) {
                const start = edgeIndexes.get(placement.startUnit);
                const end = edgeIndexes.get(placement.startUnit + placement.widthUnits);
                const width = widths.slice(start, end).reduce((total, units) => total + units, 0);
                if (!width) continue;
                placement.cell.width = unitsToPercent(width);
                rows[placement.rowIndex].push(placement);
            }

            rows.forEach((placements, index) => {
                data.rows[index].cells = placements.sort((a, b) => a.startUnit - b.startUnit).map(placement => placement.cell);
            });
        }

        function renderFlexibleTablePreviewDescription(container, description)
        {
            const template = document.createElement('template');
            template.innerHTML = description;
            const tags = new Set(['P', 'DIV', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'A', 'UL', 'OL', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE', 'SPAN']);
            // CKEditor supports formatted text here. Copy only its markup and safe link URLs.
            for (const element of template.content.querySelectorAll('*')) {
                if (element.namespaceURI !== 'http://www.w3.org/1999/xhtml' || !tags.has(element.tagName)) {
                    element.remove();
                    continue;
                }

                const href = element.tagName === 'A' ? element.getAttribute('href') : null;
                for (const attribute of Array.from(element.attributes)) element.removeAttribute(attribute.name);
                if (href && /^(https?:\/\/|mailto:|\/|#)/i.test(href)) {
                    element.setAttribute('href', href);
                    element.setAttribute('target', '_blank');
                    element.setAttribute('rel', 'noopener noreferrer');
                }
            }
            container.replaceChildren(template.content);
        }

        function flexibleTableCellHtml(cell)
        {
            return cell.content_format === 'html' ? sanitizeRichTextEditorHtml(cell.content) : formatMultiline(cell.content);
        }

        function flexibleTableCellText(cell)
        {
            if (cell.content_format !== 'html') return cell.content;
            const template = document.createElement('template');
            template.innerHTML = flexibleTableCellHtml(cell).replace(/<br\s*\/?>/gi, '\n');
            return template.content.textContent;
        }

        function renderFlexibleTablePreviewCell(row, cell, rowIndex, cellIndex, data, columns, readOnly = false)
        {
            const rowSpan = Math.min(cell.rowspan, data.rows.length - rowIndex);
            const heightRowIndex = rowIndex + rowSpan - 1;
            const showDayCount = data.enable_business_days_switch && data.show_business_days;
            const isLinkedPrice = !isProductDataContent && Boolean(cell.price_rule_id);
            const rule = customTableRulesById.get(String(cell.price_rule_id));
            const linkedPrice = resolveCustomTablePrice(rule, cell.price_quantity, cell.price_display_format, cell.price_display_tax);
            const richContent = !isLinkedPrice && cell.content_format === 'html';
            const hasDayCount = !isLinkedPrice && cell.business_days !== '' && cell.business_days != null;
            const hasCalculatedDate = data.calculate_shipping_dates && cell.calculate_shipping_date && hasDayCount;
            const displayText = isLinkedPrice ? (linkedPrice ?? '—') : (hasCalculatedDate ? flexibleTableCellText(cell) : cell.content);
            const displayHtml = richContent ? flexibleTableCellHtml(cell) : formatMultiline(displayText);
            const text = escapeHtml(displayText);
            const cellLabel = `row ${rowIndex + 1}, cell ${cellIndex + 1}`;
            const pinCell = data.pin_first_column && columns?.start === 0 && percentToGridUnits(cell.width) < FLEX_TABLE_TOTAL_UNITS;
            const cellAttributes = `colspan="${percentToGridUnits(cell.width)}" rowspan="${rowSpan}"
                style="background: ${escapeHtml(row.background_color || cell.background_color)};
                       color: ${escapeHtml(cell.text_color)};
                       text-align: ${escapeHtml(cell.align)};
                       vertical-align: ${escapeHtml(cell.vertical_align)};
                       --custom-table-cell-padding: ${normalizeFlexPadding(cell.padding)}px;
                       ${cell.font_size ? `--custom-table-cell-font-size: ${cell.font_size}px;` : ''}
                       font-weight: ${cell.font_weight};"`;
            const shippingDate = hasCalculatedDate ? `<span data-preview-shipping-days="${escapeHtml(cell.business_days)}" data-fallback-text="${text}">${text || '—'}</span>` : '';
            const dayCount = hasDayCount ? `<span class="store-custom-table-business-days" data-custom-table-day-count ${showDayCount ? '' : 'hidden'}>${escapeHtml(cell.business_days)}日</span>` : '';
            const imageBadge = cell.modal_image_url
                ? `<span class="store-custom-table-image-badge">${escapeHtml(cell.modal_image_label.trim() || 'MORE')}</span>`
                : '';

            if (readOnly) {
                return `<td class="${pinCell ? 'store-custom-table-first-column' : ''}" ${cellAttributes}>
                    ${hasCalculatedDate ? shippingDate : (richContent ? `<div class="store-custom-table-rich-text">${displayHtml}</div>` : displayHtml)}
                    ${imageBadge}
                    ${dayCount}
                </td>`;
            }

            return `
                <td class="flex-table-preview-cell ${pinCell ? 'store-custom-table-first-column' : ''}"
                    data-preview-row-index="${rowIndex}" data-preview-cell-index="${cellIndex}"
                    data-preview-column-index="${columns?.start ?? 0}"
                    ${cellAttributes}>
                    <span class="flex-table-preview-width-label" aria-hidden="true">${unitsToPercent(percentToGridUnits(cell.width))}%</span>
                    <div class="flex-table-preview-text" ${hasCalculatedDate ? 'hidden' : ''}>
                        ${richContent ? `<div class="flex-table-preview-rich-content store-custom-table-rich-text"
                            contenteditable="true" role="textbox" aria-multiline="true" aria-label="Edit ${cellLabel}">${displayHtml}</div>` : `
                            <div class="flex-table-preview-text-mirror" aria-hidden="true">${displayHtml}</div>
                            <textarea class="flex-table-preview-input" rows="1" aria-label="Edit ${cellLabel}" ${isLinkedPrice ? 'readonly' : ''}>${'\n' + text}</textarea>`}
                    </div>
                    ${isLinkedPrice && linkedPrice == null ? `<small class="text-danger">${rule ? 'No price tier for this quantity' : 'Price rule unavailable'}</small>` : ''}
                    ${shippingDate}
                    ${imageBadge}
                    ${dayCount}
                    <div class="flex-table-preview-actions">
                        ${isLinkedPrice ? `<button type="button" class="flex-table-preview-action" data-edit-linked-price
                            title="Edit as manual text" aria-label="Edit ${cellLabel} as manual text">Aa</button>` : ''}
                        <button type="button" class="flex-table-preview-action flex-table-preview-days-button" title="Edit business days" aria-label="Edit business days for ${cellLabel}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
                                <rect x="3" y="5" width="18" height="16" rx="2"/>
                                <path d="M3 10h18M8 3v4m8-4v4"/>
                            </svg>
                        </button>
                        <button type="button" class="flex-table-preview-action flex-table-preview-image-button" title="Edit cell image" aria-label="Edit image for ${cellLabel}" aria-haspopup="dialog">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="9" cy="8" r="1"/>
                                <path d="m3 17 4-4 3 3 4-5 7 7"/>
                            </svg>
                        </button>
                        <button type="button" class="flex-table-preview-action flex-table-preview-edit-button" title="Go to cell settings" aria-label="Go to settings for ${cellLabel}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="m4 16-1 5 5-1L21 7l-4-4L4 16zm10-10 4 4"/>
                            </svg>
                        </button>
                    </div>
                    <button type="button" class="flex-table-preview-resize" data-height-row-index="${heightRowIndex}"
                        title="Drag to resize row. Use arrow keys to adjust or Home for automatic height."
                        aria-label="Resize row ${heightRowIndex + 1}">
                        <span class="flex-table-preview-height-label" aria-hidden="true"></span>
                    </button>
                    ${columns?.right != null ? `
                        <button type="button" class="flex-table-preview-resize-width" data-preview-width-boundary="${columns.right}"
                            title="Drag left or right to resize columns"
                            aria-label="Resize column boundary after ${cellLabel}"></button>
                    ` : ''}
                    <button type="button" class="flex-table-preview-select-cell" data-preview-select-cell="${rowIndex}:${cellIndex}"
                        aria-label="Select ${cellLabel}" aria-pressed="false"></button>
                </td>
            `;
        }

        function getFlexibleTableCellField(previewCell, field)
        {
            const editor = previewCell.closest('.flex-table-editor');
            const rowIndex = Number(previewCell.dataset.previewRowIndex);
            const cellIndex = Number(previewCell.dataset.previewCellIndex);
            const rowEditor = editor?.querySelector(`.flex-table-row-editor[data-row-index="${rowIndex}"]`);
            const cellEditor = rowEditor?.querySelector(`.flex-table-cell-editor[data-cell-index="${cellIndex}"]`);

            return cellEditor?.querySelector(`.flex-cell-field[data-field="${field}"]`);
        }

        function syncFlexibleTablePriceControls(cell)
        {
            const linked = Boolean(cell.querySelector('[data-field="price_rule_id"]').value);
            const format = cell.querySelector('[data-field="price_display_format"]').value;
            cell.querySelector('[data-custom-table-price-format]').hidden = !linked;
            cell.querySelector('[data-custom-table-price-tax]').hidden = !linked || format !== 'total_and_unit';
        }

        function editFlexibleTableLinkedPrice(previewCell, editor)
        {
            const source = getFlexibleTableCellField(previewCell, 'price_rule_id');
            const quantity = getFlexibleTableCellField(previewCell, 'price_quantity');
            const content = getFlexibleTableCellField(previewCell, 'content');
            const format = getFlexibleTableCellField(previewCell, 'content_format');
            if (!source?.value || !quantity || !content || !format) return;
            if (!window.confirm('Switch this cell to manual text? It will stop updating from the Product Price Rule.')) return;

            const displayFormat = getFlexibleTableCellField(previewCell, 'price_display_format');
            const tax = getFlexibleTableCellField(previewCell, 'price_display_tax');
            const price = resolveCustomTablePrice(customTableRulesById.get(source.value), quantity.value, displayFormat?.value, tax?.value);
            if (price !== null) {
                content.value = price;
                format.value = 'plain';
                const surface = content.closest('.rich-text-editor')?.querySelector('.rich-text-surface');
                if (surface) surface.innerHTML = formatMultiline(price);
            }
            source.value = '';
            quantity.value = '';
            syncFlexibleTablePriceControls(source.closest('.flex-table-cell-editor'));
            const {previewRowIndex, previewCellIndex} = previewCell.dataset;
            updateFlexibleTableLiveState(editor.dataset.flexTableBlock);
            const cell = editor.querySelector(`[data-preview-row-index="${previewRowIndex}"][data-preview-cell-index="${previewCellIndex}"]`);
            const input = cell?.querySelector('.flex-table-preview-input, .flex-table-preview-rich-content');
            input?.focus();
            if (input instanceof HTMLTextAreaElement) input.select();
        }

        function openFlexibleTableCellSettings(contentField)
        {
            const panel = contentField.closest('.flex-table-advanced');
            panel.querySelectorAll('.is-edit-target').forEach(target => target.classList.remove('is-edit-target'));
            contentField.closest('.flex-table-row-editor').classList.add('is-edit-target');
            contentField.closest('.flex-table-cell-editor').classList.add('is-edit-target');
            panel.classList.add('is-cell-focused');
            panel.open = true;

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const surface = contentField.closest('.rich-text-editor')?.querySelector('.rich-text-surface') ?? contentField;
            surface.scrollIntoView({behavior: reduceMotion ? 'instant' : 'smooth', block: 'center'});
            surface.focus({preventScroll: true});
        }

        function editFlexibleTablePreviewBusinessDays(preview, previewCell)
        {
            const field = getFlexibleTableCellField(previewCell, 'business_days');
            const calculateField = getFlexibleTableCellField(previewCell, 'calculate_shipping_date');
            const dialog = preview.querySelector('.flex-table-preview-days-dialog');
            if (!field || !calculateField || !dialog) return;

            const input = dialog.querySelector('[data-preview-business-days-input]');
            const calculateInput = dialog.querySelector('[data-preview-calculate-shipping-date]');
            input.value = field.value;
            if (calculateInput) calculateInput.checked = calculateField.checked;
            dialog.querySelector('[data-preview-business-days-cancel]').onclick = () => dialog.close();
            dialog.querySelector('form').onsubmit = event => {
                event.preventDefault();
                const value = input.value === '' ? '' : String(input.valueAsNumber);
                field.value = value;
                if (calculateInput) calculateField.checked = calculateInput.checked;
                dialog.close();
                updateFlexibleTableLiveState(preview.closest('.flex-table-editor').dataset.flexTableBlock);
                preview.querySelector(
                    `[data-preview-row-index="${previewCell.dataset.previewRowIndex}"][data-preview-cell-index="${previewCell.dataset.previewCellIndex}"] .flex-table-preview-days-button`
                )?.focus({preventScroll: true});
            };
            dialog.showModal();
        }


        function editFlexibleTablePreviewImage(preview, previewCell)
        {
            const urlField = getFlexibleTableCellField(previewCell, 'modal_image_url');
            const labelField = getFlexibleTableCellField(previewCell, 'modal_image_label');
            const dialog = preview.querySelector('.flex-table-preview-image-dialog');
            if (!urlField || !labelField || !dialog) return;

            const form = dialog.querySelector('form');
            const urlInput = dialog.querySelector('[data-preview-cell-image-url]');
            const label = dialog.querySelector('[data-preview-cell-image-label]');
            const file = dialog.querySelector('[data-preview-cell-image-file]');
            const status = dialog.querySelector('[data-preview-cell-image-status]');
            const thumb = dialog.querySelector('[data-preview-cell-image-thumb]');
            const applyButton = form.querySelector('[type="submit"]');
            const showThumb = () => {
                const source = urlInput.value.trim();
                const url = /[\s\\]/.test(source) ? null : normalizeRichTextImageUrl(source);
                urlInput.setCustomValidity(source && !url ? 'Use a local path or an HTTP/HTTPS image URL.' : '');
                thumb.hidden = !url;
                if (url) thumb.src = url;
                else thumb.removeAttribute('src');
            };

            urlInput.value = urlField.value;
            label.value = labelField.value;
            status.textContent = 'Clear the URL to remove the image.';
            file.value = '';
            file.disabled = false;
            applyButton.disabled = false;
            urlInput.oninput = showThumb;
            showThumb();

            const apply = event => {
                event.preventDefault();
                urlField.value = urlInput.value.trim();
                labelField.value = label.value.trim();
                dialog.close();
                updateFlexibleTableLiveState(preview.closest('.flex-table-editor').dataset.flexTableBlock);
                preview.querySelector(
                    `[data-preview-row-index="${previewCell.dataset.previewRowIndex}"][data-preview-cell-index="${previewCell.dataset.previewCellIndex}"] .flex-table-preview-image-button`
                )?.focus({preventScroll: true});
                preview.dispatchEvent(new Event('change', {bubbles: true}));
            };
            form.onsubmit = apply;
            dialog.querySelector('[data-preview-cell-image-cancel]').onclick = () => dialog.close();
            file.onchange = async () => {
                const image = file.files[0];
                if (!image) return;
                file.disabled = true;
                applyButton.disabled = true;
                status.textContent = 'Uploading...';
                try {
                    const url = await uploadSingleImageFile(image);
                    if (form.onsubmit !== apply || !dialog.open) return;
                    urlInput.value = url;
                    showThumb();
                    status.textContent = 'Uploaded. Click Apply to use this image.';
                } catch (error) {
                    if (form.onsubmit === apply && dialog.open) status.textContent = formatError(error);
                } finally {
                    if (form.onsubmit === apply && dialog.open) {
                        file.value = '';
                        file.disabled = false;
                        applyButton.disabled = false;
                    }
                }
            };
            dialog.showModal();
        }

        function selectFlexibleTablePreviewCell(preview, editor, cell, pointerY = null)
        {
            const row = pointerY === null ? null : Array.from(cell.closest('table').rows).find(candidate => {
                const bounds = candidate.getBoundingClientRect();
                return pointerY >= bounds.top && pointerY < bounds.bottom;
            });
            editor.dataset.previewRow = row?.dataset.previewHeightRow ?? cell.dataset.previewRowIndex;
            editor.dataset.previewColumn = cell.dataset.previewColumnIndex;
            preview.querySelector('[data-preview-selection="previewRow"]').value = editor.dataset.previewRow;
            preview.querySelector('[data-preview-selection="previewColumn"]').value = editor.dataset.previewColumn;
        }

        function flexibleTablePreviewHeightTarget(preview, index)
        {
            const row = preview.querySelector(`[data-preview-height-row="${index}"]`);
            const input = preview.closest('.flex-table-editor')
                ?.querySelector(`.flex-table-row-editor[data-row-index="${index}"] .flex-row-height-input`);

            return row && input ? {row, input} : null;
        }

        function setFlexibleTablePreviewHeight({row, input}, height)
        {
            const value = normalizeFlexRowHeight(height);
            input.value = value;
            row.style.height = value > 0 ? `${value}px` : 'auto';
        }

        function openFlexibleTableRowHeight(preview, editor)
        {
            const indexes = new Set();
            preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]').forEach(button => {
                const cell = button.closest('td');
                const first = Number(cell.dataset.previewRowIndex);
                for (let index = first; index < first + cell.rowSpan; index++) indexes.add(index);
            });
            if (!indexes.size) indexes.add(Number(editor.dataset.previewRow ?? 0));

            const targets = Array.from(indexes, index => flexibleTablePreviewHeightTarget(preview, index)).filter(Boolean);
            if (!targets.length) return;

            const dialog = preview.querySelector('.flex-table-preview-height-dialog');
            const form = dialog.querySelector('form');
            const height = form.elements.height;
            const current = targets[0].input.value;
            height.value = targets.every(target => target.input.value === current) ? current : '';
            dialog.querySelector('[data-preview-height-summary]').textContent =
                `Apply the same height to ${targets.length} ${targets.length === 1 ? 'row' : 'rows'}.`;
            dialog.querySelector('[data-preview-height-cancel]').onclick = () => dialog.close();
            form.onsubmit = event => {
                event.preventDefault();
                targets.forEach(target => setFlexibleTablePreviewHeight(target, height.valueAsNumber));
                dialog.close();
            };
            dialog.showModal();
            height.select();
        }

        let activeFlexibleTableContextMenu;

        function openFlexibleTableContextMenu(preview, editor, invoker, x, y)
        {
            activeFlexibleTableContextMenu?.();
            const rowCount = preview.querySelector('[data-preview-selection="previewRow"]').options.length;
            const columnCount = preview.querySelector('[data-preview-selection="previewColumn"]').options.length;
            const selectedCount = preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]').length;
            const actions = [
                ['add-row', 'Add row', rowCount >= 100],
                ['copy-row', 'Copy row', rowCount === 0 || rowCount >= 100],
                ['set-row-height', 'Set row height…', rowCount === 0],
                ['equalize-cell-widths', 'Equalize selected widths', selectedCount < 2],
                ['delete-row', 'Delete row', rowCount <= 1],
                ['add-column', 'Add column', columnCount === 0 || columnCount >= FLEX_TABLE_TOTAL_UNITS],
                ['delete-column', 'Delete column', columnCount <= 1],
            ];
            const menu = document.createElement('div');
            menu.className = 'flex-table-context-menu';
            menu.setAttribute('role', 'menu');
            menu.setAttribute('aria-label', 'Custom Table actions');
            menu.innerHTML = actions.map(([action, label, disabled]) => `
                <button type="button" class="btn btn-sm${action.startsWith('delete-') ? ' text-danger' : ''}" role="menuitem"
                    data-table-menu-action="${action}" ${disabled ? 'disabled' : ''}>${label}</button>
            `).join('');

            const listeners = new AbortController();
            const close = (restoreFocus = false) => {
                listeners.abort();
                menu.remove();
                if (invoker.matches('[data-preview-open-context]')) invoker.setAttribute('aria-expanded', 'false');
                activeFlexibleTableContextMenu = null;
                if (restoreFocus && invoker.isConnected) invoker.focus({preventScroll: true});
            };
            activeFlexibleTableContextMenu = close;
            document.body.append(menu);
            menu.style.left = Math.max(8, Math.min(x, document.documentElement.clientWidth - menu.offsetWidth - 8)) + 'px';
            menu.style.top = Math.max(8, Math.min(y, window.innerHeight - menu.offsetHeight - 8)) + 'px';
            if (invoker.matches('[data-preview-open-context]')) invoker.setAttribute('aria-expanded', 'true');

            const enabled = Array.from(menu.querySelectorAll('button:not(:disabled)'));
            (enabled[0] ?? invoker).focus({preventScroll: true});
            menu.addEventListener('click', event => {
                const button = event.target.closest('[data-table-menu-action]');
                if (!button || button.disabled) return;
                close(true);
                if (!preview.isConnected) return;
                if (button.dataset.tableMenuAction === 'set-row-height') {
                    openFlexibleTableRowHeight(preview, editor);
                } else if (button.dataset.tableMenuAction === 'equalize-cell-widths') {
                    equalizeFlexibleTableCellWidths(preview, editor);
                } else {
                    editFlexibleTableStructure(preview, editor, button.dataset.tableMenuAction);
                }
            }, {signal: listeners.signal});
            menu.addEventListener('keydown', event => {
                if (event.key === 'Escape' || event.key === 'Tab') {
                    if (event.key === 'Escape') event.preventDefault();
                    close(true);
                    return;
                }
                const index = enabled.indexOf(document.activeElement);
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    enabled[(index + (event.key === 'ArrowDown' ? 1 : -1) + enabled.length) % enabled.length]?.focus();
                } else if (event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    enabled[event.key === 'Home' ? 0 : enabled.length - 1]?.focus();
                }
            }, {signal: listeners.signal});
            document.addEventListener('pointerdown', event => {
                if (!menu.contains(event.target) && !invoker.contains(event.target)) close();
            }, {capture: true, signal: listeners.signal});
            window.addEventListener('scroll', event => {
                if (!menu.contains(event.target instanceof Node ? event.target : null)) close();
            }, {capture: true, signal: listeners.signal});
            window.addEventListener('resize', () => close(), {signal: listeners.signal});
        }

        function bindFlexibleTablePreviewEditing()
        {
            document.querySelectorAll('.flex-table-preview').forEach(preview => {
                if (preview.dataset.previewEditingBound) return;
                preview.dataset.previewEditingBound = '1';
                const editor = preview.closest('.flex-table-editor');
                bindFlexibleTablePreviewResize(preview);
                bindFlexibleTablePreviewWidthResize(preview, editor);

                let selectionDrag = null;
                let draggedSelection = false;
                preview.addEventListener('pointerdown', event => {
                    if (!event.isPrimary || event.button !== 0) return;
                    draggedSelection = false;
                    const start = event.target.closest('[data-preview-select-cell]');
                    if (!start || !preview.classList.contains('is-selecting')) return;
                    selectionDrag = {start, x: event.clientX, y: event.clientY, pointerId: event.pointerId};
                    start.setPointerCapture(event.pointerId);
                });
                preview.addEventListener('pointermove', event => {
                    if (selectionDrag?.pointerId !== event.pointerId) return;
                    if (!draggedSelection && Math.hypot(event.clientX - selectionDrag.x, event.clientY - selectionDrag.y) < 5) return;
                    const end = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-preview-select-cell]');
                    if (!end || !preview.contains(end)) return;
                    draggedSelection = true;
                    const first = selectionDrag.start.getBoundingClientRect();
                    const last = end.getBoundingClientRect();
                    const left = Math.min(first.left, last.left);
                    const right = Math.max(first.right, last.right);
                    const top = Math.min(first.top, last.top);
                    const bottom = Math.max(first.bottom, last.bottom);
                    preview.querySelectorAll('[data-preview-select-cell]').forEach(button => {
                        const bounds = button.getBoundingClientRect();
                        const covered = bounds.left < right && bounds.right > left && bounds.top < bottom && bounds.bottom > top;
                        button.setAttribute('aria-pressed', String(covered));
                    });
                    updateFlexibleTableSelection(preview);
                });
                const finishSelectionDrag = event => {
                    if (selectionDrag?.pointerId === event.pointerId) selectionDrag = null;
                };
                preview.addEventListener('lostpointercapture', finishSelectionDrag);
                preview.addEventListener('pointerup', finishSelectionDrag);
                preview.addEventListener('pointercancel', finishSelectionDrag);

                preview.addEventListener('contextmenu', event => {
                    const cell = event.target.closest('.flex-table-preview-cell');
                    if (!cell) return;
                    event.preventDefault();
                    const keyboard = event.clientX === 0 && event.clientY === 0;
                    const bounds = cell.getBoundingClientRect();
                    selectFlexibleTablePreviewCell(preview, editor, cell, keyboard ? null : event.clientY);
                    openFlexibleTableContextMenu(preview, editor, cell.querySelector('.flex-table-preview-input') ?? preview,
                        keyboard ? bounds.left : event.clientX, keyboard ? bounds.bottom : event.clientY);
                });

                preview.addEventListener('keydown', event => {
                    if (event.key !== 'ContextMenu' && !(event.shiftKey && event.key === 'F10')) return;
                    const cell = event.target.closest('.flex-table-preview-cell');
                    if (!cell) return;
                    event.preventDefault();
                    const bounds = cell.getBoundingClientRect();
                    selectFlexibleTablePreviewCell(preview, editor, cell);
                    openFlexibleTableContextMenu(preview, editor, event.target, bounds.left, bounds.bottom);
                });

                preview.addEventListener('change', event => {
                    const select = event.target.closest('[data-preview-selection]');
                    if (select) editor.dataset[select.dataset.previewSelection] = select.value;
                    if (event.target.matches('[data-preview-price-axis]') && event.target.value) {
                        const axis = event.target.value;
                        event.target.value = '';
                        openFlexibleTablePriceLinks(preview, editor, axis);
                    }
                    if (event.target.matches('[data-preview-shipping-reference]')) {
                        editor.dataset.shippingReference = event.target.value;
                        renderFlexibleTableShippingDates(preview);
                    }
                });

                preview.addEventListener('click', event => {
                    if (!(event.target instanceof Element)) return;
                    const actionsButton = event.target.closest('[data-preview-open-context]');
                    if (actionsButton) {
                        if (actionsButton.getAttribute('aria-expanded') === 'true') {
                            activeFlexibleTableContextMenu?.(true);
                            return;
                        }
                        const bounds = actionsButton.getBoundingClientRect();
                        openFlexibleTableContextMenu(preview, editor, actionsButton, bounds.left, bounds.bottom);
                        return;
                    }
                    const toggleSelection = event.target.closest('[data-preview-select-mode]');
                    const selectCell = event.target.closest('[data-preview-select-cell]');
                    if (toggleSelection || selectCell) {
                        if (toggleSelection) {
                            const active = preview.classList.toggle('is-selecting');
                            toggleSelection.setAttribute('aria-pressed', String(active));
                            toggleSelection.textContent = active ? 'Cancel selection' : 'Select cells';
                            preview.querySelectorAll('[data-preview-select-cell][aria-pressed="true"]').forEach(button => {
                                button.setAttribute('aria-pressed', 'false');
                            });
                        } else {
                            if (draggedSelection && event.detail > 0) return;
                            selectCell.setAttribute('aria-pressed', String(selectCell.getAttribute('aria-pressed') !== 'true'));
                        }
                        updateFlexibleTableSelection(preview);
                        return;
                    }
                    if (event.target.closest('[data-preview-style]')) {
                        openFlexibleTableContentStyle(preview, editor);
                        return;
                    }
                    if (event.target.closest('[data-preview-merge]')) {
                        editFlexibleTableSelectedCells(preview, editor, 'merge');
                        return;
                    }
                    if (event.target.closest('[data-preview-delete-cells]')) {
                        editFlexibleTableSelectedCells(preview, editor, 'delete');
                        return;
                    }
                    if (event.target.closest('[data-preview-row-layout]')) {
                        openFlexibleTablePreviewRowLayout(preview, editor);
                        return;
                    }
                    const structureButton = event.target.closest('[data-preview-structure]');
                    if (structureButton) {
                        editFlexibleTableStructure(preview, editor, structureButton.dataset.previewStructure);
                        return;
                    }

                    const previewCell = event.target.closest('.flex-table-preview-cell');
                    if (!previewCell) return;
                    if (event.target.closest('.flex-table-preview-resize, .flex-table-preview-resize-width')) return;

                    selectFlexibleTablePreviewCell(preview, editor, previewCell);

                    if (event.target.closest('.flex-table-preview-days-button')) {
                        editFlexibleTablePreviewBusinessDays(preview, previewCell);
                        return;
                    }
                    if (event.target.closest('.flex-table-preview-image-button')) {
                        editFlexibleTablePreviewImage(preview, previewCell);
                        return;
                    }

                    if (event.target.closest('[data-edit-linked-price]')) {
                        editFlexibleTableLinkedPrice(previewCell, editor);
                        return;
                    }
                    if (event.target.closest('.flex-table-preview-edit-button')) {
                        event.preventDefault();
                        const contentField = getFlexibleTableCellField(previewCell, 'content');
                        if (!contentField) return;

                        openFlexibleTableCellSettings(contentField);
                        return;
                    }

                    if (event.target.closest('.flex-table-preview-rich-content')) {
                        if (event.target.closest('a')) event.preventDefault();
                        return;
                    }
                    if (!event.target.matches('.flex-table-preview-input')) {
                        previewCell.querySelector('.flex-table-preview-input, .flex-table-preview-rich-content')?.focus({preventScroll: true});
                    }
                });

                preview.addEventListener('dblclick', event => {
                    const price = event.target.closest('.flex-table-preview-input[readonly]');
                    if (price) editFlexibleTableLinkedPrice(price.closest('.flex-table-preview-cell'), editor);
                });

                preview.addEventListener('paste', event => {
                    if (!event.target.closest('.flex-table-preview-rich-content')) return;
                    event.preventDefault();
                    const text = event.clipboardData?.getData('text/plain');
                    if (text) document.execCommand('insertText', false, text);
                });

                preview.addEventListener('drop', event => {
                    if (event.target.closest('.flex-table-preview-rich-content')) event.preventDefault();
                });

                preview.addEventListener('input', event => {
                    const input = event.target;
                    const rich = input.matches('.flex-table-preview-rich-content');
                    if (!rich && !input.matches('.flex-table-preview-input:not([readonly])')) return;

                    const contentField = getFlexibleTableCellField(input.closest('.flex-table-preview-cell'), 'content');
                    if (!contentField) return;
                    contentField.value = rich ? sanitizeRichTextEditorHtml(input.innerHTML) : input.value;
                    const html = rich ? contentField.value : formatMultiline(input.value);
                    const surface = contentField.closest('.rich-text-editor')?.querySelector('.rich-text-surface');
                    if (surface) surface.innerHTML = html;

                    if (!rich) input.previousElementSibling.innerHTML = html;
                });
            });
        }

        function bindFlexibleTablePreviewResize(preview)
        {
            let drag = null;

            const getRow = handle => flexibleTablePreviewHeightTarget(preview, handle.dataset.heightRowIndex);

            const updateHeightLabel = ({label, row}) => {
                label.textContent = `${Math.round(row.getBoundingClientRect().height)} px`;
            };

            preview.addEventListener('pointerdown', event => {
                const handle = event.target.closest('.flex-table-preview-resize');
                if (!handle || event.button !== 0 || drag) return;
                const target = getRow(handle);
                if (!target) return;

                event.preventDefault();
                handle.focus({preventScroll: true});
                handle.setPointerCapture(event.pointerId);
                drag = {
                    ...target,
                    label: handle.querySelector('.flex-table-preview-height-label'),
                    pointerId: event.pointerId,
                    startY: event.clientY,
                    startHeight: target.row.getBoundingClientRect().height,
                };
                updateHeightLabel(drag);
                preview.classList.add('is-resizing');
            });

            preview.addEventListener('pointermove', event => {
                if (!drag || drag.pointerId !== event.pointerId) return;
                const delta = event.clientY - drag.startY;
                if (delta !== 0 || drag.moved) {
                    drag.moved = true;
                    setFlexibleTablePreviewHeight(drag, Math.max(1, drag.startHeight + delta));
                    updateHeightLabel(drag);
                }
            });

            const finish = event => {
                if (!drag || drag.pointerId !== event.pointerId) return;
                drag = null;
                preview.classList.remove('is-resizing');
            };

            preview.addEventListener('lostpointercapture', finish);

            preview.addEventListener('keydown', event => {
                const handle = event.target.closest('.flex-table-preview-resize');
                if (!handle || !['ArrowUp', 'ArrowDown', 'Home'].includes(event.key)) return;
                const target = getRow(handle);
                if (!target) return;

                event.preventDefault();
                const step = event.shiftKey ? 10 : 1;
                const height = target.row.getBoundingClientRect().height;
                const delta = event.key === 'ArrowUp' ? -step : step;
                setFlexibleTablePreviewHeight(target, event.key === 'Home' ? 0 : Math.max(1, height + delta));
            });
        }

        function bindFlexibleTablePreviewWidthResize(preview, editor)
        {
            let drag = null;
            const blockId = editor.dataset.flexTableBlock;

            const getBoundary = handle => {
                const layout = buildFlexibleTableLayout(collectFlexibleTableData(blockId));
                if (layout.rowMeta.some(row => !row.valid)) return null;

                const edges = flexibleTableColumnEdges(layout);
                const index = Number(handle.dataset.previewWidthBoundary);
                if (index <= 0 || index >= edges.length - 1) return null;

                const boundary = edges[index];
                const changes = [];
                for (const placement of layout.placements) {
                    const direction = placement.startUnit + placement.widthUnits === boundary ? 1
                        : placement.startUnit === boundary ? -1 : 0;
                    if (!direction) continue;

                    const cell = preview.querySelector(`[data-preview-row-index="${placement.rowIndex}"][data-preview-cell-index="${placement.cellIndex}"]`);
                    const field = cell && getFlexibleTableCellField(cell, 'width');
                    if (!field) return null;
                    const label = cell.querySelector('.flex-table-preview-width-label');
                    changes.push({cell, field, label, direction, units: placement.widthUnits});
                }

                const leftDelta = edges[index - 1] - boundary;
                const rightDelta = edges[index + 1] - boundary;
                const canAlign = delta => changes.every(({direction, units}) => units + direction * delta > 0);
                const snapLeft = canAlign(leftDelta) ? leftDelta : null;
                const snapRight = canAlign(rightDelta) ? rightDelta : null;
                const cell = handle.closest('.flex-table-preview-cell');
                return {
                    boundary,
                    edges,
                    layout,
                    changes,
                    snapLeft,
                    snapRight,
                    min: snapLeft ?? leftDelta + 1,
                    max: snapRight ?? rightDelta - 1,
                    focusSelector: `[data-preview-row-index="${cell.dataset.previewRowIndex}"][data-preview-cell-index="${cell.dataset.previewCellIndex}"] [data-preview-width-boundary]`,
                    delta: 0,
                };
            };

            const setWidth = (target, requestedDelta, snapTolerance = 0) => {
                if (requestedDelta < 0 && target.snapLeft !== null && requestedDelta <= target.snapLeft + snapTolerance) {
                    requestedDelta = target.snapLeft;
                } else if (requestedDelta > 0 && target.snapRight !== null && requestedDelta >= target.snapRight - snapTolerance) {
                    requestedDelta = target.snapRight;
                }
                const delta = Math.max(target.min, Math.min(target.max, requestedDelta));
                if (delta === target.delta) return;
                target.delta = delta;
                for (const {cell, field, label, direction, units} of target.changes) {
                    const width = units + direction * delta;
                    const percent = unitsToPercent(width);
                    cell.colSpan = width;
                    field.value = percent;
                    label.textContent = `${percent}%`;
                }
            };

            const confirmWidth = target => {
                if (!target.delta) return;
                const data = collectFlexibleTableData(blockId);
                const next = buildFlexibleTableLayout(data);
                const byPosition = new Map(next.placements.map(cell => [`${cell.rowIndex}:${cell.cellIndex}`, cell.startUnit]));
                // Moving an edge must leave every other grid line in place, including inside merged rows.
                const movedAnotherCell = target.layout.placements.some(cell => {
                    const expected = cell.startUnit + (cell.startUnit === target.boundary ? target.delta : 0);
                    return byPosition.get(`${cell.rowIndex}:${cell.cellIndex}`) !== expected;
                });
                if (movedAnotherCell || next.rowMeta.some(row => !row.valid)) {
                    setWidth(target, 0);
                    preview.querySelector('[data-preview-structure-error]').textContent =
                        'This boundary cannot move without shifting another cell. Use Row layout to adjust the widths.';
                    return;
                }

                if (target.delta === target.snapLeft || target.delta === target.snapRight) {
                    const selected = preview.querySelector('[data-preview-selection="previewColumn"]').value;
                    const previousEdge = target.edges[Number(selected)];
                    const nextEdge = previousEdge === target.boundary ? previousEdge + target.delta : previousEdge;
                    const nextIndex = flexibleTableColumnEdges(next).indexOf(nextEdge);
                    if (nextIndex >= 0) editor.dataset.previewColumn = nextIndex;
                    rerenderFlexibleTableFromPreview(preview, editor, data, target.focusSelector);
                }
            };

            preview.addEventListener('pointerdown', event => {
                const handle = event.target.closest('[data-preview-width-boundary]');
                if (!handle || event.button !== 0 || drag) return;
                const target = getBoundary(handle);
                const width = handle.closest('table').getBoundingClientRect().width;
                if (!target || !width) return;

                event.preventDefault();
                preview.querySelector('[data-preview-structure-error]').textContent = '';
                handle.focus({preventScroll: true});
                handle.setPointerCapture(event.pointerId);
                drag = {...target, pointerId: event.pointerId, startX: event.clientX, width};
                preview.classList.add('is-resizing-width');
            });

            preview.addEventListener('pointermove', event => {
                if (!drag || event.pointerId !== drag.pointerId) return;
                const unitsPerPixel = FLEX_TABLE_TOTAL_UNITS / drag.width;
                const delta = (event.clientX - drag.startX) * unitsPerPixel;
                setWidth(drag, Math.round(delta), Math.max(1, Math.round(8 * unitsPerPixel)));
            });

            preview.addEventListener('pointercancel', event => {
                if (drag && event.pointerId === drag.pointerId) setWidth(drag, 0);
            });

            preview.addEventListener('lostpointercapture', event => {
                if (!drag || event.pointerId !== drag.pointerId) return;
                const target = drag;
                drag = null;
                preview.classList.remove('is-resizing-width');
                confirmWidth(target);
            });

            preview.addEventListener('keydown', event => {
                const handle = event.target.closest('[data-preview-width-boundary]');
                if (!handle || drag || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                const target = getBoundary(handle);
                if (!target) return;

                event.preventDefault();
                preview.querySelector('[data-preview-structure-error]').textContent = '';
                const step = event.shiftKey ? 10 : 1;
                setWidth(target, event.key === 'ArrowLeft' ? -step : step);
                confirmWidth(target);
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Validate Table
        |--------------------------------------------------------------------------
        */

        function validateFlexibleTables()
        {
            const anatomyError = window.ProductAnatomyEditor.validate();
            if (anatomyError) return anatomyError;
            const showcaseError = window.GalleryShowcaseEditor.validate();
            if (showcaseError) return showcaseError;
            const buttonError = window.ButtonGroupEditor.validate();
            if (buttonError) return buttonError;
            let error =
                null;


            document
                .querySelectorAll(
                    '.flex-table-editor'
                )
                .forEach(
                    function (editor) {

                        if (
                            error
                        ) {

                            return;

                        }


                        const blockId =
                            editor.dataset
                                .flexTableBlock;


                        const data =
                            collectFlexibleTableData(
                                blockId
                            );


                        if (
                            !data.rows.length
                        ) {

                            error =
                                `Custom Table ${blockId} must have at least one Row.`;

                            return;

                        }


                        const incompletePriceRow = data.rows.findIndex(row => row.cells.some(cell =>
                            cell.price_rule_id && (!/^\d+$/.test(cell.price_quantity) || Number(cell.price_quantity) < 1 || Number(cell.price_quantity) > 1000000000)
                        ));
                        if (incompletePriceRow !== -1) {
                            error = `Custom Table ${blockId}, row ${incompletePriceRow + 1}: enter a valid quantity for each linked price cell.`;
                            return;
                        }

                        const tableLayout =
                            buildFlexibleTableLayout(
                                data
                            );


                        tableLayout
                            .rowMeta
                            .forEach(
                                function (
                                    meta,
                                    rowIndex
                                ) {

                                    if (
                                        error
                                        ||
                                        meta.valid
                                    ) {

                                        return;

                                    }


                                    error =
                                        `Custom Table Row #${rowIndex + 1}: ${meta.errors.join(' ')}`;

                                }
                            );

                    }
                );


            return error;
        }


        /*
        |--------------------------------------------------------------------------
        | Width Helpers
        |--------------------------------------------------------------------------
        */

        function percentToGridUnits(
            value
        )
        {
            const width =
                normalizeFlexWidth(
                    value
                );


            return Math.max(

                1,

                Math.min(

                    FLEX_TABLE_TOTAL_UNITS,

                    Math.round(
                        width
                        *
                        2
                    )

                )

            );
        }


        function unitsToPercent(
            units
        )
        {
            return (
                Number(
                    units
                )
                /
                2
            );
        }


        function distributeWidthUnits(
            totalUnits,
            count
        )
        {
            if (
                count <= 0
            ) {

                return [];

            }


            const base =
                Math.floor(
                    totalUnits
                    /
                    count
                );


            let remainder =
                totalUnits
                -
                (
                    base
                    *
                    count
                );


            const result =
                new Array(
                    count
                )
                .fill(
                    base
                );


            let index =
                0;


            while (
                remainder > 0
            ) {

                result[
                    index
                ]++;


                remainder--;


                index =
                    (
                        index
                        +
                        1
                    )
                    %
                    count;

            }


            return result;
        }


        function calculateOwnFlexibleRowWidth(
            row
        )
        {
            return (
                row.cells
                ?? []
            )
            .reduce(
                function (
                    total,
                    cell
                ) {

                    return total
                        +
                        Number(
                            cell.width
                            ?? 0
                        );

                },
                0
            );
        }


        function normalizeFlexWidth(
            value
        )
        {
            let number =
                Number(
                    value
                );


            if (
                !Number.isFinite(
                    number
                )
            ) {

                number =
                    100;

            }


            /*
             * 0.5% step
             */
            number =
                Math.round(
                    number
                    *
                    2
                )
                /
                2;


            return Math.min(

                100,

                Math.max(
                    0.5,
                    number
                )

            );
        }


        function normalizeFlexRowspan(
            value
        )
        {
            let number =
                Number(
                    value
                );


            if (
                !Number.isFinite(
                    number
                )
            ) {

                number =
                    1;

            }


            return Math.min(

                20,

                Math.max(
                    1,
                    Math.round(
                        number
                    )
                )

            );
        }


        function normalizeFlexPadding(
            value
        )
        {
            let number =
                Number(
                    value
                );


            if (
                !Number.isFinite(
                    number
                )
            ) {

                number =
                    8;

            }


            return Math.min(

                50,

                Math.max(
                    0,
                    Math.round(
                        number
                    )
                )

            );
        }


        function normalizeFlexRowHeight(
            value
        )
        {
            let number =
                Number(
                    value
                );


            if (
                !Number.isFinite(
                    number
                )
            ) {

                number =
                    0;

            }


            return Math.min(

                1000,

                Math.max(
                    0,
                    Math.round(
                        number
                    )
                )

            );
        }


        function normalizeHexColor(
            value,
            fallback
        )
        {
            const color =
                String(
                    value
                    ?? ''
                )
                .trim();


            return /^#[0-9A-Fa-f]{6}$/.test(
                color
            )
                ? color.toLowerCase()
                : fallback;
        }


        function normalizeOptionalHexColor(
            value
        )
        {
            const color =
                String(
                    value
                    ?? ''
                )
                .trim()
                .toLowerCase();


            return /^#[0-9a-f]{6}$/.test(
                color
            )
                ? color
                : '';
        }


        function formatPercentNumber(
            value
        )
        {
            const number =
                Number(
                    value
                );


            if (
                !Number.isFinite(
                    number
                )
            ) {

                return '0';

            }


            return Number.isInteger(
                number
            )
                ? String(
                    number
                )
                : number
                    .toFixed(
                        1
                    )
                    .replace(
                        /\.0$/,
                        ''
                    );
        }


        function generateFlexRowId()
        {
            return (

                'table_row_'

                +
                Date.now()

                +
                '_'

                +
                Math
                    .random()
                    .toString(36)
                    .substring(
                        2,
                        9
                    )

            );
        }


        function generateFlexCellId()
        {
            return (

                'table_cell_'

                +
                Date.now()

                +
                '_'

                +
                Math
                    .random()
                    .toString(36)
                    .substring(
                        2,
                        9
                    )

            );
        }


        /*
        |--------------------------------------------------------------------------
        | Gallery
        |--------------------------------------------------------------------------
        */

        function galleryEditor(
            block,
            content
        )
        {
            const images =
                Array.isArray(
                    content.images
                )
                    ? content.images
                    : [];


            const imageAlts =
                Array.isArray(
                    content.image_alts
                )
                    ? content.image_alts
                    : [];


            return `

                <div class="form-group">
                    <label for="gallery-columns-${block.id}">Images per row</label>
                    <select id="gallery-columns-${block.id}" class="form-control product-field"
                        data-block-id="${block.id}" data-field="columns">
                        ${[2, 3, 4].map(columns => `<option value="${columns}" ${Number(content.columns) === columns ? 'selected' : ''}>${columns} images per row</option>`).join('')}
                    </select>
                </div>

                <div class="form-group">
                    <label for="gallery-thumbnail-layout-${block.id}">Thumbnail layout</label>
                    <select id="gallery-thumbnail-layout-${block.id}" class="form-control product-field"
                        data-block-id="${block.id}" data-field="thumbnail_layout">
                        <option value="in_column">Below the main image</option>
                        <option value="full_width" ${content.thumbnail_layout === 'full_width' ? 'selected' : ''}>Full width below the layout row</option>
                    </select>
                </div>

                <div class="form-group mb-0">

                    <label>
                        Product Images
                    </label>

                    <small class="form-text text-muted mb-2">
                        Drag the handle to reorder images. The first image is the main image.
                        You can also focus the handle and use the Up / Down arrow keys.
                    </small>


                    <div
                        class="gallery-list"
                        data-block-id="${block.id}"
                    >

                        ${images
                            .map(
                                (image, imageIndex) =>
                                    galleryImageRow(
                                        block.id,
                                        image,
                                        imageAlts[
                                            imageIndex
                                        ]
                                        ?? ''
                                    )
                            )
                            .join('')
                        }

                    </div>


                    <div
                        class="
                            gallery-empty
                            ${
                                images.length
                                ? 'd-none'
                                : ''
                            }
                        "
                        data-empty-block="${block.id}"
                    >

                        🖼

                        <br>

                        No images uploaded

                    </div>


                    <div class="mt-3">

                        <input
                            type="file"
                            id="gallery-upload-${block.id}"
                            class="
                                gallery-file-input
                                d-none
                            "
                            data-block-id="${block.id}"
                            accept="
                                image/jpeg,
                                image/png,
                                image/webp,
                                image/gif,
                                image/svg+xml
                            "
                            multiple
                        >


                        <button
                            type="button"
                            class="
                                btn
                                btn-sm
                                btn-outline-primary
                                upload-gallery-images
                            "
                            data-block-id="${block.id}"
                        >
                            + Upload Images
                        </button>


                        <span
                            class="
                                gallery-upload-status
                                ml-2
                                text-muted
                            "
                            data-status-block="${block.id}"
                        ></span>

                    </div>

                </div>

            `;
        }


        function multiPhotoEditor(
            block,
            content
        )
        {
            const photos =
                Array.isArray(content.photos)
                    ? content.photos
                    : [];


            const caption =
                content.caption
                ?? 'クリックすると、拡大写真がみられます。';


            return `

                <div
                    class="multi-photo-editor"
                    data-multi-photo-editor="${escapeHtml(block.id)}"
                >

                    <label>
                        Multi Photo
                    </label>

                    <small class="form-text text-muted mb-2">
                        Add several photos. Each photo can have a display image and a larger image for the modal viewer.
                    </small>

                    <div class="form-group">
                        <label for="multi-photo-appearance-${escapeHtml(block.id)}">Appearance</label>
                        <select id="multi-photo-appearance-${escapeHtml(block.id)}" class="form-control multi-photo-appearance">
                            <option value="grid">Grid</option>
                            <option value="carousel" ${content.appearance === 'carousel' ? 'selected' : ''}>Carousel</option>
                        </select>
                    </div>

                    <div
                        class="multi-photo-list"
                        data-block-id="${escapeHtml(block.id)}"
                    >

                        ${photos
                            .map(
                                (photo, photoIndex) =>
                                    multiPhotoRow(
                                        block.id,
                                        photoIndex,
                                        photo
                                    )
                            )
                            .join('')
                        }

                    </div>


                    <div
                        class="multi-photo-empty ${photos.length ? 'd-none' : ''}"
                        data-multi-photo-empty="${escapeHtml(block.id)}"
                    >
                        No photos added
                    </div>


                    <div class="mt-3">

                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary add-multi-photo"
                            data-block-id="${escapeHtml(block.id)}"
                        >
                            + Add Photo
                        </button>

                    </div>


                    <div class="form-group mt-3 mb-0">

                        <label>
                            Caption
                        </label>

                        <textarea
                            class="form-control multi-photo-caption"
                            data-block-id="${escapeHtml(block.id)}"
                            rows="2"
                        >${escapeHtml(caption)}</textarea>

                    </div>

                </div>

            `;
        }


        function multiPhotoRow(
            blockId,
            photoIndex,
            photo
        )
        {
            const item =
                photo
                && typeof photo === 'object'
                    ? photo
                    : {};


            const displayUrl =
                item.image_url
                ?? item.url
                ?? '';


            const zoomUrl =
                item.zoom_url
                ?? item.original_url
                ?? displayUrl;


            const alt =
                item.alt
                ?? '';


            return `

                <div
                    class="multi-photo-row"
                    data-photo-index="${escapeHtml(photoIndex)}"
                >

                    <div class="multi-photo-preview">

                        <img
                            src="${escapeHtml(displayUrl || zoomUrl)}"
                            alt="${escapeHtml(alt)}"
                        >

                    </div>


                    <div class="multi-photo-fields">

                        ${multiPhotoUrlField(
                            blockId,
                            'image_url',
                            'Display Image',
                            displayUrl
                        )}


                        ${multiPhotoUrlField(
                            blockId,
                            'zoom_url',
                            'Zoom Image',
                            zoomUrl
                        )}


                        <div class="form-group mb-1">

                            <label class="small mb-1">
                                Alt Text
                            </label>

                            <input
                                type="text"
                                class="form-control form-control-sm multi-photo-field"
                                data-multi-photo-field="alt"
                                value="${escapeHtml(alt)}"
                                maxlength="500"
                                placeholder="Describe the image"
                            >

                        </div>

                        <div class="multi-photo-upload-status"></div>

                    </div>


                    <button
                        type="button"
                        class="btn btn-sm btn-outline-danger remove-multi-photo"
                        title="Remove photo"
                    >
                        ×
                    </button>

                </div>

            `;
        }


        function multiPhotoUrlField(
            blockId,
            field,
            label,
            value
        )
        {
            return `

                <div class="form-group mb-2">

                    <label class="small mb-1">
                        ${escapeHtml(label)}
                    </label>

                    <div class="input-group input-group-sm">

                        <input
                            type="text"
                            class="form-control multi-photo-field"
                            data-multi-photo-field="${escapeHtml(field)}"
                            value="${escapeHtml(value ?? '')}"
                            placeholder="/storage/... or https://..."
                        >

                        <div class="input-group-append">

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-upload-multi-photo"
                                data-field="${escapeHtml(field)}"
                            >
                                Upload
                            </button>

                        </div>

                    </div>

                    <input
                        type="file"
                        class="d-none multi-photo-file-input"
                        data-block-id="${escapeHtml(blockId)}"
                        data-field="${escapeHtml(field)}"
                        accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml"
                    >

                </div>

            `;
        }


        function bindMultiPhotoEditors()
        {
            document
                .querySelectorAll('.add-multi-photo')
                .forEach(function (button) {
                    button.onclick = function () {
                        const blockId = this.dataset.blockId;
                        const list = document.querySelector(
                            `.multi-photo-list[data-block-id="${blockId}"]`
                        );

                        if (!list) {
                            return;
                        }

                        const rowKey = `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
                        list.insertAdjacentHTML(
                            'beforeend',
                            multiPhotoRow(blockId, rowKey, {})
                        );

                        updateMultiPhotoEmptyState(blockId);
                        bindMultiPhotoEditors();
                    };
                });


            document
                .querySelectorAll('.remove-multi-photo')
                .forEach(function (button) {
                    button.onclick = function () {
                        const row = this.closest('.multi-photo-row');
                        const list = row?.closest('.multi-photo-list');

                        if (!row || !list) {
                            return;
                        }

                        const blockId = list.dataset.blockId;
                        row.remove();
                        updateMultiPhotoEmptyState(blockId);
                    };
                });


            document
                .querySelectorAll('.multi-photo-field')
                .forEach(function (input) {
                    input.oninput = function () {
                        updateMultiPhotoPreview(this.closest('.multi-photo-row'));
                    };
                });


            document
                .querySelectorAll('.btn-upload-multi-photo')
                .forEach(function (button) {
                    button.onclick = function () {
                        const row = this.closest('.multi-photo-row');
                        const field = this.dataset.field;

                        row
                            ?.querySelector(`.multi-photo-file-input[data-field="${field}"]`)
                            ?.click();
                    };
                });


            document
                .querySelectorAll('.multi-photo-file-input')
                .forEach(function (input) {
                    input.onchange = async function () {
                        const file = this.files?.[0];
                        const row = this.closest('.multi-photo-row');
                        const status = row?.querySelector('.multi-photo-upload-status');
                        const button = row?.querySelector(
                            `.btn-upload-multi-photo[data-field="${this.dataset.field}"]`
                        );

                        if (!file || !row) {
                            return;
                        }

                        try {
                            validateImageFile(file);

                            if (status) {
                                status.textContent = 'Uploading...';
                                status.className = 'multi-photo-upload-status text-warning';
                            }

                            if (button) {
                                button.disabled = true;
                            }

                            const url = await uploadSingleImageFile(file);
                            const target = row.querySelector(
                                `.multi-photo-field[data-multi-photo-field="${this.dataset.field}"]`
                            );

                            if (target) {
                                target.value = url;
                                target.dispatchEvent(new Event('input', { bubbles: true }));
                            }

                            if (status) {
                                status.textContent = 'Uploaded';
                                status.className = 'multi-photo-upload-status text-success';
                            }
                        } catch (error) {
                            alert(formatError(error));

                            if (status) {
                                status.textContent = 'Upload failed';
                                status.className = 'multi-photo-upload-status text-danger';
                            }
                        } finally {
                            if (button) {
                                button.disabled = false;
                            }

                            this.value = '';
                        }
                    };
                });


            document
                .querySelectorAll('.multi-photo-row')
                .forEach(updateMultiPhotoPreview);
        }


        function updateMultiPhotoPreview(row)
        {
            if (!row) {
                return;
            }

            const displayUrl = row
                .querySelector('[data-multi-photo-field="image_url"]')
                ?.value
                ?.trim()
                ?? '';

            const zoomUrl = row
                .querySelector('[data-multi-photo-field="zoom_url"]')
                ?.value
                ?.trim()
                ?? '';

            const image = row.querySelector('.multi-photo-preview img');

            if (image) {
                image.src = displayUrl || zoomUrl || '';
            }
        }


        function updateMultiPhotoEmptyState(blockId)
        {
            const list = document.querySelector(
                `.multi-photo-list[data-block-id="${blockId}"]`
            );

            const empty = document.querySelector(
                `[data-multi-photo-empty="${blockId}"]`
            );

            if (!list || !empty) {
                return;
            }

            empty.classList.toggle(
                'd-none',
                list.querySelectorAll('.multi-photo-row').length > 0
            );
        }


        function galleryImageRow(
            blockId,
            url,
            alt
        )
        {
            return `

                <div class="gallery-image-row">

                    <button type="button" class="btn btn-sm btn-outline-secondary gallery-drag-handle"
                        aria-label="Reorder image" title="Drag to reorder, or use Up / Down arrow keys">
                        &#9776;
                    </button>

                    <div class="gallery-image-preview">

                        <img
                            src="${escapeHtml(
                                url
                            )}"
                            alt="${escapeHtml(
                                alt
                                ?? ''
                            )}"
                        >

                    </div>


                    <div class="gallery-image-info">

                        <div class="gallery-image-name">

                            ${escapeHtml(
                                getFileNameFromUrl(
                                    url
                                )
                            )}

                        </div>


                        <div class="gallery-image-url">

                            ${escapeHtml(
                                url
                            )}

                        </div>


                        <input
                            type="hidden"
                            class="gallery-image"
                            value="${escapeHtml(
                                url
                            )}"
                        >


                        <label class="small text-muted mb-1 mt-2 d-block">
                            Image Alt Text
                        </label>

                        <input
                            type="text"
                            class="form-control form-control-sm gallery-image-alt"
                            value="${escapeHtml(
                                alt
                                ?? ''
                            )}"
                            maxlength="500"
                            placeholder="Describe the image"
                        >

                    </div>


                    <button
                        type="button"
                        class="
                            btn
                            btn-sm
                            btn-outline-danger
                            remove-gallery-image
                        "
                    >
                        ×
                    </button>

                </div>

            `;
        }


        function bindGalleryButtons()
        {
            bindGallerySorting();
            document
                .querySelectorAll(
                    '.upload-gallery-images'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                document
                                    .getElementById(
                                        `gallery-upload-${this.dataset.blockId}`
                                    )
                                    ?.click();

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.gallery-file-input'
                )
                .forEach(
                    function (input) {

                        input.onchange =
                            async function () {

                                const files =
                                    Array.from(
                                        this.files
                                        ?? []
                                    );


                                if (
                                    files.length
                                ) {

                                    await uploadGalleryImages(
                                        this.dataset
                                            .blockId,
                                        files
                                    );

                                }


                                this.value =
                                    '';

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.remove-gallery-image'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const row =
                                    this.closest(
                                        '.gallery-image-row'
                                    );


                                const list =
                                    row.closest(
                                        '.gallery-list'
                                    );


                                const blockId =
                                    list.dataset
                                        .blockId;


                                row.remove();


                                updateGalleryEmptyState(
                                    blockId
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.gallery-image-alt'
                )
                .forEach(
                    function (input) {

                        input.oninput =
                            function () {

                                const row =
                                    this.closest(
                                        '.gallery-image-row'
                                    );


                                row
                                    ?.querySelector(
                                        '.gallery-image-preview img'
                                    )
                                    ?.setAttribute(
                                        'alt',
                                        this.value
                                    );

                            };

                    }
                );
        }


        async function uploadGalleryImages(
            blockId,
            files
        )
        {
            const list =
                document.querySelector(
                    `.gallery-list[data-block-id="${blockId}"]`
                );


            const status =
                document.querySelector(
                    `[data-status-block="${blockId}"]`
                );


            try {

                let completed =
                    0;


                for (
                    const file
                    of files
                ) {

                    validateImageFile(
                        file
                    );


                    if (
                        status
                    ) {

                        status.textContent =
                            `Uploading ${completed}/${files.length}...`;

                    }


                    const formData =
                        new FormData();


                    formData.append(
                        'image',
                        file
                    );


                    const response =
                        await fetch(
                            `${contentApiBase}/${productId}/images`,
                            {
                                method:
                                    'POST',

                                credentials:
                                    'same-origin',

                                headers: {

                                    'Accept':
                                        'application/json',

                                    'X-CSRF-TOKEN':
                                        csrf,

                                },

                                body:
                                    formData,
                            }
                        );


                    const result =
                        await response.json();


                    if (
                        !response.ok
                    ) {

                        throw result;

                    }


                    list.insertAdjacentHTML(

                        'beforeend',

                        galleryImageRow(
                            blockId,
                            result.data.url,
                            ''
                        )

                    );


                    completed++;

                }


                updateGalleryEmptyState(
                    blockId
                );


                bindGalleryButtons();


                if (
                    status
                ) {

                    status.textContent =
                        `${completed} image(s) uploaded.`;

                }

            } catch (error) {

                console.error(
                    error
                );


                if (
                    status
                ) {

                    status.textContent =
                        'Upload failed';

                }


                alert(
                    formatError(
                        error
                    )
                );

            }
        }


        function bindGallerySorting()
        {
            document.querySelectorAll('.gallery-drag-handle').forEach(function (handle) {
                if (handle.dataset.sortBound === '1') return;
                handle.dataset.sortBound = '1';

                const row = handle.closest('.gallery-image-row');
                const list = row.closest('.gallery-list');
                let drag = null;

                function finish(cancelled = false) {
                    if (!drag) return;
                    const state = drag;
                    drag = null;
                    row.classList.remove('is-dragging');
                    if (cancelled) list.insertBefore(row, state.next);
                    if (list.hasPointerCapture(state.pointerId)) list.releasePointerCapture(state.pointerId);
                    if (state.moved && !cancelled) {
                        list.dispatchEvent(new Event('input', { bubbles: true }));
                        list.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                handle.addEventListener('pointerdown', function (event) {
                    if (!event.isPrimary || event.button !== 0) return;
                    event.preventDefault();
                    handle.focus({ preventScroll: true });
                    drag = { pointerId: event.pointerId, y: event.clientY, next: row.nextElementSibling, moved: false };
                    list.setPointerCapture(event.pointerId);
                });

                list.addEventListener('pointermove', function (event) {
                    if (!drag || drag.pointerId !== event.pointerId) return;
                    if (!drag.moved && Math.abs(event.clientY - drag.y) < 5) return;
                    drag.moved = true;
                    row.classList.add('is-dragging');

                    const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('.gallery-image-row');
                    if (target && target !== row && target.parentElement === list) {
                        const bounds = target.getBoundingClientRect();
                        list.insertBefore(row, event.clientY < bounds.top + bounds.height / 2 ? target : target.nextElementSibling);
                        handle.focus({ preventScroll: true });
                    }
                    if (event.clientY < 60) window.scrollBy(0, -20);
                    else if (event.clientY > window.innerHeight - 60) window.scrollBy(0, 20);
                });

                list.addEventListener('pointerup', () => finish());
                list.addEventListener('pointercancel', () => finish(true));
                list.addEventListener('lostpointercapture', () => finish(true));
                handle.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && drag) {
                        event.preventDefault();
                        finish(true);
                        return;
                    }
                    if (drag || !['ArrowUp', 'ArrowDown'].includes(event.key)) return;
                    event.preventDefault();
                    const target = event.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
                    if (!target) return;
                    list.insertBefore(row, event.key === 'ArrowUp' ? target : target.nextElementSibling);
                    handle.focus({ preventScroll: true });
                    list.dispatchEvent(new Event('input', { bubbles: true }));
                    list.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        function updateGalleryEmptyState(
            blockId
        )
        {
            const list =
                document.querySelector(
                    `.gallery-list[data-block-id="${blockId}"]`
                );


            const empty =
                document.querySelector(
                    `[data-empty-block="${blockId}"]`
                );


            if (
                !list
                ||
                !empty
            ) {

                return;

            }


            empty.classList.toggle(

                'd-none',

                list.querySelectorAll(
                    '.gallery-image-row'
                ).length > 0

            );
        }


        /*
        |--------------------------------------------------------------------------
        | Template File
        |--------------------------------------------------------------------------
        */

        function templateFileUploader(
            blockId,
            url,
            originalName
        )
        {
            const hasFile =
                String(
                    url
                    ?? ''
                )
                .trim()
                !== '';


            const fileName =
                String(
                    originalName
                    ?? ''
                )
                .trim()
                ||
                getFileNameFromUrl(
                    url
                );


            return `

                <div
                    class="form-group template-file-uploader"
                    data-template-file-block="${blockId}"
                >

                    <label>
                        Template File
                    </label>


                    <input
                        type="hidden"
                        class="product-field template-file-url-value"
                        data-block-id="${blockId}"
                        data-field="template_url"
                        value="${escapeHtml(
                            url
                        )}"
                    >


                    <input
                        type="hidden"
                        class="product-field template-file-name-value"
                        data-block-id="${blockId}"
                        data-field="template_name"
                        value="${escapeHtml(
                            fileName
                        )}"
                    >


                    <div
                        class="template-file-card ${hasFile ? '' : 'd-none'}"
                    >

                        <div class="template-file-icon">
                            &#128196;
                        </div>


                        <div class="template-file-detail">

                            <div class="template-file-name">
                                ${escapeHtml(
                                    fileName
                                )}
                            </div>

                            <div class="template-file-url">
                                ${escapeHtml(
                                    url
                                )}
                            </div>

                        </div>


                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger remove-template-file"
                        >
                            &times;
                        </button>

                    </div>


                    <div
                        class="template-file-empty ${hasFile ? 'd-none' : ''}"
                    >
                        No template file uploaded
                    </div>


                    <input
                        type="file"
                        class="d-none template-file-input"
                        data-block-id="${blockId}"
                        accept=".pdf,.zip,.ai,.psd,.eps,.svg,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                    >


                    <div class="mt-2">

                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary upload-template-file"
                            data-block-id="${blockId}"
                        >
                            ${hasFile ? 'Change Template' : '+ Upload Template'}
                        </button>


                        <span class="ml-2 text-muted template-file-status"></span>

                    </div>


                    <small class="form-text text-muted">
                        PDF, ZIP, AI, PSD, EPS, SVG or Microsoft Office file (maximum 50 MB)
                    </small>

                </div>

            `;
        }


        function bindTemplateFileUploaders()
        {
            document
                .querySelectorAll(
                    '.upload-template-file'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                document
                                    .querySelector(
                                        `[data-template-file-block="${this.dataset.blockId}"] .template-file-input`
                                    )
                                    ?.click();

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.template-file-input'
                )
                .forEach(
                    function (input) {

                        input.onchange =
                            async function () {

                                const file =
                                    this.files?.[0];


                                if (
                                    file
                                ) {

                                    await uploadTemplateFile(
                                        this.dataset.blockId,
                                        file
                                    );

                                }


                                this.value =
                                    '';

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.remove-template-file'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const uploader =
                                    this.closest(
                                        '.template-file-uploader'
                                    );


                                uploader
                                    .querySelector(
                                        '.template-file-url-value'
                                    )
                                    .value =
                                        '';


                                uploader
                                    .querySelector(
                                        '.template-file-name-value'
                                    )
                                    .value =
                                        '';


                                uploader
                                    .querySelector(
                                        '.template-file-card'
                                    )
                                    ?.classList
                                    .add(
                                        'd-none'
                                    );


                                uploader
                                    .querySelector(
                                        '.template-file-empty'
                                    )
                                    ?.classList
                                    .remove(
                                        'd-none'
                                    );


                                uploader
                                    .querySelector(
                                        '.upload-template-file'
                                    )
                                    .textContent =
                                        '+ Upload Template';


                                uploader
                                    .querySelector(
                                        '.template-file-status'
                                    )
                                    .textContent =
                                        '';

                            };

                    }
                );
        }


        async function uploadTemplateFile(
            blockId,
            file
        )
        {
            const uploader =
                document.querySelector(
                    `[data-template-file-block="${blockId}"]`
                );


            const status =
                uploader.querySelector(
                    '.template-file-status'
                );


            try {

                validateTemplateFile(
                    file
                );

                status.textContent =
                    'Uploading...';


                const formData =
                    new FormData();


                formData.append(
                    'template',
                    file
                );


                const response =
                    await fetch(
                        `${contentApiBase}/${productId}/templates`,
                        {
                            method:
                                'POST',

                            credentials:
                                'same-origin',

                            headers: {

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    csrf,

                            },

                            body:
                                formData,
                        }
                    );


                const result =
                    await response.json();


                if (
                    !response.ok
                ) {

                    throw result;

                }


                const templateUrl =
                    result.data.url;


                const templateName =
                    result.data.original_name
                    ||
                    getFileNameFromUrl(
                        templateUrl
                    );


                uploader
                    .querySelector(
                        '.template-file-url-value'
                    )
                    .value =
                        templateUrl;


                uploader
                    .querySelector(
                        '.template-file-name-value'
                    )
                    .value =
                        templateName;


                uploader
                    .querySelector(
                        '.template-file-name'
                    )
                    .textContent =
                        templateName;


                uploader
                    .querySelector(
                        '.template-file-url'
                    )
                    .textContent =
                        templateUrl;


                uploader
                    .querySelector(
                        '.template-file-card'
                    )
                    ?.classList
                    .remove(
                        'd-none'
                    );


                uploader
                    .querySelector(
                        '.template-file-empty'
                    )
                    ?.classList
                    .add(
                        'd-none'
                    );


                uploader
                    .querySelector(
                        '.upload-template-file'
                    )
                    .textContent =
                        'Change Template';


                status.textContent =
                    'Uploaded';

            } catch (error) {

                console.error(
                    error
                );


                status.textContent =
                    'Upload failed';


                alert(
                    formatError(
                        error
                    )
                );

            }
        }


        function validateTemplateFile(
            file
        )
        {
            const allowedExtensions = [

                'pdf',
                'zip',
                'ai',
                'psd',
                'eps',
                'svg',
                'doc',
                'docx',
                'xls',
                'xlsx',
                'ppt',
                'pptx',

            ];


            const extension =
                String(
                    file.name
                    .split('.')
                    .pop()
                    ?? ''
                )
                .toLowerCase();


            if (
                !allowedExtensions.includes(
                    extension
                )
            ) {

                throw new Error(
                    `${file.name}: Unsupported template file type.`
                );

            }


            if (
                file.size
                >
                50
                *
                1024
                *
                1024
            ) {

                throw new Error(
                    `${file.name}: File size exceeds 50 MB.`
                );

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Info Card Image
        |--------------------------------------------------------------------------
        */

        function infoCardImageUploader(
            blockId,
            url,
            alt
        )
        {
            const hasImage =
                String(
                    url
                    ?? ''
                )
                .trim()
                !== '';


            return `

                <div
                    class="
                        form-group
                        info-card-image-uploader
                    "
                    data-info-card-image-block="${blockId}"
                >

                    <label>
                        Image
                    </label>


                    <input
                        type="hidden"
                        class="
                            product-field
                            info-card-image-value
                        "
                        data-block-id="${blockId}"
                        data-field="image_url"
                        value="${escapeHtml(
                            url
                        )}"
                    >


                    <div
                        class="
                            info-card-image-preview-wrapper
                            ${
                                hasImage
                                ? ''
                                : 'd-none'
                            }
                        "
                    >

                        <div class="info-card-image-preview">

                            <img
                                src="${escapeHtml(
                                    url
                                )}"
                                alt="${escapeHtml(
                                    alt
                                    ?? ''
                                )}"
                            >

                        </div>


                        <div class="info-card-image-detail">

                            <div class="info-card-image-name">

                                ${
                                    hasImage

                                    ? escapeHtml(
                                        getFileNameFromUrl(
                                            url
                                        )
                                    )

                                    : ''
                                }

                            </div>


                            <div class="info-card-image-url">

                                ${escapeHtml(
                                    url
                                )}

                            </div>

                        </div>


                        <button
                            type="button"
                            class="
                                btn
                                btn-sm
                                btn-outline-danger
                                remove-info-card-image
                            "
                        >
                            ×
                        </button>

                    </div>


                    <div class="form-group mt-2 mb-2">

                        <label>
                            Image Alt Text
                        </label>

                        <input
                            type="text"
                            class="
                                form-control
                                product-field
                                info-card-image-alt
                            "
                            data-block-id="${blockId}"
                            data-field="image_alt"
                            value="${escapeHtml(
                                alt
                                ?? ''
                            )}"
                            maxlength="255"
                            placeholder="Describe the image"
                        >

                        <small class="form-text text-muted">
                            Text used for accessibility and SEO.
                        </small>

                    </div>


                    <div
                        class="
                            info-card-image-empty
                            ${
                                hasImage
                                ? 'd-none'
                                : ''
                            }
                        "
                    >

                        🖼

                        <br>

                        No image uploaded

                    </div>


                    <input
                        type="file"
                        class="
                            d-none
                            info-card-image-file
                        "
                        data-block-id="${blockId}"
                        accept="
                            image/jpeg,
                            image/png,
                            image/webp,
                            image/gif,
                            image/svg+xml
                        "
                    >


                    <div class="mt-2">

                        <button
                            type="button"
                            class="
                                btn
                                btn-sm
                                btn-outline-primary
                                upload-info-card-image
                            "
                            data-block-id="${blockId}"
                        >

                            ${
                                hasImage
                                ? 'Change Image'
                                : '+ Upload Image'
                            }

                        </button>


                        <span
                            class="
                                ml-2
                                text-muted
                                info-card-image-status
                            "
                        ></span>

                    </div>

                </div>

            `;
        }


        function bindInfoCardImageUploaders()
        {
            document
                .querySelectorAll(
                    '.upload-info-card-image'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                document
                                    .querySelector(
                                        `[data-info-card-image-block="${this.dataset.blockId}"] .info-card-image-file`
                                    )
                                    ?.click();

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.info-card-image-file'
                )
                .forEach(
                    function (input) {

                        input.onchange =
                            async function () {

                                const file =
                                    this.files?.[0];


                                if (
                                    file
                                ) {

                                    await uploadInfoCardImage(
                                        this.dataset
                                            .blockId,
                                        file
                                    );

                                }


                                this.value =
                                    '';

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.remove-info-card-image'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const uploader =
                                    this.closest(
                                        '.info-card-image-uploader'
                                    );


                                uploader
                                    .querySelector(
                                        '.info-card-image-value'
                                    )
                                    .value =
                                        '';


                                uploader
                                    .querySelector(
                                        '.info-card-image-preview-wrapper'
                                    )
                                    ?.classList
                                    .add(
                                        'd-none'
                                    );


                                uploader
                                    .querySelector(
                                        '.info-card-image-empty'
                                    )
                                    ?.classList
                                    .remove(
                                        'd-none'
                                    );


                                uploader
                                    .querySelector(
                                        '.upload-info-card-image'
                                    )
                                    .textContent =
                                        '+ Upload Image';

                            };

                    }
                );
        }


        async function uploadInfoCardImage(
            blockId,
            file
        )
        {
            validateImageFile(
                file
            );


            const uploader =
                document.querySelector(
                    `[data-info-card-image-block="${blockId}"]`
                );


            const status =
                uploader.querySelector(
                    '.info-card-image-status'
                );


            try {

                status.textContent =
                    'Uploading...';


                const formData =
                    new FormData();


                formData.append(
                    'image',
                    file
                );


                const response =
                    await fetch(
                        `${contentApiBase}/${productId}/images`,
                        {
                            method:
                                'POST',

                            credentials:
                                'same-origin',

                            headers: {

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    csrf,

                            },

                            body:
                                formData,
                        }
                    );


                const result =
                    await response.json();


                if (
                    !response.ok
                ) {

                    throw result;

                }


                const imageUrl =
                    result.data.url;


                uploader
                    .querySelector(
                        '.info-card-image-value'
                    )
                    .value =
                        imageUrl;


                uploader
                    .querySelector(
                        '.info-card-image-preview img'
                    )
                    .src =
                    imageUrl;


                uploader
                    .querySelector(
                        '.info-card-image-preview img'
                    )
                    .alt =
                        uploader
                            .querySelector(
                                '.info-card-image-alt'
                            )
                            ?.value
                            ?? '';


                uploader
                    .querySelector(
                        '.info-card-image-name'
                    )
                    .textContent =
                        getFileNameFromUrl(
                            imageUrl
                        );


                uploader
                    .querySelector(
                        '.info-card-image-url'
                    )
                    .textContent =
                        imageUrl;


                uploader
                    .querySelector(
                        '.info-card-image-preview-wrapper'
                    )
                    ?.classList
                    .remove(
                        'd-none'
                    );


                uploader
                    .querySelector(
                        '.info-card-image-empty'
                    )
                    ?.classList
                    .add(
                        'd-none'
                    );


                uploader
                    .querySelector(
                        '.upload-info-card-image'
                    )
                    .textContent =
                        'Change Image';


                status.textContent =
                    'Uploaded';

            } catch (error) {

                console.error(
                    error
                );


                status.textContent =
                    'Upload failed';


                alert(
                    formatError(
                        error
                    )
                );

            }
        }


        function validateImageFile(
            file
        )
        {
            const allowed = [

                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif',
                'image/svg+xml',

            ];


            const extension =
                String(file.name || '')
                    .split('.')
                    .pop()
                    ?.toLowerCase();

            const isSvg =
                extension === 'svg'
                &&
                [
                    '',
                    'image/svg+xml',
                    'application/xml',
                    'text/xml',
                    'text/plain',
                ].includes(file.type);


            if (
                !allowed.includes(
                    file.type
                )
                &&
                !isSvg
            ) {

                throw new Error(
                    `${file.name}: Unsupported image type.`
                );

            }


            if (
                file.size
                >
                10
                *
                1024
                *
                1024
            ) {

                throw new Error(
                    `${file.name}: File size exceeds 10 MB.`
                );

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Product Detail Shipping Days
        |--------------------------------------------------------------------------
        */

        function shippingDaysInput(
            blockId,
            value
        )
        {
            return `

                <div
                    class="
                        form-group
                        shipping-days-group
                    "
                >

                    <label>
                        Shipping Days
                    </label>


                    <div class="input-group">

                        <input
                            type="number"
                            min="0"
                            max="365"
                            step="1"
                            class="
                                form-control
                                product-field
                                shipping-days-input
                            "
                            data-block-id="${blockId}"
                            data-field="shipping_days"
                            value="${escapeHtml(
                                value
                            )}"
                        >


                        <div class="input-group-append">

                            <span class="input-group-text">
                                days
                            </span>

                        </div>

                    </div>


                    <small class="form-text text-muted">

                        The calculation excludes holidays of types 1, 2, and 3.

                    </small>


                    <div
                        class="
                            shipping-date-preview
                            mt-2
                            d-none
                        "
                        data-shipping-preview="${blockId}"
                    >

                        <div class="alert alert-info mb-0">

                            <div>

                                Estimated Shipping Date:

                                <strong
                                    class="shipping-preview-date"
                                    data-shipping-date="${blockId}"
                                >
                                    -
                                </strong>

                            </div>


                            <div
                                class="shipping-preview-detail"
                                data-shipping-detail="${blockId}"
                            ></div>


                            <div
                                class="
                                    shipping-preview-skipped
                                    d-none
                                "
                                data-shipping-skipped="${blockId}"
                            ></div>

                        </div>

                    </div>

                </div>

            `;
        }


        function bindShippingDays()
        {
            document
                .querySelectorAll(
                    '.shipping-days-input'
                )
                .forEach(
                    function (input) {

                        if (
                            input.dataset
                                .shippingBound
                            === '1'
                        ) {

                            return;

                        }


                        input.dataset
                            .shippingBound =
                                '1';


                        input.addEventListener(
                            'input',
                            function () {

                                updateProductShippingPreview(
                                    input
                                );

                            }
                        );


                        if (
                            String(
                                input.value
                                ?? ''
                            )
                            .trim()
                            !== ''
                        ) {

                            updateProductShippingPreview(
                                input
                            );

                        }

                    }
                );
        }


        async function updateProductShippingPreview(
            input
        )
        {
            const blockId =
                input.dataset
                    .blockId;


            const preview =
                document.querySelector(
                    `[data-shipping-preview="${blockId}"]`
                );


            const dateElement =
                document.querySelector(
                    `[data-shipping-date="${blockId}"]`
                );


            const detail =
                document.querySelector(
                    `[data-shipping-detail="${blockId}"]`
                );


            const skippedElement =
                document.querySelector(
                    `[data-shipping-skipped="${blockId}"]`
                );


            const raw =
                String(
                    input.value
                    ?? ''
                )
                .trim();


            if (
                raw === ''
            ) {

                preview
                    ?.classList
                    .add(
                        'd-none'
                    );

                return;

            }


            const days =
                Number(
                    raw
                );


            preview
                ?.classList
                .remove(
                    'd-none'
                );


            if (
                !Number.isInteger(
                    days
                )
                ||
                days < 0
                ||
                days > 365
            ) {

                dateElement.textContent =
                    'Invalid';


                detail.textContent =
                    'Shipping Days must be between 0 and 365.';


                return;

            }


            try {

                dateElement.textContent =
                    'Calculating...';


                await loadShippingHolidays();


                const result =
                    calculateShippingDate(
                        days
                    );


                dateElement.textContent =
                    formatDisplayDateKey(
                        result.date
                    );


                detail.textContent =
                    `${days} shipping day(s), ${result.skipped.length} holiday(s) skipped.`;


                renderSkippedShippingDays(
                    skippedElement,
                    result.skipped
                );

            } catch (error) {

                dateElement.textContent =
                    'Unable to calculate';


                detail.textContent =
                    formatError(
                        error
                    );

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Shipping Schedule
        |--------------------------------------------------------------------------
        */

        function shippingScheduleEditor(
            block,
            content
        )
        {
            const data =
                normalizeShippingScheduleContent(
                    content
                );


            return `

                <div
                    class="shipping-schedule-editor"
                    data-shipping-schedule-block="${block.id}"
                >

                    ${renderShippingScheduleInner(
                        block.id,
                        data
                    )}

                </div>

            `;
        }


        function normalizeShippingScheduleContent(
            content
        )
        {
            const schedules =
                Array.isArray(
                    content.schedules
                )
                    ? content.schedules
                    : [];


            return {

                title:
                    content.title
                    ?? '',

                display_type:
                    [
                        'stacked',
                        'grouped',
                        'summary',
                    ].includes(
                        content.display_type
                    )
                        ? content.display_type
                        : 'stacked',

                intro_text:
                    content.intro_text
                    ??
                    '今、この製品を製作開始した場合の出荷日を表示中',

                start_label:
                    content.start_label
                    ??
                    '原稿確定日',

                shipping_label:
                    content.shipping_label
                    ??
                    '出荷予定',

                footer_note:
                    content.footer_note
                    ?? '',

                start_background: normalizeHexColor(content.start_background, '#bee0fa'),

                schedules:
                    schedules.map(
                        function (
                            schedule,
                            index
                        ) {

                            return {

                                id:
                                    schedule.id
                                    ??
                                    generateScheduleId(),

                                label:
                                    schedule.label
                                    ??
                                    `Schedule ${index + 1}`,

                                days:
                                    schedule.days
                                    ?? 0,

                                message: schedule.message ?? '',

                                background_color: normalizeHexColor(schedule.background_color, ({blue:'#bee0fa',pink:'#f8cecc',cyan:'#c5f1f1',orange:'#ffe0b8',gray:'#e5e5e5'})[schedule.theme] || '#bee0fa'),

                                theme:
                                    normalizeScheduleTheme(
                                        schedule.theme
                                    ),

                            };

                        }
                    ),

            };
        }


        function renderShippingScheduleInner(
            blockId,
            data
        )
        {
            return `

                <div class="shipping-schedule-main">

                    <div class="form-group">

                        <label>
                            Section Title
                        </label>

                        <input
                            type="text"
                            class="
                                form-control
                                shipping-schedule-main-field
                            "
                            data-field="title"
                            value="${escapeHtml(
                                data.title
                            )}"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Display Style
                        </label>

                        <select
                            class="
                                form-control
                                shipping-schedule-main-field
                            "
                            data-field="display_type"
                        >

                            <option
                                value="stacked"
                                ${
                                    data.display_type === 'stacked'
                                    ? 'selected'
                                    : ''
                                }
                            >
                                Stacked
                            </option>

                            <option
                                value="grouped"
                                ${
                                    data.display_type === 'grouped'
                                    ? 'selected'
                                    : ''
                                }
                            >
                                Grouped
                            </option>

                            <option value="summary" ${data.display_type === 'summary' ? 'selected' : ''}>Summary Table</option>
                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Table Message
                        </label>

                        <input
                            type="text"
                            class="
                                form-control
                                shipping-schedule-main-field
                            "
                            data-field="intro_text"
                            value="${escapeHtml(
                                data.intro_text
                            )}"
                        >

                    </div>


                    <div class="form-group"><label>Summary Table: Start Cell Background</label><input type="color" class="form-control shipping-schedule-main-field" data-field="start_background" value="${normalizeHexColor(data.start_background, '#bee0fa')}"></div>
                    <div class="row">

                        <div class="col-md-6">

                            <div class="form-group">

                                <label>
                                    Start Date Label
                                </label>

                                <input
                                    type="text"
                                    class="
                                        form-control
                                        shipping-schedule-main-field
                                    "
                                    data-field="start_label"
                                    value="${escapeHtml(
                                        data.start_label
                                    )}"
                                >

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="form-group">

                                <label>
                                    Shipping Date Label
                                </label>

                                <input
                                    type="text"
                                    class="
                                        form-control
                                        shipping-schedule-main-field
                                    "
                                    data-field="shipping_label"
                                    value="${escapeHtml(
                                        data.shipping_label
                                    )}"
                                >

                            </div>

                        </div>

                    </div>


                    <div class="form-group">

                        <label>
                            Footer Note
                        </label>

                        <textarea
                            class="
                                form-control
                                shipping-schedule-main-field
                            "
                            rows="3"
                            data-field="footer_note"
                        >${escapeHtml(
                            data.footer_note
                        )}</textarea>

                    </div>

                </div>


                <div class="shipping-schedule-items-header">

                    <strong>
                        Schedule Items
                    </strong>


                    <button
                        type="button"
                        class="
                            btn
                            btn-sm
                            btn-outline-primary
                            add-shipping-schedule
                        "
                        data-block-id="${blockId}"
                    >
                        + Add Schedule
                    </button>

                </div>


                <div class="shipping-schedule-items">

                    ${data.schedules
                        .map(
                            function (
                                schedule,
                                index
                            ) {

                                return renderShippingScheduleItem(

                                    blockId,

                                    schedule,

                                    index,

                                    data.schedules.length

                                );

                            }
                        )
                        .join('')
                    }

                </div>


                <div
                    class="schedule-live-preview"
                    data-schedule-preview="${blockId}"
                ></div>

            `;
        }


        function renderShippingScheduleItem(
            blockId,
            schedule,
            index,
            total
        )
        {
            return `

                <div class="shipping-schedule-item">

                    <div class="shipping-schedule-item-header">

                        <strong>
                            Schedule #${index + 1}
                        </strong>


                        <div class="shipping-schedule-item-actions">

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    move-schedule-up
                                "
                                data-block-id="${blockId}"
                                data-index="${index}"
                                ${
                                    index === 0
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                ↑
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                    move-schedule-down
                                "
                                data-block-id="${blockId}"
                                data-index="${index}"
                                ${
                                    index === total - 1
                                    ? 'disabled'
                                    : ''
                                }
                            >
                                ↓
                            </button>


                            <button
                                type="button"
                                class="
                                    btn
                                    btn-outline-danger
                                    delete-shipping-schedule
                                "
                                data-block-id="${blockId}"
                                data-index="${index}"
                            >
                                Delete
                            </button>

                        </div>

                    </div>


                    <input
                        type="hidden"
                        class="schedule-item-field"
                        data-field="id"
                        value="${escapeHtml(
                            schedule.id
                        )}"
                    >


                    <div class="form-group">

                        <label>
                            Label
                        </label>

                        <input
                            type="text"
                            class="
                                form-control
                                schedule-item-field
                            "
                            data-field="label"
                            value="${escapeHtml(
                                schedule.label
                            )}"
                        >

                    </div>


                    <label class="form-group d-block">
                        Table message (Stacked, optional)
                        <input type="text" class="form-control schedule-item-field" data-field="message" maxlength="2000" value="${escapeHtml(schedule.message ?? '')}">
                    </label>
                    <div class="form-group"><label>Summary Table: Item Background</label><input type="color" class="form-control schedule-item-field" data-field="background_color" value="${normalizeHexColor(schedule.background_color, ({blue:'#bee0fa',pink:'#f8cecc',cyan:'#c5f1f1',orange:'#ffe0b8',gray:'#e5e5e5'})[schedule.theme] || '#bee0fa')}"></div>
                    <div class="row">

                        <div class="col-md-6">

                            <div class="form-group">

                                <label>
                                    Shipping Days
                                </label>

                                <input
                                    type="number"
                                    min="0"
                                    max="365"
                                    class="
                                        form-control
                                        schedule-item-field
                                    "
                                    data-field="days"
                                    value="${escapeHtml(
                                        schedule.days
                                    )}"
                                >

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="form-group">

                                <label>
                                    Theme
                                </label>

                                <select
                                    class="
                                        form-control
                                        schedule-item-field
                                    "
                                    data-field="theme"
                                >

                                    ${[
                                        'blue',
                                        'pink',
                                        'cyan',
                                        'orange',
                                        'gray',
                                    ]
                                    .map(
                                        value => `

                                            <option
                                                value="${value}"
                                                ${
                                                    schedule.theme === value
                                                    ? 'selected'
                                                    : ''
                                                }
                                            >
                                                ${value}
                                            </option>

                                        `
                                    )
                                    .join('')
                                    }

                                </select>

                            </div>

                        </div>

                    </div>

                </div>

            `;
        }


        function bindShippingScheduleEditors()
        {
            document
                .querySelectorAll(
                    '.add-shipping-schedule'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const data =
                                    collectShippingScheduleData(
                                        blockId
                                    );


                                data.schedules.push({

                                    id:
                                        generateScheduleId(),

                                    label:
                                        '通常納期',

                                    days:
                                        10,

                                    theme:
                                        'blue',

                                });


                                rerenderShippingSchedule(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.delete-shipping-schedule'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const data =
                                    collectShippingScheduleData(
                                        blockId
                                    );


                                data.schedules.splice(

                                    Number(
                                        this.dataset.index
                                    ),

                                    1

                                );


                                rerenderShippingSchedule(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.move-schedule-up'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const index =
                                    Number(
                                        this.dataset.index
                                    );


                                if (
                                    index <= 0
                                ) {

                                    return;

                                }


                                const data =
                                    collectShippingScheduleData(
                                        blockId
                                    );


                                [
                                    data.schedules[
                                        index - 1
                                    ],
                                    data.schedules[
                                        index
                                    ]
                                ] = [
                                    data.schedules[
                                        index
                                    ],
                                    data.schedules[
                                        index - 1
                                    ]
                                ];


                                rerenderShippingSchedule(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.move-schedule-down'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                const blockId =
                                    this.dataset
                                        .blockId;


                                const index =
                                    Number(
                                        this.dataset.index
                                    );


                                const data =
                                    collectShippingScheduleData(
                                        blockId
                                    );


                                if (
                                    index >=
                                    data.schedules.length - 1
                                ) {

                                    return;

                                }


                                [
                                    data.schedules[
                                        index
                                    ],
                                    data.schedules[
                                        index + 1
                                    ]
                                ] = [
                                    data.schedules[
                                        index + 1
                                    ],
                                    data.schedules[
                                        index
                                    ]
                                ];


                                rerenderShippingSchedule(
                                    blockId,
                                    data
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.shipping-schedule-editor input, .shipping-schedule-editor select, .shipping-schedule-editor textarea'
                )
                .forEach(
                    function (field) {

                        if (
                            field.dataset
                                .scheduleBound
                            === '1'
                        ) {

                            return;

                        }


                        field.dataset
                            .scheduleBound =
                                '1';


                        const refresh =
                            function () {

                                const editor =
                                    field.closest(
                                        '.shipping-schedule-editor'
                                    );


                                if (
                                    editor
                                ) {

                                    updateShippingSchedulePreview(
                                        editor.dataset
                                            .shippingScheduleBlock
                                    );

                                }

                            };


                        field.addEventListener(
                            'input',
                            refresh
                        );


                        field.addEventListener(
                            'change',
                            refresh
                        );

                    }
                );


            document
                .querySelectorAll(
                    '.shipping-schedule-editor'
                )
                .forEach(
                    function (editor) {

                        updateShippingSchedulePreview(
                            editor.dataset
                                .shippingScheduleBlock
                        );

                    }
                );
        }


        function collectShippingScheduleData(
            blockId
        )
        {
            const editor =
                document.querySelector(
                    `[data-shipping-schedule-block="${blockId}"]`
                );


            const result = {

                title:
                    '',

                display_type:
                    'stacked',

                intro_text:
                    '',

                start_label:
                    '',

                shipping_label:
                    '',

                footer_note:
                    '',

                schedules:
                    [],

            };


            if (
                !editor
            ) {

                return result;

            }


            editor
                .querySelectorAll(
                    '.shipping-schedule-main-field'
                )
                .forEach(
                    function (field) {

                        result[
                            field.dataset.field
                        ] =
                            field.value;

                    }
                );


            editor
                .querySelectorAll(
                    '.shipping-schedule-item'
                )
                .forEach(
                    function (item) {

                        const schedule =
                            {};


                        item
                            .querySelectorAll(
                                '.schedule-item-field'
                            )
                            .forEach(
                                function (field) {

                                    schedule[
                                        field.dataset.field
                                    ] =
                                        field.dataset.field === 'days'

                                        ? Number(
                                            field.value
                                        )

                                        : field.value;

                                }
                            );


                        result.schedules.push(
                            schedule
                        );

                    }
                );


            return result;
        }


        function rerenderShippingSchedule(
            blockId,
            data
        )
        {
            const editor =
                document.querySelector(
                    `[data-shipping-schedule-block="${blockId}"]`
                );


            if (
                !editor
            ) {

                return;

            }


            editor.innerHTML =
                renderShippingScheduleInner(
                    blockId,
                    data
                );


            bindShippingScheduleEditors();
        }


        async function updateShippingSchedulePreview(
            blockId
        )
        {
            const preview =
                document.querySelector(
                    `[data-schedule-preview="${blockId}"]`
                );


            if (
                !preview
            ) {

                return;

            }


            const data =
                collectShippingScheduleData(
                    blockId
                );


            if (
                !data.schedules.length
            ) {

                preview.innerHTML = `

                    <div class="text-muted text-center">
                        Add Schedule Items
                    </div>

                `;

                return;

            }


            try {

                await loadShippingHolidays();


                const schedules =
                    data.schedules.map(
                        function (schedule) {

                            return {

                                ...schedule,

                                calculation:
                                    (data.display_type === 'summary' ? calculateSummaryShippingDate : calculateShippingDate)(
                                        Number(
                                            schedule.days
                                        )
                                    ),

                            };

                        }
                    );


                preview.innerHTML =
                    data.display_type === 'summary'
                    ? renderSummarySchedulePreview(data, schedules)
                    : data.display_type === 'grouped'

                    ? renderGroupedSchedulePreview(
                        data,
                        schedules
                    )

                    : renderStackedSchedulePreview(
                        data,
                        schedules
                    );

            } catch (error) {

                preview.innerHTML = `

                    <div class="alert alert-danger">

                        ${escapeHtml(
                            formatError(
                                error
                            )
                        )}

                    </div>

                `;

            }
        }


        function calculateSummaryShippingDate(days)
        {
            // Match the storefront's noon cutoff and production/shipping day rules.
            let date = getTokyoTodayKey(), count = 0, safety = 0;
            days = Math.max(0, Math.floor(Number(days) || 0));
            if (!days) return {date};
            const hour = Number(new Intl.DateTimeFormat('en-GB', {timeZone:'Asia/Tokyo',hour:'2-digit',hour12:false}).format(new Date())) % 24;
            if (hour >= 12) date = addDaysToDateKey(date, 1);
            const types = key => new Set((shippingHolidays.get(key) || []).map(item => item.type));
            const blocked = key => [0,6].includes(dateKeyToUtcDate(key).getUTCDay()) || types(key).has('type2') || types(key).has('type3');
            while (count < days) {
                if (dateKeyToUtcDate(date).getUTCDay() !== 0 && !types(date).has('type3')) count++;
                if (count >= days) {
                    while (blocked(date)) {
                        date = addDaysToDateKey(date, 1);
                        if (++safety > 1500) throw new Error('Shipping calculation exceeded safety limit.');
                    }
                    return {date};
                }
                date = addDaysToDateKey(date, 1);
                if (++safety > 1500) throw new Error('Shipping calculation exceeded safety limit.');
            }
            return {date};
        }

        function renderSummarySchedulePreview(data, schedules)
        {
            const startColor = normalizeHexColor(data.start_background, '#bee0fa');
            const rows = schedules.map((schedule, index) => {
                const color = normalizeHexColor(schedule.background_color, ({blue:'#bee0fa',pink:'#f8cecc',cyan:'#c5f1f1',orange:'#ffe0b8',gray:'#e5e5e5'})[schedule.theme] || '#bee0fa');
                const label = schedule.label?.trim() || `${schedule.days}営業日出荷予定`;
                return `<tr>${index === 0 ? `<th style="background-color:${startColor}">${escapeHtml(data.start_label)}</th>` : ''}<th style="background-color:${color}">${escapeHtml(label)}</th></tr>
                    <tr>${index === 0 ? `<td rowspan="${schedules.length * 2 - 1}" class="shipping-summary-start" style="background-color:${startColor}">${escapeHtml(formatTokyoNowDisplay())}</td>` : ''}<td class="shipping-summary-date" style="background-color:${color}">${escapeHtml(formatDisplayDateKey(schedule.calculation.date))}</td></tr>`;
            }).join('');
            return `${data.title ? `<h3>${escapeHtml(data.title)}</h3>` : ''}<div class="shipping-summary-scroll"><table class="shipping-summary-table">${data.intro_text ? `<thead><tr><th colspan="2" class="shipping-summary-message">${escapeHtml(data.intro_text)}</th></tr></thead>` : ''}<tbody>${rows}</tbody></table></div>${data.footer_note ? `<p>${escapeHtml(data.footer_note)}</p>` : ''}`;
        }

        function renderGroupedSchedulePreview(
            data,
            schedules
        )
        {
            const startDate =
                formatTokyoNowDisplay();


            return `

                ${
                    data.title

                    ? `

                        <div class="schedule-live-preview-title">

                            ${escapeHtml(
                                data.title
                            )}

                        </div>

                    `

                    : ''
                }


                ${schedules
                    .map(
                        schedule => `

                            <div class="schedule-label-row">

                                <div
                                    class="
                                        schedule-label-badge
                                        schedule-theme-${normalizeScheduleTheme(
                                            schedule.theme
                                        )}
                                    "
                                >

                                    ${escapeHtml(
                                        schedule.label
                                    )}

                                </div>


                                <div class="schedule-days-label">

                                    ${escapeHtml(
                                        schedule.days
                                    )}営業日後出荷

                                </div>

                            </div>

                        `
                    )
                    .join('')
                }


                <table class="schedule-result-table">

                    <tr>

                        <th
                            colspan="2"
                            style="background:#fff"
                        >

                            ${escapeHtml(
                                data.intro_text
                            )}

                        </th>

                    </tr>


                    <tr>

                        <th class="schedule-result-start">

                            ${escapeHtml(
                                data.start_label
                            )}

                        </th>

                        <th class="schedule-result-end">

                            ${escapeHtml(
                                data.shipping_label
                            )}

                        </th>

                    </tr>


                    ${schedules
                        .map(
                            (
                                schedule,
                                index
                            ) => `

                                <tr>

                                    ${
                                        index === 0

                                        ? `

                                            <td
                                                class="schedule-result-start"
                                                rowspan="${schedules.length}"
                                            >

                                                <span class="schedule-result-date">

                                                    ${escapeHtml(
                                                        startDate
                                                    )}

                                                </span>

                                            </td>

                                        `

                                        : ''
                                    }


                                    <td class="schedule-result-end">

                                        <strong>

                                            ${escapeHtml(
                                                schedule.label
                                            )}

                                        </strong>

                                        <br>

                                        <span class="schedule-result-date">

                                            ${escapeHtml(
                                                formatDisplayDateKey(
                                                    schedule.calculation.date
                                                )
                                            )}

                                        </span>

                                    </td>

                                </tr>

                            `
                        )
                        .join('')
                    }

                </table>


                <div class="schedule-footer-note">

                    ${escapeHtml(
                        data.footer_note
                    )}

                </div>

            `;
        }


        function renderStackedSchedulePreview(
            data,
            schedules
        )
        {
            const startDate =
                formatTokyoNowDisplay();


            return `

                ${
                    data.title

                    ? `

                        <div class="schedule-live-preview-title">

                            ${escapeHtml(
                                data.title
                            )}

                        </div>

                    `

                    : ''
                }


                ${schedules
                    .map(
                        schedule => `

                            <div class="schedule-stacked-item">

                                <div class="schedule-label-row">

                                    <div
                                        class="
                                            schedule-label-badge
                                            schedule-theme-${normalizeScheduleTheme(
                                                schedule.theme
                                            )}
                                        "
                                    >

                                        ${escapeHtml(
                                            schedule.label
                                        )}

                                    </div>


                                    <div class="schedule-days-label">

                                        ${escapeHtml(
                                            schedule.days
                                        )}営業日後出荷

                                    </div>

                                </div>


                                <table class="schedule-result-table">

                                    <tr>

                                        <th
                                            colspan="2"
                                            style="background:#fff"
                                        >

                                            ${escapeHtml(
                                                schedule.message || (schedule.theme === 'cyan'
                                                    ? '今、この製品をご注文頂いた場合の出荷予定日を表示中'
                                                    : data.intro_text)
                                            )}

                                        </th>

                                    </tr>


                                    <tr>

                                        <th class="schedule-result-start">

                                            ${escapeHtml(
                                                data.start_label
                                            )}

                                        </th>

                                        <th class="schedule-result-end">

                                            ${escapeHtml(
                                                data.shipping_label
                                            )}

                                        </th>

                                    </tr>


                                    <tr>

                                        <td class="schedule-result-start">

                                            <span class="schedule-result-date">

                                                ${escapeHtml(
                                                    startDate
                                                )}

                                            </span>

                                        </td>


                                        <td class="schedule-result-end">

                                            <span class="schedule-result-date">

                                                ${escapeHtml(
                                                    formatDisplayDateKey(
                                                        schedule.calculation.date
                                                    )
                                                )}

                                            </span>

                                        </td>

                                    </tr>

                                </table>

                            </div>

                        `
                    )
                    .join('')
                }


                <div class="schedule-footer-note">

                    ${escapeHtml(
                        data.footer_note
                    )}

                </div>

            `;
        }


        function generateScheduleId()
        {
            return (

                'schedule_'

                +
                Date.now()

                +
                '_'

                +
                Math
                    .random()
                    .toString(36)
                    .substring(
                        2,
                        9
                    )

            );
        }


        function normalizeScheduleTheme(
            value
        )
        {
            return [
                'blue',
                'pink',
                'cyan',
                'orange',
                'gray',
            ].includes(
                value
            )
                ? value
                : 'blue';
        }


        /*
        |--------------------------------------------------------------------------
        | Holidays
        |--------------------------------------------------------------------------
        */

        async function loadShippingHolidays()
        {
            if (
                shippingHolidayLoadPromise
            ) {

                return shippingHolidayLoadPromise;

            }


            shippingHolidayLoadPromise =
                (
                    async function () {

                        const from =
                            getTokyoTodayKey();


                        const to =
                            addDaysToDateKey(
                                from,
                                730
                            );


                        const response =
                            await fetch(

                                `/api/v1/holidays?from=${encodeURIComponent(
                                    from
                                )}&to=${encodeURIComponent(
                                    to
                                )}&calendar_type=normal`,

                                {
                                    credentials:
                                        'same-origin',

                                    headers: {
                                        'Accept':
                                            'application/json',
                                    },
                                }

                            );


                        const result =
                            await response.json();


                        if (
                            !response.ok
                        ) {

                            throw result;

                        }


                        const map =
                            new Map();


                        extractHolidayArray(
                            result
                        )
                        .forEach(
                            function (holiday) {

                                const type =
                                    holiday.holiday_type
                                    ??
                                    holiday.type;


                                const date =
                                    String(
                                        holiday.holiday_date
                                        ??
                                        holiday.date
                                        ??
                                        ''
                                    )
                                    .substring(
                                        0,
                                        10
                                    );


                                if (
                                    !date
                                    ||
                                    ![
                                        'type1',
                                        'type2',
                                        'type3',
                                    ].includes(
                                        type
                                    )
                                ) {

                                    return;

                                }


                                if (
                                    !map.has(
                                        date
                                    )
                                ) {

                                    map.set(
                                        date,
                                        []
                                    );

                                }


                                map
                                    .get(
                                        date
                                    )
                                    .push({

                                        type:
                                            type,

                                        title:
                                            holiday.title
                                            ?? '',

                                    });

                            }
                        );


                        shippingHolidays =
                            map;


                        return map;

                    }
                )();


            return shippingHolidayLoadPromise;
        }


        function extractHolidayArray(
            result
        )
        {
            if (
                Array.isArray(
                    result
                )
            ) {

                return result;

            }


            if (
                Array.isArray(
                    result?.data
                )
            ) {

                return result.data;

            }


            if (
                Array.isArray(
                    result?.data?.holidays
                )
            ) {

                return result.data.holidays;

            }


            if (
                Array.isArray(
                    result?.holidays
                )
            ) {

                return result.holidays;

            }


            return [];
        }


        function calculateShippingDate(
            shippingDays
        )
        {
            const days =
                Number(
                    shippingDays
                );


            let date =
                getTokyoTodayKey();


            let count =
                0;


            let safety =
                0;


            const skipped =
                [];


            if (
                !Number.isFinite(
                    days
                )
                ||
                days <= 0
            ) {

                return {

                    date:
                        date,

                    skipped:
                        skipped,

                };

            }


            while (
                count < days
            ) {

                date =
                    addDaysToDateKey(
                        date,
                        1
                    );


                safety++;


                if (
                    safety > 1500
                ) {

                    throw new Error(
                        'Shipping calculation exceeded safety limit.'
                    );

                }


                const holidays =
                    shippingHolidays.get(
                        date
                    )
                    ?? [];


                if (
                    holidays.length
                ) {

                    skipped.push({

                        date:
                            date,

                        holidays:
                            holidays,

                    });


                    continue;

                }


                count++;

            }


            return {

                date:
                    date,

                skipped:
                    skipped,

            };
        }


        function renderSkippedShippingDays(
            element,
            items
        )
        {
            if (
                !element
            ) {

                return;

            }


            if (
                !items.length
            ) {

                element.classList.add(
                    'd-none'
                );


                element.innerHTML =
                    '';


                return;

            }


            element.innerHTML = `

                <strong>
                    Skipped Holiday:
                </strong>

                <div class="mt-1">

                    ${items
                        .slice(
                            0,
                            20
                        )
                        .map(
                            item => `

                                <span class="shipping-preview-skipped-item">

                                    ${escapeHtml(
                                        formatDisplayDateKey(
                                            item.date
                                        )
                                    )}

                                </span>

                            `
                        )
                        .join('')
                    }

                </div>

            `;


            element.classList.remove(
                'd-none'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Date Helpers
        |--------------------------------------------------------------------------
        */

        function getTokyoTodayKey()
        {
            const parts =
                new Intl.DateTimeFormat(
                    'en-CA',
                    {
                        timeZone:
                            'Asia/Tokyo',

                        year:
                            'numeric',

                        month:
                            '2-digit',

                        day:
                            '2-digit',
                    }
                )
                .formatToParts(
                    new Date()
                );


            const values =
                {};


            parts.forEach(
                function (part) {

                    values[
                        part.type
                    ] =
                        part.value;

                }
            );


            return `${values.year}-${values.month}-${values.day}`;
        }


        function formatTokyoNowDisplay()
        {
            return new Intl.DateTimeFormat(
                'ja-JP',
                {
                    timeZone:
                        'Asia/Tokyo',

                    month:
                        '2-digit',

                    day:
                        '2-digit',

                    weekday:
                        'short',

                    hour:
                        '2-digit',

                    minute:
                        '2-digit',

                    hour12:
                        false,
                }
            )
            .format(
                new Date()
            );
        }


        function dateKeyToUtcDate(
            dateKey
        )
        {
            const [
                year,
                month,
                day
            ] =
                String(
                    dateKey
                )
                .split('-')
                .map(
                    Number
                );


            return new Date(
                Date.UTC(
                    year,
                    month - 1,
                    day,
                    12
                )
            );
        }


        function utcDateToDateKey(
            date
        )
        {
            return (

                date.getUTCFullYear()

                +
                '-'

                +
                String(
                    date.getUTCMonth() + 1
                )
                .padStart(
                    2,
                    '0'
                )

                +
                '-'

                +
                String(
                    date.getUTCDate()
                )
                .padStart(
                    2,
                    '0'
                )

            );
        }


        function addDaysToDateKey(
            dateKey,
            days
        )
        {
            const date =
                dateKeyToUtcDate(
                    dateKey
                );


            date.setUTCDate(
                date.getUTCDate()
                +
                Number(
                    days
                )
            );


            return utcDateToDateKey(
                date
            );
        }


        function formatDisplayDateKey(
            dateKey
        )
        {
            const date =
                dateKeyToUtcDate(
                    dateKey
                );


            const weekdays = [

                '日',
                '月',
                '火',
                '水',
                '木',
                '金',
                '土',

            ];


            const month =
                String(
                    date.getUTCMonth() + 1
                )
                .padStart(
                    2,
                    '0'
                );


            const day =
                String(
                    date.getUTCDate()
                )
                .padStart(
                    2,
                    '0'
                );


            return (

                `${month}月${day}日(${weekdays[
                    date.getUTCDay()
                ]})`

            );
        }


        /*
        |--------------------------------------------------------------------------
        | Inputs
        |--------------------------------------------------------------------------
        */

        function textInput(
            blockId,
            field,
            label,
            value
        )
        {
            return `

                <div class="form-group">

                    <label>
                        ${escapeHtml(
                            label
                        )}
                    </label>

                    <input
                        type="text"
                        class="
                            form-control
                            product-field
                        "
                        data-block-id="${blockId}"
                        data-field="${field}"
                        value="${escapeHtml(
                            value
                        )}"
                    >

                </div>

            `;
        }

        function imageUploaderInput(
            blockId,
            field,
            label,
            value,
            saveAsBlockField = true
        )
        {
            const hasImg =
                String(value ?? '').trim() !== '';

            return `
                <div class="form-group single-image-uploader-wrapper" data-image-uploader-block="${blockId}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="mb-0 font-weight-bold">
                            ${escapeHtml(label)}
                        </label>
                        <span class="small font-weight-bold single-image-upload-status" style="font-size: 11px;"></span>
                    </div>

                    <div class="single-image-preview-box mb-2 p-1 border rounded bg-light text-center ${hasImg ? '' : 'd-none'}" style="max-height: 120px;">
                        <img ${hasImg ? `src="${escapeHtml(value)}"` : ''} class="img-fluid single-image-preview" style="max-height: 110px; object-fit: contain;">
                    </div>

                    <div class="input-group input-group-sm">
                        <input
                            type="text"
                            class="
                                form-control
                                ${saveAsBlockField ? 'product-field' : ''}
                                single-image-input-value
                            "
                            data-block-id="${blockId}"
                            data-field="${field}"
                            value="${escapeHtml(value)}"
                            placeholder="/products/images/... or https://..."
                        >
                        <div class="input-group-append">
                            <button
                                type="button"
                                class="btn btn-outline-primary btn-upload-single-image"
                                data-block-id="${blockId}"
                                title="Upload image"
                            >
                                <i class="fas fa-upload mr-1"></i> Upload
                            </button>
                        </div>
                    </div>

                    <input
                        type="file"
                        class="d-none single-image-file-input"
                        data-block-id="${blockId}"
                        accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml"
                    >
                </div>
            `;
        }

        function imageSwatchEditorRow(blockId, item = {})
        {
            return `
                <div class="border rounded bg-white p-3 mb-2" data-image-swatch-row>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="btn btn-sm btn-light" style="cursor:grab;touch-action:none" data-image-swatch-handle title="Drag to reorder" aria-hidden="true">☰</span>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" data-image-swatch-action="up" aria-label="Move sample up">↑</button>
                            <button type="button" class="btn btn-outline-secondary" data-image-swatch-action="down" aria-label="Move sample down">↓</button>
                            <button type="button" class="btn btn-outline-danger" data-image-swatch-action="remove">Remove</button>
                        </div>
                    </div>
                    ${imageUploaderInput(blockId, 'swatch_image_url', 'Sample image', item.image_url ?? '', false)}
                    <label class="d-block">Zoom image URL (optional)
                        <input class="form-control form-control-sm" maxlength="2000" data-image-swatch-zoom-url value="${escapeHtml(item.zoom_url ?? '')}">
                    </label>
                    <div class="form-row">
                        <label class="col-md-4">Label
                            <input class="form-control" maxlength="150" data-image-swatch-label value="${escapeHtml(item.label ?? '')}">
                        </label>
                        <label class="col-md-4">Text below image
                            <input class="form-control" maxlength="500" data-image-swatch-caption value="${escapeHtml(item.caption ?? '')}">
                        </label>
                        <label class="col-md-4">Alt Text
                            <input class="form-control" maxlength="500" data-image-swatch-alt value="${escapeHtml(item.alt ?? '')}">
                        </label>
                    </div>
                </div>
            `;
        }

        function imageSwatchesEditor(block, content)
        {
            const width = Math.max(48, Math.min(600, Number(block.settings?.swatch_width ?? 106))) || 106;
            const gap = Math.max(0, Math.min(48, Number(block.settings?.swatch_gap ?? 10))) || 0;
            const columns = [1, 2, 3, 4, 5, 6, 7, 8].includes(Number(block.settings?.swatch_columns)) ? Number(block.settings.swatch_columns) : 0;
            const mobileColumns = [1, 2, 3, 4].includes(Number(block.settings?.swatch_mobile_columns)) ? Number(block.settings.swatch_mobile_columns) : 0;
            const labelPosition = block.settings?.swatch_label_position === 'top' ? 'top' : 'bottom';
            const openModal = block.settings?.swatch_open_modal === true
                || block.settings?.swatch_open_modal === 1
                || block.settings?.swatch_open_modal === '1';
            const showZoomHint = ![false, 0, '0'].includes(block.settings?.swatch_show_zoom_hint);
            const items = Array.isArray(content.swatches) ? content.swatches.slice(0, 50) : [];
            const limitWidth = [true, 1, '1'].includes(block.settings?.swatch_limit_column_width);
            const previewClasses = `image-swatches${columns ? ' image-swatches--columns' : ''}${mobileColumns ? ' image-swatches--mobile-columns' : ''}${limitWidth ? ' image-swatches--limited-columns' : ''}`;
            const gridStyle = `${columns ? `--image-swatch-columns:${columns};` : ''}${mobileColumns ? `--image-swatch-mobile-columns:${mobileColumns};` : ''}`;
            return `
                <div data-image-swatches-editor data-block-id="${escapeHtml(block.id)}" data-label-position="${labelPosition}"
                    data-open-modal="${openModal ? '1' : '0'}" data-show-zoom-hint="${showZoomHint ? '1' : '0'}"
                    data-zoom-hint-text="${escapeHtml(block.settings?.swatch_zoom_hint_text ?? '')}">
                    <div data-image-swatch-list>${items.map(item => imageSwatchEditorRow(block.id, item)).join('')}</div>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-image-swatch-action="add">Add sample</button>
                    <div class="small font-weight-bold mt-3 mb-2">Swatches preview</div>
                    <div class="${previewClasses}" data-image-swatch-preview style="--image-swatch-width:${width}px;--image-swatch-gap:${gap}px;${gridStyle}"></div>
                </div>
            `;
        }

        function collectImageSwatches(editor)
        {
            return {swatches: [...editor.querySelectorAll('[data-image-swatch-row]')].map(row => ({
                image_url: row.querySelector('.single-image-input-value').value.trim(),
                zoom_url: row.querySelector('[data-image-swatch-zoom-url]').value.trim(),
                label: row.querySelector('[data-image-swatch-label]').value.trim(),
                caption: row.querySelector('[data-image-swatch-caption]').value.trim(),
                alt: row.querySelector('[data-image-swatch-alt]').value.trim(),
            })).filter(item => item.image_url !== '')};
        }

        const imageSwatchesSortables = [];

        function bindImageSwatchesEditors()
        {
            imageSwatchesSortables.splice(0).forEach(sortable => sortable.destroy());
            document.querySelectorAll('[data-image-swatches-editor]').forEach(editor => {
                const list = editor.querySelector('[data-image-swatch-list]');
                const preview = editor.querySelector('[data-image-swatch-preview]');
                const add = editor.querySelector('[data-image-swatch-action="add"]');
                const labelPosition = editor.dataset.labelPosition === 'top' ? 'top' : 'bottom';
                const openModal = editor.dataset.openModal === '1';
                const showZoomHint = editor.dataset.showZoomHint !== '0';
                const refresh = () => {
                    const rows = [...list.children];
                    rows.forEach((row, index) => {
                        row.querySelector('[data-image-swatch-action="up"]').disabled = index === 0;
                        row.querySelector('[data-image-swatch-action="down"]').disabled = index === rows.length - 1;
                    });
                    add.disabled = rows.length >= 50;
                    const items = collectImageSwatches(editor).swatches.flatMap(item => {
                        const src = normalizeRichTextImageUrl(item.image_url);
                        if (!src) return [];
                        const label = item.label ? `<div class="image-swatches__label">${escapeHtml(item.label)}</div>` : '';
                        const caption = item.caption ? `<figcaption class="image-swatches__caption">${escapeHtml(item.caption)}</figcaption>` : '';
                        const zoomHint = openModal && showZoomHint
                            ? `<small class="image-swatches__zoom-hint">${escapeHtml(editor.dataset.zoomHintText || '📷クリックすると拡大します')}</small>` : '';
                        return `
                            <figure class="image-swatches__item">
                                ${labelPosition === 'top' ? label : ''}
                                <img class="image-swatches__image" src="${escapeHtml(src)}" alt="${escapeHtml(item.alt || item.label)}">
                                ${zoomHint}
                                ${labelPosition === 'bottom' ? label : ''}
                                ${caption}
                            </figure>
                        `;
                    });
                    preview.innerHTML = items.length ? items.join('') : '<p class="small text-muted mb-0">Add sample images to preview them here.</p>';
                };
                editor.oninput = refresh;
                editor.onclick = event => {
                    const button = event.target.closest('[data-image-swatch-action]');
                    if (!button || button.disabled) return;
                    const row = button.closest('[data-image-swatch-row]');
                    switch (button.dataset.imageSwatchAction) {
                        case 'add':
                            list.insertAdjacentHTML('beforeend', imageSwatchEditorRow(editor.dataset.blockId));
                            bindSingleImageUploaders();
                            list.lastElementChild.querySelector('.single-image-input-value').focus();
                            break;
                        case 'remove':
                            row.remove();
                            add.focus({preventScroll: true});
                            break;
                        case 'up':
                            if (row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
                            break;
                        case 'down':
                            if (row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
                            break;
                    }
                    refresh();
                };
                if (window.Sortable) {
                    imageSwatchesSortables.push(new Sortable(list, {
                        animation: 150,
                        handle: '[data-image-swatch-handle]',
                        draggable: '[data-image-swatch-row]',
                        onEnd: refresh,
                    }));
                }
                refresh();
            });
        }

        function imageDetailPairEditor(block, content)
        {
            const width = Number(block.settings?.main_image_width ?? 65);
            const mainWidth = [50, 60, 65, 70, 75].includes(width) ? width : 65;
            const slotEditor = (slot, label, fallbackAction) => {
                const prefix = `${slot}_image_`;
                const action = content[prefix + 'action'] ?? fallbackAction;
                return `
                    <fieldset class="col-md-6 mb-3" data-image-detail-slot="${slot}">
                        ${imageUploaderInput(block.id, prefix + 'url', `${label} Image`, content[prefix + 'url'] ?? '')}
                        ${textInput(block.id, prefix + 'alt', 'Alt Text', content[prefix + 'alt'] ?? '')}
                        <label class="d-block">Label under image (optional)
                            <input type="text" maxlength="150" class="form-control product-field"
                                data-block-id="${escapeHtml(block.id)}" data-field="${prefix}label"
                                value="${escapeHtml(content[prefix + 'label'] ?? '')}">
                        </label>
                        <label class="d-block">On click
                            <select class="form-control product-field" data-block-id="${escapeHtml(block.id)}" data-field="${prefix}action">
                                ${[['none', 'Display only'], ['zoom', 'Enlarge image'], ['link', 'Open link']].map(([value, title]) =>
                                    `<option value="${value}" ${action === value ? 'selected' : ''}>${title}</option>`
                                ).join('')}
                            </select>
                        </label>
                        <div data-image-detail-link-settings>
                            ${linkUrlInput(block.id, prefix + 'link', 'Image Link URL', content[prefix + 'link'] ?? '')}
                        </div>
                    </fieldset>
                `;
            };

            return `
                <div data-image-detail-pair-editor>
                    <div class="row">${slotEditor('main', 'Main', 'zoom')}${slotEditor('detail', 'Detail', 'none')}</div>
                    <div class="small font-weight-bold mb-2">Image pair preview</div>
                    <div class="image-detail-pair image-detail-pair--with-labels" style="--image-detail-main:${mainWidth}fr;--image-detail-secondary:${100 - mainWidth}fr">
                        ${[['main', 'Main image'], ['detail', 'Detail image']].map(([slot, label]) => `
                            <figure class="image-detail-pair__figure" data-image-detail-preview="${slot}">
                                <div class="image-detail-pair__panel">
                                    <img alt="" hidden>
                                    <span class="image-detail-pair__placeholder">${label}</span>
                                    <span class="image-detail-pair__hint" hidden>📷 クリックすると拡大します</span>
                                </div>
                                <figcaption class="image-detail-pair__label" hidden></figcaption>
                            </figure>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        function bindImageDetailPairEditors()
        {
            document.querySelectorAll('[data-image-detail-pair-editor]').forEach(editor => {
                editor.querySelectorAll('[data-image-detail-slot]').forEach(fields => {
                    const slot = fields.dataset.imageDetailSlot;
                    const url = fields.querySelector('.single-image-input-value');
                    const alt = fields.querySelector(`[data-field="${slot}_image_alt"]`);
                    const label = fields.querySelector(`[data-field="${slot}_image_label"]`);
                    const action = fields.querySelector('select');
                    const linkSettings = fields.querySelector('[data-image-detail-link-settings]');
                    const preview = editor.querySelector(`[data-image-detail-preview="${slot}"]`);
                    const image = preview.querySelector('img');
                    const placeholder = preview.querySelector('.image-detail-pair__placeholder');
                    const hint = preview.querySelector('.image-detail-pair__hint');
                    const caption = preview.querySelector('figcaption');
                    const update = () => {
                        const source = normalizeRichTextImageUrl(url.value);
                        if (source) image.setAttribute('src', source);
                        else image.removeAttribute('src');
                        image.alt = alt.value;
                        image.hidden = !source;
                        placeholder.hidden = Boolean(source);
                        hint.hidden = !source || action.value !== 'zoom';
                        caption.textContent = label.value.trim();
                        caption.hidden = !source || !caption.textContent;
                        linkSettings.hidden = action.value !== 'link';
                    };
                    url.addEventListener('input', update);
                    alt.addEventListener('input', update);
                    label.addEventListener('input', update);
                    action.addEventListener('change', update);
                    update();
                });
            });
        }

        function bindSingleImageUploaders()
        {
            document.querySelectorAll('.single-image-input-value').forEach(input => {
                input.oninput = function () {
                    const wrapper = this.closest('.single-image-uploader-wrapper');
                    const previewBox = wrapper.querySelector('.single-image-preview-box');
                    const img = wrapper.querySelector('.single-image-preview');
                    const url = this.value.trim();

                    previewBox.classList.toggle('d-none', url === '');
                    if (url === '') {
                        img.removeAttribute('src');
                    } else {
                        img.src = url;
                    }
                };
            });

            document
                .querySelectorAll('.btn-upload-single-image')
                .forEach(function (btn) {
                    btn.onclick = function () {
                        const wrapper = this.closest('.single-image-uploader-wrapper');
                        wrapper?.querySelector('.single-image-file-input')?.click();
                    };
                });

            document
                .querySelectorAll('.single-image-file-input')
                .forEach(function (input) {
                    input.onchange = async function () {
                        const file = this.files?.[0];
                        if (!file) return;

                        const wrapper = this.closest('.single-image-uploader-wrapper');
                        const status = wrapper?.querySelector('.single-image-upload-status');
                        const btn = wrapper?.querySelector('.btn-upload-single-image');

                        try {
                            if (status) {
                                status.className = 'small font-weight-bold single-image-upload-status text-warning';
                                status.textContent = '⏳ Uploading...';
                            }
                            if (btn) btn.disabled = true;

                            const url = await uploadSingleImageFile(file);

                            const textInput = wrapper?.querySelector('.single-image-input-value');
                            if (textInput) {
                                textInput.value = url;
                                textInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }

                            if (status) {
                                status.className = 'small font-weight-bold single-image-upload-status text-success';
                                status.textContent = '✓ Uploaded';
                                setTimeout(function () {
                                    if (status && status.textContent === '✓ Uploaded') status.textContent = '';
                                }, 3000);
                            }
                        } catch (err) {
                            alert(err?.message || 'Upload failed');
                            if (status) {
                                status.className = 'small font-weight-bold single-image-upload-status text-danger';
                                status.textContent = '❌ Upload failed';
                            }
                        } finally {
                            if (btn) btn.disabled = false;
                            this.value = '';
                        }
                    };
                });
        }


        function textareaInput(
            blockId,
            field,
            label,
            value,
            rows = 3
        )
        {
            return `

                <div class="form-group">

                    <label>
                        ${escapeHtml(
                            label
                        )}
                    </label>

                    <textarea
                        class="
                            form-control
                            product-field
                        "
                        rows="${rows}"
                        data-block-id="${blockId}"
                        data-field="${field}"
                    >${escapeHtml(
                        value
                    )}</textarea>

                </div>

            `;
        }


        function richTextEditor(
            blockId,
            value,
            contentFormat = 'plain',
            textSize = 'normal',
            valueField = 'content',
            appearanceSettings = null,
            isTableCell = false
        )
        {
            const normalizedTextSize =
                [
                    'normal',
                    'small',
                ].includes(
                    textSize
                )
                    ? textSize
                    : 'normal';

            const hasBubble = appearanceSettings?.text_appearance === 'thought_bubble';
            const bubbleColor = /^#[0-9a-f]{6}$/i.test(appearanceSettings?.bubble_color ?? '')
                ? appearanceSettings.bubble_color
                : '#fff2cc';

            return `

                <div class="form-group rich-text-editor-group">

                    <label>
                        Content
                    </label>


                    <div
                        class="rich-text-editor"
                        data-rich-text-editor="${escapeHtml(
                            blockId
                        )}"
                        data-content-format="${
                            contentFormat === 'html'
                                ? 'html'
                                : 'plain'
                        }"
                    >

                        ${isTableCell ? '' : `<div class="rich-text-display-size-control">

                            <div ${appearanceSettings ? 'class="d-flex flex-wrap align-items-end" style="gap: 12px"' : ''}>
                            <div>
                            <label>
                                Text Size
                            </label>


                            <select
                                class="
                                    form-control
                                    product-field
                                    rich-text-display-size
                                "
                                data-block-id="${escapeHtml(
                                    blockId
                                )}"
                                data-field="text_size"
                            >

                                <option
                                    value="normal"
                                    ${
                                        normalizedTextSize
                                        ===
                                        'normal'
                                            ? 'selected'
                                            : ''
                                    }
                                >
                                    Normal (Default)
                                </option>


                                <option
                                    value="small"
                                    ${
                                        normalizedTextSize
                                        ===
                                        'small'
                                            ? 'selected'
                                            : ''
                                    }
                                >
                                    Small
                                </option>

                            </select>
                            </div>

                            ${appearanceSettings ? `
                                <div>
                                    <label for="text-appearance-${escapeHtml(blockId)}">Appearance</label>
                                    <select id="text-appearance-${escapeHtml(blockId)}" class="form-control product-field"
                                        data-block-id="${escapeHtml(blockId)}" data-field="text_appearance">
                                        <option value="plain">Plain</option>
                                        <option value="thought_bubble" ${hasBubble ? 'selected' : ''}>Thought Bubble</option>
                                    </select>
                                </div>
                                <div data-bubble-color-control ${hasBubble ? '' : 'hidden'}>
                                    <label for="text-bubble-color-${escapeHtml(blockId)}">Bubble color</label>
                                    <input id="text-bubble-color-${escapeHtml(blockId)}" type="color" class="form-control product-field"
                                        data-block-id="${escapeHtml(blockId)}" data-field="bubble_color" value="${escapeHtml(bubbleColor)}">
                                </div>
                            ` : ''}
                            </div>

                        </div>`}

                        <div class="rich-text-toolbar">

                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-command"
                                data-command="bold"
                                title="Bold"
                            >
                                <strong>B</strong>
                            </button>


                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-command"
                                data-command="italic"
                                title="Italic"
                            >
                                <em>I</em>
                            </button>


                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-command"
                                data-command="underline"
                                title="Underline"
                            >
                                <u>U</u>
                            </button>

                            ${[['justifyLeft','Align left','Left'],['justifyCenter','Align center','Center'],['justifyRight','Align right','Right']].map(([command,label,text]) => `<button type="button" class="btn btn-sm btn-light rich-text-command" data-command="${command}" title="${label}" aria-label="${label}">${text}</button>`).join('')}


                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-link-command"
                                title="Add link to selected text"
                            >
                                🔗 Link
                            </button>


                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-unlink-command"
                                title="Remove link from selected text"
                            >
                                Unlink
                            </button>


                            <button
                                type="button"
                                class="btn btn-sm btn-light rich-text-file-upload"
                                title="Upload a file and insert its link"
                            >
                                📎 File
                            </button>


                            <input
                                type="file"
                                class="d-none rich-text-file-input"
                                accept=".pdf,.zip,.rar,.7z,.ai,.psd,.eps,.svg,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.webp,.gif"
                            >


                            <span class="small text-muted rich-text-file-status"></span>

                            <button type="button" class="btn btn-sm btn-light rich-text-image-upload" title="Upload an image, or drag image files into the text area">Image</button>
                            <input type="file" class="d-none rich-text-image-input" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml">
                            <button type="button" class="btn btn-sm btn-light rich-text-image-url" title="Insert an image from a URL">Image URL</button>
                            <button type="button" class="btn btn-sm btn-light rich-text-image-row-insert" title="Insert a row with headings and image cells">Image Row</button>
                            <span class="small text-muted rich-text-image-status" role="status" aria-live="polite"></span>


                            <select
                                class="form-control form-control-sm rich-text-font"
                                title="Font"
                            >
                                <option value="">
                                    Font
                                </option>
                                <option value="Arial">
                                    Arial
                                </option>
                                <option value="Noto Sans JP">
                                    Noto Sans JP
                                </option>
                                <option value="serif">
                                    Serif
                                </option>
                                <option value="sans-serif">
                                    Sans Serif
                                </option>
                            </select>


                            <select
                                class="form-control form-control-sm rich-text-size"
                                title="Font size"
                            >
                                <option value="">
                                    Size
                                </option>
                                <option value="1">10px</option>
                                <option value="2">13px</option>
                                <option value="3">16px</option>
                                <option value="4">18px</option>
                                <option value="5">24px</option>
                                <option value="6">32px</option>
                                <option value="7">48px</option>
                            </select>


                            <label class="mb-0 small" title="Text color">
                                Color

                                <input
                                    type="color"
                                    class="rich-text-color"
                                    value="#000000"
                                >
                            </label>


                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary rich-text-command"
                                data-command="removeFormat"
                                title="Clear formatting"
                            >
                                Clear
                            </button>

                        </div>


                        <div
                            class="rich-text-surface ${isTableCell ? 'flex-cell-rich-text-surface' : ''} ${
                                normalizedTextSize
                                ===
                                'small'
                                    ? 'rich-text-surface-small'
                                    : ''
                            }"
                            contenteditable="true"
                            role="textbox"
                            aria-multiline="true"
                            spellcheck="true"
                        ></div>


                        <textarea
                            hidden
                            class="${isTableCell ? 'flex-cell-field' : 'product-field'} rich-text-value"
                            data-block-id="${escapeHtml(
                                blockId
                            )}"
                            data-field="${escapeHtml(
                                valueField
                            )}"
                        >${isTableCell ? '\n' : ''}${escapeHtml(
                            value
                        )}</textarea>


                        <input
                            type="hidden"
                            class="${isTableCell ? 'flex-cell-field' : 'product-field'}"
                            data-block-id="${escapeHtml(
                                blockId
                            )}"
                            data-field="content_format"
                            value="${isTableCell && contentFormat !== 'html' ? 'plain' : 'html'}"
                        >

                    </div>

                </div>

            `;
        }


        function normalizeRichTextLinkUrl(
            value
        )
        {
            const href =
                String(
                    value
                    ?? ''
                )
                .trim();


            if (
                href === ''
                ||
                href.length > 2000
            ) {

                return null;

            }


            if (
                href.startsWith('/')
                &&
                !href.startsWith('//')
            ) {

                return href;

            }


            try {

                const parsed =
                    new URL(
                        href,
                        window.location.origin
                    );


                if (
                    ![
                        'http:',
                        'https:',
                        'mailto:',
                    ].includes(
                        parsed.protocol
                    )
                ) {

                    return null;

                }

            } catch (error) {

                return null;

            }


            return href;
        }


        function normalizeRichTextImageUrl(value)
        {
            const source = String(value ?? '').trim();
            if (!source || source.length > 2000) return null;
            if (source.startsWith('/') && !source.startsWith('//')) return source;
            try {
                const parsed = new URL(source);
                return ['http:', 'https:'].includes(parsed.protocol) ? source : null;
            } catch {
                return null;
            }
        }

        function normalizeRichTextColor(
            value
        )
        {
            const color =
                String(
                    value
                    ?? ''
                )
                .trim()
                .toLowerCase();


            if (
                /^#[0-9a-f]{3}$/.test(
                    color
                )
            ) {

                return `#${color[1]}${color[1]}${color[2]}${color[2]}${color[3]}${color[3]}`;

            }


            if (
                /^#[0-9a-f]{6}$/.test(
                    color
                )
                ||
                /^rgba?\(\s*(?:\d{1,3}%?|\d*\.\d+%?)\s*,\s*(?:\d{1,3}%?|\d*\.\d+%?)\s*,\s*(?:\d{1,3}%?|\d*\.\d+%?)(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/.test(
                    color
                )
                ||
                /^hsla?\(\s*-?\d*\.?\d+\s*,\s*\d{1,3}%\s*,\s*\d{1,3}%(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/.test(
                    color
                )
            ) {

                return color;

            }


            return null;
        }


        function normalizeRichTextInlineStyle(
            style
        )
        {
            const normalized = [];

            String(
                style
                ?? ''
            )
            .split(';')
            .forEach(
                function (declaration) {

                    const separator =
                        declaration.indexOf(':');


                    if (
                        separator === -1
                    ) {

                        return;

                    }


                    const property =
                        declaration
                            .slice(
                                0,
                                separator
                            )
                            .trim()
                            .toLowerCase();


                    const value =
                        declaration
                            .slice(
                                separator + 1
                            )
                            .trim();

                    const normalizedValue =
                        value
                            .replace(
                                /\s*!important\s*$/i,
                                ''
                            )
                            .trim();

                    if (property === 'text-align' && ['left','center','right'].includes(normalizedValue.toLowerCase())) {
                        normalized.push(`text-align:${normalizedValue.toLowerCase()}`);
                        return;
                    }


                    if (
                        ['color', 'background-color', 'background'].includes(property)
                    ) {

                        const color =
                            normalizeRichTextColor(
                                normalizedValue
                            );


                        if (
                            color !== null
                        ) {

                            normalized.push(
                                `${property === 'color' ? 'color' : 'background-color'}:${color}`
                            );

                        }


                        return;

                    }


                    if (
                        property === 'font-weight'
                        &&
                        (
                            [
                                'normal',
                                'bold',
                                'bolder',
                                'lighter',
                            ]
                            .includes(
                                normalizedValue.toLowerCase()
                            )
                            ||
                            /^[1-9]00$/.test(
                                normalizedValue
                            )
                        )
                    ) {

                        normalized.push(
                            `font-weight:${normalizedValue.toLowerCase()}`
                        );


                        return;

                    }


                    if (
                        property === 'font-style'
                        &&
                        [
                            'normal',
                            'italic',
                            'oblique',
                        ]
                        .includes(
                            normalizedValue.toLowerCase()
                        )
                    ) {

                        normalized.push(
                            `font-style:${normalizedValue.toLowerCase()}`
                        );


                        return;

                    }


                    if (
                        property === 'text-decoration'
                    ) {

                        const allowed = [
                            'none',
                            'underline',
                            'overline',
                            'line-through',
                        ];

                        const decorations =
                            value
                                .replace(
                                    /\s*!important\s*$/i,
                                    ''
                                )
                                .toLowerCase()
                                .split(/\s+/)
                                .filter(
                                    token => allowed.includes(token)
                                );


                        if (
                            decorations.length > 0
                        ) {

                            normalized.push(
                                `text-decoration:${[...new Set(decorations)].join(' ')}`
                            );

                        }

                    }

                }
            );


            return normalized.length > 0
                ? [...new Set(normalized)].join(';')
                : null;
        }


        function sanitizeRichTextEditorHtml(
            html
        )
        {
            const template =
                document.createElement(
                    'template'
                );


            template.innerHTML =
                String(
                    html
                    ?? ''
                );


            const allowedTags =
                new Set([
                    'B',
                    'STRONG',
                    'I',
                    'EM',
                    'U',
                    'BR',
                    'P',
                    'DIV',
                    'UL',
                    'OL',
                    'LI',
                    'H1',
                    'H2',
                    'H3',
                    'H4',
                    'H5',
                    'H6',
                    'FONT',
                    'A',
                    'SPAN',
                    'IMG',
                    'TABLE',
                    'THEAD',
                    'TBODY',
                    'TFOOT',
                    'TR',
                    'TH',
                    'TD',
                ]);


            Array
                .from(
                    template.content
                        .querySelectorAll('*')
                )
                .forEach(
                    function (element) {

                        if (
                            [
                                'SCRIPT',
                                'STYLE',
                                'IFRAME',
                                'OBJECT',
                            ]
                            .includes(
                                element.tagName
                            )
                        ) {

                            element.remove();

                            return;

                        }


                        if (
                            !allowedTags.has(
                                element.tagName
                            )
                        ) {

                            element.replaceWith(
                                ...element.childNodes
                            );

                            return;

                        }


                        const fontColor =
                            element.tagName === 'FONT'
                                ? normalizeRichTextColor(
                                    element.getAttribute('color')
                                )
                                : null;


                        const inlineStyle =
                            normalizeRichTextInlineStyle(
                                element.getAttribute('style')
                            );


                        const fontSize =
                            element.tagName === 'FONT'
                                ? element.getAttribute('size')
                                : null;


                        const fontFace =
                            element.tagName === 'FONT'
                                ? element.getAttribute('face')
                                : null;


                        const linkHref =
                            element.tagName === 'A'
                                ? normalizeRichTextLinkUrl(
                                    element.getAttribute('href')
                                )
                                : null;


                        const imageSource = element.tagName === 'IMG'
                            ? normalizeRichTextImageUrl(element.getAttribute('src'))
                            : null;
                        const imageAlt = element.tagName === 'IMG'
                            ? (element.getAttribute('alt') || '').slice(0, 500)
                            : '';
                        const isRichTextImageRow = element.tagName === 'TABLE'
                            && element.classList.contains('rich-text-image-row');

                        if (element.tagName === 'IMG' && imageSource === null) {
                            element.remove();
                            return;
                        }

                        const isFileLink =
                            element.tagName === 'A'
                            && element.classList.contains(
                                'rich-text-file-link'
                            );


                        if (
                            element.tagName === 'A'
                            &&
                            linkHref === null
                        ) {

                            element.replaceWith(
                                ...element.childNodes
                            );

                            return;

                        }


                        Array
                            .from(
                                element.attributes
                            )
                            .forEach(
                                attribute =>
                                    element.removeAttribute(
                                        attribute.name
                                    )
                            );


                        if (imageSource !== null) {
                            element.setAttribute('src', imageSource);
                            if (imageAlt) element.setAttribute('alt', imageAlt);
                        }

                        if (isRichTextImageRow) element.classList.add('rich-text-image-row');

                        if (
                            fontColor !== null
                        ) {

                            element.setAttribute(
                                'color',
                                fontColor.toLowerCase()
                            );

                        }


                        if (
                            inlineStyle !== null
                        ) {

                            element.setAttribute(
                                'style',
                                inlineStyle
                            );

                        }


                        if (
                            fontSize
                            &&
                            /^[1-7]$/.test(
                                fontSize
                            )
                        ) {

                            element.setAttribute(
                                'size',
                                fontSize
                            );

                        }


                        if (
                            [
                                'Arial',
                                'Noto Sans JP',
                                'serif',
                                'sans-serif',
                            ]
                            .includes(
                                fontFace
                            )
                        ) {

                            element.setAttribute(
                                'face',
                                fontFace
                            );

                        }


                        if (
                            linkHref !== null
                        ) {

                            element.setAttribute(
                                'href',
                                linkHref
                            );

                        }


                        if (
                            isFileLink
                        ) {

                            element.classList.add(
                                'rich-text-file-link'
                            );

                            element.setAttribute(
                                'download',
                                ''
                            );

                        }

                    }
                );


            return template.innerHTML;
        }


        function normalizeRichTextParagraphAlignment(editor)
        {
            const paragraphSelector = 'div, p, ul, ol, li, h1, h2, h3, h4, h5, h6, blockquote, pre, table, td, th';

            const visit = (parent, inlineAlignment = '') => {
                for (const element of parent.children) {
                    const alignment = element.style?.textAlign;
                    if (element.matches(paragraphSelector)) {
                        if (!alignment && inlineAlignment) element.style.textAlign = inlineAlignment;
                        visit(element);
                        continue;
                    }

                    // Justification reads paragraph alignment once inline alignment is removed.
                    if (alignment) element.style.removeProperty('text-align');
                    visit(element, alignment || inlineAlignment);
                }
            };

            visit(editor);
        }

        function bindRichTextEditors(root = document)
        {
            root
                .querySelectorAll(
                    '[data-rich-text-editor]'
                )
                .forEach(
                    function (wrapper) {
                        if (wrapper.dataset.richTextBound) return;

                        const editor =
                            wrapper.querySelector(
                                '.rich-text-surface'
                            );


                        const valueField =
                            wrapper.querySelector(
                                '.rich-text-value'
                            );


                        if (
                            !editor
                            ||
                            !valueField
                        ) {

                            return;

                        }

                        wrapper.dataset.richTextBound = '1';
                        const cellFormat = wrapper.querySelector('.flex-cell-field[data-field="content_format"]');

                        const initialValue =
                            valueField.value;

                        const appearance = wrapper.querySelector('[data-field="text_appearance"]');
                        const bubbleColorControl = wrapper.querySelector('[data-bubble-color-control]');
                        appearance?.addEventListener('change', () => {
                            bubbleColorControl.hidden = appearance.value !== 'thought_bubble';
                        });

                        editor.innerHTML =
                            wrapper.dataset
                                .contentFormat
                            === 'html'
                                ? sanitizeRichTextEditorHtml(
                                    initialValue
                                )
                                : escapeHtml(
                                    initialValue
                                )
                                .replace(
                                    /\r?\n/g,
                                    '<br>'
                                );


                        const displaySize =
                            wrapper.querySelector(
                                '.rich-text-display-size'
                            );


                        const applyDisplaySize =
                            function () {

                                editor.classList.toggle(
                                    'rich-text-surface-small',
                                    displaySize
                                        ?.value
                                    ===
                                    'small'
                                );

                            };


                        applyDisplaySize();


                        displaySize?.addEventListener(
                            'change',
                            applyDisplaySize
                        );


                        const sync =
                            function () {

                                valueField.value =
                                    sanitizeRichTextEditorHtml(
                                        editor.innerHTML
                                    );

                                if (cellFormat) {
                                    cellFormat.value = 'html';
                                    valueField.dispatchEvent(new Event('input', {bubbles: true}));
                                }
                            };


                        let savedRange =
                            null;


                        const saveSelection =
                            function () {

                                const selection =
                                    window.getSelection();


                                if (
                                    selection
                                    &&
                                    selection.rangeCount > 0
                                    &&
                                    editor.contains(selection.anchorNode)
                                    &&
                                    editor.contains(selection.focusNode)
                                ) {

                                    savedRange =
                                        selection
                                            .getRangeAt(0)
                                            .cloneRange();

                                }

                            };


                        const restoreSelection =
                            function () {

                                if (
                                    !savedRange
                                    ||
                                    !editor.contains(savedRange.commonAncestorContainer)
                                ) {

                                    return;

                                }


                                const selection =
                                    window.getSelection();


                                selection.removeAllRanges();
                                selection.addRange(
                                    savedRange
                                );

                            };


                        const runCommand =
                            function (
                                command,
                                commandValue = null
                            ) {

                                const alignment = ['justifyLeft', 'justifyCenter', 'justifyRight'].includes(command);
                                const range = savedRange && editor.contains(savedRange.commonAncestorContainer)
                                    ? savedRange : null;
                                editor.focus({preventScroll: true});
                                if (alignment) normalizeRichTextParagraphAlignment(editor);
                                restoreSelection();

                                // With only a caret, the alignment buttons apply to the whole Text block.
                                const alignAll = alignment && (!range || range.collapsed);
                                if (alignAll) {
                                    const selection = window.getSelection();
                                    const fullRange = document.createRange();
                                    fullRange.selectNodeContents(editor);
                                    selection.removeAllRanges();
                                    selection.addRange(fullRange);
                                }

                                document.execCommand(command, false, commandValue);

                                if (alignAll) {
                                    if (range) {
                                        restoreSelection();
                                    } else {
                                        window.getSelection().collapse(editor, editor.childNodes.length);
                                    }
                                }


                                saveSelection();
                                sync();

                            };


                        editor.addEventListener(
                            'input',
                            sync
                        );


                        editor.addEventListener(
                            'mouseup',
                            saveSelection
                        );


                        editor.addEventListener(
                            'keyup',
                            saveSelection
                        );


                        wrapper
                            .querySelectorAll(
                                '.rich-text-command'
                            )
                            .forEach(
                                function (button) {

                                    button.addEventListener(
                                        'mousedown',
                                        function (event) {
                                            saveSelection();
                                            event.preventDefault();
                                        }
                                    );


                                    button.addEventListener(
                                        'click',
                                        function () {

                                            runCommand(
                                                this.dataset
                                                    .command
                                            );

                                        }
                                    );

                                }
                            );


                        wrapper
                            .querySelectorAll(
                                '.rich-text-link-command'
                            )
                            .forEach(
                                function (button) {

                                    button.addEventListener(
                                        'mousedown',
                                        function (event) {
                                            event.preventDefault();
                                            saveSelection();
                                        }
                                    );


                                    button.addEventListener(
                                        'click',
                                        function () {

                                            if (
                                                !savedRange
                                                ||
                                                savedRange.collapsed
                                            ) {

                                                alert(
                                                    'Select the text you want to link first.'
                                                );

                                                return;

                                            }


                                            const value =
                                                window.prompt(
                                                    'Enter link URL',
                                                    'https://'
                                                );


                                            if (
                                                value === null
                                            ) {

                                                return;

                                            }


                                            const url =
                                                normalizeRichTextLinkUrl(
                                                    value
                                                );


                                            if (
                                                !url
                                            ) {

                                                alert(
                                                    'Please enter a valid http, https, mailto, or site-relative URL.'
                                                );

                                                return;

                                            }


                                            runCommand(
                                                'createLink',
                                                url
                                            );

                                        }
                                    );

                                }
                            );


                        wrapper
                            .querySelectorAll(
                                '.rich-text-unlink-command'
                            )
                            .forEach(
                                function (button) {

                                    button.addEventListener(
                                        'mousedown',
                                        function (event) {
                                            event.preventDefault();
                                            saveSelection();
                                        }
                                    );


                                    button.addEventListener(
                                        'click',
                                        function () {
                                            runCommand('unlink');
                                        }
                                    );

                                }
                            );


                        const fileButton =
                            wrapper.querySelector(
                                '.rich-text-file-upload'
                            );


                        const fileInput =
                            wrapper.querySelector(
                                '.rich-text-file-input'
                            );


                        const fileStatus =
                            wrapper.querySelector(
                                '.rich-text-file-status'
                            );


                        const insertRichTextFileLink =
                            function (
                                url,
                                label
                            ) {

                                const safeUrl =
                                    normalizeRichTextLinkUrl(
                                        url
                                    );


                                if (
                                    !safeUrl
                                ) {

                                    throw new Error(
                                        'The uploaded file URL is invalid.'
                                    );

                                }


                                editor.focus();


                                const selection =
                                    window.getSelection();


                                const range =
                                    savedRange
                                        ? savedRange.cloneRange()
                                        : document.createRange();


                                if (
                                    !savedRange
                                ) {

                                    range.selectNodeContents(
                                        editor
                                    );

                                    range.collapse(
                                        false
                                    );

                                }


                                const link =
                                    document.createElement(
                                        'a'
                                    );


                                link.href =
                                    safeUrl;

                                link.className =
                                    'rich-text-file-link';

                                link.setAttribute(
                                    'download',
                                    ''
                                );

                                const selectedText =
                                    range.toString();


                                if (
                                    selectedText.trim() !== ''
                                ) {

                                    link.appendChild(
                                        range.extractContents()
                                    );

                                } else {

                                    range.deleteContents();

                                    link.textContent =
                                        String(
                                            label
                                            || 'Download file'
                                        );

                                }


                                range.insertNode(link);
                                range.setStartAfter(link);
                                range.collapse(true);


                                selection.removeAllRanges();
                                selection.addRange(range);
                                savedRange = range.cloneRange();


                                sync();
                            };


                        const uploadRichTextFile =
                            async function (file) {

                                if (
                                    !file
                                ) {

                                    return;

                                }


                                if (
                                    fileStatus
                                ) {

                                    fileStatus.textContent =
                                        'Uploading...';

                                }


                                try {

                                    const formData =
                                        new FormData();


                                    formData.append(
                                        'file',
                                        file
                                    );


                                    const response =
                                        await fetch(
                                            `${contentApiBase}/${productId}/files`,
                                            {
                                                method: 'POST',
                                                credentials: 'same-origin',
                                                headers: {
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': csrf,
                                                },
                                                body: formData,
                                            }
                                        );


                                    const result =
                                        await response.json();


                                    if (
                                        !response.ok
                                    ) {

                                        throw result;

                                    }


                                    insertRichTextFileLink(
                                        result.data.url,
                                        result.data.original_name
                                        || file.name
                                    );


                                    if (
                                        fileStatus
                                    ) {

                                        fileStatus.textContent =
                                            'Uploaded';

                                    }

                                } catch (error) {

                                    console.error(
                                        error
                                    );


                                    if (
                                        fileStatus
                                    ) {

                                        fileStatus.textContent =
                                            'Upload failed';

                                    }


                                    alert(
                                        formatError(
                                            error
                                        )
                                    );

                                }
                            };


                        fileButton?.addEventListener(
                            'mousedown',
                            function (event) {
                                event.preventDefault();
                                saveSelection();
                            }
                        );


                        fileButton?.addEventListener(
                            'click',
                            function () {
                                fileInput?.click();
                            }
                        );


                        fileInput?.addEventListener(
                            'change',
                            async function () {
                                await uploadRichTextFile(
                                    this.files?.[0]
                                );

                                this.value =
                                    '';
                            }
                        );


                        const imageButton = wrapper.querySelector('.rich-text-image-upload');
                        const imageInput = wrapper.querySelector('.rich-text-image-input');
                        const imageUrlButton = wrapper.querySelector('.rich-text-image-url');
                        const imageRowButton = wrapper.querySelector('.rich-text-image-row-insert');
                        const imageStatus = wrapper.querySelector('.rich-text-image-status');

                        const insertImage = function (url, alt = '', insertionRange = savedRange) {
                            const source = normalizeRichTextImageUrl(url);
                            if (!source) throw new Error('Please use a valid HTTP(S) image URL or a local image path.');
                            editor.focus();
                            const range = insertionRange && editor.contains(insertionRange.commonAncestorContainer)
                                ? insertionRange.cloneRange()
                                : document.createRange();
                            if (!insertionRange || !editor.contains(insertionRange.commonAncestorContainer)) {
                                range.selectNodeContents(editor);
                                range.collapse(false);
                            }
                            const image = document.createElement('img');
                            image.setAttribute('src', source);
                            image.setAttribute('alt', String(alt).slice(0, 500));
                            range.deleteContents();
                            range.insertNode(image);
                            range.setStartAfter(image);
                            range.collapse(true);
                            const lineBreak = document.createElement('br');
                            range.insertNode(lineBreak);
                            range.setStartAfter(lineBreak);
                            range.collapse(true);
                            const selection = window.getSelection();
                            selection.removeAllRanges();
                            selection.addRange(range);
                            savedRange = range.cloneRange();
                            sync();
                            editor.dispatchEvent(new Event('input', {bubbles: true}));
                        };

                        [imageButton, imageUrlButton].forEach(function (button) {
                            button?.addEventListener('mousedown', function (event) {
                                event.preventDefault();
                                saveSelection();
                            });
                        });
                        imageRowButton?.addEventListener('mousedown', function (event) {
                            event.preventDefault();
                            saveSelection();
                        });
                        imageRowButton?.addEventListener('click', function () {
                            const headingInput = prompt('Enter one heading per column, separated with |. Use 1 to 4 headings.', '丸 | 四角');
                            if (headingInput === null) return;

                            const headings = headingInput.split('|').map(value => value.trim()).filter(Boolean);
                            if (!headings.length || headings.length > 4) {
                                imageStatus.textContent = 'Enter between 1 and 4 headings separated with |.';
                                return;
                            }

                            const headingCells = headings.map(heading => `<th>${escapeHtml(heading)}</th>`).join('');
                            const imageCells = headings.map(() => '<td><p><br></p></td>').join('');
                            const rowHtml = `<table class="rich-text-image-row"><thead><tr>${headingCells}</tr></thead><tbody><tr>${imageCells}</tr></tbody></table><p><br></p>`;

                            editor.focus({preventScroll: true});
                            if (savedRange && editor.contains(savedRange.commonAncestorContainer)) {
                                restoreSelection();
                            } else {
                                const range = document.createRange();
                                range.selectNodeContents(editor);
                                range.collapse(false);
                                const selection = window.getSelection();
                                selection.removeAllRanges();
                                selection.addRange(range);
                            }

                            document.execCommand('insertHTML', false, rowHtml);
                            savedRange = null;
                            saveSelection();
                            sync();
                            editor.dispatchEvent(new Event('input', {bubbles: true}));
                            imageStatus.textContent = 'Image row added. Click an empty cell, then choose Image to upload a picture.';
                        });
                        imageButton?.addEventListener('click', () => imageInput?.click());
                        imageUrlButton?.addEventListener('click', function () {
                            const url = prompt('Image URL (https://… or /storage/…)');
                            if (!url) return;
                            try {
                                insertImage(url);
                                imageStatus.textContent = 'Image inserted';
                            } catch (error) {
                                imageStatus.textContent = error.message;
                            }
                        });
                        let uploadingImages = false;
                        const uploadRichTextImages = async function (files, insertionRange = savedRange?.cloneRange() || null) {
                            if (!files.length || uploadingImages) return;
                            uploadingImages = true;
                            imageButton.disabled = true;
                            imageUrlButton.disabled = true;
                            let inserted = 0;
                            try {
                                files.forEach(validateImageFile);
                                for (const file of files) {
                                    imageStatus.textContent = `Uploading ${inserted + 1}/${files.length}…`;
                                    const url = await uploadSingleImageFile(file);
                                    insertImage(url, file.name, insertionRange);
                                    insertionRange = savedRange.cloneRange();
                                    inserted++;
                                }
                                imageStatus.textContent = inserted === 1 ? 'Image inserted' : `${inserted} images inserted`;
                            } catch (error) {
                                const message = error?.message || 'Image upload failed';
                                imageStatus.textContent = inserted ? `${inserted} image(s) inserted. ${message}` : message;
                            } finally {
                                uploadingImages = false;
                                imageButton.disabled = false;
                                imageUrlButton.disabled = false;
                            }
                        };
                        imageInput?.addEventListener('change', async function () {
                            await uploadRichTextImages(Array.from(this.files || []));
                            this.value = '';
                        });

                        editor.addEventListener('dragover', function (event) {
                            if (!Array.from(event.dataTransfer?.types || []).includes('Files')) return;
                            event.preventDefault();
                            event.dataTransfer.dropEffect = uploadingImages ? 'none' : 'copy';
                            if (!uploadingImages) editor.classList.add('is-image-drop-target');
                        });
                        editor.addEventListener('dragleave', function (event) {
                            if (!editor.contains(event.relatedTarget)) editor.classList.remove('is-image-drop-target');
                        });
                        editor.addEventListener('drop', async function (event) {
                            const files = Array.from(event.dataTransfer?.files || []);
                            if (!files.length) return;
                            event.preventDefault();
                            event.stopPropagation();
                            editor.classList.remove('is-image-drop-target');
                            if (uploadingImages) return;

                            let range = null;
                            if (document.caretRangeFromPoint) {
                                range = document.caretRangeFromPoint(event.clientX, event.clientY);
                            } else if (document.caretPositionFromPoint) {
                                const position = document.caretPositionFromPoint(event.clientX, event.clientY);
                                if (position) {
                                    range = document.createRange();
                                    range.setStart(position.offsetNode, position.offset);
                                    range.collapse(true);
                                }
                            }
                            if (!range || !editor.contains(range.commonAncestorContainer)) {
                                range = document.createRange();
                                range.selectNodeContents(editor);
                                range.collapse(false);
                            }
                            range.collapse(true);
                            await uploadRichTextImages(files, range);
                        });

                        const font =
                            wrapper.querySelector(
                                '.rich-text-font'
                            );


                        font?.addEventListener(
                            'mousedown',
                            saveSelection
                        );


                        font?.addEventListener(
                            'change',
                            function () {

                                if (
                                    this.value
                                ) {

                                    runCommand(
                                        'fontName',
                                        this.value
                                    );

                                }


                                this.value =
                                    '';

                            }
                        );


                        const size =
                            wrapper.querySelector(
                                '.rich-text-size'
                            );


                        size?.addEventListener(
                            'mousedown',
                            saveSelection
                        );


                        size?.addEventListener(
                            'change',
                            function () {

                                if (
                                    this.value
                                ) {

                                    runCommand(
                                        'fontSize',
                                        this.value
                                    );

                                }


                                this.value =
                                    '';

                            }
                        );


                        const color =
                            wrapper.querySelector(
                                '.rich-text-color'
                            );


                        color?.addEventListener(
                            'mousedown',
                            saveSelection
                        );


                        color?.addEventListener(
                            'input',
                            function () {

                                runCommand(
                                    'foreColor',
                                    this.value
                                );

                            }
                        );


                        if (!cellFormat) sync();

                    }
                );
        }


        function relatedBlogsEditor(
            block,
            content
        )
        {
            const articles =
                normalizeRelatedBlogArticles(
                    content
                );


            return `

                <div
                    class="related-blogs-editor"
                    data-related-blogs-block="${escapeHtml(block.id)}"
                    data-related-blogs-title="${escapeHtml(content.title ?? '')}"
                >

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Articles</strong>

                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary add-related-blog"
                        >
                            + Add Article
                        </button>
                    </div>


                    <div class="related-blogs-list">
                        ${articles
                            .map(
                                relatedBlogArticleEditor
                            )
                            .join('')}
                    </div>

                </div>

            `;
        }


        function normalizeRelatedBlogArticles(
            content
        )
        {
            if (
                Array.isArray(
                    content.articles
                )
            ) {

                return content.articles.map(
                    function (article) {

                        return {
                            title: article?.title ?? '',
                            url: article?.url ?? '',
                            image_url: article?.image_url ?? '',
                            underline: article?.underline === true || article?.underline === 1 || article?.underline === '1',
                        };

                    }
                );

            }


            if (
                content.article_1_title
                || content.article_1_url
                || content.article_1_image_url
                || content.article_2_title
                || content.article_2_url
                || content.article_2_image_url
            ) {

                return [
                    {
                        title:
                            content.article_1_title
                            ?? '',
                        url:
                            content.article_1_url
                            ?? '',
                        image_url:
                            content.article_1_image_url
                            ?? '',
                    },
                    {
                        title:
                            content.article_2_title
                            ?? '',
                        url:
                            content.article_2_url
                            ?? '',
                        image_url:
                            content.article_2_image_url
                            ?? '',
                    },
                ];

            }


            return [
                {
                    title:
                        'ラバーストラップを安く作るコツと価格を抑えるポイント',
                    url:
                        '/blog-content/howtomake-cheaper',
                    image_url:
                        '/products/images/rubberstrap/v2/rubber_strap_product01.webp',
                },
                {
                    title:
                        'データトレースサービスとは？画像1枚からグッズを作る方法',
                    url:
                        '/blog-content/about-trace',
                    image_url:
                        '/products/images/rubberstrap/v2/rubber_strap_product02.webp',
                },
            ];
        }


        function relatedBlogArticleEditor(
            article
        )
        {
            return `

                <div class="card mb-2 related-blog-article">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="small">Article</strong>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger remove-related-blog"
                            >
                                Remove
                            </button>
                        </div>


                        ${imageUploaderInput(
                            '',
                            'image_url',
                            'Article Image',
                            article.image_url ?? ''
                        )}


                        <div class="form-group mb-2">
                            <label class="small mb-1">Article Title</label>
                            <input
                                type="text"
                                class="form-control form-control-sm related-blog-article-title"
                                value="${escapeHtml(article.title ?? '')}"
                            >
                            <label class="small mt-2 mb-0 d-block">
                                <input type="checkbox" class="related-blog-underline" ${article.underline ? 'checked' : ''}> Underline article title
                            </label>
                        </div>


                        <div class="form-group mb-0">
                            <label class="small mb-1">Article URL</label>
                            <input
                                type="text"
                                class="form-control form-control-sm related-blog-url"
                                value="${escapeHtml(article.url ?? '')}"
                                placeholder="/blog-content/..."
                            >
                        </div>
                    </div>
                </div>

            `;
        }


        function bindRelatedBlogEditors()
        {
            window.RelatedBlogsPresets.bind({
                csrf,
                renderArticle: relatedBlogArticleEditor,
                bindUploads: bindSingleImageUploaders,
            });
            document
                .querySelectorAll(
                    '.related-blogs-editor'
                )
                .forEach(
                    function (editor) {

                        const list =
                            editor.querySelector(
                                '.related-blogs-list'
                            );


                        editor
                            .querySelector(
                                '.add-related-blog'
                            )
                            ?.addEventListener(
                                'click',
                                function () {

                                    list.insertAdjacentHTML(
                                        'beforeend',
                                        relatedBlogArticleEditor({})
                                    );

                                    bindSingleImageUploaders();

                                }
                            );


                        list?.addEventListener(
                            'click',
                            function (event) {

                                const removeButton =
                                    event.target.closest(
                                        '.remove-related-blog'
                                    );


                                if (removeButton) {

                                    removeButton.closest(
                                        '.related-blog-article'
                                    )?.remove();

                                }

                            }
                        );

                    }
                );
        }


        function systemMessage(
            message
        )
        {
            return `

                <div class="system-component">

                    🔒

                    ${escapeHtml(
                        message
                    )}

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Collect Content
        |--------------------------------------------------------------------------
        */

        function collectContent()
        {
            const result =
                {};

            document.querySelectorAll('[data-yt-tags-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.YoutubeTagsEditor.collect(editor);
            });
            document.querySelectorAll('[data-image-swatches-editor]').forEach(editor => {
                result[editor.dataset.blockId] = collectImageSwatches(editor);
            });
            document.querySelectorAll('[data-he-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.HeadingEditor.collect(editor);
            });
            document.querySelectorAll('[data-bge-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.ButtonGroupEditor.collect(editor);
            });
            document.querySelectorAll('[data-pdp-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.ProductDetailsPriceEditor.collect(editor);
            });
            document.querySelectorAll('[data-pm-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.PriceMatrixEditor.collect(editor);
            });
            document.querySelectorAll('[data-ue-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.UsageExamplesEditor.collect(editor);
            });
            document.querySelectorAll('[data-product-features-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.ProductFeaturesEditor.collect(editor);
            });
            document.querySelectorAll('[data-pc-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.ProductCatalogEditor.collect(editor);
            });
            document.querySelectorAll('[data-cf-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.CustomFaqEditor.collect(editor);
            });
            document.querySelectorAll('[data-faq-accordion-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.FaqAccordionEditor.collect(editor);
            });
            document.querySelectorAll('[data-xp-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.XPostsEditor.collect(editor);
            });
            document.querySelectorAll('[data-pa-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.ProductAnatomyEditor.collect(editor);
            });
            document.querySelectorAll('[data-gs-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.GalleryShowcaseEditor.collect(editor);
            });
            document.querySelectorAll('[data-ag-editor]').forEach(function (editor) {
                result[editor.dataset.blockId] = window.AttachmentGalleryEditor.collect(editor);
            });


            /*
             * Normal Fields
             */
            document
                .querySelectorAll(
                    '.product-field'
                )
                .forEach(
                    function (field) {

                        const blockId =
                            field.dataset
                                .blockId;


                        const key =
                            field.dataset
                                .field;


                        if (
                            !blockId
                            ||
                            !key
                        ) {

                            return;

                        }


                        result[
                            blockId
                        ] ??=
                            {};


                        result[
                            blockId
                        ][
                            key
                        ] =
                            field.type === 'checkbox'

                            ? field.checked

                            : field.value;

                    }
                );


            /*
             * Gallery
             */
            document
                .querySelectorAll(
                    '.gallery-list'
                )
                .forEach(
                    function (list) {

                        const blockId =
                            list.dataset
                                .blockId;


                        result[
                            blockId
                        ] ??=
                            {};


                        const galleryItems =
                            Array
                                .from(
                                    list.querySelectorAll(
                                        '.gallery-image-row'
                                    )
                                )
                                .map(
                                    row => ({
                                        url:
                                            row
                                                .querySelector(
                                                    '.gallery-image'
                                                )
                                                ?.value
                                                ?.trim()
                                            ?? '',
                                        alt:
                                            row
                                                .querySelector(
                                                    '.gallery-image-alt'
                                                )
                                                ?.value
                                                ?.trim()
                                            ?? '',
                                    })
                                )
                                .filter(
                                    item => item.url
                                );


                        result[
                            blockId
                        ].images =
                            galleryItems.map(
                                item => item.url
                            );


                        result[
                            blockId
                        ].image_alts =
                            galleryItems.map(
                                item => item.alt
                            );

                    }
                );


            /*
             * Multi Photo
             */
            document
                .querySelectorAll(
                    '.multi-photo-editor'
                )
                .forEach(
                    function (editor) {

                        const blockId =
                            editor.dataset
                                .multiPhotoEditor;


                        result[
                            blockId
                        ] ??=
                            {};


                        const photos =
                            Array
                                .from(
                                    editor.querySelectorAll(
                                        '.multi-photo-row'
                                    )
                                )
                                .map(
                                    row => ({
                                        image_url:
                                            row
                                                .querySelector(
                                                    '[data-multi-photo-field="image_url"]'
                                                )
                                                ?.value
                                                ?.trim()
                                            ?? '',
                                        zoom_url:
                                            row
                                                .querySelector(
                                                    '[data-multi-photo-field="zoom_url"]'
                                                )
                                                ?.value
                                                ?.trim()
                                            ?? '',
                                        alt:
                                            row
                                                .querySelector(
                                                    '[data-multi-photo-field="alt"]'
                                                )
                                                ?.value
                                                ?.trim()
                                            ?? '',
                                    })
                                )
                                .filter(
                                    photo => photo.image_url || photo.zoom_url
                                );


                        result[
                            blockId
                        ].photos =
                            photos;

                        result[blockId].appearance =
                            editor.querySelector('.multi-photo-appearance')?.value ?? 'grid';

                        result[
                            blockId
                        ].caption =
                            editor
                                .querySelector(
                                    '.multi-photo-caption'
                                )
                                ?.value
                                ?.trim()
                            ?? '';

                    }
                );


            /*
             * Shipping Schedule
             */
            document
                .querySelectorAll(
                    '.shipping-schedule-editor'
                )
                .forEach(
                    function (editor) {

                        const blockId =
                            editor.dataset
                                .shippingScheduleBlock;


                        result[
                            blockId
                        ] =
                            collectShippingScheduleData(
                                blockId
                            );

                    }
                );


            /*
             * Flexible Custom Table V2
             */
            document
                .querySelectorAll(
                    '.flex-table-editor'
                )
                .forEach(
                    function (editor) {

                        const blockId =
                            editor.dataset
                                .flexTableBlock;


                        result[
                            blockId
                        ] =
                            collectFlexibleTableData(
                                blockId
                            );

                    }
                );


            /*
             * OptionCardGrid
             */
            document
                .querySelectorAll(
                    '.option-card-grid-container'
                )
                .forEach(
                    function (container) {

                        const blockId =
                            container.dataset
                                .optionGridBlock;

                        if (blockId) {
                            result[
                                blockId
                            ] =
                                collectOptionCardGridData(
                                    blockId
                                );
                        }

                    }
                );


            /*
             * Related Blogs
             */
            document
                .querySelectorAll(
                    '.related-blogs-editor'
                )
                .forEach(
                    function (editor) {

                        const blockId =
                            editor.dataset
                                .relatedBlogsBlock;


                        if (!blockId) {

                            return;

                        }


                        result[blockId] = {
                            title: (editor.dataset.relatedBlogsTitle ?? '').trim(),

                            articles:
                                Array
                                    .from(
                                        editor.querySelectorAll(
                                            '.related-blog-article'
                                        )
                                    )
                                    .map(
                                        function (article) {

                                            return {
                                                underline: article.querySelector('.related-blog-underline')?.checked ?? false,
                                                title:
                                                    String(
                                                        article
                                                            .querySelector(
                                                                '.related-blog-article-title'
                                                            )
                                                            ?.value
                                                        ?? ''
                                                    )
                                                    .trim(),

                                                url:
                                                    String(
                                                        article
                                                            .querySelector(
                                                                '.related-blog-url'
                                                            )
                                                            ?.value
                                                        ?? ''
                                                    )
                                                    .trim(),

                                                image_url:
                                                    String(
                                                        article
                                                            .querySelector(
                                                                '.single-image-input-value'
                                                            )
                                                            ?.value
                                                        ?? ''
                                                    )
                                                    .trim(),
                                            };

                                        }
                                    )
                                    .filter(
                                        article =>
                                            article.title
                                            || article.url
                                            || article.image_url
                                    ),
                        };

                    }
                );


            return result;
        }


        /*
        |--------------------------------------------------------------------------
        | Save Draft
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'save-draft'
            )
            .onclick =
                function () {

                    saveDraft(
                        true
                    );

                };


        async function saveDraft(
            showMessage = true
        )
        {
            const tableError =
                validateFlexibleTables();


            if (
                tableError
            ) {

                alert(
                    tableError
                );


                setStatus(
                    'Validation error'
                );


                return false;

            }


            const button =
                document.getElementById(
                    'save-draft'
                );


            try {

                button.disabled =
                    true;


                setStatus(
                    'Saving...'
                );


                const content =
                    collectContent();


                const response =
                    await fetch(
                        `${contentApiBase}/${productId}${contentPageSuffix}`,
                        {
                            method:
                                'PUT',

                            credentials:
                                'same-origin',

                            headers: {

                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    csrf,

                            },

                            body:
                                JSON.stringify({

                                    blocks:
                                        content,

                                }),
                        }
                    );


                const result =
                    await response.json();


                if (
                    !response.ok
                ) {

                    throw result;

                }


                contents =
                    result
                        .data
                        ?.draft_content_json
                        ?.blocks
                    ??
                    content;


                document.dispatchEvent(new Event('product-content-version-changed'));
                setStatus(
                    'Draft saved'
                );


                if (
                    showMessage
                ) {

                    alert(
                        'Product content saved.'
                    );

                }


                return true;

            } catch (error) {

                console.error(
                    error
                );


                setStatus(
                    'Save failed'
                );


                alert(
                    formatError(
                        error
                    )
                );


                return false;

            } finally {

                button.disabled =
                    false;

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Publish
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'publish-product'
            )
            .onclick =
                async function () {

                    const tableError = validateFlexibleTables();
                    if (tableError) {
                        alert(tableError);
                        setStatus('Validation error');
                        return;
                    }

                    const saved = isProductDataContent ? await saveDraft(false) : true;


                    if (
                        !saved
                    ) {

                        return;

                    }


                    if (
                        !confirm(
                            'Publish this Product Page?'
                        )
                    ) {

                        return;

                    }


                    try {

                        this.disabled =
                            true;


                        setStatus(
                            'Publishing...'
                        );


                        const response =
                            await fetch(
                                `${contentApiBase}/${productId}${contentPublishSuffix}`,
                                {
                                    method:
                                        'POST',

                                    credentials:
                                        'same-origin',

                                    headers: {

                                        'Accept':
                                            'application/json',

                                        'Content-Type': 'application/json',

                                        'X-CSRF-TOKEN':
                                            csrf,

                                    },
                                    body: isProductDataContent ? undefined : JSON.stringify({ blocks: collectContent() }),
                                }
                            );


                        const result =
                            await response.json();


                        if (
                            !response.ok
                        ) {

                            throw result;

                        }


                        if (!isProductDataContent && result.data?.draft_content_json?.blocks) {
                            contents = result.data.draft_content_json.blocks;
                        }
                        document.dispatchEvent(new Event('product-content-version-changed'));
                        setStatus(
                            'Published'
                        );


                        alert(
                            'Product Page published successfully.'
                        );

                    } catch (error) {

                        console.error(
                            error
                        );


                        setStatus(
                            'Publish failed'
                        );


                        alert(
                            formatError(
                                error
                            )
                        );

                    } finally {

                        this.disabled =
                            false;

                    }

                };


        /*
        |--------------------------------------------------------------------------
        | Helpers
        |--------------------------------------------------------------------------
        */

        function getEffectiveBlockId(
            block
        )
        {
            const customId =
                String(
                    block.settings
                        ?.custom_id
                    ?? ''
                )
                .trim();

            const effectiveId =
                customId !== ''
                    ? customId
                    : block.id;

            return String(effectiveId)
                .replace(
                    /[^A-Za-z0-9\-_:.]/g,
                    '-'
                );
        }


        function getAllBlockIds()
        {
            const ids = [];


            function collectBlocks(
                blocks
            )
            {
                (
                    blocks
                    ?? []
                )
                .forEach(
                    function (block) {

                        const blockContent =
                            contents[block.id]
                            ?? {};

                        let label = '';

                        if (blockContent.title) {
                            label = blockContent.title;
                        } else if (blockContent.text) {
                            label = blockContent.text;
                        } else if (blockContent.heading) {
                            label = blockContent.heading;
                        } else if (block.settings?.title) {
                            label = block.settings.title;
                        }

                        if (label && label.length > 25) {
                            label = label.substring(0, 25) + '...';
                        }

                        ids.push({

                            id:
                                getEffectiveBlockId(
                                    block
                                ),

                            rawId:
                                block.id,

                            type:
                                getBlockName(
                                    block.type
                                ),

                            label:
                                label,

                        });


                        if (
                            block.children
                        ) {

                            collectBlocks(
                                block.children
                            );

                        }

                    }
                );
            }


            (
                layout?.rows
                ?? []
            )
            .forEach(
                function (row) {

                    (
                        row.columns
                        ?? []
                    )
                    .forEach(
                        function (column) {

                            collectBlocks(
                                column.blocks
                            );

                        }
                    );

                }
            );


            return ids;
        }


        function linkUrlInput(
            blockId,
            field,
            label,
            value
        )
        {
            const allBlocks =
                getAllBlockIds();

            const currentValue =
                String(value ?? '').trim();


            const options =
                allBlocks
                    .map(
                        function (b) {

                            const optVal =
                                '#' + b.id;

                            const isSelected =
                                currentValue === optVal
                                ||
                                currentValue === b.id;

                            const labelText =
                                b.label
                                ? ` ("${escapeHtml(b.label)}")`
                                : '';

                            return `
                                <option
                                    value="${escapeHtml(optVal)}"
                                    data-raw-id="${escapeHtml(b.rawId)}"
                                    ${isSelected ? 'selected' : ''}
                                >
                                    ${escapeHtml(optVal)} — ${escapeHtml(b.type)}${labelText}
                                </option>
                            `;

                        }
                    )
                    .join('');


            return `

                <div class="form-group link-url-group">

                    <label>
                        ${escapeHtml(
                            label
                        )}
                    </label>

                    <div class="input-group">

                        <input
                            type="text"
                            class="
                                form-control
                                product-field
                            "
                            data-block-id="${blockId}"
                            data-field="${field}"
                            value="${escapeHtml(
                                value ?? ''
                            )}"
                            placeholder="https://... or #block-id"
                        >

                        <div class="input-group-append">

                            <button
                                type="button"
                                class="btn btn-outline-info"
                                data-link-jump-for="${blockId}"
                                data-link-jump-field="${field}"
                                title="Jump to this block in editor or test link"
                            >
                                <i class="fas fa-external-link-alt"></i> Go to Block
                            </button>

                        </div>

                    </div>

                    <div class="link-url-block-picker">
                        <details class="link-block-dropdown">
                            <summary>${escapeHtml(currentValue.startsWith('#') ? currentValue : '— Select Block ID —')}</summary>
                            <div class="link-block-dropdown-menu">
                    <input
                        type="search"
                        class="form-control form-control-sm"
                        data-link-picker-search
                        placeholder="Search Block ID or block name..."
                        aria-label="Search Block ID or block name"
                        autocomplete="off"
                    >

                        <select
                            size="8"
                            aria-label="Block ID options"
                            data-link-picker-for="${blockId}"
                            data-link-picker-field="${field}"
                        >

                            <option value="">
                                — Select Block ID —
                            </option>

                            ${options}

                        </select>
                            </div>
                        </details>

                        <button
                            type="button"
                            class="btn btn-outline-primary btn-sm"
                            data-link-picker-apply="${blockId}"
                            data-link-picker-apply-field="${field}"
                            title="Insert selected block ID into URL field"
                        >
                            Select
                        </button>

                    </div>

                    <small class="form-text">
                        Enter a URL (e.g. <code>https://...</code>) or select a Block ID (e.g. <code>#block-id</code>) to link to a section.
                    </small>

                </div>

            `;
        }


        function scrollToBlock(
            targetIdOrUrl
        )
        {
            if (
                !targetIdOrUrl
            ) {

                alert(
                    'Please enter or select a URL or Block ID.'
                );

                return;

            }

            const str =
                String(targetIdOrUrl).trim();

            if (
                str.startsWith('http://')
                ||
                str.startsWith('https://')
            ) {

                window.open(str, '_blank');

                return;

            }

            const cleanId =
                str.replace(/^#/, '').trim();

            if (
                !cleanId
            ) {

                return;

            }

            // Look for block element in canvas
            let targetEl =
                document.querySelector(
                    `.content-block[data-block-id="${CSS.escape(cleanId)}"]`
                );

            if (
                !targetEl
            ) {

                const allBlocks =
                    getAllBlockIds();

                const found =
                    allBlocks.find(
                        function (b) {

                            return b.id === cleanId
                                || b.rawId === cleanId;

                        }
                    );

                if (
                    found
                ) {

                    targetEl =
                        document.querySelector(
                            `.content-block[data-block-id="${CSS.escape(found.rawId)}"]`
                        );

                }

            }

            if (
                targetEl
            ) {

                targetEl.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center',
                });

                targetEl.classList.remove(
                    'content-block-highlighted'
                );

                void targetEl.offsetWidth;

                targetEl.classList.add(
                    'content-block-highlighted'
                );

                setTimeout(
                    function () {

                        targetEl.classList.remove(
                            'content-block-highlighted'
                        );

                    },
                    2500
                );

            } else {

                alert(
                    `Block "#${cleanId}" was not found on this page.`
                );

            }
        }


        function bindLinkUrlPickers()
        {
            document.querySelectorAll('[data-link-picker-search]').forEach(function (search) {
                if (search.dataset.searchBound === '1') return;

                const select = search.closest('.link-url-group').querySelector('[data-link-picker-for]');
                if (!select) return;

                search.dataset.searchBound = '1';
                const options = Array.from(select.options).map(function (option) {
                    return option.cloneNode(true);
                });
                const dropdown = search.closest('.link-block-dropdown');
                dropdown.addEventListener('toggle', function () {
                    if (dropdown.open) {
                        document.querySelectorAll('.link-block-dropdown[open]').forEach(function (other) {
                            if (other !== dropdown) other.open = false;
                        });
                        search.value = '';
                        search.dispatchEvent(new Event('input'));
                        search.focus();
                    }
                });
                dropdown.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        dropdown.open = false;
                        dropdown.querySelector('summary').focus();
                    }
                });
                select.addEventListener('change', function () {
                    dropdown.querySelector('summary').textContent = select.selectedOptions[0]?.textContent.trim() || '— Select Block ID —';
                    dropdown.open = false;
                });

                search.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') event.preventDefault();
                });

                search.addEventListener('input', function () {
                    const query = search.value.trim().toLocaleLowerCase();
                    const selectedValue = select.value;
                    const matches = options.filter(function (option) {
                        return !option.value || option.textContent.toLocaleLowerCase().includes(query);
                    });

                    select.replaceChildren(...matches.map(function (option) {
                        return option.cloneNode(true);
                    }));
                    select.value = matches.some(function (option) {
                        return option.value === selectedValue;
                    }) ? selectedValue : '';

                    if (matches.length === 1) {
                        select.options[0].textContent = 'No matching blocks';
                    }
                });
            });

            // Apply button click
            document
                .querySelectorAll(
                    '[data-link-picker-apply]'
                )
                .forEach(
                    function (btn) {

                        btn.addEventListener(
                            'click',
                            function () {

                                const blockId =
                                    this.dataset
                                        .linkPickerApply;

                                const field =
                                    this.dataset
                                        .linkPickerApplyField;

                                const select =
                                    document.querySelector(
                                        `[data-link-picker-for="${blockId}"][data-link-picker-field="${field}"]`
                                    );

                                const input =
                                    document.querySelector(
                                        `[data-block-id="${blockId}"][data-field="${field}"]`
                                    );

                                if (
                                    !select
                                    ||
                                    !input
                                    ||
                                    !select.value
                                ) {

                                    return;

                                }

                                input.value =
                                    select.value;

                                input.dispatchEvent(
                                    new Event(
                                        'input',
                                        {
                                            bubbles: true,
                                        }
                                    )
                                );

                            }
                        );

                    }
                );

            // Select change auto-apply
            document
                .querySelectorAll(
                    '[data-link-picker-for]'
                )
                .forEach(
                    function (select) {

                        select.addEventListener(
                            'change',
                            function () {

                                const blockId =
                                    this.dataset
                                        .linkPickerFor;

                                const field =
                                    this.dataset
                                        .linkPickerField;

                                const input =
                                    document.querySelector(
                                        `[data-block-id="${blockId}"][data-field="${field}"]`
                                    );

                                if (
                                    !input
                                    ||
                                    !this.value
                                ) {

                                    return;

                                }

                                input.value =
                                    this.value;

                                input.dispatchEvent(
                                    new Event(
                                        'input',
                                        {
                                            bubbles: true,
                                        }
                                    )
                                );

                            }
                        );

                    }
                );

            // Go to block / Jump button click
            document
                .querySelectorAll(
                    '[data-link-jump-for]'
                )
                .forEach(
                    function (btn) {

                        btn.addEventListener(
                            'click',
                            function () {

                                const blockId =
                                    this.dataset
                                        .linkJumpFor;

                                const field =
                                    this.dataset
                                        .linkJumpField;

                                const input =
                                    document.querySelector(
                                        `[data-block-id="${blockId}"][data-field="${field}"]`
                                    );

                                const val =
                                    input
                                    ? input.value
                                    : '';

                                scrollToBlock(
                                    val
                                );

                            }
                        );

                    }
                );
        }


        function getBlockName(
            type
        )
        {
            const names = {

                product_header:
                    'Product Header',

                product_gallery:
                    'Product Gallery',

                product_details:
                    'Product Details',

                template_button:
                    'Template Button',

                heading:
                    'Heading',

                head_section:
                    'Head Section',

                head_sub_section:
                    'Head Sub Section',

                rich_text:
                    'Text',

                image:
                    'Image',
                image_detail_pair:
                    'Image Detail Pair',
                multi_photo:
                    'Multi Photo',
                image_swatches:
                    'Image Swatches',

                step_information:
                    'Step Information',

                youtube:
                    'YouTube',

                related_blogs:
                    'Related Blogs',

                guide_main:
                    'Guide Main',

                button:
                    'Button',

                text_link:
                    'Text Link',

                custom_table:
                    'Custom Table',

                info_card:
                    'Info Card',

                faq:
                    'Product FAQ',

                review:
                    'Product Review',

                accordion:
                    'Accordion',

                option_card_grid:
                    'OptionCardGrid',

                usage_examples: 'Usage Examples',
                product_features: 'Product Features',
                product_catalog: 'Product Catalog',
                custom_faq: 'Custom FAQ',
                faq_accordion: 'FAQ List',
                x_posts: 'X Posts',
                product_anatomy: 'Product Anatomy',
                gallery_showcase: 'Gallery Showcase',
                attachment_gallery: 'Attachment Gallery',
                price_matrix: 'Price Matrix',

                price_accordion:
                    'Price',

                shipping_schedule:
                    'Shipping Schedule',

                production_schedule:
                    'Production Schedule',

                divider:
                    'Divider',

                spacer:
                    'Spacer',

            };


            return (
                names[
                    type
                ]
                ??
                type
            );
        }


        function getFileNameFromUrl(
            url
        )
        {
            try {

                return (

                    decodeURIComponent(
                        String(
                            url
                            ?? ''
                        )
                        .split('?')[0]
                        .split('/')
                        .pop()
                    )

                    ||

                    'Image'

                );

            } catch (error) {

                return 'Image';

            }
        }


        function formatMultiline(
            value
        )
        {
            return escapeHtml(
                value
            )
            .replaceAll(
                '\n',
                '<br>'
            );
        }


        function setStatus(
            message
        )
        {
            document
                .getElementById(
                    'save-status'
                )
                .textContent =
                    message;
        }


        function formatError(
            error
        )
        {
            if (
                error?.errors
            ) {

                return Object
                    .values(
                        error.errors
                    )
                    .flat()
                    .join(
                        '\n'
                    );

            }


            return (
                error?.message
                ??
                'An error occurred.'
            );
        }


        function escapeHtml(
            value
        )
        {
            return String(
                value
                ?? ''
            )
            .replaceAll(
                '&',
                '&amp;'
            )
            .replaceAll(
                '<',
                '&lt;'
            )
            .replaceAll(
                '>',
                '&gt;'
            )
            .replaceAll(
                '"',
                '&quot;'
            )
            .replaceAll(
                "'",
                '&#039;'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Start
        |--------------------------------------------------------------------------
        */

        @if ($hasVisualEditor)
            window.ProductContentVisualEditor.init({
                previewUrl: @json(route($visualEditorPreviewRoute, $product)),
                csrf: csrf,
                getLayout: () => layout,
                collectContent: collectContent,
                getBlockName: getBlockName,
                collapsedIds: collapsedContentBlockIds,
                sharedSections: [
                    {key: 'shared:header', label: 'Header Banner', url: @json(route('admin.banner.edit'))},
                    {key: 'shared:sidebar', label: 'Sidebar Products', url: @json(route('admin.side-menu.products.index'))},
                    {key: 'shared:links', label: 'Sidebar Links', url: @json(route('admin.side-menu.links.index'))},
                    {key: 'shared:navigation', label: 'Navigation', url: null}
                ]
            });
        @endif

        loadEditor();

    }
);

</script>

@endpush
