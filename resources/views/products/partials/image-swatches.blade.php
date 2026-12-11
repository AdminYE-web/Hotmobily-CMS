@php
    $swatchWidth = max(48, min(600, (int) ($settings['swatch_width'] ?? 106)));
    $swatchGap = max(0, min(48, (int) ($settings['swatch_gap'] ?? 10)));
    $swatchColumns = in_array((int) ($settings['swatch_columns'] ?? 0), range(1, 8), true) ? (int) $settings['swatch_columns'] : 0;
    $swatchMobileColumns = in_array((int) ($settings['swatch_mobile_columns'] ?? 0), range(1, 4), true) ? (int) $settings['swatch_mobile_columns'] : 0;
    $labelPosition = ($settings['swatch_label_position'] ?? 'bottom') === 'top' ? 'top' : 'bottom';
    $openInModal = filter_var($settings['swatch_open_modal'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $limitColumnWidth = filter_var($settings['swatch_limit_column_width'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $zoomHint = trim((string) ($settings['swatch_zoom_hint_text'] ?? '')) ?: '📷クリックすると拡大します';
    $swatches = [];

    foreach (($content['swatches'] ?? []) as $swatch) {
        if (!is_array($swatch) || !is_string($swatch['image_url'] ?? null)) {
            continue;
        }

        $url = $safeUrl($swatch['image_url']);
        if ($url === '') {
            continue;
        }

        $label = trim((string) ($swatch['label'] ?? ''));
        $alt = trim((string) ($swatch['alt'] ?? ''));
        $caption = trim((string) ($swatch['caption'] ?? ''));
        $zoomUrl = $safeUrl($swatch['zoom_url'] ?? '') ?: $url;
        $swatches[] = compact('url', 'zoomUrl', 'label', 'alt', 'caption');
    }
@endphp

@if($swatches)
    <div
        @class(['image-swatches', 'image-swatches--columns' => $swatchColumns, 'image-swatches--mobile-columns' => $swatchMobileColumns, 'image-swatches--limited-columns' => $limitColumnWidth])
        style="--image-swatch-width: {{ $swatchWidth }}px; --image-swatch-gap: {{ $swatchGap }}px;{{ $swatchColumns ? ' --image-swatch-columns: '.$swatchColumns.';' : '' }}{{ $swatchMobileColumns ? ' --image-swatch-mobile-columns: '.$swatchMobileColumns.';' : '' }}"
    >
        @foreach($swatches as $swatch)
            <figure class="image-swatches__item">
                @if($labelPosition === 'top' && $swatch['label'] !== '')
                    <div class="image-swatches__label">{{ $swatch['label'] }}</div>
                @endif
                @if($openInModal)
                    <button
                        type="button"
                        class="store-image-modal-trigger image-swatches__modal-trigger"
                        data-store-image-modal-trigger
                        data-image-modal-src="{{ $swatch['zoomUrl'] }}"
                        data-image-modal-alt="{{ $swatch['alt'] !== '' ? $swatch['alt'] : $swatch['label'] }}"
                        data-image-modal-description="{{ $swatch['caption'] }}"
                        data-image-modal-group="image-swatches-{{ $blockId }}"
                        aria-label="{{ $swatch['label'] !== '' ? $swatch['label'] : 'Open image' }}"
                    >
                        <img class="image-swatches__image" src="{{ $swatch['url'] }}" alt="{{ $swatch['alt'] !== '' ? $swatch['alt'] : $swatch['label'] }}" loading="lazy">
                        @if(filter_var($settings['swatch_show_zoom_hint'] ?? true, FILTER_VALIDATE_BOOLEAN))
                            <small class="image-swatches__zoom-hint">{{ $zoomHint }}</small>
                        @endif
                    </button>
                @else
                    <img class="image-swatches__image" src="{{ $swatch['url'] }}" alt="{{ $swatch['alt'] !== '' ? $swatch['alt'] : $swatch['label'] }}" loading="lazy">
                @endif
                @if($labelPosition === 'bottom' && $swatch['label'] !== '')
                    <div class="image-swatches__label">{{ $swatch['label'] }}</div>
                @endif
                @if($swatch['caption'] !== '')
                    <figcaption class="image-swatches__caption">{{ $swatch['caption'] }}</figcaption>
                @endif
            </figure>
        @endforeach
    </div>
@endif
