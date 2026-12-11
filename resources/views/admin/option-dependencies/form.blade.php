@extends('admin.layouts.app')

@section('title', $isEditing ? 'Edit Option Dependency' : 'Add Option Dependency')

@php
    $contextParameters = $product ? ['product' => $product->id] : [];
    $backUrl = $product
        ? route('admin.products.options.edit', $product).'#option-dependencies'
        : route('admin.option-dependencies.index');
    $optionTargets = $productOptions->map(static fn ($option): array => [
        'id' => $option->id,
        'label' => ($option->optionGroup?->group_name ?? '-') . ' / ' . $option->option_name . ' (' . $option->option_code . ')',
    ])->values();
    $groupTargets = $optionGroups->map(static fn ($group): array => [
        'id' => $group->id,
        'label' => $group->group_name . ' (' . $group->group_code . ')',
    ])->values();
    $selectedTargetType = old('target_type', $dependency->target_type ?? 'option');
    $selectedTargetId = old(
        'target_id',
        $selectedTargetType === 'group'
            ? $dependency->target_option_group_id
            : $dependency->target_product_option_id
    );
@endphp

@section('content')
    <div class="container-fluid option-dependency-form">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">{{ $isEditing ? 'Edit Option Dependency' : 'Add Option Dependency' }}</h1>
                <p class="text-muted mb-0">Apply an action when the customer selects a Trigger Option.</p>
                @if($product)
                    <p class="mb-0 mt-1">{{ $product->name }} <span class="text-muted">/ {{ $product->slug }}</span></p>
                @endif
            </div>
            <a href="{{ $backUrl }}" class="btn btn-outline-secondary">&larr; {{ $product ? 'Manage Options' : 'Back' }}</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <div>Unable to save this Option Dependency.</div>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEditing ? route('admin.option-dependencies.update', [$dependency, ...$contextParameters]) : route('admin.option-dependencies.store', $contextParameters) }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <section class="dependency-section">
                <h2>Dependency Setting</h2>

                <div class="form-group mb-4">
                    <label for="scope">Applies to <span class="text-danger">*</span></label>
                    <select id="scope" name="scope" class="form-control @error('scope') is-invalid @enderror" required>
                        @if($product)
                            <option value="product" @selected(old('scope', $dependency->product_id ? 'product' : 'all') === 'product')>This product only</option>
                        @endif
                        <option value="all" @selected(old('scope', $dependency->product_id ? 'product' : 'all') === 'all')>All products</option>
                    </select>
                    <small class="form-text text-muted">All products applies wherever the same trigger and target are available.</small>
                    @error('scope')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group mb-4">
                    <label id="trigger-label" for="trigger_product_option_id">Trigger Option <span class="text-danger">*</span></label>
                    <select id="trigger_product_option_id" name="trigger_product_option_id" class="form-control @error('trigger_product_option_id') is-invalid @enderror" required>
                        <option value="">-- Select Trigger Option --</option>
                        @foreach ($productOptions as $option)
                            <option value="{{ $option->id }}" @selected((string) old('trigger_product_option_id', $dependency->trigger_product_option_id) === (string) $option->id)>
                                {{ $option->optionGroup?->group_name }} / {{ $option->option_name }} ({{ $option->option_code }})
                            </option>
                        @endforeach
                    </select>
                    @include('admin.partials.searchable-select', ['selectId' => 'trigger_product_option_id', 'labelId' => 'trigger-label', 'searchLabel' => 'Search trigger options'])
                    @error('trigger_product_option_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="target_type">Target Type <span class="text-danger">*</span></label>
                        <select id="target_type" name="target_type" class="form-control @error('target_type') is-invalid @enderror" required>
                            <option value="option" @selected($selectedTargetType === 'option')>Option - Show only option</option>
                            <option value="group" @selected($selectedTargetType === 'group')>Group - Apply to entire Option Group</option>
                        </select>
                        @error('target_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group col-md-6">
                        <label for="action_type">Action Type <span class="text-danger">*</span></label>
                        <select id="action_type" name="action_type" class="form-control @error('action_type') is-invalid @enderror" required>
                            <option value="show" @selected(old('action_type', $dependency->action_type) === 'show')>Show target</option>
                            <option value="hide" @selected(old('action_type', $dependency->action_type) === 'hide')>Hide target</option>
                            <option value="lock" @selected(old('action_type', $dependency->action_type) === 'lock')>Lock target</option>
                            <option value="unlock" @selected(old('action_type', $dependency->action_type) === 'unlock')>Unlock target when selected</option>
                            <option value="disable" @selected(old('action_type', $dependency->action_type) === 'disable')>Disable target</option>
                        </select>
                        <small class="form-text text-muted">Unlock keeps the target locked until a matching Trigger Option is selected.</small>
                        @error('action_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label id="target-label" for="target_id"><span data-target-kind>Target {{ $selectedTargetType === 'group' ? 'Group' : 'Option' }}</span> <span class="text-danger">*</span></label>
                    <select id="target_id" name="target_id" class="form-control @error('target_id') is-invalid @enderror" required>
                        <option value="">-- Select Target {{ $selectedTargetType === 'group' ? 'Group' : 'Option' }} --</option>
                        @foreach ($selectedTargetType === 'group' ? $groupTargets : $optionTargets as $item)
                            <option value="{{ $item['id'] }}" @selected((string) $selectedTargetId === (string) $item['id'])>{{ $item['label'] }}</option>
                        @endforeach
                    </select>
                    @include('admin.partials.searchable-select', ['selectId' => 'target_id', 'labelId' => 'target-label', 'searchLabel' => 'Search targets'])
                    @error('target_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </section>

            <section class="dependency-section">
                <h2>Status</h2>
                <div class="status-box">
                    <div class="custom-control custom-checkbox">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" name="is_active" type="checkbox" value="1" class="custom-control-input" @checked(old('is_active', $dependency->is_active))>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>
            </section>

            <button type="submit" class="btn btn-primary px-4">{{ $isEditing ? 'Update Option Dependency' : 'Add Option Dependency' }}</button>
        </form>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('admin/css/searchable-select.css') }}?v={{ filemtime(public_path('admin/css/searchable-select.css')) }}">
    <style>
        .option-dependency-form { max-width: 1350px; }
        .dependency-section { border-top: 1px solid #dce1e9; padding: 1.35rem 0 1.55rem; }
        .dependency-section h2 { font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem; }
        .status-box { max-width: 660px; padding: .85rem .75rem; border: 1px solid #dce1e9; border-radius: .55rem; background: #f7f9fc; }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('admin/js/searchable-select.js') }}?v={{ filemtime(public_path('admin/js/searchable-select.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const targetType = document.getElementById('target_type');
            const target = document.getElementById('target_id');
            const targetLabel = document.querySelector('[data-target-kind]');
            const optionTargets = @json($optionTargets);
            const groupTargets = @json($groupTargets);

            targetType.addEventListener('change', () => {
                const isGroup = targetType.value === 'group';
                const items = isGroup ? groupTargets : optionTargets;
                const kind = isGroup ? 'Group' : 'Option';
                targetLabel.textContent = 'Target ' + kind;
                target.replaceChildren(
                    new Option(`-- Select Target ${kind} --`, ''),
                    ...items.map(item => new Option(item.label, item.id))
                );
                target.dispatchEvent(new Event('change', {bubbles: true}));
            });

            bindAdminSearchableSelect(document.getElementById('trigger_product_option_id'));
            bindAdminSearchableSelect(target);
        });
    </script>
@endpush
