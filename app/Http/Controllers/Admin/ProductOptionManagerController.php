<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductOptionGroupItem;
use App\Models\ProductOptionStep;
use App\Models\ProductCompleteSummaryCustomRow;
use App\Models\ProductConfirmSummaryCustomRow;
use App\Models\ProductPdfSummaryCustomRow;
use App\Support\ProductOptionDependencies;
use App\Support\RichTextSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class ProductOptionManagerController extends Controller
{
    public function edit(Product $product): View
    {
        $assignments = ProductOptionGroup::query()
            ->where('product_id', $product->id)
            ->with(['items', 'optionGroup'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $selectedIds = $assignments
            ->pluck('option_group_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $selectedGroupSteps = $assignments
            ->mapWithKeys(static fn (ProductOptionGroup $assignment): array => [
                $assignment->option_group_id => $assignment->product_option_step_id === null
                    ? null
                    : 'step-'.$assignment->product_option_step_id,
            ])
            ->all();

        $summaryGroupIds = $assignments
            ->filter(static fn (ProductOptionGroup $assignment): bool => (bool) $assignment->show_in_order_summary)
            ->sortBy('summary_sort_order')
            ->pluck('option_group_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $previewSummaryGroupIds = $assignments
            ->filter(static fn (ProductOptionGroup $assignment): bool => (bool) $assignment->show_in_preview_summary)
            ->sortBy('preview_summary_sort_order')
            ->pluck('option_group_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $summaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_order_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_order_summary)
                    ->sortBy('summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_order_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->summary_sort_order,
                    ]]
                    : [];
            })
            ->concat(\App\Support\OrderSummaryFields::detailedPreviewRows($product->preview_summary_custom_rows ?? []))
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $previewSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_preview_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->preview_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_preview_summary)
                    ->sortBy('preview_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->preview_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_preview_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->preview_summary_sort_order,
                    ]]
                    : [];
            })
            ->concat($product->preview_summary_custom_rows ?? [])
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $priceSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_price_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->price_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_price_summary)
                    ->sortBy('price_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->price_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_price_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->price_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $confirmPriceSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_confirm_price_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->confirm_price_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_confirm_price_summary)
                    ->sortBy('confirm_price_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->confirm_price_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_confirm_price_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->confirm_price_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $completePriceSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_complete_price_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->complete_price_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_complete_price_summary)
                    ->sortBy('complete_price_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->complete_price_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_complete_price_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->complete_price_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $adminOrderDetailSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_admin_order_detail_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->admin_order_detail_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_admin_order_detail_summary)
                    ->sortBy('admin_order_detail_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->admin_order_detail_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_admin_order_detail_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->admin_order_detail_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $adminOrderDetailPriceSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_admin_order_detail_price_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->admin_order_detail_price_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_admin_order_detail_price_summary)
                    ->sortBy('admin_order_detail_price_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->admin_order_detail_price_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_admin_order_detail_price_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->admin_order_detail_price_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $confirmSummaryCustomRows = Schema::hasTable('product_confirm_summary_custom_rows')
            ? ProductConfirmSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (ProductConfirmSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'confirm-custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
            : collect();

        $confirmSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_confirm_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->confirm_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_confirm_summary)
                    ->sortBy('confirm_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->confirm_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_confirm_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->confirm_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->concat($confirmSummaryCustomRows->map(static fn (array $row): array => [
                'key' => $row['key'],
                'sort_order' => $row['sort_order'],
            ]))
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $completeSummaryCustomRows = Schema::hasTable('product_complete_summary_custom_rows')
            ? ProductCompleteSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (ProductCompleteSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'complete-custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
            : collect();

        $completeSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_complete_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->complete_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_complete_summary)
                    ->sortBy('complete_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->complete_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_complete_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->complete_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->concat($completeSummaryCustomRows->map(static fn (array $row): array => [
                'key' => $row['key'],
                'sort_order' => $row['sort_order'],
            ]))
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $pdfSummaryCustomRows = Schema::hasTable('product_pdf_summary_custom_rows')
            ? ProductPdfSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (ProductPdfSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
            : collect();

        $pdfSummaryFieldKeys = $assignments
            ->flatMap(static function (ProductOptionGroup $assignment): array {
                if ($assignment->optionGroup?->display_type !== 'switch') {
                    return $assignment->show_in_pdf_summary
                        ? [[
                            'key' => 'group-'.$assignment->option_group_id,
                            'sort_order' => (int) $assignment->pdf_summary_sort_order,
                        ]]
                        : [];
                }

                $items = $assignment->items
                    ->filter(static fn (ProductOptionGroupItem $item): bool => (bool) $item->show_in_pdf_summary)
                    ->sortBy('pdf_summary_sort_order');

                if ($items->isNotEmpty()) {
                    return $items
                        ->map(static fn (ProductOptionGroupItem $item): array => [
                            'key' => 'option-'.$item->product_option_id,
                            'sort_order' => (int) $item->pdf_summary_sort_order,
                        ])
                        ->all();
                }

                return $assignment->show_in_pdf_summary
                    ? [[
                        'key' => 'group-'.$assignment->option_group_id,
                        'sort_order' => (int) $assignment->pdf_summary_sort_order,
                    ]]
                    : [];
            })
            ->sortBy('sort_order')
            ->concat($pdfSummaryCustomRows->map(static fn (array $row): array => [
                'key' => $row['key'],
                'sort_order' => $row['sort_order'],
            ]))
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();

        $steps = ProductOptionStep::query()
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (ProductOptionStep $step): array => [
                'id' => $step->id,
                'key' => 'step-'.$step->id,
                'name' => $step->step_name,
                'is_summary_step' => (bool) $step->is_summary_step,
            ])
            ->values();

        $summaryStep = $steps->first(static fn (array $step): bool => $step['is_summary_step']);
        $summaryStepKey = $summaryStep['key'] ?? ($steps->first()['key'] ?? null);

        $selectedOptionSettings = $assignments
            ->mapWithKeys(static fn (ProductOptionGroup $assignment): array => [
                $assignment->option_group_id => [
                    'configured' => $assignment->has_option_configuration,
                    'quantity_min' => $assignment->quantity_min,
                    'quantity_max' => $assignment->quantity_max,
                    'option_quantity' => $assignment->option_quantity,
                    'help_text' => $assignment->help_text,
                    'remark_text' => $assignment->remark_text,
                    'summary_label' => $assignment->summary_label,
                    'preview_summary_label' => $assignment->preview_summary_label,
                    'show_in_preview_summary' => $assignment->show_in_preview_summary,
                    'preview_summary_sort_order' => $assignment->preview_summary_sort_order,
                    'show_in_price_summary' => $assignment->show_in_price_summary,
                    'price_summary_label' => $assignment->price_summary_label,
                    'price_summary_sort_order' => $assignment->price_summary_sort_order,
                    'price_summary_option_id' => $assignment->price_summary_option_id,
                    'show_in_confirm_price_summary' => $assignment->show_in_confirm_price_summary,
                    'confirm_price_summary_label' => $assignment->confirm_price_summary_label,
                    'confirm_price_summary_sort_order' => $assignment->confirm_price_summary_sort_order,
                    'confirm_price_summary_option_id' => $assignment->confirm_price_summary_option_id,
                    'show_in_complete_summary' => $assignment->show_in_complete_summary,
                    'complete_summary_label' => $assignment->complete_summary_label,
                    'complete_summary_sort_order' => $assignment->complete_summary_sort_order,
                    'show_in_complete_price_summary' => $assignment->show_in_complete_price_summary,
                    'complete_price_summary_label' => $assignment->complete_price_summary_label,
                    'complete_price_summary_sort_order' => $assignment->complete_price_summary_sort_order,
                    'complete_price_summary_option_id' => $assignment->complete_price_summary_option_id,
                    'show_in_admin_order_detail_summary' => $assignment->show_in_admin_order_detail_summary,
                    'admin_order_detail_summary_label' => $assignment->admin_order_detail_summary_label,
                    'admin_order_detail_summary_sort_order' => $assignment->admin_order_detail_summary_sort_order,
                    'show_in_admin_order_detail_price_summary' => $assignment->show_in_admin_order_detail_price_summary,
                    'admin_order_detail_price_summary_label' => $assignment->admin_order_detail_price_summary_label,
                    'admin_order_detail_price_summary_sort_order' => $assignment->admin_order_detail_price_summary_sort_order,
                    'admin_order_detail_price_summary_option_id' => $assignment->admin_order_detail_price_summary_option_id,
                    'show_in_pdf_summary' => $assignment->show_in_pdf_summary,
                    'pdf_summary_label' => $assignment->pdf_summary_label,
                    'pdf_summary_sort_order' => $assignment->pdf_summary_sort_order,
                    'show_in_confirm_summary' => $assignment->show_in_confirm_summary,
                    'confirm_summary_label' => $assignment->confirm_summary_label,
                    'confirm_summary_sort_order' => $assignment->confirm_summary_sort_order,
                    'option_order' => $assignment->items
                        ->pluck('product_option_id')
                        ->map(static fn ($id): int => (int) $id)
                        ->values()
                        ->all(),
                    'items' => $assignment->items
                        ->mapWithKeys(static fn (ProductOptionGroupItem $item): array => [
                            $item->product_option_id => [
                                'is_default' => $item->is_default,
                                'is_active' => $item->is_active,
                                'quantity_rule' => $item->quantity_rule,
                                'min_qty' => $item->min_qty,
                                'max_qty' => $item->max_qty,
                                'exact_qty' => $item->exact_qty,
                                'remark_text' => $item->remark_text,
                                'show_in_order_summary' => $item->show_in_order_summary,
                                'summary_label' => $item->summary_label,
                                'summary_sort_order' => $item->summary_sort_order,
                                'show_in_preview_summary' => $item->show_in_preview_summary,
                                'preview_summary_label' => $item->preview_summary_label,
                                'preview_summary_sort_order' => $item->preview_summary_sort_order,
                                'show_in_price_summary' => $item->show_in_price_summary,
                                'price_summary_label' => $item->price_summary_label,
                                'price_summary_sort_order' => $item->price_summary_sort_order,
                                'price_summary_option_id' => $item->price_summary_option_id,
                                'show_in_confirm_price_summary' => $item->show_in_confirm_price_summary,
                                'confirm_price_summary_label' => $item->confirm_price_summary_label,
                                'confirm_price_summary_sort_order' => $item->confirm_price_summary_sort_order,
                                'confirm_price_summary_option_id' => $item->confirm_price_summary_option_id,
                                'show_in_complete_summary' => $item->show_in_complete_summary,
                                'complete_summary_label' => $item->complete_summary_label,
                                'complete_summary_sort_order' => $item->complete_summary_sort_order,
                                'show_in_complete_price_summary' => $item->show_in_complete_price_summary,
                                'complete_price_summary_label' => $item->complete_price_summary_label,
                                'complete_price_summary_sort_order' => $item->complete_price_summary_sort_order,
                                'complete_price_summary_option_id' => $item->complete_price_summary_option_id,
                                'show_in_admin_order_detail_summary' => $item->show_in_admin_order_detail_summary,
                                'admin_order_detail_summary_label' => $item->admin_order_detail_summary_label,
                                'admin_order_detail_summary_sort_order' => $item->admin_order_detail_summary_sort_order,
                                'show_in_admin_order_detail_price_summary' => $item->show_in_admin_order_detail_price_summary,
                                'admin_order_detail_price_summary_label' => $item->admin_order_detail_price_summary_label,
                                'admin_order_detail_price_summary_sort_order' => $item->admin_order_detail_price_summary_sort_order,
                                'admin_order_detail_price_summary_option_id' => $item->admin_order_detail_price_summary_option_id,
                                'show_in_pdf_summary' => $item->show_in_pdf_summary,
                                'pdf_summary_label' => $item->pdf_summary_label,
                                'pdf_summary_sort_order' => $item->pdf_summary_sort_order,
                                'show_in_confirm_summary' => $item->show_in_confirm_summary,
                                'confirm_summary_label' => $item->confirm_summary_label,
                                'confirm_summary_sort_order' => $item->confirm_summary_sort_order,
                            ],
                        ])
                        ->all(),
                ],
            ])
            ->all();

        $optionGroups = OptionGroup::query()
            ->with([
                'productOptions' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('option_name'),
            ])
            ->where(function ($query) use ($selectedIds): void {
                $query->where('is_active', true);

                if ($selectedIds !== []) {
                    $query->orWhereIn('id', $selectedIds);
                }
            })
            ->orderBy('group_name')
            ->get();

        $useNewProductDefaults = $assignments->isEmpty() && $steps->isEmpty();

        $optionGroups = $optionGroups->map(static function (OptionGroup $group) use ($selectedOptionSettings, $useNewProductDefaults): array {
                $settings = $selectedOptionSettings[$group->id] ?? null;
                $storedOptions = $settings['items'] ?? [];
                $groupDefaults = $settings === null ? ($group->new_product_defaults ?? []) : [];
                $storedOptionOrder = $settings['option_order'] ?? $groupDefaults['option_order'] ?? [];
                $defaultOptionLookup = array_fill_keys($groupDefaults['default_option_ids'] ?? [], true);
                $isConfigured = $settings['configured'] ?? false;
                $storedOrderLookup = array_flip($storedOptionOrder);
                $orderedOptions = $group->productOptions
                    ->sort(static function (ProductOption $left, ProductOption $right) use ($storedOrderLookup): int {
                        $position = ($storedOrderLookup[$left->id] ?? PHP_INT_MAX) <=> ($storedOrderLookup[$right->id] ?? PHP_INT_MAX);
                        if ($position !== 0) return $position;
                        return strnatcasecmp($left->option_name, $right->option_name) ?: ($left->id <=> $right->id);
                    })
                    ->values();

                return [
                    'id' => $group->id,
                    'group_code' => $group->group_code,
                    'group_name' => $group->group_name,
                    'display_type' => $group->display_type,
                    'quantity_min' => old('quantity_limits.'.$group->id.'.min', $settings['quantity_min'] ?? null),
                    'quantity_max' => old('quantity_limits.'.$group->id.'.max', $settings['quantity_max'] ?? null),
                    'option_quantity' => old('option_quantity_settings.'.$group->id, $settings['option_quantity'] ?? null),
                    'help_text' => old('option_group_text.'.$group->id.'.help_text', $settings['help_text'] ?? $group->help_text),
                    'remark_text' => old('option_group_text.'.$group->id.'.remark_text', $settings['remark_text'] ?? $group->remark_text),
                    'is_main_price_group' => $group->is_main_price_group,
                    'is_required' => $group->is_required,
                    'show_in_order_summary' => $group->show_in_order_summary,
                    'summary_label' => $settings['summary_label'] ?? null,
                    'show_in_preview_summary' => $settings['show_in_preview_summary'] ?? false,
                    'preview_summary_label' => $settings['preview_summary_label'] ?? null,
                    'show_in_price_summary' => $settings['show_in_price_summary'] ?? false,
                    'price_summary_label' => $settings['price_summary_label'] ?? null,
                    'price_summary_sort_order' => (int) ($settings['price_summary_sort_order'] ?? 0),
                     'price_summary_option_id' => $settings['price_summary_option_id'] ?? null,
                     'show_in_confirm_price_summary' => $settings['show_in_confirm_price_summary'] ?? false,
                     'confirm_price_summary_label' => $settings['confirm_price_summary_label'] ?? null,
                     'confirm_price_summary_sort_order' => (int) ($settings['confirm_price_summary_sort_order'] ?? 0),
                     'confirm_price_summary_option_id' => $settings['confirm_price_summary_option_id'] ?? null,
                    'show_in_complete_summary' => $settings['show_in_complete_summary'] ?? false,
                    'complete_summary_label' => $settings['complete_summary_label'] ?? null,
                    'complete_summary_sort_order' => (int) ($settings['complete_summary_sort_order'] ?? 0),
                    'show_in_complete_price_summary' => $settings['show_in_complete_price_summary'] ?? false,
                    'complete_price_summary_label' => $settings['complete_price_summary_label'] ?? null,
                    'complete_price_summary_sort_order' => (int) ($settings['complete_price_summary_sort_order'] ?? 0),
                    'complete_price_summary_option_id' => $settings['complete_price_summary_option_id'] ?? null,
                    'show_in_admin_order_detail_summary' => $settings['show_in_admin_order_detail_summary'] ?? false,
                    'admin_order_detail_summary_label' => $settings['admin_order_detail_summary_label'] ?? null,
                    'admin_order_detail_summary_sort_order' => (int) ($settings['admin_order_detail_summary_sort_order'] ?? 0),
                    'show_in_admin_order_detail_price_summary' => $settings['show_in_admin_order_detail_price_summary'] ?? false,
                    'admin_order_detail_price_summary_label' => $settings['admin_order_detail_price_summary_label'] ?? null,
                    'admin_order_detail_price_summary_sort_order' => (int) ($settings['admin_order_detail_price_summary_sort_order'] ?? 0),
                    'admin_order_detail_price_summary_option_id' => $settings['admin_order_detail_price_summary_option_id'] ?? null,
                     'show_in_pdf_summary' => $settings['show_in_pdf_summary'] ?? false,
                    'pdf_summary_label' => $settings['pdf_summary_label'] ?? null,
                    'pdf_summary_sort_order' => (int) ($settings['pdf_summary_sort_order'] ?? 0),
                    'show_in_confirm_summary' => $settings['show_in_confirm_summary'] ?? false,
                    'confirm_summary_label' => $settings['confirm_summary_label'] ?? null,
                    'confirm_summary_sort_order' => (int) ($settings['confirm_summary_sort_order'] ?? 0),
                    'is_active' => $group->is_active,
                    'save_order_defaults' => (bool) old('save_option_order_defaults.'.$group->id, false),
                    'options' => $orderedOptions->map(static function (ProductOption $option) use ($isConfigured, $storedOptions, $useNewProductDefaults, $defaultOptionLookup): array {
                        $item = $storedOptions[$option->id] ?? null;
                        $initial = $item ?? ($useNewProductDefaults ? ($option->new_product_defaults ?? []) : []);

                        return [
                            'id' => $option->id,
                            'option_code' => $option->option_code,
                            'option_name' => $option->option_name,
                            'color_code' => $option->color_code,
                            'option_detail' => $option->option_detail,
                            'image_count' => count($option->option_images ?? []),
                            'preview_image_url' => !empty($option->option_images[0])
                                ? asset('product-options/'.rawurlencode($option->option_images[0]))
                                : null,
                            'is_selected' => !$isConfigured || $item !== null,
                            'is_default' => $item['is_default'] ?? isset($defaultOptionLookup[$option->id]),
                            'is_active' => $item['is_active'] ?? true,
                            'quantity_rule' => old('option_config.'.$option->id.'.quantity_rule', $initial['quantity_rule'] ?? 'no_limit'),
                            'min_qty' => old('option_config.'.$option->id.'.min_qty', $initial['min_qty'] ?? null),
                            'max_qty' => old('option_config.'.$option->id.'.max_qty', $initial['max_qty'] ?? null),
                            'exact_qty' => old('option_config.'.$option->id.'.exact_qty', $initial['exact_qty'] ?? null),
                            'remark_text' => old('option_config.'.$option->id.'.remark_text', $initial['remark_text'] ?? ''),
                            'save_as_default' => (bool) old('option_config.'.$option->id.'.save_as_default', false),
                            'show_in_order_summary' => (bool) ($item['show_in_order_summary'] ?? false),
                            'summary_label' => $item['summary_label'] ?? null,
                            'summary_sort_order' => (int) ($item['summary_sort_order'] ?? 0),
                            'show_in_preview_summary' => (bool) ($item['show_in_preview_summary'] ?? false),
                            'preview_summary_label' => $item['preview_summary_label'] ?? null,
                            'preview_summary_sort_order' => (int) ($item['preview_summary_sort_order'] ?? 0),
                            'show_in_price_summary' => (bool) ($item['show_in_price_summary'] ?? false),
                            'price_summary_label' => $item['price_summary_label'] ?? null,
                            'price_summary_sort_order' => (int) ($item['price_summary_sort_order'] ?? 0),
                             'price_summary_option_id' => $item['price_summary_option_id'] ?? null,
                             'show_in_confirm_price_summary' => (bool) ($item['show_in_confirm_price_summary'] ?? false),
                             'confirm_price_summary_label' => $item['confirm_price_summary_label'] ?? null,
                             'confirm_price_summary_sort_order' => (int) ($item['confirm_price_summary_sort_order'] ?? 0),
                             'confirm_price_summary_option_id' => $item['confirm_price_summary_option_id'] ?? null,
                            'show_in_complete_summary' => (bool) ($item['show_in_complete_summary'] ?? false),
                            'complete_summary_label' => $item['complete_summary_label'] ?? null,
                            'complete_summary_sort_order' => (int) ($item['complete_summary_sort_order'] ?? 0),
                            'show_in_complete_price_summary' => (bool) ($item['show_in_complete_price_summary'] ?? false),
                            'complete_price_summary_label' => $item['complete_price_summary_label'] ?? null,
                            'complete_price_summary_sort_order' => (int) ($item['complete_price_summary_sort_order'] ?? 0),
                            'complete_price_summary_option_id' => $item['complete_price_summary_option_id'] ?? null,
                            'show_in_admin_order_detail_summary' => (bool) ($item['show_in_admin_order_detail_summary'] ?? false),
                            'admin_order_detail_summary_label' => $item['admin_order_detail_summary_label'] ?? null,
                            'admin_order_detail_summary_sort_order' => (int) ($item['admin_order_detail_summary_sort_order'] ?? 0),
                            'show_in_admin_order_detail_price_summary' => (bool) ($item['show_in_admin_order_detail_price_summary'] ?? false),
                            'admin_order_detail_price_summary_label' => $item['admin_order_detail_price_summary_label'] ?? null,
                            'admin_order_detail_price_summary_sort_order' => (int) ($item['admin_order_detail_price_summary_sort_order'] ?? 0),
                            'admin_order_detail_price_summary_option_id' => $item['admin_order_detail_price_summary_option_id'] ?? null,
                             'show_in_pdf_summary' => (bool) ($item['show_in_pdf_summary'] ?? false),
                            'pdf_summary_label' => $item['pdf_summary_label'] ?? null,
                            'pdf_summary_sort_order' => (int) ($item['pdf_summary_sort_order'] ?? 0),
                            'show_in_confirm_summary' => (bool) ($item['show_in_confirm_summary'] ?? false),
                            'confirm_summary_label' => $item['confirm_summary_label'] ?? null,
                            'confirm_summary_sort_order' => (int) ($item['confirm_summary_sort_order'] ?? 0),
                        ];
                    })->values()->all(),
                ];
            })
            ->values();

        $dependencyContext = ProductOptionDependencies::forProduct($product);
        $dependencies = $dependencyContext->query()
            ->with([
                'triggerOption.optionGroup:id,group_code,group_name',
                'targetOption.optionGroup:id,group_code,group_name',
                'targetGroup:id,group_code,group_name',
            ])
            ->latest('id')
            ->get();
        $canCreateDependency = $dependencyContext->productOptions->isNotEmpty();

        [$summarySearchAliases, $summaryDefaultLabels] = $this->summaryLabelSearchData($optionGroups->pluck('id')->all());

        return view('admin.products.options', compact(
            'product',
            'dependencies',
            'canCreateDependency',
            'optionGroups',
            'summarySearchAliases',
            'summaryDefaultLabels',
            'selectedIds',
            'selectedGroupSteps',
            'summaryGroupIds',
            'previewSummaryGroupIds',
            'summaryFieldKeys',
            'previewSummaryFieldKeys',
            'priceSummaryFieldKeys',
            'confirmPriceSummaryFieldKeys',
            'completePriceSummaryFieldKeys',
            'adminOrderDetailSummaryFieldKeys',
            'adminOrderDetailPriceSummaryFieldKeys',
            'pdfSummaryFieldKeys',
            'pdfSummaryCustomRows',
            'confirmSummaryFieldKeys',
            'confirmSummaryCustomRows',
            'completeSummaryFieldKeys',
            'completeSummaryCustomRows',
            'summaryStepKey',
            'steps'
        ));
    }

    private function summaryLabelSearchData(array $groupIds): array
    {
        $aliases = [];
        $defaults = [];
        $groups = ProductOptionGroup::query()->whereIn('option_group_id', $groupIds);
        $options = ProductOptionGroupItem::query()->whereIn('product_option_group_id', (clone $groups)->select('id'));

        foreach ([
            [$groups, 'option_group_id', 'group-'],
            [$options, 'product_option_id', 'option-'],
        ] as [$query, $idColumn, $prefix]) {
            foreach ($query->latest('updated_at')->latest('id')->cursor() as $row) {
                $key = $prefix.$row->$idColumn;
                foreach ($row->getAttributes() as $column => $value) {
                    if (str_ends_with($column, 'summary_label') && is_string($value) && trim($value) !== '') {
                        $label = trim($value);
                        $aliases[$key][$label] = true;
                        $defaults[$key][$column] ??= $label;
                    }
                }
            }
        }

        return [array_map('array_keys', $aliases), $defaults];
    }

    private function inheritDetailedCustomRows(array $keys, array $rows, string $prefix): array
    {
        $customRows = [];
        foreach ($keys as $index => $key) {
            if (! str_starts_with($key, 'preview-custom-') || ! isset($rows[$key])) {
                continue;
            }
            $row = $rows[$key];
            $key = $prefix.'-new-'.substr($key, strlen('preview-custom-'));
            $keys[$index] = $key;
            $customRows[$key] = [
                'label' => trim((string) ($row['label'] ?? '')),
                'content' => trim((string) ($row['content'] ?? '')),
            ];
        }

        return [$keys, $customRows];
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        if ($request->exists('settings_payload')) {
            $payload = $request->input('settings_payload');
            try {
                $settings = is_string($payload) ? json_decode($payload, true, 512, JSON_THROW_ON_ERROR) : null;
            } catch (JsonException) {
                $settings = null;
            }
            if (! is_array($settings)) {
                throw ValidationException::withMessages([
                    'settings_payload' => 'The option settings could not be read. Please reload the page and try again.',
                ]);
            }

            // The packed values were opaque to Laravel's input-normalizing middleware.
            array_walk_recursive($settings, static function (&$value): void {
                if (is_string($value)) {
                    $value = Str::trim($value);
                    $value = $value === '' ? null : $value;
                }
            });
            $request->replace($settings);
        }

        $data = $request->validate([
            'option_group_ids' => ['nullable', 'array'],
            'quantity_limits' => ['nullable', 'array'],
            'quantity_limits.*' => ['array'],
            'quantity_limits.*.min' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'quantity_limits.*.max' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'option_quantity_settings' => ['nullable', 'array'],
            'option_quantity_settings.*' => ['array:group_id,none_option_id,default'],
            'option_quantity_settings.*.group_id' => ['nullable', 'integer', 'min:1'],
            'option_quantity_settings.*.none_option_id' => ['nullable', 'integer', 'min:1'],
            'option_quantity_settings.*.default' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'option_group_text' => ['nullable', 'array'],
            'option_group_text.*' => ['array:help_text,remark_text'],
            'option_group_text.*.help_text' => ['nullable', 'string', 'max:10000'],
            'option_group_text.*.remark_text' => ['nullable', 'string', 'max:2000'],
            'option_group_ids.*' => ['integer', 'distinct', 'exists:option_groups,id'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.name' => ['required', 'string', 'max:255'],
            'option_group_steps' => ['nullable', 'array'],
            'option_group_steps.*' => ['nullable', 'string', 'max:100'],
            'option_group_sort_orders' => ['nullable', 'array'],
            'option_group_sort_orders.*' => ['nullable', 'integer', 'min:1'],
            'summary_group_ids' => ['nullable', 'array'],
            'summary_group_ids.*' => ['integer', 'distinct', 'exists:option_groups,id'],
            'summary_group_labels' => ['nullable', 'array'],
            'summary_group_labels.*' => ['nullable', 'string', 'max:255'],
            'preview_summary_group_ids' => ['nullable', 'array'],
            'preview_summary_group_ids.*' => ['integer', 'distinct', 'exists:option_groups,id'],
            'preview_summary_group_labels' => ['nullable', 'array'],
            'preview_summary_group_labels.*' => ['nullable', 'string', 'max:255'],
            'summary_field_keys_present' => ['nullable', 'boolean'],
            'summary_field_keys' => ['nullable', 'array'],
            'summary_field_keys.*' => ['string', 'max:100', 'regex:/^(?:(?:option|group)-[0-9]+|preview-custom-[A-Za-z0-9-]+)$/D'],
            'summary_field_labels' => ['nullable', 'array'],
            'summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'preview_summary_field_keys_present' => ['nullable', 'boolean'],
            'preview_summary_field_keys' => ['nullable', 'array'],
            'preview_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(?:(?:option|group)-[0-9]+|preview-custom-[A-Za-z0-9-]+)$/D'],
            'preview_summary_custom_rows' => ['nullable', 'array', 'max:100'],
            'preview_summary_custom_rows.*' => ['array:label,content'],
            'preview_summary_custom_rows.*.label' => ['required', 'string', 'max:255'],
            'preview_summary_custom_rows.*.content' => ['nullable', 'string', 'max:5000'],
            'preview_summary_field_labels' => ['nullable', 'array'],
            'preview_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'price_summary_field_keys_present' => ['nullable', 'boolean'],
            'price_summary_field_keys' => ['nullable', 'array'],
            'price_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$/'],
            'price_summary_field_labels' => ['nullable', 'array'],
            'price_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'price_summary_sources' => ['nullable', 'array'],
            'price_summary_sources.*' => ['nullable', 'integer', 'exists:product_options,id'],
            'pdf_price_summary_mode' => ['nullable', 'in:specification,order_summary,custom'],
            'pdf_price_summary_field_keys' => ['nullable', 'array', 'max:98'],
            'pdf_price_summary_field_keys.*' => ['string', 'distinct', 'regex:/^(option|group)-[0-9]+$/D'],
            'pdf_price_summary_field_labels' => ['nullable', 'array'],
            'pdf_price_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'confirm_price_summary_field_keys_present' => ['nullable', 'boolean'],
            'confirm_price_summary_field_keys' => ['nullable', 'array'],
            'confirm_price_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$/'],
            'confirm_price_summary_field_labels' => ['nullable', 'array'],
            'confirm_price_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'confirm_price_summary_sources' => ['nullable', 'array'],
            'confirm_price_summary_sources.*' => ['nullable', 'integer', 'exists:product_options,id'],
            'pdf_summary_field_keys_present' => ['nullable', 'boolean'],
            'pdf_summary_field_keys' => ['nullable', 'array'],
            'pdf_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$|^custom-[A-Za-z0-9_-]+$/'],
            'pdf_summary_field_labels' => ['nullable', 'array'],
            'pdf_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'pdf_summary_custom_rows' => ['nullable', 'array', 'max:100'],
            'pdf_summary_custom_rows.*' => ['array'],
            'pdf_summary_custom_rows.*.label' => ['required', 'string', 'max:255'],
            'pdf_summary_custom_rows.*.content' => ['nullable', 'string', 'max:5000'],
            'confirm_summary_field_keys_present' => ['nullable', 'boolean'],
            'confirm_summary_field_keys' => ['nullable', 'array'],
            'confirm_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$|^confirm-custom-[A-Za-z0-9_-]+$/'],
            'confirm_summary_field_labels' => ['nullable', 'array'],
            'confirm_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'confirm_summary_custom_rows' => ['nullable', 'array', 'max:100'],
            'confirm_summary_custom_rows.*' => ['array'],
            'confirm_summary_custom_rows.*.label' => ['required', 'string', 'max:255'],
            'confirm_summary_custom_rows.*.content' => ['nullable', 'string', 'max:5000'],
            'complete_summary_field_keys_present' => ['nullable', 'boolean'],
            'complete_summary_field_keys' => ['nullable', 'array'],
            'complete_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$|^complete-custom-[A-Za-z0-9_-]+$/'],
            'complete_summary_field_labels' => ['nullable', 'array'],
            'complete_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'complete_summary_custom_rows' => ['nullable', 'array', 'max:100'],
            'complete_summary_custom_rows.*' => ['array'],
            'complete_summary_custom_rows.*.label' => ['required', 'string', 'max:255'],
            'complete_summary_custom_rows.*.content' => ['nullable', 'string', 'max:5000'],
            'complete_price_summary_field_keys_present' => ['nullable', 'boolean'],
            'complete_price_summary_field_keys' => ['nullable', 'array'],
            'complete_price_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$/'],
            'complete_price_summary_field_labels' => ['nullable', 'array'],
            'complete_price_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'complete_price_summary_sources' => ['nullable', 'array'],
            'complete_price_summary_sources.*' => ['nullable', 'integer', 'exists:product_options,id'],
            'admin_order_detail_summary_field_keys_present' => ['nullable', 'boolean'],
            'admin_order_detail_summary_field_keys' => ['nullable', 'array'],
            'admin_order_detail_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$/'],
            'admin_order_detail_summary_field_labels' => ['nullable', 'array'],
            'admin_order_detail_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'admin_order_detail_price_summary_field_keys_present' => ['nullable', 'boolean'],
            'admin_order_detail_price_summary_field_keys' => ['nullable', 'array'],
            'admin_order_detail_price_summary_field_keys.*' => ['string', 'max:100', 'regex:/^(option|group)-[0-9]+$/'],
            'admin_order_detail_price_summary_field_labels' => ['nullable', 'array'],
            'admin_order_detail_price_summary_field_labels.*' => ['nullable', 'string', 'max:255'],
            'admin_order_detail_price_summary_sources' => ['nullable', 'array'],
            'admin_order_detail_price_summary_sources.*' => ['nullable', 'integer', 'exists:product_options,id'],
            'show_notice' => ['nullable', 'boolean'],
            'notice_text' => ['nullable', 'string', 'max:20000'],
            'complete_head_text' => ['nullable', 'string', 'max:20000'],
            'summary_step_key' => ['nullable', 'string', 'max:100'],
            'option_ids' => ['nullable', 'array'],
            'option_ids.*' => ['nullable', 'array'],
            'option_ids.*.*' => ['integer', 'distinct', 'exists:product_options,id'],
            'save_option_order_defaults' => ['nullable', 'array'],
            'save_option_order_defaults.*' => ['boolean'],
            'option_config' => ['nullable', 'array'],
            'option_config.*.is_default' => ['nullable', 'boolean'],
            'option_config.*.is_active' => ['nullable', 'boolean'],
            'option_config.*.save_as_default' => ['nullable', 'boolean'],
            'option_config.*.quantity_rule' => ['nullable', 'in:no_limit,minimum_only,maximum_only,exact_quantity_only,min_max_range'],
            'option_config.*.min_qty' => ['nullable', 'integer', 'min:0'],
            'option_config.*.max_qty' => ['nullable', 'integer', 'min:0'],
            'option_config.*.exact_qty' => ['nullable', 'integer', 'min:0'],
            'option_config.*.remark_text' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($data['quantity_limits'] ?? [] as $groupId => $limits) {
            if (isset($limits['min'], $limits['max']) && (int) $limits['max'] < (int) $limits['min']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'quantity_limits.'.$groupId.'.max' => 'Maximum quantity must be greater than or equal to minimum quantity.',
                ]);
            }
        }

        $groupIds = collect($data['option_group_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $summaryGroupIds = collect($data['summary_group_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => in_array($id, $groupIds, true))
            ->values()
            ->all();
        $hasSummaryFieldSettings = (bool) ($data['summary_field_keys_present'] ?? false);
        $summaryFieldKeys = collect($data['summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasSummaryFieldSettings) {
            $summaryFieldKeys = collect($summaryGroupIds)
                ->map(static fn (int $groupId): string => 'group-'.$groupId)
                ->all();
        }
        $summaryFieldOrderLookup = array_flip($summaryFieldKeys);
        $summaryFieldLabels = collect($data['summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasSummaryFieldSettings) {
            $summaryFieldLabels = collect($data['summary_group_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $groupId): array => [
                'group-'.(int) $groupId => trim((string) $label),
            ])
            ->all();
        }
        $previewSummaryGroupIds = collect($data['preview_summary_group_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => in_array($id, $groupIds, true))
            ->values()
            ->all();
        $hasPreviewSummaryFieldSettings = (bool) ($data['preview_summary_field_keys_present'] ?? false);
        $previewSummaryFieldKeys = collect($data['preview_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasPreviewSummaryFieldSettings) {
            $previewSummaryFieldKeys = collect($previewSummaryGroupIds)
                ->map(static fn (int $groupId): string => 'group-'.$groupId)
                ->all();
        }
        $previewSummaryFieldOrderLookup = array_flip($previewSummaryFieldKeys);
        $previewSummaryFieldLabels = collect($data['preview_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasPreviewSummaryFieldSettings) {
            $previewSummaryFieldLabels = collect($data['preview_summary_group_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $groupId): array => [
                'group-'.(int) $groupId => trim((string) $label),
            ])
            ->all();
        }

        $hasPriceSummaryFieldSettings = (bool) ($data['price_summary_field_keys_present'] ?? false);
        $priceSummaryFieldKeys = collect($data['price_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasPriceSummaryFieldSettings) {
            $priceSummaryFieldKeys = $summaryFieldKeys;
        }
        $priceSummaryFieldOrderLookup = array_flip($priceSummaryFieldKeys);
        $priceSummaryFieldLabels = collect($data['price_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasPriceSummaryFieldSettings) {
            $priceSummaryFieldLabels = $summaryFieldLabels;
        }
        $priceSummarySources = collect($data['price_summary_sources'] ?? [])
            ->mapWithKeys(static fn ($sourceOptionId, $fieldKey): array => [
                (string) $fieldKey => trim((string) $sourceOptionId) === '' ? null : (int) $sourceOptionId,
            ])
            ->all();

        $hasConfirmPriceSummaryFieldSettings = ! empty($data['confirm_price_summary_field_keys_present'])
            && ! empty($data['confirm_price_summary_field_keys']);
        $confirmPriceSummaryFieldKeys = collect($data['confirm_price_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasConfirmPriceSummaryFieldSettings) {
            $confirmPriceSummaryFieldKeys = $priceSummaryFieldKeys;
        }
        $confirmPriceSummaryFieldOrderLookup = array_flip($confirmPriceSummaryFieldKeys);
        $confirmPriceSummaryFieldLabels = collect($data['confirm_price_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasConfirmPriceSummaryFieldSettings) {
            $confirmPriceSummaryFieldLabels = $priceSummaryFieldLabels;
        }
        $confirmPriceSummarySources = ! $hasConfirmPriceSummaryFieldSettings ? $priceSummarySources : collect($data['confirm_price_summary_sources'] ?? [])
            ->mapWithKeys(static fn ($sourceOptionId, $fieldKey): array => [
                (string) $fieldKey => trim((string) $sourceOptionId) === '' ? null : (int) $sourceOptionId,
            ])
            ->all();

        $hasPdfSummaryFieldSettings = ! empty($data['pdf_summary_field_keys_present'])
            && ! empty($data['pdf_summary_field_keys']);
        $pdfSummaryFieldKeys = collect($data['pdf_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasPdfSummaryFieldSettings) {
            $pdfSummaryFieldKeys = $summaryFieldKeys;
        }
        $pdfSummaryFieldLabels = collect($data['pdf_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasPdfSummaryFieldSettings) {
            $pdfSummaryFieldLabels = $summaryFieldLabels;
        }
        $pdfSummaryCustomRowPayload = collect($data['pdf_summary_custom_rows'] ?? [])
            ->mapWithKeys(static fn (array $row, $fieldKey): array => [
                (string) $fieldKey => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'content' => trim((string) ($row['content'] ?? '')),
                ],
            ])
            ->all();
        if (! $hasPdfSummaryFieldSettings) {
            [$pdfSummaryFieldKeys, $pdfSummaryCustomRowPayload] = $this->inheritDetailedCustomRows(
                $pdfSummaryFieldKeys, $data['preview_summary_custom_rows'] ?? [], 'custom'
            );
        }
        $existingPdfSummaryCustomRows = Schema::hasTable('product_pdf_summary_custom_rows')
            ? ProductPdfSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->get()
                ->keyBy(static fn (ProductPdfSummaryCustomRow $row): string => 'custom-'.$row->id)
            : collect();
        $pdfSummaryFieldKeys = collect($pdfSummaryFieldKeys)
            ->filter(static function (string $fieldKey) use ($pdfSummaryCustomRowPayload, $existingPdfSummaryCustomRows): bool {
                if (! str_starts_with($fieldKey, 'custom-')) {
                    return true;
                }

                return array_key_exists($fieldKey, $pdfSummaryCustomRowPayload)
                    && ($existingPdfSummaryCustomRows->has($fieldKey)
                        || preg_match('/^custom-new-[A-Za-z0-9_-]+$/', $fieldKey) === 1);
            })
            ->values()
            ->all();
        $pdfSummaryFieldOrderLookup = array_flip($pdfSummaryFieldKeys);

        $hasConfirmSummaryFieldSettings = ! empty($data['confirm_summary_field_keys_present'])
            && ! empty($data['confirm_summary_field_keys']);
        $confirmSummaryFieldKeys = collect($data['confirm_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasConfirmSummaryFieldSettings) {
            $confirmSummaryFieldKeys = $summaryFieldKeys;
        }
        $confirmSummaryFieldLabels = collect($data['confirm_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasConfirmSummaryFieldSettings) {
            $confirmSummaryFieldLabels = $summaryFieldLabels;
        }
        $confirmSummaryCustomRowPayload = collect($data['confirm_summary_custom_rows'] ?? [])
            ->mapWithKeys(static fn (array $row, $fieldKey): array => [
                (string) $fieldKey => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'content' => trim((string) ($row['content'] ?? '')),
                ],
            ])
            ->all();
        if (! $hasConfirmSummaryFieldSettings) {
            [$confirmSummaryFieldKeys, $confirmSummaryCustomRowPayload] = $this->inheritDetailedCustomRows(
                $confirmSummaryFieldKeys, $data['preview_summary_custom_rows'] ?? [], 'confirm-custom'
            );
        }
        $existingConfirmSummaryCustomRows = Schema::hasTable('product_confirm_summary_custom_rows')
            ? ProductConfirmSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->get()
                ->keyBy(static fn (ProductConfirmSummaryCustomRow $row): string => 'confirm-custom-'.$row->id)
            : collect();
        $confirmSummaryFieldKeys = collect($confirmSummaryFieldKeys)
            ->filter(static function (string $fieldKey) use ($confirmSummaryCustomRowPayload, $existingConfirmSummaryCustomRows): bool {
                if (! str_starts_with($fieldKey, 'confirm-custom-')) {
                    return true;
                }

                return array_key_exists($fieldKey, $confirmSummaryCustomRowPayload)
                    && ($existingConfirmSummaryCustomRows->has($fieldKey)
                        || preg_match('/^confirm-custom-new-[A-Za-z0-9_-]+$/', $fieldKey) === 1);
            })
            ->values()
            ->all();
        $confirmSummaryFieldOrderLookup = array_flip($confirmSummaryFieldKeys);

        $hasCompleteSummaryFieldSettings = ! empty($data['complete_summary_field_keys_present'])
            && ! empty($data['complete_summary_field_keys']);
        $completeSummaryFieldKeys = collect($data['complete_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasCompleteSummaryFieldSettings) {
            $completeSummaryFieldKeys = $summaryFieldKeys;
        }
        $completeSummaryFieldLabels = collect($data['complete_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasCompleteSummaryFieldSettings) {
            $completeSummaryFieldLabels = $summaryFieldLabels;
        }
        $completeSummaryCustomRowPayload = collect($data['complete_summary_custom_rows'] ?? [])
            ->mapWithKeys(static fn (array $row, $fieldKey): array => [
                (string) $fieldKey => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'content' => trim((string) ($row['content'] ?? '')),
                ],
            ])
            ->all();
        if (! $hasCompleteSummaryFieldSettings) {
            [$completeSummaryFieldKeys, $completeSummaryCustomRowPayload] = $this->inheritDetailedCustomRows(
                $completeSummaryFieldKeys, $data['preview_summary_custom_rows'] ?? [], 'complete-custom'
            );
        }
        $existingCompleteSummaryCustomRows = Schema::hasTable('product_complete_summary_custom_rows')
            ? ProductCompleteSummaryCustomRow::query()
                ->where('product_id', $product->id)
                ->get()
                ->keyBy(static fn (ProductCompleteSummaryCustomRow $row): string => 'complete-custom-'.$row->id)
            : collect();
        $completeSummaryFieldKeys = collect($completeSummaryFieldKeys)
            ->filter(static function (string $fieldKey) use ($completeSummaryCustomRowPayload, $existingCompleteSummaryCustomRows): bool {
                if (! str_starts_with($fieldKey, 'complete-custom-')) {
                    return true;
                }

                return array_key_exists($fieldKey, $completeSummaryCustomRowPayload)
                    && ($existingCompleteSummaryCustomRows->has($fieldKey)
                        || preg_match('/^complete-custom-new-[A-Za-z0-9_-]+$/', $fieldKey) === 1);
            })
            ->values()
            ->all();
        $completeSummaryFieldOrderLookup = array_flip($completeSummaryFieldKeys);

        $hasCompletePriceSummaryFieldSettings = ! empty($data['complete_price_summary_field_keys_present'])
            && ! empty($data['complete_price_summary_field_keys']);
        $completePriceSummaryFieldKeys = collect($data['complete_price_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasCompletePriceSummaryFieldSettings) {
            $completePriceSummaryFieldKeys = $priceSummaryFieldKeys;
        }
        $completePriceSummaryFieldOrderLookup = array_flip($completePriceSummaryFieldKeys);
        $completePriceSummaryFieldLabels = collect($data['complete_price_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasCompletePriceSummaryFieldSettings) {
            $completePriceSummaryFieldLabels = $priceSummaryFieldLabels;
        }
        $completePriceSummarySources = ! $hasCompletePriceSummaryFieldSettings ? $priceSummarySources : collect($data['complete_price_summary_sources'] ?? [])
            ->mapWithKeys(static fn ($sourceOptionId, $fieldKey): array => [
                (string) $fieldKey => trim((string) $sourceOptionId) === '' ? null : (int) $sourceOptionId,
            ])
            ->all();

        $hasAdminOrderDetailSummaryFieldSettings = ! empty($data['admin_order_detail_summary_field_keys_present'])
            && ! empty($data['admin_order_detail_summary_field_keys']);
        $adminOrderDetailSummaryFieldKeys = collect($data['admin_order_detail_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasAdminOrderDetailSummaryFieldSettings) {
            $adminOrderDetailSummaryFieldKeys = $summaryFieldKeys;
        }
        $adminOrderDetailSummaryFieldOrderLookup = array_flip($adminOrderDetailSummaryFieldKeys);
        $adminOrderDetailSummaryFieldLabels = collect($data['admin_order_detail_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasAdminOrderDetailSummaryFieldSettings) {
            $adminOrderDetailSummaryFieldLabels = $summaryFieldLabels;
        }

        $hasAdminOrderDetailPriceSummaryFieldSettings = ! empty($data['admin_order_detail_price_summary_field_keys_present'])
            && ! empty($data['admin_order_detail_price_summary_field_keys']);
        $adminOrderDetailPriceSummaryFieldKeys = collect($data['admin_order_detail_price_summary_field_keys'] ?? [])
            ->map(static fn ($key): string => trim((string) $key))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (! $hasAdminOrderDetailPriceSummaryFieldSettings) {
            $adminOrderDetailPriceSummaryFieldKeys = $priceSummaryFieldKeys;
        }
        $adminOrderDetailPriceSummaryFieldOrderLookup = array_flip($adminOrderDetailPriceSummaryFieldKeys);
        $adminOrderDetailPriceSummaryFieldLabels = collect($data['admin_order_detail_price_summary_field_labels'] ?? [])
            ->mapWithKeys(static fn ($label, $fieldKey): array => [
                (string) $fieldKey => trim((string) $label),
            ])
            ->all();
        if (! $hasAdminOrderDetailPriceSummaryFieldSettings) {
            $adminOrderDetailPriceSummaryFieldLabels = $priceSummaryFieldLabels;
        }
        $adminOrderDetailPriceSummarySources = ! $hasAdminOrderDetailPriceSummaryFieldSettings ? $priceSummarySources : collect($data['admin_order_detail_price_summary_sources'] ?? [])
            ->mapWithKeys(static fn ($sourceOptionId, $fieldKey): array => [
                (string) $fieldKey => trim((string) $sourceOptionId) === '' ? null : (int) $sourceOptionId,
            ])
            ->all();

        $stepPayload = collect($data['steps'])
            ->values();
        $stepKeys = $stepPayload->pluck('key')->map(static fn ($key): string => (string) $key);

        if ($stepKeys->unique()->count() !== $stepKeys->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'steps' => 'Each Step must have a unique key.',
            ]);
        }

        $summaryStepKey = trim((string) ($data['summary_step_key'] ?? ''));

        $displayTypesByGroup = OptionGroup::query()
            ->whereIn('id', $groupIds)
            ->pluck('display_type', 'id')
            ->mapWithKeys(static fn ($displayType, $groupId): array => [
                (int) $groupId => (string) $displayType,
            ])
            ->all();

        $linkedQuantityGroups = [];
        foreach ($displayTypesByGroup as $groupId => $displayType) {
            if ($displayType !== 'option_quantity') {
                continue;
            }
            $settings = $data['option_quantity_settings'][$groupId] ?? [];
            $sourceId = (int) ($settings['group_id'] ?? 0);
            $noneId = (int) ($settings['none_option_id'] ?? 0);
            $minimum = (int) ($data['quantity_limits'][$groupId]['min'] ?? 1);
            $maximum = (int) ($data['quantity_limits'][$groupId]['max'] ?? 10);
            $default = (int) ($settings['default'] ?? $minimum);
            if (! isset($displayTypesByGroup[$sourceId]) || in_array($displayTypesByGroup[$sourceId], ['quantity_input', 'option_quantity', 'switch'], true)
                || isset($linkedQuantityGroups[$sourceId])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'option_quantity_settings.'.$groupId.'.group_id' => 'Choose an assigned single-choice group that is not already linked to an Option Quantity field.',
                ]);
            }
            if ($noneId && ! ProductOption::query()->where('option_group_id', $sourceId)->whereKey($noneId)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'option_quantity_settings.'.$groupId.'.none_option_id' => 'Choose a zero-quantity option from the linked group.',
                ]);
            }
            if ($default < $minimum || $default > $maximum || $maximum > 10000) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'option_quantity_settings.'.$groupId.'.default' => 'Set the default within the configured range, up to 10,000.',
                ]);
            }
            $linkedQuantityGroups[$sourceId] = true;
            $data['option_quantity_settings'][$groupId] = ['group_id' => $sourceId, 'none_option_id' => $noneId ?: null, 'default' => $default];
            $data['quantity_limits'][$groupId] = ['min' => $minimum, 'max' => $maximum];
        }

        if ($summaryStepKey !== '' && ! $stepKeys->contains($summaryStepKey)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'summary_step_key' => 'The Order Summary must be assigned to an existing Step.',
            ]);
        }

        if ($summaryStepKey === '') {
            $summaryStepKey = (string) ($stepKeys->first() ?? '');
        }

        foreach ($groupIds as $groupId) {
            $stepKey = (string) ($data['option_group_steps'][$groupId] ?? '');

            if (! $stepKeys->contains($stepKey)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'option_group_steps' => 'Every selected Option Group must be assigned to a Step.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $product, $groupIds, $displayTypesByGroup, $summaryFieldKeys, $summaryFieldOrderLookup, $summaryFieldLabels, $previewSummaryFieldKeys, $previewSummaryFieldOrderLookup, $previewSummaryFieldLabels, $priceSummaryFieldKeys, $priceSummaryFieldOrderLookup, $priceSummaryFieldLabels, $priceSummarySources, $confirmPriceSummaryFieldKeys, $confirmPriceSummaryFieldOrderLookup, $confirmPriceSummaryFieldLabels, $confirmPriceSummarySources, $pdfSummaryFieldKeys, $pdfSummaryFieldOrderLookup, $pdfSummaryFieldLabels, $pdfSummaryCustomRowPayload, $confirmSummaryFieldKeys, $confirmSummaryFieldOrderLookup, $confirmSummaryFieldLabels, $confirmSummaryCustomRowPayload, $completeSummaryFieldKeys, $completeSummaryFieldOrderLookup, $completeSummaryFieldLabels, $completeSummaryCustomRowPayload, $completePriceSummaryFieldKeys, $completePriceSummaryFieldOrderLookup, $completePriceSummaryFieldLabels, $completePriceSummarySources, $adminOrderDetailSummaryFieldKeys, $adminOrderDetailSummaryFieldOrderLookup, $adminOrderDetailSummaryFieldLabels, $adminOrderDetailPriceSummaryFieldKeys, $adminOrderDetailPriceSummaryFieldOrderLookup, $adminOrderDetailPriceSummaryFieldLabels, $adminOrderDetailPriceSummarySources, $summaryStepKey, $stepPayload): void {
            $product->update([
                'show_notice' => filter_var($data['show_notice'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'notice_text' => trim((string) ($data['notice_text'] ?? '')) ?: null,
                'complete_head_text' => trim((string) ($data['complete_head_text'] ?? '')) ?: null,
                ...(isset($data['pdf_price_summary_mode']) ? [
                    'pdf_price_summary_fields' => $data['pdf_price_summary_mode'] === 'custom' && !empty($data['pdf_price_summary_field_keys'])
                        ? array_map(static fn (string $key): array => [
                            'key' => $key,
                            'label' => trim((string) ($data['pdf_price_summary_field_labels'][$key] ?? '')),
                        ], $data['pdf_price_summary_field_keys'] ?? [])
                        : null,
                ] : []),
                ...(! empty($data['preview_summary_field_keys_present']) ? [
                    'preview_summary_custom_rows' => collect($data['preview_summary_custom_rows'] ?? [])
                        ->filter(static fn (array $row, string $key): bool => str_starts_with($key, 'preview-custom-') && isset($previewSummaryFieldOrderLookup[$key]))
                        ->map(static fn (array $row, string $key): array => [
                            'key' => $key,
                            'label' => $row['label'],
                            'content' => $row['content'] ?? '',
                            'sort_order' => $previewSummaryFieldOrderLookup[$key] + 1,
                            ...(! empty($data['summary_field_keys_present']) ? [
                                'detail_sort_order' => isset($summaryFieldOrderLookup[$key]) ? $summaryFieldOrderLookup[$key] + 1 : null,
                            ] : []),
                        ])->values()->all(),
                ] : []),
            ]);

            if (Schema::hasTable('product_pdf_summary_custom_rows')) {
                $existingCustomRows = ProductPdfSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->get()
                    ->keyBy(static fn (ProductPdfSummaryCustomRow $row): string => 'custom-'.$row->id);
                $submittedCustomIds = collect($pdfSummaryFieldKeys)
                    ->filter(static fn (string $fieldKey): bool => str_starts_with($fieldKey, 'custom-'))
                    ->map(static fn (string $fieldKey): ?int => $existingCustomRows->get($fieldKey)?->id)
                    ->filter()
                    ->values();

                ProductPdfSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->when(
                        $submittedCustomIds->isNotEmpty(),
                        fn ($query) => $query->whereNotIn('id', $submittedCustomIds->all())
                    )
                    ->delete();

                foreach ($pdfSummaryFieldKeys as $fieldPosition => $fieldKey) {
                    if (! str_starts_with($fieldKey, 'custom-')) {
                        continue;
                    }

                    $customRow = $pdfSummaryCustomRowPayload[$fieldKey] ?? null;
                    if ($customRow === null) {
                        continue;
                    }

                    $storedRow = $existingCustomRows->get($fieldKey);
                    if ($storedRow === null) {
                        ProductPdfSummaryCustomRow::query()->create([
                            'product_id' => $product->id,
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    } else {
                        $storedRow->update([
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    }
                }
            }

            if (Schema::hasTable('product_confirm_summary_custom_rows')) {
                $existingCustomRows = ProductConfirmSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->get()
                    ->keyBy(static fn (ProductConfirmSummaryCustomRow $row): string => 'confirm-custom-'.$row->id);
                $submittedCustomIds = collect($confirmSummaryFieldKeys)
                    ->filter(static fn (string $fieldKey): bool => str_starts_with($fieldKey, 'confirm-custom-'))
                    ->map(static fn (string $fieldKey): ?int => $existingCustomRows->get($fieldKey)?->id)
                    ->filter()
                    ->values();

                ProductConfirmSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->when(
                        $submittedCustomIds->isNotEmpty(),
                        fn ($query) => $query->whereNotIn('id', $submittedCustomIds->all())
                    )
                    ->delete();

                foreach ($confirmSummaryFieldKeys as $fieldPosition => $fieldKey) {
                    if (! str_starts_with($fieldKey, 'confirm-custom-')) {
                        continue;
                    }

                    $customRow = $confirmSummaryCustomRowPayload[$fieldKey] ?? null;
                    if ($customRow === null) {
                        continue;
                    }

                    $storedRow = $existingCustomRows->get($fieldKey);
                    if ($storedRow === null) {
                        ProductConfirmSummaryCustomRow::query()->create([
                            'product_id' => $product->id,
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    } else {
                        $storedRow->update([
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    }
                }
            }

            if (Schema::hasTable('product_complete_summary_custom_rows')) {
                $existingCustomRows = ProductCompleteSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->get()
                    ->keyBy(static fn (ProductCompleteSummaryCustomRow $row): string => 'complete-custom-'.$row->id);
                $submittedCustomIds = collect($completeSummaryFieldKeys)
                    ->filter(static fn (string $fieldKey): bool => str_starts_with($fieldKey, 'complete-custom-'))
                    ->map(static fn (string $fieldKey): ?int => $existingCustomRows->get($fieldKey)?->id)
                    ->filter()
                    ->values();

                ProductCompleteSummaryCustomRow::query()
                    ->where('product_id', $product->id)
                    ->when(
                        $submittedCustomIds->isNotEmpty(),
                        fn ($query) => $query->whereNotIn('id', $submittedCustomIds->all())
                    )
                    ->delete();

                foreach ($completeSummaryFieldKeys as $fieldPosition => $fieldKey) {
                    if (! str_starts_with($fieldKey, 'complete-custom-')) {
                        continue;
                    }

                    $customRow = $completeSummaryCustomRowPayload[$fieldKey] ?? null;
                    if ($customRow === null) {
                        continue;
                    }

                    $storedRow = $existingCustomRows->get($fieldKey);
                    if ($storedRow === null) {
                        ProductCompleteSummaryCustomRow::query()->create([
                            'product_id' => $product->id,
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    } else {
                        $storedRow->update([
                            'sort_order' => $fieldPosition + 1,
                            'label' => $customRow['label'],
                            'content' => $customRow['content'],
                        ]);
                    }
                }
            }

            $existingStepIds = ProductOptionStep::query()
                ->where('product_id', $product->id)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id);
            $stepIdsByKey = [];

            foreach ($stepPayload as $position => $step) {
                $stepId = (int) ($step['id'] ?? 0);
                $attributes = [
                    'step_name' => $step['name'],
                    'sort_order' => $position + 1,
                    'is_summary_step' => $step['key'] === $summaryStepKey,
                ];

                if ($stepId > 0 && $existingStepIds->contains($stepId)) {
                    ProductOptionStep::query()->whereKey($stepId)->update($attributes);
                } else {
                    $stepId = ProductOptionStep::query()->create([
                        'product_id' => $product->id,
                        ...$attributes,
                    ])->id;
                }

                $stepIdsByKey[$step['key']] = $stepId;
            }

            $assignments = ProductOptionGroup::query()
                ->where('product_id', $product->id);

            $removedAssignmentIds = (clone $assignments)
                ->when(
                    $groupIds !== [],
                    fn ($query) => $query->whereNotIn('option_group_id', $groupIds)
                )
                ->pluck('id');

            if ($removedAssignmentIds->isNotEmpty()) {
                ProductOptionGroupItem::query()
                    ->whereIn('product_option_group_id', $removedAssignmentIds)
                    ->delete();

                ProductOptionGroup::query()
                    ->whereIn('id', $removedAssignmentIds)
                    ->delete();
            }

            foreach ($groupIds as $position => $groupId) {
                $stepKey = $data['option_group_steps'][$groupId];
                $isSwitchGroup = ($displayTypesByGroup[$groupId] ?? null) === 'switch';
                $submittedOptionIds = collect($data['option_ids'][$groupId] ?? [])
                    ->map(static fn ($id): int => (int) $id)
                    ->values();
                $groupSummaryKey = 'group-'.$groupId;
                $summaryFieldsForGroup = collect($summaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $previewSummaryFieldsForGroup = collect($previewSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $summarySortOrder = $summaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $summaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $previewSummarySortOrder = $previewSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $previewSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $priceSummaryFieldsForGroup = collect($priceSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $priceSummarySortOrder = $priceSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $priceSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $priceGroupKeyIncluded = $priceSummaryFieldsForGroup->contains($groupSummaryKey);
                $confirmPriceSummaryFieldsForGroup = collect($confirmPriceSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $confirmPriceSummarySortOrder = $confirmPriceSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $confirmPriceSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $confirmPriceGroupKeyIncluded = $confirmPriceSummaryFieldsForGroup->contains($groupSummaryKey);
                $pdfSummaryFieldsForGroup = collect($pdfSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $pdfSummarySortOrder = $pdfSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $pdfSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $confirmSummaryFieldsForGroup = collect($confirmSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $confirmSummarySortOrder = $confirmSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $confirmSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $completeSummaryFieldsForGroup = collect($completeSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $completeSummarySortOrder = $completeSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $completeSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $completeSummaryGroupKeyIncluded = $completeSummaryFieldsForGroup->contains($groupSummaryKey);
                $completePriceSummaryFieldsForGroup = collect($completePriceSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $completePriceSummarySortOrder = $completePriceSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $completePriceSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $completePriceGroupKeyIncluded = $completePriceSummaryFieldsForGroup->contains($groupSummaryKey);
                $adminOrderDetailSummaryFieldsForGroup = collect($adminOrderDetailSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $adminOrderDetailSummarySortOrder = $adminOrderDetailSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $adminOrderDetailSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $adminOrderDetailPriceSummaryFieldsForGroup = collect($adminOrderDetailPriceSummaryFieldKeys)
                    ->filter(static function (string $fieldKey) use ($groupId, $submittedOptionIds, $isSwitchGroup): bool {
                        if ($fieldKey === 'group-'.$groupId) {
                            return true;
                        }

                        return $isSwitchGroup
                            && str_starts_with($fieldKey, 'option-')
                            && $submittedOptionIds->contains((int) substr($fieldKey, 7));
                    })
                    ->values();
                $adminOrderDetailPriceSummarySortOrder = $adminOrderDetailPriceSummaryFieldsForGroup
                    ->map(fn (string $fieldKey): ?int => $adminOrderDetailPriceSummaryFieldOrderLookup[$fieldKey] ?? null)
                    ->filter(static fn (?int $order): bool => $order !== null)
                    ->min();
                $adminOrderDetailPriceGroupKeyIncluded = $adminOrderDetailPriceSummaryFieldsForGroup->contains($groupSummaryKey);
                $displayText = $data['option_group_text'][$groupId] ?? [];
                if (array_key_exists('help_text', $displayText)) {
                    // An empty override hides the legacy text, while null means inherit it.
                    $displayText['help_text'] = app(RichTextSanitizer::class)->sanitize($displayText['help_text']) ?? '';
                }
                if (array_key_exists('remark_text', $displayText)) {
                    $displayText['remark_text'] ??= '';
                }
                $assignment = ProductOptionGroup::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'option_group_id' => $groupId,
                    ],
                    [
                        'product_option_step_id' => $stepIdsByKey[$stepKey],
                        'sort_order' => $data['option_group_sort_orders'][$groupId] ?? ($position + 1),
                        'has_option_configuration' => true,
                        ...$displayText,
                        'quantity_min' => in_array($displayTypesByGroup[$groupId] ?? null, ['quantity_input', 'option_quantity'], true) ? ($data['quantity_limits'][$groupId]['min'] ?? null) : null,
                        'quantity_max' => in_array($displayTypesByGroup[$groupId] ?? null, ['quantity_input', 'option_quantity'], true) ? ($data['quantity_limits'][$groupId]['max'] ?? null) : null,
                        'option_quantity' => ($displayTypesByGroup[$groupId] ?? null) === 'option_quantity' ? $data['option_quantity_settings'][$groupId] : null,
                        'show_in_order_summary' => $summaryFieldsForGroup->isNotEmpty(),
                        'summary_label' => ($summaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $summaryFieldLabels[$groupSummaryKey] : null,
                        'summary_sort_order' => $summarySortOrder === null ? 0 : $summarySortOrder + 1,
                        'show_in_preview_summary' => $previewSummaryFieldsForGroup->isNotEmpty(),
                        ...(array_key_exists($groupSummaryKey, $previewSummaryFieldLabels)
                            ? ['preview_summary_label' => $previewSummaryFieldLabels[$groupSummaryKey] === '' ? null : $previewSummaryFieldLabels[$groupSummaryKey]]
                            : []),
                        'preview_summary_sort_order' => $previewSummarySortOrder === null ? 0 : $previewSummarySortOrder + 1,
                        'show_in_price_summary' => $priceSummaryFieldsForGroup->isNotEmpty(),
                        'price_summary_label' => ($priceSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $priceSummaryFieldLabels[$groupSummaryKey] : null,
                        'price_summary_sort_order' => $priceSummarySortOrder === null ? 0 : $priceSummarySortOrder + 1,
                         'price_summary_option_id' => $priceGroupKeyIncluded ? ($priceSummarySources[$groupSummaryKey] ?? null) : null,
                         'show_in_confirm_price_summary' => $confirmPriceSummaryFieldsForGroup->isNotEmpty(),
                         'confirm_price_summary_label' => ($confirmPriceSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $confirmPriceSummaryFieldLabels[$groupSummaryKey] : null,
                         'confirm_price_summary_sort_order' => $confirmPriceSummarySortOrder === null ? 0 : $confirmPriceSummarySortOrder + 1,
                         'confirm_price_summary_option_id' => $confirmPriceGroupKeyIncluded ? ($confirmPriceSummarySources[$groupSummaryKey] ?? null) : null,
                         'show_in_pdf_summary' => $pdfSummaryFieldsForGroup->isNotEmpty(),
                        'pdf_summary_label' => ($pdfSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $pdfSummaryFieldLabels[$groupSummaryKey] : null,
                        'pdf_summary_sort_order' => $pdfSummarySortOrder === null ? 0 : $pdfSummarySortOrder + 1,
                        'show_in_confirm_summary' => $confirmSummaryFieldsForGroup->isNotEmpty(),
                        'confirm_summary_label' => ($confirmSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $confirmSummaryFieldLabels[$groupSummaryKey] : null,
                        'confirm_summary_sort_order' => $confirmSummarySortOrder === null ? 0 : $confirmSummarySortOrder + 1,
                        'show_in_complete_summary' => $completeSummaryFieldsForGroup->isNotEmpty(),
                        'complete_summary_label' => ($completeSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $completeSummaryFieldLabels[$groupSummaryKey] : null,
                        'complete_summary_sort_order' => $completeSummarySortOrder === null ? 0 : $completeSummarySortOrder + 1,
                        'show_in_complete_price_summary' => $completePriceSummaryFieldsForGroup->isNotEmpty(),
                        'complete_price_summary_label' => ($completePriceSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $completePriceSummaryFieldLabels[$groupSummaryKey] : null,
                        'complete_price_summary_sort_order' => $completePriceSummarySortOrder === null ? 0 : $completePriceSummarySortOrder + 1,
                        'complete_price_summary_option_id' => $completePriceGroupKeyIncluded ? ($completePriceSummarySources[$groupSummaryKey] ?? null) : null,
                        'show_in_admin_order_detail_summary' => $adminOrderDetailSummaryFieldsForGroup->isNotEmpty(),
                        'admin_order_detail_summary_label' => ($adminOrderDetailSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $adminOrderDetailSummaryFieldLabels[$groupSummaryKey] : null,
                        'admin_order_detail_summary_sort_order' => $adminOrderDetailSummarySortOrder === null ? 0 : $adminOrderDetailSummarySortOrder + 1,
                        'show_in_admin_order_detail_price_summary' => $adminOrderDetailPriceSummaryFieldsForGroup->isNotEmpty(),
                        'admin_order_detail_price_summary_label' => ($adminOrderDetailPriceSummaryFieldLabels[$groupSummaryKey] ?? '') !== '' ? $adminOrderDetailPriceSummaryFieldLabels[$groupSummaryKey] : null,
                        'admin_order_detail_price_summary_sort_order' => $adminOrderDetailPriceSummarySortOrder === null ? 0 : $adminOrderDetailPriceSummarySortOrder + 1,
                        'admin_order_detail_price_summary_option_id' => $adminOrderDetailPriceGroupKeyIncluded ? ($adminOrderDetailPriceSummarySources[$groupSummaryKey] ?? null) : null,
                    ]
                );

                $existingOptionIds = $submittedOptionIds->isEmpty()
                    ? collect()
                    : ProductOption::query()
                        ->where('option_group_id', $groupId)
                        ->whereIn('id', $submittedOptionIds)
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id);

                // Keep the order submitted by the drag-and-drop interface;
                // a SQL WHERE IN query does not guarantee that same order.
                $validOptionIds = $submittedOptionIds
                    ->filter(static fn (int $optionId): bool => $existingOptionIds->contains($optionId))
                    ->values();

                if (!empty($data['save_option_order_defaults'][$groupId])) {
                    $optionGroup = OptionGroup::query()->findOrFail($groupId);
                    $optionGroup->new_product_defaults = [
                        'option_order' => $validOptionIds->all(),
                        'default_option_ids' => $validOptionIds
                            ->filter(static fn (int $optionId): bool => array_key_exists('is_default', $data['option_config'][$optionId] ?? []))
                            ->values()
                            ->all(),
                    ];
                    $optionGroup->save();
                }

                $assignedItems = ProductOptionGroupItem::query()->where('product_option_group_id', $assignment->id);
                $previousPreviewLabels = (clone $assignedItems)->pluck('preview_summary_label', 'product_option_id');
                $assignedItems->delete();

                foreach ($validOptionIds->values() as $optionPosition => $optionId) {
                    $config = $data['option_config'][$optionId] ?? [];
                    $quantityRule = $config['quantity_rule'] ?? 'no_limit';
                    $previewLabel = $previewSummaryFieldLabels['option-'.$optionId] ?? $previousPreviewLabels->get($optionId);

                    $savedItem = ProductOptionGroupItem::query()->create([
                        'product_option_group_id' => $assignment->id,
                        'product_option_id' => $optionId,
                        'sort_order' => $optionPosition + 1,
                        'is_default' => array_key_exists('is_default', $config),
                        'is_active' => array_key_exists('is_active', $config),
                        'quantity_rule' => $quantityRule,
                        'min_qty' => in_array($quantityRule, ['minimum_only', 'min_max_range'], true) ? ($config['min_qty'] ?? null) : null,
                        'max_qty' => in_array($quantityRule, ['maximum_only', 'min_max_range'], true) ? ($config['max_qty'] ?? null) : null,
                        'exact_qty' => $quantityRule === 'exact_quantity_only' ? ($config['exact_qty'] ?? null) : null,
                        'remark_text' => $config['remark_text'] ?? null,
                        'show_in_order_summary' => $isSwitchGroup && in_array('option-'.$optionId, $summaryFieldKeys, true),
                        'summary_label' => $isSwitchGroup && ($summaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $summaryFieldLabels['option-'.$optionId] : null,
                        'summary_sort_order' => $isSwitchGroup && isset($summaryFieldOrderLookup['option-'.$optionId]) ? $summaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_preview_summary' => $isSwitchGroup && in_array('option-'.$optionId, $previewSummaryFieldKeys, true),
                        'preview_summary_label' => $isSwitchGroup && $previewLabel !== '' ? $previewLabel : null,
                        'preview_summary_sort_order' => $isSwitchGroup && isset($previewSummaryFieldOrderLookup['option-'.$optionId]) ? $previewSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_price_summary' => $isSwitchGroup && in_array('option-'.$optionId, $priceSummaryFieldKeys, true),
                        'price_summary_label' => $isSwitchGroup && ($priceSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $priceSummaryFieldLabels['option-'.$optionId] : null,
                        'price_summary_sort_order' => $isSwitchGroup && isset($priceSummaryFieldOrderLookup['option-'.$optionId]) ? $priceSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                         'price_summary_option_id' => $isSwitchGroup && in_array('option-'.$optionId, $priceSummaryFieldKeys, true)
                             ? ($priceSummarySources['option-'.$optionId] ?? $optionId)
                             : null,
                         'show_in_confirm_price_summary' => $isSwitchGroup && in_array('option-'.$optionId, $confirmPriceSummaryFieldKeys, true),
                         'confirm_price_summary_label' => $isSwitchGroup && ($confirmPriceSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $confirmPriceSummaryFieldLabels['option-'.$optionId] : null,
                         'confirm_price_summary_sort_order' => $isSwitchGroup && isset($confirmPriceSummaryFieldOrderLookup['option-'.$optionId]) ? $confirmPriceSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                         'confirm_price_summary_option_id' => $isSwitchGroup && in_array('option-'.$optionId, $confirmPriceSummaryFieldKeys, true)
                             ? ($confirmPriceSummarySources['option-'.$optionId] ?? $optionId)
                             : null,
                         'show_in_pdf_summary' => $isSwitchGroup && in_array('option-'.$optionId, $pdfSummaryFieldKeys, true),
                        'pdf_summary_label' => $isSwitchGroup && ($pdfSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $pdfSummaryFieldLabels['option-'.$optionId] : null,
                        'pdf_summary_sort_order' => $isSwitchGroup && isset($pdfSummaryFieldOrderLookup['option-'.$optionId]) ? $pdfSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_confirm_summary' => $isSwitchGroup && in_array('option-'.$optionId, $confirmSummaryFieldKeys, true),
                         'confirm_summary_label' => $isSwitchGroup && ($confirmSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $confirmSummaryFieldLabels['option-'.$optionId] : null,
                         'confirm_summary_sort_order' => $isSwitchGroup && isset($confirmSummaryFieldOrderLookup['option-'.$optionId]) ? $confirmSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_complete_summary' => $isSwitchGroup && in_array('option-'.$optionId, $completeSummaryFieldKeys, true),
                        'complete_summary_label' => $isSwitchGroup && ($completeSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $completeSummaryFieldLabels['option-'.$optionId] : null,
                        'complete_summary_sort_order' => $isSwitchGroup && isset($completeSummaryFieldOrderLookup['option-'.$optionId]) ? $completeSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_complete_price_summary' => $isSwitchGroup && in_array('option-'.$optionId, $completePriceSummaryFieldKeys, true),
                        'complete_price_summary_label' => $isSwitchGroup && ($completePriceSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $completePriceSummaryFieldLabels['option-'.$optionId] : null,
                        'complete_price_summary_sort_order' => $isSwitchGroup && isset($completePriceSummaryFieldOrderLookup['option-'.$optionId]) ? $completePriceSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'complete_price_summary_option_id' => $isSwitchGroup && in_array('option-'.$optionId, $completePriceSummaryFieldKeys, true)
                            ? ($completePriceSummarySources['option-'.$optionId] ?? $optionId)
                            : null,
                        'show_in_admin_order_detail_summary' => $isSwitchGroup && in_array('option-'.$optionId, $adminOrderDetailSummaryFieldKeys, true),
                        'admin_order_detail_summary_label' => $isSwitchGroup && ($adminOrderDetailSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $adminOrderDetailSummaryFieldLabels['option-'.$optionId] : null,
                        'admin_order_detail_summary_sort_order' => $isSwitchGroup && isset($adminOrderDetailSummaryFieldOrderLookup['option-'.$optionId]) ? $adminOrderDetailSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'show_in_admin_order_detail_price_summary' => $isSwitchGroup && in_array('option-'.$optionId, $adminOrderDetailPriceSummaryFieldKeys, true),
                        'admin_order_detail_price_summary_label' => $isSwitchGroup && ($adminOrderDetailPriceSummaryFieldLabels['option-'.$optionId] ?? '') !== '' ? $adminOrderDetailPriceSummaryFieldLabels['option-'.$optionId] : null,
                        'admin_order_detail_price_summary_sort_order' => $isSwitchGroup && isset($adminOrderDetailPriceSummaryFieldOrderLookup['option-'.$optionId]) ? $adminOrderDetailPriceSummaryFieldOrderLookup['option-'.$optionId] + 1 : 0,
                        'admin_order_detail_price_summary_option_id' => $isSwitchGroup && in_array('option-'.$optionId, $adminOrderDetailPriceSummaryFieldKeys, true)
                            ? ($adminOrderDetailPriceSummarySources['option-'.$optionId] ?? $optionId)
                            : null,
                    ]);
                    if (!empty($config['save_as_default'])) {
                        $option = $savedItem->productOption;
                        $option->new_product_defaults = $savedItem->only([
                            'quantity_rule', 'min_qty', 'max_qty', 'exact_qty', 'remark_text',
                        ]);
                        $option->save();
                    }
                }
            }

            $removedStepIds = $existingStepIds->diff(collect($stepIdsByKey)->values());

            if ($removedStepIds->isNotEmpty()) {
                ProductOptionStep::query()
                    ->whereIn('id', $removedStepIds)
                    ->delete();
            }
        });

        return redirect()
            ->route('admin.products.options.edit', $product)
            ->with('status', 'Option Steps and Option Group order were saved.');
    }
}
