@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')

<div class="container-fluid">

    {{-- ============================================================
        Header
    ============================================================ --}}
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h1 class="h3 mb-1">
                Products
            </h1>

            <p class="text-muted mb-0">
                Manage products, assign layouts and edit product content.
            </p>

        </div>


        <div class="d-flex flex-wrap justify-content-end">
        <button type="button" id="btn-import-product" class="btn btn-outline-primary mr-2" data-toggle="modal" data-target="#importProductModal">
            Import from URL
        </button>
        <button
            type="button"
            class="btn btn-primary"
            id="btn-add-product"
        >
            + Add Product
        </button>
        </div>

    </div>


    @include('admin.products.import-url')

    {{-- ============================================================
        Product List
    ============================================================ --}}
    <div class="card shadow-sm">

        <div class="card-header">

            <div class="d-flex justify-content-between align-items-center">

                <strong>
                    Product List
                </strong>


                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    id="btn-refresh"
                >
                    Refresh
                </button>

            </div>

        </div>


        <div class="card-body">

            {{-- Loading --}}
            <div
                id="product-loading"
                class="text-center py-5"
            >
                Loading...
            </div>


            {{-- Error --}}
            <div
                id="product-error"
                class="alert alert-danger d-none"
            ></div>


            {{-- Empty --}}
            <div
                id="product-empty"
                class="text-center py-5 text-muted d-none"
            >

                <div class="mb-3">
                    No products found.
                </div>

                <button
                    type="button"
                    class="btn btn-primary"
                    id="btn-empty-create"
                >
                    + Create First Product
                </button>

            </div>


            {{-- Table --}}
            <div
                id="product-table-wrapper"
                class="table-responsive d-none"
            >

                <table class="table table-bordered table-hover">

                    <thead class="thead-light">

                        <tr>

                            <th style="width:70px;">
                                ID
                            </th>

                            <th>
                                Product
                            </th>

                            <th style="width:160px;">
                                Product Code
                            </th>

                            <th style="width:220px;">
                                Layout
                            </th>

                            <th style="width:130px;">
                                Status
                            </th>

                            <th style="width:170px;">
                                Published
                            </th>

                            <th style="width:300px;">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody id="product-list"></tbody>

                </table>

            </div>

        </div>

    </div>

</div>



{{-- ================================================================
    Create / Edit Product Modal
================================================================ --}}
<div
    class="modal fade"
    id="productModal"
    tabindex="-1"
    role="dialog"
    aria-hidden="true"
>

    <div
        class="modal-dialog modal-lg"
        role="document"
    >

        <div class="modal-content">

            {{-- Header --}}
            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="product-modal-title"
                >
                    Add Product
                </h5>


                <button
                    type="button"
                    class="close"
                    data-dismiss="modal"
                >
                    <span>
                        &times;
                    </span>
                </button>

            </div>


            {{-- Body --}}
            <div class="modal-body">

                {{-- Error --}}
                <div
                    id="product-form-error"
                    class="alert alert-danger d-none"
                ></div>


                {{-- Product ID --}}
                <input
                    type="hidden"
                    id="product-id"
                >


                <div class="row">

                    {{-- Product Name --}}
                    <div class="col-md-6">

                        <div class="form-group">

                            <label>
                                Product Name

                                <span class="text-danger">
                                    *
                                </span>
                            </label>


                            <input
                                type="text"
                                id="product-name"
                                class="form-control"
                                maxlength="255"
                                placeholder="Rubber Strap"
                            >

                        </div>

                    </div>


                    {{-- Product Code --}}
                    <div class="col-md-6">

                        <div class="form-group">

                            <label>
                                Product Code
                            </label>


                            <input
                                type="text"
                                id="product-code"
                                class="form-control"
                                maxlength="100"
                                placeholder="RS001"
                            >

                        </div>

                    </div>

                </div>



                <div class="row">

                    {{-- Slug --}}
                    <div class="col-md-6">

                        <div class="form-group">

                            <label>
                                Slug

                                <span class="text-danger">
                                    *
                                </span>
                            </label>


                           <input
    type="text"
    id="product-slug"
    class="form-control"
    maxlength="255"
    placeholder="acrylic/figure"
>

<small class="form-text text-muted">

    Product URL path after /products/

    <br>

    Example:
    <code>rubberstrap</code>
    →
    <code>/products/rubberstrap</code>

    <br>

    Example:
    <code>acrylic/figure</code>
    →
    <code>/products/acrylic/figure</code>

