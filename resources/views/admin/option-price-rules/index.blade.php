@extends('admin.layouts.app')

@section('title', 'Option Price Rules')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Option Price Rules</h1>
                <p class="text-muted mb-0">Product-specific additional pricing by option conditions and quantity.</p>
            </div>

            <a href="{{ route('admin.option-price-rules.create') }}" class="btn btn-primary">+ Add Option Price Rule</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @php($hasFilters = $filters['q'] !== '' || $filters['product'] !== '' || $filters['price_type'] !== '')

        <form method="GET" action="{{ route('admin.option-price-rules.index') }}" class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="col-md-5 mb-2 mb-md-0">
                        <label for="filter-q" class="small text-muted mb-1">Search</label>
                        <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Rule name, product, option name or code">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label for="filter-product" class="small text-muted mb-1">Product</label>
                        <select id="filter-product" name="product" class="form-control">
                            <option value="">All</option>
                            <option value="global" @selected($filters['product'] === 'global')>All products (global rules)</option>
                            @foreach ($productOptions as $product)
                                <option value="{{ $product->id }}" @selected($filters['product'] === (string) $product->id)>{{ $product->name }} | {{ $product->product_code ?: $product->slug }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label for="filter-price-type" class="small text-muted mb-1">Price Type</label>
                        <select id="filter-price-type" name="price_type" class="form-control">
                            <option value="">All</option>
                            <option value="per_order" @selected($filters['price_type'] === 'per_order')>Per order</option>
                            <option value="per_piece" @selected($filters['price_type'] === 'per_piece')>Per piece</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex">
                        <button type="submit" class="btn btn-primary flex-fill mr-2">Search</button>
                        @if ($hasFilters)
                            <a href="{{ route('admin.option-price-rules.index') }}" class="btn btn-outline-secondary">Clear</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Rule list</strong>
                <span class="text-muted small">{{ $rules->total() }} rule(s)</span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 70px;">No.</th>
                                <th>Product</th>
                                <th>Rule Name</th>
                                <th>Price Type</th>
                                <th>Replace Option</th>
                                <th>Conditions</th>
                                <th>Tax</th>
                                <th>Tiers</th>
                                <th style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rules as $rule)
                                <tr>
                                    <td>{{ $rules->firstItem() + $loop->index }}</td>
                                    <td>
                                        {{ $rule->product_id === null ? 'All products' : ($rule->product?->name ?? '-') }}
                                        <div class="small text-muted">{{ $rule->product?->slug }}</div>
                                    </td>
                                    <td>{{ $rule->rule_name }}</td>
                                    <td><span class="badge badge-info">{{ $rule->price_type === 'per_piece' ? 'Per piece' : 'Per order' }}</span></td>
                                    <td>
                                        {{ $rule->targetOption?->option_name ?? '-' }}
                                        <div class="small text-muted"><code>{{ $rule->targetOption?->option_code }}</code></div>
                                    </td>
                                    <td>
                                        @forelse ($rule->conditions as $condition)
                                            <span class="badge badge-light border mr-1 mb-1 option-rule-condition">{{ $condition->productOption?->option_name ?? '-' }}</span>
                                        @empty
                                            <span class="text-muted">Any</span>
                                        @endforelse
                                    </td>
                                    <td>{{ number_format((float) $rule->tax_rate, 2) }}%</td>
                                    <td>{{ $rule->tiers_count }}</td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.option-price-rules.edit', $rule) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" action="{{ route('admin.option-price-rules.destroy', ['optionPriceRule' => $rule] + array_filter($filters, static fn ($value) => $value !== '')) }}" class="d-inline" onsubmit="return confirm(this.dataset.confirmMessage);"
                                            data-confirm-message="Delete the price rule &quot;{{ $rule->rule_name }}&quot;{{ $rule->product_id === null ? ' for all products' : '' }}? Its conditions and price tiers will also be deleted.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">{{ $hasFilters ? 'No rules match your search.' : 'No Option Price Rules created yet.' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($rules->hasPages())
            <div class="mt-3">{{ $rules->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
@endsection

@push('styles')
    <style>
        .option-rule-condition {
            max-width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.5;
            text-align: left;
        }
    </style>
@endpush
