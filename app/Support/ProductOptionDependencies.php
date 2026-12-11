<?php

namespace App\Support;

use App\Models\OptionDependency;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductOptionDependencies
{
    public function __construct(
        private readonly Product $product,
        public readonly Collection $optionGroups,
        public readonly Collection $productOptions,
    ) {}

    public static function forProduct(Product $product): self
    {
        $assignments = $product->optionGroupAssignments()
            ->with(['optionGroup:id,group_code,group_name,is_active', 'items:id,product_option_group_id,product_option_id'])
            ->get()
            ->keyBy('option_group_id');

        $configuredOptions = $assignments->map(fn ($assignment) => $assignment->has_option_configuration
            ? $assignment->items->pluck('product_option_id')->flip()
            : null);

        $options = ProductOption::query()
            ->whereIn('option_group_id', $assignments->keys())
            ->orderBy('option_group_id')
            ->orderBy('option_name')
            ->get(['id', 'option_group_id', 'option_code', 'option_name'])
            ->filter(function (ProductOption $option) use ($configuredOptions, $assignments): bool {
                $option->setRelation('optionGroup', $assignments[$option->option_group_id]->optionGroup);
                $configured = $configuredOptions[$option->option_group_id];

                return $configured === null || $configured->has($option->id);
            })
            ->values();

        return new self(
            $product,
            $assignments->pluck('optionGroup')->filter()->sortBy('group_name')->values(),
            $options,
        );
    }

    public function query(): Builder
    {
        $optionIds = $this->productOptions->pluck('id');
        $groupIds = $this->optionGroups->pluck('id');

        return OptionDependency::query()
            ->where(fn (Builder $query) => $query
                ->where('product_id', $this->product->getKey())
                ->orWhere(fn (Builder $global) => $global
                    ->whereNull('product_id')
                    ->whereIn('trigger_product_option_id', $optionIds)
                    ->where(fn (Builder $target) => $target
                        ->where(fn (Builder $option) => $option
                            ->where('target_type', 'option')
                            ->whereIn('target_product_option_id', $optionIds))
                        ->orWhere(fn (Builder $group) => $group
                            ->where('target_type', 'group')
                            ->whereIn('target_option_group_id', $groupIds)))));
    }
}
