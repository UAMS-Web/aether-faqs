<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Tags;

use Statamic\Tags\Tags;
use UAMSWeb\Aether\Faqs\FaqAnchors;
use UAMSWeb\Aether\Faqs\FaqMarkup;
use UAMSWeb\Aether\Faqs\FaqPageSchema;
use UAMSWeb\Aether\Faqs\FaqResolver;

/**
 * The `faqs` tag.
 *
 * `{{ faqs:accordion :value="faq" }}` renders the set the `aether-faqs::faq` fieldset stored under
 * `faq` as an accordion, and `{{ faqs:json_ld :value="faq" }}` renders it as `FAQPage` structured data.
 * Each renders nothing when the set has no questions.
 */
class Faqs extends Tags
{
    /**
     * Render the selected set as an accordion.
     */
    public function accordion(): string
    {
        $stored = $this->params->get('value');

        /** @var array<string, mixed> $value */
        $value = is_array($stored) ? $stored : [];
        $set = app(FaqResolver::class)->resolve($value);

        if ($set === null) {
            return '';
        }

        $anchors = app(FaqAnchors::class);
        $augment = app(FaqMarkup::class)->augment(...);

        $questions = [];
        foreach ($set->questions as $question) {
            $questions[] = [
                'anchor' => $anchors->claim($question->id),
                'question' => $question->question,
                'answer' => $augment($question->answer),
            ];
        }

        /** @var view-string $view */
        $view = 'aether-faqs::accordion';

        return view($view, [
            'title' => $set->title,
            'description' => $set->description === null || $set->description === '' ? '' : $augment($set->description),
            'questions' => $questions,
            'styled' => $anchors->claimStyle(),
        ])->render();
    }

    /**
     * Render the selected set as `FAQPage` structured data in a `script` element.
     */
    public function jsonLd(): string
    {
        $stored = $this->params->get('value');

        /** @var array<string, mixed> $value */
        $value = is_array($stored) ? $stored : [];
        $set = app(FaqResolver::class)->resolve($value);

        if ($set === null) {
            return '';
        }

        return '<script type="application/ld+json">'.app(FaqPageSchema::class)->json($set).'</script>';
    }
}
