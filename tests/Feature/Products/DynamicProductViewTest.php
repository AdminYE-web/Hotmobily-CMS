<?php

namespace Tests\Feature\Products;

use App\Models\Product;
use Tests\TestCase;

class DynamicProductViewTest extends TestCase
{
    public function test_pdf_defaults_to_order_specifications_and_production_charges_independently(): void
    {
        $product = new Product([
            'name' => 'PDF product',
            'slug' => 'pdf-product',
            'preview_summary_custom_rows' => [
                ['key' => 'preview-custom-size', 'label' => 'Custom size', 'content' => '90×90mm', 'sort_order' => 1, 'detail_sort_order' => 1],
            ],
        ]);
        $data = [
            'product' => $product,
            'orderSteps' => [['name' => 'Options', 'groups' => [[
                'id' => 10, 'name' => 'Attachment', 'display_type' => 'radio_list', 'is_required' => false, 'help_text' => null,
                'show_in_order_summary' => true, 'summary_label' => 'Detail label', 'summary_sort_order' => 2,
                'show_in_price_summary' => true, 'price_summary_label' => 'Production label', 'price_summary_option_id' => 11,
                'options' => [['id' => 11, 'name' => 'Clasp', 'is_default' => true, 'images' => [], 'detail' => null]],
            ]]]],
        ];

        $render = fn () => \Illuminate\Support\Facades\Blade::render(
            "@include('products.partials.admin-order-form') @stack('scripts')",
            $data
        );
        $html = $render();
        $this->assertMatchesRegularExpression('/data-configured-pdf-summary-container.*?preview-custom-size.*?90×90mm.*?Detail label.*?data-configured-pdf-summary="group-10"/su', $html);
        $this->assertStringContainsString('Production label', explode(';', explode('const pdfPriceFields = ', $html, 2)[1], 2)[0]);

        $product->pdf_price_summary_fields = [['key' => 'group-10', 'label' => 'PDF only charge']];
        $html = $render();
        $this->assertStringContainsString('PDF only charge', explode(';', explode('const pdfPriceFields = ', $html, 2)[1], 2)[0]);
        $this->assertMatchesRegularExpression('/data-configured-pdf-summary-container.*?Detail label/s', $html);
    }