</small>

                        </div>

                    </div>


                    {{-- Status --}}
                    <div class="col-md-6">

                        <div class="form-group">

                            <label>
                                Status
                            </label>


                            <select
                                id="product-status"
                                class="form-control"
                            >

                                <option value="draft">
                                    Draft
                                </option>

                                <option value="active">
                                    Active
                                </option>

                                <option value="inactive">
                                    Inactive
                                </option>

                            </select>

                        </div>

                    </div>

                </div>



                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="product-shipping-fee">Shipping Fee (Without Tax)</label>
                        <input id="product-shipping-fee" type="number" min="0" step="1" value="800" class="form-control">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="product-shipping-fee-with-tax">Shipping Fee (With Tax)</label>
                        <input id="product-shipping-fee-with-tax" type="number" min="0" step="1" value="880" class="form-control" readonly>
                    </div>
                </div>
                <div class="form-group">
                    <label for="product-shipping-free-minimum">Free Shipping Minimum (Product Amount With Tax)</label>
                    <input id="product-shipping-free-minimum" type="number" min="0" step="1" value="11000" class="form-control" placeholder="Leave blank to always charge shipping">
                    <small class="form-text text-muted">Product price only, excluding options and shipping. 0 means always free.</small>
                </div>

                {{-- Price Display --}}
                <div class="form-group">
                    <label for="product-unit-surcharge">Per-piece surcharge (Without Tax)</label>
                    <input id="product-unit-surcharge" type="number" min="0" max="100000000" step="1" value="0" class="form-control">
                    <small class="form-text text-muted">Applied per piece when calculating an order or estimate. Enter 0 for no surcharge.</small>
                </div>
                <div class="form-group">
                    <label for="product-discount-percent">Product discount (%)</label>
                    <input id="product-discount-percent" type="number" min="0" max="100" step="0.01" value="0" class="form-control">
                    <small class="form-text text-muted">Applies to the subtotal, including option charges, before shipping. Enter 0 for no discount.</small>
                    <div class="form-row mt-2">
                        <div class="col-sm-6">
                            <label for="product-discount-starts-at">Discount start (optional)</label>
                            <input id="product-discount-starts-at" type="datetime-local" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="product-discount-ends-at">Discount end (optional)</label>
                            <input id="product-discount-ends-at" type="datetime-local" class="form-control">
                        </div>
                    </div>
                    <small class="form-text text-muted">Japan Standard Time (JST, UTC+9). Leave both blank for an ongoing discount.</small>
                </div>
                <div class="form-group">

                    <label for="product-price-display-type">
                        Price Display
                    </label>


                    <select
                        id="product-price-display-type"
                        class="form-control"
                    >

                        <option value="with_tax">
                            With Tax
                        </option>

                        <option value="without_tax">
                            Without Tax
                        </option>

                    </select>


                    <small class="form-text text-muted">
                        Choose which product and option prices are shown on the storefront.
                    </small>

                </div>



                <div class="form-group">
                    <label for="product-order-flow">Order Flow</label>
                    <select id="product-order-flow" class="form-control">
                        <option value="direct">Direct Order</option>
                        <option value="cart">Add to Cart</option>
                    </select>
                </div>

                {{-- ====================================================
                    Product Layout
                ==================================================== --}}
                <div class="form-group">

                    <label>
                        Product Layout
                    </label>


                    <select
                        id="product-layout-id"
                        class="form-control"
                    >

                        <option value="">
                            -- Select Layout --
                        </option>

                    </select>


                    <small class="form-text text-muted">

                        Select the layout that will be used
                        for this product page.

                    </small>

                </div>


                {{-- Layout Preview Info --}}
                <div
                    id="selected-layout-info"
                    class="layout-info-box d-none"
                >

                    <div class="d-flex justify-content-between">

                        <div>

                            <strong id="selected-layout-name"></strong>

                            <div
                                id="selected-layout-description"
                                class="text-muted small mt-1"
                            ></div>

                        </div>


                        <div>

                            <span
                                id="selected-layout-status"
                                class="badge badge-secondary"
                            ></span>

                        </div>

                    </div>


                    <div class="mt-3">

                        <a
                            href="#"
                            target="_blank"
                            id="selected-layout-builder"
                            class="btn btn-sm btn-outline-primary"
                        >
                            Open Layout Builder
                        </a>

                    </div>

                </div>


                {{-- Warning --}}
                <div
                    id="layout-change-warning"
                    class="alert alert-warning mt-3 d-none"
                >

                    <strong>
                        Layout changed
                    </strong>

                    <br>

                    Existing product content will remain saved,
                    but content belonging to blocks that do not exist
                    in the new layout will not be displayed.

                </div>

                <hr>

                <h6 class="font-weight-bold mb-3">
                    SEO Meta Settings
                </h6>

                <div class="form-group">
                    <label for="product-meta-title">
                        Meta Title
                    </label>

                    <input
                        type="text"
                        id="product-meta-title"
                        class="form-control"
                        maxlength="255"
                        placeholder="Title shown in the browser tab and search results."
                    >

                    <small class="form-text text-muted">
                        Leave blank to use the Product Name.
                    </small>
                </div>

                <div class="form-group">
                    <label for="product-meta-keywords">
                        Meta Keywords
                    </label>

                    <textarea
                        id="product-meta-keywords"
                        class="form-control"
                        rows="2"
                        maxlength="1000"
                        placeholder="rubber strap, original goods, custom product"
                    ></textarea>

                    <small class="form-text text-muted">
                        Separate keywords with commas.
                    </small>
                </div>

                <div class="form-group">
                    <label for="product-meta-description">
                        Meta Description
                    </label>

                    <textarea
                        id="product-meta-description"
                        class="form-control"
                        rows="3"
                        maxlength="1000"
                        placeholder="Description displayed by search engines for this product page."
                    ></textarea>
                </div>

                <div class="form-group">
                    <label for="product-meta-robots">Meta Robots</label>
                    <select id="product-meta-robots" class="form-control">
                        @foreach (\App\Models\Product::META_ROBOTS_OPTIONS as $robots)
                            <option value="{{ $robots }}">{{ $robots }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="product-canonical-url">Canonical URL</label>
                    <input type="url" id="product-canonical-url" class="form-control" maxlength="2048"
                        data-product-url-base="{{ url('/products') }}"
                        placeholder="Enter a slug to see the product page URL">
                    <small class="form-text text-muted">The product page URL is used by default. Clear a custom URL to restore it.</small>
                </div>

                <fieldset id="product-structured-data">
                    <legend class="h6 font-weight-bold">Structured Data</legend>
                    <div class="nav nav-tabs mb-3" role="tablist" aria-label="Structured data input method">
                        <button type="button" class="nav-link active" id="structured-manual-tab" role="tab"
                            aria-controls="structured-manual" aria-selected="true" data-structured-mode="manual">Manual</button>
                        <button type="button" class="nav-link" id="structured-json-tab" role="tab"
                            aria-controls="structured-json" aria-selected="false" data-structured-mode="json">JSON</button>
                    </div>
                    <div id="structured-manual" role="tabpanel" aria-labelledby="structured-manual-tab">
                        <div class="mb-2 font-weight-bold">BreadcrumbList</div>
                        <div id="structured-breadcrumbs"></div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="structured-add-breadcrumb">Add breadcrumb</button>

                        <fieldset class="border-top mt-3 pt-3">
                            <legend class="h6 font-weight-bold">Product</legend>
                            <div class="form-group">
                                <label for="structured-product-name">Product Name</label>
                                <input type="text" id="structured-product-name" class="form-control" maxlength="255">
                            </div>
                            <fieldset class="border rounded px-3 mb-3">
                                <legend class="h6 w-auto px-1">Review</legend>
                                <div class="form-row">
                                    <div class="form-group col-sm">
                                        <label for="structured-review-author">Reviewer Name</label>
                                        <input type="text" id="structured-review-author" class="form-control" maxlength="255">
                                    </div>
                                    <div class="form-group col-sm-4">
                                        <label for="structured-review-rating">Rating (1–5)</label>
                                        <input type="number" id="structured-review-rating" class="form-control" min="1" max="5" step="any">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="structured-review-body">Review Text (optional)</label>
                                    <textarea id="structured-review-body" class="form-control" rows="2" maxlength="5000"></textarea>
                                </div>
                            </fieldset>
                            <fieldset class="border rounded px-3">
                                <legend class="h6 w-auto px-1">Aggregate Rating</legend>
                                <div class="form-row">
                                    <div class="form-group col-sm-6">
                                        <label for="structured-average-rating">Average Rating (1–5)</label>
                                        <input type="number" id="structured-average-rating" class="form-control" min="1" max="5" step="any">
                                    </div>
                                    <div class="form-group col-sm-6">
                                        <label for="structured-review-count">Review Count</label>
                                        <input type="number" id="structured-review-count" class="form-control" min="1" step="1">
                                    </div>
                                </div>
                            </fieldset>
                        </fieldset>
                    </div>
                    <div id="structured-json" role="tabpanel" aria-labelledby="structured-json-tab" hidden>
                        <label for="structured-json-input">JSON-LD</label>
                        <textarea id="structured-json-input" class="form-control text-monospace" rows="8" maxlength="50000"
                            placeholder="Paste a JSON object or an array of objects" spellcheck="false"></textarea>
                    </div>
                    <small class="form-text text-muted">The selected tab is used on the product page. Leave it empty to omit structured data.</small>
                    <template id="structured-breadcrumb-template">
                        <div class="form-row align-items-start mb-2">
                            <div class="col-sm-4"><input type="text" class="form-control" data-breadcrumb-name
                                aria-label="Breadcrumb name" placeholder="Name" maxlength="255"></div>
                            <div class="col-sm"><input type="url" class="form-control" data-breadcrumb-url
                                aria-label="Breadcrumb URL" placeholder="https://example.com/products" maxlength="2048"></div>
                            <div class="col-auto"><button type="button" class="btn btn-outline-danger" data-remove-breadcrumb>Remove</button></div>
                        </div>
                    </template>
                </fieldset>

            </div>


            {{-- Footer --}}
            <div class="modal-footer">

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
                    id="save-product"
                >
                    Save
                </button>

            </div>

        </div>

    </div>

</div>

@endsection



@push('styles')

<style>

/* ============================================================
   Product Table
============================================================ */

#product-list td {
    vertical-align: middle;
}


