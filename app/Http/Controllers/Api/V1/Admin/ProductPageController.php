<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Review;
use App\Support\UploadedImage;
use App\Services\ProductContentRevisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductPageController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Admin Editor
    |--------------------------------------------------------------------------
    */

    public function edit(
        Product $product
    ) {
        $product->load([
            'layout',
            'page',
        ]);

        if (
            ! $product->layout
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Please select a Product Layout first.',

            ], 422);

        }

        $page =
            $product
                ->page()
                ->firstOrCreate(
                    [],
                    [
                        'draft_content_json' => [

                            'version' => 1,

                            'blocks' => [],

                        ],
                    ]
                );

        $layout =
            $product
                ->layout
                ->draft_layout_json
            ??
            $product
                ->layout
                ->published_layout_json;

        return response()->json([

            'success' => true,

            'data' => [

                'product' => [

                    'id' => $product->id,

                    'name' => $product->name,

                    'slug' => $product->slug,

                    'product_code' => $product->product_code,

                    'status' => $product->status,

                ],

                'product_layout' => [

                    'id' => $product->layout->id,

                    'name' => $product->layout->name,

                    'status' => $product->layout->status,

                    'layout' => $layout,

                ],

                'content' => $page->draft_content_json
                    ??
                    [
                        'version' => 1,
                        'blocks' => [],
                    ],

                'published_at' => $page->published_at,

                'faq_products' => Faq::forCategory('product')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get([
                        'id',
                        'product_key',
                        'faq_name',
                        'is_active',
                    ])
                    ->map(
                        fn (Faq $faq): array => [
                            'id' => (int) $faq->id,
                            'material' => (string) ($faq->material ?? ''),
                            'question_name' => (string) ($faq->question_name ?? ''),
                            'is_active' => (bool) $faq->is_active,
                        ]
                    )
                    ->values()
                    ->all(),

                'review_product_types' => Review::tableExists()
                        ? Review::query()
                            ->whereNotNull('product_type')
                            ->where('product_type', '<>', '')
                            ->select('product_type')
                            ->distinct()
                            ->orderBy('product_type')
                            ->pluck('product_type')
                            ->map(static fn (mixed $type): string => trim((string) $type))
                            ->filter()
                            ->unique()
                            ->values()
                            ->all()
                        : [],

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Draft
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Product $product
    ) {
        $product->load(
            'layout'
        );

        if (
            ! $product->layout
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Please select a Product Layout first.',

            ], 422);

        }

        $layout =
            $product
                ->layout
                ->draft_layout_json
            ??
            $product
                ->layout
                ->published_layout_json;

        if (
            empty(
                $layout['rows']
                ?? []
            )
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Selected layout is empty.',

            ], 422);

        }

        $request->validate([

            'blocks' => [
                'present',
                'array',
            ],

        ]);

        $cleanContent = $this->validatedContent($request, $layout);

        $page = app(ProductContentRevisionService::class)->saveDraft($product, [
            'version' => 1,
            'blocks' => $cleanContent,
        ]);

        return response()->json([

            'success' => true,

            'message' => 'Product content draft saved.',

            'data' => [

                'draft_content_json' => $page
                    ->fresh()
                    ->draft_content_json,

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Publish
    |--------------------------------------------------------------------------
    */

    private function validatedContent(Request $request, array $layout): array
    {
        $layoutBlocks =
            $this->collectLayoutBlocks(
                $layout
            );

        $incoming =
            $request->input(
                'blocks',
                []
            );

        $cleanContent =
            [];

        foreach (
            $layoutBlocks as $blockId => $blockType
        ) {

            if (
                ! array_key_exists(
                    $blockId,
                    $incoming
                )
            ) {

                continue;

            }

            $cleanContent[
                $blockId
            ] =
                $this->sanitizeBlockContent(

                    $blockType,

                    $incoming[
                        $blockId
                    ]

                );

        }

        $selectedFaqProductIds = collect($cleanContent)
            ->filter(
                fn (mixed $blockContent): bool => is_array($blockContent)
                    && ! empty($blockContent['faq_product_id'])
            )
            ->map(
                fn (array $blockContent): int => (int) $blockContent['faq_product_id']
            )
            ->filter()
            ->unique()
            ->values();

        if ($selectedFaqProductIds->isNotEmpty()) {
            $validFaqProductIds = Faq::forCategory('product')
                ->whereIn('id', $selectedFaqProductIds->all())
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            if ($selectedFaqProductIds->diff($validFaqProductIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'blocks' => 'Please select a valid Product FAQ.',
                ]);
            }
        }

        $selectedReviewProductTypes = collect($cleanContent)
            ->filter(
                fn (mixed $blockContent): bool => is_array($blockContent)
                    && ! empty($blockContent['review_product_type'])
            )
            ->map(
                fn (array $blockContent): string => trim((string) $blockContent['review_product_type'])
            )
            ->filter()
            ->unique()
            ->values();

        if ($selectedReviewProductTypes->isNotEmpty()) {
            $validReviewProductTypes = Review::tableExists()
                ? Review::query()
                    ->whereIn('product_type', $selectedReviewProductTypes->all())
                    ->pluck('product_type')
                    ->map(static fn (mixed $type): string => trim((string) $type))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all()
                : [];

            if ($selectedReviewProductTypes->diff($validReviewProductTypes)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'blocks' => 'Please select a valid Product Review type.',
                ]);
            }
        }

        return $cleanContent;
    }

    public function publish(
        Request $request,
        Product $product
    ) {
        $product->load([
            'layout',
            'page',
        ]);

        if (
            ! $product->layout
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Product Layout is not selected.',

            ], 422);

        }

        if (
            empty(
                $product
                    ->layout
                    ->published_layout_json
            )
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Please publish the Product Layout first.',

            ], 422);

        }

        $content = null;
        if ($request->exists('blocks')) {
            $request->validate(['blocks' => ['present', 'array']]);
            $layout = $product->layout->draft_layout_json ?? $product->layout->published_layout_json;
            if (empty($layout['rows'] ?? [])) {
                return response()->json(['success' => false, 'message' => 'Selected layout is empty.'], 422);
            }
            $content = ['version' => 1, 'blocks' => $this->validatedContent($request, $layout)];
        }

        $page = $product->page;

        if (
            $content === null && (! $page
            ||
            empty(
                $page->draft_content_json
            ))
        ) {

            return response()->json([

                'success' => false,

                'message' => 'Product content draft not found.',

            ], 422);

        }

        $page = app(ProductContentRevisionService::class)->publish($product, $content);

        return response()->json([

            'success' => true,

            'message' => 'Product page published.',

            'data' => [

                'draft_content_json' => $page->draft_content_json,

                'published_at' => $page
                    ->fresh()
                    ->published_at,

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Public API
    |--------------------------------------------------------------------------
    */

    public function show(
        string $productPath
    ) {

        $productPath =
            trim(
                $productPath,
                '/'
            );

        $product = Product::query()
            ->where(
                'slug',
                $productPath
            )
            ->where(
                'status',
                'active'
            )
            ->firstOrFail();

        if (
            $product->status
            !== 'active'
        ) {

            abort(
                404
            );

        }

        $product->load([
            'layout',
            'page',
        ]);

        if (
            ! $product->layout
            ||
            empty(
                $product
                    ->layout
                    ->published_layout_json
            )
        ) {

            abort(
                404
            );

        }

        if (
            ! $product->page
            ||
            empty(
                $product
                    ->page
                    ->published_content_json
            )
        ) {

            abort(
                404
            );

        }

        return response()->json([

            'success' => true,

            'data' => [

                'product' => [

                    'id' => $product->id,

                    'name' => $product->name,

                    'slug' => $product->slug,

                    'product_code' => $product->product_code,

                ],

                'layout' => $product
                    ->layout
                    ->published_layout_json,

                'content' => $product
                    ->page
                    ->published_content_json,

                'published_at' => $product
                    ->page
                    ->published_at,

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Collect Layout Blocks
    |--------------------------------------------------------------------------
    */

    public function sanitizePreviewContent(array $layout, array $incoming): array
    {
        $clean = [];
        foreach ($this->collectLayoutBlocks($layout) as $blockId => $type) {
            if (array_key_exists($blockId, $incoming)) {
                $clean[$blockId] = $this->sanitizeBlockContent($type, $incoming[$blockId]);
            }
        }

        return $clean;
    }

    private function collectLayoutBlocks(
        array $layout
    ): array {
        $result =
            [];

        foreach (
            $layout['rows']
            ?? [] as $row
        ) {

            foreach (
                $row['columns']
                ?? [] as $column
            ) {

                foreach (
                    $column['blocks']
                    ?? [] as $block
                ) {

                    $this->collectBlock(
                        $block,
                        $result
                    );

                }

            }

        }

        return $result;
    }

    private function collectBlock(
        array $block,
        array &$result
    ): void {
        if (
            isset(
                $block['id'],
                $block['type']
            )
        ) {

            $result[
                $block['id']
            ] =
                $block['type'];

        }

        if (
            (
                $block['type']
                ?? null
            )
            === 'accordion'
        ) {

            foreach (
                $block['children']
                ?? [] as $child
            ) {

                $this->collectBlock(
                    $child,
                    $result
                );

            }

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Sanitize Block Content
    |--------------------------------------------------------------------------
    */

    private function sanitizeBlockContent(
        string $type,
        mixed $content
    ): array {
        if (
            ! is_array(
                $content
            )
        ) {

            return [];

        }

        return match (
            $type
        ) {

            /*
             * Product Header
             */
            'product_header' => [

                'title_appearance' => ($content['title_appearance'] ?? '') === 'compact_bar' ? 'compact_bar' : 'default',
                'text_color' => $this->hexColorValue($content['text_color'] ?? null, '#000000'),

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    255
                ),

                'updated_date' => $this->stringValue(
                    $content['updated_date']
                    ?? null,
                    20
                ),

                'background_color' => $this->hexColorValue(
                    $content['background_color']
                    ?? null,
                    '#ffffff'
                ),

                'show_share' => (bool)
                    (
                        $content['show_share']
                        ?? false
                    ),

            ],

            /*
             * Gallery
             */
            'product_gallery' => [

                'columns' => in_array($content['columns'] ?? null, [3, '3', 4, '4'], true) ? (int) $content['columns'] : 2,
                'thumbnail_layout' => $this->enumValue($content['thumbnail_layout'] ?? null, ['in_column', 'full_width'], 'in_column'),

                'images' => $this->stringArray(
                    $content['images']
                    ?? []
                ),

                'image_alts' => $this->stringArrayPreservingEmpty(
                    $content['image_alts']
                    ?? [],
                    500
                ),

            ],

            /*
             * Product Details
             */
            'product_details' => array_merge(\App\Support\ProductDetailsPriceContent::normalize($content), [

                'reference_price' => $this->stringValue(
                    $content['reference_price']
                    ?? null,
                    255
                ),

                'total_price' => $this->stringValue(
                    $content['total_price']
                    ?? null,
                    255
                ),

                'shipping_days' => $this->integerValue(
                    $content['shipping_days']
                    ?? null,
                    0,
                    365
                ),

                'shipping_note' => ($content['shipping_note_format'] ?? 'plain') === 'html'
                    ? (new \App\Support\RichTextSanitizer)->sanitize(
                        $this->stringValue($content['shipping_note'] ?? null, 20000) ?? ''
                    )
                    : $this->stringValue($content['shipping_note'] ?? null, 2000),

                'shipping_note_format' => $this->enumValue(
                    $content['shipping_note_format'] ?? 'plain',
                    ['plain', 'html'],
                    'plain'
                ),

                'highlight_title' => $this->stringValue(
                    $content['highlight_title']
                    ?? null,
                    1000
                ),

                'highlight_title_color' => $this->hexColorValue(
                    $content['highlight_title_color']
                    ?? null,
                    '#f59420'
                ),

            ]),

            /*
             * Heading
             */
            'heading' => \App\Support\HeadingContent::normalize($content),

            'multi_photo' => $this->normalizeMultiPhoto($content),

            /*
             * Rich Text
             */
            'rich_text' => [

                'content' => (
                    $content['content_format']
                    ?? 'plain'
                ) === 'html'
                        ? $this->sanitizeRichTextHtml(
                            $content['content']
                            ?? null
                        )
                        : $this->stringValue(
                            $content['content']
                            ?? null,
                            20000
                        ),

                'content_format' => $this->enumValue(
                    $content['content_format']
                    ?? null,
                    [
                        'plain',
                        'html',
                    ],
                    'plain'
                ),

                'text_size' => $this->enumValue(
                    $content['text_size']
                    ?? null,
                    [
                        'normal',
                        'small',
                    ],
                    'normal'
                ),

                'text_appearance' => $this->enumValue(
                    $content['text_appearance'] ?? null,
                    ['plain', 'thought_bubble'],
                    'plain'
                ),

                'bubble_color' => $this->hexColorValue(
                    $content['bubble_color'] ?? null,
                    '#fff2cc'
                ),

            ],

            /*
             * Image
             */
            'image' => [

                'url' => $this->stringValue(
                    $content['url']
                    ?? null,
                    2000
                ),

                'alt' => $this->stringValue(
                    $content['alt']
                    ?? null,
                    500
                ),

                'image_link_url' => $this->stringValue($content['image_link_url'] ?? null, 2000),

                'open_in_modal' => (bool) (
                    $content['open_in_modal']
                    ?? false
                ),

                ...\App\Support\ImageCampaign::normalize($content),
            ],

            'image_detail_pair' => $this->sanitizeImageDetailPair($content),
            'image_swatches' => $this->sanitizeImageSwatches($content),

            /*
             * YouTube video and optional tags
             */
            'youtube' => array_merge(\App\Support\YoutubeTagsContent::normalize($content), [

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

                'youtube_id' => $this->stringValue(
                    $content['youtube_id']
                    ?? null,
                    30
                ),

                'youtube_url' => $this->stringValue(
                    $content['youtube_url']
                    ?? null,
                    2000
                ),

                'thumbnail_url' => $this->stringValue(
                    $content['thumbnail_url']
                    ?? null,
                    2000
                ),

                'link_text' => $this->stringValue(
                    $content['link_text']
                    ?? null,
                    1000
                ),

                'link_url' => $this->stringValue(
                    $content['link_url']
                    ?? null,
                    2000
                ),

            ]),

            /*
             * Related blog articles
             */
            'related_blogs' => [

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

                'articles' => $this->sanitizeRelatedBlogArticles(
                    $content['articles']
                    ?? null,
                    $content
                ),

            ],

            /*
             * Button
             */
            'button' => \App\Support\ButtonGroupContent::normalize($content),

            /*
             * Downloadable Template Button
             */
            'template_button' => [

                'text' => $this->stringValue(
                    $content['text']
                    ?? null,
                    255
                ),

                'template_url' => $this->stringValue(
                    $content['template_url']
                    ?? null,
                    2000
                ),

                'template_name' => $this->stringValue(
                    $content['template_name']
                    ?? null,
                    255
                ),

            ],

            /*
             * Text Link
             */
            'text_link' => array_merge(\App\Support\TextLinkDownload::normalize($content), [

                'text' => $this->stringValue(
                    $content['text']
                    ?? null,
                    1000
                ),

                'url' => $this->stringValue(
                    $content['url']
                    ?? null,
                    2000
                ),

                'target' => $this->enumValue(

                    $content['target']
                    ?? null,

                    [
                        '_self',
                        '_blank',
                    ],

                    '_self'

                ),

                'text_color' => $this->hexColorValue(
                    $content['text_color']
                    ?? null,
                    '#111111'
                ),

            ]),

            /*
             * Flexible Custom Table V2
             */
            'custom_table' => array_merge(\App\Support\CustomTableBusinessDays::settings($content), [
                'typography' => $this->enumValue($content['typography'] ?? null, ['default', 'quantity_price'], 'default'),

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

                'rows' => $this->sanitizeFlexibleTableRows(
                    $content['rows']
                    ?? []
                ),

            ]),

            /*
             * Info Card
             */
            'info_card' => [

                'image_link_url' => $this->stringValue(
                    array_key_exists('image_link_url', $content)
                        ? $content['image_link_url']
                        : ($content['link_url'] ?? null),
                    2000
                ),

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

                'title_color' => $this->hexColorValue(
                    $content['title_color']
                    ?? null,
                    '#281600'
                ),

                'image_url' => $this->stringValue(
                    $content['image_url']
                    ?? null,
                    2000
                ),

                'description' => $this->stringValue(
                    $content['description']
                    ?? null,
                    10000
                ),

                'link_text' => $this->stringValue(
                    $content['link_text']
                    ?? null,
                    255
                ),

                'link_url' => $this->stringValue(
                    $content['link_url']
                    ?? null,
                    2000
                ),

            ],

            /*
             * Accordion
             */
            'accordion' => [

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

            ],

            /*
             * Product FAQ
             */
            'faq' => [

                'faq_product_id' => $this->integerValue(
                    $content['faq_product_id']
                    ?? null,
                    1,
                    PHP_INT_MAX
                ),

            ],

            /*
             * Product Reviews
             */
            'review' => [

                'review_product_type' => $this->stringValue(
                    $content['review_product_type']
                    ?? null,
                    100
                ),

            ],

            /*
             * OptionCardGrid
             */
            'option_card_grid' => $this->sanitizeOptionCardGridContent(
                $content
            ),

            /*
             * Shipping Schedule
             */
            'shipping_schedule' => [

                'title' => $this->stringValue(
                    $content['title']
                    ?? null,
                    1000
                ),

                'display_type' => $this->enumValue(

                    $content['display_type']
                    ?? null,

                    [
                        'stacked',
                        'grouped',
                        'summary',
                    ],

                    'stacked'

                ),

                'intro_text' => $this->stringValue(
                    $content['intro_text']
                    ?? null,
                    2000
                ),

                'start_label' => $this->stringValue(
                    $content['start_label']
                    ?? null,
                    500
                ),

                'shipping_label' => $this->stringValue(
                    $content['shipping_label']
                    ?? null,
                    500
                ),

                'footer_note' => $this->stringValue(
                    $content['footer_note']
                    ?? null,
                    10000
                ),

                'start_background' => $this->hexColorValue($content['start_background'] ?? null, '#bee0fa'),

                'schedules' => $this->sanitizeShippingSchedules(
                    $content['schedules']
                    ?? []
                ),

            ],

            /*
             * System Components
             */
            'usage_examples' => \App\Support\UsageExamplesContent::normalize($content),
            'product_features' => \App\Support\ProductFeaturesContent::normalize($content),
            'product_catalog' => \App\Support\ProductCatalogContent::normalize($content),
            'custom_faq' => \App\Support\CustomFaqContent::normalize($content),
            'faq_accordion' => \App\Support\FaqAccordionContent::normalize($content),
            'x_posts' => \App\Support\XPostsContent::normalize($content),
            'product_anatomy' => \App\Support\ProductAnatomyContent::normalize($content),
            'gallery_showcase' => \App\Support\GalleryShowcaseContent::normalize($content),
            'attachment_gallery' => \App\Support\AttachmentGalleryContent::normalize($content),
            'price_matrix' => \App\Support\PriceMatrixContent::normalize($content),

            'price_accordion',
            'production_schedule',
            'divider',
            'spacer' => [],

            default => [],

        };
    }

    /*
    |--------------------------------------------------------------------------
    | Related Blogs Sanitizer
    |--------------------------------------------------------------------------
    */

    private function sanitizeRelatedBlogArticles(
        mixed $articles,
        array $legacyContent
    ): array {
        if (
            ! is_array(
                $articles
            )
        ) {

            $articles = [
                [
                    'title' => $legacyContent['article_1_title']
                        ?? null,
                    'url' => $legacyContent['article_1_url']
                        ?? null,
                    'image_url' => $legacyContent['article_1_image_url']
                        ?? null,
                ],
                [
                    'title' => $legacyContent['article_2_title']
                        ?? null,
                    'url' => $legacyContent['article_2_url']
                        ?? null,
                    'image_url' => $legacyContent['article_2_image_url']
                        ?? null,
                ],
            ];

        }

        $sanitized = [];

        foreach (
            array_slice(
                $articles,
                0,
                20
            ) as $article
        ) {
            if (
                ! is_array(
                    $article
                )
            ) {

                continue;

            }

            $item = [
                'underline' => filter_var($article['underline'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'title' => $this->stringValue(
                    $article['title']
                    ?? null,
                    1000
                ),
                'url' => $this->stringValue(
                    $article['url']
                    ?? null,
                    2000
                ),
                'image_url' => $this->stringValue(
                    $article['image_url']
                    ?? null,
                    2000
                ),
            ];

            if (
                $item['title'] === null
                && $item['url'] === null
                && $item['image_url'] === null
            ) {

                continue;

            }

            $sanitized[] = $item;
        }

        return $sanitized;
    }

    /*
    |--------------------------------------------------------------------------
    | OptionCardGrid Sanitizer
    |--------------------------------------------------------------------------
    */

    private function sanitizeOptionCardGridContent(
        array $content
    ): array {

        $sanitized = [

            'title' => $this->stringValue(
                $content['title']
                ?? null,
                1000
            ),

            'intro' => $this->stringValue(
                $content['intro']
                ?? null,
                5000
            ),

            'options_json' => $this->stringValue(
                $content['options_json']
                ?? null,
                50000
            ),

            'tabs' => [],

        ];

        if (
            isset($content['tabs'])
            &&
            is_array($content['tabs'])
        ) {

            foreach ($content['tabs'] as $tab) {

                if (! is_array($tab)) {
                    continue;
                }

                $type =
                    in_array(
                        $tab['type'] ?? '',
                        ['parts', 'cards'],
                        true
                    )
                    ? $tab['type']
                    : 'cards';

                $tabData = [

                    'id' => $this->stringValue(
                        $tab['id'] ?? uniqid('tab_'),
                        100
                    ),

                    'title' => $this->stringValue(
                        $tab['title'] ?? '',
                        255
                    ),

                    'type' => $type,

                    'items' => [],

                ];

                if ($type === 'parts') {

                    $tabData['banner_image_url'] =
                        $this->stringValue(
                            $tab['banner_image_url'] ?? null,
                            2000
                        );

                    $tabData['banner_link_url'] =
                        $this->stringValue(
                            $tab['banner_link_url'] ?? null,
                            2000
                        );

                    if (
                        isset($tab['items'])
                        &&
                        is_array($tab['items'])
                    ) {

                        foreach ($tab['items'] as $item) {

                            if (! is_array($item)) {
                                continue;
                            }

                            $tabData['items'][] = [

                                'image_url' => $this->stringValue(
                                    $item['image_url'] ?? null,
                                    2000
                                ),

                                'title' => $this->stringValue(
                                    $item['title'] ?? null,
                                    255
                                ),

                                'price' => $this->stringValue(
                                    $item['price'] ?? null,
                                    100
                                ),

                                'description' => $this->stringValue(
                                    $item['description'] ?? null,
                                    5000
                                ),

                                'zoom_url' => $this->stringValue(
                                    $item['zoom_url'] ?? null,
                                    2000
                                ),

                            ];

                        }

                    }

                } else {

                    if (
                        isset($tab['items'])
                        &&
                        is_array($tab['items'])
                    ) {

                        foreach ($tab['items'] as $item) {

                            if (! is_array($item)) {
                                continue;
                            }

                            $tabData['items'][] = [

                                'image_url' => $this->stringValue(
                                    $item['image_url'] ?? null,
                                    2000
                                ),

                                'title' => $this->stringValue(
                                    $item['title'] ?? null,
                                    255
                                ),

                                'description' => $this->stringValue(
                                    $item['description'] ?? null,
                                    5000
                                ),

                                'link_text' => $this->stringValue(
                                    $item['link_text'] ?? null,
                                    255
                                ),

                                'link_url' => $this->stringValue(
                                    $item['link_url'] ?? null,
                                    2000
                                ),

                            ];

                        }

                    }

                }

                $sanitized['tabs'][] =
                    $tabData;

            }

        }

        return $sanitized;
    }

    /*
    |--------------------------------------------------------------------------
    | Flexible Table Sanitizer
    |--------------------------------------------------------------------------
    */

    private function sanitizeFlexibleTableRows(
        mixed $rows
    ): array {
        if (
            ! is_array(
                $rows
            )
        ) {

            return [];

        }

        /*
         * จำกัด 100 Rows
         */
        $rows =
            array_slice(
                $rows,
                0,
                100
            );

        $cleanRows =
            [];

        foreach (
            $rows as $row
        ) {

            if (
                ! is_array(
                    $row
                )
            ) {

                continue;

            }

            $cells =
                is_array(
                    $row['cells']
                    ?? null
                )
                    ? array_slice(
                        $row['cells'],
                        0,
                        30
                    )
                    : [];

            $cleanCells =
                [];

            foreach (
                $cells as $cell
            ) {

                if (
                    ! is_array(
                        $cell
                    )
                ) {

                    continue;

                }

                $fontWeight = match ($cell['font_weight'] ?? null) {
                    400, '400' => 400,
                    600, '600' => 600,
                    700, '700' => 700,
                    default => !empty($cell['bold']) ? 700 : 400,
                };

                $cleanCells[] = [

                    'id' => $this->stringValue(
                        $cell['id']
                        ?? null,
                        100
                    ),

                    'business_days' => \App\Support\CustomTableBusinessDays::days($cell['business_days'] ?? null),
                    'calculate_shipping_date' => (bool) ($cell['calculate_shipping_date'] ?? false),
                    'price_rule_id' => filter_var($cell['price_rule_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
                    'price_quantity' => filter_var($cell['price_quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]) ?: null,
                    'price_display_format' => match ($cell['price_display_format'] ?? null) {
                        'unit_inline', 'unit_two_lines', 'total_and_unit' => $cell['price_display_format'],
                        default => 'detailed',
                    },
                    'price_display_tax' => ($cell['price_display_tax'] ?? null) === 'without_tax' ? 'without_tax' : 'with_tax',
                    'modal_image_url' => \App\Support\CustomTableCellImage::url($cell['modal_image_url'] ?? null),
                    'modal_image_label' => \App\Support\CustomTableCellImage::label($cell['modal_image_label'] ?? null),

                    'content_format' => ($cell['content_format'] ?? null) === 'html' ? 'html' : 'plain',
                    'content' => ($cell['content_format'] ?? null) === 'html'
                        ? $this->sanitizeRichTextHtml($cell['content'] ?? null)
                        : $this->stringValue($cell['content'] ?? null, 20000),

                    /*
                     * 0.5% steps
                     */
                    'width' => $this->tableWidthValue(
                        $cell['width']
                        ?? null
                    ),

                    /*
                     * NEW
                     */
                    'rowspan' => $this->integerValue(
                        $cell['rowspan']
                        ?? 1,
                        1,
                        20
                    )
                        ?? 1,

                    'background_color' => $this->hexColorValue(
                        $cell['background_color']
                        ?? null,
                        '#ffffff'
                    ),

                    'text_color' => $this->hexColorValue(
                        $cell['text_color']
                        ?? null,
                        '#000000'
                    ),

                    'align' => $this->enumValue(

                        $cell['align']
                        ?? null,

                        [
                            'left',
                            'center',
                            'right',
                        ],

                        'center'

                    ),

                    'vertical_align' => $this->enumValue(

                        $cell['vertical_align']
                        ?? null,

                        [
                            'top',
                            'middle',
                            'bottom',
                        ],

                        'middle'

                    ),

                    'font_size' => $this->integerValue($cell['font_size'] ?? null, 8, 72),
                    'font_weight' => $fontWeight,
                    'bold' => $fontWeight === 700,

                    'padding' => $this->integerValue(
                        $cell['padding']
                        ?? null,
                        0,
                        50
                    )
                        ?? 8,

                ];

            }

            $cleanRows[] = [

                'id' => $this->stringValue(
                    $row['id']
                    ?? null,
                    100
                ),

                'height' => $this->integerValue(
                    $row['height']
                    ?? null,
                    0,
                    1000
                )
                    ?? 0,

                'background_color' => preg_match(
                    '/^#[0-9a-fA-F]{6}$/',
                    trim(
                        (string)
                        (
                            $row['background_color']
                            ?? ''
                        )
                    )
                ) === 1
                        ? $this->hexColorValue(
                            $row['background_color'],
                            '#ffffff'
                        )
                        : '',

                'cells' => $cleanCells,

            ];

        }

        /*
         * Validate Width + Rowspan
         */
        $this->validateFlexibleTableStructure(
            $cleanRows
        );

        return $cleanRows;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Flexible Table Structure
    |--------------------------------------------------------------------------
    |
    | 200 Units = 100%
    |
    | 1 Unit = 0.5%
    |
    */

    private function validateFlexibleTableStructure(
        array $rows
    ): void {
        if (
            count(
                $rows
            )
            === 0
        ) {

            throw ValidationException::withMessages([
                'blocks' => [
                    'Custom Table must have at least one row.',
                ],

            ]);

        }

        $totalUnits =
            200;

        /*
         * Rowspan จาก Row ก่อน
         */
        $spans =
            [];

        $totalRows =
            count(
                $rows
            );

        foreach (
            $rows as $rowIndex => $row
        ) {

            /*
             * Span ที่ยัง active ใน Row นี้
             */
            $inherited =
                array_values(
                    array_filter(
                        $spans,
                        fn (array $span) => $span['start_row']
                            <
                            $rowIndex
                            &&
                            $span['end_row']
                            >=
                            $rowIndex
                    )
                );

            $occupied =
                array_map(
                    fn (array $span) => [

                        'start' => $span['start'],

                        'end' => $span['end'],

                    ],
                    $inherited
                );

            foreach (
                $row['cells']
                ?? [] as $cellIndex => $cell
            ) {

                $widthUnits =
                    (int)
                    round(
                        (
                            (float)
                            $cell['width']
                        )
                        *
                        2
                    );

                $rowspan =
                    (int)
                    (
                        $cell['rowspan']
                        ?? 1
                    );

                /*
                 * Row Span เกิน Table
                 */
                if (
                    $rowIndex
                    +
                    $rowspan
                    >
                    $totalRows
                ) {

                    throw ValidationException::withMessages([
                        'blocks' => [

                            sprintf(

                                'Custom Table Row #%d Cell #%d rowspan exceeds the last row.',

                                $rowIndex + 1,

                                $cellIndex + 1

                            ),

                        ],

                    ]);

                }

                $start =
                    $this->findFirstFreeTablePosition(

                        $occupied,

                        $widthUnits,

                        $totalUnits

                    );

                if (
                    $start === null
                ) {

                    throw ValidationException::withMessages([
                        'blocks' => [

                            sprintf(

                                'Custom Table Row #%d Cell #%d cannot fit because of rowspan from a previous row.',

                                $rowIndex + 1,

                                $cellIndex + 1

                            ),

                        ],

                    ]);

                }

                $end =
                    $start
                    +
                    $widthUnits;

                $occupied[] = [

                    'start' => $start,

                    'end' => $end,

                ];

                if (
                    $rowspan > 1
                ) {

                    $spans[] = [

                        'start' => $start,

                        'end' => $end,

                        'start_row' => $rowIndex,

                        'end_row' => $rowIndex
                            +
                            $rowspan
                            -
                            1,

                    ];

                }

            }

            $coveredUnits =
                $this->sumOccupiedTableUnits(
                    $occupied
                );

            if (
                $coveredUnits
                !==
                $totalUnits
            ) {

                throw ValidationException::withMessages([
                    'blocks' => [

                        sprintf(

                            'Custom Table Row #%d width is %.1f%%. The row including rowspan cells must equal 100%%.',

                            $rowIndex + 1,

                            $coveredUnits / 2

                        ),

                    ],

                ]);

            }

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Find Free Position
    |--------------------------------------------------------------------------
    */

    private function findFirstFreeTablePosition(
        array $occupied,
        int $widthUnits,
        int $totalUnits
    ): ?int {
        if (
            $widthUnits <= 0
            ||
            $widthUnits > $totalUnits
        ) {

            return null;

        }

        usort(
            $occupied,
            fn (
                array $a,
                array $b
            ) => $a['start']
                <=>
                $b['start']
        );

        $candidate =
            0;

        foreach (
            $occupied as $range
        ) {

            if (
                $candidate
                +
                $widthUnits
                <=
                $range['start']
            ) {

                return $candidate;

            }

            $candidate =
                max(
                    $candidate,
                    $range['end']
                );

        }

        if (
            $candidate
            +
            $widthUnits
            <=
            $totalUnits
        ) {

            return $candidate;

        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Sum Occupied Units
    |--------------------------------------------------------------------------
    */

    private function sumOccupiedTableUnits(
        array $ranges
    ): int {
        if (
            count(
                $ranges
            )
            === 0
        ) {

            return 0;

        }

        usort(
            $ranges,
            fn (
                array $a,
                array $b
            ) => $a['start']
                <=>
                $b['start']
        );

        $currentStart =
            $ranges[0]['start'];

        $currentEnd =
            $ranges[0]['end'];

        $total =
            0;

        for (
            $index = 1;
            $index < count($ranges);
            $index++
        ) {

            $range =
                $ranges[
                    $index
                ];

            if (
                $range['start']
                <=
                $currentEnd
            ) {

                $currentEnd =
                    max(
                        $currentEnd,
                        $range['end']
                    );

                continue;

            }

            $total +=
                $currentEnd
                -
                $currentStart;

            $currentStart =
                $range['start'];

            $currentEnd =
                $range['end'];

        }

        $total +=
            $currentEnd
            -
            $currentStart;

        return $total;
    }

    /*
    |--------------------------------------------------------------------------
    | Table Width
    |--------------------------------------------------------------------------
    */

    private function tableWidthValue(
        mixed $value
    ): float {
        if (
            ! is_numeric(
                $value
            )
        ) {

            return 100.0;

        }

        $number =
            (float)
            $value;

        /*
         * 0.5% step
         */
        $number =
            round(
                $number
                *
                2
            )
            /
            2;

        return min(

            100,

            max(
                0.5,
                $number
            )

        );
    }

    /*
    |--------------------------------------------------------------------------
    | Shipping Schedule
    |--------------------------------------------------------------------------
    */

    private function sanitizeShippingSchedules(
        mixed $schedules
    ): array {
        if (
            ! is_array(
                $schedules
            )
        ) {

            return [];

        }

        $clean =
            [];

        foreach (
            array_slice(
                $schedules,
                0,
                20
            ) as $schedule
        ) {

            if (
                ! is_array(
                    $schedule
                )
            ) {

                continue;

            }

            $clean[] = [

                'id' => $this->stringValue(
                    $schedule['id']
                    ?? null,
                    100
                ),

                'label' => $this->stringValue(
                    $schedule['label']
                    ?? null,
                    1000
                ),

                'days' => $this->integerValue(
                    $schedule['days']
                    ?? null,
                    0,
                    365
                )
                    ?? 0,

                'message' => $this->stringValue($schedule['message'] ?? null, 2000),

                'background_color' => $this->hexColorValue($schedule['background_color'] ?? null, [
                    'blue' => '#bee0fa', 'pink' => '#f8cecc', 'cyan' => '#c5f1f1', 'orange' => '#ffe0b8', 'gray' => '#e5e5e5',
                ][$schedule['theme'] ?? 'blue'] ?? '#bee0fa'),

                'theme' => $this->enumValue(

                    $schedule['theme']
                    ?? null,

                    [
                        'blue',
                        'pink',
                        'cyan',
                        'orange',
                        'gray',
                    ],

                    'blue'

                ),

            ];

        }

        return $clean;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function integerValue(
        mixed $value,
        int $min = 0,
        int $max = 365
    ): ?int {
        if (
            $value === null
            ||
            $value === ''
        ) {

            return null;

        }

        if (
            filter_var(
                $value,
                FILTER_VALIDATE_INT
            )
            === false
        ) {

            return null;

        }

        return max(

            $min,

            min(
                $max,
                (int)
                $value
            )

        );
    }

    private function enumValue(
        mixed $value,
        array $allowed,
        string $default
    ): string {
        $value =
            (string)
            (
                $value
                ?? ''
            );

        return in_array(
            $value,
            $allowed,
            true
        )
            ? $value
            : $default;
    }

    private function normalizeMultiPhoto(array $content): array
    {
        $photos = [];
        $entries = is_array($content['photos'] ?? null) ? $content['photos'] : [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $image = $this->stringValue($entry['image_url'] ?? $entry['url'] ?? null, 2000) ?? '';
            $zoom = $this->stringValue($entry['zoom_url'] ?? $entry['original_url'] ?? null, 2000) ?? '';
            if ($image !== '' || $zoom !== '') {
                $photos[] = [
                    'image_url' => $image,
                    'zoom_url' => $zoom,
                    'alt' => $this->stringValue($entry['alt'] ?? null, 500) ?? '',
                ];
            }
        }

        return [
            'appearance' => $this->enumValue($content['appearance'] ?? null, ['grid', 'carousel'], 'grid'),
            'caption' => $this->stringValue($content['caption'] ?? null, 2000) ?? '',
            'photos' => $photos,
        ];
    }

    private function hexColorValue(
        mixed $value,
        string $default
    ): string {
        $color =
            strtolower(
                trim(
                    (string)
                    $value
                )
            );

        return preg_match(
            '/^#[0-9a-f]{6}$/',
            $color
        )
        === 1
            ? $color
            : $default;
    }

    private function sanitizeRichTextHtml(
        mixed $value
    ): ?string {
        if (
            $value === null
        ) {

            return null;

        }

        $html =
            mb_substr(
                trim(
                    (string)
                    $value
                ),
                0,
                20000
            );

        if (
            $html === ''
        ) {

            return '';

        }

        if (
            ! class_exists(
                \DOMDocument::class
            )
        ) {

            return htmlspecialchars(
                strip_tags(
                    $html
                ),
                ENT_QUOTES
                |
                ENT_SUBSTITUTE,
                'UTF-8'
            );

        }

        $document =
            new \DOMDocument(
                '1.0',
                'UTF-8'
            );

        $previousErrors =
            libxml_use_internal_errors(
                true
            );

        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="rich-text-root">'
            .$html
            .'</div>',
            LIBXML_HTML_NOIMPLIED
            |
            LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors(
            $previousErrors
        );

        $root =
            $document->getElementById(
                'rich-text-root'
            );

        if (
            ! $root
        ) {

            return '';

        }

        $this->sanitizeRichTextChildren(
            $root
        );

        $result =
            '';

        foreach (
            $root->childNodes as $child
        ) {

            $result .=
                $document->saveHTML(
                    $child
                );

        }

        return $result;
    }

    private function sanitizeRichTextChildren(
        \DOMNode $parent
    ): void {
        $allowedTags = [
            'b',
            'strong',
            'i',
            'em',
            'u',
            'br',
            'p',
            'div',
            'ul',
            'ol',
            'li',
            'font',
            'a',
            'span',
            'img',
            'table',
            'caption',
            'colgroup',
            'col',
            'thead',
            'tbody',
            'tfoot',
            'tr',
            'th',
            'td',
        ];

        $dangerousTags = [
            'script',
            'style',
            'iframe',
            'object',
            'embed',
        ];

        $children =
            iterator_to_array(
                $parent->childNodes
            );

        foreach (
            $children as $child
        ) {

            if (
                ! $child
                instanceof \DOMElement
            ) {

                continue;

            }

            $tag =
                strtolower(
                    $child->tagName
                );

            if (
                in_array(
                    $tag,
                    $dangerousTags,
                    true
                )
            ) {

                $parent->removeChild(
                    $child
                );

                continue;

            }

            if (
                ! in_array(
                    $tag,
                    $allowedTags,
                    true
                )
            ) {

                $this->sanitizeRichTextChildren(
                    $child
                );

                while (
                    $child->firstChild
                ) {

                    $parent->insertBefore(
                        $child->firstChild,
                        $child
                    );

                }

                $parent->removeChild(
                    $child
                );

                continue;

            }

            $color =
                $tag === 'font'
                    ? $this->normalizeRichTextColor(
                        $child->getAttribute('color')
                    )
                    : null;

            $styleColor =
                $tag === 'span'
                    ? $this->richTextColorFromStyle(
                        $child->getAttribute('style')
                    )
                    : null;

            $backgroundColor = $this->richTextColorFromStyle($child->getAttribute('style'), ['background', 'background-color']);

            $alignment = preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right)\s*(?:!important\s*)?(?:;|$)/i', $child->getAttribute('style'), $alignmentMatch)
                ? strtolower($alignmentMatch[1]) : null;

            $size =
                $tag === 'font'
                    ? $child->getAttribute(
                        'size'
                    )
                    : '';

            $face =
                $tag === 'font'
                    ? $child->getAttribute(
                        'face'
                    )
                    : '';

            $linkHref =
                $tag === 'a'
                    ? $this->normalizeRichTextLinkHref(
                        $child->getAttribute('href')
                    )
                    : null;

            $isFileLink =
                $tag === 'a'
                && $this->hasRichTextFileLinkClass(
                    $child->getAttribute('class')
                );

            $imageSource = $tag === 'img'
                ? $this->normalizeRichTextImageSource($child->getAttribute('src'))
                : null;
            $imageAlt = $tag === 'img'
                ? mb_substr(trim(strip_tags($child->getAttribute('alt'))), 0, 500)
                : '';
            $isRichTextImageRow = $tag === 'table'
                && in_array(
                    'rich-text-image-row',
                    preg_split('/\s+/', trim($child->getAttribute('class'))) ?: [],
                    true
                );

            if ($tag === 'img' && $imageSource === null) {
                $parent->removeChild($child);

                continue;
            }

            if (
                $tag === 'a'
                &&
                $linkHref === null
            ) {
                $this->sanitizeRichTextChildren($child);

                while (
                    $child->firstChild
                ) {
                    $parent->insertBefore(
                        $child->firstChild,
                        $child
                    );
                }

                $parent->removeChild($child);

                continue;
            }

            while (
                $child->attributes->length
                > 0
            ) {

                $child->removeAttributeNode(
                    $child->attributes->item(0)
                );

            }

            if ($color !== null) {

                $child->setAttribute(
                    'color',
                    $color
                );

            }

            $safeStyles = [];
            if ($styleColor !== null) $safeStyles[] = 'color:'.$styleColor;
            if ($backgroundColor !== null) $safeStyles[] = 'background-color:'.$backgroundColor;
            if ($alignment !== null) $safeStyles[] = 'text-align:'.$alignment;
            if ($safeStyles !== []) $child->setAttribute('style', implode(';', $safeStyles));

            if (
                preg_match(
                    '/^[1-7]$/',
                    $size
                ) === 1
            ) {

                $child->setAttribute(
                    'size',
                    $size
                );

            }

            if (
                in_array(
                    $face,
                    [
                        'Arial',
                        'Noto Sans JP',
                        'serif',
                        'sans-serif',
                    ],
                    true
                )
            ) {

                $child->setAttribute(
                    'face',
                    $face
                );

            }

            if (
                $linkHref !== null
            ) {
                $child->setAttribute(
                    'href',
                    $linkHref
                );
            }

            if ($isFileLink) {
                $child->setAttribute(
                    'class',
                    'rich-text-file-link'
                );
                $child->setAttribute(
                    'download',
                    ''
                );
            }

            if ($imageSource !== null) {
                $child->setAttribute('src', $imageSource);
                $child->setAttribute('alt', $imageAlt);
            }

            if ($isRichTextImageRow) {
                $child->setAttribute('class', 'rich-text-image-row');
            }

            $this->sanitizeRichTextChildren(
                $child
            );

        }
    }

    private function richTextColorFromStyle(string $style, array $properties = ['color']): ?string
    {
        $color = null;
        foreach (explode(';', $style) as $declaration) {
            [$property, $value] = array_pad(explode(':', $declaration, 2), 2, null);

            if (! in_array(strtolower(trim($property)), $properties, true)) {
                continue;
            }

            $value = preg_replace('/\s*!important\s*$/i', '', (string) $value);
            $color = $this->normalizeRichTextColor($value) ?? $color;
        }

        return $color;
    }

    private function normalizeRichTextImageSource(string $value): ?string
    {
        $source = trim($value);

        if ($source === '' || mb_strlen($source) > 2000) {
            return null;
        }

        if (str_starts_with($source, '/') && ! str_starts_with($source, '//')) {
            return $source;
        }

        if (filter_var($source, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($source, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $source : null;
    }

    private function normalizeRichTextColor(mixed $value): ?string
    {
        $color = strtolower(trim((string) $value));

        if (preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/', $color) === 1) {
            if (strlen($color) === 4) {
                return '#'.$color[1].$color[1].$color[2].$color[2].$color[3].$color[3];
            }

            return $color;
        }

        if (preg_match(
            '/^rgba?\(\s*(?:\d{1,3}%?|\d*\.\d+%?)\s*,\s*(?:\d{1,3}%?|\d*\.\d+%?)\s*,\s*(?:\d{1,3}%?|\d*\.\d+%?)(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/',
            $color
        ) === 1) {
            return $color;
        }

        if (preg_match(
            '/^hsla?\(\s*-?\d*\.?\d+\s*,\s*\d{1,3}%\s*,\s*\d{1,3}%(?:\s*,\s*(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/',
            $color
        ) === 1) {
            return $color;
        }

        return null;
    }

    private function sanitizeImageSwatches(array $content): array
    {
        $items = [];
        $swatches = is_array($content['swatches'] ?? null) ? $content['swatches'] : [];

        foreach (array_slice($swatches, 0, 50) as $swatch) {
            if (! is_array($swatch)) {
                continue;
            }

            $url = $this->stringValue($swatch['image_url'] ?? null, 2000);
            if ($url === null || $url === '') {
                continue;
            }

            $items[] = [
                'image_url' => $url,
                'zoom_url' => $this->stringValue($swatch['zoom_url'] ?? null, 2000),
                'label' => $this->stringValue($swatch['label'] ?? null, 150),
                'caption' => $this->stringValue($swatch['caption'] ?? null, 500),
                'alt' => $this->stringValue($swatch['alt'] ?? null, 500),
            ];
        }

        return ['swatches' => $items];
    }

    private function sanitizeImageDetailPair(array $content): array
    {
        $clean = [];
        foreach (['main' => 'zoom', 'detail' => 'none'] as $slot => $defaultAction) {
            $prefix = $slot.'_image_';
            $clean[$prefix.'url'] = $this->stringValue($content[$prefix.'url'] ?? null, 2000);
            $clean[$prefix.'alt'] = $this->stringValue($content[$prefix.'alt'] ?? null, 500);
            $clean[$prefix.'label'] = $this->stringValue($content[$prefix.'label'] ?? null, 150);
            $clean[$prefix.'link'] = $this->stringValue($content[$prefix.'link'] ?? null, 2000);
            $clean[$prefix.'action'] = $this->enumValue($content[$prefix.'action'] ?? null, ['none', 'zoom', 'link'], $defaultAction);
        }

        return $clean;
    }

    private function normalizeRichTextLinkHref(string $value): ?string
    {
        $href = trim($value);

        if ($href === '' || mb_strlen($href) > 2000) {
            return null;
        }

        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return $href;
        }

        if (filter_var($href, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true)
            ? $href
            : null;
    }

    private function hasRichTextFileLinkClass(string $value): bool
    {
        $classes = preg_split('/\s+/', trim($value)) ?: [];

        return in_array('rich-text-file-link', $classes, true);
    }

    private function stringValue(
        mixed $value,
        int $maxLength
    ): ?string {
        if (
            $value === null
        ) {

            return null;

        }

        return mb_substr(

            trim(
                (string)
                $value
            ),

            0,

            $maxLength

        );
    }

    private function stringArray(
        mixed $values
    ): array {
        if (
            ! is_array(
                $values
            )
        ) {

            return [];

        }

        return collect(
            $values
        )
            ->map(
                fn ($value) => trim(
                    (string)
                    $value
                )
            )
            ->filter()
            ->take(
                20
            )
            ->values()
            ->all();
    }

    private function stringArrayPreservingEmpty(
        mixed $values,
        int $maxLength
    ): array {
        if (
            ! is_array(
                $values
            )
        ) {

            return [];

        }

        return array_values(
            array_map(
                fn ($value): ?string => $this->stringValue(
                    $value,
                    $maxLength
                ),
                array_slice(
                    $values,
                    0,
                    20
                )
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Product Image
    |--------------------------------------------------------------------------
    */

    public function uploadImage(
        Request $request,
        Product $product
    ) {
        $request->validate([

            'image' => [
                'required',
                'file',
                'max:10240',
            ],

        ]);

        $file =
            $request->file(
                'image'
            );

        $mime =
            $file->getMimeType();

        $extension = UploadedImage::detectExtension($file);

        if ($extension === null) {

            return response()->json([

                'success' => false,

                'message' => 'The uploaded file is not a valid supported image.',

            ], 422);

        }

        $filename =
            Str::uuid()
            .
            '.'
            .
            $extension;

        $path =
            $file->storeAs(

                'products/'
                .
                $product->id,

                $filename,

                'public'

            );

        $url =
            Storage::disk(
                'public'
            )
                ->url(
                    $path
                );

        return response()->json([

            'success' => true,

            'data' => [

                'path' => $path,

                'url' => $url,

                'filename' => $filename,

                'original_name' => $file
                    ->getClientOriginalName(),

                'mime_type' => $mime,

            ],

        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Product Content File
    |--------------------------------------------------------------------------
    */

    public function uploadFile(
        Request $request,
        Product $product
    ) {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,zip,rar,7z,ai,psd,eps,svg,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,webp,gif',
                'max:102400',
            ],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = Str::uuid().($extension !== '' ? '.'.$extension : '');
        $path = $file->storeAs(
            'products/'.$product->id.'/content-files',
            $filename,
            'public'
        );

        return response()->json([
            'success' => true,
            'data' => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
            ],
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Product Template
    |--------------------------------------------------------------------------
    */

    public function uploadTemplate(
        Request $request,
        Product $product
    ) {
        $request->validate([

            'template' => [
                'required',
                'file',
                'mimes:pdf,zip,ai,psd,eps,svg,doc,docx,xls,xlsx,ppt,pptx',
                'max:51200',
            ],

        ]);

        $file =
            $request->file(
                'template'
            );

        $extension =
            strtolower(
                $file->getClientOriginalExtension()
            );

        $filename =
            Str::uuid()
            .
            '.'
            .
            $extension;

        $path =
            $file->storeAs(

                'products/'
                .
                $product->id
                .
                '/templates',

                $filename,

                'public'

            );

        $url =
            Storage::disk(
                'public'
            )
                ->url(
                    $path
                );

        return response()->json([

            'success' => true,

            'data' => [

                'path' => $path,

                'url' => $url,

                'filename' => $filename,

                'original_name' => $file
                    ->getClientOriginalName(),

                'mime_type' => $file->getMimeType(),

            ],

        ], 201);
    }
}
