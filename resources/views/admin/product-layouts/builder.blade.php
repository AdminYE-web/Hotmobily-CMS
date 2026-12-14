@extends('admin.layouts.app')

@php
    $isProductDataBuilder = ($layoutBuilderMode ?? 'product') === 'product_data';
    $isCustomPageBuilder = ($layoutBuilderMode ?? 'product') === 'custom_page';
    $isGuideBuilder = ($layoutBuilderMode ?? 'product') === 'guide';
    $componentCatalog = \App\Support\LayoutComponentCatalog::forMode($layoutBuilderMode ?? 'product');
    $isCmsBuilder = $isProductDataBuilder || $isCustomPageBuilder || $isGuideBuilder;
    $layoutBuilderApiBase = $layoutBuilderApiBase ?? '/api/v1/admin/product-layouts';
    $layoutBuilderIndexUrl = $layoutBuilderIndexUrl ?? route('admin.product-layouts.index');
    $layoutBuilderTitle = $isGuideBuilder
        ? 'Guide Layout Builder'
        : ($isCustomPageBuilder
        ? 'Custom Page Layout Builder'
        : ($isProductDataBuilder ? 'Product Data Layout Builder' : 'Product Layout Builder'));
    $layoutBuilderListTitle = $isGuideBuilder
        ? 'Guide Layouts'
        : ($isCustomPageBuilder
        ? 'Custom Page Layouts'
        : ($isProductDataBuilder ? 'Product Data Layouts' : 'Product Layouts'));
@endphp

@section('title', $layoutBuilderTitle)

@section('content')

<div class="container-fluid layout-builder-page {{ $isCmsBuilder ? 'product-data-layout-builder' : '' }}">

    {{-- ============================================================
        HEADER
    ============================================================ --}}
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <a href="{{ $layoutBuilderIndexUrl }}">
                ← {{ $layoutBuilderListTitle }}
            </a>

            <h1 class="h3 mt-2 mb-1">
                {{ $productLayout->name }}
            </h1>

            <small class="text-muted">
                {{ $isGuideBuilder ? 'Visual Guide Layout Builder' : ($isCustomPageBuilder ? 'Visual Custom Page Layout Builder' : ($isProductDataBuilder ? 'Visual Product Data Layout Builder' : 'Visual Product Layout Builder')) }}
            </small>

        </div>


        <div class="layout-builder-save-actions" role="group" aria-label="Layout publishing">

            <span
                id="save-status"
                class="text-muted"
                role="status"
            ></span>

            <button
                type="button"
                class="btn btn-secondary"
                id="save-layout-draft"
            >
                Save Draft
            </button>

            <button
                type="button"
                class="btn btn-success"
                id="publish-layout"
            >
                Publish
            </button>

        </div>

    </div>


    <div class="row">

        {{-- ============================================================
            LEFT COMPONENT PANEL
        ============================================================ --}}
        <div class="col-xl-2 col-lg-3 mb-4">

            <div class="card shadow-sm builder-sidebar">

                <div class="card-header">
                    <strong>Components</strong>
                </div>


                <div class="card-body">

                    @foreach (['basic' => 'BASIC', 'product' => 'PRODUCT'] as $group => $sectionLabel)
                        @if ($group === 'basic' || !$isCmsBuilder)
                            @if ($group === 'product')<hr>@endif
                            <small class="component-category">{{ $sectionLabel }}</small>
                            @include('admin.product-layouts.component-buttons', ['group' => $group])
                        @endif
                    @endforeach

                    <hr>


                    {{-- ====================================================
                        LAYOUT
                    ==================================================== --}}
                    <small class="component-category">
                        LAYOUT
                    </small>


                    <button
                        type="button"
                        class="layout-preset-button add-row"
                        data-widths="12"
                    >
                        <span class="layout-mini one"></span>
                        100%
                    </button>


                    <button
                        type="button"
                        class="layout-preset-button add-row"
                        data-widths="6,6"
                    >
                        <span class="layout-mini two-equal"></span>
                        50% / 50%
                    </button>


                    <button
                        type="button"
                        class="layout-preset-button add-row"
                        data-widths="4,8"
                    >
                        <span class="layout-mini left-small"></span>
                        33% / 66%
                    </button>


                    <button
                        type="button"
                        class="layout-preset-button add-row"
                        data-widths="8,4"
                    >
                        <span class="layout-mini right-small"></span>
                        66% / 33%
                    </button>


                    <button
                        type="button"
                        class="layout-preset-button add-row"
                        data-widths="4,4,4"
                    >
                        <span class="layout-mini three"></span>
                        33% / 33% / 33%
                    </button>


                    <hr>


                    @include('admin.product-layouts.component-buttons', ['group' => 'layout'])


                    <div class="alert alert-light border mt-3 mb-0 small">

                        <strong>
                            How to use
                        </strong>

                        <br><br>

                        1. Add a Row

                        <br>

                        2. Click a Column

                        <br>

                        3. Add Components

                        <br>

                        4. Drag Components

                        <br>

                        5. Edit Block ID if needed

                    </div>

                </div>

            </div>

        </div>


        {{-- ============================================================
            PREVIEW
        ============================================================ --}}
        <div class="col-xl-10 col-lg-9">

            <div class="card shadow-sm">

                <div class="card-header">

                    <div class="d-flex justify-content-between align-items-center flex-wrap">

                        <div>

                            <strong>
                                {{ $isCustomPageBuilder ? 'Custom Page Preview' : ($isProductDataBuilder ? 'Product Data Page Preview' : 'Product Page Preview') }}
                            </strong>

                            <span class="text-muted ml-2">
                                Row → Column → Component
                            </span>

                        </div>


                        @unless($isCmsBuilder)
                            <div class="d-flex align-items-center flex-wrap my-1">
                                <label for="layout-preview-product" class="small mb-0 mr-2">Preview product</label>
                                <select id="layout-preview-product" class="form-control form-control-sm w-auto" disabled>
                                    <option value="">Layout editor</option>
                                    @foreach($previewProducts ?? [] as $previewProduct)
                                        <option value="{{ route('admin.product-layouts.preview', [$productLayout, $previewProduct]) }}"
                                            data-address="{{ url('/products/'.$previewProduct->slug) }}">
                                            {{ $previewProduct->slug }} · {{ $previewProduct->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" id="layout-preview-refresh" class="btn btn-sm btn-outline-secondary ml-2" hidden>Refresh preview</button>
                                <button type="button" class="btn btn-sm btn-outline-primary ml-2" data-open-layout-assistant
                                    data-layout-id="{{ $productLayout->id }}">Ask Layout Assistant</button>
                            </div>
                        @endunless

                        <div class="btn-group btn-group-sm">

                            <button
                                type="button"
                                class="btn btn-primary preview-device"
                                data-device="desktop"
                            >
                                Desktop
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline-primary preview-device"
                                data-device="tablet"
                            >
                                Tablet
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline-primary preview-device"
                                data-device="mobile"
                            >
                                Mobile
                            </button>

                        </div>

                    </div>

                </div>


                <div class="card-body builder-area">

                    <div
                        id="preview-frame"
                        class="preview-frame preview-desktop"
                    >

                        <div class="preview-browser-bar">

                            <div class="preview-browser-dots">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>

                            <div class="preview-url">
                                    {{ $isGuideBuilder ? 'hotmobily.jp/guide/how-to-design' : ($isCustomPageBuilder ? 'hotmobily.jp/howtodesign' : ($isProductDataBuilder ? 'hotmobily.jp/products/data' : 'hotmobily.jp/products/example-product')) }}
                            </div>

                        </div>


                        @unless($isCmsBuilder)
                            <p id="layout-preview-status" class="small text-muted p-3 mb-0" role="status" hidden></p>
                        @endunless

                        <div id="layout-editor-preview" class="preview-page">

                            <div id="builder-canvas"></div>


                            <div
                                id="builder-empty"
                                class="builder-empty"
                            >

                                <div class="builder-empty-icon">
                                    +
                                </div>

                                <h5>
                                    {{ $isGuideBuilder ? 'Empty Guide Layout' : ($isCustomPageBuilder ? 'Empty Custom Page Layout' : ($isProductDataBuilder ? 'Empty Product Data Layout' : 'Empty Product Layout')) }}
                                </h5>

                                <p class="text-muted text-center mb-3">
                                    Start by adding a row.
                                </p>

                                <button
                                    type="button"
                                    class="btn btn-primary add-first-row"
                                >
                                    + Add 100% Row
                                </button>

                            </div>


                            <div
                                id="preview-order-form"
                                class="preview-order-form {{ $isCmsBuilder ? 'd-none' : '' }}"
                            >

                                <div>

                                    <strong>
                                        🔒 ご注文・見積書作成
                                    </strong>

                                    <div class="text-muted small mt-1">
                                        Order Form
                                    </div>

                                </div>

                                <span class="badge badge-secondary">
                                    SYSTEM
                                </span>

                            </div>


                            <div
                                id="builder-after-order-region"
                                class="builder-after-order-region d-none"
                            >

                                <div class="builder-region-label">
                                    Content after Order Form
                                </div>


                                <div id="builder-after-order-canvas"></div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- ================================================================
    BLOCK SETTINGS MODAL
================================================================ --}}
<div
    class="modal fade"
    id="blockModal"
    tabindex="-1"
>

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="block-modal-title"
                >
                    Block Settings
                </h5>

                <button
                    type="button"
                    class="close"
                    data-dismiss="modal"
                >
                    &times;
                </button>

            </div>


            <div class="modal-body">

                <input
                    type="hidden"
                    id="editing-block-id"
                >


                <div class="form-group">

                    <label>
                        Internal ID
                    </label>

                    <input
                        type="text"
                        id="block-internal-id"
                        class="form-control"
                        readonly
                    >

                    <small class="form-text text-muted">
                        System ID. Product Content uses this ID internally.
                    </small>

                </div>


                <div class="form-group">

                    <label>
                        Block ID
                    </label>

                    <input
                        type="text"
                        id="block-custom-id"
                        class="form-control"
                        maxlength="100"
                        placeholder="Leave empty to use Auto ID"
                    >

                    <small class="form-text text-muted">

                        Optional HTML ID.

                        Example:

                        <code>product-gallery</code>,
                        <code>shipping-info</code>,
                        <code>product-table</code>

                        <br>

                        Leave empty to use the Internal ID automatically.

                    </small>


                    <div class="effective-id-box">

                        Effective ID:

                        <code id="block-effective-id"></code>

                    </div>

                </div>


                <hr>


                <div class="form-group">

                    <label>
                        Content Width
                    </label>

                    <select
                        id="content-width"
                        class="form-control"
                    >

                        <option value="100">
                            100%
                        </option>

                        <option value="75">
                            75%
                        </option>

                        <option value="50">
                            50%
                        </option>

                        <option value="33">
                            33%
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>
                        Content Alignment
                    </label>

                    <select
                        id="content-alignment"
                        class="form-control"
                    >

                        <option value="left">
                            Left
                        </option>

                        <option value="center">
                            Center
                        </option>

                        <option value="right">
                            Right
                        </option>

                    </select>

                </div>


                <hr>


                <div id="block-fields"></div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-danger mr-auto"
                    id="delete-block"
                >
                    Delete
                </button>

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-dismiss="modal"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn btn-primary"
                    id="apply-block"
                >
                    Apply
                </button>

            </div>

        </div>

    </div>

</div>

@unless($isCmsBuilder)
    @include('admin.product-layouts.assistant')
@endunless
@endsection


@push('styles')

<link rel="stylesheet" href="{{ asset('admin/css/component-palette-preview.css') }}?v={{ filemtime(public_path('admin/css/component-palette-preview.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-detail-pair.css') }}?v={{ filemtime(public_path('css/image-detail-pair.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-swatches.css') }}?v={{ filemtime(public_path('css/image-swatches.css')) }}">

<style>

.product-data-layout-builder .row-placement-control,
.product-data-layout-builder #preview-order-form,
.product-data-layout-builder #builder-after-order-region {
    display: none !important;
}

/* ============================================================
   Sidebar
============================================================ */

.builder-sidebar {
    position: sticky;
    top: 20px;

    max-height: calc(100vh - 40px);

    overflow-y: auto;
}


.component-category {
    display: block;

    margin-bottom: 8px;

    font-size: 11px;
    font-weight: 700;
    letter-spacing: .6px;

    color: #888;
}


.component-button,
.layout-preset-button {
    width: 100%;

    display: flex;
    align-items: center;

    gap: 9px;

    padding: 9px 10px;
    margin-bottom: 7px;

    background: white;

    border: 1px solid #ddd;
    border-radius: 5px;

    cursor: pointer;

    text-align: left;

    font-size: 13px;

    transition: .15s;
}


.component-button:hover,
.layout-preset-button:hover {
    border-color: #007bff;

    background: #f5f9ff;

    color: #0069d9;
}


/* ============================================================
   Layout Mini
============================================================ */

.layout-mini {
    width: 34px;
    height: 20px;

    display: inline-flex;

    border: 1px solid #adb5bd;

    flex-shrink: 0;
}


.layout-mini.one {
    background: #f5f5f5;
}


.layout-mini.two-equal {
    background:
        linear-gradient(
            to right,
            #f5f5f5 49%,
            #adb5bd 49%,
            #adb5bd 51%,
            #f5f5f5 51%
        );
}


.layout-mini.left-small {
    background:
        linear-gradient(
            to right,
            #f5f5f5 32%,
            #adb5bd 32%,
            #adb5bd 34%,
            #f5f5f5 34%
        );
}


.layout-mini.right-small {
    background:
        linear-gradient(
            to right,
            #f5f5f5 66%,
            #adb5bd 66%,
            #adb5bd 68%,
            #f5f5f5 68%
        );
}


.layout-mini.three {
    background:
        linear-gradient(
            to right,
            #f5f5f5 32%,
            #adb5bd 32%,
            #adb5bd 34%,
            #f5f5f5 34%,
            #f5f5f5 65%,
            #adb5bd 65%,
            #adb5bd 67%,
            #f5f5f5 67%
        );
}


/* ============================================================
   Builder
============================================================ */

.builder-area {
    min-height: 800px;

    padding: 20px;

    overflow-x: auto;

    background: #eef0f3;
}


.preview-frame {
    margin: 0 auto;

    background: white;

    border: 1px solid #ccd1d6;
    border-radius: 8px;

    overflow: hidden;

    transition: width .25s ease;

    box-shadow:
        0 5px 25px rgba(0, 0, 0, .08);
}


.preview-desktop {
    width: 100%;
}

.layout-builder-page {
    padding-bottom: 112px;
}

.layout-builder-save-actions {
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

.layout-builder-save-actions #save-status {
    overflow-wrap: anywhere;
}

.layout-builder-save-actions #save-status:empty {
    display: none;
}

.layout-builder-save-actions .btn {
    white-space: nowrap;
}


.preview-tablet {
    width: 768px;
    max-width: 100%;
}


.preview-mobile {
    width: 390px;
    max-width: 100%;
}

.builder-component-preview iframe {
    display: block;
    width: 100%;
    height: 40px;
    border: 0;
    pointer-events: none;
}

.builder-component-preview {
    position: relative;
}

.builder-component-preview iframe[data-preview-staging] {
    position: absolute;
    inset: 0 auto auto 0;
    visibility: hidden;
}

.sim-accordion-header:has(> iframe:not([data-preview-staging])) {
    padding: 0;
    background: transparent;
}

/* ============================================================
   Fake Browser
============================================================ */

.preview-browser-bar {
    height: 44px;

    display: flex;
    align-items: center;

    padding: 0 14px;

    background: #f1f3f5;

    border-bottom: 1px solid #ddd;
}


.preview-browser-dots {
    display: flex;

    gap: 6px;
}


.preview-browser-dots span {
    width: 10px;
    height: 10px;

    border-radius: 50%;

    background: #adb5bd;
}


.preview-url {
    flex: 1;

    margin-left: 18px;

    padding: 5px 12px;

    background: white;

    border: 1px solid #ddd;
    border-radius: 5px;

    font-size: 11px;

    color: #888;
}


.preview-page {
    min-height: 800px;

    padding: 30px;

    background: white;
}


