@foreach ($componentCatalog as $type => $component)
    @if ($component['group'] === $group)
        <button type="button" class="component-button add-block" data-type="{{ $type }}">
            @if ($component['icon'] !== '' && ($type !== 'template_button' || $isCmsBuilder))
                <span>{{ $component['icon'] }}</span>
            @endif
            {{ $component['label'] }}
        </button>
    @endif
@endforeach
