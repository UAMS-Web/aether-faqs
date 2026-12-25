@if ($styled)
<style>.aether-faqs summary:focus-visible{outline:3px solid currentColor;outline-offset:2px}</style>
@endif
<section class="aether-faqs">
@if ($title !== '')
    <h2 class="aether-faqs__title">{{ $title }}</h2>
@endif
@if ($description !== '')
    <div class="aether-faqs__description">{!! $description !!}</div>
@endif
@foreach ($questions as $question)
    <details class="aether-faqs__item" id="{{ $question['anchor'] }}">
        <summary class="aether-faqs__question">{{ $question['question'] }}</summary>
        <div class="aether-faqs__answer">{!! $question['answer'] !!}</div>
    </details>
@endforeach
</section>