/* ============================================================
   Row
============================================================ */

.layout-row {
    position: relative;

    display: flex;
    flex-wrap: wrap;

    margin: 0 -7px 16px;

    padding-top: 30px;

    border: 1px dashed transparent;

    transition: .15s;
}


.layout-row:hover {
    border-color: #9ec5fe;

    background: rgba(0, 123, 255, .015);
}


.layout-row-toolbar {
    position: absolute;

    top: 0;
    left: 0;
    right: 0;

    z-index: 100;

    height: 26px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    padding: 2px 7px;

    background: rgba(13, 110, 253, .08);

    opacity: 0;

    transition: opacity .15s;
}


.layout-row:hover .layout-row-toolbar {
    opacity: 1;
}


.row-drag-handle {
    cursor: move;

    font-size: 11px;
    font-weight: 700;

    color: #0d6efd;
}


.row-actions {
    display: flex;

    gap: 4px;
}


.row-actions .btn {
    padding: 1px 6px;

    font-size: 9px;
}


.row-placement-control {
    display: flex;
    align-items: center;

    gap: 5px;

    margin-left: auto;
    margin-right: 8px;

    color: #495057;

    font-size: 10px;
    font-weight: 600;
}


.row-placement-control select {
    height: 22px;

    padding: 0 4px;

    border: 1px solid #b8c7dd;
    border-radius: 3px;

    background: #fff;

    font-size: 10px;
}


/* ============================================================
   Column
============================================================ */

.layout-column {
    flex: 0 0 var(--column-width);
    max-width: var(--column-width);

    padding: 0 7px;
}


.column-shell {
    position: relative;

    min-height: 120px;

    padding: 8px;

    background: #fafafa;

    border: 1px dashed #ccc;
    border-radius: 5px;

    transition: .15s;
}


.column-shell:hover {
    border-color: #6ea8fe;
}


.column-shell.selected-column {
    border: 2px solid #0d6efd;

    background: #f6faff;
}


.column-width-label {
    position: absolute;

    top: 3px;
    right: 4px;

    z-index: 20;

    padding: 1px 5px;

    background: rgba(0, 0, 0, .07);

    border-radius: 3px;

    color: #777;

    font-size: 9px;
}


.column-block-list {
    min-height: 70px;

    padding-top: 18px;
}


.column-drop-message {
    padding: 20px 10px;

    text-align: center;

    color: #aaa;

    font-size: 11px;

    pointer-events: none;
}

.add-block[draggable="true"],
.add-row[draggable="true"] {
    cursor: grab;
}

.component-palette-drop-line {
    position: fixed;
    z-index: 1040;
    height: 3px;
    border-radius: 2px;
    background: #0d6efd;
    box-shadow: 0 0 0 2px #fff;
    transform: translateY(-50%);
    pointer-events: none;
}


/* ============================================================
   Block
============================================================ */

.builder-block {
    margin-bottom: 10px;
}


.builder-block-inner {
    position: relative;

    width: 100%;

    padding-top: 31px;

    border: 1px dashed transparent;

    background: white;

    transition: .15s;
}


.builder-block-inner:hover {
    border-color: #007bff;

    box-shadow:
        0 0 0 2px rgba(0, 123, 255, .08);
}


.builder-block-toolbar {
    position: absolute;

    top: 4px;
    left: 4px;
    right: 4px;

    z-index: 50;

    display: flex;
    justify-content: space-between;
    align-items: center;

    padding: 4px 6px;

    background: rgba(33, 37, 41, .92);

    color: white;

    border-radius: 4px;

    opacity: 0;

    transition: opacity .15s;
}


.builder-block-inner:hover
.builder-block-toolbar {
    opacity: 1;
}


.block-drag-handle {
    cursor: move;

    display: flex;
    align-items: center;

    gap: 5px;

    font-size: 11px;
    font-weight: 600;
}


.block-effective-id-label {
    max-width: 220px;

    overflow: hidden;

    text-overflow: ellipsis;
    white-space: nowrap;

    padding: 1px 5px;

    border-radius: 3px;

    background: rgba(255, 255, 255, .15);

    color: #dcecff;

    font-family: monospace;

    font-size: 9px;
}


.block-actions {
    display: flex;

    gap: 3px;
}


.block-actions button {
    padding: 1px 5px;

    font-size: 9px;
}


.system-label {
    padding: 2px 4px;

    background: #007bff;

    border-radius: 3px;

    color: white;

    font-size: 8px;
}


/* ============================================================
   Content Position
============================================================ */

.sim-content-position {
    width: 100%;

    display: flex;
}


.sim-content-box {
    min-width: 0;
}


/* ============================================================
   Product Header
============================================================ */

.sim-product-header {
    padding: 8px 0 14px;
}


.sim-product-header h1 {
    margin: 0 0 10px;

    font-size: 25px;

    font-weight: 700;
}


.sim-social {
    display: flex;
    align-items: center;

    gap: 7px;

    color: #777;

    font-size: 11px;
}


/* ============================================================
   Gallery
============================================================ */

.sim-gallery-main {
    aspect-ratio: 1 / 1;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #eee;

    border: 1px solid #ddd;

    color: #aaa;

    font-size: 52px;
}


.sim-gallery-thumbs {
    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 6px;

    margin-top: 6px;
}


.sim-gallery-thumb {
    min-height: 90px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #f2f2f2;

    border: 1px solid #ddd;

    color: #bbb;
}


.sim-multi-photo-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}


.sim-multi-photo-item {
    min-height: 125px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f2f2f2;
    border: 1px solid #ddd;
    color: #999;
    font-size: 12px;
}


.sim-multi-photo-caption {
    margin-top: 7px;
    color: #777;
    font-size: 11px;
    text-align: center;
}


/* ============================================================
   Product Details
============================================================ */

.sim-product-details {
    padding: 5px 0;
}


.sim-price-box {
    margin-bottom: 3px;

    padding: 7px;

    background: #eee;

    font-size: 18px;
}


.sim-red-heading {
    margin-top: 20px;

    color: #dc3545;

    font-size: 18px;
    font-weight: 700;
}


.sim-head-section {
    padding: 12px 10px 10px;

    background: #f2f2f2;

    border-bottom: 3px solid #f58214;

    color: #111;

    font-size: 18px;
    font-weight: 700;
    line-height: 1.35;
    text-align: center;
}


.sim-head-sub-section {
    padding: 7px 14px 6px;

    background: #cccccc;

    border-radius: 5px;

    color: #111;

    font-size: 16px;
    font-weight: 700;
    line-height: 1.35;
    text-align: left;
}


/* ============================================================
   Product FAQ
============================================================ */

.sim-product-faq {
    padding: 4px 0;

    color: #281600;

    font-size: 13px;
    line-height: 1.55;
}


.sim-product-faq-item {
    margin-bottom: 10px;
}


.sim-product-faq-item p {
    margin: 0;
}


.sim-product-faq-question-label {
    color: #f00000;
}


.sim-product-faq-answer-label {
    color: #0000ff;
}


.sim-product-faq-link {
    margin-top: 8px;

    color: #111;

    text-align: right;
    text-decoration: underline;
}


/* ============================================================
   Product Review
============================================================ */

.sim-product-review {
    padding: 4px 0;

    color: #281600;

    font-size: 13px;
    line-height: 1.45;
}


.sim-product-review-entry {
    display: grid;
    grid-template-columns: 20px minmax(0, 1fr);
    gap: 8px;
    align-items: start;

    margin-bottom: 8px;
}


.sim-product-review-icon {
    display: grid;
    width: 20px;
    height: 20px;
    place-items: center;

    border-radius: 50%;
    background: #222;
    color: #fff;
    font-size: 10px;
}


.sim-product-review-card {
    padding: 8px;

    border-radius: 4px;
    background: #f3f3f3;
}


.sim-product-review-meta span {
    color: #f5a623;
}


.sim-product-review-card small {
    color: #777;
}


.sim-product-review-link {
    color: #111;

    text-align: right;
    text-decoration: underline;
}


/* ============================================================
   Image
============================================================ */

.sim-image-placeholder {
    min-height: 180px;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    background: #eee;

    border: 1px solid #ddd;

    color: #aaa;
}


.sim-image-icon {
    font-size: 38px;
}


/* ============================================================
   Guide Step Information
============================================================ */

.sim-step-information {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    gap: 10px;
    border-top: 2px solid #ccc;
    padding-top: 8px;
}


.sim-step-image {
    flex: 0 0 20%;
    min-height: 105px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eee;
    border: 1px solid #ddd;
    color: #999;
    font-size: 10px;
}


.sim-step-text {
    flex: 1 1 0;
    min-width: 0;
    color: #281600;
    font-size: 11px;
    line-height: 1.45;
}


.sim-step-text h4 {
    margin: 4px 0 7px;
    font-size: 15px;
}


/* ============================================================
   Text Link
============================================================ */

.sim-text-link {
    display: inline-flex;
    align-items: center;

    gap: 5px;

    color: #007bff;

    font-size: 16px;

    text-decoration: underline;
}


.sim-text-link:hover {
    color: #0056b3;

    text-decoration: underline;
}


/* ============================================================
   Info Card
============================================================ */

.sim-info-card {
    overflow: hidden;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.sim-info-image {
    height: 130px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #eee;

    color: #aaa;

    font-size: 32px;
}


.sim-info-content {
    padding: 12px;
}


/* ============================================================
   Accordion
============================================================ */

.sim-accordion {
    overflow: hidden;

    border: 1px solid #ddd;
    border-radius: 5px;
}


.sim-accordion-header {
    padding: 11px 13px;

    background: #eee;

    font-weight: 700;
}


.sim-accordion-body {
    padding: 12px;

    background: white;
}


.sim-youtube-preview {
    position: relative;

    display: flex;
    align-items: center;
    justify-content: center;

    min-height: 210px;

    color: #fff;

    background: #191919;
}


.sim-youtube-play {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 58px;
    height: 42px;

    padding-left: 3px;

    color: #fff;

    background: #e62117;

    border-radius: 10px;

    font-size: 21px;
}


.sim-youtube-direct {
    padding: 10px;

    background: #fff;

    border: 1px solid #ddd;
}


.sim-youtube-title {
    margin-bottom: 8px;

    font-weight: 700;
}


.sim-related-blog-item {
    display: flex;
    align-items: center;

    gap: 10px;

    margin-bottom: 10px;
}


.sim-related-blog-image {
    display: flex;
    align-items: center;
    justify-content: center;

    flex: 0 0 30%;

    min-height: 54px;

    background: #f1f3f5;

    color: #6c757d;
}


/* ============================================================
   Guide Main
============================================================ */

.sim-guide-main-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
}


.sim-guide-main-card {
    min-height: 130px;
    padding: 8px 5px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background: linear-gradient(to bottom left, #e6e6e6 10%, #ebefee 35%, #fefefe 100%);
    color: #111;
    text-align: center;
}


.sim-guide-main-icon {
    width: 58%;
    height: 58px;
    margin: 0 auto 7px;
    border-radius: 50%;
    background: #55bdb8;
}


.sim-guide-main-card strong {
    display: block;
    color: #e85d3d;
    font-size: 10px;
}


.sim-guide-main-card small {
    display: block;
    margin-top: 5px;
    font-size: 9px;
    line-height: 1.3;
}


.accordion-block-list {
    min-height: 90px;

    padding: 8px;

    border: 1px dashed #bbb;

    border-radius: 4px;

    background: #fafafa;
}


.accordion-block-list.selected-accordion {
    border: 2px solid #6f42c1;

    background: #fbf8ff;
}


.accordion-drop-message {
    padding: 16px;

    text-align: center;

    color: #aaa;

    font-size: 11px;
}


/* ============================================================
   Table
============================================================ */

.sim-table {
    width: 100%;

    border-collapse: collapse;

    text-align: center;
}


.sim-table th,
.sim-table td {
    padding: 8px;

    border: 1px solid #bbb;
}


.sim-table th {
    background: #f1f1f1;

    font-weight: 700;
}


.sim-custom-table-title {
    margin-bottom: 8px;

    font-weight: 700;
}


/* ============================================================
   Option Card Grid
============================================================ */

.sim-option-card-grid {
    width: 100%;
    border: 1px solid #ddd;
    border-radius: 6px;
    overflow: hidden;
    background: #fff;
    font-family: inherit;
}

.sim-option-header {
    padding: 8px 12px;
    background: #faf7f5;
    border-bottom: 1px solid #eee;
    font-weight: 700;
    font-size: 12px;
    color: #e67e22;
    display: flex;
    align-items: center;
    gap: 6px;
}

.sim-tab-menu {
    display: flex;
    border-bottom: 1px solid #ddd;
    background: #faf7f5;
}

.sim-tab-link {
    flex: 1;
    padding: 9px 12px;
    border: none;
    border-right: 1px solid #ddd;
    background: transparent;
    cursor: pointer;
    font-size: 11px;
    font-weight: 700;
    color: #e67e22;
    text-align: center;
    white-space: nowrap;
    transition: all 0.2s;
}

.sim-tab-link:last-child {
    border-right: none;
}

.sim-tab-link.active {
    background: #fff;
    border-top: 3px solid #e67e22;
    border-bottom: 1px solid #fff;
    margin-bottom: -1px;
    color: #d35400;
}

.sim-tab-content {
    padding: 12px;
    background: #fff;
}

.sim-parts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(95px, 1fr));
    gap: 8px;
}

.sim-part-card {
    border: 1px solid #eee;
    border-radius: 4px;
    padding: 6px 4px;
    text-align: center;
    background: #fafafa;
    font-size: 10px;
}

.sim-part-img {
    width: 50px;
    height: 50px;
    object-fit: contain;
    margin: 0 auto 4px;
    display: block;
    background: #fff;
    border-radius: 4px;
}

.sim-part-badge {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 3px;
    background: #eef7ee;
    color: #27ae60;
    font-weight: 700;
    font-size: 10px;
    margin-bottom: 2px;
}

.sim-part-badge.badge-extra {
    background: #fff3e0;
    color: #e67e22;
}

.sim-part-title {
    font-size: 9px;
    line-height: 1.2;
    color: #555;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.sim-features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 10px;
}

.sim-feature-card {
    border: 1px solid #eee;
    border-radius: 4px;
    overflow: hidden;
    background: #fff;
}

.sim-feature-card img {
    width: 100%;
    height: 85px;
    object-fit: cover;
    display: block;
    background: #f0f0f0;
}

.sim-feature-card-body {
    padding: 7px 9px;
    font-size: 11px;
}

