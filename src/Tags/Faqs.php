<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Tags;

use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;
use Stringable;
use UAMSWeb\Aether\Faqs\FaqAnchors;
use UAMSWeb\Aether\Faqs\FaqResolver;

/**
 * The `faqs` tag.
 *
 * `{{ faqs:accordion :value="faq" }}` renders the set the `aether-faqs::faq` fieldset stored under
 * `faq` as an accordion, and renders nothing when the set has no questions.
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
        $field = new Field('answer', ['type' => 'bard']);

        // Augment the stored Bard values to markup
        $augment = static function (mixed $stored) use ($field): string {
            $markup = new Value($stored, 'answer', $field->fieldtype())->value();

            return is_string($markup) || $markup instanceof Stringable ? (string) $markup : '';
        };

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
}
