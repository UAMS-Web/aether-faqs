<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Tags;

use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;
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
        $value = $this->params->get('value');
        $set = app(FaqResolver::class)->resolve(is_array($value) ? $value : []);

        if ($set === null) {
            return '';
        }

        $anchors = app(FaqAnchors::class);
        $field = new Field('answer', ['type' => 'bard']);

        // Augment the stored Bard values to markup
        $augment = static fn (mixed $stored): string => (string) (new Value($stored, 'answer', $field->fieldtype()))->value();

        $questions = [];
        foreach ($set->questions as $question) {
            $questions[] = [
                'anchor' => $anchors->claim($question->id),
                'question' => $question->question,
                'answer' => $augment($question->answer),
            ];
        }

        return view('aether-faqs::accordion', [
            'title' => $set->title,
            'description' => $set->description === null || $set->description === '' ? '' : $augment($set->description),
            'questions' => $questions,
            'styled' => $anchors->claimStyle(),
        ])->render();
    }
}