.product-name {
    font-weight: 600;
}


.product-slug {
    margin-top: 3px;

    color: #888;

    font-size: 12px;
}


.product-code {
    font-family: monospace;
}


/* ============================================================
   Status
============================================================ */

.product-status {

    display: inline-block;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: 600;
}


.status-draft {

    background: #e9ecef;

    color: #495057;
}


.status-active {

    background: #d4edda;

    color: #155724;
}


.status-inactive {

    background: #f8d7da;

    color: #721c24;
}


/* ============================================================
   Layout
============================================================ */

.layout-name {

    font-weight: 600;
}


.layout-status {

    display: inline-block;

    margin-top: 3px;

    padding: 2px 6px;

    border-radius: 10px;

    font-size: 10px;
}


.layout-published {

    background: #d4edda;

    color: #155724;
}


.layout-draft {

    background: #fff3cd;

    color: #856404;
}


.layout-none {

    color: #999;

    font-style: italic;
}


/* ============================================================
   Layout Select Info
============================================================ */

.layout-info-box {

    padding: 15px;

    background: #f8f9fa;

    border: 1px solid #ddd;

    border-radius: 5px;
}


/* ============================================================
   Action
============================================================ */

.product-actions {

    display: flex;

    flex-wrap: wrap;

    gap: 5px;
}


.product-actions .btn {

    white-space: nowrap;
}


/* ============================================================
   Content button
============================================================ */

.btn-content {

    min-width: 78px;
}

</style>

@endpush



@push('scripts')

