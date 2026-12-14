@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Product Price Rule' : 'Add Product Price Rule')

@php
    $oldTiers = old('tiers');
    $initialTiers = $oldTiers !== null
        ? collect($oldTiers)->values()->all()
        : $rule->tiers->map(static fn ($tier): array => [
            'quantity' => $tier->quantity,
            'price_type' => $tier->max_quantity === null ? 'per_piece' : 'fixed_total',
            'max_quantity' => $tier->max_quantity,
            'unit_price' => $tier->unit_price,
            'unit_price_with_tax' => $tier->unit_price_with_tax,
        ])->values()->all();

    if ($initialTiers === []) {
        $initialTiers = [[
            'quantity' => '',
            'unit_price' => '',
            'unit_price_with_tax' => '',
        ]];
    }

    $initialProductId = (int) old('product_id', $rule->product_id);
    $initialScope = old('applies_to', $isEditing && $selectedConditionIds === [] ? 'all_options' : 'selected_options');
    $initialConditionIds = collect(old('condition_product_option_ids', $selectedConditionIds))
        ->map(static fn ($id): int => (int) $id)
        ->values()
        ->all();
    $initialDisplayTierIndex = (int) old('display_tier_index', $displayTierIndex);
    $initialTaxRate = old('tax_rate', $rule->tax_rate ?? 10);
@endphp

