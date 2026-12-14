@php
    $xPosts = array_replace(\App\Support\XPostsContent::defaults(), $content);
    $xSettings = \App\Support\XPostsContent::settings(array_replace(
        $settings ?? [],
        array_intersect_key($xPosts, ['x_columns' => true])
    ));
@endphp
<section class="x-posts" data-x-posts data-xp-columns="{{ $xSettings['x_columns'] }}" data-xp-theme="{{ $xSettings['x_theme'] }}" data-xp-conversation="{{ $xSettings['x_conversation'] }}" style="--xp-columns: {{ $xSettings['x_columns'] }};">
    @if($xPosts['title'] !== '')<h3>{{ $xPosts['title'] }}</h3>@endif
    @if($xPosts['description'] !== '')<div class="xp-description">{!! (new \App\Support\RichTextSanitizer)->sanitize($xPosts['description']) !!}</div>@endif
    @if(count($xPosts['items']))
        <div class="xp-grid">
            @foreach($xPosts['items'] as $item)
                @php $xPost = \App\Support\XPostsContent::post($item['url'] ?? ''); @endphp
                @if($xPost)
                    <div class="xp-item" data-xp-id="{{ $xPost['post_id'] }}">
                        <div class="xp-embed" data-xp-embed hidden></div>
                        <div @class(['xp-fallback', 'xp-fallback--with-excerpt' => !empty($item['excerpt'])]) data-xp-fallback>
                            @if(!empty($item['excerpt']))
                                <p class="xp-excerpt">{{ $item['excerpt'] }}</p>
                            @endif
                            <a href="{{ $xPost['url'] }}" target="_blank" rel="noopener noreferrer">{{ ($item['note'] ?? '') ?: 'Xで投稿を見る' }} <span aria-hidden="true">↗</span></a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</section>
