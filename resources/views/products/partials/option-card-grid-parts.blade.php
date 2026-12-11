<div class="option-parts-row">
    @foreach($items as $item)
        @php
            $image = $safeUrl($item['image_url'] ?? '');
            $title = $item['title'] ?? '';
            $zoom = $safeUrl($item['zoom_url'] ?? '') ?: $image;
            $prices = \App\Support\OptionCardGridPrice::forDisplay((string) ($item['price'] ?? ''));
        @endphp
        <div class="option-part-card">
            @if($image !== '' || $zoom !== '')
                @if($zoom !== '')
                    <a class="option-part-image" href="{{ $zoom }}" data-store-image-modal-trigger
                        data-image-modal-src="{{ $zoom }}" data-image-modal-alt="{{ $title }}"
                        data-image-modal-description="{{ $item['description'] ?? '' }}"
                        data-image-modal-group="parts_{{ $tabTargetId }}">
                        <img src="{{ $image ?: $zoom }}" alt="{{ $title }}" width="160" height="160" loading="lazy">
                    </a>
                @else
                    <div class="option-part-image">
                        <img src="{{ $image }}" alt="{{ $title }}" width="160" height="160" loading="lazy">
                    </div>
                @endif
            @endif
            @if($prices['base'] !== '')
                <div class="part-price">{{ $prices['base'] }}</div>
            @endif
            @if($prices['with_tax'] !== null)
                <div class="part-price-with-tax">{{ $prices['with_tax'] }}</div>
            @endif
            @if($zoom !== '')
                <a href="{{ $zoom }}" target="_blank" rel="noopener" class="part-zoom">📷クリックすると拡大します</a>
            @endif
        </div>
    @endforeach
</div>

@php
    $bannerImage = $safeUrl($tab['banner_image_url'] ?? '');
    $bannerLink = $safeUrl($tab['banner_link_url'] ?? '');
@endphp
@if($bannerImage !== '')
    <div class="part_link">
        @if($bannerLink !== '')
            <a href="{{ $bannerLink }}">
                <img src="{{ $bannerImage }}" alt="{{ $tab['title'] ?? '' }}" width="570" height="192" loading="lazy">
            </a>
        @else
            <img src="{{ $bannerImage }}" alt="{{ $tab['title'] ?? '' }}" width="570" height="192" loading="lazy">
        @endif
    </div>
@endif