    public function test_campaign_image_is_only_rendered_during_its_japan_schedule(): void
    {
        $image = '/images/campaign-banner.webp';
        $block = ['id' => 'campaign', 'type' => 'image'];
        $layout = ['rows' => [['columns' => [['width' => 12, 'blocks' => [$block]]]]]];
        $data = [
            'product' => new Product(['name' => 'Campaign product', 'slug' => 'campaign-product']),
            'layout' => $layout,
            'publishedAt' => null,
        ];
        $pageController = app(\App\Http\Controllers\Api\V1\Admin\ProductPageController::class);
        $data['contents'] = $pageController->sanitizePreviewContent($layout, [
            'campaign' => [
                'url' => $image,
                'campaign_enabled' => true,
                'campaign_starts_at' => '2026-12-14T09:00',
                'campaign_ends_at' => '2027-01-05T00:00',
            ],
        ]);
        $this->assertSame('2026-12-14T09:00', $data['contents']['campaign']['campaign_starts_at']);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-13 23:59:59 UTC'), function () use ($data, $image) {
            $this->view('products.show', $data)->assertDontSee($image);
            $this->view('products.show', $data + ['showScheduledImages' => true])->assertSee($image);
        });
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-14 00:00:00 UTC'), function () use ($data, $image) {
            $this->view('products.show', $data)->assertSee($image);
        });
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-04 15:00:00 UTC'), function () use ($data, $image) {
            $this->view('products.show', $data)->assertDontSee($image);
            $data['contents']['campaign']['campaign_enabled'] = false;
            $this->view('products.show', $data)->assertSee($image);
        });
    }

    public function test_image_campaign_rejects_end_times_before_the_start(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        \App\Support\ImageCampaign::normalize([
            'campaign_enabled' => true,
            'campaign_starts_at' => '2026-12-14T09:00',
            'campaign_ends_at' => '2026-12-14T08:59',
        ]);
    }

    public function test_product_header_email_share_uses_the_product_content_and_public_url(): void
    {
        $subject = 'ホットモバイリーのこの商品を推薦したいと思います';
        $product = new Product([
            'name' => 'Aurora',
            'slug' => 'acrylic/aurora',
            'meta_description' => '丈夫なアクキー & オリジナルデザイン',
            'canonical_url' => 'https://hotmobily.jp/products/acrylic/aurora.php',
        ]);
        $data = [
            'block' => ['id' => 'header', 'type' => 'product_header'],
            'contents' => ['header' => ['title' => 'オーロラアクリルキーホルダー', 'show_share' => true]],
            'product' => $product,
            'publishedAt' => null,
        ];
        $render = fn () => view('products.partials.block', $data)->render();
        $parseMail = function (string $html): array {
            $this->assertMatchesRegularExpression('/href="mailto:\?[^"]+">シェアする<\/a>/', $html);
            preg_match('/href="mailto:\?([^"]+)"/', $html, $match);
            parse_str(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), $mail);
            return $mail;
        };

        $mail = $parseMail($render());
        $this->assertSame(['subject' => $subject, 'body' => $subject."\r\n\r\n"
            ."オーロラアクリルキーホルダー\r\n丈夫なアクキー & オリジナルデザイン\r\n\r\n"
            .'詳細はこちら:https://hotmobily.jp/products/acrylic/aurora.php'], $mail);

        $product->slug = 'acrylic/recycle';
        $product->canonical_url = null;
        $product->meta_description = null;
        $this->assertStringEndsWith('詳細はこちら:'.url('/products/acrylic/recycle'), $parseMail($render())['body']);

        $data['contents']['header']['show_share'] = false;
        $this->assertStringNotContainsString('mailto:', view('products.partials.block', $data)->render());
    }

    public function test_the_floating_cart_link_is_only_visible_on_cart_order_products(): void
    {
        $product = new Product(['name' => 'Keyholder', 'slug' => 'keyholder', 'order_flow' => 'cart']);
        $data = ['product' => $product, 'layout' => ['rows' => []], 'contents' => [], 'publishedAt' => null];
        $link = '<a class="store-cart-shortcut" href="'.route('cart.index').'">';

        $this->view('products.show', $data)->assertSee($link, false)->assertSee('カート情報')
            ->assertSee('<svg width="16" height="16" viewBox="0 0 24 24"', false)
            ->assertDontSee('fa-shopping-cart', false);
        $this->view('products.show', $data + ['visualEditorPreview' => true])->assertDontSee($link, false);
        $this->view('products.show', $data + ['importContentPreview' => true])->assertDontSee($link, false);
        $product->order_flow = 'direct';
        $this->view('products.show', $data)->assertDontSee($link, false);
    }

    public function test_dynamic_product_view_uses_legacy_shell_and_renders_cms_blocks(): void
    {
        $product = new Product([
            'name' => 'Rubber Strap',
            'slug' => 'rubberstrap',
            'status' => 'active',
        ]);

        $layout = [
            'rows' => [
                [
                    'columns' => [
                        [
                            'width' => 12,
                            'blocks' => [
                                [
                                    'id' => 'product-title',
                                    'type' => 'heading',
                                    'settings' => [
                                        'tag' => 'h2',
                                    ],
                                ],
                                [
                                    'id' => 'formatted-copy',
                                    'type' => 'rich_text',
                                ],
                                [
                                    'id' => 'colored-link',
                                    'type' => 'text_link',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $view = $this->view('products.show', [
            'product' => $product,
            'layout' => $layout,
            'contents' => [
                'product-title' => [
                    'text' => 'Dynamic product heading',
                ],
                'formatted-copy' => [
                    'content' => '<strong>Bold copy</strong> <font color="#ff0000" size="5">Red copy</font>',
                    'content_format' => 'html',
                    'text_size' => 'small',
                ],
                'colored-link' => [
                    'text' => 'Colored link',
                    'url' => 'https://example.test/colored-link',
                    'target' => '_self',
                    'text_color' => '#ff6600',
                ],
            ],
            'publishedAt' => null,
        ]);

        $view
            ->assertSee('/products/css/base_5th.css', false)
            ->assertSee('/css/header.css', false)
            ->assertSee('/products/css/product_group.css', false)
            ->assertSee('product-cms-page', false)
            ->assertSee('Dynamic product heading')
            ->assertSee('<strong>Bold copy</strong>', false)
            ->assertSee('<font color="#ff0000" size="5">Red copy</font>', false)
            ->assertSee('store-rich-text-small', false);

        $view->assertSee('color: #ff6600 !important;', false);
    }

    public function test_dynamic_product_view_renders_custom_table_v2_content(): void
    {
        $product = new Product([
            'name' => 'Custom Table Product',
            'slug' => 'custom-table-product',
            'status' => 'active',
        ]);

        $layout = [
            'rows' => [
                [
                    'columns' => [
                        [
                            'width' => 12,
                            'blocks' => [
                                [
                                    'id' => 'specification-table',
                                    'type' => 'custom_table',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $view = $this->view('products.show', [
            'product' => $product,
            'layout' => $layout,
            'contents' => [
                'specification-table' => [
                    'title' => 'Product specifications',
                    'rows' => [
                        [
                            'id' => 'row-1',
                            'height' => 36,
                            'background_color' => '#ffeecc',
                            'cells' => [
                                [
                                    'id' => 'cell-1',
                                    'content' => 'Material',
                                    'width' => 70,
                                    'rowspan' => 1,
                                    'background_color' => '#d9e7f3',
                                    'text_color' => '#123456',
                                    'align' => 'left',
                                    'vertical_align' => 'top',
                                    'bold' => true,
                                    'padding' => 12,
                                ],
                                [
                                    'id' => 'cell-2',
                                    'content' => 'Soft PVC',
                                    'width' => 30,
                                ],
                            ],
                        ],
                        [
                            'id' => 'row-2',
                            'cells' => [
                                [
                                    'id' => 'cell-3',
                                    'content' => 'Equal left',
                                    'width' => 50,
                                ],
                                [
                                    'id' => 'cell-4',
                                    'content' => 'Equal right',
                                    'width' => 50,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'publishedAt' => null,
        ]);

        $view
            ->assertSee('Product specifications')
            ->assertSee('Material')
            ->assertSee('Soft PVC')
            ->assertSee('#ffeecc', false)
            ->assertSee('#123456', false)
            ->assertSee('colspan="140"', false)
            ->assertSee('colspan="60"', false)
            ->assertSee('colspan="100"', false)
            ->assertSee('height: 36px', false)
            ->assertSee('12px', false);
    }

    public function test_dynamic_product_view_renders_legacy_style_shipping_schedule(): void
    {
        $product = new Product([
            'name' => 'Shipping Schedule Product',
            'slug' => 'shipping-schedule-product',
            'status' => 'active',
        ]);

        $layout = [
            'rows' => [
                [
                    'columns' => [
                        [
                            'width' => 12,
                            'blocks' => [
                                [
                                    'id' => 'shipping-schedule',
                                    'type' => 'shipping_schedule',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $view = $this->view('products.show', [
            'product' => $product,
            'layout' => $layout,
            'contents' => [
                'shipping-schedule' => [
                    'display_type' => 'stacked',
                    'intro_text' => '今、この製品を製作開始した場合の出荷日を表示中',
                    'start_label' => '原稿確定日',
                    'shipping_label' => '出荷予定',
                    'footer_note' => '※営業日には、土日祝日を含みません。',
                    'schedules' => [
                        [
                            'label' => '通常納期',
                            'days' => 10,
                            'theme' => 'blue',
                        ],
                        [
                            'label' => 'スピード納期',
                            'days' => 7,
                            'theme' => 'pink',
                        ],
                        [
                            'label' => '試作納期',
                            'days' => 6,
                            'theme' => 'cyan',
                        ],
                    ],
                ],
            ],
            'publishedAt' => null,
        ]);

        $view
            ->assertSee('store-shipping-item-blue', false)
            ->assertSee('store-shipping-item-pink', false)
            ->assertSee('store-shipping-message-row', false)
            ->assertSee('store-shipping-label-row', false)
            ->assertSee('store-shipping-date-row', false)
            ->assertSee('今、この製品を製作開始した場合の出荷日を表示中')
            ->assertSee('10営業日後出荷')
            ->assertSee('7営業日後出荷')
            ->assertSee('6営業日後出荷')
            ->assertSee('今、この製品をご注文頂いた場合の出荷予定日を表示中')
            ->assertSee('data-shipping-date-days="10"', false)
            ->assertSee('data-shipping-date-days="7"', false)
            ->assertSee('data-shipping-start-time', false);
    }

    public function test_dynamic_product_view_renders_after_order_rows_below_the_order_form(): void
    {
        $product = new Product([
            'name' => 'Rubber Strap',
            'slug' => 'rubberstrap',
            'status' => 'active',
        ]);

        $layout = [
            'rows' => [
                [
                    'region' => 'before_order',
                    'columns' => [[
                        'width' => 12,
                        'blocks' => [[
                            'id' => 'before-order-title',
                            'type' => 'heading',
                            'settings' => ['tag' => 'h2'],
                        ]],
                    ]],
                ],
                [
                    'region' => 'after_order',
                    'columns' => [[
                        'width' => 12,
                        'blocks' => [[
                            'id' => 'after-order-title',
                            'type' => 'heading',
                            'settings' => ['tag' => 'h2'],
                        ]],
                    ]],
                ],
            ],
        ];

        $this->view('products.show', [
            'product' => $product,
            'layout' => $layout,
            'contents' => [
                'before-order-title' => ['text' => 'Before order form'],
                'after-order-title' => ['text' => 'After order form'],
            ],
            'publishedAt' => null,
        ])->assertSeeInOrder([
            'Before order form',
            'id="order-form"',
            'After order form',
        ], false);
    }

    public function test_dynamic_product_view_renders_youtube_directly_without_accordion(): void
    {
        $product = new Product([
            'name' => 'Video Product',
            'slug' => 'video-product',
            'status' => 'active',
        ]);

        $data = [
            'product' => $product,
            'layout' => [
                'rows' => [[
                    'columns' => [[
                        'width' => 12,
                        'blocks' => [[
                            'id' => 'factory-video',
                            'type' => 'youtube',
                        ]],
                    ]],
                ]],
            ],
            'contents' => [
                'factory-video' => [
                    'title' => 'Factory video',
                    'youtube_url' => 'https://www.youtube.com/watch?v=5KK0a4b1C9Q',
                    'thumbnail_url' => '/products/img/rubber-production-yt.webp',
                    'link_text' => 'See factory details',
                    'link_url' => '/lp/rubber-guide-inhouse.php',
                ],
            ],
            'publishedAt' => null,
        ];

        $this->view('products.show', $data)
            ->assertSee('Factory video')
            ->assertSee('data-youtube-id="5KK0a4b1C9Q"', false)
            ->assertSee('src="/products/img/rubber-production-yt.webp"', false)
            ->assertSee('class="store-youtube store-youtube--direct"', false)
            ->assertDontSee('class="store-accordion-input"', false)
            ->assertSee('See factory details');

        unset($data['contents']['factory-video']['thumbnail_url']);

        foreach ([[], ['thumbnail_url' => '']] as $thumbnail) {
            $data['contents']['factory-video'] += $thumbnail;

            $this->view('products.show', $data)
                ->assertSee('src="https://www.youtube-nocookie.com/embed/5KK0a4b1C9Q?rel=0"', false)
                ->assertDontSee('data-youtube-id="5KK0a4b1C9Q"', false)
                ->assertDontSee('rubber-production-yt.webp');
        }
    }

    public function test_dynamic_product_view_renders_related_blogs_component(): void
    {
        $product = new Product([
            'name' => 'Blog Product',
            'slug' => 'blog-product',
            'status' => 'active',
        ]);

        $view = $this->view('products.show', [
            'product' => $product,
            'layout' => [
                'rows' => [[
                    'columns' => [[
                        'width' => 12,
                        'blocks' => [[
                            'id' => 'related-blogs',
                            'type' => 'related_blogs',
                        ]],
                    ]],
                ]],
            ],
            'contents' => [
                'related-blogs' => [
                    'title' => 'Related articles',
                    'articles' => [
                        [
                            'title' => 'First article',
                            'url' => '/blog-content/first-article',
                            'image_url' => '/images/first.webp',
                        ],
                        [
                            'title' => 'Second article',
                            'underline' => true,
                            'url' => '/blog-content/second-article',
                            'image_url' => '/images/second.webp',
                        ],
                        [
                            'title' => 'Third article',
                            'url' => '/blog-content/third-article',
                            'image_url' => '/images/third.webp',
                        ],
                    ],
                ],
            ],
            'publishedAt' => null,
        ]);

        $view
            ->assertDontSee('Related articles')
            ->assertDontSee('store-related-blogs-toggle-', false)
            ->assertDontSee('class="store-accordion-content"', false)
            ->assertSee('First article')
            ->assertSee('text-decoration:none !important;', false)
            ->assertSee('text-decoration:underline !important;', false)
            ->assertSee('/blog-content/first-article', false)
            ->assertSee('Second article')
            ->assertSee('/blog-content/second-article', false)
            ->assertSee('Third article')
            ->assertSee('/blog-content/third-article', false);
    }
}
