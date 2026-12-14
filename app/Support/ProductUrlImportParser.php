<?php

namespace App\Support;

use App\Models\GalleryPage;
use App\Services\GalleryItems;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Psr\Http\Message\UriInterface;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

class ProductUrlImportParser
{
    public const OMAMORI_PATH = '/products/acrylic/omamori-keyholder';

    public const OMAMORI_PRICE_OPTIONS = ['delivery' => [10, 6], 'screen' => [1, 2, 3]];

    public const DIORAMA_PATH = '/products/acrylic/dioramastand';

    public const DIORAMA_PRICE_SIZES = ['size100', 'size150', 'size200'];

    private const DIORAMA_SHIPPING_DAYS = 10;

    private const DIORAMA_SECTION_LINKS = [2 => 'acc-shipping', 3 => 'acc-price', 6 => 'diorama', 7 => 'protect'];

    private DOMXPath $xpath;
    private UriInterface $source;
    private array $images = [];
    private array $notes = [];
    private array $featureHeadingIcons = [];
    private array $omamoriPrices = [];
    private array $dioramaPrices = [];
    private ?array $buttonPreset = null;
    private ?array $headingPreset = null;

    public static function source(string $url): ?string
    {
        if (! preg_match('~^https://(?:www\.)?hotmobily\.jp/products/([a-z0-9][a-z0-9_-]*(?:/[a-z0-9][a-z0-9_-]*)*(?:\.php|/)?)$~iD', trim($url), $match)) {
            return null;
        }

        return 'https://hotmobily.jp/products/'.$match[1];
    }

    public static function productPath(string $source): string
    {
        return preg_replace('/\.php$/iD', '', rtrim(parse_url($source, PHP_URL_PATH) ?? '', '/'));
    }

    public function parse(string $html, string $source, ?array $buttonPreset = null, ?array $headingPreset = null, array $omamoriPrices = [], array $dioramaPrices = []): array
    {
        $this->source = new Uri($source);
        $this->buttonPreset = $buttonPreset;
        $this->headingPreset = $headingPreset;
        $this->omamoriPrices = $omamoriPrices;
        $this->dioramaPrices = $dioramaPrices;
        $this->images = $this->notes = [];
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->xpath = new DOMXPath($document);
        $this->featureHeadingIcons = $this->featureHeadingIcons();
        $main = $this->xpath->query('//*[@id="content_wrapper"] | //main')->item(0);
        $heading = $main ? $this->xpath->query('.//h1', $main)->item(0) : null;
        if (! $main || ! $heading || ! $this->plain($heading)) {
            throw ValidationException::withMessages(['url' => 'Could not find the product title and main content on this page.']);
        }

        $name = mb_substr($this->plain($heading), 0, 255);
        $parsed = $this->sections($main);
        if (! $parsed) {
            throw ValidationException::withMessages(['url' => 'Could not find any importable product content on this page.']);
        }
        $metadata = $this->xpath->query('following-sibling::*[1]['
            .'contains(concat(" ",normalize-space(@class)," ")," social-sns ")'
            .' or (contains(concat(" ",normalize-space(@class)," ")," social-time ")'
            .' and ./*[contains(concat(" ",normalize-space(@class)," ")," social-content ")])]', $heading)->item(0);
        $header = ['title' => $name];
        if (rtrim($this->source->getPath(), '/') === '/products/acrylic/aurora') {
            $header += [
                'title_appearance' => 'compact_bar',
                'background_color' => '#f58904',
                'text_color' => '#ffffff',
            ];
        }
        if ($metadata) {
            $header['show_share'] = $this->xpath->query('.//a[@href]', $metadata)->length > 0;
            if (preg_match('/更新日\s*[：:]?\s*(\d{4}年\d{1,2}月\d{1,2}日)/u', $this->plain($metadata), $date)) {
                $header['updated_date'] = $date[1];
            }
        }
        $headerSettings = ($parsed[0]['columns'][0]['entries'][0]['type'] ?? null) === 'product_gallery' ? ['alignment' => 'center'] : [];
        array_unshift($parsed, $this->block('header', $header, $headerSettings));
        $blocks = [];
        $rows = [];
        $region = 'before_order';
        $summary = [];
        foreach ($parsed as $entry) {
            if ($entry['type'] === 'order_marker') {
                $region = 'after_order';
                continue;
            }
            $columns = $entry['type'] === 'columns' ? $entry['columns'] : [['width' => 12, 'entries' => [$entry]]];
            $layoutColumns = [];
            foreach ($columns as $column) {
                $layoutBlocks = [];
                foreach ($column['entries'] as $item) {
                    $layoutBlocks[] = $this->layoutBlock($item, $blocks, $summary);
                }
                $layoutColumns[] = ['id' => 'col-'.Str::uuid(), 'width' => $column['width'], 'blocks' => $layoutBlocks];
            }
            $rows[] = [
                'id' => 'row-'.Str::uuid(), 'region' => $region,
                'columns' => $layoutColumns,
            ];
        }
        $normalDays = [];
        foreach ($blocks as $content) {
            foreach ($content['schedules'] ?? [] as $schedule) {
                if ($schedule['label'] === '通常納期' || ($this->isDiorama() && $schedule['label'] === '出荷予定')) {
                    $normalDays[] = $schedule['days'];
                }
            }
        }
        $normalDays = array_values(array_unique($normalDays));
        foreach ($blocks as &$content) {
            if (empty($content['import_normal_shipping'])) continue;
            unset($content['import_normal_shipping']);
            if (count($normalDays) === 1) {
                $content['shipping_days'] = $normalDays[0];
            } else {
                $this->note('Shipping estimate', 'Set Shipping Days in Product Details to enable the live estimate.');
            }
        }
        unset($content);
        $meta = fn (string $key) => trim($this->xpath->evaluate('string(//meta[@name="'.$key.'"]/@content)'));

        return [
            'name' => $name,
            'slug' => Str::lower(Str::afterLast(self::productPath($source), '/')),
            'meta_title' => mb_substr($this->plain($this->xpath->query('//title')->item(0) ?? $heading), 0, 255),
            'meta_description' => mb_substr($meta('description'), 0, 1000),
            'meta_keywords' => mb_substr($meta('keywords'), 0, 1000),
            'layout' => ['version' => 2, 'rows' => $rows],
            'blocks' => $blocks,
            'summary' => $summary,
            'notes' => array_values($this->notes),
            'images' => array_keys($this->images),
        ];
    }

    private function featureHeadingIcons(): array
    {
        $icons = [];
        foreach ($this->xpath->query('//style') as $style) {
            preg_match_all(
                '~#content_wrapper\s*>\s*h2\.(feature[1-9])\s*\{[^{}]*?url\(\s*["\']?(/products/images/wappen/feature-wappen-0[1-9]\.webp)["\']?\s*\)~i',
                $style->textContent,
                $rules,
                PREG_SET_ORDER
            );
            foreach ($rules as [, $class, $path]) {
                $icons[$class] = $this->absolute($path);
            }
        }

        return $icons;
    }

    private function layoutBlock(array $entry, array &$blocks, array &$summary): array
    {
        $id = 'block-'.Str::uuid();
        $type = $entry['type'];
        $blocks[$id] = $entry['content'];
        $summary[$type] = ($summary[$type] ?? 0) + 1;
        $block = ['id' => $id, 'type' => $type, 'settings' => $entry['settings']];
        if ($type === 'accordion') {
            $block['children'] = [];
            foreach ($entry['children'] as $child) {
                if ($child['type'] !== 'order_marker') {
                    $block['children'][] = $this->layoutBlock($child, $blocks, $summary);
                }
            }
        }

        return $block;
    }

