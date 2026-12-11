<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OptionDependency;
use App\Models\OptionGroup;
use App\Models\ProductOption;
use App\Models\Product;
use App\Support\ProductOptionDependencies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OptionDependencyController extends Controller
{
    public function index(): View
    {
        return view('admin.option-dependencies.index', [
            'dependencies' => OptionDependency::query()
                ->with([
                    'product:id,name,slug',
                    'triggerOption.optionGroup:id,group_code,group_name',
                    'targetOption.optionGroup:id,group_code,group_name',
                    'targetGroup:id,group_code,group_name',
                ])
                ->latest('id')
                ->paginate(30),
        ]);
    }

    public function create(Request $request): View
    {
        $product = $this->contextProduct($request);

        return view('admin.option-dependencies.form', [
            'dependency' => new OptionDependency([
                'product_id' => $product?->getKey(),
                'target_type' => 'option',
                'action_type' => 'show',
                'is_active' => true,
            ]),
            ...$this->selectionData($product),
            'product' => $product,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = $this->contextProduct($request);
        $context = $product ? ProductOptionDependencies::forProduct($product) : null;
        OptionDependency::create($this->validatedData($request, $product, $context));

        return $this->backToDependencies($product)->with('status', 'Option Dependency was created.');
    }

    public function edit(Request $request, OptionDependency $optionDependency): View
    {
        $product = $this->contextProduct($request) ?? $optionDependency->product;
        $context = $product ? ProductOptionDependencies::forProduct($product) : null;
        abort_if($context && ! $context->query()->whereKey($optionDependency->id)->exists(), 404);

        return view('admin.option-dependencies.form', [
            'dependency' => $optionDependency,
            ...$this->selectionData($product, $context),
            'product' => $product,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, OptionDependency $optionDependency): RedirectResponse
    {
        $product = $this->contextProduct($request) ?? $optionDependency->product;
        $context = $product ? ProductOptionDependencies::forProduct($product) : null;
        abort_if($context && ! $context->query()->whereKey($optionDependency->id)->exists(), 404);
        $optionDependency->update($this->validatedData($request, $product, $context));

        return $this->backToDependencies($product)->with('status', 'Option Dependency was updated.');
    }

    private function contextProduct(Request $request): ?Product
    {
        $id = $request->query('product');
        if ($id === null) {
            return null;
        }

        abort_unless(is_string($id) && ctype_digit($id), 404);

        return Product::query()->findOrFail($id);
    }

    private function backToDependencies(?Product $product): RedirectResponse
    {
        return $product
            ? redirect()->to(route('admin.products.options.edit', $product).'#option-dependencies')
            : redirect()->route('admin.option-dependencies.index');
    }

    /** @return array{productOptions: \Illuminate\Support\Collection<int, ProductOption>, optionGroups: \Illuminate\Support\Collection<int, OptionGroup>} */
    private function selectionData(?Product $product, ?ProductOptionDependencies $context = null): array
    {
        if ($product) {
            $context ??= ProductOptionDependencies::forProduct($product);

            return ['productOptions' => $context->productOptions, 'optionGroups' => $context->optionGroups];
        }

        return [
            'productOptions' => ProductOption::query()
                ->with('optionGroup:id,group_code,group_name')
                ->orderBy('option_group_id')
                ->orderBy('option_name')
                ->get(),
            'optionGroups' => OptionGroup::query()
                ->orderBy('group_name')
                ->get(['id', 'group_code', 'group_name', 'is_active']),
        ];
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request, ?Product $product, ?ProductOptionDependencies $context): array
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in($product ? ['product', 'all'] : ['all'])],
            'trigger_product_option_id' => ['required', 'integer', 'exists:product_options,id'],
            'target_type' => ['required', Rule::in(['option', 'group'])],
            'target_id' => ['required', 'integer'],
            'action_type' => ['required', Rule::in(['show', 'hide', 'lock', 'unlock', 'disable'])],
        ]);

        $targetIsOption = $data['target_type'] === 'option';
        if ($context) {
            if (! $context->productOptions->contains('id', (int) $data['trigger_product_option_id'])) {
                throw ValidationException::withMessages([
                    'trigger_product_option_id' => 'Select a Trigger Option assigned to this product.',
                ]);
            }

            $targets = $targetIsOption ? $context->productOptions : $context->optionGroups;
            if (! $targets->contains('id', (int) $data['target_id'])) {
                throw ValidationException::withMessages([
                    'target_id' => 'Select a target assigned to this product.',
                ]);
            }
        }

        $targetExists = $targetIsOption
            ? ProductOption::query()->whereKey($data['target_id'])->exists()
            : OptionGroup::query()->whereKey($data['target_id'])->exists();

        if (! $targetExists) {
            throw ValidationException::withMessages([
                'target_id' => 'Select a valid target for the chosen Target Type.',
            ]);
        }

        if ($targetIsOption && (int) $data['target_id'] === (int) $data['trigger_product_option_id']) {
            throw ValidationException::withMessages([
                'target_id' => 'Trigger Option and Target Option cannot be the same Option.',
            ]);
        }

        return [
            'product_id' => $data['scope'] === 'product' ? $product->getKey() : null,
            'trigger_product_option_id' => $data['trigger_product_option_id'],
            'target_type' => $data['target_type'],
            'target_product_option_id' => $targetIsOption ? $data['target_id'] : null,
            'target_option_group_id' => $targetIsOption ? null : $data['target_id'],
            'action_type' => $data['action_type'],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
