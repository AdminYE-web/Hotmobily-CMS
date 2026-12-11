<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductPriceRule;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductPriceRuleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'product' => (string) $request->query('product', ''),
        ];

        $rules = ProductPriceRule::query()
            ->with([
                'product:id,name,slug',
                'conditions.productOption:id,option_name,option_code',
            ])
            ->withCount('tiers')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';

                $query->where(function ($query) use ($like): void {
                    $query->where('rule_name', 'like', $like)
                        ->orWhereHas('product', fn ($q) => $q->where('name', 'like', $like)->orWhere('slug', 'like', $like))
                        ->orWhereHas('conditions.productOption', fn ($q) => $q->where('option_name', 'like', $like)->orWhere('option_code', 'like', $like));
                });
            })
            ->when(ctype_digit($filters['product']), fn ($query) => $query->where('product_id', (int) $filters['product']))
            ->orderBy('product_id')
            ->orderBy('rule_name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.product-price-rules.index', [
            'rules' => $rules,
            'filters' => $filters,
            'productOptions' => Product::query()->orderBy('name')->get(['id', 'name', 'product_code', 'slug']),
        ]);
    }

    public function create(): View
    {
        $products = $this->products();

        return view('admin.product-price-rules.form', [
            'rule' => new ProductPriceRule(['tax_rate' => 10]),
            'products' => $products,
            'productCatalog' => $this->productCatalog($products),
            'selectedConditionIds' => [],
            'displayTierIndex' => 0,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->validateRuleDetails($data);

        $rule = DB::transaction(function () use ($data): ProductPriceRule {
            return $this->persistRule(new ProductPriceRule(), $data);
        });

        return redirect()
            ->route('admin.product-price-rules.index')
            ->with('status', "Product Price Rule {$rule->rule_name} was created.");
    }

    public function edit(ProductPriceRule $productPriceRule): View
    {
        $productPriceRule->load(['conditions', 'tiers']);
        $products = $this->products();
        $displayTierIndex = $productPriceRule->tiers->search(static fn ($tier): bool => $tier->is_display);

        return view('admin.product-price-rules.form', [
            'rule' => $productPriceRule,
            'products' => $products,
            'productCatalog' => $this->productCatalog($products),
            'selectedConditionIds' => $productPriceRule->conditions
                ->pluck('product_option_id')
                ->map(static fn ($id): int => (int) $id)
                ->all(),
            'displayTierIndex' => $displayTierIndex === false ? 0 : $displayTierIndex,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, ProductPriceRule $productPriceRule): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->validateRuleDetails($data);

        DB::transaction(function () use ($data, $productPriceRule): void {
            $this->persistRule($productPriceRule, $data);
        });

        return redirect()
            ->route('admin.product-price-rules.index')
            ->with('status', "Product Price Rule {$productPriceRule->rule_name} was updated.");
    }

    /** @return EloquentCollection<int, Product> */
    private function products(): EloquentCollection
    {
        return Product::query()
            ->with([
                'optionGroupAssignments.optionGroup.productOptions',
                'optionGroupAssignments.items.productOption',
            ])
            ->orderBy('name')
            ->get();
    }

    private function productWithOptions(int $productId): Product
    {
        return Product::query()
            ->with([
                'optionGroupAssignments.optionGroup.productOptions',
                'optionGroupAssignments.items.productOption',
            ])
            ->findOrFail($productId);
    }

    /** @param EloquentCollection<int, Product> $products */
    private function productCatalog(EloquentCollection $products): Collection
    {
        return $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'groups' => $this->groupsForProduct($product)->all(),
        ])->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function groupsForProduct(Product $product): Collection
    {
        return $product->optionGroupAssignments
            ->filter(static fn ($assignment): bool => $assignment->optionGroup !== null && $assignment->optionGroup->is_active)
            ->sortBy('sort_order')
            ->values()
            ->map(function ($assignment): array {
                $group = $assignment->optionGroup;
                $options = $assignment->has_option_configuration
                    ? $assignment->items
                        ->filter(static fn ($item): bool => $item->productOption !== null && $item->is_active && $item->productOption->is_active)
                        ->sortBy('sort_order')
                        ->map(static fn ($item) => $item->productOption)
                    : $group->productOptions->where('is_active', true);

                return [
                    'group_code' => $group->group_code,
                    'group_name' => $group->group_name,
                    'options' => $options
                        ->unique('id')
                        ->values()
                        ->map(static fn ($option): array => [
                            'id' => $option->id,
                            'option_code' => $option->option_code,
                            'option_name' => $option->option_name,
                        ])
                        ->all(),
                ];
            });
    }

    /** @return array<string, mixed> */
    private function validatedData(Request $request): array
    {
        $request->mergeIfMissing(['applies_to' => 'selected_options']);

        return $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rule_name' => ['required', 'string', 'max:255'],
            'applies_to' => ['required', 'in:all_options,selected_options'],
            'condition_product_option_ids' => ['exclude_unless:applies_to,selected_options', 'required', 'array', 'min:1'],
            'condition_product_option_ids.*' => ['integer', 'distinct', 'exists:product_options,id'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tiers' => ['required', 'array', 'min:1'],
            'tiers.*.quantity' => ['required', 'integer', 'min:1', 'distinct'],
            'tiers.*.price_type' => ['nullable', 'in:per_piece,fixed_total'],
            'tiers.*.max_quantity' => ['exclude_unless:tiers.*.price_type,fixed_total', 'required', 'integer', 'max:2147483647', 'gte:tiers.*.quantity'],
            'tiers.*.unit_price' => ['required', 'numeric', 'min:0'],
            'tiers.*.unit_price_with_tax' => ['required', 'numeric', 'min:0'],
            'display_tier_index' => ['required', 'integer', 'min:0'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function validateRuleDetails(array $data): void
    {
        if ($data['applies_to'] === 'selected_options') {
            $product = $this->productWithOptions($data['product_id']);
            $validOptionIds = $this->groupsForProduct($product)->pluck('options')->flatten(1)->pluck('id');

            if (collect($data['condition_product_option_ids'])->diff($validOptionIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'condition_product_option_ids' => 'Every required option must belong to an active Option Group assigned to this product.',
                ]);
            }
        }

        if (! array_key_exists((int) $data['display_tier_index'], $data['tiers'])) {
            throw ValidationException::withMessages([
                'display_tier_index' => 'Choose a price tier to display.',
            ]);
        }

        $previousMax = 0;
        foreach (collect($data['tiers'])->filter(static fn (array $tier): bool => isset($tier['max_quantity']))->sortBy('quantity') as $index => $tier) {
            if ((int) $tier['quantity'] <= $previousMax) {
                throw ValidationException::withMessages([
                    "tiers.$index.max_quantity" => 'Fixed total quantity ranges must not overlap.',
                ]);
            }
            $previousMax = (int) $tier['max_quantity'];
        }
    }

    /** @param array<string, mixed> $data */
    private function persistRule(ProductPriceRule $rule, array $data): ProductPriceRule
    {
        // Serialize saves for a product so two requests cannot create a default rule at the same time.
        Product::query()->lockForUpdate()->findOrFail($data['product_id']);
        if ($data['applies_to'] === 'all_options' && ProductPriceRule::query()
            ->where('product_id', $data['product_id'])
            ->when($rule->exists, fn ($query) => $query->whereKeyNot($rule->getKey()))
            ->doesntHave('conditions')->exists()) {
            throw ValidationException::withMessages([
                'applies_to' => 'This product already has an All options price rule. Edit that rule to change the default prices.',
            ]);
        }

        $rule->fill([
            'product_id' => $data['product_id'],
            'rule_name' => $data['rule_name'],
            'tax_rate' => $data['tax_rate'],
        ])->save();

        $rule->conditions()->delete();
        foreach ($data['condition_product_option_ids'] ?? [] as $optionId) {
            $rule->conditions()->create(['product_option_id' => $optionId]);
        }

        $displayTierIndex = (int) $data['display_tier_index'];
        $rule->tiers()->delete();
        foreach ($data['tiers'] as $index => $tier) {
            $rule->tiers()->create([
                'quantity' => $tier['quantity'],
                'max_quantity' => $tier['max_quantity'] ?? null,
                'unit_price' => $tier['unit_price'],
                'unit_price_with_tax' => floor((float) $tier['unit_price_with_tax']),
                'is_display' => (int) $index === $displayTierIndex,
            ]);
        }

        return $rule;
    }
}