.sim-feature-card-desc {
    color: #555;
    font-size: 10px;
    line-height: 1.35;
    margin-bottom: 4px;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.sim-feature-card-link {
    color: #007bff;
    font-size: 10px;
    text-decoration: underline;
}


/* ============================================================
   Spacer
============================================================ */

.sim-spacer {
    width: 100%;

    border: 1px dashed #ddd;

    background:
        repeating-linear-gradient(
            45deg,
            #fafafa,
            #fafafa 10px,
            #f1f1f1 10px,
            #f1f1f1 20px
        );
}


/* ============================================================
   Empty
============================================================ */

.builder-empty {
    min-height: 450px;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    border: 2px dashed #ccc;
    border-radius: 5px;

    background: #fafafa;
}


.builder-empty-icon {
    width: 55px;
    height: 55px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin-bottom: 15px;

    border-radius: 50%;

    background: #e9ecef;

    font-size: 30px;
}


/* ============================================================
   Order Form
============================================================ */

.preview-order-form {
    margin-top: 25px;

    padding: 20px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    border: 2px dashed #dc3545;
    border-radius: 5px;

    background: #fff8f8;
}


.builder-after-order-region {
    margin-top: 25px;
}


.builder-region-label {
    margin-bottom: 10px;

    color: #842029;

    font-size: 12px;
    font-weight: 700;
}


/* ============================================================
   Effective ID
============================================================ */

.effective-id-box {
    margin-top: 8px;

    padding: 8px 10px;

    background: #f8f9fa;

    border: 1px solid #ddd;
    border-radius: 4px;

    font-size: 12px;
}


/* ============================================================
   Sortable
============================================================ */

.sortable-ghost {
    opacity: .2;
}


.sortable-chosen {
    opacity: .8;
}


/* ============================================================
   Responsive
============================================================ */

.preview-mobile .preview-page {
    padding: 15px;
}


.preview-mobile .layout-column {
    flex: 0 0 100% !important;
    max-width: 100% !important;

    margin-bottom: 10px;
}


@media (max-width: 991px) {

    .builder-sidebar {
        position: static;

        max-height: none;
    }

}

</style>

@endpush


@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="{{ asset('admin/js/component-palette-preview.js') }}?v={{ filemtime(public_path('admin/js/component-palette-preview.js')) }}"></script>

<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        /*
        |--------------------------------------------------------------------------
        | Setup
        |--------------------------------------------------------------------------
        */

        const layoutId =
            {{ $productLayout->id }};


        const layoutApiBase =
            @json($layoutBuilderApiBase);


        const isProductDataBuilder =
            @json($isCmsBuilder);


        const csrf =
            document
                .querySelector(
                    'meta[name="csrf-token"]'
                )
                ?.getAttribute(
                    'content'
                );


        const canvas =
            document.getElementById(
                'builder-canvas'
            );


        const afterOrderCanvas =
            document.getElementById(
                'builder-after-order-canvas'
            );


        const afterOrderRegion =
            document.getElementById(
                'builder-after-order-region'
            );


        const modal =
            $('#blockModal');


        let rows =
            [];


        let selectedColumnId =
            null;


        let selectedAccordionId =
            null;


        let editingBlockId =
            null;


        let sortableInstances =
            [];


        let dragScrollFrame =
            null;


        let dragScrollPointerY =
            null;


        function updateDragScrollPointer(
            event
        )
        {
            const pointerEvent = event.originalEvent ?? event;
            const pointerY =
                pointerEvent.touches?.[0]?.clientY
                ??
                pointerEvent.clientY;

            if (Number.isFinite(pointerY)) {
                dragScrollPointerY = pointerY;
            }
        }


        function dragScrollTick()
        {
            if (
                dragScrollPointerY
                ===
                null
            ) {
                dragScrollFrame =
                    requestAnimationFrame(
                        dragScrollTick
                    );


                return;
            }


            const edgeSize =
                90;


            const viewportHeight =
                window.innerHeight;


            let scrollDelta =
                0;


            if (
                dragScrollPointerY
                <
                edgeSize
            ) {
                scrollDelta =
                    -18;
            } else if (
                dragScrollPointerY
                >
                viewportHeight
                -
                edgeSize
            ) {
                scrollDelta =
                    18;
            }


            if (
                scrollDelta
                !==
                0
            ) {
                window.scrollBy(
                    0,
                    scrollDelta
                );
            }


            dragScrollFrame =
                requestAnimationFrame(
                    dragScrollTick
                );
        }


        function startDragAutoScroll(event)
        {
            stopDragAutoScroll();


            dragScrollPointerY =
                null;

            if (event) updateDragScrollPointer(event);

            // Native HTML dragging suppresses pointermove; dragover keeps
            // the viewport edge position current until the drop finishes.
            document.addEventListener('dragover', updateDragScrollPointer, { capture: true, passive: true });
            document.addEventListener('mousemove', updateDragScrollPointer, { passive: true });
            document.addEventListener('dragend', stopDragAutoScroll, true);
            document.addEventListener('drop', stopDragAutoScroll, true);
            document.addEventListener('pointerup', stopDragAutoScroll, true);
            document.addEventListener('touchend', stopDragAutoScroll, true);
            document.addEventListener('touchcancel', stopDragAutoScroll, true);
            window.addEventListener('blur', stopDragAutoScroll);


            document.addEventListener(
                'pointermove',
                updateDragScrollPointer,
                {
                    passive: true,
                }
            );


            document.addEventListener(
                'touchmove',
                updateDragScrollPointer,
                {
                    passive: true,
                }
            );


            dragScrollFrame =
                requestAnimationFrame(
                    dragScrollTick
                );
        }


        function stopDragAutoScroll()
        {
            document.removeEventListener('dragover', updateDragScrollPointer, true);
            document.removeEventListener('mousemove', updateDragScrollPointer);
            document.removeEventListener('dragend', stopDragAutoScroll, true);
            document.removeEventListener('drop', stopDragAutoScroll, true);
            document.removeEventListener('pointerup', stopDragAutoScroll, true);
            document.removeEventListener('touchend', stopDragAutoScroll, true);
            document.removeEventListener('touchcancel', stopDragAutoScroll, true);
            window.removeEventListener('blur', stopDragAutoScroll);
            document.removeEventListener(
                'pointermove',
                updateDragScrollPointer
            );


            document.removeEventListener(
                'touchmove',
                updateDragScrollPointer
            );


            if (
                dragScrollFrame
                !==
                null
            ) {
                cancelAnimationFrame(
                    dragScrollFrame
                );


                dragScrollFrame =
                    null;
            }


            dragScrollPointerY =
                null;
        }


        /*
        |--------------------------------------------------------------------------
        | Load
        |--------------------------------------------------------------------------
        */

        async function loadLayout()
        {
            try {

                const response =
                    await fetch(
                        `${layoutApiBase}/${layoutId}`,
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


                if (!response.ok) {
                    throw result;
                }


                rows =
                    result
                        .data
                        ?.draft_layout_json
                        ?.rows
                    ?? [];


                normalizeRows();


                selectedColumnId =
                    getFirstColumnId();


                render();

                const previewProduct = document.getElementById('layout-preview-product');
                if (previewProduct && previewProduct.options.length > 1) previewProduct.disabled = false;

            } catch (error) {

                console.error(
                    error
                );


                alert(
                    formatApiError(
                        error
                    )
                );

            }
        }

        let refreshProductLayoutPreview = () => {};

        function bindProductLayoutPreview()
        {
            const product = document.getElementById('layout-preview-product');
            if (!product) return;

            const status = document.getElementById('layout-preview-status');
            const refresh = document.getElementById('layout-preview-refresh');
            const address = document.querySelector('#preview-frame .preview-url');
            const defaultAddress = address.textContent.trim();
            let pending = null;
            let requested = null;
            let fragments = new Map();
            let head = '';
            const observers = new Map();

            const removeFrame = frame => {
                if (!frame) return;
                observers.get(frame)?.disconnect();
                observers.delete(frame);
                frame.remove();
            };

            const showFragments = () => {
                for (const [frame, observer] of observers) {
                    if (!frame.isConnected) {
                        observer.disconnect();
                        observers.delete(frame);
                    }
                }
                document.querySelectorAll('.builder-component-preview').forEach(slot => {
                    const html = fragments.get(slot.dataset.previewBlockId);
                    const placeholder = slot.querySelector(':scope > .builder-component-placeholder');
                    const current = slot.querySelector(':scope > iframe:not([data-preview-staging])');
                    const staging = slot.querySelector(':scope > iframe[data-preview-staging]');
                    if (!html) {
                        removeFrame(staging);
                        removeFrame(current);
                        if (placeholder) placeholder.hidden = false;
                        return;
                    }
                    const source = `<!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">${head}
                        <style>html,body{width:100%!important;min-width:0!important;margin:0!important;padding:0!important;overflow:hidden!important;background:transparent!important}
                        #builder-preview-content{display:flow-root;width:100%}</style></head>
                        <body id="top"><div id="builder-preview-content" class="product-cms-page">${html}</div></body></html>`;
                    if (current?.srcdoc === source) {
                        removeFrame(staging);
                        return;
                    }
                    if (staging?.srcdoc === source) return;
                    removeFrame(staging);

                    const frame = document.createElement('iframe');
                    frame.title = 'Product component preview';
                    frame.tabIndex = -1;
                    frame.setAttribute('aria-hidden', 'true');
                    frame.setAttribute('sandbox', 'allow-same-origin');
                    frame.dataset.previewStaging = '';
                    frame.addEventListener('load', () => {
                        const content = frame.contentDocument?.getElementById('builder-preview-content');
                        if (!content || !frame.isConnected) return;
                        const resize = () => {
                            const height = Math.max(1, Math.ceil(content.getBoundingClientRect().height));
                            if (frame.style.height !== `${height}px`) frame.style.height = `${height}px`;
                        };
                        observers.get(frame)?.disconnect();
                        const observer = new ResizeObserver(resize);
                        observers.set(frame, observer);
                        observer.observe(content);
                        resize();
                        if (frame.hasAttribute('data-preview-staging')) {
                            removeFrame(current);
                            if (placeholder) placeholder.hidden = true;
                            frame.removeAttribute('data-preview-staging');
                        }
                    });
                    frame.srcdoc = source;
                    slot.append(frame);
                });
            };

            const readFragments = (html, baseUrl) => {
                const page = new DOMParser().parseFromString(html, 'text/html');
                if (!page.body.hasAttribute('data-visual-editor-preview')) throw new Error('Could not load the product preview.');
                const base = document.createElement('base');
                base.href = baseUrl;
                const styles = [...page.head.querySelectorAll('style, link[rel="stylesheet"], link[as="style"]')];
                head = base.outerHTML + styles.map(style => {
                    if (style.tagName === 'LINK') {
                        style.rel = 'stylesheet';
                        style.removeAttribute('onload');
                    }
                    return style.outerHTML;
                }).join('');
                fragments = new Map();
                page.querySelectorAll('[data-editor-block-id]').forEach(block => {
                    const id = block.dataset.editorBlockId;
                    if (block.dataset.editorBlockType === 'accordion') {
                        const summary = block.querySelector('.store-accordion-summary');
                        if (summary) fragments.set(id, summary.outerHTML);
                        return;
                    }
                    const inner = block.querySelector('.store-product-inner');
                    if (!inner || (!inner.children.length && !inner.textContent.trim())) return;
                    block.querySelectorAll('script').forEach(script => script.remove());
                    fragments.set(id, block.outerHTML);
                });
            };

            const load = async (force = false) => {
                const endpoint = product.value;
                const payload = JSON.stringify({rows});
                const key = endpoint + payload;
                showFragments();
                if (!endpoint || (!force && requested === key)) return;

                pending?.abort();
                requested = key;
                status.hidden = fragments.size > 0;
                status.classList.remove('text-danger');
                status.textContent = 'Loading product preview…';
                refresh.disabled = true;
                const request = new AbortController();
                pending = request;
                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        signal: request.signal,
                        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
                        body: payload,
                    });
                    if (!response.ok || response.redirected) {
                        const error = await response.json().catch(() => ({}));
                        throw new Error(error.message || 'Could not load the product preview.');
                    }
                    const html = await response.text();
                    if (pending !== request) return;
                    readFragments(html, product.selectedOptions[0].dataset.address);
                    showFragments();
                    status.hidden = true;
                } catch (error) {
                    if (pending !== request) return;
                    status.hidden = false;
                    status.classList.add('text-danger');
                    status.textContent = error.message;
                } finally {
                    if (pending === request) {
                        pending = null;
                        refresh.disabled = false;
                    }
                }
            };

            refreshProductLayoutPreview = load;
            product.addEventListener('change', () => {
                pending?.abort();
                pending = null;
                requested = null;
                fragments.clear();
                const selected = product.value !== '';
                refresh.hidden = !selected;
                status.hidden = !selected;
                address.textContent = product.selectedOptions[0]?.dataset.address || defaultAddress;
                render();
            });
            refresh.addEventListener('click', () => load(true));
        }


        /*
        |--------------------------------------------------------------------------
        | Normalize
        |--------------------------------------------------------------------------
        */

        function normalizeRows()
        {
            rows =
                Array.isArray(
                    rows
                )
                    ? rows
                    : [];


            rows.forEach(
                function (row) {

                    row.id ??=
                        generateRowId();


                    row.region =
                        row.region === 'after_order'
                            ? 'after_order'
                            : 'before_order';


                    row.columns ??=
                        [];


                    row.columns.forEach(
                        function (column) {

                            column.id ??=
                                generateColumnId();


                            column.width =
                                safeColumnWidth(
                                    column.width
                                );


                            column.blocks ??=
                                [];


                            column.blocks.forEach(
                                normalizeBlock
                            );

                        }
                    );

                }
            );
        }


        function normalizeBlock(
            block
        )
        {
            block.id ??=
                generateBlockId();


            block.settings = {

                ...defaultSettings(
                    block.type
                ),

                ...(block.settings ?? {}),

            };


            block.settings.custom_id =
                String(
                    block.settings
                        .custom_id
                    ?? ''
                );


            if (
                block.type
                === 'accordion'
            ) {

                block.children ??=
                    [];


                block.children.forEach(
                    normalizeBlock
                );

            } else {

                delete block.children;

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Add Row
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll(
                '.add-row'
            )
            .forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            addRow(
                                layoutPresetWidths(this)
                            );

                        }
                    );

                }
            );


        document
            .querySelector(
                '.add-first-row'
            )
            ?.addEventListener(
                'click',
                function () {

                    addRow(
                        [12]
                    );

                }
            );


        function layoutPresetWidths(button)
        {
            return button.dataset.widths.split(',').map(Number);
        }

        function addRow(widths, destination = null)
        {
            const row = {

                id:
                    generateRowId(),


                region:
                    destination?.region ?? 'before_order',

                columns:
                    widths.map(
                        function (width) {

                            return {

                                id:
                                    generateColumnId(),

                                width:
                                    safeColumnWidth(
                                        width
                                    ),

                                blocks:
                                    [],

                            };

                        }
                    ),

            };


            const beforeIndex = rows.findIndex(existing => existing.id === destination?.beforeRowId);
            rows.splice(beforeIndex === -1 ? rows.length : beforeIndex, 0, row);


            selectedColumnId =
                row.columns[0]
                    ?.id
                ?? null;


            selectedAccordionId =
                null;


            render();
        }


        /*
        |--------------------------------------------------------------------------
        | Add Block
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll(
                '.add-block'
            )
            .forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            addBlock(
                                this.dataset
                                    .type
                            );

                        }
                    );

                }
            );


        function addBlock(type, destination = null)
        {
            const accordionId = destination ? destination.accordionId : selectedAccordionId;
            if (accordionId && type === 'accordion') {
                alert('Accordion cannot be placed inside another Accordion.');
                return;
            }
            if (!rows.length) {
                alert('Please add a Row first.');
                return;
            }

            const column = findColumn(destination?.columnId ?? selectedColumnId ?? getFirstColumnId());
            if (!column) {
                alert('Please select a Column.');
                return;
            }

            const accordion = accordionId ? findBlockLocation(accordionId) : null;
            const useAccordion = accordion?.block.type === 'accordion' && accordion.column === column;
            if (destination && accordionId && !useAccordion) return;
            const blocks = useAccordion ? (accordion.block.children ??= []) : column.blocks;
            const block = {id: generateBlockId(), type, settings: defaultSettings(type)};
            if (type === 'accordion') block.children = [];

            blocks.splice(destination?.index ?? blocks.length, 0, block);
            selectedColumnId = column.id;
            selectedAccordionId = useAccordion ? accordionId : null;
            render();
            if (!destination) openEditor(block.id);
        }

        function bindBuilderPaletteDrag()
        {
            const line = document.createElement('div');
            line.className = 'component-palette-drop-line';
            line.hidden = true;
            line.setAttribute('aria-hidden', 'true');
            document.body.append(line);
            let draggedItem = null;

            const clearDrag = () => {
                draggedItem = null;
                line.hidden = true;
                stopDragAutoScroll();
            };

            document.querySelectorAll('.builder-sidebar .add-block[data-type], .builder-sidebar .add-row[data-widths]').forEach(button => {
                button.draggable = true;
                button.addEventListener('dragstart', event => {
                    if (!event.dataTransfer) return;
                    const type = button.dataset.type;
                    draggedItem = type ? {type} : {widths: layoutPresetWidths(button)};
                    event.dataTransfer.effectAllowed = 'copy';
                    event.dataTransfer.setData(
                        type ? 'application/x-layout-component' : 'application/x-layout-row',
                        type || button.dataset.widths
                    );
                    startDragAutoScroll(event);
                });
                button.addEventListener('dragend', clearDrag);
            });

            const componentDropPosition = event => {
                const target = event.target;
                if (!(target instanceof Element) || (!canvas.contains(target) && !afterOrderCanvas.contains(target))) return null;

                const shell = target.closest('.column-shell');
                const list = target.closest('.column-block-list, .accordion-block-list')
                    ?? shell?.querySelector(':scope > .column-block-list');
                if (!shell || !list) return null;

                const accordionId = list.dataset.accordionId ?? null;
                if (accordionId && draggedItem.type === 'accordion') return null;

                const blocks = Array.from(list.children)
                    .filter(child => child.classList.contains('builder-block'))
                    .map(child => child.getBoundingClientRect());
                const nextIndex = blocks.findIndex(rect => event.clientY < rect.top + rect.height / 2);
                const index = nextIndex === -1 ? blocks.length : nextIndex;
                const area = list.getBoundingClientRect();
                const previous = blocks[index - 1];
                const next = blocks[index];
                const y = previous && next ? (previous.bottom + next.top) / 2
                    : previous ? previous.bottom + 4
                    : next ? next.top - 4
                    : area.top + area.height / 2;
                return {columnId: shell.dataset.columnId, accordionId, index, area, y};
            };

            const previewPage = canvas.parentElement;
            const empty = document.getElementById('builder-empty');
            const orderForm = document.getElementById('preview-order-form');
            const rowDropPosition = event => {
                const target = event.target;
                if (!(target instanceof Element) || !previewPage.contains(target)) return null;

                const order = orderForm.getBoundingClientRect();
                const showOrder = order.height > 0;
                if (showOrder && event.clientY >= order.top && event.clientY < order.bottom) return null;

                const afterOrder = showOrder && event.clientY >= order.bottom;
                const rowCanvas = afterOrder ? afterOrderCanvas : canvas;
                const rowElements = Array.from(rowCanvas.children).filter(element => element.matches('.layout-row'));
                const bounds = rowElements.map(element => element.getBoundingClientRect());
                const nextIndex = bounds.findIndex(rect => event.clientY < rect.top + rect.height / 2);
                const index = nextIndex === -1 ? bounds.length : nextIndex;
                const previous = bounds[index - 1];
                const next = bounds[index];
                const emptyArea = empty.getBoundingClientRect();
                const area = canvas.getBoundingClientRect();
                const y = previous && next ? (previous.bottom + next.top) / 2
                    : previous ? previous.bottom + 8
                    : next ? next.top - 8
                    : afterOrder ? order.bottom + 8
                    : emptyArea.height ? emptyArea.top + emptyArea.height / 2
                    : area.top + 4;
                return {region: afterOrder ? 'after_order' : 'before_order', beforeRowId: rowElements[index]?.dataset.rowId, area, y};
            };

            const dropPosition = event => draggedItem.widths ? rowDropPosition(event) : componentDropPosition(event);

            document.addEventListener('dragover', event => {
                if (!draggedItem) return;
                const position = dropPosition(event);
                line.hidden = !position;
                if (!position) return;

                event.preventDefault();
                event.dataTransfer.dropEffect = 'copy';
                line.style.top = `${position.y}px`;
                line.style.left = `${position.area.left}px`;
                line.style.width = `${position.area.width}px`;
            });

            document.addEventListener('drop', event => {
                if (!draggedItem) return;
                const {type, widths} = draggedItem;
                const position = dropPosition(event);
                clearDrag();
                if (!position) return;

                event.preventDefault();
                if (widths) addRow(widths, position);
                else addBlock(type, position);
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Default Settings
        |--------------------------------------------------------------------------
        */

        function defaultSettings(
            type
        )
        {
            const base = {

                custom_id:
                    '',

                content_width:
                    100,

                alignment:
                    'left',

            };


            switch (type) {

                case 'heading':

                    return {

                        ...base,

                        tag:
                            'h2',

                    };


                case 'image_detail_pair':
                    return {...base, main_image_width: 65};

                case 'image_swatches':
                    return {...base, swatch_width: 106, swatch_gap: 10, swatch_columns: 0, swatch_mobile_columns: 0, swatch_label_position: 'bottom', swatch_open_modal: false};

                case 'image':

                    return {

                        ...base,

                        alignment:
                            'center',

                    };


                case 'multi_photo':

                    return {

                        ...base,

                        alignment:
                            'center',

                    };


                case 'accordion':

                    return {

                        ...base,

                        title:
                            'Accordion Title',

                        open_default:
                            true,

                    };


                case 'option_card_grid':

                    return {

                        ...base,

                        title:
                            'アタッチメント・加工・オプション',

                    };


                case 'spacer':

                    return {

                        ...base,

                        height:
                            30,

                    };


                default:

                    return {
                        ...base
                    };

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Render
        |--------------------------------------------------------------------------
        */

        function syncProductPreviewTree(container, draft)
        {
            // Detaching an iframe, even briefly, reloads its document.
            const key = element => {
                const {rowId, columnId, blockId, blockType, previewBlockId, accordionId} = element.dataset;
                return JSON.stringify([
                    element.tagName, element.classList[0],
                    rowId, columnId, blockId, blockType, previewBlockId, accordionId,
                ]);
            };
            const existing = new Map();
            for (const element of container.children) {
                const matches = existing.get(key(element)) ?? [];
                matches.push(element);
                existing.set(key(element), matches);
            }
            const pairs = Array.from(draft.children, next => [next, existing.get(key(next))?.shift()]);
            for (const unused of existing.values()) {
                unused.forEach(element => element.remove());
            }

            let cursor = container.firstElementChild;
            for (const [next, current] of pairs) {
                const element = current ?? next;
                if (element !== cursor) {
                    if (current && typeof container.moveBefore === 'function') container.moveBefore(element, cursor);
                    else container.insertBefore(element, cursor);
                }
                cursor = element.nextElementSibling;
                if (!current) continue;

                for (const attr of Array.from(current.attributes)) {
                    if (!next.hasAttribute(attr.name)) current.removeAttribute(attr.name);
                }
                for (const attr of next.attributes) {
                    if (current.getAttribute(attr.name) !== attr.value) current.setAttribute(attr.name, attr.value);
                }

                if (next.matches('.builder-component-preview')) {
                    const placeholder = current.querySelector(':scope > .builder-component-placeholder');
                    const markup = next.querySelector(':scope > .builder-component-placeholder')?.innerHTML;
                    if (placeholder && markup !== undefined && placeholder.innerHTML !== markup) placeholder.innerHTML = markup;
                } else if (next.querySelector('.builder-component-preview')) {
                    syncProductPreviewTree(current, next);
                } else if (current.innerHTML !== next.innerHTML) {
                    current.replaceChildren(...next.childNodes);
                }
            }
        }

        function render()
        {
            destroySortables();


            const beforeDraft = document.createDocumentFragment();
            const afterDraft = document.createDocumentFragment();


            const renderRow =
                function (row, targetCanvas) {

                    const rowElement =
                        document.createElement(
                            'div'
                        );


                    rowElement.className =
                        'layout-row';


                    rowElement.dataset.rowId =
                        row.id;


                    rowElement.dataset.region =
                        row.region;


                    rowElement.innerHTML = `

                        <div class="layout-row-toolbar">

                            <div class="row-drag-handle">
                                ☰ ROW
                            </div>


                            <label class="row-placement-control">
                                <span>Place</span>

                                <select
                                    class="row-placement"
                                    data-id="${escapeHtml(
                                        row.id
                                    )}"
                                >
                                    <option
                                        value="before_order"
                                        ${
                                            row.region
                                            === 'before_order'
                                                ? 'selected'
                                                : ''
                                        }
                                    >
                                        Before Order Form
                                    </option>

                                    <option
                                        value="after_order"
                                        ${
                                            row.region
                                            === 'after_order'
                                                ? 'selected'
                                                : ''
                                        }
                                    >
                                        After Order Form
                                    </option>
                                </select>
                            </label>


                            <div class="row-actions">

                                <button
                                    type="button"
                                    class="
                                        btn
                                        btn-sm
                                        btn-light
                                        duplicate-row
                                    "
                                    data-id="${escapeHtml(
                                        row.id
                                    )}"
                                >
                                    Copy Row
                                </button>


                                <button
                                    type="button"
                                    class="
                                        btn
                                        btn-sm
                                        btn-danger
                                        delete-row
                                    "
                                    data-id="${escapeHtml(
                                        row.id
                                    )}"
                                >
                                    Delete Row
                                </button>

                            </div>

                        </div>

                    `;


                    row.columns.forEach(
                        function (column) {

                            const columnElement =
                                document.createElement(
                                    'div'
                                );


                            const widthPercent =
                                (
                                    column.width
                                    /
                                    12
                                    *
                                    100
                                );


                            columnElement.className =
                                'layout-column';


                            columnElement.dataset.columnId =
                                column.id;


                            columnElement
                                .style
                                .setProperty(
                                    '--column-width',
                                    widthPercent + '%'
                                );


                            columnElement.innerHTML = `

                                <div
                                    class="
                                        column-shell
                                        ${
                                            selectedColumnId
                                            ===
                                            column.id

                                            ? 'selected-column'

                                            : ''
                                        }
                                    "
                                    data-column-id="${escapeHtml(
                                        column.id
                                    )}"
                                >

                                    <span class="column-width-label">

                                        ${columnWidthText(
                                            column.width
                                        )}

                                    </span>


                                    <div
                                        class="column-block-list"
                                        data-column-id="${escapeHtml(
                                            column.id
                                        )}"
                                    >

                                        ${column.blocks
                                            .map(
                                                renderBlock
                                            )
                                            .join('')
                                        }

                                    </div>


                                    <div class="column-drop-message">

                                        Click to select

                                        <br>

                                        then add components or drop one here

                                    </div>

                                </div>

                            `;


                            rowElement.appendChild(
                                columnElement
                            );

                        }
                    );


                    targetCanvas.appendChild(
                        rowElement
                    );

                };


            rows
                .filter(
                    row =>
                        row.region
                        !== 'after_order'
                )
                .forEach(
                    row =>
                        renderRow(
                            row,
                            beforeDraft
                        )
                );


            const afterOrderRows =
                rows.filter(
                    row =>
                        row.region
                        === 'after_order'
                );


            afterOrderRows.forEach(
                row =>
                    renderRow(
                        row,
                        afterDraft
                    )
            );

            if (document.getElementById('layout-preview-product')?.value) {
                syncProductPreviewTree(canvas, beforeDraft);
                syncProductPreviewTree(afterOrderCanvas, afterDraft);
            } else {
                canvas.replaceChildren(beforeDraft);
                afterOrderCanvas.replaceChildren(afterDraft);
            }


            afterOrderRegion.classList.toggle(
                'd-none',
                afterOrderRows.length === 0
            );


            document
                .getElementById(
                    'builder-empty'
                )
                .classList
                .toggle(
                    'd-none',
                    rows.length > 0
                );


            bindColumnSelection();

            bindAccordionSelection();

            bindRowButtons();

            bindBlockButtons();

            initializeSortables();
            refreshProductLayoutPreview();
        }


        /*
        |--------------------------------------------------------------------------
        | Render Block
        |--------------------------------------------------------------------------
        */

        function renderBlock(
            block
        )
        {
            const system =
                isSystemComponent(
                    block.type
                );


            const effectiveId =
                getEffectiveBlockId(
                    block
                );


            return `

                <div
                    class="builder-block"
                    data-block-id="${escapeHtml(
                        block.id
                    )}"
                    data-block-type="${escapeHtml(
                        block.type
                    )}"
                >

                    <div class="builder-block-inner">

                        <div class="builder-block-toolbar">

                            <div class="block-drag-handle">

                                ☰

                                ${escapeHtml(
                                    getBlockName(
                                        block.type
                                    )
                                )}


                                ${
                                    system

                                    ? `
                                        <span class="system-label">
                                            SYSTEM
                                        </span>
                                    `

                                    : ''
                                }


                                <span
                                    class="block-effective-id-label"
                                >
                                    #${escapeHtml(
                                        effectiveId
                                    )}
                                </span>

                            </div>


                            <div class="block-actions">

                                <button
                                    type="button"
                                    class="btn btn-sm btn-light edit-block"
                                    data-id="${escapeHtml(
                                        block.id
                                    )}"
                                >
                                    Edit
                                </button>


                                <button
                                    type="button"
                                    class="btn btn-sm btn-light duplicate-block"
                                    data-id="${escapeHtml(
                                        block.id
                                    )}"
                                >
                                    Copy
                                </button>


                                <button
                                    type="button"
                                    class="btn btn-sm btn-danger delete-component"
                                    data-id="${escapeHtml(
                                        block.id
                                    )}"
                                >
                                    Delete
                                </button>

                            </div>

                        </div>


                        ${block.type === 'accordion' ? previewBlock(block) : `
                            <div class="builder-component-preview" data-preview-block-id="${escapeHtml(block.id)}">
                                <div class="builder-component-placeholder">${previewBlock(block)}</div>
                            </div>
                        `}

                    </div>

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Content Wrapper
        |--------------------------------------------------------------------------
        */

        function contentWrapper(
            block,
            html
        )
        {
            const alignment =
                safeAlignment(
                    block.settings
                        ?.alignment
                );


            const width =
                safeContentWidth(
                    block.settings
                        ?.content_width
                );


            const effectiveId =
                getEffectiveBlockId(
                    block
                );


            let justify =
                'flex-start';


            if (
                alignment
                === 'center'
            ) {

                justify =
                    'center';

            }


            if (
                alignment
                === 'right'
            ) {

                justify =
                    'flex-end';

            }


            return `

                <div
                    id="${escapeHtml(
                        effectiveId
                    )}"
                    class="sim-content-position"
                    style="
                        justify-content:${justify};
                    "
                >

                    <div
                        class="sim-content-box"
                        style="
                            width:${width}%;
                            text-align:${alignment};
                        "
                    >

                        ${html}

                    </div>

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Preview Blocks
        |--------------------------------------------------------------------------
        */

        function previewBlock(
            block
        )
        {
            switch (
                block.type
            ) {

                case 'product_header':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-product-header">

                                <h1>
                                    オリジナルラバーストラップ（2026年版）
                                </h1>

                                <div class="sim-social">

                                    <span>
                                        シェアする
                                    </span>

                                    <span>
                                        X
                                    </span>

                                    <span>
                                        Facebook
                                    </span>

                                    <span class="ml-auto">
                                        更新日：2026年8月3日
                                    </span>

                                </div>

                            </div>

                        `
                    );


                case 'product_gallery':

                    return contentWrapper(
                        block,
                        `

                            <div>

                                <div class="sim-gallery-main">
                                    🖼
                                </div>

                                <div class="sim-gallery-thumbs">

                                    <div class="sim-gallery-thumb">
                                        🖼
                                    </div>

                                    <div class="sim-gallery-thumb">
                                        🖼
                                    </div>

                                </div>

                            </div>

                        `
                    );


                case 'product_details':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-product-details">

                                <div class="sim-price-box">
                                    参考単価：1個480円～
                                </div>

                                <div class="sim-price-box">
                                    100個合計金額：48,000円
                                </div>

                                <div class="sim-price-box">
                                    出荷目安（通常納期）：09月14日(月)
                                </div>

                                <small>
                                    ※出荷目安は本日原稿が確定した場合の日付です。
                                </small>

                                <div class="sim-red-heading">

                                    業界最速・最安級！
                                    自社生産だからできる高品質ラバスト製作

                                </div>

                            </div>

                        `
                    );


                case 'heading':

                    const tag =
                        safeHeadingTag(
                            block.settings
                                ?.tag
                        );


                    return contentWrapper(
                        block,
                        `

                            <${tag} style="background:#f3f3f3;color:#000;text-align:center;border:0;border-bottom:3px solid #ff8000;padding:5px 10px!important;font-size:18px;font-weight:700;line-height:1.5;">
                                Heading Title
                            </${tag}>

                        `
                    );


                case 'head_section':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-head-section">
                                Head Section
                            </div>

                        `
                    );


                case 'head_sub_section':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-head-sub-section">
                                Head Sub Section
                            </div>

                        `
                    );


                case 'rich_text':

                    return contentWrapper(
                        block,
                        `

                            <div>
                                商品についての説明文がここに表示されます。
                                <br>
                                Productごとに内容を管理できます。
                            </div>

                        `
                    );


                case 'image_swatches': {
                    const width = Math.max(48, Math.min(600, Number(block.settings?.swatch_width ?? 106))) || 106;
                    const gap = Math.max(0, Math.min(48, Number(block.settings?.swatch_gap ?? 10))) || 0;
                    const columns = [1, 2, 3, 4, 5, 6, 7, 8].includes(Number(block.settings?.swatch_columns)) ? Number(block.settings.swatch_columns) : 0;
                    const mobileColumns = [1, 2, 3, 4].includes(Number(block.settings?.swatch_mobile_columns)) ? Number(block.settings.swatch_mobile_columns) : 0;
                    const labelPosition = block.settings?.swatch_label_position === 'top' ? 'top' : 'bottom';
                    const openModal = block.settings?.swatch_open_modal === true || block.settings?.swatch_open_modal === 1 || block.settings?.swatch_open_modal === '1';
                    const limitWidth = [true, 1, '1'].includes(block.settings?.swatch_limit_column_width);
                    const classes = `image-swatches${columns ? ' image-swatches--columns' : ''}${mobileColumns ? ' image-swatches--mobile-columns' : ''}${limitWidth ? ' image-swatches--limited-columns' : ''}`;
                    const gridStyle = `${columns ? `--image-swatch-columns:${columns};` : ''}${mobileColumns ? `--image-swatch-mobile-columns:${mobileColumns};` : ''}`;
                    return contentWrapper(block, `
                        <div class="${classes}" style="--image-swatch-width:${width}px;--image-swatch-gap:${gap}px;${gridStyle}">
                            ${['First sample', 'Second sample'].map((label, index) => `
                                <figure class="image-swatches__item">
                                    ${labelPosition === 'top' ? `<div class="image-swatches__label">${label}</div>` : ''}
                                    <span class="image-swatches__placeholder">Image</span>
                                    ${openModal && ![false, 0, '0'].includes(block.settings?.swatch_show_zoom_hint) ? `<small class="image-swatches__zoom-hint">${escapeHtml(block.settings?.swatch_zoom_hint_text || 'Click to enlarge')}</small>` : ''}
                                    ${labelPosition === 'bottom' ? `<div class="image-swatches__label">${label}</div>` : ''}
                                    <figcaption class="image-swatches__caption">Sample caption ${index + 1}</figcaption>
                                </figure>
                            `).join('')}
                        </div>
                    `);
                }

                case 'image_detail_pair': {
                    const width = Number(block.settings?.main_image_width ?? 65);
                    const mainWidth = [50, 60, 65, 70, 75].includes(width) ? width : 65;
                    return contentWrapper(block, `
                        <div class="image-detail-pair" style="--image-detail-main:${mainWidth}fr;--image-detail-secondary:${100 - mainWidth}fr">
                            <div class="image-detail-pair__panel"><span class="image-detail-pair__placeholder">Main image</span></div>
                            <div class="image-detail-pair__panel"><span class="image-detail-pair__placeholder">Detail image</span></div>
                        </div>
                    `);
                }

                case 'image':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-image-placeholder">

                                <div class="sim-image-icon">
                                    🖼
                                </div>

                                <div>
                                    Image
                                </div>

                            </div>

                        `
                    );


                case 'step_information':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-step-information">

                                <div class="sim-step-image">
                                    STEP IMAGE
                                </div>

                                <div class="sim-step-text">

                                    <h4>
                                        Step Information
                                    </h4>

                                    <p>
                                        Upload a step image and enter the complete step description in one rich-text editor.
                                    </p>

                                    <p>
                                        You can use headings, paragraphs, lists and links in the text area.
                                    </p>

                                </div>

                            </div>

                        `
                    );


                case 'multi_photo':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-multi-photo">

                                <div class="sim-multi-photo-grid">

                                    <div class="sim-multi-photo-item">
                                        PHOTO 1
                                    </div>

                                    <div class="sim-multi-photo-item">
                                        PHOTO 2
                                    </div>

                                </div>

                                <div class="sim-multi-photo-caption">
                                    Click a photo to view it larger
                                </div>

                            </div>

                        `
                    );


                case 'youtube':
                    return contentWrapper(block, `<div class="sim-youtube-direct">${isProductDataBuilder ? '<div class="sim-youtube-title">YouTube Title</div>' : ''}<div class="sim-youtube-preview"><span class="sim-youtube-play">▶</span></div><div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">${['7営業日OK','安心安全材料','自社生産','10個OK'].map(label=>`<span style="padding:6px 10px;background:#58aede;color:#fff;border-radius:2px;font-size:12px;">${label}</span>`).join('')}</div></div>`);

                case 'related_blogs':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-accordion">

                                <div class="sim-accordion-header">
                                    関連記事
                                </div>


                                <div class="sim-accordion-body">

                                    <div class="sim-related-blog-item">
                                        <div class="sim-related-blog-image">🖼</div>
                                        <div>ラバーストラップを安く作るコツ</div>
                                    </div>

                                    <div class="sim-related-blog-item mb-0">
                                        <div class="sim-related-blog-image">🖼</div>
                                        <div>データトレースサービスとは？</div>
                                    </div>

                                </div>

                            </div>

                        `
                    );


                case 'guide_main':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-guide-main-grid">

                                <div class="sim-guide-main-card">
                                    <div class="sim-guide-main-icon"></div>
                                    <strong>Guide Main Item</strong>
                                    <small>Configured in Guide Main settings</small>
                                </div>

                                <div class="sim-guide-main-card">
                                    <div class="sim-guide-main-icon"></div>
                                    <strong>Guide Main Item</strong>
                                    <small>Configured in Guide Main settings</small>
                                </div>

                                <div class="sim-guide-main-card">
                                    <div class="sim-guide-main-icon"></div>
                                    <strong>Guide Main Item</strong>
                                    <small>Configured in Guide Main settings</small>
                                </div>

                            </div>

                        `
                    );


                case 'button':
                    return contentWrapper(block, '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;"><div style="padding:12px;background:#ff9900;color:#fff;border-radius:6px;text-align:center;font-size:24px;font-weight:bold;">ご注文</div><div style="padding:12px;background:#293f50;color:#fff;border-radius:6px;text-align:center;font-size:24px;font-weight:bold;">見積書作成</div><div style="padding:24px 16px;border:1px solid #ddd;box-shadow:0 3px 10px #0003;border-radius:6px;background:#fff;">↓ Download template</div><div style="padding:24px 16px;border:1px solid #ddd;box-shadow:0 3px 10px #0003;border-radius:6px;background:#fff;">▤ Data creation guide</div></div><small>Configure buttons per row, colors, icons, links and downloadable files in Product Content.</small>');

                case 'template_button':

                    return contentWrapper(
                        block,
                        `

                            <button
                                type="button"
                                class="btn btn-primary"
                            >
                                Download Template
                            </button>

                        `
                    );


                /*
                |--------------------------------------------------------------------------
                | NEW - Text Link
                |--------------------------------------------------------------------------
                */

                case 'text_link':

                    return contentWrapper(
                        block,
                        `

                            <a
                                href="#"
                                class="sim-text-link"
                                onclick="return false;"
                            >

                                <span>
                                    Text Link Example
                                </span>

                                <span>
                                    →
                                </span>

                            </a>

                        `
                    );


                /*
                |--------------------------------------------------------------------------
                | NEW - Custom Table
                |--------------------------------------------------------------------------
                */

                case 'custom_table':

                    return contentWrapper(
                        block,
                        `

                            <div>

                                <div class="sim-custom-table-title">
                                    Custom Table
                                </div>

                                <div class="table-responsive">

                                    <table class="sim-table">

                                        <thead>

                                            <tr>

                                                <th>
                                                    Column 1
                                                </th>

                                                <th>
                                                    Column 2
                                                </th>

                                                <th>
                                                    Column 3
                                                </th>

                                            </tr>

                                        </thead>


                                        <tbody>

                                            <tr>

                                                <td>
                                                    Data 1
                                                </td>

                                                <td>
                                                    Data 2
                                                </td>

                                                <td>
                                                    Data 3
                                                </td>

                                            </tr>


                                            <tr>

                                                <td>
                                                    Data 4
                                                </td>

                                                <td>
                                                    Data 5
                                                </td>

                                                <td>
                                                    Data 6
                                                </td>

                                            </tr>

                                        </tbody>

                                    </table>

                                </div>

                            </div>

                        `
                    );


                case 'info_card':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-info-card">

                                <div class="sim-info-image">
                                    🖼
                                </div>

                                <div class="sim-info-content">

                                    <strong>
                                        Info Card Title
                                    </strong>

                                    <p class="mt-2 mb-2">
                                        商品の説明がここに表示されます。
                                    </p>

                                    <span class="text-primary">
                                        詳細はこちら
                                    </span>

                                </div>

                            </div>

                        `
                    );


                case 'faq':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-product-faq">

                                <div class="sim-product-faq-item">

                                    <p>
                                        <span class="sim-product-faq-question-label">Q1.</span>
                                        Product FAQ question
                                    </p>

                                    <p>
                                        <span class="sim-product-faq-answer-label">A1.</span>
                                        Product FAQ answer
                                    </p>

                                </div>

                                <div class="sim-product-faq-item">

                                    <p>
                                        <span class="sim-product-faq-question-label">Q2.</span>
                                        Another question
                                    </p>

                                    <p>
                                        <span class="sim-product-faq-answer-label">A2.</span>
                                        Another answer
                                    </p>

                                </div>

                                <div class="sim-product-faq-link">
                                    Product FAQ page
                                </div>

                            </div>

                        `
                    );


                case 'review':

                    return contentWrapper(
                        block,
                        `

                            <div class="sim-product-review">

                                <div class="sim-product-review-entry">
                                    <span class="sim-product-review-icon">●</span>
                                    <div class="sim-product-review-card">
                                        <div class="sim-product-review-meta">
                                            お客様対応: <span>★★★★★</span>
                                            製品の満足度: <span>★★★★☆</span>
                                            営業担当： 担当者
                                        </div>
                                        <small>製品： Product Type</small>
                                    </div>
                                </div>

                                <div class="sim-product-review-entry">
                                    <span class="sim-product-review-icon">●</span>
                                    <div class="sim-product-review-card">
                                        <div class="sim-product-review-meta">
                                            お客様対応: <span>★★★★★</span>
                                            製品の満足度: <span>★★★★★</span>
                                            営業担当： 担当者
                                        </div>
                                        <small>製品： Product Type</small>
                                    </div>
                                </div>

                                <div class="sim-product-review-link">
                                    レビュー一覧ページへ
                                </div>

                            </div>

                        `
                    );


                case 'accordion':

                    return contentWrapper(
                        block,
                        accordionPreview(
                            block
                        )
                    );


                case 'option_card_grid':

                    return contentWrapper(
                        block,
                        optionCardGridPreview(
                            block
                        )
                    );


                case 'product_anatomy':
                    return contentWrapper(block, '<div style="display:grid;grid-template-columns:22.5% 27.5% 27.5% 22.5%;align-items:center;background:white;"><div><strong>Attachment</strong><p>Image callout</p><strong>Base layer</strong></div><img src="/images/product-anatomy-example/210-L.webp" style="width:100%" alt="Front"><img src="/images/product-anatomy-example/210-R.webp" style="width:100%" alt="Back"><div><strong>Back printing</strong><p>Image callout</p></div></div><small>Configure images and callouts in Content. Drag points in Live Preview.</small>');

                case 'gallery_showcase':
                    return contentWrapper(block, `<h3>Gallery Showcase</h3><p>Selected gallery images with tag filters.</p><div style="display:flex;gap:8px;margin-bottom:12px">${['Individual','Company','Red','Blue'].map(t=>`<span style="background:#e49e00;color:#fff;padding:4px 12px;border-radius:20px">${t}</span>`).join('')}</div><div style="display:grid;grid-template-columns:repeat(${Number(block.settings?.showcase?.columns)||3},minmax(0,1fr));gap:16px">${[1,2,3].map(n=>`<div><div style="background:#ff8000;color:white;text-align:center;border-radius:4px">Example ${n}</div><div style="aspect-ratio:1;background:#f5f5f5;border:1px solid #ddd;display:grid;place-items:center">Gallery image ${n}</div><small style="color:blue">Click to enlarge</small></div>`).join('')}</div>`);

                case 'product_features':
                    return contentWrapper(block, '<div style="display:flex;align-items:center;gap:16px;margin-bottom:8px"><span style="color:#f7df00;font-size:48px;font-weight:bold">1</span><strong>Feature title</strong></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:16px"><div style="display:grid;place-items:center;aspect-ratio:3/2;background:#f1f3f5">Feature image</div><p>Feature description</p></div>');

                case 'usage_examples':
                    return contentWrapper(block, `<strong>利用事例</strong><p>商品の利用事例をご紹介します。</p><div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px;">${[1,2].map(n=>`<div style="border:1px solid #ddd;padding:12px;background:#fff;"><div style="aspect-ratio:1;background:#f1f3f5;display:grid;place-items:center;">Example image ${n}</div><small style="color:blue;">クリックすると拡大します</small><div style="text-align:right;font-size:10px;">2026年6月12日</div><strong>Example title ${n}</strong><p>Example description</p></div>`).join('')}</div><small>Configure images, dates and descriptions in Product Content.</small>`);

                case 'x_posts': {
                    const columns = [1,2,3].includes(Number(block.settings?.x_columns)) ? Number(block.settings.x_columns) : 2;
                    const dark = block.settings?.x_theme === 'dark';
                    return contentWrapper(block, `<div style="display:grid;grid-template-columns:repeat(${columns},minmax(0,1fr));gap:16px;">${Array.from({length:columns},(_,i)=>`<div style="border:1px solid #cfd9de;border-radius:16px;padding:16px;background:${dark?'#15202b':'#fff'};color:${dark?'#fff':'#111'};"><strong>𝕏 Customer post ${i+1}</strong><p>Post text and photos are loaded from X.</p><div style="height:100px;background:${dark?'#253341':'#eff3f4'};border-radius:12px;"></div></div>`).join('')}</div><small>Example only. Add post URLs in Product Content.</small>`);
                }

                case 'faq_accordion':
                    return contentWrapper(block, `<p><strong style="color:#538dd5">Q &nbsp; Example question</strong></p>
                        <p><strong style="color:#eb8018">A &nbsp; Short answer</strong> …詳細表示</p>`);

                case 'custom_faq': {
                    const icons = @json(\App\Support\CustomFaqContent::icons());
                    return contentWrapper(block, `<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;">${[['cart','ご注文・お見積りについて'],['gem','仕様・品質について'],['pen','Q. データ作成について'],['monitor','完成図シミュレーターについて'],['calendar','納期について'],['card','お支払いについて']].map(([icon,title])=>`<div style="display:flex;align-items:center;gap:10px;border:3px solid #eee;padding:12px;min-height:68px;background:#fff;"><span style="display:inline-flex;flex:none;width:24px;height:24px;">${icons[icon].svg}</span><span>${title}</span></div>`).join('')}</div><small>Configure FAQ titles, icons and links in Product Content.</small>`);
                }

                case 'product_catalog':
                    return contentWrapper(block, `<div style="border:1px solid #ddd;border-radius:12px;padding:16px;background:#f9fafc;text-align:center;"><strong>ボタンをクリックして表示する商品を切り替えることができます。</strong><div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">${['定番＆おすすめ','新商品','キーホルダー','実用品'].map(label=>`<span style="flex:1;padding:8px;border:1px solid #ddd;border-radius:24px;background:white;">${label}</span>`).join('')}</div></div><div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-top:20px;">${[1,2,3].map(n=>`<div style="padding:10px;border:1px solid #ddd;"><div style="aspect-ratio:1;border:1px solid #ff8000;display:grid;place-items:center;background:#fff;">Product ${n}</div><strong>Product title</strong><div>1個<span style="color:red;">168</span>円（税込）〜</div><div>最短（6営業日）</div><mark>新商品！</mark></div>`).join('')}</div><small>Configure categories and product cards in Product Content.</small>`);

                case 'attachment_gallery':
                    return contentWrapper(block, `<strong>アタッチメント</strong><p>写真をクリックすると拡大写真と詳細説明を確認頂けます。</p>
                        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;text-align:center;">
                        ${[1,2,3].map(n=>`<div><div style="padding:25px 5px;border:1px solid #ddd;background:#fff;">🔗<br>Attachment ${n}</div><small>+0円<br>クリックすると拡大します</small></div>`).join('')}</div>
                        <div class="text-center mt-2"><span class="btn btn-light btn-sm">もっと見る</span></div>
                        <small>Example only. Configure images, prices and details in Product Content.</small>`);

                case 'price_matrix':
                    return contentWrapper(block, `
                        <div><strong>納期</strong><p>◉ 10営業日　○ 6営業日</p>
                        <strong>印刷面</strong><p>◉ 片面印刷　○ 両面印刷</p>
                        <strong>数量・サイズ別価格表</strong>
                        <table class="sim-table"><tr><th>数量</th><th>50×50mm以内</th><th>75×75mm以内</th><th>100×100mm以内</th></tr>
                        <tr><td>1</td><td>990</td><td>1089</td><td>1188</td></tr><tr><td>5</td><td>411</td><td>455</td><td>569</td></tr></table>
                        <small>Example only. Configure options and prices in Product Content.</small></div>`);

                case 'price_accordion':

                    return contentWrapper(
                        block,
                        simpleSystemAccordion(
                            '価格・制作料金について',
                            `

                                <table class="sim-table">

                                    <tr>

                                        <th>
                                            数量
                                        </th>

                                        <th>
                                            100
                                        </th>

                                        <th>
                                            200
                                        </th>

                                    </tr>


                                    <tr>

                                        <td>
                                            3mm
                                        </td>

                                        <td>
                                            ¥48,000
                                        </td>

                                        <td>
                                            ¥78,600
                                        </td>

                                    </tr>

                                </table>

                            `
                        )
                    );


                case 'shipping_schedule':

                    return contentWrapper(
                        block,
                        simpleSystemAccordion(
                            '納期について',
                            `

                                <div class="alert alert-light border mb-0">

                                    通常納期

                                    <strong>
                                        10営業日後出荷
                                    </strong>

                                </div>

                            `
                        )
                    );


                case 'production_schedule':

                    return contentWrapper(
                        block,
                        simpleSystemAccordion(
                            '制作について',
                            `

                                <div class="alert alert-light border mb-0">

                                    Production Schedule

                                </div>

                            `
                        )
                    );


                case 'divider':

                    return contentWrapper(
                        block,
                        '<hr>'
                    );


                case 'spacer':

                    return contentWrapper(
                        block,
                        `

                            <div
                                class="sim-spacer"
                                style="
                                    height:
                                    ${safeSpacerHeight(
                                        block.settings
                                            ?.height
                                    )}px;
                                "
                            ></div>

                        `
                    );


                default:

                    return contentWrapper(
                        block,
                        `

                            <div class="alert alert-light border">

                                ${escapeHtml(
                                    block.type
                                )}

                            </div>

                        `
                    );

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Accordion Preview
        |--------------------------------------------------------------------------
        */

        function accordionPreview(
            block
        )
        {
            return `

                <div class="sim-accordion">

                    <div class="sim-accordion-header builder-component-preview" data-preview-block-id="${escapeHtml(block.id)}">

                        <div class="builder-component-placeholder">${escapeHtml(
                            block.settings
                                ?.title
                            ?? 'Accordion Title'
                        )}</div>

                    </div>


                    <div class="sim-accordion-body">

                        <div
                            class="
                                accordion-block-list
                                ${
                                    selectedAccordionId
                                    ===
                                    block.id

                                    ? 'selected-accordion'

                                    : ''
                                }
                            "
                            data-accordion-id="${escapeHtml(
                                block.id
                            )}"
                        >

                            ${(
                                block.children
                                ?? []
                            )
                            .map(
                                renderBlock
                            )
                            .join('')}


                            ${
                                (
                                    block.children
                                    ?? []
                                ).length === 0

                                ? `

                                    <div class="accordion-drop-message">

                                        Click here then choose a Component

                                        <br>

                                        or drag Components into this Accordion

                                    </div>

                                `

                                : ''
                            }

                        </div>

                    </div>

                </div>

            `;
        }


        function optionCardGridPreview(
            block
        )
        {
            const blockId =
                escapeHtml(
                    block.id
                );

            const title =
                escapeHtml(
                    block.settings
                        ?.title
                    ?? 'アタッチメント・加工・オプション'
                );

            return `
                <div class="sim-option-card-grid" id="sim-opt-${blockId}">
                    <div class="sim-option-header">
                        <span>🗂</span>
                        <span>${title}</span>
                    </div>

                    <div class="sim-tab-menu">
                        <button
                            type="button"
                            class="sim-tab-link active"
                            data-tab-target="sim-tab1-${blockId}"
                            onclick="
                                const p = this.closest('.sim-option-card-grid');
                                p.querySelectorAll('.sim-tab-link').forEach(b => b.classList.remove('active'));
                                this.classList.add('active');
                                p.querySelectorAll('.sim-tab-content').forEach(c => c.style.display = 'none');
                                p.querySelector('#' + this.dataset.tabTarget).style.display = 'block';
                            "
                        >
                            アタッチメント
                        </button>
                        <button
                            type="button"
                            class="sim-tab-link"
                            data-tab-target="sim-tab2-${blockId}"
                            onclick="
                                const p = this.closest('.sim-option-card-grid');
                                p.querySelectorAll('.sim-tab-link').forEach(b => b.classList.remove('active'));
                                this.classList.add('active');
                                p.querySelectorAll('.sim-tab-content').forEach(c => c.style.display = 'none');
                                p.querySelector('#' + this.dataset.tabTarget).style.display = 'block';
                            "
                        >
                            加工方法
                        </button>
                        <button
                            type="button"
                            class="sim-tab-link"
                            data-tab-target="sim-tab3-${blockId}"
                            onclick="
                                const p = this.closest('.sim-option-card-grid');
                                p.querySelectorAll('.sim-tab-link').forEach(b => b.classList.remove('active'));
                                this.classList.add('active');
                                p.querySelectorAll('.sim-tab-content').forEach(c => c.style.display = 'none');
                                p.querySelector('#' + this.dataset.tabTarget).style.display = 'block';
                            "
                        >
                            オプション
                        </button>
                    </div>

                    <div id="sim-tab1-${blockId}" class="sim-tab-content" style="display: block;">
                        <div class="sim-parts-grid">
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part1.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge">+0円</span></div>
                                <div class="sim-part-title">通常松葉+カニカン</div>
                            </div>
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part2.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge">+0円</span></div>
                                <div class="sim-part-title">ゴム松葉+カニカン</div>
                            </div>
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part14.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge">+0円</span></div>
                                <div class="sim-part-title">ボールチェーン銀</div>
                            </div>
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part3.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge badge-extra">+11円</span></div>
                                <div class="sim-part-title">スマホプラグ</div>
                            </div>
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part9.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge badge-extra">+11円</span></div>
                                <div class="sim-part-title">ボールチェーン黄</div>
                            </div>
                            <div class="sim-part-card">
                                <img src="/products/images/HM_part10.webp" class="sim-part-img" onerror="this.style.opacity=0.3">
                                <div><span class="sim-part-badge badge-extra">+11円</span></div>
                                <div class="sim-part-title">ボールチェーン赤</div>
                            </div>
                        </div>
                    </div>

                    <div id="sim-tab2-${blockId}" class="sim-tab-content" style="display: none;">
                        <div class="sim-features-grid">
                            <div class="sim-feature-card">
                                <img src="/products/images/rubberstrap/v2/rubber_guide02.webp" onerror="this.style.opacity=0.3">
                                <div class="sim-feature-card-body">
                                    <div class="sim-feature-card-desc">キャラクターに最適なぷっくり凹凸タイプやフラットタイプが選べます。</div>
                                    <span class="sim-feature-card-link">詳細はこちら →</span>
                                </div>
                            </div>
                            <div class="sim-feature-card">
                                <img src="/products/images/rubberstrap/v2/rubber_guide07.webp" onerror="this.style.opacity=0.3">
                                <div class="sim-feature-card-body">
                                    <div class="sim-feature-card-desc">曲面加工や貼り合わせ半立体などの特殊加工もご用意！</div>
                                    <span class="sim-feature-card-link">詳細はこちら →</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="sim-tab3-${blockId}" class="sim-tab-content" style="display: none;">
                        <div class="sim-features-grid">
                            <div class="sim-feature-card">
                                <img src="/products/images/rubberstrap/v2/rubber_strap_protect.webp" onerror="this.style.opacity=0.3">
                                <div class="sim-feature-card-body">
                                    <div class="sim-feature-card-desc">業界唯一の汚れ防止加工オプションをご用意！</div>
                                    <span class="sim-feature-card-link">詳細はこちら →</span>
                                </div>
                            </div>
                            <div class="sim-feature-card">
                                <img src="/products/images/rubberstrap/v2/rubberstrap_special.webp" onerror="this.style.opacity=0.3">
                                <div class="sim-feature-card-body">
                                    <div class="sim-feature-card-desc">金銀、蓄光、ラメ、蛍光、半透明素材の5種特殊素材！</div>
                                    <span class="sim-feature-card-link">詳細はこちら →</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }


        function simpleSystemAccordion(
            title,
            body
        )
        {
            return `

                <div class="sim-accordion">

                    <div class="sim-accordion-header">
                        ${escapeHtml(title)}
                    </div>

                    <div class="sim-accordion-body">
                        ${body}
                    </div>

                </div>

            `;
        }


        /*
        |--------------------------------------------------------------------------
        | Column Selection
        |--------------------------------------------------------------------------
        */

        const boundPreviewSelections = new WeakSet();

        function bindColumnSelection()
        {
            document
                .querySelectorAll(
                    '.column-shell'
                )
                .forEach(
                    function (element) {
                        if (boundPreviewSelections.has(element)) return;
                        boundPreviewSelections.add(element);

                        element.addEventListener(
                            'click',
                            function (event) {

                                if (
                                    event.target.closest(
                                        '.builder-block'
                                    )
                                ) {

                                    return;

                                }


                                selectedColumnId =
                                    this.dataset
                                        .columnId;


                                selectedAccordionId =
                                    null;


                                render();

                            }
                        );

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Accordion Selection
        |--------------------------------------------------------------------------
        */

        function bindAccordionSelection()
        {
            document
                .querySelectorAll(
                    '.accordion-block-list'
                )
                .forEach(
                    function (element) {
                        if (boundPreviewSelections.has(element)) return;
                        boundPreviewSelections.add(element);

                        element.addEventListener(
                            'click',
                            function (event) {

                                const clickedBlock =
                                    event.target.closest(
                                        '.builder-block'
                                    );


                                /*
                                 * The accordion list is itself rendered
                                 * inside the accordion's .builder-block.
                                 * Allow clicks on that owning block/list,
                                 * but ignore clicks on nested components.
                                 */
                                if (
                                    clickedBlock
                                    &&
                                    clickedBlock.dataset
                                        .blockId
                                    !==
                                    this.dataset
                                        .accordionId
                                ) {

                                    return;

                                }


                                event.stopPropagation();


                                selectedAccordionId =
                                    this.dataset
                                        .accordionId;


                                const location =
                                    findBlockLocation(
                                        selectedAccordionId
                                    );


                                if (
                                    location
                                        ?.column
                                        ?.id
                                ) {

                                    selectedColumnId =
                                        location
                                            .column
                                            .id;

                                }


                                render();

                            }
                        );

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Row Buttons
        |--------------------------------------------------------------------------
        */

        function bindRowButtons()
        {
            document
                .querySelectorAll(
                    '.row-placement'
                )
                .forEach(
                    function (select) {

                        select.onchange =
                            function (event) {

                                event.stopPropagation();


                                const row =
                                    rows.find(
                                        item =>
                                            item.id
                                            ===
                                            this.dataset
                                                .id
                                    );


                                if (!row) {

                                    return;

                                }


                                row.region =
                                    this.value
                                    === 'after_order'
                                        ? 'after_order'
                                        : 'before_order';


                                render();

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.delete-row'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function (event) {

                                event.stopPropagation();


                                const id =
                                    this.dataset
                                        .id;


                                if (
                                    !confirm(
                                        'Delete this Row?'
                                    )
                                ) {

                                    return;

                                }


                                rows =
                                    rows.filter(
                                        row =>
                                            row.id
                                            !==
                                            id
                                    );


                                selectedColumnId =
                                    getFirstColumnId();


                                selectedAccordionId =
                                    null;


                                render();

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.duplicate-row'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function (event) {

                                event.stopPropagation();


                                const id =
                                    this.dataset
                                        .id;


                                const index =
                                    rows.findIndex(
                                        row =>
                                            row.id
                                            ===
                                            id
                                    );


                                if (
                                    index === -1
                                ) {

                                    return;

                                }


                                const copy =
                                    deepClone(
                                        rows[
                                            index
                                        ]
                                    );


                                regenerateRowIds(
                                    copy
                                );


                                rows.splice(
                                    index + 1,
                                    0,
                                    copy
                                );


                                selectedColumnId =
                                    copy.columns[0]
                                        ?.id
                                    ?? null;


                                selectedAccordionId =
                                    null;


                                render();

                            };

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Block Buttons
        |--------------------------------------------------------------------------
        */

        function bindBlockButtons()
        {
            document
                .querySelectorAll(
                    '.edit-block'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function (event) {

                                event.stopPropagation();


                                openEditor(
                                    this.dataset
                                        .id
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.duplicate-block'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function (event) {

                                event.stopPropagation();


                                duplicateBlock(
                                    this.dataset
                                        .id
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.delete-component'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function (event) {

                                event.stopPropagation();


                                deleteBlock(
                                    this.dataset
                                        .id
                                );

                            };

                    }
                );
        }


        function duplicateBlock(
            id
        )
        {
            const location =
                findBlockLocation(
                    id
                );


            if (!location) {

                return;

            }


            const copy =
                deepClone(
                    location.block
                );


            regenerateBlockIds(
                copy
            );


            location.blocks.splice(
                location.blockIndex + 1,
                0,
                copy
            );


            render();
        }


        /*
        |--------------------------------------------------------------------------
        | Sortable
        |--------------------------------------------------------------------------
        */

        function destroySortables()
        {
            stopDragAutoScroll();
            sortableInstances.forEach(
                function (instance) {

                    try {

                        instance.destroy();

                    } catch (error) {

                    }

                }
            );


            sortableInstances =
                [];
        }


        function initializeSortables()
        {
            [
                canvas,
                afterOrderCanvas,
            ]
                .forEach(
                    function (rowCanvas) {

                        sortableInstances.push(

                            new Sortable(
                                rowCanvas,
                                {
                                    animation:
                                        150,

                                    scroll:
                                        true,

                                    bubbleScroll:
                                        true,

                                    scrollSensitivity:
                                        90,

                                    scrollSpeed:
                                        18,

                                    handle:
                                        '.row-drag-handle',

                                    ghostClass:
                                        'sortable-ghost',

                                    onStart:
                                        startDragAutoScroll,

                                    onEnd:
                                        function () {

                                            stopDragAutoScroll();

                                            syncStructureFromDom();

                                            render();

                                        },

                                    onCancel:
                                        stopDragAutoScroll,
                                }
                            )

                        );

                    }
                );


            document
                .querySelectorAll(
                    '.column-block-list'
                )
                .forEach(
                    function (list) {

                        sortableInstances.push(

                            new Sortable(
                                list,
                                {
                                    group:
                                        'product-components',

                                    animation:
                                        150,

                                    scroll:
                                        true,

                                    bubbleScroll:
                                        true,

                                    scrollSensitivity:
                                        90,

                                    scrollSpeed:
                                        18,

                                    handle:
                                        '.block-drag-handle',

                                    ghostClass:
                                        'sortable-ghost',

                                    onStart:
                                        startDragAutoScroll,

                                    onEnd:
                                        function () {

                                            stopDragAutoScroll();

                                            syncStructureFromDom();

                                            selectedAccordionId =
                                                null;


                                            render();

                                        },

                                    onCancel:
                                        stopDragAutoScroll,
                                }
                            )

                        );

                    }
                );


            document
                .querySelectorAll(
                    '.accordion-block-list'
                )
                .forEach(
                    function (list) {

                        sortableInstances.push(

                            new Sortable(
                                list,
                                {
                                    group:
                                        'product-components',

                                    animation:
                                        150,

                                    scroll:
                                        true,

                                    bubbleScroll:
                                        true,

                                    scrollSensitivity:
                                        90,

                                    scrollSpeed:
                                        18,

                                    handle:
                                        '.block-drag-handle',

                                    ghostClass:
                                        'sortable-ghost',

                                    onStart:
                                        startDragAutoScroll,

                                    onEnd:
                                        function () {

                                            stopDragAutoScroll();

                                            syncStructureFromDom();

                                            render();

                                        },

                                    onCancel:
                                        stopDragAutoScroll,
                                }
                            )

                        );

                    }
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Sync DOM
        |--------------------------------------------------------------------------
        */

        function syncStructureFromDom()
        {
            const blockMap =
                new Map();


            rows.forEach(
                function (row) {

                    row.columns.forEach(
                        function (column) {

                            collectBlocksToMap(
                                column.blocks,
                                blockMap
                            );

                        }
                    );

                }
            );


            const rowMap =
                new Map(
                    rows.map(
                        row => [
                            row.id,
                            row
                        ]
                    )
                );


            const newRows =
                [];


            [
                ...Array.from(
                    canvas.children
                ),
                ...Array.from(
                    afterOrderCanvas.children
                ),
            ]
                .filter(
                    element =>
                        element.classList.contains(
                            'layout-row'
                        )
                )
                .forEach(
                    function (rowElement) {

                        const oldRow =
                            rowMap.get(
                                rowElement.dataset
                                    .rowId
                            );


                        if (!oldRow) {

                            return;

                        }


                        const newRow = {

                            id:
                                oldRow.id,


                            region:
                                rowElement.dataset.region
                                === 'after_order'
                                    ? 'after_order'
                                    : 'before_order',

                            columns:
                                [],

                        };


                        Array
                            .from(
                                rowElement.children
                            )
                            .filter(
                                element =>
                                    element.classList.contains(
                                        'layout-column'
                                    )
                            )
                            .forEach(
                                function (columnElement) {

                                    const columnId =
                                        columnElement
                                            .dataset
                                            .columnId;


                                    const oldColumn =
                                        oldRow.columns.find(
                                            column =>
                                                column.id
                                                ===
                                                columnId
                                        );


                                    if (!oldColumn) {

                                        return;

                                    }


                                    const list =
                                        columnElement.querySelector(
                                            ':scope > .column-shell > .column-block-list'
                                        );


                                    newRow.columns.push({

                                        id:
                                            oldColumn.id,

                                        width:
                                            oldColumn.width,

                                        blocks:
                                            readBlockListFromDom(
                                                list,
                                                blockMap
                                            ),

                                    });

                                }
                            );


                        newRows.push(
                            newRow
                        );

                    }
                );


            rows =
                newRows;
        }


        function collectBlocksToMap(
            blocks,
            map
        )
        {
            (
                blocks
                ?? []
            )
            .forEach(
                function (block) {

                    map.set(
                        block.id,
                        block
                    );


                    if (
                        block.type
                        === 'accordion'
                    ) {

                        collectBlocksToMap(
                            block.children
                            ?? [],
                            map
                        );

                    }

                }
            );
        }


        function readBlockListFromDom(
            list,
            blockMap
        )
        {
            if (!list) {

                return [];

            }


            const result =
                [];


            Array
                .from(
                    list.children
                )
                .filter(
                    element =>
                        element.classList.contains(
                            'builder-block'
                        )
                )
                .forEach(
                    function (blockElement) {

                        const block =
                            blockMap.get(
                                blockElement.dataset
                                    .blockId
                            );


                        if (!block) {

                            return;

                        }


                        if (
                            block.type
                            === 'accordion'
                        ) {

                            const accordionList =
                                Array
                                    .from(
                                        blockElement.querySelectorAll(
                                            '.accordion-block-list'
                                        )
                                    )
                                    .find(
                                        element =>
                                            element.dataset
                                                .accordionId
                                            ===
                                            block.id
                                    );


                            block.children =
                                readBlockListFromDom(
                                    accordionList,
                                    blockMap
                                );

                        }


                        result.push(
                            block
                        );

                    }
                );


            return result;
        }


        /*
        |--------------------------------------------------------------------------
        | Editor
        |--------------------------------------------------------------------------
        */

        function openEditor(
            id
        )
        {
            const location =
                findBlockLocation(
                    id
                );


            if (!location) {

                return;

            }


            const block =
                location.block;


            editingBlockId =
                id;


            document
                .getElementById(
                    'editing-block-id'
                )
                .value =
                    id;


            document
                .getElementById(
                    'block-internal-id'
                )
                .value =
                    block.id;


            document
                .getElementById(
                    'block-custom-id'
                )
                .value =
                    block.settings
                        ?.custom_id
                    ?? '';


            document
                .getElementById(
                    'content-width'
                )
                .value =
                    safeContentWidth(
                        block.settings
                            ?.content_width
                    );


            document
                .getElementById(
                    'content-alignment'
                )
                .value =
                    safeAlignment(
                        block.settings
                            ?.alignment
                    );


            document
                .getElementById(
                    'block-modal-title'
                )
                .textContent =
                    getBlockName(
                        block.type
                    )
                    +
                    ' Settings';


            updateEffectiveBlockId(
                block
            );


            document
                .getElementById(
                    'block-custom-id'
                )
                .oninput =
                    function () {

                        updateEffectiveBlockId(
                            block
                        );

                    };


            renderBlockFields(
                block
            );


            modal.modal(
                'show'
            );
        }


        function updateEffectiveBlockId(
            block
        )
        {
            const customId =
                document
                    .getElementById(
                        'block-custom-id'
                    )
                    .value
                    .trim();


            document
                .getElementById(
                    'block-effective-id'
                )
                .textContent =
                    customId
                    ||
                    block.id;
        }


        /*
        |--------------------------------------------------------------------------
        | Specific Block Settings
        |--------------------------------------------------------------------------
        */

        function renderBlockFields(
            block
        )
        {
            const container =
                document.getElementById(
                    'block-fields'
                );


            switch (
                block.type
            ) {

                case 'heading':

                    container.innerHTML = `

                        <div class="form-group">

                            <label>
                                Heading Level
                            </label>

                            <select
                                class="form-control block-setting"
                                data-key="tag"
                            >

                                <option
                                    value="h1"
                                    ${selected(
                                        block.settings?.tag,
                                        'h1'
                                    )}
                                >
                                    H1
                                </option>

                                <option
                                    value="h2"
                                    ${selected(
                                        block.settings?.tag,
                                        'h2'
                                    )}
                                >
                                    H2
                                </option>

                                <option
                                    value="h3"
                                    ${selected(
                                        block.settings?.tag,
                                        'h3'
                                    )}
                                >
                                    H3
                                </option>

                            </select>

                        </div>

                    `;

                    break;


                case 'head_section':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">
                            The Head Section text is configured in the Product Data Content Editor.
                        </div>

                    `;

                    break;


                case 'head_sub_section':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">
                            The Head Sub Section text is configured in the Product Data Content Editor.
                        </div>

                    `;

                    break;


                case 'step_information':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            The step image and the complete step text are configured in the Guide Content Editor.

                        </div>

                    `;

                    break;


                case 'image_swatches':
                    container.innerHTML = `
                        <div class="form-row">
                            <label class="col-sm-6">Images per row (desktop)
                                <select class="form-control block-setting" data-key="swatch_columns">
                                    <option value="0" ${Number(block.settings?.swatch_columns ?? 0) === 0 ? 'selected' : ''}>Automatic (use image width)</option>
                                    ${[1,2,3,4,5,6,7,8].map(count => `<option value="${count}" ${Number(block.settings?.swatch_columns ?? 0) === count ? 'selected' : ''}>${count}</option>`).join('')}
                                </select>
                            </label>
                            <label class="col-sm-6">Images per row (mobile)
                                <select class="form-control block-setting" data-key="swatch_mobile_columns">
                                    <option value="0" ${Number(block.settings?.swatch_mobile_columns ?? 0) === 0 ? 'selected' : ''}>Automatic / same as desktop</option>
                                    ${[1,2,3,4].map(count => `<option value="${count}" ${Number(block.settings?.swatch_mobile_columns ?? 0) === count ? 'selected' : ''}>${count}</option>`).join('')}
                                </select>
                            </label>
                        </div>
                        <div class="form-row">
                            <label class="col-sm-6">Image width (px)
                                <input type="number" min="48" max="600" class="form-control block-setting" data-key="swatch_width"
                                    value="${escapeHtml(block.settings?.swatch_width ?? 106)}">
                            </label>
                            <label class="col-sm-6">Gap (px)
                                <input type="number" min="0" max="48" class="form-control block-setting" data-key="swatch_gap"
                                    value="${escapeHtml(block.settings?.swatch_gap ?? 10)}">
                            </label>
                            <label class="col-sm-6">Label position
                                <select class="form-control block-setting" data-key="swatch_label_position">
                                    <option value="top" ${block.settings?.swatch_label_position === 'top' ? 'selected' : ''}>Above image</option>
                                    <option value="bottom" ${block.settings?.swatch_label_position !== 'top' ? 'selected' : ''}>Below image</option>
                                </select>
                            </label>
                            <label class="col-sm-6">Open image in modal
                                <select class="form-control block-setting" data-key="swatch_open_modal">
                                    <option value="1" ${block.settings?.swatch_open_modal === true || block.settings?.swatch_open_modal === 1 || block.settings?.swatch_open_modal === '1' ? 'selected' : ''}>Yes</option>
                                    <option value="0" ${block.settings?.swatch_open_modal === true || block.settings?.swatch_open_modal === 1 || block.settings?.swatch_open_modal === '1' ? '' : 'selected'}>No</option>
                                </select>
                            </label>
                        </div>
                        <label class="d-block"><input type="checkbox" class="block-setting" data-key="swatch_limit_column_width"
                            ${[true, 1, '1'].includes(block.settings?.swatch_limit_column_width) ? 'checked' : ''}> Limit column width to image width</label>
                        <label class="d-block">Zoom hint text
                            <input type="text" maxlength="100" class="form-control block-setting" data-key="swatch_zoom_hint_text"
                                value="${escapeHtml(block.settings?.swatch_zoom_hint_text ?? '')}">
                        </label>
                        <p class="small text-muted mb-0">Upload and arrange samples, labels and captions in the Product Content Editor.</p>
                    `;
                    break;

                case 'image_detail_pair':
                    container.innerHTML = `
                        <div class="form-group">
                            <label for="image-detail-pair-width">Main image / Detail image</label>
                            <select id="image-detail-pair-width" class="form-control block-setting" data-key="main_image_width">
                                ${[50, 60, 65, 70, 75].map(width => `<option value="${width}" ${Number(block.settings?.main_image_width ?? 65) === width ? 'selected' : ''}>${width} : ${100 - width}</option>`).join('')}
                            </select>
                        </div>
                        <p class="small text-muted mb-0">Upload both images in the Product Content Editor.</p>
                    `;
                    break;

                case 'multi_photo':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">
                            Add photos and choose Grid or Carousel in the Content Editor.
                        </div>

                    `;

                    break;


                case 'youtube':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Set the YouTube URL, cover image, details link, and optional tags with colors and links in the

                            <strong>
                                Product Content Editor
                            </strong>

                        </div>

                    `;

                    break;


                case 'related_blogs':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Set the section title, images, article titles, and links for Related Blogs
                            in the

                            <strong>
                                Product Content Editor
                            </strong>

                        </div>

                    `;

                    break;


                case 'guide_main':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Guide Main items are configured in the Guide Main settings page.

                        </div>

                    `;

                    break;


                case 'faq':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Product FAQ category and its FAQ items are selected in

                            <strong>
                                Product Content Editor
                            </strong>

                            after this component is added to the layout.

                        </div>

                    `;

                    break;


                case 'review':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Product review product type is selected in

                            <strong>
                                Product Content Editor
                            </strong>

                            after this component is added to the layout.

                        </div>

                    `;

                    break;


                case 'accordion':

                    container.innerHTML = `

                        <div class="form-group">

                            <label>
                                Default Accordion Title
                            </label>

                            <input
                                type="text"
                                class="form-control block-setting"
                                data-key="title"
                                maxlength="255"
                                value="${escapeHtml(
                                    block.settings
                                        ?.title
                                    ?? 'Accordion Title'
                                )}"
                            >

                        </div>


                        <div class="form-group">

                            <label>
                                Default State
                            </label>

                            <select
                                class="form-control block-setting"
                                data-key="open_default"
                            >

                                <option
                                    value="1"
                                    ${
                                        block.settings
                                            ?.open_default
                                        !== false

                                        ? 'selected'
                                        : ''
                                    }
                                >
                                    Open
                                </option>

                                <option
                                    value="0"
                                    ${
                                        block.settings
                                            ?.open_default
                                        === false

                                        ? 'selected'
                                        : ''
                                    }
                                >
                                    Closed
                                </option>

                            </select>

                        </div>

                    `;

                    break;


                case 'spacer':

                    container.innerHTML = `

                        <div class="form-group">

                            <label>
                                Height
                            </label>

                            <div class="input-group">

                                <input
                                    type="number"
                                    min="0"
                                    max="500"
                                    class="form-control block-setting"
                                    data-key="height"
                                    value="${safeSpacerHeight(
                                        block.settings
                                            ?.height
                                    )}"
                                >

                                <div class="input-group-append">

                                    <span class="input-group-text">
                                        px
                                    </span>

                                </div>

                            </div>

                        </div>

                    `;

                    break;


                case 'button':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure buttons per row (1–4), mobile columns, styles, icons, colors, links and file downloads in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'text_link':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Set the text and URL in the

                            <strong>
                                Product Content Editor
                            </strong>

                            <br><br>

                            Use Layout Builder to configure the position,
                            width, alignment, and Block ID.

                        </div>

                    `;

                    break;


                case 'price_matrix':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure option groups, size columns and prices in <strong>Product Content Editor</strong>. Add and name groups such as Delivery, Print or Material. Each product has its own groups and prices.</div>';
                    break;

                case 'product_anatomy':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure left/right images, callout text, links, point positions and optional lower detail images in <strong>Product Content</strong>. Live Preview supports Desktop/Mobile and draggable points.</div>';
                    break;

                case 'gallery_showcase':
                    container.innerHTML = `<div class="form-group"><label>Default title</label><input class="form-control block-setting" data-key="showcase.title" value="${escapeHtml(block.settings?.showcase?.title || '')}"></div>
                    <div class="form-group"><label>Default description</label><textarea class="form-control block-setting" data-key="showcase.description">${escapeHtml(block.settings?.showcase?.description || '')}</textarea></div>
                    <div class="form-group"><label>Default columns</label><select class="form-control block-setting" data-key="showcase.columns">${[1,2,3,4].map(n=>`<option value="${n}" ${Number(block.settings?.showcase?.columns??3)===n?'selected':''}>${n}</option>`).join('')}</select></div>
                    <div class="form-group"><label>Show tag filters by default</label><select class="form-control block-setting" data-key="showcase.show_tags"><option value="1" ${block.settings?.showcase?.show_tags!==false?'selected':''}>Yes</option><option value="0" ${block.settings?.showcase?.show_tags===false?'selected':''}>No</option></select></div>
                    <div class="form-group"><label>Show gallery link by default</label><select class="form-control block-setting" data-key="showcase.show_more"><option value="1" ${block.settings?.showcase?.show_more!==false?'selected':''}>Yes</option><option value="0" ${block.settings?.showcase?.show_more===false?'selected':''}>No</option></select></div>
                    <p>Select the Gallery, images and their order in Product Content.</p>`;
                    break;

                case 'product_features':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Add features, upload images and choose the number color in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'usage_examples':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure columns, images, dates and descriptions in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'product_catalog':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure filter categories, product cards, prices and columns in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'faq_accordion':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Add questions and answers in <strong>Product Content Editor</strong>. To fold the whole list, place this block inside an Accordion.</div>';
                    break;

                case 'custom_faq':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure FAQ category titles, icons, destinations and columns in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'x_posts':
                    container.innerHTML = `
                        <div class="form-group"><label>Columns (desktop)</label><select class="form-control block-setting" data-key="x_columns">${[1,2,3].map(n=>`<option value="${n}" ${Number(block.settings?.x_columns??2)===n?'selected':''}>${n}</option>`).join('')}</select><small>Mobile uses one column. Narrow containers automatically reduce columns to fit X embeds.</small></div>
                        <div class="form-group"><label>Theme</label><select class="form-control block-setting" data-key="x_theme"><option value="light" ${block.settings?.x_theme!=='dark'?'selected':''}>Light</option><option value="dark" ${block.settings?.x_theme==='dark'?'selected':''}>Dark</option></select></div>
                        <div class="form-group"><label>Conversation</label><select class="form-control block-setting" data-key="x_conversation"><option value="none" ${block.settings?.x_conversation!=='all'?'selected':''}>Hide previous posts</option><option value="all" ${block.settings?.x_conversation==='all'?'selected':''}>Show previous posts</option></select></div>
                        <div class="alert alert-light border mb-0">Enter the section title, description and post URLs in <strong>Product Content Editor</strong>.</div>`;
                    break;

                case 'attachment_gallery':
                    container.innerHTML = '<div class="alert alert-light border mb-0">Configure gallery columns, Show more, images, prices and modal details in <strong>Product Content Editor</strong>.</div>';
                    break;

                case 'custom_table':

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Set table columns, rows, and data in the

                            <strong>
                                Product Content Editor
                            </strong>

                            <br><br>

                            Each product can have its own table data.

                        </div>

                    `;

                    break;


                case 'option_card_grid':

                    container.innerHTML = `

                        <div class="form-group">

                            <label>
                                Title
                            </label>

                            <input
                                type="text"
                                class="form-control block-setting"
                                data-key="title"
                                maxlength="255"
                                value="${escapeHtml(
                                    block.settings
                                        ?.title
                                    ?? 'アタッチメント・加工・オプション'
                                )}"
                            >

                        </div>

                        <div class="alert alert-light border mb-0">

                            <strong>OptionCardGrid</strong>
                            <br><br>
                            Set tabs, parts and options, prices, and links in the
                            <strong>Product Content Editor</strong>
                            <br><br>
                            Each product can have its own options and card content.

                        </div>

                    `;

                    break;


                default:

                    container.innerHTML = `

                        <div class="alert alert-light border mb-0">

                            Product-specific content is entered
                            from Product Content Editor.

                        </div>

                    `;

                    break;

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Apply
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'apply-block'
            )
            .addEventListener(
                'click',
                function () {

                    const location =
                        findBlockLocation(
                            editingBlockId
                        );


                    if (!location) {

                        return;

                    }


                    const block =
                        location.block;


                    const customId =
                        document
                            .getElementById(
                                'block-custom-id'
                            )
                            .value
                            .trim();


                    if (
                        customId
                        &&
                        !/^[A-Za-z][A-Za-z0-9_-]*$/
                            .test(
                                customId
                            )
                    ) {

                        alert(
                            'Block ID must start with a letter and may contain only letters, numbers, - and _.'
                        );


                        return;

                    }


                    const effectiveId =
                        customId
                        ||
                        block.id;


                    if (
                        isEffectiveIdDuplicate(
                            effectiveId,
                            block.id
                        )
                    ) {

                        alert(
                            `Block ID "${effectiveId}" is already used.`
                        );


                        return;

                    }


                    block.settings.custom_id =
                        customId;


                    block.settings.content_width =
                        Number(
                            document
                                .getElementById(
                                    'content-width'
                                )
                                .value
                        );


                    block.settings.alignment =
                        document
                            .getElementById(
                                'content-alignment'
                            )
                            .value;


                    document
                        .querySelectorAll(
                            '#block-fields .block-setting'
                        )
                        .forEach(
                            function (field) {

                                let value =
                                    field.value;


                                if (
                                    field.type
                                    === 'number'
                                ) {

                                    value =
                                        Number(
                                            value
                                        );

                                }


                                if (
                                    field.dataset.key
                                    === 'open_default'
                                ) {

                                    value =
                                        value
                                        === '1';

                                }

                                if (field.dataset.key === 'swatch_open_modal') {
                                    value = value === '1';
                                }
                                if (field.dataset.key === 'swatch_limit_column_width') {
                                    value = field.checked;
                                }


                                if (field.dataset.key.startsWith('showcase.')) {
                                    const key = field.dataset.key.slice(9);
                                    block.settings.showcase ||= {};
                                    block.settings.showcase[key] = ['show_tags','show_more'].includes(key) ? value === '1' : key === 'columns' ? Number(value) : value;
                                } else {
                                    block.settings[field.dataset.key] = value;
                                }

                            }
                        );


                    modal.modal(
                        'hide'
                    );


                    render();

                }
            );


        /*
        |--------------------------------------------------------------------------
        | IDs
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


            return (
                customId
                ||
                block.id
            );
        }


        function isEffectiveIdDuplicate(
            targetId,
            currentBlockId
        )
        {
            const target =
                String(
                    targetId
                )
                .toLowerCase();


            let duplicate =
                false;


            walkAllBlocks(
                function (block) {

                    if (
                        block.id
                        === currentBlockId
                    ) {

                        return;

                    }


                    if (
                        getEffectiveBlockId(
                            block
                        )
                        .toLowerCase()
                        === target
                    ) {

                        duplicate =
                            true;

                    }

                }
            );


            return duplicate;
        }


        function validateAllEffectiveIds()
        {
            const ids =
                new Set();


            let error =
                null;


            walkAllBlocks(
                function (block) {

                    const id =
                        getEffectiveBlockId(
                            block
                        );


                    const key =
                        id.toLowerCase();


                    if (
                        ids.has(
                            key
                        )
                    ) {

                        error =
                            `Duplicate Block ID: ${id}`;


                        return;

                    }


                    ids.add(
                        key
                    );

                }
            );


            return error;
        }


        /*
        |--------------------------------------------------------------------------
        | Delete Block
        |--------------------------------------------------------------------------
        */

        function deleteBlock(
            id,
            closeModal = false
        )
        {
            const location =
                findBlockLocation(
                    id
                );


            if (!location) {

                return;

            }


            if (
                !confirm(
                    'Delete this component?'
                )
            ) {

                return;

            }


            location.blocks.splice(
                location.blockIndex,
                1
            );


            if (
                selectedAccordionId
                === id
            ) {

                selectedAccordionId =
                    null;

            }


            if (
                closeModal
            ) {

                modal.modal(
                    'hide'
                );

            }


            render();
        }


        document
            .getElementById(
                'delete-block'
            )
            .addEventListener(
                'click',
                function () {

                    deleteBlock(
                        editingBlockId,
                        true
                    );

                }
            );


        /*
        |--------------------------------------------------------------------------
        | Preview Device
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll(
                '.preview-device'
            )
            .forEach(
                function (button) {

                    button.onclick =
                        function () {

                            const device =
                                this.dataset
                                    .device;


                            const frame =
                                document.getElementById(
                                    'preview-frame'
                                );


                            frame.classList.remove(
                                'preview-desktop',
                                'preview-tablet',
                                'preview-mobile'
                            );


                            frame.classList.add(
                                'preview-'
                                +
                                device
                            );


                            document
                                .querySelectorAll(
                                    '.preview-device'
                                )
                                .forEach(
                                    function (item) {

                                        item.classList.remove(
                                            'btn-primary'
                                        );


                                        item.classList.add(
                                            'btn-outline-primary'
                                        );

                                    }
                                );


                            this.classList.remove(
                                'btn-outline-primary'
                            );


                            this.classList.add(
                                'btn-primary'
                            );

                        };

                }
            );


        /*
        |--------------------------------------------------------------------------
        | Save
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'save-layout-draft'
            )
            .addEventListener(
                'click',
                function () {

                    saveDraft(
                        true
                    );

                }
            );


        async function saveDraft(
            showMessage = true
        )
        {
            syncStructureFromDom();


            const idError =
                validateAllEffectiveIds();


            if (
                idError
            ) {

                alert(
                    idError
                );


                return false;

            }


            const button =
                document.getElementById(
                    'save-layout-draft'
                );


            try {

                button.disabled =
                    true;


                setStatus(
                    'Saving...'
                );


                const response =
                    await fetch(
                        `${layoutApiBase}/${layoutId}/layout`,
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

                                    rows:
                                        rows,

                                }),
                        }
                    );


                const result =
                    await response.json();


                if (!response.ok) {

                    throw result;

                }


                setStatus(
                    'Draft saved'
                );


                if (
                    showMessage
                ) {

                    alert(
                        'Layout draft saved.'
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
                    formatApiError(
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
                'publish-layout'
            )
            .addEventListener(
                'click',
                async function () {

                    if (
                        countBlocks()
                        === 0
                    ) {

                        alert(
                            'Please add at least one component.'
                        );


                        return;

                    }


                    const saved =
                        await saveDraft(
                            false
                        );


                    if (!saved) {

                        return;

                    }


                    if (
                        !confirm(
                            'Publish this layout?'
                        )
                    ) {

                        return;

                    }


                    const button =
                        this;


                    try {

                        button.disabled =
                            true;


                        setStatus(
                            'Publishing...'
                        );


                        const response =
                            await fetch(
                                `${layoutApiBase}/${layoutId}/publish`,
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
                                }
                            );


                        const result =
                            await response.json();


                        if (!response.ok) {

                            throw result;

                        }


                        setStatus(
                            'Published'
                        );


                        alert(
                            'Layout published successfully.'
                        );

                    } catch (error) {

                        console.error(
                            error
                        );


                        setStatus(
                            'Publish failed'
                        );


                        alert(
                            formatApiError(
                                error
                            )
                        );

                    } finally {

                        button.disabled =
                            false;

                    }

                }
            );


        /*
        |--------------------------------------------------------------------------
        | Find Column
        |--------------------------------------------------------------------------
        */

        function findColumn(
            id
        )
        {
            for (
                const row
                of rows
            ) {

                const column =
                    row.columns.find(
                        item =>
                            item.id
                            === id
                    );


                if (column) {

                    return column;

                }

            }


            return null;
        }


        /*
        |--------------------------------------------------------------------------
        | Find Block
        |--------------------------------------------------------------------------
        */

        function findBlockLocation(
            id
        )
        {
            function search(
                blocks
            )
            {
                for (
                    let index = 0;
                    index < blocks.length;
                    index++
                ) {

                    const block =
                        blocks[
                            index
                        ];


                    if (
                        block.id
                        === id
                    ) {

                        return {

                            block:
                                block,

                            blockIndex:
                                index,

                            blocks:
                                blocks,

                        };

                    }


                    if (
                        block.type
                        === 'accordion'
                    ) {

                        const nested =
                            search(
                                block.children
                                ?? []
                            );


                        if (nested) {

                            return nested;

                        }

                    }

                }


                return null;
            }


            for (
                const row
                of rows
            ) {

                for (
                    const column
                    of row.columns
                ) {

                    const result =
                        search(
                            column.blocks
                        );


                    if (result) {

                        return {

                            ...result,

                            row:
                                row,

                            column:
                                column,

                        };

                    }

                }

            }


            return null;
        }


        /*
        |--------------------------------------------------------------------------
        | Walk Blocks
        |--------------------------------------------------------------------------
        */

        function walkAllBlocks(
            callback
        )
        {
            function walk(
                blocks
            )
            {
                (
                    blocks
                    ?? []
                )
                .forEach(
                    function (block) {

                        callback(
                            block
                        );


                        if (
                            block.type
                            === 'accordion'
                        ) {

                            walk(
                                block.children
                                ?? []
                            );

                        }

                    }
                );
            }


            rows.forEach(
                function (row) {

                    row.columns.forEach(
                        function (column) {

                            walk(
                                column.blocks
                            );

                        }
                    );

                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Regenerate IDs
        |--------------------------------------------------------------------------
        */

        function regenerateRowIds(
            row
        )
        {
            row.id =
                generateRowId();


            row.columns.forEach(
                function (column) {

                    column.id =
                        generateColumnId();


                    column.blocks.forEach(
                        regenerateBlockIds
                    );

                }
            );
        }


        function regenerateBlockIds(
            block
        )
        {
            block.id =
                generateBlockId();


            block.settings ??=
                defaultSettings(
                    block.type
                );


            block.settings.custom_id =
                '';


            if (
                block.type
                === 'accordion'
            ) {

                (
                    block.children
                    ?? []
                )
                .forEach(
                    regenerateBlockIds
                );

            }
        }


        /*
        |--------------------------------------------------------------------------
        | Helpers
        |--------------------------------------------------------------------------
        */

        function getFirstColumnId()
        {
            return (
                rows[0]
                    ?.columns[0]
                    ?.id
                ?? null
            );
        }


        function countBlocks()
        {
            let total =
                0;


            walkAllBlocks(
                function () {

                    total++;

                }
            );


            return total;
        }


        function columnWidthText(
            width
        )
        {
            const map = {

                12:
                    '100%',

                8:
                    '66%',

                6:
                    '50%',

                4:
                    '33%',

            };


            return (
                map[
                    width
                ]
                ?? width
            );
        }


        function safeColumnWidth(
            value
        )
        {
            const number =
                Number(
                    value
                );


            return [
                4,
                6,
                8,
                12,
            ].includes(
                number
            )
                ? number
                : 12;
        }


        function safeContentWidth(
            value
        )
        {
            const number =
                Number(
                    value
                );


            return [
                33,
                50,
                75,
                100,
            ].includes(
                number
            )
                ? number
                : 100;
        }


        function safeAlignment(
            value
        )
        {
            return [
                'left',
                'center',
                'right',
            ].includes(
                value
            )
                ? value
                : 'left';
        }


        function safeHeadingTag(
            value
        )
        {
            return [
                'h1',
                'h2',
                'h3',
            ].includes(
                value
            )
                ? value
                : 'h2';
        }


        function safeSpacerHeight(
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
                    30;

            }


            return Math.min(
                500,
                Math.max(
                    0,
                    number
                )
            );
        }


        function selected(
            current,
            value
        )
        {
            return (
                current
                === value
            )
                ? 'selected'
                : '';
        }


        function isSystemComponent(
            type
        )
        {
            return [

                'product_header',
                'product_gallery',
                'product_details',
                'template_button',
                'guide_main',
                'price_accordion',
                'shipping_schedule',
                'production_schedule',

            ].includes(
                type
            );
        }


        const componentLabels = @json(array_map(static fn (array $component) => $component['label'], $componentCatalog));

        function getBlockName(type)
        {
            return componentLabels[type] ?? type;
        }

        function generateRowId()
        {
            return (
                'row_'
                +
                Date.now()
                +
                '_'
                +
                randomString()
            );
        }


        function generateColumnId()
        {
            return (
                'column_'
                +
                Date.now()
                +
                '_'
                +
                randomString()
            );
        }


        function generateBlockId()
        {
            return (
                'block_'
                +
                Date.now()
                +
                '_'
                +
                randomString()
            );
        }


        function randomString()
        {
            return Math
                .random()
                .toString(36)
                .substring(
                    2,
                    9
                );
        }


        function deepClone(
            value
        )
        {
            return JSON.parse(
                JSON.stringify(
                    value
                )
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


        function formatApiError(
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
                ?? 'An error occurred.'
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

        bindBuilderPaletteDrag();
        bindProductLayoutPreview();

        window.ComponentPalettePreview.init({
            render(type) {
                if (type === 'accordion') {
                    return '<div class="sim-accordion"><div class="sim-accordion-header">Section title ⌄</div><div class="sim-accordion-body">Content inside the expandable section.</div></div>';
                }
                return previewBlock({id:'component-palette-example', type, settings:defaultSettings(type), children:[]});
            }
        });

        loadLayout();

    }
);

</script>

@endpush
