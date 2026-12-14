@php
    $catalog = array_replace(\App\Support\ProductCatalogContent::defaults(), $content);
    $categoryIds = array_column($catalog['categories'], 'id');
    $activeCategory = in_array($catalog['default_category'], $categoryIds, true) ? $catalog['default_category'] : '';
    $catalogKey = 'pc-'.\Illuminate\Support\Str::random(12);
    $activeCategoryName = array_column($catalog['categories'], 'name', 'id')[$activeCategory] ?? '';
    $optionCards = $catalog['appearance'] === 'option_cards';
    $catalogBanner = $safeUrl($catalog['banner_image_url'] ?? '');
    $catalogBannerLink = $safeUrl($catalog['banner_url'] ?? '');
    $catalogBannerAlt = $catalog['banner_alt'] ?? '';
    if (\App\Support\ProductImportContext::isSourceImage($catalogBanner)) {
        $catalogBanner = \Illuminate\Support\Facades\URL::signedRoute('admin.products.import.preview-image', ['source' => $catalogBanner]);
    }
@endphp
<section @class(['product-catalog', 'product-catalog--option-cards' => $optionCards]) data-product-catalog data-pc-default="{{ $activeCategory }}"
    style="--pc-columns: {{ (int) $catalog['columns'] }}; --pc-mobile-columns: {{ (int) $catalog['mobile_columns'] }};">
    @if($catalog['title'] !== '')<h3>{{ $catalog['title'] }}</h3>@endif
    @if($catalog['description'] !== '' || count($catalog['categories']))
        <div class="pc-controls">
            @if($catalog['description'] !== '')<div class="pc-intro">{!! (new \App\Support\RichTextSanitizer)->sanitize($catalog['description']) !!}</div>@endif
            @if(count($catalog['categories']))
                <div class="pc-filters" role="group" aria-label="{{ $catalog['title'] ?: 'Product categories' }}">
                    @foreach($catalog['categories'] as $category)
                        <button type="button" data-pc-filter="{{ $category['id'] }}" aria-pressed="{{ $activeCategory === $category['id'] ? 'true' : 'false' }}" aria-controls="{{ $catalogKey }}">{{ $category['name'] }}</button>
                    @endforeach
                </div>
                <div class="pc-reset-wrap" data-pc-reset-wrap @if($activeCategory === '') hidden @endif>
                    <span class="pc-active-label" aria-live="polite">現在絞り込み中：<strong data-pc-active-name>{{ $activeCategoryName }}</strong></span>
                    <button type="button" class="pc-reset" data-pc-reset aria-controls="{{ $catalogKey }}"><span aria-hidden="true">×</span> すべて表示</button>
                </div>
            @endif
        </div>
    @endif
    @if($catalogBanner)
        <div class="store-image">
            @if($catalogBannerLink)
                <a href="{{ $catalogBannerLink }}">
                    <img src="{{ $catalogBanner }}" alt="{{ $catalogBannerAlt ?: 'シミュレーター' }}" loading="lazy">
                </a>
            @else
                <img src="{{ $catalogBanner }}" alt="{{ $catalogBannerAlt }}" loading="lazy">
            @endif
        </div>
    @endif
    <div class="pc-grid" id="{{ $catalogKey }}">
        @foreach($catalog['items'] as $item)
            @php
                $visible = $activeCategory === '' || in_array($activeCategory, $item['category_ids'], true);
                $imageUrl = $safeUrl($item['image_url']);
                if (\App\Support\ProductImportContext::isSourceImage($imageUrl)) {
                    $imageUrl = \Illuminate\Support\Facades\URL::signedRoute('admin.products.import.preview-image', ['source' => $imageUrl]);
                }
            @endphp
            <article class="pc-card" data-pc-categories="{{ json_encode($item['category_ids']) }}" @if(!$visible) hidden @endif>
                @if($optionCards)
                    <button type="button" class="pc-image-link store-image-modal-trigger"
                        data-store-image-modal-trigger data-image-modal-src="{{ $imageUrl }}"
                        data-image-modal-alt="{{ $item['alt'] ?: $item['title'] }}" data-image-modal-group="{{ $catalogKey }}">
                        <img class="pc-photo" src="{{ $imageUrl }}" alt="{{ $item['alt'] ?: $item['title'] }}" loading="lazy">
                    </button>
                    <h4 class="pc-title">{{ $item['title'] }}</h4>
                @else
                    <a class="pc-image-link" href="{{ $safeUrl($item['url']) }}">
                        <img class="pc-photo" src="{{ $imageUrl }}" alt="{{ $item['alt'] ?: $item['title'] }}" width="320" height="320" loading="lazy">
                    </a>
                    <h4 class="pc-title"><a href="{{ $safeUrl($item['url']) }}">{{ $item['title'] }}</a></h4>
                @endif
                @php $details = \App\Support\ProductCatalogContent::cardDetails($item); @endphp
                @if($details !== '')<div class="pc-details">{!! $details !!}</div>@endif
                @if($item['badge'] !== '')<mark class="pc-badge">{{ $item['badge'] }}</mark>@endif
            </article>
        @endforeach
    </div>
    <p class="pc-empty" data-pc-empty role="status" @if(count(array_filter($catalog['items'], fn ($item) => $activeCategory === '' || in_array($activeCategory, $item['category_ids'], true)))) hidden @endif>{{ $catalog['empty_label'] }}</p>
</section>
