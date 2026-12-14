<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqDetail;
use App\Models\OptionDependency;
use App\Models\OptionPriceRule;
use App\Models\OrderSubmission;
use App\Models\Product;
use App\Models\ProductDataPage;
use App\Models\ProductCompleteSummaryCustomRow;
use App\Models\ProductConfirmSummaryCustomRow;
use App\Models\ProductPriceRule;
use App\Models\ProductPriceRuleTier;
use App\Models\ProductPdfSummaryCustomRow;
use App\Models\Review;
use App\Support\OrderSummaryFields;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Product Page
    |--------------------------------------------------------------------------
    |
    | Examples:
    |
    | /products/rubberstrap
    |
    | /products/acrylic/figure
    |
    | /products/acrylic/keyholder
    |
    */

    public function show(
        Request $request,
        string $productPath
    ) {

        /*
        |--------------------------------------------------------------------------
        | Normalize Product Path
        |--------------------------------------------------------------------------
        */

        $productPath =
            trim(
                $productPath,
                '/'
            );

        $previewDraft =
            $request->boolean('draft')
            && auth('admin')->check();

        /*
        |--------------------------------------------------------------------------
        | Find Published Product Data Page
        |--------------------------------------------------------------------------
        |
        | Product Data pages use the same public URL namespace as products
        | (/products/{slug}). Resolve them first so a page such as /products/data
        | does not fall through to the Product model lookup.
        |--------------------------------------------------------------------------
        */

        $productDataPage = ProductDataPage::query()
            ->with('layout')
            ->where('slug', $productPath)
            ->when(
                ! $previewDraft,
                fn ($query) => $query->where('status', 'active')
            )
            ->first();

        if ($productDataPage) {
            return $this->showProductDataPage(
                $productDataPage,
                $previewDraft
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Find Product
        |--------------------------------------------------------------------------
        */

        $productQuery = Product::query()->where(
            'slug',
            $productPath
        );

        if (! $previewDraft) {
            $productQuery->where(
                'status',
                'active'
            );
        }

        $product = $productQuery->firstOrFail();

        return $this->renderProduct($product, $previewDraft);
    }

    public function renderProduct(Product $product, bool $previewDraft = false, ?array $snapshot = null, ?array $layoutSnapshot = null, bool $visualEditorPreview = true)
    {

        /*
        |--------------------------------------------------------------------------
        | Load Relations
        |--------------------------------------------------------------------------
        */

        if ($product->exists) {
            $product->load([
                'layout',
                'page',
                'optionSteps',
                'optionGroupAssignments.optionGroup.productOptions',
                'optionGroupAssignments.items.productOption',
            ]);
            if (Schema::hasTable('product_pdf_summary_custom_rows')) {
                $product->load('pdfSummaryCustomRows');
            }
            if (Schema::hasTable('product_confirm_summary_custom_rows')) {
                $product->load('confirmSummaryCustomRows');
            }
            if (Schema::hasTable('product_complete_summary_custom_rows')) {
                $product->load('completeSummaryCustomRows');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Published Layout
        |--------------------------------------------------------------------------
        */

        if ($layoutSnapshot === null && ! $product->layout) {

            abort(404);

        }

        $layout = $layoutSnapshot ?? ($previewDraft
            ? ($product->layout->draft_layout_json
                ?? $product->layout->published_layout_json)
            : $product->layout->published_layout_json);

        if (empty($layout)) {

            abort(404);

        }

        /*
        |--------------------------------------------------------------------------
        | Published Content
        |--------------------------------------------------------------------------
        */

        if (! $product->page && $snapshot === null) {

            abort(404);

        }

        $content = $snapshot !== null ? ['blocks' => $snapshot] : ($previewDraft
            ? ($product->page->draft_content_json
                ?? $product->page->published_content_json)
            : $product->page->published_content_json);

        if (empty($content)) {

            abort(404);

        }

        /*
        |--------------------------------------------------------------------------
        | Data
        |--------------------------------------------------------------------------
        */

        $blocks =
            $content['blocks']
            ??
            [];

        $selectedFaqProductIds = collect($blocks)
            ->filter(
                fn (mixed $blockContent): bool => is_array($blockContent)
            )
            ->map(
                fn (array $blockContent): int => (int) (
                    $blockContent['faq_product_id']
                    ?? 0
                )
            )
            ->filter()
            ->unique()
            ->values();

        $faqData = [];

        if ($selectedFaqProductIds->isNotEmpty()) {
            $faqProducts = Faq::forCategory('product')
                ->whereIn('id', $selectedFaqProductIds->all())
                ->where('is_active', true)->get()->keyBy('id');

            $productFaqItems = FaqDetail::visible()->ordered()
                ->whereIn('faq_id', $faqProducts->keys()->all())
                ->get()->groupBy('faq_id');

            foreach ($blocks as $blockId => $blockContent) {
                if (! is_array($blockContent)) {
                    continue;
                }

                $faqProductId = (int) (
                    $blockContent['faq_product_id']
                    ?? 0
                );

                if (! $faqProductId || ! $faqProducts->has($faqProductId)) {
                    continue;
                }

                $faqData[(string) $blockId] = [
                    'product' => $faqProducts->get($faqProductId),
                    'faqs' => $productFaqItems
                        ->get($faqProductId, collect())
                        ->take(3)
                        ->values(),
                ];
            }
        }

        $selectedReviewProductTypes = collect($blocks)
            ->filter(
                fn (mixed $blockContent): bool => is_array($blockContent)
            )
            ->map(
                fn (array $blockContent): string => trim((string) (
                    $blockContent['review_product_type']
                    ?? ''
                ))
            )
            ->filter()
            ->unique()
            ->values();

        $reviewData = [];

        if (
            $selectedReviewProductTypes->isNotEmpty()
            &&
            Review::tableExists()
        ) {
            $reviewsByProductType = Review::query()
                ->whereIn('product_type', $selectedReviewProductTypes->all())
                ->orderByDesc('date_reviews')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'comment',
                    'service',
                    'product',
                    'product_type',
                    'images',
                    'sale_name',
                    'date_reviews',
                ])
                ->groupBy(
                    static fn (Review $review): string => trim((string) $review->product_type)
                );

            foreach ($blocks as $blockId => $blockContent) {
                if (! is_array($blockContent)) {
                    continue;
                }

                $reviewProductType = trim((string) (
                    $blockContent['review_product_type']
                    ?? ''
                ));

                if (
                    $reviewProductType === ''
                    ||
                    ! $reviewsByProductType->has($reviewProductType)
                ) {
                    continue;
                }

                $reviewData[(string) $blockId] = [
                    'product_type' => $reviewProductType,
                    'reviews' => $reviewsByProductType
                        ->get($reviewProductType, collect())
                        ->take(3)
                        ->values(),
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Render
        |--------------------------------------------------------------------------
        */

        $orderSteps = $product->exists ? $this->storefrontOrderSteps($product) : [];
        $orderPricing = $product->exists ? $this->storefrontOrderPricing($product) : [];
        $pdfSummaryCustomRows = $product->relationLoaded('pdfSummaryCustomRows')
            ? $product->pdfSummaryCustomRows
                ->map(static fn (ProductPdfSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
                ->all()
            : [];
        $confirmSummaryCustomRows = $product->relationLoaded('confirmSummaryCustomRows')
            ? $product->confirmSummaryCustomRows
                ->map(static fn (ProductConfirmSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'confirm-custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
                ->all()
            : [];
        $completeSummaryCustomRows = $product->relationLoaded('completeSummaryCustomRows')
            ? $product->completeSummaryCustomRows
                ->map(static fn (ProductCompleteSummaryCustomRow $row): array => [
                    'id' => (int) $row->id,
                    'key' => 'complete-custom-'.$row->id,
                    'label' => $row->label,
                    'content' => $row->content,
                    'sort_order' => (int) $row->sort_order,
                ])
                ->values()
                ->all()
            : [];

        return view(
            'products.show',
            [

                'product' => $product,

                'layout' => $layout,

                'contents' => $blocks,

                'visualEditorPreview' => $snapshot !== null && $visualEditorPreview,
                'showScheduledImages' => $previewDraft,

                'publishedAt' => $product->page?->published_at,

                'faqData' => $faqData,

                'reviewData' => $reviewData,

                'orderSteps' => $orderSteps,

                'orderPricing' => $orderPricing,

                'pdfSummaryCustomRows' => $pdfSummaryCustomRows,

                'confirmSummaryCustomRows' => $confirmSummaryCustomRows,

                'completeSummaryCustomRows' => $completeSummaryCustomRows,

                'orderDependencies' => $orderSteps ? $this->storefrontOptionDependencies($product, $orderSteps) : [],

            ]
        );
    }

    /**
     * Render a published Product Data page in the same storefront shell and
     * CMS block renderer used by regular products.
     */
    public function showProductDataPage(
        ProductDataPage $productDataPage,
        bool $previewDraft = false,
        ?array $snapshot = null
    )
    {
        if (! $productDataPage->layout) {
            abort(404);
        }

        $layout = $previewDraft
            ? ($productDataPage->layout->draft_layout_json
                ?? $productDataPage->layout->published_layout_json)
            : $productDataPage->layout->published_layout_json;

        $content = $snapshot !== null ? ['blocks' => $snapshot] : ($previewDraft
            ? ($productDataPage->draft_content_json
                ?? $productDataPage->published_content_json)
            : $productDataPage->published_content_json);

        if (empty($layout) || empty($content)) {
            abort(404);
        }

        return view('products.show', [
            'product' => $productDataPage,
            'layout' => $layout,
            'contents' => $content['blocks'] ?? [],
            'visualEditorPreview' => $snapshot !== null,
            'publishedAt' => $productDataPage->published_at,
            'faqData' => [],
            'reviewData' => [],
            'orderSteps' => [],
            'orderPricing' => [],
            'orderDependencies' => [],
            'pdfSummaryCustomRows' => [],
            'confirmSummaryCustomRows' => [],
            'completeSummaryCustomRows' => [],
        ]);
    }

    /**
     * Keep the calculated order data in the current session before moving to
     * the separate customer-information page.
     */
    public function storeCustomerOrder(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        abort_if($product->order_flow === 'cart', 404);

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'selected_option_ids' => ['nullable', 'array', 'max:100'],
            'selected_option_ids.*' => ['integer', 'distinct', 'min:1'],
            'option_quantities' => ['nullable', 'array', 'max:100'],
            'option_quantities.*' => ['required', 'integer', 'min:0', 'max:10000'],
            'total_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'subtotal_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'tax_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'discount_amount' => ['nullable', 'integer', 'max:100000000000'],
            'shipping_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'order_values' => ['nullable', 'json', 'max:100000'],
            'summary' => ['nullable', 'array', 'max:100'],
            'summary.*' => ['array'],
            'summary.*.key' => ['nullable', 'string', 'max:100'],
            'summary.*.label' => ['required', 'string', 'max:255'],
            'summary.*.value' => ['nullable', 'string', 'max:2000'],
            'order_summary' => ['nullable', 'array', 'max:100'],
            'order_summary.*' => ['array'],
            'order_summary.*.key' => ['nullable', 'string', 'max:100'],
            'order_summary.*.label' => ['required', 'string', 'max:255'],
            'order_summary.*.value' => ['nullable', 'string', 'max:2000'],
            'confirm_summary' => ['nullable', 'array', 'max:100'],
            'confirm_summary_present' => ['nullable', 'boolean'],
            'confirm_summary.*' => ['array'],
            'confirm_summary.*.key' => ['nullable', 'string', 'max:100'],
            'confirm_summary.*.label' => ['required', 'string', 'max:255'],
            'confirm_summary.*.value' => ['nullable', 'string', 'max:5000'],
            'price_rows' => ['nullable', 'array', 'max:100'],
            'price_rows.*' => ['array'],
            'price_rows.*.key' => ['nullable', 'string', 'max:100'],
            'price_rows.*.label' => ['required', 'string', 'max:255'],
            'price_rows.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'price_rows.*.kind' => ['nullable', 'string', 'in:product,charge,shipping,subtotal,discount,tax,total'],
            'confirm_price_rows' => ['nullable', 'array', 'max:100'],
            'confirm_price_rows_present' => ['nullable', 'boolean'],
            'confirm_price_rows.*' => ['array'],
            'confirm_price_rows.*.key' => ['nullable', 'string', 'max:100'],
            'confirm_price_rows.*.label' => ['required', 'string', 'max:255'],
            'confirm_price_rows.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'confirm_price_rows.*.kind' => ['nullable', 'string', 'in:product,charge,shipping,subtotal,discount,tax,total'],
            'complete_summary' => ['nullable', 'array', 'max:100'],
            'complete_summary_present' => ['nullable', 'boolean'],
            'complete_summary.*' => ['array'],
            'complete_summary.*.key' => ['nullable', 'string', 'max:100'],
            'complete_summary.*.label' => ['required', 'string', 'max:255'],
            'complete_summary.*.value' => ['nullable', 'string', 'max:5000'],
            'complete_price_rows' => ['nullable', 'array', 'max:100'],
            'complete_price_rows_present' => ['nullable', 'boolean'],
            'complete_price_rows.*' => ['array'],
            'complete_price_rows.*.key' => ['nullable', 'string', 'max:100'],
            'complete_price_rows.*.label' => ['required', 'string', 'max:255'],
            'complete_price_rows.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'complete_price_rows.*.kind' => ['nullable', 'string', 'in:product,charge,shipping,subtotal,discount,tax,total'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $selectedOptionIds = array_map('intval', $validated['selected_option_ids'] ?? []);
        $this->validateSelectedOptionQuantity($product, $quantity, $selectedOptionIds);
        $this->validateProductPriceRange($product, $quantity, $selectedOptionIds);
        $validated = $this->repriceConfiguredOrder($product, $validated, $quantity, $selectedOptionIds);

        $orderValues = collect(json_decode((string) ($validated['order_values'] ?? '[]'), true) ?: [])
            ->filter(static fn ($field): bool => is_array($field))
            ->map(static fn (array $field): array => [
                'name' => trim((string) ($field['name'] ?? '')),
                'value' => (string) ($field['value'] ?? ''),
            ])
            ->filter(static fn (array $field): bool => $field['name'] !== '')
            ->values()
            ->all();

        $previewCustomRows = $product->preview_summary_custom_rows ?? [];
        $request->session()->put('configured_order_'.$product->getKey(), [
            'quantity' => $quantity,
            'selected_option_ids' => $selectedOptionIds,
            'option_quantities' => $validated['option_quantities'] ?? [],
            'total_amount' => (int) ($validated['total_amount'] ?? 0),
            'subtotal_amount' => (int) ($validated['subtotal_amount'] ?? 0),
            'tax_amount' => $product->price_display_type === 'without_tax' ? ($validated['tax_amount'] ?? null) : null,
            'discount_amount' => (int) ($validated['discount_amount'] ?? 0),
            'shipping_amount' => (int) ($validated['shipping_amount'] ?? 0),
            'order_values' => $orderValues,
            'summary' => $validated['summary'] ?? [],
            'order_summary' => OrderSummaryFields::appendPreviewRows(
                $validated['order_summary'] ?? [], OrderSummaryFields::detailedPreviewRows($previewCustomRows)->all()
            ),
            'confirm_summary' => OrderSummaryFields::appendPreviewRows($validated['confirm_summary'] ?? [], $previewCustomRows),
            'confirm_summary_present' => filter_var($validated['confirm_summary_present'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'price_rows' => $validated['price_rows'] ?? [],
            'confirm_price_rows' => $validated['confirm_price_rows'] ?? [],
            'confirm_price_rows_present' => filter_var($validated['confirm_price_rows_present'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'complete_summary' => OrderSummaryFields::appendPreviewRows($validated['complete_summary'] ?? [], $previewCustomRows),
            'complete_summary_present' => filter_var($validated['complete_summary_present'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'complete_price_rows' => $validated['complete_price_rows'] ?? [],
            'complete_price_rows_present' => filter_var($validated['complete_price_rows_present'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        return redirect()->route('products.customer', [
            'productPath' => $productPath,
        ]);
    }

    /**
     * Save the customer-information form alongside the configured order in
     * the session. The order is intentionally not persisted to the database
     * until the later checkout/confirmation step.
     */
    public function storeCustomerDetails(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        $sessionKey = 'configured_order_'.$product->getKey();
        $orderPayload = $request->session()->get($sessionKey);

        if (! is_array($orderPayload)) {
            return redirect()->route('products.show', [
                'productPath' => $productPath,
            ]);
        }

        $validated = $request->validate($this->customerRules());

        $storedFiles = [];
        foreach ((array) $request->file('customer_files', []) as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $storedFiles[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $file->store('customer-files/'.$product->getKey()),
                'size' => (int) $file->getSize(),
            ];
        }

        $existingFiles = is_array($orderPayload['customer_files'] ?? null)
            ? $orderPayload['customer_files']
            : [];

        $orderPayload['customer'] = $validated['customer'];
        $orderPayload['customer_files'] = array_values(array_merge($existingFiles, $storedFiles));
        $orderPayload['customer_saved_at'] = now()->toIso8601String();
        $request->session()->put($sessionKey, $orderPayload);

        return redirect()->route('products.confirm', [
            'productPath' => $productPath,
        ]);
    }

    protected function customerRules(): array
    {
        return [
            'customer' => ['required', 'array'],
            'customer.email' => ['required', 'email', 'max:250'],
            'customer.name' => ['required', 'string', 'max:100'],
            'customer.furigana' => ['required', 'string', 'max:100'],
            'customer.tel' => ['required', 'string', 'max:30'],
            'customer.address_method' => ['required', 'in:add_form,none,message_box'],
            'customer.cstKBN' => ['nullable', 'in:Corp,Personal'],
            'customer.company' => ['nullable', 'string', 'max:100'],
            'customer.company_kana' => ['nullable', 'string', 'max:100'],
            'customer.department' => ['nullable', 'string', 'max:100'],
            'customer.postal_code' => ['nullable', 'string', 'max:8'],
            'customer.prefecture' => ['nullable', 'string', 'max:100'],
            'customer.address' => ['nullable', 'string', 'max:255'],
            'customer.address_street' => ['nullable', 'string', 'max:255'],
            'customer.delivery_type' => ['nullable', 'in:same,different'],
            'customer.delivery_name' => ['nullable', 'string', 'max:100'],
            'customer.delivery_postal_code' => ['nullable', 'string', 'max:8'],
            'customer.delivery_prefecture' => ['nullable', 'string', 'max:100'],
            'customer.delivery_address' => ['nullable', 'string', 'max:255'],
            'customer.delivery_address_street' => ['nullable', 'string', 'max:255'],
            'customer.delivery_tel' => ['nullable', 'string', 'max:30'],
            'customer.contact_detail' => ['nullable', 'string', 'max:10000'],
            'customer.showcase' => ['nullable', 'in:allow,deny'],
            'customer.contact_detail_2' => ['nullable', 'string', 'max:10000'],
            'customer.payment' => ['nullable', 'string', 'max:100'],
            'customer.newsletter' => ['nullable', 'boolean'],
            'customer_files' => ['nullable', 'array', 'max:10'],
            'customer_files.*' => [
                'file',
                'max:10240',
                'extensions:ai,pdf,doc,xls,jpeg,jpg,png,psd,zip,eps',
            ],
        ];
    }

    /**
     * Render the customer-information page after the configured order has
     * been transferred from the product page.
     */
    public function customerDetails(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        $orderPayload = $request->session()->get('configured_order_'.$product->getKey());

        if (! is_array($orderPayload)) {
            return redirect()->route('products.show', [
                'productPath' => $productPath,
            ]);
        }

        return view('products.customer-details', [
            'product' => $product,
            'orderPayload' => $orderPayload,
        ]);
    }

    /**
     * Render the final order confirmation page using the configuration and
     * customer information that have been kept in the session.
     */
    public function confirmOrder(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        $orderPayload = $request->session()->get('configured_order_'.$product->getKey());

        if (! is_array($orderPayload)) {
            return redirect()->route('products.show', [
                'productPath' => $productPath,
            ]);
        }

        $normalizeRows = static function ($rows): array {
            return collect(is_array($rows) ? $rows : [])
                ->filter(static fn ($row): bool => is_array($row))
                ->map(static fn (array $row): array => [
                    'key' => trim((string) ($row['key'] ?? '')),
                    'label' => trim((string) ($row['label'] ?? '')),
                    'value' => (string) ($row['value'] ?? ''),
                    'amount' => (int) ($row['amount'] ?? 0),
                    'kind' => (string) ($row['kind'] ?? ''),
                ])
                ->filter(static fn (array $row): bool => $row['label'] !== '')
                ->values()
                ->all();
        };

        $summaryRows = array_key_exists('confirm_summary_present', $orderPayload)
            ? $normalizeRows($orderPayload['confirm_summary'] ?? [])
            : $normalizeRows($orderPayload['order_summary'] ?? ($orderPayload['summary'] ?? []));
        $priceRows = array_key_exists('confirm_price_rows_present', $orderPayload)
            ? $normalizeRows($orderPayload['confirm_price_rows'] ?? [])
            : $normalizeRows($orderPayload['price_rows'] ?? []);
        $orderValues = collect(is_array($orderPayload['order_values'] ?? null) ? $orderPayload['order_values'] : [])
            ->filter(static fn ($field): bool => is_array($field))
            ->map(static fn (array $field): array => [
                'name' => trim((string) ($field['name'] ?? '')),
                'value' => (string) ($field['value'] ?? ''),
            ])
            ->filter(static fn (array $field): bool => $field['name'] !== '')
            ->values()
            ->all();

        return view('products.order-confirm', [
            'product' => $product,
            'orderPayload' => $orderPayload,
            'summaryRows' => $summaryRows,
            'priceRows' => $priceRows,
            'orderValues' => $orderValues,
        ]);
    }

    /**
     * Complete the configured order using the data kept in the session.
     *
     * The legacy complete.php builds the email body before sending it. Keep
     * the same test hook here: pooh receives the rendered body only,
     * so the email template can be checked without sending an order.
     */
    public function completeOrder(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        $sessionKey = 'configured_order_'.$product->getKey();
        $orderPayload = $request->session()->get($sessionKey);

        if (! is_array($orderPayload)) {
            return redirect()->route('products.show', [
                'productPath' => $productPath,
            ]);
        }

        $normalizeRows = static function ($rows): array {
            return collect(is_array($rows) ? $rows : [])
                ->filter(static fn ($row): bool => is_array($row))
                ->map(static fn (array $row): array => [
                    'key' => trim((string) ($row['key'] ?? '')),
                    'label' => trim((string) ($row['label'] ?? '')),
                    'value' => (string) ($row['value'] ?? ''),
                    'amount' => (int) ($row['amount'] ?? 0),
                    'kind' => (string) ($row['kind'] ?? ''),
                ])
                ->filter(static fn (array $row): bool => $row['label'] !== '')
                ->values()
                ->all();
        };

        $summaryRows = array_key_exists('complete_summary_present', $orderPayload)
            ? $normalizeRows($orderPayload['complete_summary'] ?? [])
            : (array_key_exists('confirm_summary_present', $orderPayload)
                ? $normalizeRows($orderPayload['confirm_summary'] ?? [])
                : $normalizeRows($orderPayload['order_summary'] ?? ($orderPayload['summary'] ?? [])));
        $priceRows = array_key_exists('complete_price_rows_present', $orderPayload)
            ? $normalizeRows($orderPayload['complete_price_rows'] ?? [])
            : (array_key_exists('confirm_price_rows_present', $orderPayload)
                ? $normalizeRows($orderPayload['confirm_price_rows'] ?? [])
                : $normalizeRows($orderPayload['price_rows'] ?? []));
        $orderValues = collect(is_array($orderPayload['order_values'] ?? null) ? $orderPayload['order_values'] : [])
            ->filter(static fn ($field): bool => is_array($field))
            ->map(static fn (array $field): array => [
                'name' => trim((string) ($field['name'] ?? '')),
                'value' => (string) ($field['value'] ?? ''),
            ])
            ->filter(static fn (array $field): bool => $field['name'] !== '')
            ->values()
            ->all();
        $customerFiles = collect(is_array($orderPayload['customer_files'] ?? null) ? $orderPayload['customer_files'] : [])
            ->filter(static fn ($file): bool => is_array($file))
            ->map(static fn (array $file): array => [
                'name' => trim((string) ($file['name'] ?? '')),
                'path' => (string) ($file['path'] ?? ''),
            ])
            ->filter(static fn (array $file): bool => $file['name'] !== '')
            ->values()
            ->all();

        $customer = is_array($orderPayload['customer'] ?? null)
            ? $orderPayload['customer']
            : [];
        $totalAmount = (int) ($orderPayload['total_amount'] ?? 0);
        $subtotalAmount = (int) ($orderPayload['subtotal_amount'] ?? $totalAmount);
        $discountAmount = (int) ($orderPayload['discount_amount'] ?? 0);
        $shippingAmount = (int) ($orderPayload['shipping_amount'] ?? 0);
        $shippingPriceRow = collect($priceRows)->first(static function (array $row): bool {
            return ($row['kind'] ?? '') === 'shipping'
                || in_array(trim((string) ($row['label'] ?? '')), ['送料', '送料計'], true);
        });
        if ($shippingAmount === 0 && is_array($shippingPriceRow)) {
            $shippingAmount = (int) ($shippingPriceRow['amount'] ?? 0);
        }
        $productPriceRow = collect($priceRows)
            ->first(static fn (array $row): bool => ($row['kind'] ?? '') === 'product');
        $productAmount = is_array($productPriceRow)
            ? (int) ($productPriceRow['amount'] ?? 0)
            : 0;
        $orderNumber = trim((string) ($orderPayload['order_number'] ?? ''));
        if ($orderNumber === '') {
            $orderNumber = $this->generateOrderNumber();
        }
        $vsBodytextOder = view('products.order-email', [
            'product' => $product,
            'orderPayload' => $orderPayload,
            'summaryRows' => $summaryRows,
            'priceRows' => $priceRows,
            'orderValues' => $orderValues,
            'customerFiles' => $customerFiles,
            'customer' => $customer,
            'orderNumber' => $orderNumber,
        ])->render();

        // Equivalent to the legacy `echo $vsBodytextOder; die;` hook.
        if ((string) $request->cookie('username') === 'pooh') {
            return response($vsBodytextOder, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        }

        $email = trim((string) ($customer['email'] ?? ''));

        if ($email === '') {
            return redirect()
                ->route('products.customer', ['productPath' => $productPath])
                ->with('error', 'メールアドレスを入力してください。');
        }

        $orderSuffix = preg_replace('/^ODR_HM_/', '', $orderNumber) ?: $orderNumber;
        $orderSuffix = preg_replace('/[^A-Za-z0-9]/', '', $orderSuffix) ?: $orderNumber;
        $legacyCustomerId = trim((string) ($orderPayload['legacy_customer_id'] ?? ''));
        $legacyCustomerId = $legacyCustomerId !== '' ? $legacyCustomerId : 'cus_'.$orderSuffix;
        $legacyProductDetailId = trim((string) ($orderPayload['legacy_product_detail_id'] ?? ''));
        $legacyProductDetailId = $legacyProductDetailId !== '' ? $legacyProductDetailId : 'prd_'.$orderSuffix;
        $paymentMethod = trim((string) ($customer['payment'] ?? ''));
        $previousDesignField = collect($orderValues)->first(static fn (array $field): bool => str_contains(
            $field['name'],
            'previous_order_number'
        ));
        $previousDesignNumber = is_array($previousDesignField)
            ? trim((string) ($previousDesignField['value'] ?? ''))
            : '';
        $customerFileSnapshot = collect(is_array($orderPayload['customer_files'] ?? null) ? $orderPayload['customer_files'] : [])
            ->filter(static fn ($file): bool => is_array($file))
            ->map(static fn (array $file): array => [
                'name' => trim((string) ($file['name'] ?? '')),
                'path' => (string) ($file['path'] ?? ''),
                'size' => (int) ($file['size'] ?? 0),
            ])
            ->filter(static fn (array $file): bool => $file['name'] !== '' || $file['path'] !== '')
            ->values()
            ->all();
        $payloadSnapshot = $orderPayload;
        $payloadSnapshot['order_number'] = $orderNumber;
        $payloadSnapshot['product'] = [
            'id' => (int) $product->getKey(),
            'name' => (string) $product->name,
            'slug' => (string) $product->slug,
        ];

        $orderPayload['order_number'] = $orderNumber;
        $orderPayload['legacy_customer_id'] = $legacyCustomerId;
        $orderPayload['legacy_product_detail_id'] = $legacyProductDetailId;
        $request->session()->put($sessionKey, $orderPayload);

        $submissionAttributes = [
            'order_number' => $orderNumber,
            'product_id' => (int) $product->getKey(),
            'product_name' => (string) $product->name,
            'product_slug' => (string) $product->slug,
            'customer_email' => $email,
            'legacy_customer_id' => $legacyCustomerId,
            'legacy_product_detail_id' => $legacyProductDetailId,
            'quantity' => max(1, (int) ($orderPayload['quantity'] ?? 1)),
            'total_amount' => $totalAmount,
            'subtotal_amount' => $subtotalAmount,
            'discount_amount' => $discountAmount,
            'shipping_amount' => $shippingAmount,
            'payment_method' => $paymentMethod !== '' ? $paymentMethod : null,
            'status' => 'pending',
            'order_values' => $orderValues,
            'customer_data' => $customer,
            'customer_files' => $customerFileSnapshot,
            'summary_rows' => $summaryRows,
            'price_rows' => $priceRows,
            'payload' => $payloadSnapshot,
            'email_html' => $vsBodytextOder,
            'email_error' => null,
        ];

        try {
            $submission = DB::transaction(function () use (
                $orderNumber,
                $submissionAttributes,
                $legacyCustomerId,
                $legacyProductDetailId,
                $product,
                $orderPayload,
                $totalAmount,
                $subtotalAmount,
                $discountAmount,
                $shippingAmount,
                $productAmount,
                $paymentMethod,
                $customerFileSnapshot,
                $previousDesignNumber
            ): OrderSubmission {
                $submission = OrderSubmission::query()->firstOrNew([
                    'order_number' => $orderNumber,
                ]);
                $submission->fill($submissionAttributes);
                $submission->save();

                $this->persistLegacyOrder(
                    $orderNumber,
                    $legacyCustomerId,
                    $legacyProductDetailId,
                    $product,
                    max(1, (int) ($orderPayload['quantity'] ?? 1)),
                    $totalAmount,
                    $subtotalAmount,
                    $discountAmount,
                    $shippingAmount,
                    $productAmount,
                    $paymentMethod,
                    collect($customerFileSnapshot)->pluck('path')->filter()->implode(','),
                    $previousDesignNumber
                );

                return $submission;
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('products.confirm', ['productPath' => $productPath])
                ->with('error', '注文情報を保存できませんでした。時間をおいて再度お試しください。');
        }

        try {
            Mail::html($vsBodytextOder, function ($message) use ($email, $product): void {
                $message
                    ->to($email)
                    ->bcc('pooh250841@hotmail.com')
                    ->subject('ご注文ありがとうございます【'.$product->name.'】');
            });
        } catch (\Throwable $exception) {
            report($exception);
            $submission->forceFill([
                'status' => 'email_failed',
                'email_error' => substr($exception->getMessage(), 0, 2000),
            ])->save();

            return redirect()
                ->route('products.confirm', ['productPath' => $productPath])
                ->with('error', 'メールを送信できませんでした。時間をおいて再度お試しください。');
        }

        $submission->forceFill([
            'status' => 'completed',
            'email_sent_at' => now(),
            'completed_at' => now(),
            'email_error' => null,
        ])->save();

        $request->session()->forget($sessionKey);

        return view('products.order-complete', [
            'product' => $product,
            'orderNumber' => $orderNumber,
            'email' => $email,
        ]);
    }

    /**
     * Generate the same visible order-number format as the legacy site.
     * The numeric suffix is the Tokyo timestamp plus PHP's Swatch beat
     * value; a suffix is only added when the same value already exists.
     */
    private function generateOrderNumber(): string
    {
        $base = 'ODR_HM_'.now('Asia/Tokyo')->format('YmdHisB');

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $candidate = $base.($attempt === 0 ? '' : (string) $attempt);

            if (! OrderSubmission::query()->where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base.'_'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }

    /**
     * Keep the legacy dashboard/order tables populated when they are present.
     * The order_submissions snapshot remains the source of the complete
     * arbitrary option/customer payload.
     */
    protected function persistLegacyOrder(
        string $orderNumber,
        string $legacyCustomerId,
        string $legacyProductDetailId,
        Product $product,
        int $quantity,
        int $totalAmount,
        int $subtotalAmount,
        int $discountAmount,
        int $shippingAmount,
        int $productAmount,
        string $paymentMethod,
        string $fileUploadCustomer,
        string $previousDesignNumber,
        ?int $taxAmount = null
    ): void {
        if (Schema::hasTable('hm_ord_product_detail')) {
            DB::table('hm_ord_product_detail')->updateOrInsert(
                ['id' => $legacyProductDetailId],
                [
                    'qty' => (string) $quantity,
                    'itemtype' => (string) $product->name,
                    'itemsize' => (string) ($product->product_code ?? ''),
                    'spec' => '',
                    'part_qty' => '',
                    'total_price' => (string) $totalAmount,
                    'sub_total_price' => (string) $subtotalAmount,
                    'product_price' => (string) $productAmount,
                    'tax' => (string) ($taxAmount ?? (int) round($totalAmount * 10 / 110)),
                    'front_side_print_fee' => '',
                    'discount' => (string) $discountAmount,
                    'delivery_price' => (string) $shippingAmount,
                ]
            );
        }

        if (Schema::hasTable('hm_ord_setup')) {
            DB::table('hm_ord_setup')->updateOrInsert(
                [
                    'ord_id' => $orderNumber,
                    'prd_id' => $legacyProductDetailId,
                ],
                [
                    'cus_id' => $legacyCustomerId,
                    'payment' => $paymentMethod !== '' ? $paymentMethod : null,
                    'transaction_id' => null,
                    'date_create' => now('Asia/Tokyo')->toDateString(),
                    'file_upload_tmp' => '',
                    'file_upload_cus' => $fileUploadCustomer,
                    'prv_design' => $previousDesignNumber,
                ]
            );
        }
    }

    /**
     * Render the quotation using the same document structure as the legacy
     * rubberstrap estimate template. The values are collected from the
     * already-calculated order summary in the browser.
     */
    public function estimatePdf(Request $request, string $productPath)
    {
        $productPath = trim($productPath, '/');

        $product = Product::query()
            ->where('slug', $productPath)
            ->where('status', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'selected_option_ids' => ['nullable', 'array', 'max:100'],
            'selected_option_ids.*' => ['integer', 'distinct', 'min:1'],
            'option_quantities' => ['nullable', 'array', 'max:100'],
            'option_quantities.*' => ['required', 'integer', 'min:0', 'max:10000'],
            'total_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'subtotal_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'tax_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'discount_amount' => ['nullable', 'integer', 'max:100000000000'],
            'shipping_amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'estimate_customer' => ['nullable', 'array'],
            'estimate_customer.last_name' => ['nullable', 'string', 'max:100'],
            'estimate_customer.first_name' => ['nullable', 'string', 'max:100'],
            'estimate_customer.company' => ['nullable', 'string', 'max:100'],
            'estimate_customer.postal_code' => ['nullable', 'string', 'max:8'],
            'estimate_customer.prefecture' => ['nullable', 'string', 'max:100'],
            'estimate_customer.address' => ['nullable', 'string', 'max:255'],
            'estimate_customer.address_street' => ['nullable', 'string', 'max:255'],
            'estimate_customer.tel' => ['nullable', 'string', 'max:30'],
            'estimate_customer.comment' => ['nullable', 'string', 'max:1000'],
            'summary' => ['nullable', 'array', 'max:100'],
            'summary.*' => ['array'],
            'summary.*.key' => ['nullable', 'string', 'max:100'],
            'summary.*.label' => ['required', 'string', 'max:255'],
            'summary.*.value' => ['nullable', 'string', 'max:2000'],
            'price_rows' => ['nullable', 'array', 'max:100'],
            'price_rows.*' => ['array'],
            'price_rows.*.key' => ['nullable', 'string', 'max:100'],
            'price_rows.*.label' => ['required', 'string', 'max:255'],
            'price_rows.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'price_rows.*.kind' => ['nullable', 'string', 'in:product,charge,shipping,subtotal,discount,tax,total'],
            'price_rows.*.selected' => ['nullable', 'boolean'],
            'price_rows.*.price_type' => ['nullable', 'in:per_piece,per_order'],
            'price_rows.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:100000000000'],
        ]);

        $requestedQuantity = (int) ($validated['quantity'] ?? 1);
        $selectedOptionIds = array_map('intval', $validated['selected_option_ids'] ?? []);
        $this->validateSelectedOptionQuantity($product, $requestedQuantity, $selectedOptionIds);
        $this->validateProductPriceRange($product, $requestedQuantity, $selectedOptionIds);
        $validated = $this->repriceConfiguredOrder($product, $validated, $requestedQuantity, $selectedOptionIds, true);

        $summaryRows = collect($validated['summary'] ?? [])
            ->map(static fn (array $row): array => [
                'label' => trim((string) ($row['label'] ?? '')),
                'value' => trim((string) ($row['value'] ?? '')),
            ])
            ->filter(static fn (array $row): bool => $row['label'] !== '')
            ->values()
            ->all();

        $priceRows = collect($validated['price_rows'] ?? [])
            ->map(static fn (array $row): array => [
                'label' => trim((string) ($row['label'] ?? '')),
                'amount' => max(0, (int) ($row['amount'] ?? 0)),
                'kind' => $row['kind'] ?? 'charge',
                'selected' => (bool) ($row['selected'] ?? false),
                'price_type' => $row['price_type'] ?? null,
                'unit_price' => isset($row['unit_price']) ? (float) $row['unit_price'] : null,
                'line_quantity' => $row['line_quantity'] ?? null,
            ])
            ->filter(static fn (array $row): bool => $row['label'] !== '')
            ->values()
            ->all();

        if (! collect($priceRows)->contains(static fn (array $row): bool => $row['kind'] === 'product')) {
            $productRowIndex = collect($priceRows)->search(
                static fn (array $row): bool => in_array($row['label'], ['商品代金', '商品価格'], true)
            );

            if ($productRowIndex !== false) {
                $priceRows[$productRowIndex]['kind'] = 'product';
            }
        }

        $totalAmount = (int) ($validated['total_amount'] ?? 0);
        $subtotalAmount = (int) ($validated['subtotal_amount'] ?? $totalAmount);
        $discountAmount = (int) ($validated['discount_amount'] ?? 0);
        $hasSeparateTax = $product->price_display_type === 'without_tax' && isset($validated['tax_amount']);
        $taxAmount = $hasSeparateTax ? (int) $validated['tax_amount'] : (int) round($totalAmount * 10 / 110);
        $quantity = $requestedQuantity;
        $customerInput = $validated['estimate_customer'] ?? [];
        $customer = [
            'last_name' => trim((string) ($customerInput['last_name'] ?? '')),
            'first_name' => trim((string) ($customerInput['first_name'] ?? '')),
            'company' => trim((string) ($customerInput['company'] ?? '')),
            'postal_code' => trim((string) ($customerInput['postal_code'] ?? '')),
            'prefecture' => trim((string) ($customerInput['prefecture'] ?? '')),
            'address' => trim((string) ($customerInput['address'] ?? '')),
            'address_street' => trim((string) ($customerInput['address_street'] ?? '')),
            'tel' => trim((string) ($customerInput['tel'] ?? '')),
            'comment' => trim((string) ($customerInput['comment'] ?? '')),
        ];

        $estimateFilename = 'HM_QT_'.now('Asia/Tokyo')->format('Ymd_His');
        $estimateViewData = [
            'product' => $product,
            'customer' => $customer,
            'summaryRows' => $summaryRows,
            'priceRows' => $priceRows,
            'quantity' => $quantity,
            'totalAmount' => $totalAmount,
            'subtotalAmount' => $subtotalAmount,
            'discountAmount' => $discountAmount,
            'taxAmount' => $taxAmount,
            'hasSeparateTax' => $hasSeparateTax,
            'shippingFee' => (int) ($validated['shipping_amount'] ?? 0),
            'estimateNumber' => $estimateFilename,
            'issuedDate' => now('Asia/Tokyo')->format('Y年n月j日'),
            'forPdf' => true,
        ];

        $html = view('products.pdf.estimate', $estimateViewData)->render();
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = str_replace(
            [
                asset('img/img_hb.png'),
                asset('img/stamp_pdf_hm.png'),
            ],
            [
                public_path('img/img_hb.png'),
                public_path('img/stamp_pdf_hm.png'),
            ],
            $html
        );

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('HotMobily');
        $pdf->SetTitle($estimateFilename);
        $pdf->SetSubject($estimateFilename);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetDefaultMonospacedFont(defined('PDF_FONT_MONOSPACED') ? PDF_FONT_MONOSPACED : 'courier');
        $pdf->SetMargins(5, 3, 5);
        $pdf->SetAutoPageBreak(true, defined('PDF_MARGIN_BOTTOM') ? PDF_MARGIN_BOTTOM : 25);
        $pdf->setImageScale(defined('PDF_IMAGE_SCALE_RATIO') ? PDF_IMAGE_SCALE_RATIO : 1.25);
        $pdf->SetFont('cid0jp', '', 12);
        $pdf->AddPage();
        $pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);

        $pdfContent = $pdf->Output($estimateFilename.'.pdf', 'S');

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$estimateFilename.'.pdf"',
            'Content-Length' => (string) strlen($pdfContent),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Reject quantities outside the limits attached to the selected options.
     * The browser applies the same limits for immediate feedback, but this
     * server-side check is the authoritative guard before saving the order.
     *
     * @param  list<int>  $selectedOptionIds
     */
    protected function validateSelectedOptionQuantity(Product $product, int $quantity, array $selectedOptionIds): void
    {
        $product->loadMissing([
            'optionSteps',
            'optionGroupAssignments.optionGroup.productOptions',
            'optionGroupAssignments.items.productOption',
        ]);

        $availableGroups = collect($this->storefrontOrderSteps($product))
            ->flatMap(static fn (array $step): array => $step['groups']);
        $availableOptions = $availableGroups
            ->flatMap(static fn (array $group): array => $group['options'])
            ->values();

        $minimum = 1;
        $maximum = null;
        $hasQuantityRule = false;

        foreach ($availableGroups->where('display_type', 'quantity_input') as $group) {
            if (($group['quantity_min'] ?? null) !== null) {
                $minimum = max($minimum, (int) $group['quantity_min']);
                $hasQuantityRule = true;
            }
            if (($group['quantity_max'] ?? null) !== null) {
                $maximum = $maximum === null ? (int) $group['quantity_max'] : min($maximum, (int) $group['quantity_max']);
                $hasQuantityRule = true;
            }
        }

        foreach ($selectedOptionIds as $optionId) {
            $selectedOptions = $availableOptions
                ->filter(static fn (array $option): bool => (int) $option['id'] === $optionId);

            if ($selectedOptions->isEmpty()) {
                throw ValidationException::withMessages([
                    'selected_option_ids' => '選択されたオプションがこの商品にありません。',
                ]);
            }

            foreach ($selectedOptions as $option) {
                $rule = $option['quantity_rule'] ?? 'no_limit';

                if (in_array($rule, ['minimum_only', 'min_max_range'], true) && $option['min_qty'] !== null) {
                    $minimum = max($minimum, (int) $option['min_qty']);
                    $hasQuantityRule = true;
                }

                if (in_array($rule, ['maximum_only', 'min_max_range'], true) && $option['max_qty'] !== null) {
                    $maximum = $maximum === null
                        ? (int) $option['max_qty']
                        : min($maximum, (int) $option['max_qty']);
                    $hasQuantityRule = true;
                }

                if ($rule === 'exact_quantity_only' && $option['exact_qty'] !== null) {
                    $exactQuantity = (int) $option['exact_qty'];
                    $minimum = max($minimum, $exactQuantity);
                    $maximum = $maximum === null ? $exactQuantity : min($maximum, $exactQuantity);
                    $hasQuantityRule = true;
                }
            }
        }

        if (! $hasQuantityRule) {
            return;
        }

        if ($maximum !== null && $minimum > $maximum) {
            throw ValidationException::withMessages([
                'quantity' => '選択したオプションの数量条件が一致しないため、数量を確定できません。',
            ]);
        }

        if ($minimum === $maximum && $maximum !== null && $quantity !== $minimum) {
            throw ValidationException::withMessages([
                'quantity' => 'ご注文数量は'.$minimum.'個で入力してください。',
            ]);
        }

        if ($quantity < $minimum) {
            throw ValidationException::withMessages([
                'quantity' => 'ご注文数量は'.$minimum.'個以上で入力してください。',
            ]);
        }

        if ($maximum !== null && $quantity > $maximum) {
            throw ValidationException::withMessages([
                'quantity' => 'ご注文数量は'.$maximum.'個以下で入力してください。',
            ]);
        }
    }

    /**
     * Build the storefront-safe order configuration from the product options
     * selected in the Admin "Manage Options" screen.
     *
     * @return list<array{id: int|null, name: string, groups: list<array<string, mixed>>}>
     */
    protected function storefrontOrderSteps(Product $product): array
    {
        $assignmentsByStep = $product->optionGroupAssignments
            ->groupBy('product_option_step_id');

        $groupsForAssignments = static function ($assignments): array {
            return $assignments
                ->map(static function ($assignment): ?array {
                    $group = $assignment->optionGroup;

                    if ($group === null || ! $group->is_active) {
                        return null;
                    }

                    $optionRows = $assignment->has_option_configuration
                        ? $assignment->items
                            ->filter(static fn ($item): bool => $item->is_active && $item->productOption !== null && $item->productOption->is_active)
                            ->sortBy('sort_order')
                            ->map(static fn ($item): array => [
                                'option' => $item->productOption,
                                'is_default' => $item->is_default,
                                'quantity_rule' => $item->quantity_rule,
                                'min_qty' => $item->min_qty,
                                'max_qty' => $item->max_qty,
                                'exact_qty' => $item->exact_qty,
                                'remark_text' => $item->remark_text,
                                'show_in_order_summary' => (bool) $item->show_in_order_summary,
                                'summary_label' => $item->summary_label,
                                'summary_sort_order' => (int) $item->summary_sort_order,
                                 'show_in_preview_summary' => (bool) $item->show_in_preview_summary,
                                 'preview_summary_label' => $item->preview_summary_label,
                                 'preview_summary_sort_order' => (int) $item->preview_summary_sort_order,
                                'show_in_price_summary' => (bool) $item->show_in_price_summary,
                                 'price_summary_label' => $item->price_summary_label,
                                 'price_summary_sort_order' => (int) $item->price_summary_sort_order,
                                 'price_summary_option_id' => $item->price_summary_option_id === null ? null : (int) $item->price_summary_option_id,
                                 'show_in_confirm_price_summary' => (bool) $item->show_in_confirm_price_summary,
                                 'confirm_price_summary_label' => $item->confirm_price_summary_label,
                                 'confirm_price_summary_sort_order' => (int) $item->confirm_price_summary_sort_order,
                                 'confirm_price_summary_option_id' => $item->confirm_price_summary_option_id === null ? null : (int) $item->confirm_price_summary_option_id,
                                 'show_in_complete_summary' => (bool) $item->show_in_complete_summary,
                                 'complete_summary_label' => $item->complete_summary_label,
                                 'complete_summary_sort_order' => (int) $item->complete_summary_sort_order,
                                 'show_in_complete_price_summary' => (bool) $item->show_in_complete_price_summary,
                                 'complete_price_summary_label' => $item->complete_price_summary_label,
                                 'complete_price_summary_sort_order' => (int) $item->complete_price_summary_sort_order,
                                 'complete_price_summary_option_id' => $item->complete_price_summary_option_id === null ? null : (int) $item->complete_price_summary_option_id,
                                  'show_in_pdf_summary' => (bool) $item->show_in_pdf_summary,
                                 'pdf_summary_label' => $item->pdf_summary_label,
                                 'pdf_summary_sort_order' => (int) $item->pdf_summary_sort_order,
                                 'show_in_confirm_summary' => (bool) $item->show_in_confirm_summary,
                                 'confirm_summary_label' => $item->confirm_summary_label,
                                 'confirm_summary_sort_order' => (int) $item->confirm_summary_sort_order,
                             ])
                        : $group->productOptions
                            ->filter(static fn ($option): bool => $option->is_active)
                            ->map(static fn ($option): array => [
                                'option' => $option,
                                'is_default' => false,
                                'quantity_rule' => 'no_limit',
                                'min_qty' => null,
                                'max_qty' => null,
                                'exact_qty' => null,
                                'remark_text' => null,
                                'show_in_order_summary' => false,
                                'summary_label' => null,
                                'summary_sort_order' => 0,
                                 'show_in_preview_summary' => false,
                                 'preview_summary_label' => null,
                                 'preview_summary_sort_order' => 0,
                                 'show_in_price_summary' => false,
                                 'price_summary_label' => null,
                                 'price_summary_sort_order' => 0,
                                 'price_summary_option_id' => null,
                                 'show_in_confirm_price_summary' => false,
                                 'confirm_price_summary_label' => null,
                                 'confirm_price_summary_sort_order' => 0,
                                 'confirm_price_summary_option_id' => null,
                                 'show_in_complete_summary' => false,
                                 'complete_summary_label' => null,
                                 'complete_summary_sort_order' => 0,
                                 'show_in_complete_price_summary' => false,
                                 'complete_price_summary_label' => null,
                                 'complete_price_summary_sort_order' => 0,
                                 'complete_price_summary_option_id' => null,
                                  'show_in_pdf_summary' => false,
                                 'pdf_summary_label' => null,
                                 'pdf_summary_sort_order' => 0,
                                 'show_in_confirm_summary' => false,
                                 'confirm_summary_label' => null,
                                 'confirm_summary_sort_order' => 0,
                             ]);

                    $options = $optionRows
                        ->map(static function (array $row): array {
                            $option = $row['option'];

                            return [
                                'id' => $option->id,
                                 'code' => $option->option_code,
                                 'name' => $option->option_name,
                                 'color_code' => $option->color_code,
                                 'detail' => $option->option_detail,
                                 'is_disabled' => (bool) $option->is_disabled,
                                 'disable_text' => $option->disable_text,
                                 'images' => collect($option->option_images ?? [])
                                    ->map(static fn ($image): string => basename((string) $image))
                                    ->filter()
                                    ->values()
                                    ->all(),
                                'is_default' => (bool) $row['is_default'],
                                'quantity_rule' => $row['quantity_rule'],
                                'min_qty' => $row['min_qty'],
                                'max_qty' => $row['max_qty'],
                                'exact_qty' => $row['exact_qty'],
                                'remark_text' => $row['remark_text'] ?? null,
                                'show_in_order_summary' => (bool) $row['show_in_order_summary'],
                                'summary_label' => $row['summary_label'],
                                'summary_sort_order' => (int) $row['summary_sort_order'],
                                 'show_in_preview_summary' => (bool) $row['show_in_preview_summary'],
                                 'preview_summary_label' => $row['preview_summary_label'],
                                 'preview_summary_sort_order' => (int) $row['preview_summary_sort_order'],
                                'show_in_price_summary' => (bool) $row['show_in_price_summary'],
                                 'price_summary_label' => $row['price_summary_label'],
                                 'price_summary_sort_order' => (int) $row['price_summary_sort_order'],
                                 'price_summary_option_id' => $row['price_summary_option_id'] === null ? null : (int) $row['price_summary_option_id'],
                                 'show_in_confirm_price_summary' => (bool) $row['show_in_confirm_price_summary'],
                                 'confirm_price_summary_label' => $row['confirm_price_summary_label'],
                                 'confirm_price_summary_sort_order' => (int) $row['confirm_price_summary_sort_order'],
                                 'confirm_price_summary_option_id' => $row['confirm_price_summary_option_id'] === null ? null : (int) $row['confirm_price_summary_option_id'],
                                 'show_in_complete_summary' => (bool) $row['show_in_complete_summary'],
                                 'complete_summary_label' => $row['complete_summary_label'],
                                 'complete_summary_sort_order' => (int) $row['complete_summary_sort_order'],
                                 'show_in_complete_price_summary' => (bool) $row['show_in_complete_price_summary'],
                                 'complete_price_summary_label' => $row['complete_price_summary_label'],
                                 'complete_price_summary_sort_order' => (int) $row['complete_price_summary_sort_order'],
                                 'complete_price_summary_option_id' => $row['complete_price_summary_option_id'] === null ? null : (int) $row['complete_price_summary_option_id'],
                                  'show_in_pdf_summary' => (bool) $row['show_in_pdf_summary'],
                                 'pdf_summary_label' => $row['pdf_summary_label'],
                                 'pdf_summary_sort_order' => (int) $row['pdf_summary_sort_order'],
                                 'show_in_confirm_summary' => (bool) $row['show_in_confirm_summary'],
                                 'confirm_summary_label' => $row['confirm_summary_label'],
                                 'confirm_summary_sort_order' => (int) $row['confirm_summary_sort_order'],
                             ];
                        })
                        ->values()
                        ->all();

                    if ($options === [] && ! in_array($group->display_type, ['quantity_input', 'option_quantity'], true)) {
                        return null;
                    }
                    if ($group->display_type === 'option_quantity') {
                        if (empty($assignment->option_quantity['group_id'])) {
                            return null;
                        }
                        $options = [];
                    }

                    return [
                        'id' => $group->id,
                        'code' => $group->group_code,
                        'name' => $group->group_name,
                        'display_type' => $group->display_type ?: 'button',
                        'color_card_columns' => $group->color_card_columns ?? 5,
                        'image_grid_show_name' => (bool) $group->image_grid_show_name,
                        'image_grid_layout' => $group->image_grid_layout ?? 'compact',
                        'help_text' => $assignment->help_text ?? $group->help_text,
                        'quantity_min' => $assignment->quantity_min,
                        'quantity_max' => $assignment->quantity_max,
                        'option_quantity' => $assignment->option_quantity,
                        'description' => $group->description,
                        'remark_text' => $assignment->remark_text ?? $group->remark_text,
                        'is_required' => (bool) $group->is_required,
                        'has_option_configuration' => (bool) $assignment->has_option_configuration,
                        'show_in_order_summary' => (bool) $assignment->show_in_order_summary,
                        'summary_label' => $assignment->summary_label ?: $group->group_name,
                        'summary_sort_order' => (int) $assignment->summary_sort_order,
                         'show_in_preview_summary' => (bool) $assignment->show_in_preview_summary,
                         'preview_summary_label' => $assignment->preview_summary_label ?: $group->group_name,
                         'preview_summary_sort_order' => (int) $assignment->preview_summary_sort_order,
                         'show_in_price_summary' => (bool) $assignment->show_in_price_summary,
                         'price_summary_label' => $assignment->price_summary_label ?: $group->group_name,
                         'price_summary_sort_order' => (int) $assignment->price_summary_sort_order,
                         'price_summary_option_id' => $assignment->price_summary_option_id === null ? null : (int) $assignment->price_summary_option_id,
                         'show_in_confirm_price_summary' => (bool) $assignment->show_in_confirm_price_summary,
                         'confirm_price_summary_label' => $assignment->confirm_price_summary_label ?: $group->group_name,
                         'confirm_price_summary_sort_order' => (int) $assignment->confirm_price_summary_sort_order,
                         'confirm_price_summary_option_id' => $assignment->confirm_price_summary_option_id === null ? null : (int) $assignment->confirm_price_summary_option_id,
                         'show_in_complete_summary' => (bool) $assignment->show_in_complete_summary,
                         'complete_summary_label' => $assignment->complete_summary_label ?: $group->group_name,
                         'complete_summary_sort_order' => (int) $assignment->complete_summary_sort_order,
                         'show_in_complete_price_summary' => (bool) $assignment->show_in_complete_price_summary,
                         'complete_price_summary_label' => $assignment->complete_price_summary_label ?: $group->group_name,
                         'complete_price_summary_sort_order' => (int) $assignment->complete_price_summary_sort_order,
                         'complete_price_summary_option_id' => $assignment->complete_price_summary_option_id === null ? null : (int) $assignment->complete_price_summary_option_id,
                          'show_in_pdf_summary' => (bool) $assignment->show_in_pdf_summary,
                         'pdf_summary_label' => $assignment->pdf_summary_label ?: $group->group_name,
                         'pdf_summary_sort_order' => (int) $assignment->pdf_summary_sort_order,
                         'show_in_confirm_summary' => (bool) $assignment->show_in_confirm_summary,
                         'confirm_summary_label' => $assignment->confirm_summary_label ?: $group->group_name,
                         'confirm_summary_sort_order' => (int) $assignment->confirm_summary_sort_order,
                         'options' => $options,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        };

        $steps = $product->optionSteps
            ->map(static function ($step) use ($assignmentsByStep, $groupsForAssignments): array {
                return [
                    'id' => $step->id,
                    'name' => $step->step_name,
                    'is_summary_step' => (bool) $step->is_summary_step,
                    'groups' => $groupsForAssignments($assignmentsByStep->get($step->id, collect())),
                ];
            })
            ->filter(static fn (array $step): bool => $step['groups'] !== [] || $step['is_summary_step'])
            ->values();

        $unassignedGroups = $groupsForAssignments(
            $product->optionGroupAssignments
                ->filter(static fn ($assignment): bool => $assignment->product_option_step_id === null)
        );

        if ($unassignedGroups !== []) {
            $steps->push([
                'id' => null,
                'name' => $steps->isEmpty() ? 'Options' : 'Other options',
                'is_summary_step' => false,
                'groups' => $unassignedGroups,
            ]);
        }

        return $steps->all();
    }

    private function validateProductPriceRange(Product $product, int $quantity, array $selectedOptionIds): void
    {
        $rules = collect($this->storefrontOrderPricing($product)['product_rules'])
            ->filter(static fn (array $rule): bool => array_diff($rule['conditions'], $selectedOptionIds) === []);

        if ($rules->flatMap->tiers->whereNotNull('max_quantity')->isNotEmpty()
            && ! $rules->contains(static fn (array $rule): bool => ProductPriceRuleTier::matchingTier($rule['tiers'], $quantity) !== null)) {
            throw ValidationException::withMessages(['quantity' => 'この数量に対応する製作料金がありません。']);
        }
    }

    /**
     * Expose only the price fields required by the storefront calculator.
     * Product and option prices are still controlled by the existing Admin
     * price-rule screens; this keeps the order form independent from Eloquent
     * model internals and avoids exposing rule names or timestamps.
     *
     * @return array{price_display_type: string, discount_basis_points: int, discount_schedule: array|null, shipping_fee: int, shipping_free_minimum: int|null, product_rules: list<array<string, mixed>>, option_rules: list<array<string, mixed>>}
     */
    protected function storefrontOrderPricing(Product $product): array
    {
        $pricing = [
            'price_display_type' => $product->price_display_type === 'without_tax' ? 'without_tax' : 'with_tax',
            'discount_basis_points' => $product->activeDiscountBasisPoints(),
            'discount_schedule' => (float) $product->discount_percent > 0 && ($product->discount_starts_at || $product->discount_ends_at)
                ? [
                    'basis_points' => (int) round((float) $product->discount_percent * 100),
                    'starts_at' => $product->discount_starts_at?->getTimestamp(),
                    'ends_at' => $product->discount_ends_at?->getTimestamp(),
                ]
                : null,
            'shipping_fee' => (int) ($product->shipping_fee ?? 800),
            'shipping_free_minimum' => $product->shipping_free_minimum,
            'product_rules' => [],
            'option_rules' => [],
        ];

        if (
            Schema::hasTable('product_price_rules')
            && Schema::hasTable('product_price_rule_conditions')
            && Schema::hasTable('product_price_rule_tiers')
        ) {
            $unitSurcharge = (int) $product->unit_surcharge;
            $pricing['product_rules'] = ProductPriceRule::query()
                ->where('product_id', $product->id)
                ->with([
                    'conditions:id,product_price_rule_id,product_option_id',
                    'tiers',
                ])
                ->orderBy('id')
                ->get()
                ->map(static fn (ProductPriceRule $rule): array => [
                    'id' => $rule->id,
                    'unit_surcharge' => $unitSurcharge,
                    'unit_surcharge_with_tax' => intdiv($unitSurcharge * (10000 + (int) round((float) $rule->tax_rate * 100)), 10000),
                    'conditions' => $rule->conditions
                        ->pluck('product_option_id')
                        ->map(static fn ($id): int => (int) $id)
                        ->values()
                        ->all(),
                    'tiers' => $rule->tiers
                        ->map(static fn (ProductPriceRuleTier $tier): array => $tier->displayPrices())
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        }

        if (
            Schema::hasTable('option_price_rules')
            && Schema::hasTable('option_price_rule_conditions')
            && Schema::hasTable('option_price_rule_tiers')
        ) {
            $pricing['option_rules'] = OptionPriceRule::query()
                ->where(fn ($query) => $query->where('product_id', $product->id)->orWhereNull('product_id'))
                ->with([
                    'targetOption:id,option_group_id',
                    'conditions:id,option_price_rule_id,product_option_id',
                    'tiers:id,option_price_rule_id,quantity,additional_price,additional_price_with_tax',
                ])
                ->orderBy('id')
                ->get()
                ->map(static fn (OptionPriceRule $rule): array => [
                    'is_global' => $rule->product_id === null,
                    'target_option_id' => (int) $rule->target_product_option_id,
                    'target_group_id' => (int) ($rule->targetOption?->option_group_id ?? 0),
                    'price_type' => $rule->price_type,
                    'conditions' => $rule->conditions
                        ->pluck('product_option_id')
                        ->map(static fn ($id): int => (int) $id)
                        ->values()
                        ->all(),
                    'tiers' => $rule->tiers
                        ->map(static fn ($tier): array => [
                            'quantity' => (int) $tier->quantity,
                            'additional_price' => (float) $tier->additional_price,
                            'additional_price_with_tax' => (float) $tier->additional_price_with_tax,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        }

        return $pricing;
    }

    /**
     * Return active dependencies that can be applied to this product's
     * configured option groups. Both the trigger and the target must be present.
     *
     * @param  list<array{id: int|null, name: string, groups: list<array<string, mixed>>}>  $orderSteps
     * @return list<array{trigger_option_id: int, target_type: string, target_id: int, action_type: string}>
     */
    protected function quoteItem(Product $product, array $item): array
    {
        $quantity = $item['quantity'];
        $selected = $item['selected_option_ids'];
        $this->validateSelectedOptionQuantity($product, $quantity, $selected);
        $steps = $this->storefrontOrderSteps($product);
        $groups = collect($steps)->flatMap(fn (array $step) => $step['groups']);
        $optionQuantities = $this->resolveOptionQuantities($groups, $selected, $item['option_quantities'] ?? [], $quantity);
        $dependencies = collect($this->storefrontOptionDependencies($product, $steps))
            ->groupBy(fn ($rule) => $rule['target_type'].'-'.$rule['target_id']);
        $unavailable = static function ($rules) use ($selected): bool {
            if (! $rules) {
                return false;
            }
            $triggered = $rules->filter(fn ($rule) => in_array($rule['trigger_option_id'], $selected, true));

            return ($rules->contains('action_type', 'show') && ! $triggered->contains('action_type', 'show'))
                || ($rules->contains('action_type', 'unlock') && ! $triggered->contains('action_type', 'unlock'))
                || $triggered->whereIn('action_type', ['disable', 'hide', 'lock'])->isNotEmpty();
        };

        $summary = [];
        $optionNames = [];
        $confirmLabels = [];
        foreach ($groups as $group) {
            $groupUnavailable = $unavailable($dependencies->get('group-'.$group['id']));
            $count = 0;
            $availableCount = 0;
            foreach ($group['options'] as $option) {
                $allowed = ! $groupUnavailable && empty($option['is_disabled']) && ! $unavailable($dependencies->get('option-'.$option['id']));
                $availableCount += (int) $allowed;
                if (! in_array((int) $option['id'], $selected, true)) {
                    continue;
                }
                if (! $allowed) {
                    throw ValidationException::withMessages(['selected_option_ids' => '現在選択できないオプションがあります。']);
                }
                $count++;
                $optionNames[$option['id']] = $option['name'];
                $confirmLabels[$option['id']] = [
                    'label' => $option['confirm_summary_label'] ?: ($group['confirm_summary_label'] ?: $group['name']),
                    'key' => $group['display_type'] === 'switch' ? 'option-'.$option['id'] : 'group-'.$group['id'],
                ];
                $summary[] = $confirmLabels[$option['id']] + ['value' => $option['name']];
            }
            if (isset($optionQuantities['summaries'][$group['id']])) {
                $summary[] = ['key' => 'group-'.$group['id'], 'label' => $group['name'], 'value' => $optionQuantities['summaries'][$group['id']]];
            }
            if (! in_array($group['display_type'], ['switch', 'quantity_input', 'option_quantity'], true)
                && ($count > 1 || (! empty($group['is_required']) && $availableCount > 0 && $count === 0))) {
                throw ValidationException::withMessages(['selected_option_ids' => $group['name'].'をご選択ください。']);
            }
        }
        if (! empty($item['previous_order_number'])) {
            $summary[] = ['label' => '前回の注文番号', 'value' => $item['previous_order_number']];
        }

        $pricing = $this->storefrontOrderPricing($product);
        $withoutTax = $pricing['price_display_type'] === 'without_tax';
        $matches = fn ($rule) => array_diff($rule['conditions'], $selected) === [];
        $tier = static function (array $tiers) use ($quantity): ?array {
            $valid = collect($tiers)->filter(fn ($tier) => $tier['quantity'] > 0);

            return $valid->where('quantity', '<=', $quantity)->sortByDesc('quantity')->first()
                ?? $valid->firstWhere('is_display', true) ?? $valid->first();
        };

        $matchingProductRules = collect($pricing['product_rules'])->filter($matches);
        $defaultRule = $matchingProductRules->first(fn ($rule) => $rule['conditions'] === []);
        $hasDefaultTier = ProductPriceRuleTier::matchingTier($defaultRule['tiers'] ?? [], $quantity, false) !== null;
        $matchedPrice = $matchingProductRules
            ->sortByDesc(fn ($rule) => count($rule['conditions']))
            ->map(fn ($rule) => [
                'tier' => ProductPriceRuleTier::matchingTier($rule['tiers'], $quantity, ! $hasDefaultTier),
                'unit_surcharge' => $rule[$withoutTax ? 'unit_surcharge' : 'unit_surcharge_with_tax'],
            ])
            ->first(static fn (array $price): bool => $price['tier'] !== null);
        if ($matchedPrice === null) {
            throw ValidationException::withMessages(['price' => '選択された条件の価格を確認できません。']);
        }
        $base = ProductPriceRuleTier::totalForQuantity($matchedPrice['tier'], $quantity, ! $withoutTax)
            + $matchedPrice['unit_surcharge'] * $quantity;
        $baseAmount = (int) round($base);
        $optionRules = collect($pricing['option_rules'])->filter(fn ($rule) =>
            isset($optionNames[$rule['target_option_id']]) && $matches($rule) && $tier($rule['tiers']));
        $localTargets = $optionRules->where('is_global', false)->pluck('target_option_id')->flip();
        $charges = [];
        $chargeLines = [];
        foreach ($optionRules as $rule) {
            $id = $rule['target_option_id'];
            if ($rule['is_global'] && $localTargets->has($id)) {
                continue;
            }
            $unit = $tier($rule['tiers'])[$withoutTax ? 'additional_price' : 'additional_price_with_tax'];
            $optionCount = $optionQuantities['counts'][$id] ?? $quantity;
            $priceType = $rule['price_type'];
            $lineQuantity = $priceType === 'per_piece' ? $optionCount : 1;
            $amount = $optionCount === 0 ? 0 : (int) round($unit * $lineQuantity);
            $charges[$id] = ($charges[$id] ?? 0) + $amount;
            $line = $chargeLines[$id][$priceType] ?? ['amount' => 0, 'quantity' => $lineQuantity, 'unit_price' => 0];
            $line['amount'] += $amount;
            $line['unit_price'] += $optionCount === 0 ? 0 : $unit;
            $chargeLines[$id][$priceType] = $line;
        }
        $subtotal = $baseAmount + array_sum($charges);
        $discount = intdiv(max(0, $subtotal) * $pricing['discount_basis_points'], 10000);
        $shipping = $pricing['shipping_free_minimum'] !== null
            && round($withoutTax ? $base * 1.1 : $base) >= (int) $pricing['shipping_free_minimum']
            ? 0 : (int) round($pricing['shipping_fee'] * ($withoutTax ? 1 : 1.1));
        $amountBeforeTax = $subtotal - $discount + $shipping;
        $tax = $withoutTax ? intdiv($amountBeforeTax, 10) : null;
        $total = $amountBeforeTax + ($tax ?? 0);
        $priceRows = [['label' => '商品代金', 'amount' => $baseAmount, 'kind' => 'product']];
        foreach ($charges as $id => $amount) {
            $priceRows[] = ['label' => $optionNames[$id], 'key' => $confirmLabels[$id]['key'], 'amount' => $amount, 'kind' => 'charge'];
        }
        $priceRows[] = ['label' => $withoutTax ? '小計(税抜)' : '小計(税込)', 'amount' => $subtotal, 'kind' => 'subtotal'];
        if ($discount > 0) {
            $priceRows[] = ['label' => 'お値引き', 'amount' => $discount, 'kind' => 'discount'];
        }
        $priceRows[] = ['label' => $withoutTax ? '送料(税抜)' : '送料(税込)', 'amount' => $shipping, 'kind' => 'shipping'];
        if ($tax !== null) {
            $priceRows[] = ['label' => '消費税(10%)', 'amount' => $tax, 'kind' => 'tax'];
        }
        $priceRows[] = ['label' => '合計(税込)', 'amount' => $total, 'kind' => 'total'];

        return [
            'summary' => OrderSummaryFields::appendPreviewRows($summary, $product->preview_summary_custom_rows ?? []), 'priceRows' => $priceRows,
            'quote' => ['product' => $baseAmount, 'subtotal' => $subtotal, 'discount' => $discount, 'shipping' => $shipping, 'tax' => $tax, 'total' => $total],
            'chargeLines' => $chargeLines,
            'optionCounts' => $optionQuantities['counts'],
            'optionQuantities' => $optionQuantities['values'],
            'quantitySummaries' => $optionQuantities['summaries'],
            'isFixedTotal' => isset($matchedPrice['tier']['max_quantity']),
            ...$this->confirmRows($product, $groups, $optionNames, $charges, $quantity, $optionQuantities['summaries']),
        ];
    }

    private function repriceConfiguredOrder(Product $product, array $payload, int $quantity, array $selected, bool $pdf = false): array
    {
        $groups = collect($this->storefrontOrderSteps($product))->flatMap(fn (array $step) => $step['groups']);
        if ((float) $product->discount_percent <= 0 && ! $groups->contains('display_type', 'option_quantity')) {
            return $payload;
        }

        $result = $this->quoteItem($product, [
            'quantity' => $quantity,
            'selected_option_ids' => $selected,
            'option_quantities' => $payload['option_quantities'] ?? [],
        ]);
        $payload['option_quantities'] = $result['optionQuantities'];
        $totals = $result['quote'];
        foreach (['subtotal', 'shipping', 'tax', 'discount', 'total'] as $kind) {
            $payload[$kind.'_amount'] = $totals[$kind];
        }

        foreach (['summary', 'order_summary', 'confirm_summary', 'complete_summary'] as $section) {
            foreach ($payload[$section] ?? [] as $index => $row) {
                $key = $row['key'] ?? '';
                if (preg_match('/^group-(\d+)$/', $key, $match) && isset($result['quantitySummaries'][(int) $match[1]])) {
                    $payload[$section][$index]['value'] = $result['quantitySummaries'][(int) $match[1]];
                }
            }
        }

        $groupOptions = $groups->mapWithKeys(fn (array $group) => [$group['id'] => array_column($group['options'], 'id')]);
        $prefixes = ['price_rows' => 'price_summary', 'confirm_price_rows' => 'confirm_price_summary', 'complete_price_rows' => 'complete_price_summary'];
        foreach ($prefixes as $section => $prefix) {
            $configuredFields = OrderSummaryFields::build($groups, 'show_in_'.$prefix, $prefix.'_sort_order', $prefix.'_label', $prefix.'_option_id')->keyBy('key');
            foreach ($payload[$section] ?? [] as $index => $row) {
                $kind = $row['kind'] ?? 'charge';
                if (array_key_exists($kind, $totals)) {
                    $payload[$section][$index]['amount'] = $totals[$kind] ?? 0;
                    continue;
                }
                $key = $row['key'] ?? '';
                $source = $pdf && !empty($product->pdf_price_summary_fields) ? null : ($configuredFields[$key]['price_option_id'] ?? null);
                $ids = match (true) {
                    $source !== null => [$source],
                    str_starts_with($key, 'option-') => [(int) substr($key, 7)],
                    str_starts_with($key, 'group-') => $groupOptions->get((int) substr($key, 6), []),
                    default => [],
                };
                $ids = array_intersect($ids, $selected);
                $amount = 0;
                $unitPrice = 0;
                $priceType = $row['price_type'] ?? 'per_piece';
                $lineQuantity = $priceType === 'per_piece' ? $quantity : 1;
                foreach ($ids as $id) {
                    $lines = $result['chargeLines'][$id] ?? [];
                    if ($pdf) {
                        $amount += $lines[$priceType]['amount'] ?? 0;
                        $unitPrice += $lines[$priceType]['unit_price'] ?? 0;
                        if ($priceType === 'per_piece' && isset($result['optionCounts'][$id])) {
                            $lineQuantity = $result['optionCounts'][$id];
                        }
                    } else {
                        $amount += array_sum(array_column($lines, 'amount'));
                    }
                }
                $payload[$section][$index]['amount'] = $amount;
                if ($pdf) {
                    $payload[$section][$index]['line_quantity'] = $lineQuantity;
                    $payload[$section][$index]['unit_price'] = $unitPrice;
                }
            }
        }
        if ($pdf) {
            $payload['price_rows'] = array_values(array_filter($payload['price_rows'] ?? [], fn (array $row) => ($row['kind'] ?? '') !== 'product'));
            array_unshift($payload['price_rows'], [
                'label' => '商品代金', 'kind' => 'product', 'amount' => $totals['product'],
                'price_type' => $result['isFixedTotal'] ? 'per_order' : 'per_piece',
            ]);
        }

        return $payload;
    }

    private function resolveOptionQuantities(Collection $groups, array $selected, array $inputs, int $quantity): array
    {
        $groupsById = $groups->keyBy('id');
        $counts = [];
        $values = [];
        $summaries = [];
        foreach ($groups->where('display_type', 'option_quantity') as $group) {
            $settings = $group['option_quantity'];
            $source = $groupsById->get($settings['group_id']);
            $selectedIds = array_values(array_intersect(array_column($source['options'] ?? [], 'id'), $selected));
            $option = $selectedIds[0] ?? null;
            $count = 0;
            if ($option !== null && (int) $option !== (int) ($settings['none_option_id'] ?? 0)) {
                $count = (int) ($inputs[$group['id']] ?? $settings['default']);
                if ($count < $group['quantity_min'] || $count > $group['quantity_max']) {
                    throw ValidationException::withMessages([
                        'option_quantities.'.$group['id'] => $group['name'].'は'.$group['quantity_min'].'〜'.$group['quantity_max'].'個で入力してください。',
                    ]);
                }
            }
            $totalCount = $count * $quantity;
            $values[$group['id']] = $count;
            if ($option !== null) {
                $counts[$option] = $totalCount;
            }
            $summaries[$group['id']] = '1枚あたり'.$count.'個（合計'.$totalCount.'個）';
        }

        return ['counts' => $counts, 'values' => $values, 'summaries' => $summaries];
    }

    private function confirmRows(Product $product, Collection $groups, array $selectedNames, array $charges, int $quantity, array $quantitySummaries): array
    {
        $groupsById = $groups->keyBy('id');
        $summaryFields = OrderSummaryFields::build($groups, 'show_in_confirm_summary', 'confirm_summary_sort_order', 'confirm_summary_label');
        $priceFields = OrderSummaryFields::build($groups, 'show_in_confirm_price_summary', 'confirm_price_summary_sort_order', 'confirm_price_summary_label', 'confirm_price_summary_option_id');

        $summary = $summaryFields->map(static function (array $field) use ($groupsById, $selectedNames, $quantity, $quantitySummaries): array {
            $group = $groupsById[$field['group_id']];
            $isQuantity = $group['display_type'] === 'quantity_input';
            if ($isQuantity) {
                $value = (string) $quantity;
            } elseif ($group['display_type'] === 'option_quantity') {
                $value = $quantitySummaries[$group['id']] ?? '-';
            } elseif ($field['option_id'] !== null) {
                $value = isset($selectedNames[$field['option_id']]) ? 'あり' : 'なし';
            } else {
                $names = collect($group['options'])->pluck('id')
                    ->map(static fn ($id) => $selectedNames[$id] ?? null)->filter()->implode('、');
                $value = $names !== '' ? $names : ($group['display_type'] === 'switch' ? 'なし' : '-');
            }

            return ['label' => $field['label'], 'value' => $value, 'sort_order' => $field['sort_order'], 'is_quantity' => $isQuantity];
        });

        if (Schema::hasTable('product_confirm_summary_custom_rows')) {
            $summary = $summary->concat($product->loadMissing('confirmSummaryCustomRows')->confirmSummaryCustomRows
                ->map(static fn ($row): array => [
                    'label' => $row->label, 'value' => $row->content ?? '', 'sort_order' => (int) $row->sort_order,
                ]));
        }

        $confirmCharges = $priceFields->map(static function (array $field) use ($groupsById, $charges): array {
            $source = $field['price_option_id'];
            $amount = $source !== null ? ($charges[$source] ?? 0) : collect($groupsById[$field['group_id']]['options'])
                ->sum(static fn ($option) => $charges[$option['id']] ?? 0);

            return ['label' => $field['label'], 'amount' => $amount];
        });

        return [
            'confirmSummary' => OrderSummaryFields::appendPreviewRows(
                $summary->sortBy('sort_order')->values()->all(), $product->preview_summary_custom_rows ?? []
            ),
            'confirmCharges' => $confirmCharges->all(),
        ];
    }

    protected function storefrontOptionDependencies(Product $product, array $orderSteps): array
    {
        $groups = collect($orderSteps)
            ->pluck('groups')
            ->flatten(1);

        $groupIds = $groups
            ->pluck('id')
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->values();

        $optionIds = $groups
            ->pluck('options')
            ->flatten(1)
            ->pluck('id')
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->values();

        if ($groupIds->isEmpty() || $optionIds->isEmpty()) {
            return [];
        }

        return OptionDependency::query()
            ->applicableTo($product)
            ->where('is_active', true)
            ->whereIn('trigger_product_option_id', $optionIds)
            ->where(function ($query) use ($groupIds, $optionIds): void {
                $query
                    ->where(function ($groupQuery) use ($groupIds): void {
                        $groupQuery
                            ->where('target_type', 'group')
                            ->whereIn('target_option_group_id', $groupIds);
                    })
                    ->orWhere(function ($optionQuery) use ($optionIds): void {
                        $optionQuery
                            ->where('target_type', 'option')
                            ->whereIn('target_product_option_id', $optionIds);
                    });
            })
            ->get([
                'trigger_product_option_id',
                'target_type',
                'target_product_option_id',
                'target_option_group_id',
                'action_type',
            ])
            ->map(static function (OptionDependency $dependency): array {
                return [
                    'trigger_option_id' => (int) $dependency->trigger_product_option_id,
                    'target_type' => $dependency->target_type,
                    'target_id' => (int) ($dependency->target_type === 'group'
                        ? $dependency->target_option_group_id
                        : $dependency->target_product_option_id),
                    'action_type' => $dependency->action_type,
                ];
            })
            ->values()
            ->all();
    }
}
