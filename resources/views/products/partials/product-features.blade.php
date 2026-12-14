@php
    $features = $content['items'] ?? [];
    $isCardGrid = ($content['appearance'] ?? '') === 'cards';
    $numberColor = $content['number_color'] ?? '';
    if (!is_string($numberColor) || !preg_match('/^#[0-9a-f]{6}$/iD', $numberColor)) {
        $numberColor = \App\Support\ProductFeaturesContent::DEFAULT_NUMBER_COLOR;
    }
@endphp

@if($features)
    <ol @class(['store-product-features', 'store-product-features--cards' => $isCardGrid]) style="--feature-number-color: {{ $numberColor }};" role="list">
        @foreach($features as $feature)
            @php
                $image = $safeUrl($feature['image_url'] ?? '');
                $numberImage = $safeUrl($feature['number_image_url'] ?? '');
                $title = $feature['title'] ?? '';
                $description = $feature['description'] ?? '';
                $alt = ($feature['alt'] ?? '') ?: $title;
            @endphp
            @if($isCardGrid)
                @php($link = $safeUrl($feature['link_url'] ?? ''))
                <li class="store-product-feature">
                    @if($image !== '' && $link !== '')
                        <a class="store-feature-card__link" href="{{ $link }}" aria-label="{{ $title ?: $alt }}">
                            <img class="store-product-feature__image" src="{{ $image }}" alt="{{ $alt }}" loading="lazy">
                            <svg class="store-feature-card__arrow" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M5 12h13m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    @elseif($image !== '')
                        <img class="store-product-feature__image" src="{{ $image }}" alt="{{ $alt }}" loading="lazy">
                    @endif
                    <h3 class="store-feature-card__title">
                        @if(!empty($feature['label']))
                            <span class="store-feature-card__label">{{ $feature['label'] }}</span>
                        @endif
                        {{ $title }}
                    </h3>
                    @if($description !== '')
                        <div class="store-product-feature__description store-feature-card__description store-rich-text">{!! $description !!}</div>
                    @endif
                </li>
                @continue
            @endif
            <li class="store-product-feature">
                <h3 class="store-product-feature__heading">
                    @if($numberImage !== '')
                        <img class="store-product-feature__number-image" src="{{ $numberImage }}" alt="" loading="lazy">
                    @else
                        <span class="store-product-feature__number" aria-hidden="true">{{ $loop->iteration }}</span>
                    @endif
                    {{ $title }}
                </h3>
                @if($image !== '' || $description !== '')
                    <div @class(['store-product-feature__body', 'store-product-feature__body--split' => $image !== '' && $description !== ''])>
                        @if($image !== '')
                            <img class="store-product-feature__image" src="{{ $image }}" alt="{{ $alt }}" loading="lazy">
                        @endif
                        @if($description !== '')
                            <div class="store-product-feature__description store-rich-text new-text">{!! $description !!}</div>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
@endif