<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {
        const slugInput = document.getElementById('product-slug');
        const canonicalInput = document.getElementById('product-canonical-url');

        function defaultCanonicalUrl() {
            const slug = slugInput.value.trim().replace(/^\/+|\/+$/g, '').replace(/^products\/+/, '');
            return slug ? canonicalInput.dataset.productUrlBase + '/' + slug : '';
        }

        function syncCanonicalUrl() {
            const defaultUrl = defaultCanonicalUrl();
            if (!canonicalInput.value.trim() || canonicalInput.value === canonicalInput.dataset.defaultUrl) {
                canonicalInput.value = defaultUrl;
            }
            canonicalInput.dataset.defaultUrl = defaultUrl;
        }

        slugInput.addEventListener('input', syncCanonicalUrl);
        canonicalInput.addEventListener('blur', syncCanonicalUrl);

        const structuredEditor = document.getElementById('product-structured-data');
        const structuredTabs = structuredEditor.querySelectorAll('[data-structured-mode]');
        const breadcrumbRows = document.getElementById('structured-breadcrumbs');
        const jsonInput = document.getElementById('structured-json-input');
        const structuredProduct = {
            name: document.getElementById('structured-product-name'),
            author: document.getElementById('structured-review-author'),
            reviewRating: document.getElementById('structured-review-rating'),
            body: document.getElementById('structured-review-body'),
            averageRating: document.getElementById('structured-average-rating'),
            reviewCount: document.getElementById('structured-review-count'),
        };
        let structuredMode = 'manual';

        function selectStructuredMode(mode) {
            structuredMode = mode === 'json' ? 'json' : 'manual';
            structuredTabs.forEach(tab => {
                const selected = tab.dataset.structuredMode === structuredMode;
                tab.classList.toggle('active', selected);
                tab.setAttribute('aria-selected', String(selected));
                document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
            });
        }

        function addBreadcrumb(breadcrumb = {}) {
            const row = document.getElementById('structured-breadcrumb-template').content.firstElementChild.cloneNode(true);
            row.querySelector('[data-breadcrumb-name]').value = breadcrumb.name ?? '';
            row.querySelector('[data-breadcrumb-url]').value = breadcrumb.url ?? '';
            row.querySelector('[data-remove-breadcrumb]').addEventListener('click', () => row.remove());
            breadcrumbRows.append(row);
            return row;
        }

        function loadStructuredData(data) {
            selectStructuredMode(data?.mode);
            breadcrumbRows.replaceChildren();
            (data?.breadcrumbs ?? []).forEach(addBreadcrumb);
            if (!breadcrumbRows.childElementCount) addBreadcrumb();
            jsonInput.value = data?.json ?? '';
            const product = data?.product;
            structuredProduct.name.value = product?.name ?? '';
            structuredProduct.author.value = product?.review?.author ?? '';
            structuredProduct.reviewRating.value = product?.review?.rating ?? '';
            structuredProduct.body.value = product?.review?.body ?? '';
            structuredProduct.averageRating.value = product?.aggregate_rating?.rating ?? '';
            structuredProduct.reviewCount.value = product?.aggregate_rating?.review_count ?? '';
        }

        function collectStructuredData() {
            if (structuredMode === 'json') {
                const json = jsonInput.value.trim();
                return json ? {mode: 'json', json} : null;
            }
            const breadcrumbs = Array.from(breadcrumbRows.children, row => ({
                name: row.querySelector('[data-breadcrumb-name]').value.trim(),
                url: row.querySelector('[data-breadcrumb-url]').value.trim(),
            })).filter(row => row.name || row.url);
            const name = structuredProduct.name.value.trim();
            const review = {
                author: structuredProduct.author.value.trim(),
                rating: structuredProduct.reviewRating.value,
                body: structuredProduct.body.value.trim() || null,
            };
            const aggregateRating = {
                rating: structuredProduct.averageRating.value,
                review_count: structuredProduct.reviewCount.value,
            };
            const product = {name};
            if (Object.values(review).some(Boolean)) product.review = review;
            if (Object.values(aggregateRating).some(Boolean)) product.aggregate_rating = aggregateRating;

            if (name || product.review || product.aggregate_rating) {
                return {mode: 'manual', breadcrumbs, product};
            }
            return breadcrumbs.length ? {mode: 'manual', breadcrumbs} : null;
        }

        structuredTabs.forEach(tab => tab.addEventListener('click', () => selectStructuredMode(tab.dataset.structuredMode)));
        document.getElementById('structured-add-breadcrumb').addEventListener('click', () => {
            addBreadcrumb().querySelector('[data-breadcrumb-name]').focus();
        });

        document.getElementById('product-shipping-fee').addEventListener('input', function () {
            document.getElementById('product-shipping-fee-with-tax').value = Math.round((Number(this.value) || 0) * 1.1);
        });

        /*
        |--------------------------------------------------------------------------
        | Setup
        |--------------------------------------------------------------------------
        */

        const modal =
            $('#productModal');


        const csrf =
            document
                .querySelector(
                    'meta[name="csrf-token"]'
                )
                ?.getAttribute(
                    'content'
                );


        let products = [];

        let productLayouts = [];

        let editingProduct = null;

        let originalLayoutId = null;



        /*
        |--------------------------------------------------------------------------
        | Elements
        |--------------------------------------------------------------------------
        */

        const loading =
            document.getElementById(
                'product-loading'
            );


        const errorBox =
            document.getElementById(
                'product-error'
            );


        const emptyBox =
            document.getElementById(
                'product-empty'
            );


        const tableWrapper =
            document.getElementById(
                'product-table-wrapper'
            );


        const productList =
            document.getElementById(
                'product-list'
            );


        const layoutSelect =
            document.getElementById(
                'product-layout-id'
            );



        /*
        |--------------------------------------------------------------------------
        | Start
        |--------------------------------------------------------------------------
        */

        initialize();
        document.addEventListener('product-url-imported', () => {
            loadProductLayouts();
            loadProducts();
        });


        async function initialize()
        {
            /*
             * Load Layout ก่อน
             * เพราะ Product modal ต้องใช้
             */
            await loadProductLayouts();


            /*
             * แล้วค่อย Product
             */
            await loadProducts();
        }



        /*
        |--------------------------------------------------------------------------
        | Load Product Layouts
        |--------------------------------------------------------------------------
        */

        async function loadProductLayouts()
        {
            try {

                const response =
                    await fetch(
                        '/api/v1/admin/product-layouts',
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


                productLayouts =
                    result.data
                    ?? [];


                renderLayoutOptions();

            } catch (error) {

                console.error(
                    'Unable to load layouts:',
                    error
                );


                productLayouts =
                    [];

            }
        }



        /*
        |--------------------------------------------------------------------------
        | Render Layout Options
        |--------------------------------------------------------------------------
        */

        function renderLayoutOptions()
        {
            layoutSelect.innerHTML = `

                <option value="">
                    -- Select Layout --
                </option>

            `;


            productLayouts.forEach(
                function (layout) {

                    const option =
                        document.createElement(
                            'option'
                        );


                    option.value =
                        layout.id;


                    option.textContent =
                        layout.name
                        +
                        ' ['
                        +
                        layout.status
                        +
                        ']';


                    layoutSelect.appendChild(
                        option
                    );

                }
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Load Products
        |--------------------------------------------------------------------------
        */

        async function loadProducts()
        {
            loading.classList.remove(
                'd-none'
            );


            errorBox.classList.add(
                'd-none'
            );


            emptyBox.classList.add(
                'd-none'
            );


            tableWrapper.classList.add(
                'd-none'
            );


            try {

                const response =
                    await fetch(
                        '/api/v1/admin/products',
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


                products =
                    result.data
                    ?? [];


                renderProducts();

            } catch (error) {

                console.error(
                    error
                );


                errorBox.textContent =
                    formatApiError(
                        error
                    );


                errorBox.classList.remove(
                    'd-none'
                );

            } finally {

                loading.classList.add(
                    'd-none'
                );

            }
        }



        /*
        |--------------------------------------------------------------------------
        | Render Products
        |--------------------------------------------------------------------------
        */

        function renderProducts()
        {
            productList.innerHTML =
                '';


            if (
                products.length === 0
            ) {

                emptyBox.classList.remove(
                    'd-none'
                );


                return;

            }


            tableWrapper.classList.remove(
                'd-none'
            );


            products.forEach(
                function (product) {

                    const tr =
                        document.createElement(
                            'tr'
                        );


                    const layout =
                        product.layout
                        ?? null;


                    const layoutHtml =
                        getLayoutHtml(
                            layout
                        );


                    const statusHtml =
                        getProductStatusHtml(
                            product.status
                        );


                    const published =
                        product.page
                            ?.published_at

                            ? formatDateTime(
                                product
                                    .page
                                    .published_at
                            )

                            : '-';


                    /*
                     * Content button
                     */
                    let contentButton = '';

                    let draftButton = '';


                    if (
                        product.product_layout_id
                    ) {

                        contentButton = `

                            <a
                                href="/admin/products/${product.id}/content"
                                class="
                                    btn
                                    btn-sm
                                    btn-primary
                                    btn-content
                                "
                            >
                                Content
                            </a>

                        `;

                        draftButton = `

                            <a
                                href="/products/${encodeProductPath(product.slug)}?draft=1"
                                target="_blank"
                                rel="noopener"
                                class="
                                    btn
                                    btn-sm
                                    btn-outline-warning
                                    btn-content
                                "
                                title="Open the current draft in a new tab"
                            >
                                Draft
                            </a>

                        `;

                    } else {

                        contentButton = `

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-sm
                                    btn-secondary
                                    btn-content
                                "
                                disabled
                                title="Select a Product Layout first"
                            >
                                Content
                            </button>

                        `;

                        draftButton = `

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-sm
                                    btn-outline-secondary
                                    btn-content
                                "
                                disabled
                                title="Select a Product Layout first"
                            >
                                Draft
                            </button>

                        `;

                    }


                    tr.innerHTML = `

                        <td>

                            ${product.id}

                        </td>


                        <td>

                            <div class="product-name">

                                ${escapeHtml(
                                    product.name
                                )}

                            </div>


                            <div class="product-slug">

                               /products/${escapeHtml(
    product.slug
)}

                            </div>

                        </td>


                        <td>

                            <span class="product-code">

                                ${escapeHtml(
                                    product.product_code
                                    ?? '-'
                                )}

                            </span>

                        </td>


                        <td>

                            ${layoutHtml}

                        </td>


                        <td>

                            ${statusHtml}

                        </td>


                        <td>

                            ${published}

                        </td>


                        <td>

                            <div class="product-actions">

                                ${contentButton}

                                ${draftButton}

                                <button type="button"
                                    class="btn btn-sm btn-outline-primary duplicate-product"
                                    data-id="${product.id}">
                                    Duplicate
                                </button>


                                <a
                                    href="/admin/products/${product.id}/options"
                                    class="
                                        btn
                                        btn-sm
                                        btn-outline-info
                                    "
                                >
                                    Options
                                </a>


                                <button
                                    type="button"
                                    class="
                                        btn
                                        btn-sm
                                        btn-warning
                                        edit-product
                                    "
                                    data-id="${product.id}"
                                >
                                    Edit
                                </button>


                                <button
                                    type="button"
                                    class="
                                        btn
                                        btn-sm
                                        btn-danger
                                        delete-product
                                    "
                                    data-id="${product.id}"
                                >
                                    Delete
                                </button>

                            </div>

                        </td>

                    `;


                    productList.appendChild(
                        tr
                    );

                }
            );


            bindProductButtons();
        }


function encodeProductPath(
    slug
) {
    return String(
        slug
        ?? ''
    )
        .split('/')
        .map(
            segment =>
                encodeURIComponent(
                    segment
                )
        )
        .join('/');
}
        /*
        |--------------------------------------------------------------------------
        | Layout Display
        |--------------------------------------------------------------------------
        */

        function getLayoutHtml(layout)
        {
            if (!layout) {

                return `

                    <span class="layout-none">
                        No Layout
                    </span>

                `;

            }


            const statusClass =
                layout.status === 'published'

                    ? 'layout-published'

                    : 'layout-draft';


            return `

                <div class="layout-name">

                    ${escapeHtml(
                        layout.name
                    )}

                </div>


                <span
                    class="
                        layout-status
                        ${statusClass}
                    "
                >

                    ${escapeHtml(
                        layout.status
                    )}

                </span>

            `;
        }



        /*
        |--------------------------------------------------------------------------
        | Product Status
        |--------------------------------------------------------------------------
        */

        function getProductStatusHtml(status)
        {
            let className =
                'status-draft';


            if (
                status === 'active'
            ) {

                className =
                    'status-active';

            }


            if (
                status === 'inactive'
            ) {

                className =
                    'status-inactive';

            }


            return `

                <span
                    class="
                        product-status
                        ${className}
                    "
                >

                    ${escapeHtml(
                        status
                    )}

                </span>

            `;
        }



        /*
        |--------------------------------------------------------------------------
        | Add Product Button
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'btn-add-product'
            )
            .addEventListener(
                'click',
                openCreateModal
            );


        document
            .getElementById(
                'btn-empty-create'
            )
            .addEventListener(
                'click',
                openCreateModal
            );


        document
            .getElementById(
                'btn-refresh'
            )
            .addEventListener(
                'click',
                async function () {

                    await loadProductLayouts();

                    await loadProducts();

                }
            );



        /*
        |--------------------------------------------------------------------------
        | Create Modal
        |--------------------------------------------------------------------------
        */

        function openCreateModal()
        {
            resetProductForm();


            editingProduct =
                null;


            originalLayoutId =
                null;


            document
                .getElementById(
                    'product-modal-title'
                )
                .textContent =
                    'Add Product';


            modal.modal(
                'show'
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Edit Product
        |--------------------------------------------------------------------------
        */

        async function openEditModal(id)
        {
            clearFormError();


            try {

                const response =
                    await fetch(
                        `/api/v1/admin/products/${id}`,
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


                const product =
                    result.data;


                editingProduct =
                    product;


                originalLayoutId =
                    product.product_layout_id
                    ?? null;


                document
                    .getElementById(
                        'product-modal-title'
                    )
                    .textContent =
                        'Edit Product';


                document
                    .getElementById(
                        'product-id'
                    )
                    .value =
                        product.id;


                document
                    .getElementById(
                        'product-name'
                    )
                    .value =
                        product.name
                        ?? '';


                document
                    .getElementById(
                        'product-slug'
                    )
                    .value =
                        product.slug
                        ?? '';


                document
                    .getElementById(
                        'product-code'
                    )
                    .value =
                        product.product_code
                        ?? '';


                document
                    .getElementById(
                        'product-meta-title'
                    )
                    .value =
                        product.meta_title
                        ?? '';


                document
                    .getElementById(
                        'product-meta-keywords'
                    )
                    .value =
                        product.meta_keywords
                        ?? '';


                document
                    .getElementById(
                        'product-meta-description'
                    )
                    .value =
                        product.meta_description
                        ?? '';

                document.getElementById('product-meta-robots').value = product.meta_robots ?? 'index,follow';
                canonicalInput.dataset.defaultUrl = defaultCanonicalUrl();
                canonicalInput.value = product.canonical_url || canonicalInput.dataset.defaultUrl;
                loadStructuredData(product.structured_data);


                document
                    .getElementById(
                        'product-status'
                    )
                    .value =
                        product.status
                        ?? 'draft';


                document
                    .getElementById(
                        'product-price-display-type'
                    )
                    .value =
                        product.price_display_type
                        ?? 'with_tax';

                document.getElementById('product-shipping-fee').value = product.shipping_fee ?? 800;
                document.getElementById('product-unit-surcharge').value = product.unit_surcharge ?? 0;
                document.getElementById('product-discount-percent').value = product.discount_percent ?? 0;
                document.getElementById('product-discount-starts-at').value = product.discount_starts_at ?? '';
                document.getElementById('product-discount-ends-at').value = product.discount_ends_at ?? '';
                document.getElementById('product-order-flow').value = product.order_flow ?? 'direct';
                document.getElementById('product-shipping-fee-with-tax').value = Math.round((product.shipping_fee ?? 800) * 1.1);
                document.getElementById('product-shipping-free-minimum').value = product.shipping_free_minimum ?? '';


                layoutSelect.value =
                    product.product_layout_id
                    ?? '';


                updateSelectedLayoutInfo();


                checkLayoutChanged();


                modal.modal(
                    'show'
                );

            } catch (error) {

                alert(
                    formatApiError(
                        error
                    )
                );

            }
        }



        /*
        |--------------------------------------------------------------------------
        | Layout Change
        |--------------------------------------------------------------------------
        */

        layoutSelect.addEventListener(
            'change',
            function () {

                updateSelectedLayoutInfo();

                checkLayoutChanged();

            }
        );



        /*
        |--------------------------------------------------------------------------
        | Selected Layout Info
        |--------------------------------------------------------------------------
        */

        function updateSelectedLayoutInfo()
        {
            const value =
                layoutSelect.value;


            const info =
                document.getElementById(
                    'selected-layout-info'
                );


            if (!value) {

                info.classList.add(
                    'd-none'
                );


                return;

            }


            const layout =
                productLayouts.find(
                    item =>
                        String(item.id)
                        ===
                        String(value)
                );


            if (!layout) {

                info.classList.add(
                    'd-none'
                );


                return;

            }


            document
                .getElementById(
                    'selected-layout-name'
                )
                .textContent =
                    layout.name;


            document
                .getElementById(
                    'selected-layout-description'
                )
                .textContent =
                    layout.description
                    ?? '';


            const status =
                document.getElementById(
                    'selected-layout-status'
                );


            status.textContent =
                layout.status;


            status.className =
                layout.status === 'published'

                    ? 'badge badge-success'

                    : 'badge badge-warning';


            document
                .getElementById(
                    'selected-layout-builder'
                )
                .href =
                    `/admin/product-layouts/${layout.id}/builder`;


            info.classList.remove(
                'd-none'
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Layout Changed Warning
        |--------------------------------------------------------------------------
        */

        function checkLayoutChanged()
        {
            const warning =
                document.getElementById(
                    'layout-change-warning'
                );


            if (
                !editingProduct
            ) {

                warning.classList.add(
                    'd-none'
                );


                return;

            }


            const newLayoutId =
                layoutSelect.value

                    ? Number(
                        layoutSelect.value
                    )

                    : null;


            const oldLayoutId =
                originalLayoutId

                    ? Number(
                        originalLayoutId
                    )

                    : null;


            warning.classList.toggle(

                'd-none',

                newLayoutId
                ===
                oldLayoutId

            );
        }



        /*
        |--------------------------------------------------------------------------
        | Auto Slug
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'product-name'
            )
            .addEventListener(
                'input',
                function () {

                    /*
                     * Auto slug เฉพาะตอน Create
                     */
                    if (
                        editingProduct
                    ) {

                        return;

                    }


                    const slug =
                        makeSlug(
                            this.value
                        );


                    document
                        .getElementById(
                            'product-slug'
                        )
                        .value =
                            slug;
                    syncCanonicalUrl();

                }
            );



        /*
        |--------------------------------------------------------------------------
        | Save Product
        |--------------------------------------------------------------------------
        */

        document
            .getElementById(
                'save-product'
            )
            .addEventListener(
                'click',
                async function () {

                    clearFormError();


                    const canonicalUrl = canonicalInput.value.trim();
                    const id =
                        document
                            .getElementById(
                                'product-id'
                            )
                            .value;


                    const layoutValue =
                        layoutSelect.value;


                    const payload = {

                        name:
                            document
                                .getElementById(
                                    'product-name'
                                )
                                .value
                                .trim(),

                        slug:
                            document
                                .getElementById(
                                    'product-slug'
                                )
                                .value
                                .trim(),

                        product_code:
                            document
                                .getElementById(
                                    'product-code'
                                )
                                .value
                                .trim()
                            || null,

                        meta_title:
                            document
                                .getElementById(
                                    'product-meta-title'
                                )
                                .value
                                .trim()
                            || null,

                        meta_keywords:
                            document
                                .getElementById(
                                    'product-meta-keywords'
                                )
                                .value
                                .trim()
                            || null,

                        meta_description:
                            document
                                .getElementById(
                                    'product-meta-description'
                                )
                                .value
                                .trim()
                            || null,

                        meta_robots: document.getElementById('product-meta-robots').value || undefined,
                        canonical_url: canonicalUrl && canonicalUrl !== defaultCanonicalUrl() ? canonicalUrl : null,
                        structured_data: collectStructuredData(),

                        product_layout_id:
                            layoutValue
                                ? Number(
                                    layoutValue
                                )
                                : null,

                        status:
                            document
                                .getElementById(
                                    'product-status'
                                )
                                .value,

                        shipping_fee: Number(document.getElementById('product-shipping-fee').value),
                        unit_surcharge: Number(document.getElementById('product-unit-surcharge').value),
                        discount_percent: Number(document.getElementById('product-discount-percent').value),
                        discount_starts_at: document.getElementById('product-discount-starts-at').value || null,
                        discount_ends_at: document.getElementById('product-discount-ends-at').value || null,
                        shipping_free_minimum: document.getElementById('product-shipping-free-minimum').value === ''
                            ? null : Number(document.getElementById('product-shipping-free-minimum').value),

                        order_flow: document.getElementById('product-order-flow').value,
                        price_display_type:
                            document
                                .getElementById(
                                    'product-price-display-type'
                                )
                                .value,

                    };


                    /*
                     * Basic validation
                     */
                    if (!payload.name) {

                        showFormError(
                            'Product Name is required.'
                        );


                        return;

                    }


                    if (!payload.slug) {

                        showFormError(
                            'Slug is required.'
                        );


                        return;

                    }


                    /*
                     * Endpoint
                     */
                    const url =
                        id

                            ? `/api/v1/admin/products/${id}`

                            : '/api/v1/admin/products';


                    const method =
                        id

                            ? 'PUT'

                            : 'POST';


                    const button =
                        this;


                    try {

                        button.disabled =
                            true;


                        button.textContent =
                            'Saving...';


                        const response =
                            await fetch(
                                url,
                                {
                                    method:
                                        method,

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
                                        JSON.stringify(
                                            payload
                                        ),
                                }
                            );


                        const result =
                            await response.json();


                        if (!response.ok) {

                            throw result;

                        }


                        modal.modal(
                            'hide'
                        );


                        /*
                         * Reload
                         */
                        await loadProducts();


                        /*
                         * ถ้า Create และมี Layout
                         * สามารถถามว่าจะเข้า Content เลยไหม
                         */
                        if (
                            !id
                            &&
                            payload.product_layout_id
                            &&
                            result.data
                                ?.id
                        ) {

                            const goContent =
                                confirm(
                                    'Product created successfully.\n\nOpen Product Content Editor now?'
                                );


                            if (
                                goContent
                            ) {

                                window.location.href =
                                    `/admin/products/${result.data.id}/content`;

                            }

                        }

                    } catch (error) {

                        console.error(
                            error
                        );


                        showApiFormError(
                            error
                        );

                    } finally {

                        button.disabled =
                            false;


                        button.textContent =
                            'Save';

                    }

                }
            );



        /*
        |--------------------------------------------------------------------------
        | Delete Product
        |--------------------------------------------------------------------------
        */

        async function duplicateProduct(id, button)
        {
            button.disabled = true;
            button.textContent = 'Duplicating...';

            try {
                const response = await fetch(`/api/v1/admin/products/${id}/duplicate`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                });
                const result = await response.json();
                if (!response.ok) {
                    throw result;
                }

                await loadProducts();
                await loadProductLayouts();
                await openEditModal(result.data.id);
            } catch (error) {
                alert(formatApiError(error));
            } finally {
                button.disabled = false;
                button.textContent = 'Duplicate';
            }
        }

        async function deleteProduct(id)
        {
            const product =
                products.find(
                    item =>
                        String(item.id)
                        ===
                        String(id)
                );


            if (!product) {

                return;

            }


            if (
                !confirm(
                    `Delete product "${product.name}"?\n\nProduct content will also be deleted.`
                )
            ) {

                return;

            }


            try {

                const response =
                    await fetch(
                        `/api/v1/admin/products/${id}`,
                        {
                            method:
                                'DELETE',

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


                await loadProducts();

            } catch (error) {

                alert(
                    formatApiError(
                        error
                    )
                );

            }
        }



        /*
        |--------------------------------------------------------------------------
        | Bind Table Buttons
        |--------------------------------------------------------------------------
        */

        function bindProductButtons()
        {
            document.querySelectorAll('.duplicate-product').forEach(function (button) {
                button.onclick = function () {
                    duplicateProduct(this.dataset.id, this);
                };
            });

            document
                .querySelectorAll(
                    '.edit-product'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                openEditModal(
                                    this.dataset.id
                                );

                            };

                    }
                );


            document
                .querySelectorAll(
                    '.delete-product'
                )
                .forEach(
                    function (button) {

                        button.onclick =
                            function () {

                                deleteProduct(
                                    this.dataset.id
                                );

                            };

                    }
                );
        }



        /*
        |--------------------------------------------------------------------------
        | Reset
        |--------------------------------------------------------------------------
        */

        function resetProductForm()
        {
            editingProduct =
                null;


            originalLayoutId =
                null;


            document
                .getElementById(
                    'product-id'
                )
                .value =
                    '';


            document
                .getElementById(
                    'product-name'
                )
                .value =
                    '';


            document
                .getElementById(
                    'product-slug'
                )
                .value =
                    '';


            document
                .getElementById(
                    'product-code'
                )
                .value =
                    '';


            document
                .getElementById(
                    'product-meta-keywords'
                )
                .value =
                    '';


            document
                .getElementById(
                    'product-meta-description'
                )
                .value =
                    '';

            document.getElementById('product-meta-robots').value = 'index,follow';
            canonicalInput.value = '';
            syncCanonicalUrl();
            loadStructuredData(null);


            document
                .getElementById(
                    'product-status'
                )
                .value =
                    'draft';


            document
                .getElementById(
                    'product-price-display-type'
                )
                .value =
                    'with_tax';

            document.getElementById('product-shipping-fee').value = 800;
            document.getElementById('product-unit-surcharge').value = 0;
            document.getElementById('product-discount-percent').value = 0;
            document.getElementById('product-discount-starts-at').value = '';
            document.getElementById('product-discount-ends-at').value = '';
            document.getElementById('product-order-flow').value = 'direct';
            document.getElementById('product-shipping-fee-with-tax').value = 880;
            document.getElementById('product-shipping-free-minimum').value = 11000;


            layoutSelect.value =
                '';


            document
                .getElementById(
                    'selected-layout-info'
                )
                .classList
                .add(
                    'd-none'
                );


            document
                .getElementById(
                    'layout-change-warning'
                )
                .classList
                .add(
                    'd-none'
                );


            clearFormError();
        }



        /*
        |--------------------------------------------------------------------------
        | Error
        |--------------------------------------------------------------------------
        */

        function clearFormError()
        {
            const box =
                document.getElementById(
                    'product-form-error'
                );


            box.innerHTML =
                '';


            box.classList.add(
                'd-none'
            );
        }


        function showFormError(message)
        {
            const box =
                document.getElementById(
                    'product-form-error'
                );


            box.textContent =
                message;


            box.classList.remove(
                'd-none'
            );
        }


        function showApiFormError(error)
        {
            const box =
                document.getElementById(
                    'product-form-error'
                );


            if (
                error.errors
            ) {

                box.innerHTML =
                    Object
                        .values(
                            error.errors
                        )
                        .flat()
                        .map(
                            escapeHtml
                        )
                        .join(
                            '<br>'
                        );

            } else {

                box.textContent =
                    error.message
                    ?? 'An error occurred.';

            }


            box.classList.remove(
                'd-none'
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Helpers
        |--------------------------------------------------------------------------
        */

        function makeSlug(value)
        {
            return String(
                value
                ?? ''
            )
                .trim()
                .toLowerCase()
                .replace(
                    /[^a-z0-9]+/g,
                    '-'
                )
                .replace(
                    /^-+|-+$/g,
                    ''
                );
        }


        function formatDateTime(value)
        {
            if (!value) {

                return '-';

            }


            const date =
                new Date(
                    value
                );


            if (
                Number.isNaN(
                    date.getTime()
                )
            ) {

                return value;

            }


            return date
                .toLocaleString();
        }


        function formatApiError(error)
        {
            if (
                error.errors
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
                error.message
                ??
                'An error occurred.'
            );
        }


        function escapeHtml(value)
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

    }
);

</script>

@endpush