    private function sections(DOMNode $parent, string $section = '', bool $insideAccordion = false, bool $insideColumns = false): array
    {
        $result = [];
        $consumedThrough = null;
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                if ($node->nodeType === XML_TEXT_NODE && $this->plain($node) !== '') {
                    $result[] = $this->text($node->ownerDocument->saveHTML($node));
                }
                continue;
            }
            if ($consumedThrough) {
                // A grouped section may consume just the element that started it.
                if (! $node->previousElementSibling?->isSameNode($consumedThrough)) {
                    continue;
                }
                $consumedThrough = null;
            }
            $tag = strtolower($node->tagName);
            $classes = ' '.preg_replace('/\s+/', ' ', $node->getAttribute('class')).' ';
            $hasClass = fn (string $value) => str_contains($classes, ' '.$value.' ');
            // The gallery renderer provides its own dialog. The legacy overlay is UI, not product copy.
            if ($hasClass('pdp-v2-modal-overlay') || $node->getAttribute('id') === 'pdp-v2-modal') {
                continue;
            }
            if ($hasClass('menu-right-fix') && $node->childElementCount === 1
                && $this->absolute($node->firstElementChild->getAttribute('href')) === 'https://hotmobily.jp/order/cart.php') {
                continue;
            }
            if ($hasClass('download_templete')
                && $this->xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," download_temp ")]')->length === 0) {
                continue;
            }
            if (in_array($tag, ['script', 'style', 'noscript', 'template', 'nav', 'header', 'footer', 'aside', 'h1', 'input', 'svg', 'button', 'select'], true)
                || $hasClass('social-sns') || ($hasClass('social-time') && $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," social-content ")]', $node)->length)
                || $node->hasAttribute('hidden')
                || preg_match('/display\s*:\s*none/i', $node->getAttribute('style'))) {
                continue;
            }
            if (preg_match('/^h[2-6]$/D', $tag)
                && (in_array($node->getAttribute('id'), ['est-content', 'est-order'], true)
                    || preg_replace('/\s+/u', '', $this->plain($node)) === 'ご注文・見積書作成')) {
                continue;
            }
            if (in_array($tag, ['div', 'section', 'article'], true)
                && $this->xpath->query('./form[@id="form"]', $node)->length > 0
                && $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," fixed-contrainer ")]', $node)->length > 0) {
                // The legacy order form shares a wrapper with its price summary and step navigation.
                $this->note('Order form', 'Skipped the source order form. Configure Order Options, Price Rules and checkout in the product settings.');
                if (! $insideAccordion) {
                    $result[] = ['type' => 'order_marker'];
                }
                continue;
            }
            if ($hasClass('thought')) {
                array_push($result, ...$this->thoughtBubble($node));
                continue;
            }
            if ($hasClass('exc_pro') && ($gallery = $this->attachmentGallery($node, $insideAccordion)) !== null) {
                $result[] = $this->block('attachment_gallery', $gallery);
                continue;
            }
            if ($hasClass('acrylic-filter-wrapper') && ($catalog = $this->filteredProductCatalog($node)) !== null) {
                [$content, $consumedThrough] = $catalog;
                $result[] = $this->block('product_catalog', $content);
                continue;
            }
            if ($insideColumns && $hasClass('info-card') && $this->isDiorama()
                && ($card = $this->dioramaInfoCard($node)) !== null) {
                $result[] = $card;
                continue;
            }
            if ($insideAccordion && $hasClass('part-container') && $this->isDiorama()
                && ($matrix = $this->dioramaPriceMatrix($node)) !== null) {
                [$result[], $consumedThrough] = $matrix;
                continue;
            }
            if ($hasClass('ex-row') && ($gallery = $this->untaggedGalleryShowcase($node)) !== null) {
                $result[] = $this->block('gallery_showcase', $gallery);
                continue;
            }
            if ($hasClass('tag-menu') && ($gallery = $this->galleryShowcase($node)) !== null) {
                [$content, $consumedThrough, $moreLink] = $gallery;
                $intro = $node->previousElementSibling;
                $last = end($result);
                if ($content['gallery_page_id'] !== null && $intro?->tagName === 'p' && ($last['type'] ?? null) === 'rich_text'
                    && $this->fallback($intro) === [$last]) {
                    $content['description'] = array_pop($result)['content']['content'];
                    $intro = $intro->previousElementSibling;
                }
                $last = end($result);
                if ($content['gallery_page_id'] !== null && $intro && preg_match('/^h[2-6]$/D', $intro->tagName) && ($last['type'] ?? null) === 'heading'
                    && ! isset($last['content']['heading_style']) && $last['content']['text'] === $this->plain($intro)
                    && mb_strlen($last['content']['text']) <= 255) {
                    $content['title'] = array_pop($result)['content']['text'];
                }
                if ($content['gallery_page_id'] === null) {
                    array_push($result, ...$this->fallback($node));
                    $this->note('Gallery Showcase', 'No active local gallery matches this showcase. Gallery links still point to the source site.');
                }
                $result[] = $this->block('gallery_showcase', $content);
                if ($content['gallery_page_id'] === null && $moreLink) {
                    array_push($result, ...$this->fallback($moreLink));
                }
                continue;
            }
            if ($hasClass('top-contrainer') && ($features = $this->productFeatureCards($node)) !== null) {
                $result[] = $this->block('product_features', ['appearance' => 'cards', 'items' => $features]);
                continue;
            }
            if ($tag === 'h3' && ($features = $this->productFeatures($node)) !== null) {
                [$items, $consumedThrough] = $features;
                $result[] = $this->block('product_features', ['items' => $items]);
                continue;
            }
            if ($hasClass('d-flex') && ($blogs = $this->relatedBlogs($node)) !== null) {
                [$articles, $consumedThrough] = $blogs;
                $result[] = $this->block('related_blogs', ['articles' => $articles]);
                continue;
            }
            if ($tag === 'div' && ($reviews = $this->productReviews($node)) !== null) {
                [$productType, $consumedThrough] = $reviews;
                $result[] = $this->block('review', ['review_product_type' => $productType]);
                continue;
            }
            if ($hasClass('flex-container') && ($buttons = $this->resourceButtons($node)) !== null) {
                [$group, $consumedThrough, $usedPreset] = $buttons;
                $result[] = $this->block('button', $group);
                $this->note('Order and resource buttons', $usedPreset
                    ? 'Imported as Button using preset save1. Order and quote link to the configured order form; resource links come from the source page.'
                    : 'Imported as Button using built-in styles. Preset save1 was unavailable or did not match these buttons.');
                continue;
            }
            if ($hasClass('flex-container') && ($orderButtons = $this->standaloneOrderButtons($node)) !== null) {
                $result[] = $orderButtons;
                continue;
            }
            if ($tag === 'h2' && self::productPath((string) $this->source) === self::OMAMORI_PATH
                && ($matrix = $this->omamoriPriceMatrix($node)) !== null) {
                [$entry, $consumedThrough] = $matrix;
                $result[] = $this->block('heading', ['text' => $this->plain($node), 'heading_style' => HeadingContent::sectionBarStyle()], ['tag' => 'h2']);
                $result[] = $entry;
                continue;
            }
            if ($tag === 'form') {
                if (strtolower($node->getAttribute('id')) === 'form'
                    || preg_match('/order|cart|estimate/i', $node->getAttribute('id').' '.$node->getAttribute('action'))
                    || $this->xpath->query('.//*[@name="quantity"]', $node)->length > 0) {
                    $this->note($section ?: 'Order form', 'Configure Order Options, Price Rules and checkout in the product settings.');
                    if (! $insideAccordion) {
                        $result[] = ['type' => 'order_marker'];
                    }
                }
                continue;
            }

            if ($hasClass('accordion-item') || $tag === 'details') {
                $title = $this->xpath->query('./label | ./summary', $node)->item(0);
                $body = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," accordion-content ")]', $node)->item(0);
                $label = $title ? $this->plain($title) : ($section ?: 'Details');
                if ($title && ($faq = $this->faqAccordion($body ?? $node))) {
                    if ($insideAccordion) {
                        $result[] = $faq;
                    } else {
                        $entry = $this->block('accordion', ['title' => $label]);
                        $entry['children'] = [$faq];
                        $result[] = $entry;
                    }
                    continue;
                }
                if ($insideAccordion) {
                    $this->note($label, 'Nested accordion was flattened into its parent. Review whether it should be a separate Accordion.');
                    $result[] = $this->block('heading', ['text' => $label], ['tag' => 'h3']);
                    array_push($result, ...$this->accordionContent($node, $body, $label));
                } else {
                    $wrapper = $node->parentNode?->parentNode;
                    $target = $this->isDiorama() && $wrapper instanceof DOMElement ? $wrapper->getAttribute('id') : null;
                    $settings = in_array($target, self::DIORAMA_SECTION_LINKS, true) ? ['custom_id' => $target] : [];
                    $entry = $this->block('accordion', ['title' => $label], $settings);
                    $entry['children'] = $this->accordionContent($node, $body, $label);
                    if (count($entry['children']) === 1 && $entry['children'][0]['type'] === 'related_blogs') {
                        $result[] = $this->block('heading', ['text' => mb_substr($label, 0, 1000)], ['tag' => 'h3']);
                        $result[] = $entry['children'][0];
                    } elseif ($entry['children']) {
                        $result[] = $entry;
                    }
                }
                continue;
            }

            if (! $insideAccordion && ! $insideColumns && ($hero = $this->productHero($node)) !== null) {
                $result[] = $hero;
                continue;
            }

            if (($hasClass('psk-img-row') || $hasClass('d-flex') || $hasClass('flex-container'))
                && ($pair = $this->linkedLightboxPhotoPair($node, $hasClass('psk-img-row') ? 'psk-img-col' : null)) !== null) {
                $result[] = $pair;
                continue;
            }

            if ($hasClass('poster-grid') && ($posters = $this->posterGrid($node)) !== null) {
                $result[] = $posters;
                continue;
            }
            if ($hasClass('poster-grid') && ($cards = $this->optionCardRows($node)) !== null) {
                [$result[], $consumedThrough] = $cards;
                continue;
            }

            if ($hasClass('main-col') && ($colors = $this->colorSwatchRows($node)) !== null) {
                [$result[], $consumedThrough] = $colors;
                continue;
            }

            if ($hasClass('d-flex') && ($pair = $this->photoPair($node)) !== null) {
                $result[] = $pair;
                continue;
            }

            if ($hasClass('row-slider')) {
                if (($pair = $this->singleSlidePhotoPair($node)) !== null) {
                    $result[] = $pair;
                    continue;
                }
                if ($this->xpath->query('./*/img', $node)->length === 2
                    && ($row = $this->swatchRow($node, 'flex-item', 2)) !== null && $row['zoom'] && $row['hint']) {
                    $result[] = $this->swatchBlock($row, 2, 15);
                    continue;
                }
            }

            if (($swatches = $this->styledSwatchGrid($node, $hasClass('luggage-color-grid'))) !== null) {
                $result[] = $swatches;
                continue;
            }

            if (($download = $this->templateDownloadButton($node)) !== null) {
                $result[] = $download;
                continue;
            }
            if ($hasClass('product-gallery') || $tag === 'swiper-container') {
                $items = [];
                $query = $hasClass('product-gallery') && $this->xpath->query('.//img[contains(@class,"pdp-v2-slide-img")]', $node)->length
                    ? './/img[contains(@class,"pdp-v2-slide-img")]' : './/img';
                foreach ($this->xpath->query($query, $node) as $img) {
                    $image = $this->image($img);
                    if ($image) {
                        $items[$image['image_url']] = $image;
                    }
                }
                if ($items) {
                    $result[] = $tag === 'swiper-container'
                        ? $this->block('multi_photo', ['appearance' => 'carousel', 'photos' => array_values($items)])
                        : $this->block('gallery', ['images' => array_keys($items), 'image_alts' => array_column($items, 'alt')]);
                    continue;
                }
            }

            if ($hasClass('videoWrapper')) {
                $poster = $this->xpath->query('./img[contains(concat(" ", normalize-space(@class), " "), " iframe ")]', $node)->item(0);
                if ($poster instanceof DOMElement && preg_match('/^[A-Za-z0-9_-]{11}$/D', $videoId = trim($poster->getAttribute('data-src')))) {
                    $thumbnail = $this->absolute($poster->getAttribute('src')) ?? '';
                    if ($thumbnail !== '') {
                        $this->images[$thumbnail] = true;
                    }
                    $result[] = $this->block('youtube', [
                        'youtube_url' => 'https://www.youtube.com/watch?v='.$videoId,
                        'thumbnail_url' => $thumbnail,
                        'title' => mb_substr($poster->getAttribute('alt') ?: $section, 0, 1000),
                    ]);
                    continue;
                }
            }

            if ($tag === 'iframe' || $tag === 'lite-youtube') {
                $src = $this->absolute($node->getAttribute('src') ?: $node->getAttribute('data-src'));
                $videoId = $node->getAttribute('videoid');
                if (! $videoId && $src && preg_match('~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([\w-]{11})(?:[?/#]|$)~i', $src, $match)) {
                    $videoId = $match[1];
                }
                if (preg_match('/^[\w-]{11}$/D', $videoId)) {
                    $result[] = $this->block('youtube', ['youtube_url' => 'https://www.youtube.com/watch?v='.$videoId]);
                } elseif ($src) {
                    $this->note($section ?: 'Embedded content', 'Add an embed component for this service. The source link was kept in Text.');
                    $result[] = $this->text('<a href="'.e($src).'">'.e($node->getAttribute('title') ?: 'View embedded content').'</a>');
                }
                continue;
            }

            if ($tag === 'div' && ($shipping = $this->shippingSchedule($node)) !== null) {
                $entry = $this->block('shipping_schedule', $shipping);
                $lastIndex = array_key_last($result);
                $previous = $result[$lastIndex] ?? [];
                $previousContent = $previous['content'] ?? [];
                if (($previous['type'] ?? null) === $entry['type']
                    && $previousContent['footer_note'] === ''
                    && $entry['content']['title'] === ''
                    && $previousContent['start_label'] === $shipping['start_label']
                    && $previousContent['shipping_label'] === $shipping['shipping_label']
                    && count($previousContent['schedules']) < 20) {
                    $result[$lastIndex]['content']['schedules'][] = $shipping['schedules'][0];
                    $result[$lastIndex]['content']['footer_note'] = $shipping['footer_note'];
                } else {
                    $result[] = $entry;
                }
                continue;
            }

            if ($tag === 'table') {
                if (($shipping = $this->shippingSummary($node)) !== null) {
                    $result[] = $this->block('shipping_schedule', $shipping);
                    continue;
                }

                $title = $section ?: 'Table';
                $dynamic = preg_match('/price|sched|delivery|shipping|価格|制作料金|製作料金|納期|出荷/u', $node->getAttribute('class').' '.$node->getAttribute('id').' '.$title);
                $table = $this->table($node);
                if ($table !== null) {
                    $result[] = $this->block('table', [
                        'rows' => $table,
                        ...($this->isQuantityPriceTable($node) ? ['typography' => 'quantity_price'] : []),
                    ]);
                    if ($dynamic) {
                        $this->note($title, 'Imported as displayed values. Review Price Rules, Price Matrix or Shipping Schedule for live values.');
                    }
                } else {
                    $this->note($title, 'Kept in Text. Review whether this table needs Custom Table, Price Matrix or a dedicated component.');
                    array_push($result, ...$this->fallback($node));
                }
                continue;
            }

            if (preg_match('/^h[2-6]$/D', $tag)) {
                $headingText = $this->plain($node);
                if ($headingText !== '') {
                    $section = $headingText;
                    if ($tag === 'h3' && $hasClass('lpc') && $parent instanceof DOMElement
                        && preg_match('/(?:^|\s)info-card(?:\s|$)/', $parent->getAttribute('class'))) {
                        $result[] = $this->text('<p><strong><span style="color:#281600">'.e($headingText).'</span></strong></p>');
                        continue;
                    }
                    $content = ['text' => mb_substr($headingText, 0, 1000)];
                    $isSectionHeading = $tag === 'h2' && $parent instanceof DOMElement
                        && $parent->getAttribute('id') === 'content_wrapper';
                    if ($isSectionHeading && preg_match('/(?:^| )(feature[1-9])(?: |$)/', $classes, $feature)
                        && isset($this->featureHeadingIcons[$feature[1]])) {
                        $content['icon_url'] = $this->featureHeadingIcons[$feature[1]];
                        $this->images[$content['icon_url']] = true;
                        $content['heading_style'] = array_replace(HeadingContent::defaults(), [
                            'alignment' => 'left',
                            'background_color' => '#ffffff',
                            'text_color' => '#281600',
                            'show_underline' => false,
                        ]);
                    } elseif ($isSectionHeading && ($this->featureHeadingIcons !== []
                        || self::productPath((string) $this->source) === self::OMAMORI_PATH)
                        && (trim($classes) === '' || $hasClass('text-info'))
                        && (! $node->hasAttribute('style') || preg_match('/^\s*margin-top\s*:\s*\d+px\s*;?\s*$/iD', $node->getAttribute('style')))) {
                        $content['heading_style'] = HeadingContent::sectionBarStyle();
                    } elseif ($hasClass('title-orange')) {
                        $content['heading_style'] = $this->headingPreset ?? array_replace(HeadingContent::defaults(), [
                            'alignment' => 'left',
                            'background_color' => '#f58904',
                            'text_color' => '#ffffff',
                            'show_underline' => false,
                        ]);
                        $this->note('Orange section headings', $this->headingPreset !== null
                            ? 'Imported as Heading using preset simple.'
                            : 'Imported as Heading with an orange background. Preset simple was unavailable.');
                    } elseif ($hasClass('prod-sched-title') || ($tag === 'h3' && $parent instanceof DOMElement
                        && preg_match('/(?:^|\s)prod-sched-info-box(?:\s|$)/', $parent->getAttribute('class')))) {
                        $content['heading_style'] = array_replace(HeadingContent::defaults(), [
                            'alignment' => 'left',
                            'background_color' => '#ffffff',
                            'text_color' => $hasClass('prod-sched-title') ? '#000000' : '#222222',
                            'show_underline' => false,
                        ]);
                    } elseif ($tag === 'h3' && $hasClass('h3-new') && $hasClass('fw-bold')) {
                        $content['heading_style'] = array_replace(HeadingContent::defaults(), [
                            'alignment' => 'left',
                            'background_color' => '#ffffff',
                            'text_color' => '#333333',
                            'underline_color' => '#ffa500',
                            'underline_width' => 4,
                            'underline_style' => 'dotted',
                        ]);
                    }
                    $result[] = $insideColumns && $tag === 'h3' && $hasClass('lpc') && $hasClass('fw-bold')
                        ? $this->text('<p><strong>'.e($headingText).'</strong></p>')
                        : $this->block('heading', $content, ['tag' => 'h'.min(4, (int) $tag[1])]);
                }
                continue;
            }
            if ($tag === 'img' && ($image = $this->image($node))) {
                $result[] = $this->block('image', ['url' => $image['image_url'], 'alt' => $image['alt']]);
                continue;
            }
            if ($tag === 'div' && $node->childElementCount === 2 && $node->firstElementChild->tagName === 'img'
                && $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," camera-left ")]', $node)->length === 1
                && preg_match('/^\s*openSimpleModal\(\s*this\s*,\s*\d+\s*\)\s*;?\s*$/D', $node->firstElementChild->getAttribute('onclick'))
                && ($image = $this->image($node->firstElementChild))) {
                $result[] = $this->swatchBlock(['swatches' => [$image], 'zoom' => true, 'hint' => true], 1, 0);
                continue;
            }
            if ($tag === 'div' && $node->childElementCount === 1 && $this->plain($node) === '') {
                $link = $node->firstElementChild;
                if ($link->tagName === 'a' && $link->childElementCount === 1 && $link->firstElementChild->tagName === 'img'
                    && $this->importedLink($link) !== null) {
                    array_push($result, ...$this->sections($node, $section, $insideAccordion, $insideColumns));
                    continue;
                }
            }
            if ($tag === 'div' && $node->childElementCount === 1 && $node->firstElementChild->tagName === 'img'
                && $this->plain($node) === '' && ($image = $this->image($node->firstElementChild))) {
                $result[] = $this->block('image', ['url' => $image['image_url'], 'alt' => $image['alt']]);
                continue;
            }
            if ($tag === 'a' && ($link = $this->importedLink($node))) {
                $img = $this->xpath->query('./img', $node)->item(0);
                if ($img && ($image = $this->image($img))) {
                    $zoom = $image['zoom_url'];
                    if ($zoom !== '') {
                        $result[] = $this->block('multi_photo', ['photos' => [$image]]);
                    } else {
                        $result[] = $this->block('image', ['url' => $image['image_url'], 'alt' => $image['alt'], 'image_link_url' => $link]);
                    }
                    continue;
                }
                if ($this->plain($node) !== '') {
                    $result[] = $this->block('text_link', ['text' => mb_substr($this->plain($node), 0, 1000), 'url' => $link]);
                    continue;
                }
            }
            if ($tag === 'hr') {
                $result[] = $this->block('divider', []);
                continue;
            }

            if (($hasClass('twitter-tweet') || $hasClass('flex-container')) && ($posts = $this->xPosts($node)) !== null) {
                $result[] = $this->block('x_posts', ['items' => $posts], ['x_columns' => min(3, count($posts))]);
                continue;
            }

            if (preg_match('/(?:^| )(?:tabs?|tab-container|tabbed-content|comparison-slider|product-detail|twitter-tweet)(?: |$)/i', $classes, $match)) {
                $suggestion = match (trim(strtolower($match[0]))) {
                    'product-detail' => LayoutComponentCatalog::forMode()['product_anatomy']['label'],
                    'twitter-tweet' => LayoutComponentCatalog::forMode()['x_posts']['label'],
                    'comparison-slider' => 'an image comparison component',
                    default => 'a tabbed content component',
                };
                $this->note($section ?: trim($match[0]), "Kept in Text. Review or add {$suggestion} for this section.");
                array_push($result, ...$this->fallback($node));
                continue;
            }

            if ($hasClass('d-flex') && ($examples = $this->usageExampleItems($node)) !== null) {
                $title = '';
                $previous = $node->previousElementSibling;
                $last = end($result);
                if ($previous && preg_match('/^h[2-6]$/D', $previous->tagName)
                    && ($last['type'] ?? null) === 'heading'
                    && !isset($last['content']['heading_style'])
                    && $last['content']['text'] === mb_substr($this->plain($previous), 0, 1000)
                    && mb_strlen($last['content']['text']) <= 255) {
                    $title = $last['content']['text'];
                    array_pop($result);
                }
                $block = $this->block('usage_examples', [
                    'title' => $title,
                    'appearance' => 'showcase',
                    'columns' => 3,
                    'items' => $examples,
                ]);
                $label = LayoutComponentCatalog::forMode()[$block['type']]['label'];
                $this->note($title ?: ($section ?: $label), sprintf('Imported as %s (%d items).', $label, count($examples)));
                $result[] = $block;
                continue;
            }

            if (! $insideAccordion && ! $insideColumns && ($hasClass('d-flex') || $hasClass('flex-container') || $hasClass('row'))) {
                $children = iterator_to_array($this->xpath->query('./*', $node));
                if (in_array(count($children), [2, 3], true) && count(array_filter($children, static fn (DOMElement $child): bool =>
                    preg_match('/(?:^|\s)(?:flex-item|col(?:-[a-z0-9-]+)?)(?:\s|$)/i', $child->getAttribute('class')) === 1)) === count($children)) {
                    $columns = array_map(fn (DOMElement $child) => [
                        'width' => intdiv(12, count($children)),
                        'entries' => $this->sections($child, $section, false, true),
                    ], $children);
                    $entries = array_merge(...array_column($columns, 'entries'));
                    if ($hasClass('flex-container') && count($columns) === 3 && $columns[2]['entries'] === []
                        && ($columns[0]['entries'][0]['content']['appearance'] ?? null) === 'carousel'
                        && ($columns[0]['entries'][0]['type'] ?? null) === 'multi_photo'
                        && ($columns[1]['entries'][0]['type'] ?? null) === 'heading') {
                        $columns = array_slice($columns, 0, 2);
                        $columns[0]['width'] = $columns[1]['width'] = 6;
                    }
                    if (in_array('order_marker', array_column($entries, 'type'), true)
                        || in_array([], array_column($columns, 'entries'), true)) {
                        array_push($result, ...$entries);
                    } else {
                        $result[] = ['type' => 'columns', 'columns' => $columns];
                    }
                    continue;
                }
            }
            if (in_array($tag, ['div', 'section', 'article'], true)
                && $this->xpath->query('./div | ./section | ./article | ./details | ./h2 | ./h3 | ./h4 | ./form | ./table | ./swiper-container | ./iframe | ./lite-youtube | ./p', $node)->length) {
                array_push($result, ...$this->sections($node, $section, $insideAccordion, $insideColumns));
            } else {
                array_push($result, ...$this->fallback($node));
            }
        }

        return $result;
    }

    private function faqAccordion(DOMElement $body): ?array
    {
        $questions = $this->xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," quest ")]', $body);
        if ($questions->length === 0 || $questions->length > FaqAccordionContent::MAX_ITEMS) {
            return null;
        }

        $items = [];
        foreach ($questions as $badge) {
            // The last entry can share the list wrapper with the other entries.
            $question = $badge->nextElementSibling;
            $answerBadge = $question?->nextElementSibling;
            $shortAnswer = $answerBadge?->nextElementSibling;
            $details = $shortAnswer?->nextElementSibling;
            if (! $question || ! $answerBadge || ! $shortAnswer || ! $details
                || $this->plain($badge) !== 'Q' || $this->plain($answerBadge) !== 'A'
                || ! $this->xpath->evaluate('contains(concat(" ",normalize-space(@class)," ")," q-detail ")', $question)
                || ! $this->xpath->evaluate('contains(concat(" ",normalize-space(@class)," ")," q-detail ")', $shortAnswer)
                || ! $details->hasAttribute('id')) {
                return null;
            }

            $toggle = $this->xpath->query('.//a[@onclick] | .//button[@aria-controls] | .//a[@href]', $shortAnswer)->item(0);
            $panelId = $details->getAttribute('id');
            if (! $toggle || ! $this->plain($question) || $panelId === ''
                || ($toggle->getAttribute('aria-controls') !== $panelId
                    && $toggle->getAttribute('href') !== '#'.$panelId
                    && ! str_contains($toggle->getAttribute('onclick'), '#'.$panelId."'")
                    && ! str_contains($toggle->getAttribute('onclick'), '#'.$panelId.'"'))) {
                return null;
            }

            $shortCopy = $shortAnswer->cloneNode(true);
            foreach (iterator_to_array($this->xpath->query('.//a | .//button', $shortCopy)) as $link) {
                $link->remove();
            }

            $detailsCopy = $details->cloneNode(true);
            foreach ($this->xpath->query('.//a[@href]', $detailsCopy) as $link) {
                $link->setAttribute('href', $this->absolute($link->getAttribute('href')) ?? '');
            }
            $answerHtml = '';
            foreach ($detailsCopy->childNodes as $child) {
                $answerHtml .= $child->ownerDocument->saveHTML($child);
            }

            $items[] = [
                'question' => $this->plain($question),
                'short_answer' => $this->plain($shortCopy),
                'answer_html' => trim($answerHtml),
            ];
        }

        return $this->block('faq_accordion', ['items' => $items]);
    }

    private function accordionContent(DOMElement $accordion, ?DOMElement $body, string $label): array
    {
        if ($body === null) {
            return $this->sections($accordion, $label, true);
        }

        $entries = [];
        foreach ($accordion->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            if ($child->isSameNode($body)) {
                array_push($entries, ...$this->sections($body, $label, true));
            } elseif ($child->tagName === 'img' && ! $child->hasAttribute('hidden')
                && ! preg_match('/display\s*:\s*none/i', $child->getAttribute('style'))
                && ($image = $this->image($child)) !== null) {
                $entries[] = $this->block('image', ['url' => $image['image_url'], 'alt' => $image['alt']]);
            }
        }

        return $entries;
    }

    private function posterGrid(DOMElement $grid): ?array
    {
        $row = $this->swatchRow($grid, 'poster-item', 2);

        return $row === null ? null : $this->swatchBlock($row, 2, 20);
    }

    private function filteredProductCatalog(DOMElement $filters): ?array
    {
        $grid = $filters->nextElementSibling;
        $banner = null;
        if ($grid?->tagName === 'a' && $grid->childElementCount === 1 && $grid->firstElementChild->tagName === 'img'
            && ($link = $this->absolute($grid->getAttribute('href'))) !== null) {
            $banner = [$grid->firstElementChild, $link];
            $grid = $grid->nextElementSibling;
        }
        while ($grid?->tagName === 'br') {
            $grid = $grid->nextElementSibling;
        }
        $script = $grid?->nextElementSibling;
        if (! $grid || ! preg_match('/(?:^|\s)bulk(?:\s|$)/', $grid->getAttribute('class')) || $script?->tagName !== 'script'
            || ! preg_match('/\b(?:var|const|let)\s+filterMap\s*=\s*\{([^{}]+)\}\s*;/', $script->textContent, $map)) {
            return null;
        }

        // Read only literal filter keys and card codes from the source script.
        preg_match_all('/[\'\"]([a-zA-Z0-9_-]{1,80})[\'\"]\s*:\s*\[((?:\s*[\'\"][a-zA-Z0-9_-]+[\'\"]\s*,?)*\s*)\]/', $map[1], $entries, PREG_SET_ORDER);
        $codesByCategory = [];
        foreach ($entries as [, $key, $values]) {
            preg_match_all('/[\'\"]([a-zA-Z0-9_-]+)[\'\"]/', $values, $codes);
            $codesByCategory[$key] = $codes[1];
        }

        $categories = [];
        $buttons = $this->xpath->query('.//button[@data-filter]', $filters);
        foreach ($buttons as $button) {
            $key = $button->getAttribute('data-filter');
            $name = $this->plain($button);
            if (! isset($codesByCategory[$key]) || $name === '' || isset($categories[$key])) {
                return null;
            }
            $categories[$key] = ['id' => $key, 'name' => mb_substr($name, 0, 100)];
        }

        $cards = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," frame-item ")][@data-code]', $grid);
        if (! $categories || count($categories) > 50 || $cards->length === 0 || $cards->length > 100) {
            return null;
        }

        $items = [];
        $categoryIds = array_column($categories, 'id');
        $sanitizer = new RichTextSanitizer;
        foreach ($cards as $card) {
            $link = $this->xpath->query('./a[@href]', $card)->item(0);
            $heading = $this->xpath->query('./h3 | ./h4', $link ?? $card)->item(0);
            $image = $this->xpath->query('./img', $link ?? $card)->item(0);
            if (! $link || ! $heading || ! $image || ! ($url = $this->absolute($link->getAttribute('href')))
                || ! ($photo = $this->image($image)) || ($title = $this->plain($heading)) === '') {
                return null;
            }

            $details = '';
            foreach ($this->xpath->query('./p | ./div/p', $link) as $paragraph) {
                $copy = $paragraph->cloneNode(true);
                foreach ($this->xpath->query('.//span[contains(concat(" ",normalize-space(@class)," ")," red ")]', $copy) as $price) {
                    $price->setAttribute('style', 'color:#ff0000');
                }
                $details .= $copy->ownerDocument->saveHTML($copy);
            }

            $code = $card->getAttribute('data-code');
            $items[] = [
                'id' => 'product-'.Str::uuid(),
                'title' => mb_substr($title, 0, 255),
                'url' => $url,
                'image_url' => $photo['image_url'],
                'alt' => $photo['alt'],
                'details_html' => $sanitizer->sanitize($details) ?? '',
                'category_ids' => array_values(array_filter($categoryIds, fn ($key) => in_array($code, $codesByCategory[$key], true))),
            ];
        }

        $intro = $this->xpath->query('./p', $filters)->item(0);
        $bannerContent = [];
        if ($banner && ($photo = $this->image($banner[0]))) {
            $bannerContent = [
                'banner_image_url' => $photo['image_url'],
                'banner_alt' => $photo['alt'],
                'banner_url' => $banner[1],
            ];
        }

        return [[
            'description' => $intro ? ($sanitizer->sanitize($intro->ownerDocument->saveHTML($intro)) ?? '') : '',
            'categories' => array_values($categories),
            'items' => $items,
        ] + $bannerContent, $grid];
    }

    private function optionCardRows(DOMElement $first): ?array
    {
        $cards = $this->optionCardRow($first);
        if ($cards === null) return null;

        $last = $first;
        while (count($cards) < 100 && ($next = $last->nextElementSibling)) {
            if ($next->tagName === 'br') $next = $next->nextElementSibling;
            if (! $next || ! preg_match('/(?:^|\s)poster-grid(?:\s|$)/', $next->getAttribute('class'))) break;
            $row = $this->optionCardRow($next);
            if ($row === null) break;
            array_push($cards, ...$row);
            $last = $next;
        }

        return [
            $this->block('product_catalog', [
                'appearance' => 'option_cards',
                'description' => '',
                'columns' => 2,
                'mobile_columns' => 2,
                'items' => $cards,
            ]),
            $last->isSameNode($first) ? null : $last,
        ];
    }

    private function optionCardRow(DOMElement $grid): ?array
    {
        $items = $this->xpath->query('./*', $grid);
        if ($items->length !== 2) return null;

        $cards = [];
        foreach ($items as $item) {
            if (! preg_match('/(?:^|\s)poster-item(?:\s|$)/', $item->getAttribute('class'))) return null;
            $images = $this->xpath->query('.//img', $item);
            $paragraphs = $this->xpath->query('.//p', $item);
            $links = $this->xpath->query('.//a', $item);
            if ($images->length !== 1 || $paragraphs->length !== 2 || $links->length !== 1) return null;

            [$title, $description] = iterator_to_array($paragraphs);
            $link = $links->item(0);
            $image = $images->item(0);
            if (! preg_match('/(?:^|\s)fw-bold(?:\s|$)/', $title->getAttribute('class'))
                || ! preg_match('/^\s*openSimpleModal\(\s*this\s*\)\s*;?\s*$/D', $image->getAttribute('onclick'))) return null;

            $titleText = $this->plain($title);
            $linkText = $this->plain($link);
            $url = $this->absolute($link->getAttribute('href'));
            $photo = $this->image($image);
            $expectedText = $titleText.$this->plain($description).$linkText;
            if ($titleText === '' || $linkText === '' || $url === null || $photo === null
                || str_replace(' ', '', $this->plain($item)) !== str_replace(' ', '', $expectedText)) return null;

            $details = implode('', array_column(array_column($this->fallback($description), 'content'), 'content'));
            $cards[] = [
                'id' => 'option-'.Str::uuid(),
                'title' => mb_substr($titleText, 0, 255),
                'image_url' => $photo['image_url'],
                'alt' => $photo['alt'],
                'url' => $url,
                'details_html' => $details.'<p><a href="'.e($url).'">'.e($linkText).'</a></p>',
                'category_ids' => [],
            ];
        }

        return $cards;
    }

    private function templateDownloadButton(DOMElement $node): ?array
    {
        $anchor = $node;
        if ($node->tagName === 'div' && $node->childElementCount === 1) {
            $anchor = $node->firstElementChild;
            if ($this->plain($node) !== $this->plain($anchor)) return null;
        }
        if ($anchor->tagName !== 'a' || ! $anchor->hasAttribute('download')
            || ! preg_match('/(?:^|\s)btn-a(?:\s|$)/', $anchor->getAttribute('class'))
            || ! preg_match('/(?:^|\s)btn-yellow(?:\s|$)/', $anchor->getAttribute('class'))) return null;

        $label = $this->plain($anchor);
        $link = $this->absolute($anchor->getAttribute('href'));
        if ($label === '' || $link === null) return null;

        $button = array_replace(ButtonGroupContent::appearance(), [
            'id' => 'button-'.Str::uuid(),
            'text' => mb_substr($label, 0, 1000),
            'url' => $link,
            'target' => $anchor->getAttribute('target') === '_blank' ? '_blank' : '_self',
            'link_mode' => 'link',
            'icon' => 'none',
            'text_color' => '#000000',
            'background_color' => '#f79647',
            'border_color' => '#f79647',
            'font_size' => 24,
            'min_height' => 44,
            'padding_y' => 6,
            'underline' => true,
        ]);

        return $this->block('button', array_replace(ButtonGroupContent::defaults(), [
            'columns' => 1,
            'desktop_width' => 80,
            'mobile_width' => 80,
            'items' => [$button],
        ]));
    }

    private function colorSwatchRows(DOMElement $first): ?array
    {
        $columns = $this->xpath->query('./*', $first)->length;
        if ($columns < 2 || $columns > 8) return null;
        $row = $this->swatchRow($first, 'sub-col', $columns);
        if ($row === null || in_array('', array_column($row['swatches'], 'label'), true)) return null;

        $last = $first;
        while (($next = $last->nextElementSibling) && preg_match('/(?:^|\s)main-col(?:\s|$)/', $next->getAttribute('class'))) {
            if (count($row['swatches']) % $columns !== 0) break;
            $nextRow = $this->swatchRow($next, 'sub-col', $columns, allowShortRow: true);
            if ($nextRow === null || count($row['swatches']) + count($nextRow['swatches']) > 50
                || $nextRow['zoom'] !== $row['zoom'] || $nextRow['hint'] !== $row['hint']
                || in_array('', array_column($nextRow['swatches'], 'label'), true)) {
                break;
            }
            array_push($row['swatches'], ...$nextRow['swatches']);
            $last = $next;
        }

        return [$this->swatchBlock($row, $columns, 10), $last->isSameNode($first) ? null : $last];
    }

    private function linkedLightboxPhotoPair(DOMElement $grid, ?string $itemClass): ?array
    {
        $row = $this->swatchRow($grid, $itemClass, 2, linkedZoomHint: true);
        if ($row === null || count($row['swatches']) !== 2) {
            return null;
        }

        $block = $this->swatchBlock($row, 2, 15);
        $block['settings']['swatch_zoom_hint_text'] = $row['hint_text'];

        return $block;
    }

    private function photoPair(DOMElement $grid): ?array
    {
        $row = $this->swatchRow($grid, 'flex-item', 2);
        $images = $this->xpath->query('./*/img[@width]', $grid);
        if ($row === null || ! $row['zoom'] || count($row['swatches']) !== 2 || $images->length !== 2) {
            return null;
        }

        $width = filter_var($images->item(0)->getAttribute('width'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 48, 'max_range' => 600],
        ]);
        if ($width === false || (int) $images->item(1)->getAttribute('width') !== $width) {
            return null;
        }

        $hint = $this->xpath->query('./*/small[contains(concat(" ",normalize-space(@class)," ")," note ")]', $grid);
        $hintText = $hint->length === 2 ? $this->plain($hint->item(0)) : '';
        if ($hintText === '' || $hintText !== $this->plain($hint->item(1))) {
            return null;
        }

        $gap = preg_match('/(?:^|;)\s*gap\s*:\s*(\d+)px\s*(?:;|$)/i', $grid->getAttribute('style'), $match)
            ? min(48, (int) $match[1]) : 10;
        $block = $this->swatchBlock($row, 2, $gap);
        $block['settings'] += [
            'swatch_width' => $width,
            'swatch_limit_column_width' => true,
            'swatch_zoom_hint_text' => mb_substr($hintText, 0, 100),
        ];

        return $block;
    }

    private function singleSlidePhotoPair(DOMElement $grid): ?array
    {
        if ($this->xpath->query('./*/swiper-container/swiper-slide/img', $grid)->length !== 2) {
            return null;
        }

        $row = $this->swatchRow($grid, 'flex-item', 2);
        if ($row === null || ! $row['zoom'] || ! $row['hint'] || count($row['swatches']) !== 2
            || in_array('', array_column($row['swatches'], 'label'), true)) {
            return null;
        }

        $block = $this->swatchBlock($row, 2, 15, mobileColumns: 1);
        $block['settings'] += ['swatch_width' => 600, 'swatch_limit_column_width' => true];

        return $block;
    }

    private function styledSwatchGrid(DOMElement $grid, bool $isLuggageColorGrid): ?array
    {
        if ($isLuggageColorGrid) {
            $row = $this->swatchRow($grid, 'luggage-color-item', 50, allowShortRow: true);

            return $row === null ? null : $this->swatchBlock($row, 5, 12, mobileColumns: 3);
        }

        $style = $grid->getAttribute('style');
        if (! preg_match('/(?:^|;)\s*display\s*:\s*grid\s*(?:;|$)/i', $style)
            || ! preg_match('/(?:^|;)\s*grid-template-columns\s*:\s*repeat\(\s*([2-8])\s*,\s*(?:1fr|minmax\(\s*0\s*,\s*1fr\s*\))\s*\)\s*(?:;|$)/i', $style, $match)) {
            return null;
        }

        $columns = (int) $match[1];
        $row = $this->swatchRow($grid, null, 50, allowShortRow: true);
        if ($row === null || count($row['swatches']) < 2 || in_array('', array_column($row['swatches'], 'label'), true)) {
            return null;
        }

        $gap = preg_match('/(?:^|;)\s*gap\s*:\s*(\d+)px\s*(?:;|$)/i', $style, $match) ? min(48, (int) $match[1]) : 10;

        return $this->swatchBlock($row, $columns, $gap);
    }

    private function swatchRow(DOMElement $grid, ?string $itemClass, int $columns, bool $allowShortRow = false, bool $linkedZoomHint = false): ?array
    {
        $items = $this->xpath->query('./*', $grid);
        if ($items->length > $columns || (! $allowShortRow && $items->length !== $columns)) return null;

        $swatches = [];
        $zoomable = [];
        $hasZoomHint = false;
        $linkedHintText = null;
        foreach ($items as $item) {
            if ($itemClass !== null && ! in_array($itemClass, preg_split('/\s+/', trim($item->getAttribute('class'))), true)) return null;
            $images = $this->xpath->query('.//img', $item);
            if ($images->length === 0 && $this->plain($item) === '') continue;
            if ($images->length !== 1 || $this->xpath->query('.//button | .//input | .//select', $item)->length) return null;

            $image = $images->item(0);
            $links = $this->xpath->query('.//a', $item);
            $link = $item->tagName === 'a' ? $item : $links->item(0);
            $zoomHintLink = null;
            if ($linkedZoomHint) {
                $zoomHintLink = $links->item(1);
                $zoomUrl = $link ? $this->absolute($link->getAttribute('href')) : null;
                $text = $zoomHintLink ? $this->plain($zoomHintLink) : '';
                if (! $zoomHintLink || ! $zoomUrl || ! $zoomHintLink->hasAttribute('data-lightbox')
                    || ! preg_match('/^(?:📷\x{FE0F}?\s*)?クリック\s*(?:して|すると)\s*拡大(?:します)?$/u', $text)
                    || $this->absolute($zoomHintLink->getAttribute('href')) !== $zoomUrl
                    || ($linkedHintText !== null && $linkedHintText !== $text)) {
                    return null;
                }
                $linkedHintText = $text;
            }
            $allowedLinks = $item->tagName === 'a' ? 0 : ($zoomHintLink ? 2 : 1);
            if ($links->length > $allowedLinks
                || ($link && (! $link->hasAttribute('data-lightbox')
                    || ! $this->xpath->query('ancestor::a[1]', $image)->item(0)?->isSameNode($link)))) {
                return null;
            }

            $photo = $this->image($image, $link);
            if ($photo === null) return null;
            $lightbox = $link !== null;
            if ($lightbox && $photo['zoom_url'] === '') return null;

            $hint = $this->xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," camera-left ") or (self::p and contains(., "クリックすると拡大します")) or (self::small and contains(concat(" ",normalize-space(@class)," ")," note ") and contains(., "クリックして拡大"))]', $item);
            if ($hint->length > 1) return null;
            $hintText = $zoomHintLink ? $linkedHintText : ($hint->length ? $this->plain($hint->item(0)) : '');
            $labelText = $this->plain($item);
            if ($hintText !== '') {
                if (! str_ends_with($labelText, $hintText)) return null;
                $labelText = trim(substr($labelText, 0, -strlen($hintText)));
            }
            if (mb_strlen($labelText) > 32 || $this->xpath->query('.//h2 | .//h3 | .//h4 | (.//p[not(contains(., "クリック") and contains(., "拡大"))])[2]', $item)->length) return null;
            $swatch = ['image_url' => $photo['image_url'], 'alt' => $photo['alt'], 'label' => $labelText];
            if ($lightbox && $photo['zoom_url'] !== $photo['image_url']) {
                $swatch['zoom_url'] = $photo['zoom_url'];
            }
            $swatches[] = $swatch;
            $zoomable[] = $lightbox || (bool) preg_match('/^\s*openSimpleModal2?\(\s*this\s*\)\s*;?\s*$/D', $image->getAttribute('onclick'));
            $hasZoomHint = $hasZoomHint || $hintText !== '';
        }
        if (! $swatches || count(array_unique($zoomable)) > 1) return null;

        return ['swatches' => $swatches, 'zoom' => $zoomable[0], 'hint' => $hasZoomHint, 'hint_text' => $linkedHintText];
    }

    private function swatchBlock(array $row, int $columns, int $gap, ?int $mobileColumns = null): array
    {
        return $this->block('image_swatches', ['swatches' => $row['swatches']], [
            'swatch_columns' => $columns,
            'swatch_mobile_columns' => $mobileColumns ?? min(4, $columns),
            'swatch_gap' => $gap,
            'swatch_label_position' => 'top',
            'swatch_open_modal' => $row['zoom'],
            'swatch_show_zoom_hint' => $row['hint'],
        ]);
    }

    private function productHero(DOMElement $row): ?array
    {
        $children = $this->xpath->query('./*', $row);
        $fullWidth = $children->length >= 3
            && $this->xpath->query('.//*[@id="pdp-v2-js-strip"]', $children->item(0))->length > 0
            && $this->xpath->query('.//*[@id="pdp-v2-js-grid-pc"]', $children->item(2))->length > 0;
        if ($fullWidth) {
            foreach (array_slice(iterator_to_array($children), 3) as $extra) {
                if ($this->plain($extra) !== '' || $this->xpath->query('.//img | .//video | .//iframe | .//a | .//button | .//input', $extra)->length) {
                    return null;
                }
            }
            $gallery = $children->item(0);
            $details = $children->item(1);
        } else {
            if ($children->length !== 2) return null;
            $gallery = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," product-gallery ")]', $row)->item(0);
            $details = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," product-details ")]', $row)->item(0);
        }
        if (! $gallery || ! $details) return null;

        $images = [];
        foreach ($this->xpath->query('.//img', $gallery) as $img) {
            $photo = $this->image($img);
            if ($photo) $images[$photo['image_url']] = $photo['alt'];
        }
        if (! $images && $this->xpath->query('.//*[@id="pdp-v2-js-strip"]', $gallery)->length) {
            foreach ($this->xpath->query('//script[contains(text(),"pdp-v2-js-strip")]') as $script) {
                // Read static image strings without running the source script.
                if (! preg_match('~\b(?:const|let|var)\s+imageList\s*=\s*\[([^\]]{1,30000})\]~', $script->textContent, $list)) continue;
                $itemList = preg_replace('~^\h*//[^\r\n]*~m', '', $list[1]);
                preg_match_all('~\{([^{}]{1,2000})\}~', $itemList, $items);
                foreach (array_slice($items[1], 0, 50) as $item) {
                    if (! preg_match('~\bsrc\s*:\s*(["\'])([^"\'\\\\]+)\1~', $item, $src)) continue;
                    $url = $this->absolute($src[2]);
                    if ($url === null) continue;
                    preg_match('~\balt\s*:\s*(["\'])([^"\'\\\\]*)\1~', $item, $alt);
                    $images[$url] = mb_substr($alt[2] ?? '', 0, 500);
                    $this->images[$url] = true;
                }
                break;
            }
        }
        if (! $images) return null;
        $copy = $this->productHeroDetails($details);
        if (! $copy) return null;

        $galleryBlocks = [$this->block('gallery', [
            'images' => array_keys($images),
            'image_alts' => array_values($images),
            'columns' => $fullWidth ? 4 : 2,
            'thumbnail_layout' => $fullWidth ? 'full_width' : 'in_column',
        ])];
        $orderButton = $this->productGalleryOrderButton($gallery);
        if ($orderButton !== null) $galleryBlocks[] = $orderButton;

        return ['type' => 'columns', 'columns' => [
            ['width' => 6, 'entries' => $galleryBlocks],
            ['width' => 6, 'entries' => $copy],
        ]];
    }

    private function productGalleryOrderButton(DOMElement $gallery): ?array
    {
        $actions = $this->xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," action-buttons ")]/*[self::button or self::a]', $gallery);
        foreach ($actions as $action) {
            $label = $this->plain($action);
            if (preg_replace('/\s+/u', '', $label) !== 'この商品を見積・注文する' || $action->hasAttribute('hidden')) continue;

            if (! in_array($action->getAttribute('href'), ['#est-content', '#order-form'], true)
                && ! preg_match('/^\s*GotoDiv\(\s*1\s*\)\s*;?\s*$/D', $action->getAttribute('onclick'))) {
                continue;
            }

            $button = array_replace(ButtonGroupContent::appearance(), [
                'id' => 'button-'.Str::uuid(),
                'text' => $label,
                'url' => '#order-form',
                'target' => '_self',
                'link_mode' => 'link',
                'icon' => 'cart',
                'icon_size' => 22,
                'font_size' => 16,
                'border_radius' => 4,
            ]);
            if (preg_match('/(?:^|;)\s*background-color\s*:\s*(#[0-9a-f]{6})\b/i', $action->getAttribute('style'), $color)) {
                $button['background_color'] = $button['border_color'] = strtolower($color[1]);
            }

            return $this->block('button', array_replace(ButtonGroupContent::defaults(), [
                'columns' => 1,
                'items' => [$button],
            ]));
        }

        return null;
    }

    private function productHeroDetails(DOMElement $details): array
    {
        $details = $details->cloneNode(true);
        $table = $this->xpath->query('./table[1]', $details)->item(0);
        $title = $table?->previousElementSibling;
        $entries = [];
        if ($table && $title && str_contains($this->plain($title), '製作単価目安')) {
            $rows = $this->xpath->query('./thead/tr | ./tbody/tr | ./tr', $table);
            $columns = [];
            if ($rows->length === 2) {
                $labels = $this->xpath->query('./th', $rows->item(0));
                $cells = $this->xpath->query('./td', $rows->item(1));
                if ($labels->length === $cells->length && $cells->length <= 12) {
                    foreach ($cells as $index => $cell) {
                        $amount = $this->xpath->query('./b | ./strong', $cell)->item(0);
                        if (! $amount || $this->plain($amount) === '' || $this->plain($labels->item($index)) === '') {
                            $columns = [];
                            break;
                        }
                        $note = $this->xpath->query('./span[last()]', $cell)->item(0);
                        $suffix = '';
                        for ($part = $amount->nextSibling; $part && $part->nodeName !== 'br'; $part = $part->nextSibling) {
                            $suffix .= $part->textContent;
                        }
                        $columns[] = [
                            'quantity' => mb_substr($this->plain($labels->item($index)), 0, 100),
                            'price' => mb_substr($this->plain($amount), 0, 100),
                            'suffix' => mb_substr(trim($suffix), 0, 100),
                            'secondary_price' => $note ? mb_substr($this->plain($note), 0, 100) : '',
                        ];
                    }
                }
            }
            if ($columns) {
                $content = ['price_table_enabled' => true, 'price_table_title' => $this->plain($title), 'price_table_columns' => $columns];
                $shipping = $table->nextElementSibling;
                if ($shipping && $this->xpath->query('.//*[@id="date_create2x1"]', $shipping)->length) {
                    $content['import_normal_shipping'] = true;
                    $note = $shipping->nextElementSibling;
                    if ($note && str_starts_with($this->plain($note), '※出荷目安')) {
                        $content['shipping_note'] = implode('', array_column(array_column($this->fallback($note), 'content'), 'content'));
                        $content['shipping_note_format'] = 'html';
                        $note->remove();
                    }
                    $shipping->remove();
                }
                $title->remove();
                $table->remove();
                $promo = $this->xpath->query('./h2[contains(concat(" ",normalize-space(@class)," ")," promo-title ")]', $details)->item(0);
                if ($promo) {
                    $content['highlight_title'] = mb_substr($this->plain($promo), 0, 255);
                    if (preg_match('/(?:^|;)\s*color\s*:\s*(#[0-9a-f]{6})\b/i', $promo->getAttribute('style'), $color)) {
                        $content['highlight_title_color'] = $color[1];
                    }
                    $promo->remove();
                }
                $entries[] = $this->block('product_details', $content);
            }
        }

        return [...$entries, ...$this->sections($details, '', false, true)];
    }

    private function isDiorama(): bool
    {
        return self::productPath((string) $this->source) === self::DIORAMA_PATH;
    }

    private function importedLink(DOMElement $link): ?string
    {
        if ($this->isDiorama() && preg_match('/^\s*GotoDiv\(\s*([2367])\s*\)\s*;?\s*$/D', $link->getAttribute('onclick'), $match)) {
            return '#'.self::DIORAMA_SECTION_LINKS[(int) $match[1]];
        }

        return $this->absolute($link->getAttribute('href'));
    }

    private function dioramaInfoCard(DOMElement $node): ?array
    {
        $heading = $this->xpath->query('./h3', $node)->item(0);
        $description = $this->xpath->query('./p', $node)->item(0);
        $imageLink = $this->xpath->query('./a[img]', $node)->item(0);
        $detailLink = $this->xpath->query('./div/a', $node)->item(0);
        if (! $heading || ! $description || ! $imageLink || ! $detailLink
            || ! ($image = $this->image($imageLink->getElementsByTagName('img')->item(0)))) {
            return null;
        }

        return $this->block('info_card', [
            'title' => $this->plain($heading),
            'image_url' => $image['image_url'],
            'image_link_url' => $this->importedLink($imageLink) ?? '',
            'description' => $this->plain($description),
            'link_text' => $this->plain($detailLink),
            'link_url' => $this->importedLink($detailLink) ?? '',
        ]);
    }

    private function relatedBlogs(DOMElement $row): ?array
    {
        $articles = [];
        $lastRow = null;
        while ($row && count($articles) < 20 && preg_match('/(?:^|\s)d-flex(?:\s|$)/', $row->getAttribute('class'))) {
            $links = $this->xpath->query('./div/a[@href]', $row);
            if ($row->childElementCount !== 2 || $links->length !== 2 || $this->xpath->query('.//a', $row)->length !== 2) {
                break;
            }
            [$thumbnailLink, $titleLink] = iterator_to_array($links);
            $url = $this->absolute($titleLink->getAttribute('href'));
            $title = $this->plain($titleLink);
            $image = $this->xpath->query('./img', $thumbnailLink)->item(0);
            if (! $url || strlen($url) > 2000 || parse_url($url, PHP_URL_HOST) !== $this->source->getHost()
                || ! preg_match('~^/(?:blog-content|lp)/[a-z0-9_-]+(?:\.php)?/?$~iD', parse_url($url, PHP_URL_PATH) ?? '')
                || $url !== $this->absolute($thumbnailLink->getAttribute('href'))
                || $title === '' || ! $image || ! ($photo = $this->image($image))) {
                break;
            }
            $articles[] = ['url' => $url, 'title' => mb_substr($title, 0, 1000), 'image_url' => $photo['image_url'], 'underline' => false];
            $lastRow = $row;
            $row = $row->nextElementSibling;
            while ($row?->tagName === 'div' && $row->childElementCount === 0 && trim($this->plain($row), " \n\r\t\v\x00\u{00A0}") === '') {
                $lastRow = $row;
                $row = $row->nextElementSibling;
            }
        }

        return $articles ? [$articles, $lastRow] : null;
    }

    private function xPosts(DOMElement $node): ?array
    {
        $quotes = $node->tagName === 'blockquote' ? [$node] : iterator_to_array($this->xpath->query(
            './div[count(*[not(self::script)])=1]/blockquote[contains(concat(" ",normalize-space(@class)," ")," twitter-tweet ")]',
            $node
        ));
        if ($quotes === [] || count($quotes) > 50
            || ($node->tagName !== 'blockquote' && count($quotes) !== $node->childElementCount)) {
            return null;
        }

        $posts = [];
        foreach ($quotes as $quote) {
            $link = $this->xpath->query('./a[@href][last()]', $quote)->item(0);
            $url = $link ? $this->absolute($link->getAttribute('href')) : null;
            if (! $url || ! ($post = XPostsContent::post($url))) {
                return null;
            }
            $paragraphs = [];
            foreach ($this->xpath->query('./p', $quote) as $paragraph) {
                $copy = $paragraph->cloneNode(true);
                foreach (iterator_to_array($copy->getElementsByTagName('br')) as $break) {
                    $break->parentNode->replaceChild($copy->ownerDocument->createTextNode("\n"), $break);
                }
                $paragraphs[] = trim($copy->textContent);
            }
            $posts[] = [
                'id' => 'post-'.Str::uuid(),
                'url' => $post['url'],
                'excerpt' => mb_substr(implode("\n\n", $paragraphs), 0, 5000),
            ];
        }

        return $posts;
    }

    private function productReviews(DOMElement $wrapper): ?array
    {
        $cards = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," reviews_area ")]', $wrapper);
        if ($cards->length === 0 || $cards->length !== $wrapper->childElementCount) {
            return null;
        }

        $productTypes = [];
        foreach ($cards as $card) {
            $type = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," reviews_box ")]'
                .'/p[contains(concat(" ",normalize-space(@class)," ")," star ")]'
                .'/span[contains(concat(" ",normalize-space(@class)," ")," product_type ")]', $card)->item(0);
            if (! $type) {
                return null;
            }
            $value = $this->plain($type);
            if ($value !== '' && $value !== '-') {
                $productTypes[$value] = true;
            }
        }
        if (count($productTypes) !== 1) {
            return null;
        }
        $productType = (string) array_key_first($productTypes);
        if (mb_strlen($productType) > 100) {
            return null;
        }

        $more = $wrapper->nextElementSibling;
        $moreLink = $more?->childElementCount === 1 ? $more->firstElementChild : null;
        $href = $moreLink?->tagName === 'a' ? $this->absolute($moreLink->getAttribute('href')) : null;
        $isReviewIndex = $href && rtrim(parse_url($href, PHP_URL_PATH) ?? '', '/') === '/reviews'
            && in_array(parse_url($href, PHP_URL_HOST), [$this->source->getHost(), 'hotmobily.jp', 'www.hotmobily.jp'], true);

        return [$productType, $isReviewIndex ? $more : null];
    }

    private function attachmentGallery(DOMElement $wrapper, bool $insideAccordion): ?array
    {
        $rows = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," swiper-container ")]/div[contains(concat(" ",normalize-space(@class)," ")," row ")]', $wrapper);
        if ($rows->length !== 1) {
            return null;
        }

        $cards = $this->xpath->query('./*', $rows->item(0));
        if ($cards->length < 1 || $cards->length > 100) {
            return null;
        }

        $items = [];
        $zoomLabel = '';
        foreach ($cards as $card) {
            $photo = $this->xpath->query('./a[starts-with(@data-lightbox,"img-part-set-")]/img', $card)->item(0);
            $prices = $this->xpath->query('./div', $card);
            if (! $photo || $prices->length < 1 || $prices->length > 2 || ! ($image = $this->image($photo))) {
                return null;
            }

            $link = $photo->parentNode;
            $caption = trim(html_entity_decode(strip_tags($link->getAttribute('data-title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            preg_match('/^【([^】]+)】\s*(.*)$/us', $caption, $details);
            $zoomLink = $this->xpath->query('./a[starts-with(@data-lightbox,"img-part-set-") and not(img)]', $card)->item(0);
            if ($zoomLabel === '' && $zoomLink) {
                $zoomLabel = $this->plain($zoomLink);
            }

            $items[] = $image + [
                'id' => 'attachment-'.Str::uuid(),
                'title' => mb_substr($details[1] ?? $caption, 0, 255),
                'description' => mb_substr($details[2] ?? '', 0, 5000),
                'price' => mb_substr($this->plain($prices->item(0)), 0, 100),
                'secondary_price' => $prices->length === 2 ? mb_substr($this->plain($prices->item(1)), 0, 100) : '',
            ];
        }

        $hasExpander = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," read-more1 ")]', $wrapper)->length > 0;

        return array_replace(AttachmentGalleryContent::defaults(), [
            'title' => '',
            'description' => '',
            'display_mode' => $hasExpander ? 'height' : 'all',
            ...($insideAccordion ? ['collapsed_height' => 325] : []),
            'zoom_label' => mb_substr($zoomLabel, 0, 255),
            'items' => $items,
        ]);
    }

    private function untaggedGalleryShowcase(DOMElement $wrapper): ?array
    {
        $cards = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," swiper-container ")]'
            .'/div[contains(concat(" ",normalize-space(@class)," ")," swiper-bt ")]'
            .'/div[contains(concat(" ",normalize-space(@class)," ")," swiper-slide ")]', $wrapper);
        if ($cards->length === 0 || $cards->length > 200) {
            return null;
        }

        $items = [];
        $zoomLabel = '';
        foreach ($cards as $card) {
            $title = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," prodate ")]', $card)->item(0);
            $lead = $this->xpath->query('./a[@data-lightbox][img]', $card)->item(0);
            $label = $lead ? $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," camera-left ")]', $lead)->item(0) : null;
            $image = $lead?->getElementsByTagName('img')->item(0);
            $url = $image ? $this->absolute($image->getAttribute('data-src') ?: $image->getAttribute('data-lazy-src') ?: $image->getAttribute('src')) : null;
            if (! $title || ! $label || ! $url || strlen($url) > 2000 || ! filter_var($url, FILTER_VALIDATE_URL)) {
                return null;
            }

            $zoomUrls = [];
            $group = $lead->getAttribute('data-lightbox');
            foreach ($this->xpath->query('./a[@data-lightbox]', $card) as $link) {
                $zoom = $this->absolute($link->getAttribute('href'));
                if ($link->getAttribute('data-lightbox') !== $group || ! $zoom || strlen($zoom) > 2000
                    || ! filter_var($zoom, FILTER_VALIDATE_URL)
                    || ! preg_match('~\.(?:avif|gif|jpe?g|png|webp)$~iD', parse_url($zoom, PHP_URL_PATH) ?? '')) {
                    continue;
                }
                $zoomUrls[] = $zoom;
            }
            $items[] = [
                'key' => 'upload-'.Str::uuid(),
                'source' => 'upload',
                'title' => mb_substr($this->plain($title), 0, 255),
                'image_url' => $url,
                'zoom_urls' => array_slice(array_values(array_unique($zoomUrls)), 0, 20),
            ];
            $zoomLabel = $zoomLabel ?: $this->plain($label);
        }

        foreach ($items as $item) {
            foreach ([$item['image_url'], ...$item['zoom_urls']] as $url) {
                $this->images[$url] = true;
            }
        }

        return array_replace(GalleryShowcaseContent::defaults(), [
            'show_tags' => false,
            'show_more' => false,
            'zoom_label' => mb_substr($zoomLabel, 0, 255),
            'items' => $items,
        ]);
    }

    private function galleryShowcase(DOMElement $tagMenu): ?array
    {
        $tagLink = $this->xpath->query('./a[@href]', $tagMenu)->item(0);
        $grid = $tagMenu->nextElementSibling;
        $sourceUrl = $tagLink ? $this->absolute($tagLink->getAttribute('href')) : null;
        if (! $sourceUrl || parse_url($sourceUrl, PHP_URL_HOST) !== $this->source->getHost()
            || ! preg_match('~^/gallery/([a-z0-9_-]+)/?$~iD', parse_url($sourceUrl, PHP_URL_PATH) ?? '', $match)
            || ! $grid || ! preg_match('/(?:^|\s)ex-row(?:\s|$)/', $grid->getAttribute('class'))) {
            return null;
        }
        $cards = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," gall_pro ")]'
            .'/div[contains(concat(" ",normalize-space(@class)," ")," gallbox ")]', $grid);
        if ($cards->length === 0 || $cards->length > 200) {
            return null;
        }

        $items = [];
        foreach ($cards as $card) {
            $image = $this->xpath->query('./a[@data-lightbox]/img', $card)->item(0);
            $url = $image ? $this->absolute($image->getAttribute('data-src') ?: $image->getAttribute('src')) : null;
            if ($url === null || strlen($url) > 2000 || ! filter_var($url, FILTER_VALIDATE_URL)) {
                return null;
            }
            $title = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," prodate ")]', $card)->item(0);
            $items[] = ['image_url' => $url, 'title' => $title ? mb_substr($this->plain($title), 0, 255) : ''];
        }

        $page = GalleryPage::active()->where('public_slug', $match[1])->first();
        // Match the same photo even when the gallery catalog uses the JPEG copy.
        $imagePath = static fn (string $url) => parse_url($url, PHP_URL_PATH) ?? '';
        $imageStem = static fn (string $path) => preg_replace('~\.(?:webp|jpe?g|png)$~iD', '', $path);
        $choices = collect($page ? app(GalleryItems::class)->choices($page) : [])
            ->groupBy(fn (array $item) => $imageStem($imagePath($item['image_url'])));
        $usedKeys = [];
        foreach ($items as &$item) {
            $path = $imagePath($item['image_url']);
            $matches = $choices->get($imageStem($path), collect());
            $choice = $matches->first(fn (array $choice) => $imagePath($choice['image_url']) === $path)
                ?? ($matches->count() === 1 ? $matches->first() : null);
            if ($choice && ! isset($usedKeys[$choice['key']])) {
                $usedKeys[$choice['key']] = true;
                $item = ['key' => $choice['key'], 'title' => $item['title']];
            } else {
                $this->images[$item['image_url']] = true;
                $item += ['key' => 'upload-'.Str::uuid(), 'source' => 'upload'];
            }
        }
        unset($item);

        $moreLink = $this->xpath->query('./div[not(contains(concat(" ",normalize-space(@class)," ")," gall_pro "))]//a[@href]', $grid)->item(0);
        $zoomLabel = $this->xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," camera-left ")]', $cards->item(0))->item(0);
        $content = array_replace(GalleryShowcaseContent::defaults(), [
            'gallery_page_id' => $page?->id,
            'items' => $items,
            'show_more' => $moreLink !== null,
        ]);
        if ($moreLink && $this->plain($moreLink) !== '') {
            $content['more_label'] = mb_substr($this->plain($moreLink), 0, 255);
        }
        if ($zoomLabel && $this->plain($zoomLabel) !== '') {
            $content['zoom_label'] = mb_substr($this->plain($zoomLabel), 0, 255);
        }

        return [$content, $grid, $moreLink];
    }

    private function productFeatureCards(DOMElement $wrapper): ?array
    {
        if ($wrapper->childElementCount < 2) {
            return null;
        }

        $items = [];
        foreach ($this->xpath->query('./*', $wrapper) as $card) {
            $link = $this->xpath->query('./a[@href][img]', $card)->item(0);
            $badge = $this->xpath->query('./div/p[contains(concat(" ",normalize-space(@class)," ")," prodate ")]', $card)->item(0);
            $title = $badge?->nextElementSibling;
            $description = $this->xpath->query('./div/p[contains(concat(" ",normalize-space(@class)," ")," new-textz ")]', $card)->item(0);
            $url = $link ? $this->absolute($link->getAttribute('href')) : null;
            if ($card->childElementCount !== 2 || ! $url || strlen($url) > 2048 || $title?->tagName !== 'span'
                || ! $description || $description->parentNode->childElementCount !== 3) {
                return null;
            }
            $image = $this->image($link->getElementsByTagName('img')->item(0), $link);
            if (! $image) {
                return null;
            }
            $items[] = [
                'title' => mb_substr($this->plain($title), 0, 255),
                'label' => mb_substr($this->plain($badge), 0, 80),
                'image_url' => $image['image_url'],
                'alt' => $image['alt'],
                'link_url' => $url,
                'description' => $description->ownerDocument->saveHTML($description),
            ];
        }

        return $items;
    }

    private function productFeatures(DOMElement $heading): ?array
    {
        $items = [];
        $lastBody = null;
        $numberImages = [];
        while ($heading && preg_match('/(?:^|\s)(feature[1-9][0-9]*)(?:\s|$)/', $heading->getAttribute('class'), $match)
            && strtolower($heading->tagName) === 'h3') {
            $body = $heading->nextElementSibling;
            if (! $body || ! preg_match('/(?:^|\s)d-flex(?:\s|$)/', $body->getAttribute('class'))) {
                break;
            }
            $columns = $this->xpath->query('./div[contains(concat(" ",normalize-space(@class)," ")," flex-item ")]', $body);
            $title = $this->plain($heading);
            if ($title === '' || $columns->length !== 2 || $body->childElementCount !== 2) {
                break;
            }
            $imageColumn = $columns->item(0);
            $description = $columns->item(1);
            $image = $this->xpath->query('./img', $imageColumn)->item(0);
            if (! $image || $imageColumn->childElementCount !== 1 || $this->plain($imageColumn) !== ''
                || $this->plain($description) === '' || ! ($photo = $this->image($image))) {
                break;
            }

            if (! $items) {
                // The source page sets the number artwork as an inline stylesheet background.
                foreach ($this->xpath->query('//style') as $style) {
                    preg_match_all('~\.((?:feature)[1-9][0-9]*)\s*\{[^{}]*\bbackground(?:-image)?\s*:[^;{}]*?\burl\(\s*[\'"]?([^\'"\s)]+)[\'"]?\s*\)~i', $style->textContent, $matches, PREG_SET_ORDER);
                    foreach ($matches as [, $class, $url]) {
                        $numberImages[$class] = $this->absolute($url);
                    }
                }
            }
            $numberImage = $numberImages[$match[1]] ?? '';
            if ($numberImage !== '') {
                $this->images[$numberImage] = true;
            }
            $descriptionHtml = implode('', array_column(array_column($this->fallback($description), 'content'), 'content'));
            $items[] = [
                'title' => mb_substr($title, 0, 255),
                'image_url' => $photo['image_url'],
                'alt' => $photo['alt'],
                'number_image_url' => $numberImage,
                'description' => mb_strlen($descriptionHtml) <= 50000 ? $descriptionHtml : e(mb_substr($this->plain($description), 0, 8000)),
            ];
            $lastBody = $body;
            $heading = $body->nextElementSibling;
        }

        return $items ? [$items, $lastBody] : null;
    }

    private function standaloneOrderButtons(DOMElement $node): ?array
    {
        $anchors = $this->xpath->query('.//a', $node);
        if ($anchors->length !== 2 || $node->childElementCount !== 2) {
            return null;
        }
        $buttons = [];
        foreach (['ord-btn' => ['ご注文', 'cart', '#ff9900'], 'est-btn' => ['見積書作成', 'none', '#293b4c']] as $class => [$label, $icon, $color]) {
            $anchor = $this->xpath->query('.//a[@href="#est-content" and contains(concat(" ",normalize-space(@class)," ")," '.$class.' ")]', $node)->item(0);
            if (! $anchor || $this->plain($anchor) !== $label) {
                return null;
            }
            $buttons[] = array_replace(ButtonGroupContent::appearance(), [
                'id' => 'button-'.Str::uuid(),
                'text' => $label,
                'url' => '#order-form',
                'target' => '_self',
                'link_mode' => 'link',
                'icon' => $icon,
                'background_color' => $color,
                'border_color' => $color,
            ]);
        }

        return $this->block('button', array_replace(ButtonGroupContent::defaults(), ['columns' => 2, 'items' => $buttons]));
    }

    private function dioramaPriceMatrix(DOMElement $controls): ?array
    {
        $groupHeading = $this->xpath->query('./h3', $controls)->item(0);
        $heading = $this->xpath->query('following-sibling::*[not(self::br)][1][self::h3]', $controls)->item(0);
        $wrapper = $heading?->nextElementSibling;
        $labels = $wrapper ? $this->xpath->query('./table[@id="table-price"]/thead/tr/*[position()>1]', $wrapper) : null;
        if (! $groupHeading || ! $labels || $labels->length !== count(self::DIORAMA_PRICE_SIZES)) {
            return null;
        }

        $options = [];
        $variants = [];
        $default = null;
        foreach ($this->xpath->query('.//label[input[@type="radio"][@name="prc_screen"]]', $controls) as $label) {
            $input = $this->xpath->query('./input[@name="prc_screen"]', $label)->item(0);
            $screen = $input->getAttribute('value');
            if (! in_array($screen, ['1', '2'], true) || isset($options[$screen])) {
                return null;
            }
            $id = 'screen-'.$screen;
            $options[$screen] = ['id' => $id, 'label' => $this->plain($label)];
            if ($input->hasAttribute('checked')) {
                $default = $id;
            }
            if ($rows = $this->dioramaPrices[$id] ?? []) {
                $variants[] = ['selections' => ['screen' => $id], 'rows' => $rows];
            }
        }
        if (count($options) !== 2) {
            return null;
        }

        $sizes = [];
        foreach ($labels as $index => $label) {
            $sizes[] = ['id' => self::DIORAMA_PRICE_SIZES[$index], 'label' => $this->plain($label)];
        }
        if (count($variants) !== 2) {
            $this->note($this->plain($heading), sprintf('Imported %d of 2 source price combinations. Set the remaining prices in Price Matrix.', count($variants)));
        }

        return [$this->block('price_matrix', [
            'title' => '',
            'table_title' => $this->plain($heading),
            'tax_display' => 'both_yen',
            'option_groups' => [[
                'id' => 'screen', 'label' => $this->plain($groupHeading), 'options' => array_values($options),
                'default_option' => $default, 'display_type' => 'vertical',
            ]],
            'sizes' => $sizes,
            'variants' => $variants,
        ]), $wrapper];
    }

    private function omamoriPriceMatrix(DOMElement $heading): ?array
    {
        if ($this->plain($heading) !== '価格表') {
            return null;
        }
        $nextContent = static function (?DOMElement $element): ?DOMElement {
            $next = $element?->nextElementSibling;
            while ($next?->tagName === 'br') {
                $next = $next->nextElementSibling;
            }

            return $next;
        };
        $description = $heading->nextElementSibling;
        $deliveryHeading = $nextContent($description);
        $deliveryControls = $deliveryHeading?->nextElementSibling;
        $printControls = $deliveryControls?->nextElementSibling;
        $tableHeading = $nextContent($printControls);
        $wrapper = $tableHeading?->nextElementSibling;
        if ($description?->tagName !== 'p' || $deliveryHeading?->tagName !== 'h3'
            || $tableHeading?->tagName !== 'h3' || ! $wrapper) {
            return null;
        }
        $column = $this->xpath->query('./table[@id="table-price"]/thead/tr/*[2]', $wrapper)->item(0);
        $size = $column ? $this->plain($column) : '';
        $printHeading = $this->xpath->query('./h3', $printControls)->item(0);
        if ($size === '' || ! $printHeading) {
            return null;
        }

        $groups = [];
        foreach ([
            ['delivery', 'prc_delivery', $deliveryHeading, $deliveryControls],
            ['screen', 'prc_screen', $printHeading, $printControls],
        ] as [$id, $name, $label, $controls]) {
            $options = [];
            $default = null;
            foreach ($this->xpath->query('.//label[input[@type="radio" and @name="'.$name.'"]]', $controls) as $option) {
                $input = $this->xpath->query('./input[@name="'.$name.'"]', $option)->item(0);
                $value = $input->getAttribute('value');
                $optionLabel = $this->plain($option);
                if (! in_array((int) $value, self::OMAMORI_PRICE_OPTIONS[$id], true) || ! ctype_digit($value) || $optionLabel === '') {
                    return null;
                }
                $optionId = $id.'-'.(int) $value;
                $options[] = ['id' => $optionId, 'label' => $optionLabel];
                if ($input->hasAttribute('checked')) {
                    $default = $optionId;
                }
            }
            if (array_column($options, 'id') !== array_map(fn (int $value) => $id.'-'.$value, self::OMAMORI_PRICE_OPTIONS[$id])) {
                return null;
            }
            $groups[] = [
                'id' => $id, 'label' => $this->plain($label), 'options' => $options, 'default_option' => $default,
                'display_type' => $id === 'screen' ? 'vertical' : 'horizontal',
            ];
        }

        $copy = $description->cloneNode(true);
        foreach ($copy->getElementsByTagName('a') as $link) {
            if ($link->getAttribute('href') === '#est-content') {
                $link->setAttribute('href', '#order-form');
            }
        }
        $variants = [];
        foreach ($groups[0]['options'] as $delivery) {
            foreach ($groups[1]['options'] as $screen) {
                $rows = $this->omamoriPrices[$delivery['id'].'|'.$screen['id']] ?? [];
                if ($rows !== []) {
                    $variants[] = ['selections' => ['delivery' => $delivery['id'], 'screen' => $screen['id']], 'rows' => $rows];
                }
            }
        }
        $this->note('数量・サイズ別価格表', $variants === []
            ? 'The source price data was unavailable. Set the Price Matrix values or link local Price Rules.'
            : sprintf('Imported %d of 6 price combinations as displayed values. Link local Price Rules for live prices.', count($variants)));

        return [$this->block('price_matrix', [
            'title' => '',
            'description' => $copy->ownerDocument->saveHTML($copy),
            'description_format' => 'html',
            'table_title' => $this->plain($tableHeading),
            'tax_display' => 'both',
            'option_groups' => $groups,
            'sizes' => [['id' => 'size50', 'label' => $size]],
            'variants' => $variants,
        ]), $wrapper];
    }

    private function resourceButtons(DOMElement $node): ?array
    {
        $main = $this->xpath->query('.//a[@href="#est-content"]', $node);
        $next = $node->nextElementSibling;
        if ($main->length !== 2 || $main->length !== $this->xpath->query('.//a', $node)->length || ! $next) {
            return null;
        }
        $grid = $next;
        if (! preg_match('/(?:^|\s)resource-button-grid(?:\s|$)/', $grid->getAttribute('class'))) {
            $grid = $this->xpath->query('./*[contains(concat(" ",normalize-space(@class)," ")," resource-button-grid ")]', $next)->item(0);
            if (! $grid || $next->childElementCount !== 1 || $this->plain($next) !== $this->plain($grid)) {
                return null;
            }
        }

        $resources = $this->xpath->query('./a[contains(concat(" ",normalize-space(@class)," ")," resource-button ")]', $grid);
        if ($resources->length !== 4 || $grid->childElementCount !== 4) {
            return null;
        }
        $anchors = [...iterator_to_array($main), ...iterator_to_array($resources)];
        $labels = ['ご注文', '見積書作成', '入稿データテンプレートをダウンロード', '入稿データ作成のご案内', 'ご注文の流れ', '無料サンプルの送付をリクエスト'];
        $icons = ['cart', 'none', 'download', 'book', 'steps', 'gift'];
        $presetItems = [];
        foreach ($this->buttonPreset['items'] ?? [] as $button) {
            $presetItems[preg_replace('/\s+/u', '', $button['text'])] = $button;
        }
        $usedPreset = count($presetItems) === count($labels) && array_diff($labels, array_keys($presetItems)) === [];
        $group = $usedPreset ? $this->buttonPreset : ButtonGroupContent::defaults();
        $group['items'] = [];
        foreach ($anchors as $index => $anchor) {
            $caption = $index < 2 ? $anchor : ($this->xpath->query('./span', $anchor)->item(0) ?? $anchor);
            if (preg_replace('/\s+/u', '', $this->plain($caption)) !== $labels[$index]) {
                return null;
            }
            $url = $index < 2 ? '#order-form' : $this->absolute($anchor->getAttribute('href'));
            if ($url === null) {
                return null;
            }

            $button = $usedPreset ? $presetItems[$labels[$index]] : ButtonGroupContent::appearance($index < 2 ? 'solid' : 'card');
            if (! $usedPreset && $index === 1) {
                $button['background_color'] = $button['border_color'] = '#293b4c';
            }
            $group['items'][] = array_replace($button, [
                'id' => 'button-'.Str::uuid(),
                'text' => $button['text'] ?? $labels[$index],
                'icon' => $button['icon'] ?? $icons[$index],
                'url' => $url,
                'target' => $anchor->getAttribute('target') === '_blank' ? '_blank' : '_self',
                'link_mode' => 'link',
                'file_path' => '',
                'file_name' => '',
                'file_size' => 0,
            ]);
        }

        return [$group, $next, $usedPreset];
    }

    private function thoughtBubble(DOMElement $node): array
    {
        $classes = preg_split('/\s+/', trim($node->getAttribute('class')));
        $color = match (true) {
            in_array('bg-red', $classes, true) => '#f4cccc',
            in_array('bg-blue', $classes, true) => '#cfe2f3',
            default => '#fff2cc',
        };
        if (preg_match_all('/(?:^|;)\s*background(?:-color)?\s*:\s*(#[0-9a-f]{6}|#[0-9a-f]{3})\s*(?:!important\s*)?(?=;|$)/i', $node->getAttribute('style'), $matches)) {
            $color = strtolower(end($matches[1]));
            if (strlen($color) === 4) {
                $color = '#'.$color[1].$color[1].$color[2].$color[2].$color[3].$color[3];
            }
        }

        $text = $node->cloneNode(true);
        $text->removeAttribute('style');
        $text->removeAttribute('class');
        $blocks = $this->fallback($text);
        foreach ($blocks as &$block) {
            $block['content']['text_appearance'] = 'thought_bubble';
            $block['content']['bubble_color'] = $color;
        }
        unset($block);

        return $blocks;
    }

    private function shippingSummary(DOMElement $table): ?array
    {
        if (! preg_match('/(?:^|\s)cld_tb(?:\s|$)/', $table->getAttribute('class'))) {
            return null;
        }

        $rows = $this->xpath->query('./tr | ./tbody/tr | ./thead/tr', $table);
        if ($this->isDiorama() && $rows->length === 3) {
            $labels = $this->xpath->query('./td | ./th', $rows->item(1));
            $dates = $this->xpath->query('./td/*[starts-with(@id,"date_create")]', $rows->item(2));
            if ($labels->length === 2 && $dates->length === 2
                && $dates->item(0)->getAttribute('id') === 'date_create'
                && $dates->item(1)->getAttribute('id') === 'date_create2') {
                return [
                    'display_type' => 'summary',
                    'intro_text' => $this->plain($rows->item(0)),
                    'start_label' => $this->plain($labels->item(0)),
                    'start_background' => '#b5deff',
                    'schedules' => [[
                        'id' => 'shipping-'.Str::uuid(),
                        'label' => $this->plain($labels->item(1)),
                        'days' => self::DIORAMA_SHIPPING_DAYS,
                        'theme' => 'pink',
                        'background_color' => '#ffcccc',
                    ]],
                ];
            }
        }
        if ($rows->length < 5 || $rows->length > 41 || $rows->length % 2 === 0) {
            return null;
        }

        $start = $this->xpath->query('./td[@rowspan]//*[@id="date_create"]', $rows->item(2));
        if ($start->length !== 1) {
            return null;
        }

        $schedules = [];
        for ($index = 1; $index < $rows->length; $index += 2) {
            $labels = $this->xpath->query('./td | ./th', $rows->item($index));
            $dates = $this->xpath->query('./td[not(@rowspan)]//*[starts-with(@id,"date_create")]', $rows->item($index + 1));
            if ($labels->length !== ($index === 1 ? 2 : 1) || $dates->length !== 1) {
                return null;
            }

            $label = $this->plain($labels->item($labels->length - 1));
            if (! preg_match('/^(\d{1,3})\s*営業日\s*出荷予定$/u', mb_convert_kana($label, 'n'), $match) || (int) $match[1] > 365) {
                return null;
            }

            $schedules[] = [
                'id' => 'shipping-'.Str::uuid(),
                'label' => $label,
                'days' => (int) $match[1],
                'theme' => $index === 1 ? 'pink' : 'blue',
                'background_color' => $index === 1 ? '#ffcccc' : '#b5deff',
            ];
        }

        return [
            'display_type' => 'summary',
            'intro_text' => $this->plain($rows->item(0)),
            'start_label' => $this->plain($this->xpath->query('./td | ./th', $rows->item(1))->item(0)),
            'start_background' => '#b5deff',
            'schedules' => $schedules,
        ];
    }

    private function shippingSchedule(DOMElement $node): ?array
    {
        $tables = $this->xpath->query('./table[contains(concat(" ",normalize-space(@class)," ")," cld_tb ")]', $node);
        if ($tables->length !== 1) {
            return null;
        }
        $table = $tables->item(0);
        $rows = $this->xpath->query('./tr | ./tbody/tr', $table);
        if ($rows->length !== 3) {
            return null;
        }
        $labels = $this->xpath->query('./td | ./th', $rows->item(1));
        $dates = $this->xpath->query('./td/*[starts-with(@id,"date_create")]', $rows->item(2));
        if ($labels->length !== 2 || $dates->length !== 2) {
            return null;
        }

        $badge = $this->xpath->query('./*[self::span or self::div]/descendant-or-self::*[contains(concat(" ",normalize-space(@class)," ")," btn-a ") or contains(concat(" ",normalize-space(@class)," ")," box-purple ")]', $node)->item(0);
        $label = $badge ? $this->plain($badge) : '';
        if ($label === '') {
            return null;
        }

        $lead = [];
        $title = '';
        $footer = '';
        $afterTable = false;
        foreach ($node->childNodes as $child) {
            if ($child->isSameNode($table)) {
                $afterTable = true;
                continue;
            }
            if ($child->nodeType === XML_COMMENT_NODE || $this->plain($child) === '') {
                continue;
            }
            if ($afterTable) {
                if (! $child instanceof DOMElement || ! preg_match('/(?:^|\s)font_s(?:\s|$)/', $child->getAttribute('class'))) {
                    return null;
                }
                $html = $child->ownerDocument->saveHTML($child);
                $footer = trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $footer = preg_replace('/[ \t]+/u', ' ', $footer);
                $footer = implode("\n", array_filter(array_map('trim', preg_split('/\R/u', $footer))));
                continue;
            }
            $text = $this->plain($child);
            if (preg_match('/^(?:.*?\s)?(\d{1,3})\s*営業日後出荷$/u', mb_convert_kana($text, 'n'), $days)) {
                $lead[] = (int) $days[1];
            } elseif ($child instanceof DOMElement && preg_match('/^h[2-6]$/D', $child->tagName)) {
                $title = $text === $label ? '' : $text;
            } elseif ($text !== $label) {
                return null;
            }
        }
        if (count($lead) !== 1 || $lead[0] > 365) {
            return null;
        }

        $dateIds = $dates->item(0)->getAttribute('id').' '.$dates->item(1)->getAttribute('id');
        $theme = str_contains($dateIds, 'sample') ? 'cyan' : (str_contains($dateIds, 'speed') ? 'pink' : 'blue');
        $message = $this->plain($rows->item(0));

        return [
            'title' => $title,
            'display_type' => 'stacked',
            'intro_text' => $message,
            'start_label' => $this->plain($labels->item(0)),
            'shipping_label' => $this->plain($labels->item(1)),
            'footer_note' => $footer,
            'schedules' => [[
                'id' => 'shipping-'.Str::uuid(),
                'label' => $label,
                'days' => $lead[0],
                'theme' => $theme,
                'message' => $message,
            ]],
        ];
    }

    private function usageExampleItems(DOMElement $grid): ?array
    {
        $cards = $this->xpath->query('./*', $grid);
        if ($cards->length === 0 || $cards->length > 100) {
            return null;
        }

        $items = [];
        foreach ($cards as $card) {
            if (! preg_match('/(?:^|\s)flex-item(?:\s|$)/', $card->getAttribute('class'))
                || ! preg_match('/(?:^|\s)w-30(?:\s|$)/', $card->getAttribute('class'))
                || $this->xpath->query('./*[not(self::a or self::div or self::p)] | .//swiper-container', $card)->length > 0) {
                return null;
            }
            $photos = $this->xpath->query('./a[@data-lightbox]/img', $card);
            $captions = $this->xpath->query('./div | ./p', $card);
            if ($photos->length !== 1 || $this->xpath->query('./a', $card)->length !== 1 || $captions->length === 0) {
                return null;
            }
            $photo = $photos->item(0);
            $image = $this->image($photo);
            if (! $image || $image['zoom_url'] === '') {
                return null;
            }

            $description = '';
            foreach ($captions as $caption) {
                $description .= implode('', array_column(array_column($this->fallback($caption), 'content'), 'content'));
            }
            if (trim(html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === ''
                || mb_strlen($description) > 50000) {
                return null;
            }
            $items[] = $image + [
                'id' => 'example-'.Str::uuid(),
                'title' => mb_substr(trim(strip_tags($photo->parentNode->getAttribute('data-title'))), 0, 255),
                'description' => $description,
            ];
        }

        return $items;
    }

    private function isQuantityPriceTable(DOMElement $table): bool
    {
        return preg_match('/(?:^|\s)prod-sched-table(?:\s|$)/', $table->getAttribute('class'))
            && $this->xpath->query('./thead/tr[count(th | td)=2 and th[1][normalize-space(.)="数量"] and th[2][normalize-space(.)="単価"]]', $table)->length === 1;
    }

    private function table(DOMElement $table): ?array
    {
        if ($this->xpath->query('.//table | .//img | .//input | .//select | .//a[not(ancestor::td or ancestor::th)]', $table)->length) {
            return null;
        }
        $rows = $this->xpath->query('./tr | ./*[self::tbody or self::thead or self::tfoot]/tr', $table);
        if (! $rows->length || $rows->length > 100) {
            return null;
        }
        $grid = [];
        $layouts = [];
        $coverage = [];
        $columns = 0;
        foreach ($rows as $index => $row) {
            $cells = $this->xpath->query('./td | ./th', $row);
            if ($cells->length > 30) {
                return null;
            }
            $offset = 0;
            $layouts[$index] = [];
            foreach ($cells as $cell) {
                while (($grid[$offset] ?? 0) > $index) {
                    $offset++;
                }
                $width = min(200, max(1, (int) $cell->getAttribute('colspan')));
                $height = max(1, (int) $cell->getAttribute('rowspan'));
                if ($height > 20 || $index + $height > $rows->length || $offset + $width > 200) {
                    return null;
                }
                for ($i = $offset; $i < $offset + $width; $i++) {
                    if (($grid[$i] ?? 0) > $index) {
                        return null;
                    }
                    $grid[$i] = $index + $height;
                }
                $layouts[$index][] = [$cell, $offset, $width, $height];
                $offset += $width;
                $columns = max($columns, $offset);
            }
            $coverage[$index] = array_filter($grid, static fn (int $endRow): bool => $endRow > $index);
        }
        if ($columns === 0) {
            return null;
        }
        // HTML can leave slots empty. The editor requires every slot to be
        // covered by either an explicit cell or an inherited rowspan.
        foreach ($layouts as $index => &$cells) {
            $offset = 0;
            while ($offset < $columns) {
                if (isset($coverage[$index][$offset])) {
                    $offset++;
                    continue;
                }
                $start = $offset++;
                while ($offset < $columns && ! isset($coverage[$index][$offset])) {
                    $offset++;
                }
                $cells[] = [null, $start, $offset - $start, 1];
            }
            if (count($cells) > 30) {
                return null;
            }
            usort($cells, static fn (array $left, array $right): int => $left[1] <=> $right[1]);
        }
        unset($cells);

        $cellImages = [];
        foreach ($layouts as $row => $cells) {
            foreach ($cells as $index => [$cell]) {
                if ($cell && $this->xpath->query('.//a[@data-lightbox]', $cell)->length > 0) {
                    $image = $this->tableCellImage($cell);
                    if ($image !== null) $cellImages[$row][$index] = $image;
                }
            }
        }

        $isMaterialsTable = $columns === 2 && $cellImages
            && preg_match('/(?:^|\s)table_rubber_final(?:\s|$)/', $table->getAttribute('class'));
        $isSpecificationTable = $columns === 2 && preg_match('/(?:^|\s)table_rubber(?:\s|$)/', $table->getAttribute('class'));
        $isBlisterPriceTable = $table->getAttribute('id') === 'blister-static-price';
        $isQuantityPriceTable = $columns === 2 && $this->isQuantityPriceTable($table);
        $firstColumnWidth = match (true) {
            $isSpecificationTable => 30,
            $isMaterialsTable => 35,
            $isQuantityPriceTable => 40,
            default => null,
        };
        $boundary = fn (int $slot) => $slot === 1 && $firstColumnWidth !== null
            ? $firstColumnWidth
            : round($slot * 200 / $columns) / 2;
        $result = [];
        foreach ($layouts as $row => $cells) {
            $resultCells = [];
            foreach ($cells as $index => $item) {
                [$cell, $offset, $width, $height] = $item;
                $cellWidth = $boundary($offset + $width) - $boundary($offset);
                if ($cell === null) {
                    $resultCells[] = ['id' => 'td-'.Str::uuid(), 'content' => '', 'width' => $cellWidth, 'rowspan' => 1];
                    continue;
                }
                $header = $cell->tagName === 'th';
                $image = $cellImages[$row][$index] ?? [];
                $textCell = $image['text_cell'] ?? $cell;
                unset($image['text_cell']);
                if ($image) {
                    $this->images[$image['modal_image_url']] = true;
                }
                $html = $textCell->ownerDocument->saveHTML($textCell);
                $value = html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $contentFormat = 'plain';
                if (! $image && $this->xpath->query('.//a', $textCell)->length) {
                    $container = $textCell->ownerDocument->createElement('div');
                    foreach ($textCell->childNodes as $child) {
                        $container->appendChild($child->cloneNode(true));
                    }
                    $rich = implode('', array_column(array_column($this->fallback($container), 'content'), 'content'));
                    if ($rich !== '') {
                        $value = $rich;
                        $contentFormat = 'html';
                    }
                }
                $align = $cell->getAttribute('align');
                $style = $cell->getAttribute('style');
                if (preg_match('/text-align\s*:\s*(left|center|right)/i', $style, $match)) {
                    $align = strtolower($match[1]);
                }
                preg_match('/background(?:-color)?\s*:\s*(#[a-f0-9]{6})\b/i', $style, $background);
                $rowSection = $cell->parentNode->parentNode->nodeName;

                $resultCells[] = [
                    'id' => 'td-'.Str::uuid(), 'content' => trim($value),
                    'content_format' => $contentFormat,
                    'width' => $cellWidth,
                    'rowspan' => $height,
                    'align' => in_array($align, ['left', 'center', 'right'], true)
                        ? $align
                        : (($isSpecificationTable || $isMaterialsTable) && $offset === 1 ? 'left' : 'center'),
                    'bold' => $header,
                    'background_color' => $background[1] ?? match (true) {
                        $isSpecificationTable && $offset === 0 => '#f0f0f0',
                        $isBlisterPriceTable && ($rowSection === 'thead' || ($rowSection === 'tbody' && $offset === 0)) => '#eeeeee',
                        $isQuantityPriceTable && $header => '#f4f4f4',
                        $header || ($isMaterialsTable && $offset === 0) => '#eeeeee',
                        default => '#ffffff',
                    },
                    ...($isSpecificationTable ? ['padding' => 3] : []),
                    ...($isQuantityPriceTable ? ['padding' => $header ? 10 : 3] : []),
                ] + $image;
            }
            $result[] = ['id' => 'tr-'.Str::uuid(), 'cells' => $resultCells];
        }

        return $result;
    }

    private function tableCellImage(DOMElement $cell): ?array
    {
        $copy = $cell->cloneNode(true);
        $links = $this->xpath->query('.//a', $copy);
        $first = $links->item(0);
        $group = trim($first->getAttribute('data-lightbox'));
        $url = CustomTableCellImage::url($this->absolute($first->getAttribute('href')));
        if ($group === '' || $url === '' || ! preg_match('~\.(?:avif|gif|jpe?g|png|webp)$~iD', parse_url($url, PHP_URL_PATH) ?? '')) {
            return null;
        }
        foreach ($links as $index => $link) {
            if ($index > 0 && (trim($link->getAttribute('data-lightbox')) !== $group || $this->plain($link) !== '')) {
                return null;
            }
        }
        $badge = $this->xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," ballroon ")]', $first)->item(0);
        $label = $badge ? CustomTableCellImage::label($this->plain($badge)) : '';
        $badge?->parentNode->removeChild($badge);

        return ['text_cell' => $copy, 'modal_image_url' => $url, 'modal_image_label' => $label ?: CustomTableCellImage::DEFAULT_LABEL];
    }

    private function fallback(DOMElement $node): array
    {
        $copy = $node->cloneNode(true);
        foreach ([$copy, ...iterator_to_array($copy->getElementsByTagName('*'))] as $element) {
            if (in_array($element->tagName, ['p', 'span'], true) && $element->hasChildNodes()
                && preg_match('/(?:^|\s)fw-bold(?:\s|$)/', $element->getAttribute('class'))) {
                // The rich text sanitizer removes source CSS classes; keep the emphasis in the markup.
                $strong = $element->ownerDocument->createElement('strong');
                while ($element->firstChild !== null) {
                    $strong->appendChild($element->firstChild);
                }
                $element->appendChild($strong);
            }
            if ($element->tagName === 'img') {
                $image = $this->image($element);
                $element->setAttribute('src', $image['image_url'] ?? '');
            } elseif ($element->tagName === 'a') {
                $element->setAttribute('href', $this->importedLink($element) ?? '');
            }
        }
        $chunks = $this->textChunks($copy, new RichTextSanitizer);

        if ($node->tagName === 'p' && $chunks !== []) {
            // Keep sibling line breaks with their paragraph so they survive the Text block import.
            $breakCount = 0;
            for ($previous = $node->previousSibling; $previous !== null; $previous = $previous->previousSibling) {
                if ($previous instanceof DOMElement && $previous->tagName === 'br') {
                    $breakCount++;
                } elseif ($previous->nodeType !== XML_COMMENT_NODE
                    && ($previous->nodeType !== XML_TEXT_NODE || trim($previous->textContent) !== '')) {
                    break;
                }
            }
            if ($breakCount > 0) {
                $breaks = str_repeat('<br>', min($breakCount, intdiv(20000 - mb_strlen($chunks[0]), 4)));
                $chunks[0] = $breaks.$chunks[0];
            }
        }

        return array_map(fn (string $html) => $this->text($html), $chunks);
    }

    private function textChunks(DOMNode $node, RichTextSanitizer $sanitizer): array
    {
        $html = $sanitizer->sanitize($node->ownerDocument->saveHTML($node)) ?? '';
        if (trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '' && ! str_contains($html, '<img')) {
            return [];
        }
        if (mb_strlen($html) <= 20000) {
            return [$html];
        }
        if (! $node->hasChildNodes()) {
            return array_map('e', mb_str_split($node->textContent, 3000));
        }

        $chunks = [];
        $current = '';
        foreach ($node->childNodes as $child) {
            foreach ($this->textChunks($child, $sanitizer) as $part) {
                if (mb_strlen($current.$part) > 20000) {
                    $chunks[] = $current;
                    $current = '';
                }
                $current .= $part;
            }
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function image(DOMElement $node, ?DOMElement $link = null): ?array
    {
        $url = $this->absolute($node->getAttribute('data-src') ?: $node->getAttribute('data-lazy-src') ?: $node->getAttribute('src'));
        if (! $url) {
            return null;
        }
        $this->images[$url] = true;

        $link ??= $node->parentNode instanceof DOMElement ? $node->parentNode : null;
        $zoom = $this->absolute($link?->hasAttribute('data-lightbox') ? $link->getAttribute('href') : '') ?? '';
        if ($zoom !== '') {
            $this->images[$zoom] = true;
        }

        return [
            'image_url' => $url,
            'zoom_url' => $zoom,
            'alt' => mb_substr($node->getAttribute('alt'), 0, 500),
        ];
    }

    private function absolute(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }
        try {
            $uri = UriResolver::resolve($this->source, new Uri(trim($value)));
        } catch (\InvalidArgumentException) {
            return null;
        }

        return in_array($uri->getScheme(), ['http', 'https'], true) && $uri->getHost() && ! $uri->getUserInfo()
            ? (string) $uri : null;
    }

    private function block(string $rule, array $content, array $settings = []): array
    {
        $type = LayoutComponentCatalog::importType($rule) ?? throw new \LogicException('Unknown product import rule: '.$rule);

        return compact('type', 'content', 'settings');
    }

    private function text(string $html): array
    {
        return $this->block('text', ['content' => $html, 'content_format' => 'html']);
    }

    private function plain(DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent));
    }

    private function note(string $section, string $message): void
    {
        $this->notes[$section.$message] = ['section' => $section, 'message' => $message];
    }
}