@section('content')
    <div class="container-fluid product-price-rule-form">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">{{ $isEditing ? 'Edit Product Price Rule' : 'Add Product Price Rule' }}</h1>
                <p class="text-muted mb-0">Set product prices for the selected options.</p>
            </div>

            <a href="{{ route('admin.product-price-rules.index') }}" class="btn btn-outline-secondary">&larr; Back</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <div>Unable to save this Product Price Rule.</div>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEditing ? route('admin.product-price-rules.update', $rule) : route('admin.product-price-rules.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <section class="rule-section">
                <h2>Rule Information</h2>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label id="product-id-label" for="product_id">Product <span class="text-danger">*</span></label>
                        <select id="product_id" name="product_id" class="form-control @error('product_id') is-invalid @enderror" required>
                            <option value="">-- Select Product --</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected($initialProductId === (int) $product->id)>
                                    {{ $product->name }} | {{ $product->slug }}
                                </option>
                            @endforeach
                        </select>
                        @include('admin.partials.searchable-select', [
                            'selectId' => 'product_id',
                            'labelId' => 'product-id-label',
                            'searchLabel' => 'Search products by name or slug',
                            'searchPlaceholder' => 'Search by name or slug',
                        ])
                        @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="rule_name">Rule Name <span class="text-danger">*</span></label>
                        <input id="rule_name" name="rule_name" type="text" value="{{ old('rule_name', $rule->rule_name) }}" class="form-control @error('rule_name') is-invalid @enderror" placeholder="For example, Horizontal + Green" maxlength="255" required>
                        @error('rule_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <section class="rule-section">
                <div class="form-group mb-0">
                    <label for="applies_to">Applies to</label>
                    <select id="applies_to" name="applies_to" class="form-control @error('applies_to') is-invalid @enderror" required>
                        <option value="selected_options" @selected($initialScope === 'selected_options')>Selected options</option>
                        <option value="all_options" @selected($initialScope === 'all_options')>All options</option>
                    </select>
                    @error('applies_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <fieldset id="required-options" class="mt-3" @if($initialScope === 'all_options') hidden disabled @endif>
                    <legend class="h6">Required Options</legend>
                    <p class="text-muted">Select the options that must all be chosen for this rule to apply.</p>
                    <div id="condition-options" class="condition-panel"></div>
                    <div id="no-product-message" class="alert alert-warning mt-3 mb-0">Select a Product to load its assigned Product Options.</div>
                    @error('condition_product_option_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </fieldset>
                <p id="all-options-description" class="text-muted mt-3 mb-0" @if($initialScope !== 'all_options') hidden @endif>Default price for every option. Matching Selected options rules take priority.</p>
            </section>

            <section class="rule-section">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="mb-1">Price Tiers</h2>
                        <p class="text-muted small mb-0">Use Fixed total to charge one amount for any quantity within the specified range. Enter either price to calculate the other using Auto Tax.</p>
                    </div>
                    <div class="form-inline">
                        <label for="tax_rate" class="mr-2 mb-0">Auto Tax</label>
                        <div class="input-group" style="width: 125px;">
                            <input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="100" value="{{ $initialTaxRate }}" class="form-control @error('tax_rate') is-invalid @enderror" required>
                            <div class="input-group-append"><span class="input-group-text">%</span></div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center mb-3" style="gap:8px">
                    <button id="import-tier-csv" type="button" class="btn btn-outline-primary">Upload CSV</button>
                    <input id="tier-csv-file" type="file" accept=".csv,text/csv" hidden>
                    <small class="text-muted">CSV columns: Quantity, Unit Price (excluding tax). Import replaces the current tiers and calculates tax-inclusive prices using Auto Tax.</small>
                </div>
                <div id="tier-csv-status" class="small mb-3" role="status" aria-live="polite" hidden></div>

                <div class="tier-table-wrap">
                    <table class="table tier-table mb-0">
                        <thead>
                            <tr>
                                <th>Price Type</th>
                                <th>Min Qty</th>
                                <th>Max Qty</th>
                                <th>Price Before Tax</th>
                                <th>Price With Tax</th>
                                <th>Display</th>
                                <th style="width: 100px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tier-rows"></tbody>
                    </table>
                </div>
                @error('display_tier_index')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                <button id="add-tier" type="button" class="btn btn-outline-secondary mt-3">+ Add Tier</button>
            </section>

            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary px-4">{{ $isEditing ? 'Update Product Price Rule' : 'Add Product Price Rule' }}</button>
            </div>
        </form>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('admin/css/searchable-select.css') }}?v={{ filemtime(public_path('admin/css/searchable-select.css')) }}">
    <style>
        .product-price-rule-form { max-width: 1280px; }
        .rule-section { border-top: 1px solid #dce1e9; padding: 1.35rem 0 1.55rem; }
        .rule-section h2 { font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem; }
        .condition-panel { border: 1px solid #dce1e9; border-radius: .55rem; padding: 1rem; min-height: 180px; }
        .condition-group { margin-bottom: 1.2rem; }
        .condition-group:last-child { margin-bottom: 0; }
        .condition-group-title { font-weight: 700; border-bottom: 1px solid #d4dae3; padding-bottom: .55rem; margin-bottom: .5rem; }
        .condition-option { display: block; color: #174a9c; margin: .4rem 0; }
        .condition-option input { margin-right: .45rem; }
        .tier-table-wrap { border: 1px solid #cfd8e5; border-radius: .55rem; overflow-x: auto; }
        .tier-table { min-width: 790px; }
        .tier-table thead { background: #f5f8fb; }
        .tier-table th { color: #193b63; font-size: .88rem; border-bottom: 1px solid #cfd8e5; }
        .tier-table td { vertical-align: middle; border-top: 1px solid #e8edf3; }
        .tier-table .input-group-text { background: #f5f8fb; }
        .remove-tier { color: #c82333; border-color: #f0aab2; background: #fff; }
        .remove-tier:hover { color: #fff; background: #c82333; }
        @media (max-width: 767.98px) {
            .tier-table-wrap { overflow-x: auto; }
            .tier-table { min-width: 850px; }
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('admin/js/price-tier-csv.js') }}?v={{ filemtime(public_path('admin/js/price-tier-csv.js')) }}"></script>
    <script src="{{ asset('admin/js/searchable-select.js') }}?v={{ filemtime(public_path('admin/js/searchable-select.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const catalog = @json($productCatalog);
            const productSelect = document.getElementById('product_id');
            window.bindAdminSearchableSelect?.(productSelect);
            const scope = document.getElementById('applies_to');
            const requiredOptions = document.getElementById('required-options');
            const conditionOptions = document.getElementById('condition-options');
            const noProductMessage = document.getElementById('no-product-message');
            const tierRows = document.getElementById('tier-rows');
            const taxRate = document.getElementById('tax_rate');
            let conditionIds = @json($initialConditionIds).map(Number);
            let displayTierIndex = Number(@json($initialDisplayTierIndex));
            let tiers = @json($initialTiers);

            const escapeHtml = function (value) {
                const element = document.createElement('div');
                element.textContent = String(value ?? '');
                return element.innerHTML;
            };

            const currentProduct = function () {
                return catalog.find(function (product) { return Number(product.id) === Number(productSelect.value); });
            };

            const renderConditions = function () {
                const allOptions = scope.value === 'all_options';
                requiredOptions.hidden = allOptions;
                requiredOptions.disabled = allOptions;
                document.getElementById('all-options-description').hidden = !allOptions;
                const product = currentProduct();
                if (!product) {
                    conditionOptions.innerHTML = '';
                    noProductMessage.classList.remove('d-none');
                    return;
                }

                noProductMessage.classList.add('d-none');
                conditionOptions.innerHTML = product.groups.map(function (group) {
                    if (!group.options.length) return '';
                    const options = group.options.map(function (option) {
                        const checked = conditionIds.includes(Number(option.id));
                        return `<label class="condition-option">
                            <input type="checkbox" name="condition_product_option_ids[]" value="${option.id}" ${checked ? 'checked' : ''}>
                            ${escapeHtml(option.option_name)} <code>${escapeHtml(option.option_code)}</code>
                        </label>`;
                    }).join('');
                    return `<div class="condition-group">
                        <div class="condition-group-title">${escapeHtml(group.group_name)} <code>${escapeHtml(group.group_code)}</code></div>
                        ${options}
                    </div>`;
                }).join('') || '<div class="text-muted small">This Product has no active Product Options assigned.</div>';

                conditionOptions.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        const id = Number(input.value);
                        conditionIds = input.checked
                            ? [...new Set(conditionIds.concat(id))]
                            : conditionIds.filter(function (conditionId) { return conditionId !== id; });
                    });
                });
            };

            const captureTiers = function () {
                tiers = Array.from(tierRows.querySelectorAll('tr')).map(function (row) {
                    return {
                        quantity: row.querySelector('[data-field="quantity"]').value,
                        price_type: row.querySelector('[data-field="price_type"]').value,
                        max_quantity: row.querySelector('[data-field="max_quantity"]').value,
                        unit_price: row.querySelector('[data-field="unit_price"]').value,
                        unit_price_with_tax: row.querySelector('[data-field="unit_price_with_tax"]').value,
                        unit_price_with_tax_manual: row.querySelector('[data-field="unit_price_with_tax"]').dataset.manual === '1',
                    };
                });
            };

            const wholeTaxPrice = function (value) {
                if (String(value ?? '').trim() === '') return '';
                const number = Number(value);
                return Number.isFinite(number) ? String(Math.floor(number)) : '';
            };
            const recalculateTax = function (row, force) {
                const price = parseFloat(row.querySelector('[data-field="unit_price"]').value);
                const withTax = row.querySelector('[data-field="unit_price_with_tax"]');
                if (force || withTax.dataset.manual !== '1') {
                    const rate = parseFloat(taxRate.value) || 0;
                    // Prices and tax rates have two decimal places; scale first to avoid floating-point underflow at whole yen.
                    withTax.value = Number.isFinite(price) ? String(Math.floor(Math.round(price * 100) * (10000 + Math.round(rate * 100)) / 1000000)) : '';
                }
            };

            const recalculatePrice = function (row) {
                const withTax = parseFloat(row.querySelector('[data-field="unit_price_with_tax"]').value);
                const price = row.querySelector('[data-field="unit_price"]');
                const rate = parseFloat(taxRate.value) || 0;
                const divisor = 1 + rate / 100;

                price.value = Number.isFinite(withTax) && divisor > 0
                    ? (withTax / divisor).toFixed(2)
                    : '';
            };

            const renderTiers = function () {
                if (displayTierIndex >= tiers.length) displayTierIndex = 0;
                tierRows.innerHTML = tiers.map(function (tier, index) {
                    const isFixed = tier.price_type === 'fixed_total';
                    return `<tr>
                        <td><select name="tiers[${index}][price_type]" data-field="price_type" class="form-control" aria-label="Price type">
                            <option value="per_piece">Per piece</option>
                            <option value="fixed_total" ${isFixed ? 'selected' : ''}>Fixed total</option>
                        </select></td>
                        <td><input name="tiers[${index}][quantity]" data-field="quantity" type="number" min="1" step="1" value="${escapeHtml(tier.quantity)}" class="form-control" aria-label="Minimum quantity" required></td>
                        <td><input name="tiers[${index}][max_quantity]" data-field="max_quantity" type="number" min="1" step="1" value="${escapeHtml(tier.max_quantity)}" class="form-control" aria-label="Maximum quantity" ${isFixed ? 'required' : 'disabled'}></td>
                        <td><div class="input-group"><div class="input-group-prepend"><span class="input-group-text">&#165;</span></div><input name="tiers[${index}][unit_price]" data-field="unit_price" type="number" min="0" step="0.01" value="${escapeHtml(tier.unit_price)}" class="form-control" required></div></td>
                        <td><div class="input-group"><div class="input-group-prepend"><span class="input-group-text">&#165;</span></div><input name="tiers[${index}][unit_price_with_tax]" data-field="unit_price_with_tax" data-manual="${tier.unit_price_with_tax_manual ? '1' : ''}" type="number" min="0" step="1" value="${escapeHtml(wholeTaxPrice(tier.unit_price_with_tax))}" class="form-control" required></div></td>
                        <td class="text-center"><input type="radio" name="display_tier_index" value="${index}" ${index === displayTierIndex ? 'checked' : ''} aria-label="Display this tier"></td>
                        <td><button type="button" class="btn btn-sm remove-tier">Remove</button></td>
                    </tr>`;
                }).join('');

                tierRows.querySelectorAll('tr').forEach(function (row) {
                    const priceType = row.querySelector('[data-field="price_type"]');
                    const minQuantity = row.querySelector('[data-field="quantity"]');
                    const maxQuantity = row.querySelector('[data-field="max_quantity"]');
                    const price = row.querySelector('[data-field="unit_price"]');
                    const withTax = row.querySelector('[data-field="unit_price_with_tax"]');
                    const updateRange = function () {
                        const fixed = priceType.value === 'fixed_total';
                        maxQuantity.disabled = !fixed;
                        maxQuantity.required = fixed;
                        maxQuantity.min = minQuantity.value || '1';
                        price.setAttribute('aria-label', fixed ? 'Fixed total before tax' : 'Unit price before tax');
                        withTax.setAttribute('aria-label', fixed ? 'Fixed total with tax' : 'Unit price with tax');
                    };
                    updateRange();
                    priceType.addEventListener('change', updateRange);
                    minQuantity.addEventListener('input', updateRange);
                    price.addEventListener('input', function () { recalculateTax(row, false); });
                    withTax.addEventListener('input', function () {
                        withTax.dataset.manual = '1';
                        recalculatePrice(row);
                    });
                    withTax.addEventListener('change', function () {
                        const value = wholeTaxPrice(withTax.value);
                        if (withTax.value !== value) {
                            withTax.value = value;
                            recalculatePrice(row);
                        }
                    });
                    row.querySelectorAll('input[data-field]').forEach(function (input) {
                        input.addEventListener('keydown', function (event) {
                            if (event.key !== 'Enter' || event.isComposing) return;

                            event.preventDefault();
                            const field = input.dataset.field;
                            const nextRow = row.nextElementSibling;
                            const nextInput = nextRow && nextRow.querySelector(`[data-field="${field}"]`);

                            if (nextRow) {
                                (nextInput?.disabled ? nextRow.querySelector('[data-field="quantity"]') : nextInput)?.focus();
                                return;
                            }

                            appendTier(field);
                        });
                    });
                    row.querySelector('input[name="display_tier_index"]').addEventListener('change', function (event) {
                        displayTierIndex = Number(event.target.value);
                    });
                    row.querySelector('.remove-tier').addEventListener('click', function () {
                        captureTiers();
                        const removeIndex = Array.from(tierRows.children).indexOf(row);
                        if (tiers.length > 1) {
                            tiers.splice(removeIndex, 1);
                            displayTierIndex = displayTierIndex === removeIndex
                                ? 0
                                : (displayTierIndex > removeIndex ? displayTierIndex - 1 : displayTierIndex);
                        }
                        renderTiers();
                    });
                    if (!withTax.value && price.value) recalculateTax(row, true);
                });
            };

            const appendTier = function (focusField) {
                captureTiers();
                tiers.push({ quantity: '', price_type: focusField === 'max_quantity' ? 'fixed_total' : 'per_piece', unit_price: '', unit_price_with_tax: '' });
                renderTiers();

                if (focusField) {
                    tierRows.lastElementChild.querySelector(`[data-field="${focusField}"]`).focus();
                }
            };

            productSelect.addEventListener('change', function () {
                conditionIds = [];
                renderConditions();
            });
            scope.addEventListener('change', renderConditions);
            taxRate.addEventListener('input', function () {
                tierRows.querySelectorAll('tr').forEach(function (row) {
                    const withTax = row.querySelector('[data-field="unit_price_with_tax"]');
                    if (withTax.dataset.manual === '1') {
                        recalculatePrice(row);
                    } else {
                        recalculateTax(row, false);
                    }
                });
            });
            document.getElementById('add-tier').addEventListener('click', function () {
                appendTier();
            });
            const csvButton = document.getElementById('import-tier-csv');
            const csvFile = document.getElementById('tier-csv-file');
            const csvStatus = document.getElementById('tier-csv-status');
            csvButton.addEventListener('click', function () {csvFile.click();});
            csvFile.addEventListener('change', async function () {
                const file = csvFile.files[0];
                if (!file) return;
                csvButton.disabled = true;
                csvFile.disabled = true;
                try {
                    if (file.size > 1024 * 1024) throw Error('Maximum CSV file size is 1 MB.');
                    const imported = window.PriceTierCsv.parse(await file.text());
                    const hasCurrentValues = Array.from(tierRows.querySelectorAll('input[data-field]:enabled')).some(input => input.value.trim() !== '');
                    if (hasCurrentValues && !confirm(`Replace the current price tiers with ${imported.length} rows from "${file.name}"?`)) return;
                    tiers = imported;
                    displayTierIndex = 0;
                    renderTiers();
                    csvStatus.className = 'small mb-3 text-success';
                    csvStatus.textContent = `${file.name}: imported ${imported.length} price tiers. Tax-inclusive prices calculated using Auto Tax. Save the rule to apply.`;
                    csvStatus.hidden = false;
                } catch (error) {
                    csvStatus.className = 'small mb-3 text-danger';
                    csvStatus.textContent = error.message;
                    csvStatus.hidden = false;
                } finally {
                    csvButton.disabled = false;
                    csvFile.disabled = false;
                    csvFile.value = '';
                }
            });

            renderConditions();
            renderTiers();
        });
    </script>
@endpush
