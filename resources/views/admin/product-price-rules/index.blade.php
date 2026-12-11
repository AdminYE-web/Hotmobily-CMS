@extends('admin.layouts.app')

@section('title', 'Product Price Rules')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Product Price Rules</h1>
                <p class="text-muted mb-0">Base product pricing by required options and quantity tiers.</p>
            </div>

            <a href="{{ route('admin.product-price-rules.create') }}" class="btn btn-primary">+ Add Product Price Rule</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @php($hasFilters = $filters['q'] !== '' || $filters['product'] !== '')

        <form method="GET" action="{{ route('admin.product-price-rules.index') }}" class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <label for="filter-q" class="small text-muted mb-1">Search</label>
                        <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Rule name, product, option name or code">
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <label for="filter-product" class="small text-muted mb-1">Product</label>
                        <select id="filter-product" name="product" class="form-control">
                            <option value="">All</option>
                            @foreach ($productOptions as $product)
                                <option value="{{ $product->id }}" @selected($filters['product'] === (string) $product->id)>{{ $product->name }} | {{ $product->product_code ?: $product->slug }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex">
                        <button type="submit" class="btn btn-primary flex-fill mr-2">Search</button>
                        @if ($hasFilters)
                            <a href="{{ route('admin.product-price-rules.index') }}" class="btn btn-outline-secondary">Clear</a>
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
                                <th>Required Options</th>
                                <th>Tax</th>
                                <th>Tiers</th>
                                <th style="width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rules as $rule)
                                <tr>
                                    <td>{{ $rules->firstItem() + $loop->index }}</td>
                                    <td>
                                        {{ $rule->product?->name ?? '-' }}
                                        <div class="small text-muted">{{ $rule->product?->slug }}</div>
                                    </td>
                                    <td>{{ $rule->rule_name }}</td>
                                    <td>
                                        @forelse ($rule->conditions as $condition)
                                            <span class="badge badge-light border mr-1 mb-1">{{ $condition->productOption?->option_name ?? '-' }}</span>
                                        @empty
                                            <span class="badge badge-light border">All options</span>
                                        @endforelse
                                    </td>
                                    <td>{{ number_format((float) $rule->tax_rate, 2) }}%</td>
                                    <td>{{ $rule->tiers_count }}</td>
                                    <td><a href="{{ route('admin.product-price-rules.edit', $rule) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">{{ $hasFilters ? 'No rules match your search.' : 'No Product Price Rules created yet.' }}</td></tr>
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
