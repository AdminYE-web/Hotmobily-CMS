@if(!empty($faqAccordion['items']))
    <div class="product-faq-accordion">
        @foreach($faqAccordion['items'] as $item)
            <div class="product-faq-accordion__item">
                <div class="product-faq-accordion__row product-faq-accordion__question">
                    <span class="product-faq-accordion__badge">Q</span>
                    <span>{{ $item['question'] }}</span>
                </div>
                @if($item['short_answer'] !== '' && $item['answer_html'] !== '')
                    <details class="product-faq-accordion__answer">
                        <summary class="product-faq-accordion__row">
                            <span class="product-faq-accordion__badge product-faq-accordion__badge--answer">A</span>
                            <span>
                                <span class="product-faq-accordion__short">{{ $item['short_answer'] }}</span>
                                <span class="product-faq-accordion__more">…詳細表示</span>
                                <span class="product-faq-accordion__less">…閉じる</span>
                            </span>
                        </summary>
                        <div class="product-faq-accordion__full">{!! $item['answer_html'] !!}</div>
                    </details>
                @else
                    <div class="product-faq-accordion__row">
                        <span class="product-faq-accordion__badge product-faq-accordion__badge--answer">A</span>
                        @if($item['short_answer'] !== '')
                            <span class="product-faq-accordion__short">{{ $item['short_answer'] }}</span>
                        @else
                            <div class="product-faq-accordion__full">{!! $item['answer_html'] !!}</div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
