<?php

namespace Tests\Unit;

use App\Support\ProductUrlImportParser;
use Tests\TestCase;

class ProductUrlImportParserTest extends TestCase
{
    private const FEATURE_HEADING_CSS = <<<'HTML'
    <style>
        #content_wrapper > h2.feature1 { background: url(/products/images/wappen/feature-wappen-01.webp); }
        #content_wrapper > h2.feature2 { background: url('/products/images/wappen/feature-wappen-02.webp'); }
        #content_wrapper > h2.feature3 { background: url("/products/images/wappen/feature-wappen-03.webp"); }
    </style>
    HTML;

    public function test_the_source_floating_cart_link_is_not_imported_as_product_content(): void
    {
        $html = '<main><h1>Keyholder</h1><ul class="menu-right-fix"><a href="/order/cart.php"><li>カート情報</li></a></ul><p>Product description.</p></main>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/syaka-syaka-acrylic-keyholder');
        $this->assertSame(['product_header' => 1, 'rich_text' => 1], $draft['summary']);
        $this->assertStringNotContainsString('/order/cart.php', json_encode($draft['blocks'], JSON_UNESCAPED_SLASHES));
    }

    public function test_diorama_import_rebuilds_dynamic_price_and_shipping_sections(): void
    {
        $html = <<<'HTML'
        <main><h1>Diorama stand</h1>
          <div id="acc-price"><div class="accordion-container"><div class="accordion-item">
            <label>Pricing</label><div class="accordion-content">
              <div class="part-container"><h3>Print side</h3>
                <label><input type="radio" name="prc_screen" value="1" checked>Single side</label>
                <label><input type="radio" name="prc_screen" value="2">Double side</label>
              </div><br>
              <h3>Unit prices</h3>
              <div><table id="table-price"><thead><tr><th></th><th>Small</th><th>Medium</th><th>Large</th></tr></thead></table></div>
              <table class="accessory-table"><tr><th>Size</th><th>Parts</th></tr><tr><td>Small</td><td>4</td></tr></table>
            </div></div></div></div>
          <div id="acc-shipping"><div class="accordion-container"><div class="accordion-item">
            <label>Shipping</label><div class="accordion-content"><table class="cld_tb">
              <tr><td colspan="2">Estimated dispatch</td></tr><tr><td>Accepted</td><td>出荷予定</td></tr>
              <tr><td><span id="date_create"></span></td><td><span id="date_create2"></span></td></tr>
            </table></div>
          </div></div></div>
        </main>
        HTML;
        $prices = [
            'screen-1' => [['quantity' => 1, 'prices' => ['size100' => '1360'], 'prices_with_tax' => ['size100' => '1496']]],
            'screen-2' => [['quantity' => 1, 'prices' => ['size200' => '3586'], 'prices_with_tax' => ['size200' => '3944']]],
        ];
        $draft = (new ProductUrlImportParser)->parse($html, 'https://hotmobily.jp/products/acrylic/dioramastand', dioramaPrices: $prices);
        $this->assertSame(1, $draft['summary']['price_matrix']);
        $this->assertSame(1, $draft['summary']['shipping_schedule']);
        $this->assertSame(1, $draft['summary']['custom_table']);

        $price = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $shipping = $draft['layout']['rows'][2]['columns'][0]['blocks'][0];
        $this->assertSame('acc-price', $price['settings']['custom_id']);
        $this->assertSame('acc-shipping', $shipping['settings']['custom_id']);
        $blocks = app(\App\Http\Controllers\Api\V1\Admin\ProductPageController::class)
            ->sanitizePreviewContent($draft['layout'], $draft['blocks']);
        $matrix = \App\Support\PriceMatrixContent::forDisplay($blocks[$price['children'][0]['id']], []);
        $this->assertSame(['size100', 'size150', 'size200'], array_column($matrix['sizes'], 'id'));
        $this->assertSame("1,496円\n1,360円（税抜）", $matrix['variants'][0]['rows'][0]['prices']['size100']);
        $this->assertSame("3,944円\n3,586円（税抜）", $matrix['variants'][1]['rows'][0]['prices']['size200']);
        $this->assertSame(10, $blocks[$shipping['children'][0]['id']]['schedules'][0]['days']);
    }

    public function test_faq_accordion_keeps_hidden_answers_and_the_last_unwrapped_question(): void
    {
        $html = <<<'HTML'
        <main><h1>Acrylic stand</h1>
            <div class="accordion-item">
                <input type="checkbox" id="faq-toggle" checked>
                <label for="faq-toggle">Stand FAQ</label>
                <div class="accordion-content"><div class="plan-section">
                    <div>
                        <div class="quest">Q</div><div class="q-detail">Can I order one?</div>
                        <div class="ans">A</div><div class="q-detail"><span>Yes.</span><a href="javascript:void(0)" onclick="$('#panel1').slideToggle('fast')">Show details</a></div>
                        <div id="panel1" style="display:none">Start with the <a href="/products/example">order form</a>.</div>
                    </div>
                    <div class="quest">Q</div><div class="q-detail">How long does it take?</div>
                    <div class="ans">A</div><div class="q-detail"><span>Six days.</span><a href="#panel2">Show details</a></div>
                    <div id="panel2" hidden>Business days only.<br>Shipping is separate.</div>
                </div></div>
            </div>
            <div class="accordion-item"><label>Specifications</label><div class="accordion-content"><p>Product details</p></div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser)->parse($html, 'https://hotmobily.jp/products/acrylic/figure.php');
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('accordion', $accordion['type']);
        $block = $accordion['children'][0];
        $this->assertSame('faq_accordion', $block['type']);
        $this->assertSame(2, $draft['summary']['accordion']);

        $blocks = app(\App\Http\Controllers\Api\V1\Admin\ProductPageController::class)
            ->sanitizePreviewContent($draft['layout'], $draft['blocks']);
        $this->assertSame('Stand FAQ', $blocks[$accordion['id']]['title']);
        $content = $blocks[$block['id']];
        $this->assertSame(['Can I order one?', 'How long does it take?'], array_column($content['items'], 'question'));
        $this->assertSame(['Yes.', 'Six days.'], array_column($content['items'], 'short_answer'));
        $this->assertStringContainsString('href="https://hotmobily.jp/products/example"', $content['items'][0]['answer_html']);
        $this->assertStringContainsString('Business days only.<br>Shipping is separate.', $content['items'][1]['answer_html']);
        $markup = view('products.partials.faq-accordion', ['faqAccordion' => $content])->render();
        $this->assertStringContainsString('<div class="product-faq-accordion">', $markup);
        $this->assertSame(2, substr_count($markup, '<details'));
    }

    public function test_quantity_price_table_imports_with_its_narrower_quantity_column_and_taller_header(): void
    {
        $html = <<<'HTML'
        <main><h1>Shakashaka Acrylic Keyholder</h1>
            <table class="prod-sched-table">
                <thead><tr><th>数量</th><th>単価</th></tr></thead>
                <tbody><tr><td>1</td><td>1,554<br>1,413(税抜)</td></tr></tbody>
            </table>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/syaka-syaka-acrylic-keyholder');
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $table = $draft['blocks'][$block['id']];
        $this->assertSame('quantity_price', $table['typography']);
        [$head, $body] = $table['rows'];
        $this->assertEquals([40, 60], array_column($head['cells'], 'width'));
        $this->assertEquals([40, 60], array_column($body['cells'], 'width'));
        $this->assertSame([10, 10], array_column($head['cells'], 'padding'));
        $this->assertSame([3, 3], array_column($body['cells'], 'padding'));
        $this->assertSame(['#f4f4f4', '#f4f4f4'], array_column($head['cells'], 'background_color'));
        $this->assertSame(['center', 'center'], array_column($body['cells'], 'align'));
    }

    public function test_legacy_omamori_url_imports_image_pairs_order_buttons_and_price_matrix(): void
    {
        $source = 'https://hotmobily.jp/products/acrylic/omamori-keyholder.php';
        $this->assertSame($source, ProductUrlImportParser::source($source));
        $this->assertNull(ProductUrlImportParser::source($source.'?action=other'));
        $html = <<<'HTML'
        <div id="content_wrapper">
            <h1>Omamori</h1>
            <div><img src="/images/banner.webp"></div>
            <div class="row-slider">
                <div class="flex-item"><img onclick="openSimpleModal2(this)" src="/images/knot.webp"><div class="camera-left">📷クリックすると拡大します</div></div>
                <div class="flex-item">鈴付き<img onclick="openSimpleModal2(this)" src="/images/bell.webp"><div class="camera-left">📷クリックすると拡大します</div></div>
            </div>
            <div class="flex-container">
                <div class="flex-item"><a class="ord-btn" href="#est-content">ご注文</a></div>
                <div class="flex-item"><a class="est-btn" href="#est-content">見積書作成</a></div>
            </div>
            <h2>価格表</h2><p><a href="#est-content">見積もり・注文はこちら。</a></p><br>
            <h3>納期</h3><div>
                <label><input type="radio" name="prc_delivery" value="10" checked>10営業日</label>
                <label><input type="radio" name="prc_delivery" value="6">6営業日</label>
            </div>
            <div><h3>印刷・加工タイプ</h3>
                <label><input type="radio" name="prc_screen" value="1" checked>片面</label>
                <label><input type="radio" name="prc_screen" value="2">両面</label>
                <label><input type="radio" name="prc_screen" value="3">オーロラ</label>
            </div><br>
            <h3>数量・サイズ別価格表</h3>
            <div class="fixed-thead"><table id="table-price"><thead><tr><td></td><td>75×50mm以内</td></tr></thead><tbody></tbody></table></div>
            <p>Shipping note.</p>
        </div>
        HTML;
        $rows = [['quantity' => 1, 'prices' => ['size50' => '1041'], 'prices_with_tax' => ['size50' => '1145']]];
        $draft = (new ProductUrlImportParser)->parse($html, $source, omamoriPrices: ['delivery-10|screen-1' => $rows]);

        $this->assertSame('omamori-keyholder', $draft['slug']);
        $this->assertSame([
            'product_header' => 1, 'image' => 1, 'image_swatches' => 1, 'button' => 1,
            'heading' => 1, 'price_matrix' => 1, 'rich_text' => 1,
        ], $draft['summary']);
        $layout = $draft['layout']['rows'];
        $pair = $layout[2]['columns'][0]['blocks'][0];
        $matrix = $draft['blocks'][$layout[5]['columns'][0]['blocks'][0]['id']];
        $this->assertSame(2, $pair['settings']['swatch_columns']);
        $this->assertTrue($pair['settings']['swatch_open_modal']);
        $this->assertSame(['', '鈴付き'], array_column($draft['blocks'][$pair['id']]['swatches'], 'label'));
        $this->assertSame('both', $matrix['tax_display']);
        $this->assertSame(['horizontal', 'vertical'], array_column($matrix['option_groups'], 'display_type'));
        $this->assertSame($rows, $matrix['variants'][0]['rows']);
        $this->assertStringContainsString('href="#order-form"', $matrix['description']);
        $this->assertStringContainsString('Imported 1 of 6', $draft['notes'][0]['message']);
    }

    public function test_unused_legacy_download_modals_are_skipped_but_the_product_download_button_is_kept(): void
    {
        $html = <<<'HTML'
        <main><h1>Blister Pack</h1>
            <div class="accordion-item"><label>入稿データテンプレート</label><div class="accordion-content">
                <a class="btn-a btn-yellow" href="/products/acrylic/template/blister.zip" download>テンプレートダウンロード</a>
            </div></div>
            <div id="download_templete" class="download_templete"><div class="modal-content">
                <span class="close">&times;</span><h3>Unrelated stand download</h3>
                <table><tr><td>50×50mm</td><td><a href="/template/unrelated.ai"><img src="/products/acrylic/img/ai-icon.webp">Download</a></td></tr></table>
            </div></div>
            <div id="download_temp_data" class="download_templete"><div class="modal-content data"><span class="close">&times;</span><p>Older guide</p></div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/blister-pack-style');
        $this->assertSame(['product_header' => 1, 'accordion' => 1, 'button' => 1], $draft['summary']);
        $this->assertSame([], $draft['images']);
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $button = $draft['blocks'][$accordion['children'][0]['id']]['items'][0];
        $this->assertSame('https://hotmobily.jp/products/acrylic/template/blister.zip', $button['url']);
    }

    public function test_blister_price_table_keeps_the_source_header_and_quantity_backgrounds(): void
    {
        $html = <<<'HTML'
        <main><h1>Blister Pack</h1>
            <table id="blister-static-price" class="tbl-price tb-w12 blink">
                <thead><tr><td></td><td>Sサイズ</td><td>Mサイズ</td><td>Lサイズ</td></tr></thead>
                <tbody><tr><td>50</td><td>592円<br>539円（税抜）</td><td style="background-color:#cceeff">759円</td><td>981円</td></tr></tbody>
            </table>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/blister-pack-style');
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('custom_table', $block['type']);
        [$heading, $prices] = $draft['blocks'][$block['id']]['rows'];
        $this->assertSame(array_fill(0, 4, '#eeeeee'), array_column($heading['cells'], 'background_color'));
        $this->assertSame(['#eeeeee', '#ffffff', '#cceeff', '#ffffff'], array_column($prices['cells'], 'background_color'));
        $this->assertSame("592円\n539円（税抜）", $prices['cells'][1]['content']);
    }

    public function test_legacy_acrylic_catalog_preserves_cards_and_filter_membership(): void
    {
        $html = <<<'HTML'
        <main><h1>Connectable Acrylic Keyholder</h1>
            <div class="accordion-item"><label>アクリルグッズ一覧</label><div class="accordion-content">
                <div class="acrylic-filter-wrapper"><p>Choose a category.</p><div>
                    <button data-filter="recommend">Recommended</button><button data-filter="new">New</button>
                </div></div>
                <a href="/products/acrylic/starter-simulator/"><img src="/images/simulator.webp" alt="Simulator"></a><br>
                <div class="d-flex bulk">
                    <div class="frame-item" data-code="A"><a href="/products/acrylic/">
                        <img src="/images/acrylic.webp" alt="Acrylic keyholder"><h3>Acrylic keyholder</h3>
                        <div><p>1個<span class="red">168</span>円（税込）～</p><p>最短（6営業日）</p></div>
                    </a></div>
                    <div class="frame-item" data-code="B"><a href="/products/acrylic/stand"><img src="/images/stand.webp"><h3>Stand</h3></a></div>
                    <div class="frame-item" data-code="B"><a href="/products/acrylic/magnet"><img src="/images/magnet.webp"><h3>Magnet</h3></a></div>
                </div>
                <script>var filterMap = { 'recommend': ['A', 'B'], 'new': ['B'] }; throw new Error('source script');</script>
                <p>More about production.</p>
            </div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/connectable-acrylic-keyholder');
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame(['product_catalog', 'rich_text'], array_column($accordion['children'], 'type'));
        $catalog = $draft['blocks'][$accordion['children'][0]['id']];
        $this->assertSame(['Recommended', 'New'], array_column($catalog['categories'], 'name'));
        $this->assertSame(['Acrylic keyholder', 'Stand', 'Magnet'], array_column($catalog['items'], 'title'));
        $this->assertSame([['recommend'], ['recommend', 'new'], ['recommend', 'new']], array_column($catalog['items'], 'category_ids'));
        $this->assertStringContainsString('color:#ff0000', $catalog['items'][0]['details_html']);
        $this->assertSame('https://hotmobily.jp/products/acrylic/', $catalog['items'][0]['url']);
        $this->assertSame('https://hotmobily.jp/images/simulator.webp', $catalog['banner_image_url']);
        $this->assertSame('https://hotmobily.jp/products/acrylic/starter-simulator/', $catalog['banner_url']);
        $this->assertCount(4, $draft['images']);
    }

    public function test_split_gallery_imports_its_desktop_thumbnail_strip_at_full_width(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Aurora</h1>
            <div class="flex-container">
                <div><div id="pdp-v2-js-strip"></div></div>
                <div><h2>Gallery details</h2><p>Design introduction.</p></div>
                <div><div id="pdp-v2-js-grid-pc"></div></div>
                <div><!-- Old gallery --></div>
            </div>
            <script>
                const strip = document.getElementById('pdp-v2-js-strip');
                const imageList = [
                    {src: "/first.webp"}, {src: "/second.webp"}, {src: "/third.webp"}, {src: "/fourth.webp"},
                    // {src: "/unused.webp"}
                ];
            </script>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $columns = $draft['layout']['rows'][1]['columns'];
        $gallery = $columns[0]['blocks'][0];
        $this->assertSame([6, 6], array_column($columns, 'width'));
        $this->assertSame('product_gallery', $gallery['type']);
        $this->assertSame(['heading', 'rich_text'], array_column($columns[1]['blocks'], 'type'));
        $this->assertSame('full_width', $draft['blocks'][$gallery['id']]['thumbnail_layout']);
        $this->assertSame(4, $draft['blocks'][$gallery['id']]['columns']);
        $this->assertCount(4, $draft['blocks'][$gallery['id']]['images']);
    }

    public function test_aurora_feature_headings_keep_their_number_icons(): void
    {
        $html = self::FEATURE_HEADING_CSS.'<div id="content_wrapper"><h1>Aurora</h1>'
            .'<h2 class="feature1 new-text">Feature one</h2>'
            .'<h2 class="new-text feature2">Feature two</h2>'
            .'<h2 class="feature3">Feature three</h2><h2>Plain heading</h2></div>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $headings = array_values(array_slice($draft['blocks'], 1));

        foreach ([1, 2, 3] as $number) {
            $icon = 'https://hotmobily.jp/products/images/wappen/feature-wappen-0'.$number.'.webp';
            $heading = \App\Support\HeadingContent::normalize($headings[$number - 1]);
            $this->assertSame($icon, $heading['icon_url']);
            $this->assertSame('#281600', $heading['heading_style']['text_color']);
            $this->assertContains($icon, $draft['images']);
        }
        $this->assertArrayNotHasKey('icon_url', $headings[3]);
    }

    public function test_titled_swiper_examples_import_as_a_gallery_with_each_cards_zoom_images(): void
    {
        $html = <<<'HTML'
        <main><h1>Aurora</h1><h2>Examples</h2>
            <div class="ex-row"><div class="swiper-container swiper2"><div class="swiper-wrapper swiper-bt">
                <div class="swiper-slide"><div class="prodate">First example</div>
                    <a href="/one.webp" data-lightbox="one"><img src="/one-small.webp"><div class="camera-left">Zoom</div></a>
                    <a href="/one-side.webp" data-lightbox="one"></a>
                </div>
                <div class="swiper-slide"><div class="prodate">Second example</div>
                    <a href="/two.webp" data-lightbox="two"><img src="/two.webp"><div class="camera-left">Zoom</div></a>
                </div>
            </div></div></div>
        </main>
        HTML;
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $this->assertSame(['product_header' => 1, 'heading' => 1, 'gallery_showcase' => 1], $draft['summary']);

        $gallery = \App\Support\GalleryShowcaseContent::normalize(end($draft['blocks']));
        $this->assertSame(3, $gallery['columns']);
        $this->assertSame('Zoom', $gallery['zoom_label']);
        $this->assertFalse($gallery['show_tags']);
        $this->assertSame(['First example', 'Second example'], array_column($gallery['items'], 'title'));
        $this->assertSame('https://hotmobily.jp/one-small.webp', $gallery['items'][0]['image_url']);
        $this->assertSame(['https://hotmobily.jp/one.webp', 'https://hotmobily.jp/one-side.webp'], $gallery['items'][0]['zoom_urls']);
        $this->assertContains('https://hotmobily.jp/one-side.webp', $draft['images']);
    }

    public function test_linked_feature_cards_import_as_one_editable_product_features_grid(): void
    {
        $html = <<<'HTML'
        <main><h1>Aurora</h1><div class="top-contrainer">
            <div><a href="/products/acrylic/filmcoating"><img src="img/film.webp"><i class="fa-arrow-right"></i></a>
                <div><p class="prodate">Feature 01</p><span>Print protection</span><p class="new-textz">A <strong>clear</strong> film.</p></div>
            </div>
            <div><a href="/products/acrylic/1pcmoq"><img src="img/moq.webp"></a>
                <div><p class="prodate">Feature 02</p><span>Small orders</span><p class="new-textz">Order one piece.</p></div>
            </div>
        </div></main>
        HTML;
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $this->assertSame(['product_header' => 1, 'product_features' => 1], $draft['summary']);

        $features = \App\Support\ProductFeaturesContent::normalize(end($draft['blocks']));
        $this->assertSame('cards', $features['appearance']);
        $this->assertSame(['Feature 01', 'Feature 02'], array_column($features['items'], 'label'));
        $this->assertSame('Print protection', $features['items'][0]['title']);
        $this->assertSame('https://hotmobily.jp/products/acrylic/filmcoating', $features['items'][0]['link_url']);
        $this->assertStringContainsString('<strong>clear</strong>', $features['items'][0]['description']);
        $this->assertContains('https://hotmobily.jp/products/acrylic/img/film.webp', $draft['images']);
    }

    public function test_rainbow_feature_headings_and_zoomable_comparison_survive_full_preview_validation(): void
    {
        $html = <<<'HTML'
        <div id="content_wrapper"><h1>Rainbow</h1>
        <h2>Rainbow features</h2><h2 class="feature1 new-text">Changes with the light</h2>
        <div class="row-slider">
            <div class="flex-item item"><div>ノーマルタイプ</div>
                <swiper-container><swiper-slide><img onclick="openSimpleModal(this)" src="/products/images/rainbow_v2_01s.webp?dd=3840"></swiper-slide></swiper-container>
                <div class="camera-left">📷クリックすると拡大します</div>
            </div>
            <div class="flex-item item"><div>クリスタルタイプ</div>
                <swiper-container><swiper-slide><img onclick="openSimpleModal(this)" src="/products/images/crystal_rainbow_01s.webp?dd=3840"></swiper-slide></swiper-container>
                <div class="camera-left">📷クリックすると拡大します</div>
            </div>
        </div><p>Same price for both.</p><h2>Product catalog</h2></div>
        HTML;
        $draft = (new ProductUrlImportParser())->parse(self::FEATURE_HEADING_CSS.$html, 'https://hotmobily.jp/products/acrylic/rainbow');
        $this->assertSame(['product_header' => 1, 'heading' => 3, 'image_swatches' => 1, 'rich_text' => 1], $draft['summary']);
        $layout = app(\App\Http\Controllers\Api\V1\Admin\ProductLayoutController::class)
            ->validateLayoutSnapshot(\Illuminate\Http\Request::create('/', 'POST', $draft['layout']));
        $this->assertIsArray($layout);
        $content = app(\App\Http\Controllers\Api\V1\Admin\ProductPageController::class)
            ->sanitizePreviewContent($layout, $draft['blocks']);
        $block = $layout['rows'][3]['columns'][0]['blocks'][0];
        $this->assertSame(2, $block['settings']['swatch_columns']);
        $this->assertSame(1, $block['settings']['swatch_mobile_columns']);
        $this->assertSame(15, $block['settings']['swatch_gap']);
        $this->assertTrue($block['settings']['swatch_open_modal']);
        $this->assertTrue($block['settings']['swatch_show_zoom_hint']);
        $this->assertSame(['ノーマルタイプ', 'クリスタルタイプ'], array_column($content[$block['id']]['swatches'], 'label'));
        $this->assertSame(array_slice($draft['images'], 1), array_column($content[$block['id']]['swatches'], 'image_url'));

        $headingId = $layout['rows'][1]['columns'][0]['blocks'][0]['id'];
        $featureId = $layout['rows'][2]['columns'][0]['blocks'][0]['id'];
        $this->assertSame('section_bar', $content[$headingId]['heading_style']['spacing']);
        $this->assertStringEndsWith('/feature-wappen-01.webp', $content[$featureId]['icon_url']);
    }

    public function test_rainbow_import_keeps_the_section_bar_and_feature_number_icons(): void
    {
        $html = '<div id="content_wrapper"><h1>Rainbow</h1>'
            .'<h2>レインボーアクリルキーホルダーの特徴</h2><p>Intro</p>'
            .'<h2 class="feature1 new-text">動きのある輝きで、どんな場面でも印象的に</h2>'
            .'<h2 class="feature2 new-text">Feature 2</h2><h2 class="feature3 new-text">Feature 3</h2></div>';
        $draft = (new ProductUrlImportParser())->parse(self::FEATURE_HEADING_CSS.$html, 'https://hotmobily.jp/products/acrylic/rainbow/');
        $headings = array_column(array_filter($draft['blocks'], fn ($block) => isset($block['text'])), null, 'text');
        $section = \App\Support\HeadingContent::normalize($headings['レインボーアクリルキーホルダーの特徴']);
        $this->assertSame('section_bar', $section['heading_style']['spacing']);
        $this->assertSame('center', $section['heading_style']['alignment']);
        $this->assertSame('#f2f2f2', $section['heading_style']['background_color']);
        $this->assertSame('#f47722', $section['heading_style']['underline_color']);

        foreach (['動きのある輝きで、どんな場面でも印象的に', 'Feature 2', 'Feature 3'] as $index => $title) {
            $feature = \App\Support\HeadingContent::normalize($headings[$title]);
            $icon = 'https://hotmobily.jp/products/images/wappen/feature-wappen-0'.($index + 1).'.webp';
            $this->assertSame($icon, $feature['icon_url']);
            $this->assertContains($icon, $draft['images']);
            $this->assertSame('left', $feature['heading_style']['alignment']);
            $this->assertFalse($feature['heading_style']['show_underline']);
        }
    }

    public function test_shared_feature_heading_template_is_detected_on_recycle(): void
    {
        $html = self::FEATURE_HEADING_CSS.'<div id="content_wrapper"><h1>Recycle</h1>'
            .'<div class="flex-container">'
            .'<div class="flex-item"><swiper-container><swiper-slide><img src="/images/recycle.webp"></swiper-slide></swiper-container></div>'
            .'<div class="flex-item"><h2>Intro heading</h2><p>Product copy</p></div>'
            .'<div class="flex-item"></div></div>'
            .'<h2 class="feature1">Recycled material</h2><h2 class="text-info">Reviews</h2></div>';
        $parser = new ProductUrlImportParser();
        $draft = $parser->parse($html, 'https://hotmobily.jp/products/acrylic/recycle');
        $rows = $draft['layout']['rows'];
        $this->assertSame([6, 6], array_column($rows[1]['columns'], 'width'));
        $this->assertSame('multi_photo', $rows[1]['columns'][0]['blocks'][0]['type']);
        $introId = $rows[1]['columns'][1]['blocks'][0]['id'];
        $this->assertArrayNotHasKey('heading_style', $draft['blocks'][$introId]);
        $this->assertStringEndsWith('/feature-wappen-01.webp', $draft['blocks'][$rows[2]['columns'][0]['blocks'][0]['id']]['icon_url']);
        $this->assertSame('section_bar', $draft['blocks'][$rows[3]['columns'][0]['blocks'][0]['id']]['heading_style']['spacing']);

        $next = $parser->parse('<div id="content_wrapper"><h1>Other</h1><h2>Plain</h2></div>', 'https://hotmobily.jp/products/acrylic/other');
        $this->assertArrayNotHasKey('heading_style', end($next['blocks']));
    }

    public function test_aurora_main_section_headings_keep_the_gray_bar(): void
    {
        $html = '<div id="content_wrapper"><h1>Aurora</h1><div><h2>Intro heading</h2></div>'
            .'<h2>Features</h2><h2 class="feature1 new-text">Feature one</h2><h2>Color options</h2></div>';
        $draft = (new ProductUrlImportParser())->parse(self::FEATURE_HEADING_CSS.$html, 'https://hotmobily.jp/products/acrylic/aurora/');
        $headings = array_column(array_filter($draft['blocks'], fn ($block) => isset($block['text'])), null, 'text');

        foreach (['Features', 'Color options'] as $title) {
            $style = \App\Support\HeadingContent::normalize($headings[$title])['heading_style'];
            $this->assertSame('section_bar', $style['spacing']);
            $this->assertSame('center', $style['alignment']);
            $this->assertSame('#f2f2f2', $style['background_color']);
            $this->assertSame('#281600', $style['text_color']);
            $this->assertSame('#f47722', $style['underline_color']);
        }
        $this->assertArrayNotHasKey('heading_style', $headings['Intro heading']);
        $this->assertArrayHasKey('icon_url', $headings['Feature one']);
        $this->assertArrayNotHasKey('spacing', $headings['Feature one']['heading_style']);
    }

    public function test_legacy_email_share_enables_sharing_on_an_imported_product_header(): void
    {
        $html = <<<'HTML'
        <main><div><h1>Aurora</h1><div class="social-time">
            <span class="social-content"><a href="mailto:?subject=Sample">シェアする</a></span>
            <span class="time-content">更新日 2026年11月1日</span>
        </div></div><p>Details</p></main>
        HTML;
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $this->assertSame(['product_header' => 1, 'rich_text' => 1], $draft['summary']);
        $header = $draft['layout']['rows'][0]['columns'][0]['blocks'][0];
        $this->assertTrue($draft['blocks'][$header['id']]['show_share']);
        $this->assertSame('2026年11月1日', $draft['blocks'][$header['id']]['updated_date']);
    }

    public function test_aurora_product_header_keeps_the_orange_title_bar(): void
    {
        $title = '光の角度で色が変わる！オーロラアクリルキーホルダー（オーロラアクキー）';
        $draft = (new ProductUrlImportParser())->parse(
            '<main><h1>'.$title.'</h1><p>Product details.</p></main>',
            'https://hotmobily.jp/products/acrylic/aurora/'
        );

        $header = $draft['layout']['rows'][0]['columns'][0]['blocks'][0];
        $this->assertSame('product_header', $header['type']);
        $this->assertSame([
            'title' => $title,
            'title_appearance' => 'compact_bar',
            'background_color' => '#f58904',
            'text_color' => '#ffffff',
        ], $draft['blocks'][$header['id']]);
    }

    public function test_accordion_import_preserves_a_banner_before_the_body(): void
    {
        $source = 'https://hotmobily.jp/products/acrylic/phone-stand-keychain/';
        $banner = 'https://hotmobily.jp/products/acrylic/img/acrylic-factory20260608.webp';
        $draft = (new ProductUrlImportParser())->parse(<<<HTML
        <main>
            <h1>Phone stand keychain</h1>
            <div class="accordion-item">
                <input type="checkbox" checked>
                <label>自社生産</label>
                <img src="$banner" alt="" width="100%" loading="lazy">
                <div class="accordion-content"><div class="plan-section">
                    <p>自社工場で生産しています。</p>
                    <a href="/products/acrylic/ownfactory">自社生産の詳細</a>
                </div></div>
                <img src="/hidden-overlay.webp" hidden>
            </div>
        </main>
        HTML, $source);

        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame(['image', 'rich_text', 'text_link'], array_column($accordion['children'], 'type'));
        $this->assertSame($banner, $draft['blocks'][$accordion['children'][0]['id']]['url']);
        $this->assertSame([$banner], $draft['images']);
    }

    public function test_styled_connector_grid_keeps_two_labeled_lightbox_images_inside_accordion(): void
    {
        $html = <<<'HTML'
        <main><h1>Connectable Acrylic Keyholder</h1>
            <div class="accordion-item"><label>接続パーツ</label><div class="accordion-content">
                <div style="display: grid;gap: 8px;padding: 10px 0;grid-template-columns: repeat(2, 1fr);">
                    <div><div>カニカン</div><a href="/products/lobster.webp" data-lightbox="connector-1"><p></p>
                        <img src="/products/lobster.webp" alt=""><p>📷クリックすると拡大します</p></a></div>
                    <div><div>Oリング</div><a href="/products/ring.webp" data-lightbox="connector-2"><p></p>
                        <img src="/products/ring.webp" alt=""><p>📷クリックすると拡大します</p></a></div>
                </div>
                <p>Choose your connector.</p>
            </div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/connectable-acrylic-keyholder');
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame(['image_swatches', 'rich_text'], array_column($accordion['children'], 'type'));
        $grid = $accordion['children'][0];
        $this->assertSame(2, $grid['settings']['swatch_columns']);
        $this->assertSame(8, $grid['settings']['swatch_gap']);
        $this->assertSame('top', $grid['settings']['swatch_label_position']);
        $this->assertTrue($grid['settings']['swatch_open_modal']);
        $this->assertTrue($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame(['カニカン', 'Oリング'], array_column($draft['blocks'][$grid['id']]['swatches'], 'label'));
        $this->assertSame(['https://hotmobily.jp/products/lobster.webp', 'https://hotmobily.jp/products/ring.webp'], $draft['images']);
    }

    public function test_legacy_attachment_cards_keep_images_modal_details_and_both_prices_in_one_gallery(): void
    {
        $html = <<<'HTML'
        <main><h1>Connectable Acrylic Keyholder</h1>
            <div class="accordion-item"><label>アタッチメント</label><div class="accordion-content">
                <div class="exc_pro"><div class="swiper-container"><div class="row">
                    <div class="mt-10-part">
                        <a href="/products/images/full.jpg" data-lightbox="img-part-set-0" data-title="&lt;strong&gt;【Silver chain】&lt;/strong&gt;Details."><img data-src="/products/images/card.jpg" alt="Chain"></a>
                        <div>+10円 （税抜）</div><div>+11円 （税込）</div>
                        <a href="/products/images/full.jpg" data-lightbox="img-part-set-0-1">📷クリックすると拡大します</a>
                    </div>
                </div></div><div class="read-more1"><a href="#"><img src="/products/images/more.webp"></a></div></div>
            </div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/connectable-acrylic-keyholder');
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame(['attachment_gallery'], array_column($accordion['children'], 'type'));
        $gallery = $draft['blocks'][$accordion['children'][0]['id']];
        $this->assertSame('height', $gallery['display_mode']);
        $this->assertSame('📷クリックすると拡大します', $gallery['zoom_label']);
        $this->assertSame(['https://hotmobily.jp/products/images/card.jpg', 'https://hotmobily.jp/products/images/full.jpg'], $draft['images']);
        $item = $gallery['items'][0];
        $this->assertSame('Silver chain', $item['title']);
        $this->assertSame('Details.', $item['description']);
        $this->assertSame('+10円 （税抜）', $item['price']);
        $this->assertSame('+11円 （税込）', $item['secondary_price']);
    }

    public function test_related_blogs_imports_guide_and_blog_thumbnails_in_order(): void
    {
        $html = <<<'HTML'
        <main><h1>Recycle</h1><h2>Related articles</h2>
            <div class="new-text">
                <div class="d-flex">
                    <div class="flex-item w-30"><a href="/lp/acrylic-guide-one.php"><img src="/lp/images/guide.webp"></a></div>
                    <div class="flex-item w-70"><a href="/lp/acrylic-guide-one.php">Acrylic guide</a></div>
                </div>
                <div>&nbsp;</div>
                <div class="d-flex">
                    <div class="flex-item w-30"><a href="/blog-content/cut-pass"><img data-src="/blog-content/upload/cut-pass.jpg"></a></div>
                    <div class="flex-item w-70"><a href="/blog-content/cut-pass">Cut paths</a></div>
                </div>
            </div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/recycle');

        $this->assertSame(['product_header' => 1, 'heading' => 1, 'related_blogs' => 1], $draft['summary']);
        $block = $draft['layout']['rows'][2]['columns'][0]['blocks'][0];
        $articles = $draft['blocks'][$block['id']]['articles'];
        $this->assertSame(['Acrylic guide', 'Cut paths'], array_column($articles, 'title'));
        $this->assertSame([
            'https://hotmobily.jp/lp/images/guide.webp',
            'https://hotmobily.jp/blog-content/upload/cut-pass.jpg',
        ], array_column($articles, 'image_url'));
    }

    public function test_product_reviews_use_the_local_feed_for_the_detected_product_type(): void
    {
        $html = <<<'HTML'
        <main><h1>Aurora</h1><h2>Customer reviews</h2>
            <div class="d-flex">
                <div><a href="/blog-content/acrylic"><img src="/images/acrylic.webp"></a></div>
                <div><a href="/blog-content/acrylic">Acrylic article</a></div>
            </div>
            <div>
                <div class="reviews_area"><div class="user_icon"><img src="/reviews/img/user_icon.png"></div>
                    <div class="reviews_box rev-answer"><p class="star">製品：<span class="product_type">アクリルキーホルダー</span></p></div>
                </div>
                <div class="reviews_area rev-last-item">
                    <div class="reviews_box rev-answer"><p class="comment">Source review comment</p>
                        <p class="star">製品：<span class="product_type">アクリルキーホルダー</span></p>
                    </div>
                </div>
            </div>
            <div><a href="https://hotmobily.jp/reviews/">Review index</a></div>
            <p>Next section</p>
            <div class="flex-container">
                <div class="flex-item"><blockquote class="twitter-tweet"><p>First post<br>Second line</p><a href="https://twitter.com/example/status/123">Date</a></blockquote><script></script></div>
                <div class="flex-item"><blockquote class="twitter-tweet"><p>Second post</p><a href="https://x.com/example/status/456">Date</a></blockquote></div>
            </div>
        </main>
        HTML;
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $this->assertSame(['product_header' => 1, 'heading' => 1, 'related_blogs' => 1, 'review' => 1, 'rich_text' => 1, 'x_posts' => 1], $draft['summary']);
        $review = $draft['layout']['rows'][3]['columns'][0]['blocks'][0];
        $this->assertSame(['review_product_type' => 'アクリルキーホルダー'], $draft['blocks'][$review['id']]);
        $rows = $draft['layout']['rows'];
        $posts = end($rows)['columns'][0]['blocks'][0];
        $this->assertSame(2, $posts['settings']['x_columns']);
        $this->assertSame(['https://x.com/example/status/123', 'https://x.com/example/status/456'],
            array_column($draft['blocks'][$posts['id']]['items'], 'url'));
        $xPosts = \App\Support\XPostsContent::normalize($draft['blocks'][$posts['id']]);
        $this->assertSame(["First post\nSecond line", 'Second post'], array_column($xPosts['items'], 'excerpt'));
        $this->assertNotContains('https://hotmobily.jp/reviews/img/user_icon.png', $draft['images']);
        $this->assertStringNotContainsString('Source review comment', json_encode($draft['blocks']));
    }

    public function test_standalone_attachment_section_imports_as_one_expandable_gallery(): void
    {
        $html = <<<'HTML'
        <div id="content_wrapper"><h1>Aurora</h1><h2>Attachments</h2><p>Click a photo for details.</p>
            <div class="exc_pro"><div class="swiper-container"><div class="row">
                <div class="mt-10-part">
                    <a href="/products/images/full.jpg" data-lightbox="img-part-set-0"><img data-src="/products/images/card.jpg"></a>
                    <div>+0円 （税抜）</div><div>+0円 （税込）</div>
                    <a href="/products/images/full.jpg" data-lightbox="img-part-set-0-1">Zoom</a>
                </div>
            </div></div><div class="read-more1"><a href="#"><img src="/products/images/more.webp"></a></div></div>
        </div>
        HTML;
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/aurora');
        $this->assertSame(['product_header' => 1, 'heading' => 1, 'rich_text' => 1, 'attachment_gallery' => 1], $draft['summary']);

        $gallery = \App\Support\AttachmentGalleryContent::normalize(end($draft['blocks']));
        $this->assertSame('', $gallery['title']);
        $this->assertSame('height', $gallery['display_mode']);
        $this->assertSame(390, $gallery['collapsed_height']);
        $this->assertSame(3, $gallery['columns']);
        $this->assertTrue($gallery['show_all_button']);
        $this->assertSame('Zoom', $gallery['zoom_label']);
        $this->assertSame('+0円 （税抜）', $gallery['items'][0]['price']);
        $this->assertSame('+0円 （税込）', $gallery['items'][0]['secondary_price']);
        $this->assertSame('https://hotmobily.jp/products/images/full.jpg', $gallery['items'][0]['zoom_url']);
        $this->assertNotContains('https://hotmobily.jp/products/images/more.webp', $draft['images']);
    }

    public function test_legacy_shipping_table_inside_accordion_imports_as_a_live_summary(): void
    {
        $html = <<<'HTML'
        <main><h1>Connectable Acrylic Keyholder</h1>
            <div class="accordion-item"><label>納期</label><div class="accordion-content">
                <p>注文数別の出荷予定日は以下です。</p>
                <div><table class="cld_tb"><tbody>
                    <tr><td colspan="2">今、この製品を製作開始した場合の出荷日を表示中</td></tr>
                    <tr><td>製作開始日時</td><td>６営業日出荷予定</td></tr>
                    <tr><td rowspan="4"><span id="date_create"></span></td><td><span id="date_create4"></span></td></tr>
                    <tr><td>10営業日出荷予定</td></tr>
                    <tr><td><span id="date_create2"></span></td></tr>
                </tbody></table></div>
                <p>Confirm your design before production.</p>
            </div></div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/acrylic/connectable-acrylic-keyholder');
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('accordion', $accordion['type']);
        $this->assertSame(['rich_text', 'shipping_schedule', 'rich_text'], array_column($accordion['children'], 'type'));
        $summary = $draft['blocks'][$accordion['children'][1]['id']];
        $this->assertSame('summary', $summary['display_type']);
        $this->assertSame('製作開始日時', $summary['start_label']);
        $this->assertSame([6, 10], array_column($summary['schedules'], 'days'));
        $this->assertSame(['６営業日出荷予定', '10営業日出荷予定'], array_column($summary['schedules'], 'label'));
        $this->assertSame(['#ffcccc', '#b5deff'], array_column($summary['schedules'], 'background_color'));
    }

    public function test_legacy_gallery_dialog_close_symbol_is_not_imported_as_body_copy(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Printed Rubber Coaster</h1>
            <p>90mm×90mm</p>
            <div id="pdp-v2-modal" class="pdp-v2-modal-overlay">
                <div class="pdp-v2-modal-container">
                    <span class="pdp-v2-modal-close">&times;</span>
                    <img id="pdp-v2-modal-img" alt="Zoomed view">
                </div>
            </div>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/printedrubbercoaster/');
        $this->assertSame(['product_header' => 1, 'rich_text' => 1], $draft['summary']);
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertStringContainsString('90mm×90mm', html_entity_decode($draft['blocks'][$block['id']]['content']));
        $this->assertSame([], $draft['images']);
    }

    public function test_specification_table_keeps_its_compact_columns_and_inline_links(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Printed Rubber Coaster</h1>
            <table class="table_rubber">
                <tr><td>名称</td><td>オリジナル印刷ラバーコースター</td></tr>
                <tr><td>台紙</td><td>台紙を封入できます。 <a href="/products/daishi.html">台紙封入の詳細。</a></td></tr>
            </table>
        </main>
        HTML;

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/printedrubbercoaster/');
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('custom_table', $block['type']);
        [$label, $value] = $draft['blocks'][$block['id']]['rows'][1]['cells'];
        $this->assertEquals([30, 70], [$label['width'], $value['width']]);
        $this->assertSame('#f0f0f0', $label['background_color']);
        $this->assertSame(['center', 'left'], [$label['align'], $value['align']]);
        $this->assertSame([3, 3], [$label['padding'], $value['padding']]);
        $this->assertSame('html', $value['content_format']);
        $this->assertStringContainsString('href="https://hotmobily.jp/products/daishi.html"', $value['content']);
    }

    public function test_option_poster_rows_import_as_one_catalog_with_four_cards(): void
    {
        $labels = ['汚れ防止加工オプション', '裏面印刷オプション', '特殊素材', '台紙封入'];
        $cards = array_map(static fn ($index, $label) =>
            '<div class="poster-item"><img src="images/option-'.$index.'.webp" onclick="openSimpleModal(this)">'
            .'<div><p class="new-text fw-bold">'.$label.'</p><p>Description '.$index.'</p></div>'
            .'<br><div><a href="/options/'.$index.'">Details '.$index.'</a></div></div>',
            array_keys($labels),
            $labels,
        );
        $rows = array_map(static fn ($row) => '<div class="poster-grid">'.implode('', $row).'</div>', array_chunk($cards, 2));
        $html = '<main><h1>Printed Rubber Coaster</h1><div class="accordion-item"><label>オプション</label><div class="accordion-content">'
            .implode('<br>', $rows).'</div></div></main>';

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/printedrubbercoaster/');
        $children = $draft['layout']['rows'][1]['columns'][0]['blocks'][0]['children'];
        $this->assertSame(['product_catalog'], array_column($children, 'type'));
        $catalog = \App\Support\ProductCatalogContent::normalize($draft['blocks'][$children[0]['id']]);
        $this->assertSame('option_cards', $catalog['appearance']);
        $this->assertSame(2, $catalog['columns']);
        $this->assertSame($labels, array_column($catalog['items'], 'title'));
        $this->assertStringContainsString('Description 0', $catalog['items'][0]['details_html']);
        $this->assertStringContainsString('href="https://hotmobily.jp/options/0"', $catalog['items'][0]['details_html']);
    }

    public function test_template_download_remains_a_button_inside_the_accordion(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Printed Rubber Coaster</h1>
            <div class="accordion-item"><label>入稿データについて</label>
                <div class="accordion-content">
                    <div><a class="btn-a btn-yellow" href="download/template.zip" target="_blank" download>
                        <span>テンプレートダウンロード</span>
                    </a></div>
                    <div style="text-align:right"><a href="/lp/rubber-guide-data.php">入稿データの詳細</a></div>
                </div>
            </div>
        </main>
        HTML;

        $source = 'https://hotmobily.jp/products/printedrubbercoaster/';
        $draft = (new ProductUrlImportParser())->parse($html, $source);
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $button = $accordion['children'][0];
        $this->assertSame('button', $button['type']);
        $group = \App\Support\ButtonGroupContent::normalize($draft['blocks'][$button['id']]);
        $this->assertSame(80, $group['desktop_width']);
        $this->assertSame($source.'download/template.zip', $group['items'][0]['url']);
        $this->assertSame('#f79647', $group['items'][0]['background_color']);
        $this->assertTrue($group['items'][0]['underline']);
        $this->assertNotSame('button', $accordion['children'][1]['type']);
    }

    public function test_adjacent_color_rows_import_as_one_four_column_grid_in_source_order(): void
    {
        $labels = ['赤', 'ピンク', 'オレンジ', '黄色', '青', '緑', '黒', '白', 'グレー'];
        $items = array_map(static fn ($index, $label) =>
            '<div class="sub-col"><p>'.$label.'</p><img src="images/color-'.$index.'.webp" onclick="openSimpleModal(this)"><div class="camera-left">📷クリックすると拡大します</div></div>',
            array_keys($labels),
            $labels,
        );
        $items = array_pad($items, 12, '<div class="sub-col"></div>');
        $rows = array_map(static fn ($items) => '<div class="main-col">'.implode('', $items).'</div>', array_chunk($items, 4));
        $html = '<main><h1>Printed Rubber Coaster</h1><div class="accordion-item"><label>選べるカラー</label><div class="accordion-content">'
            .implode('', $rows).'<p>Color note</p></div></div></main>';

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/printedrubbercoaster/');
        $children = $draft['layout']['rows'][1]['columns'][0]['blocks'][0]['children'];
        $this->assertSame(['image_swatches', 'rich_text'], array_column($children, 'type'));
        $grid = $children[0];
        $this->assertSame(4, $grid['settings']['swatch_columns']);
        $this->assertSame('top', $grid['settings']['swatch_label_position']);
        $this->assertTrue($grid['settings']['swatch_open_modal']);
        $this->assertTrue($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame($labels, array_column($draft['blocks'][$grid['id']]['swatches'], 'label'));
        $this->assertStringContainsString('Color note', $draft['blocks'][$children[1]['id']]['content']);
    }

    public function test_styled_color_grid_keeps_five_columns_without_adding_zoom(): void
    {
        $labels = ['赤', 'ピンク', 'オレンジ', '黄色', '青', '緑', '黒', '白', 'グレー'];
        $items = array_map(static fn ($i, $label) => '<div><div>'.$label.'</div><img src="/images/color-'.$i.'.webp"></div>', array_keys($labels), $labels);
        $html = '<main><h1>Product</h1><div class="accordion-item"><label>本体色</label><div class="accordion-content">'
            .'<p>Choose a color.</p><div style="display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:12px">'
            .implode('', $items).'</div></div></div></main>';

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/printedrubbercoaster/');
        $children = $draft['layout']['rows'][1]['columns'][0]['blocks'][0]['children'];
        $this->assertSame(['rich_text', 'image_swatches'], array_column($children, 'type'));
        $grid = $children[1];
        $this->assertSame(5, $grid['settings']['swatch_columns']);
        $this->assertSame(4, $grid['settings']['swatch_mobile_columns']);
        $this->assertSame(12, $grid['settings']['swatch_gap']);
        $this->assertSame('top', $grid['settings']['swatch_label_position']);
        $this->assertFalse($grid['settings']['swatch_open_modal']);
        $this->assertFalse($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame($labels, array_column($draft['blocks'][$grid['id']]['swatches'], 'label'));
    }

    public function test_import_preserves_bold_paragraph_titles_and_inline_emphasis(): void
    {
        $html = '<main><h1>Rubber Magnet</h1><p>Intro</p><br>'
            .'<p class="new-text fw-bold">1. 凹凸タイプ（多層構造・2D）</p>'
            .'<p class="new-text">Normal description with <span class="fw-bold"><a href="/guide">a guide</a></span>.</p></main>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/rubber-magnet/');
        $paragraphs = array_values(array_column($draft['blocks'], 'content'));

        $this->assertSame('<br><p><strong>1. 凹凸タイプ（多層構造・2D）</strong></p>', $paragraphs[1]);
        $this->assertSame('<p>Normal description with <span><strong><a href="https://hotmobily.jp/guide">a guide</a></strong></span>.</p>', $paragraphs[2]);
    }

    public function test_imported_paragraphs_preserve_explicit_spacing_and_inline_breaks(): void
    {
        $html = '<main><h1>Rubber Magnet</h1><section><p>First<br>line</p><br> <!-- split --> <br>'
            .'<p>Second</p><p>Third</p></section></main>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/rubber-magnet/');
        $paragraphs = array_values(array_map(fn ($block) => $block['content'], array_filter(
            $draft['blocks'], fn ($block) => array_key_exists('content', $block),
        )));

        $this->assertSame(['<p>First<br>line</p>', '<br><br><p>Second</p>', '<p>Third</p>'], $paragraphs);
    }

    public function test_magnet_photo_pair_preserves_image_width_gap_and_zoom_hint(): void
    {
        $image = static fn (string $name) => '<div class="flex-item" style="text-align:left;">'
            .'<img src="/images/'.$name.'.webp" width="300" height="300" onclick="openSimpleModal(this)"><br>'
            .'<small class="note">📷クリックして拡大</small></div>';
        $html = '<main><h1>Rubber Magnet</h1><div class="d-flex" style="gap:10px;">'
            .$image('cafe').$image('character').'</div></main>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/rubber-magnet/');
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertCount(2, $draft['layout']['rows']);
        $this->assertSame('image_swatches', $block['type']);
        $this->assertSame(300, $block['settings']['swatch_width']);
        $this->assertSame(10, $block['settings']['swatch_gap']);
        $this->assertSame(2, $block['settings']['swatch_columns']);
        $this->assertSame(2, $block['settings']['swatch_mobile_columns']);
        $this->assertTrue($block['settings']['swatch_limit_column_width']);
        $this->assertTrue($block['settings']['swatch_open_modal']);
        $this->assertSame('📷クリックして拡大', $block['settings']['swatch_zoom_hint_text']);
        $this->assertSame(['', ''], array_column($draft['blocks'][$block['id']]['swatches'], 'label'));
    }

    public function test_info_card_headings_keep_their_dark_text_color(): void
    {
        $titles = ['業界最短の7営業日後出荷！', '最安単価137円（税込151円）！', '汚れ防止加工オプションをご提供！'];
        $cards = array_map(fn ($title) => '<div class="info-card"><h3 class="lpc">'.$title.'</h3><p>Details</p></div>', $titles);
        $draft = (new ProductUrlImportParser())->parse('<main><h1>Rubber Magnet</h1>'
            .implode('', $cards).'<h3 class="lpc">Another heading</h3></main>', 'https://hotmobily.jp/products/rubber-magnet/');
        $styled = array_values(array_filter(array_column($draft['blocks'], 'content'), fn ($html) => str_contains($html, 'color:#281600')));

        $this->assertSame(array_map(fn ($title) => '<p><strong><span style="color:#281600">'.$title.'</span></strong></p>', $titles), $styled);
        $this->assertContains('Another heading', array_column($draft['blocks'], 'text'));
    }

    public function test_production_schedule_heading_keeps_its_black_text(): void
    {
        $title = '◆スタンダード製作期間（単位：営業日。配送日数は含まず）';
        $draft = (new ProductUrlImportParser())->parse(
            '<main><h1>Rubber Magnet</h1><h2 class="prod-sched-title">'.$title.'</h2></main>',
            'https://hotmobily.jp/products/rubber-magnet/',
        );
        $block = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('heading', $block['type']);
        $this->assertSame('h2', $block['settings']['tag']);
        $content = $draft['blocks'][$block['id']];
        $this->assertSame($title, $content['text']);
        $this->assertSame('#000000', $content['heading_style']['text_color']);
        $this->assertFalse($content['heading_style']['show_underline']);
    }

    public function test_shipping_information_subheadings_keep_their_dark_gray_text(): void
    {
        $titles = ['◆下記の制作条件の場合、上記に加えてプラス日数がかかります。', '◆製作後の配送日数', '◆お客様の元へ製品が到着するまでの日数の計算例'];
        $boxes = array_map(fn ($title) => '<div class="prod-sched-info-box"><h3>'.$title.'</h3><p>Details</p></div>', $titles);
        $draft = (new ProductUrlImportParser())->parse('<main><h1>Rubber Magnet</h1>'
            .implode('', $boxes).'<h3>Another heading</h3></main>', 'https://hotmobily.jp/products/rubber-magnet/');
        $headings = array_values(array_filter($draft['blocks'], fn ($block) => isset($block['text'])));

        $this->assertSame([...$titles, 'Another heading'], array_column($headings, 'text'));
        foreach (array_slice($headings, 0, 3) as $heading) {
            $this->assertSame('#222222', $heading['heading_style']['text_color']);
            $this->assertFalse($heading['heading_style']['show_underline']);
        }
        $this->assertArrayNotHasKey('heading_style', $headings[3]);
    }

    public function test_luggage_dotted_heading_imports_as_an_editable_heading(): void
    {
        $title = '旅行グッズやトラベル用品に！スーツケースの目印として活躍するオリジナルラゲッジタグ';
        $html = '<main><h1>Luggage Tag</h1><div class="plan-section"><h3 class="h3-new fw-bold">'.$title.'</h3></div></main>';
        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/rubber-luggage-tag/');
        $heading = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $content = $draft['blocks'][$heading['id']];

        $this->assertSame('heading', $heading['type']);
        $this->assertSame('h3', $heading['settings']['tag']);
        $this->assertSame($title, $content['text']);
        $this->assertSame('dotted', $content['heading_style']['underline_style']);
        $this->assertSame('#333333', $content['heading_style']['text_color']);
        $this->assertSame('#ffa500', $content['heading_style']['underline_color']);
    }

    public function test_luggage_body_colors_keep_five_desktop_and_three_mobile_columns(): void
    {
        $labels = ['赤', 'ピンク', 'オレンジ', '黄色', '青', '緑', '黒', '白', 'グレー'];
        $items = array_map(static fn ($i, $label) => '<div class="luggage-color-item"><p class="new-text">'.$label.'</p>'
            .'<img loading="lazy" onclick="openSimpleModal(this)" src="/images/color-'.$i.'.webp" alt="'.$label.'"></div>', array_keys($labels), $labels);
        $html = '<main><h1>Product</h1><div class="accordion-item"><label>本体色</label><div class="accordion-content">'
            .'<div class="plan-section"><p>以下の9色から本体色をお選び頂けます。</p><br>'
            .'<div class="luggage-color-grid">'.implode('', $items).'</div></div></div></div></main>';

        $draft = (new ProductUrlImportParser())->parse($html, 'https://hotmobily.jp/products/rubber-luggage-tag/');
        $children = $draft['layout']['rows'][1]['columns'][0]['blocks'][0]['children'];
        $this->assertSame(['rich_text', 'image_swatches'], array_column($children, 'type'));
        $grid = $children[1];
        $this->assertSame(5, $grid['settings']['swatch_columns']);
        $this->assertSame(3, $grid['settings']['swatch_mobile_columns']);
        $this->assertSame(12, $grid['settings']['swatch_gap']);
        $this->assertSame('top', $grid['settings']['swatch_label_position']);
        $this->assertTrue($grid['settings']['swatch_open_modal']);
        $this->assertFalse($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame($labels, array_column($draft['blocks'][$grid['id']]['swatches'], 'label'));
    }

    public function test_phone_stand_photo_pair_keeps_the_images_and_zoom_links_together(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Acrylic Phone Stand Keychain</h1>
            <div class="accordion-item">
                <label>Details</label>
                <div class="accordion-content">
                    <div class="psk-img-row">
                        <div class="psk-img-col">
                            <a href="./images/phonestandkeychain-07-large.webp" data-lightbox="psk-detail-a-1"><picture><img data-src="./images/phonestandkeychain-07.webp" alt="Phone stand in use"></picture></a>
                            <p><a href="./images/phonestandkeychain-07-large.webp" data-lightbox="psk-detail-a-1-1">📷 <span>クリックして</span> 拡大</a></p>
                        </div>
                        <div class="psk-img-col">
                            <p>ブラック</p>
                            <a href="./images/phonestandkeychain-08.webp" data-lightbox="psk-detail-a-2"><img src="./images/phonestandkeychain-08.webp" alt="Keychain" width="100%"></a>
                            <p><a href="./images/phonestandkeychain-08.webp" data-lightbox="psk-detail-a-2-1">📷 <span>クリックして</span> 拡大</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        HTML;

        $source = 'https://hotmobily.jp/products/acrylic/phone-stand-keychain/';
        $draft = (new ProductUrlImportParser())->parse($html, $source);
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertCount(1, $accordion['children']);
        $grid = $accordion['children'][0];
        $this->assertSame('image_swatches', $grid['type']);
        $this->assertSame(2, $grid['settings']['swatch_columns']);
        $this->assertTrue($grid['settings']['swatch_open_modal']);
        $this->assertTrue($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame('📷 クリックして 拡大', $grid['settings']['swatch_zoom_hint_text']);
        $swatches = $draft['blocks'][$grid['id']]['swatches'];
        $this->assertSame(['', 'ブラック'], array_column($swatches, 'label'));
        $this->assertSame([
            $source.'images/phonestandkeychain-07.webp',
            $source.'images/phonestandkeychain-08.webp',
        ], array_column($swatches, 'image_url'));
        $this->assertSame($source.'images/phonestandkeychain-07-large.webp', $swatches[0]['zoom_url']);
        $this->assertContains($swatches[0]['zoom_url'], $draft['images']);
    }

    public function test_poster_grid_inside_accordion_imports_as_two_clickable_swatches(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Printed Rubber Coaster</h1>
            <div class="accordion-item">
                <label>選べる形状</label>
                <div class="accordion-content">
                    <div class="poster-grid">
                        <div class="poster-item"><div><img src="images/round.webp" alt="Round" onclick="openSimpleModal(this)"></div></div>
                        <div class="poster-item"><img src="images/square.webp" alt="Square" onclick="openSimpleModal(this)"></div>
                    </div>
                </div>
            </div>
        </main>
        HTML;

        $source = 'https://hotmobily.jp/products/printedrubbercoaster/';
        $draft = (new ProductUrlImportParser())->parse($html, $source);
        $accordion = $draft['layout']['rows'][1]['columns'][0]['blocks'][0];
        $this->assertSame('accordion', $accordion['type']);
        $this->assertCount(1, $accordion['children']);
        $grid = $accordion['children'][0];
        $this->assertSame('image_swatches', $grid['type']);
        $this->assertSame(2, $grid['settings']['swatch_columns']);
        $this->assertSame(2, $grid['settings']['swatch_mobile_columns']);
        $this->assertTrue($grid['settings']['swatch_open_modal']);
        $this->assertFalse($grid['settings']['swatch_show_zoom_hint']);
        $this->assertSame(
            [$source.'images/round.webp', $source.'images/square.webp'],
            array_column($draft['blocks'][$grid['id']]['swatches'], 'image_url'),
        );
    }

    public function test_import_preserves_the_legacy_gallery_and_price_details_side_by_side(): void
    {
        $html = <<<'HTML'
        <main>
            <h1>Printed Rubber Coaster</h1>
            <div class="social-sns"><a href="https://x.com/">Share</a><p>更新日：2026年1月30日</p></div>
            <div class="container">
                <div class="product-gallery">
                    <div id="pdp-v2-js-strip"></div>
                    <div class="action-buttons">
                        <button type="button" onclick="GotoDiv(1)" style="background-color:#FF9900">この商品を見積・注文する</button>
                    </div>
                </div>
                <div class="product-details">
                    <div class="price-box">製作単価目安（税込）</div>
                    <table><thead><tr><th>1個</th></tr></thead>
                        <tbody><tr><td><b>451</b>円～<br><span>410円（税抜）～</span></td></tr></tbody></table>
                    <h2 class="promo-title" style="color:#cc3f44">Product highlight</h2>
                    <div class="info-card"><h3 class="lpc fw-bold">First card</h3><img src="images/banner.webp"></div>
                </div>
            </div>
            <script>
                const strip = document.getElementById('pdp-v2-js-strip');
                const imageList = [{src:"images/front.webp", alt:"Front"}, {src:"images/back.webp", alt:"Back"}];
            </script>
        </main>
        HTML;

        $source = 'https://hotmobily.jp/products/printedrubbercoaster/';
        $draft = (new ProductUrlImportParser())->parse($html, $source);
        $header = $draft['layout']['rows'][0]['columns'][0]['blocks'][0];
        $this->assertSame('center', $header['settings']['alignment']);
        $this->assertSame('2026年1月30日', $draft['blocks'][$header['id']]['updated_date']);

        [$left, $right] = $draft['layout']['rows'][1]['columns'];
        $this->assertSame([6, 6], [$left['width'], $right['width']]);
        $gallery = $left['blocks'][0];
        $this->assertSame('product_gallery', $gallery['type']);
        $this->assertSame([$source.'images/front.webp', $source.'images/back.webp'], $draft['blocks'][$gallery['id']]['images']);
        $this->assertSame(['Front', 'Back'], $draft['blocks'][$gallery['id']]['image_alts']);
        $buttonBlock = $left['blocks'][1];
        $this->assertSame('button', $buttonBlock['type']);
        $button = $draft['blocks'][$buttonBlock['id']]['items'][0];
        $this->assertSame('この商品を見積・注文する', $button['text']);
        $this->assertSame('#order-form', $button['url']);
        $this->assertSame('cart', $button['icon']);
        $details = $right['blocks'][0];
        $this->assertSame('product_details', $details['type']);
        $this->assertSame('410円（税抜）～', $draft['blocks'][$details['id']]['price_table_columns'][0]['secondary_price']);
        $this->assertSame('#cc3f44', $draft['blocks'][$details['id']]['highlight_title_color']);
        $this->assertContains($source.'images/banner.webp', $draft['images']);
    }
}
