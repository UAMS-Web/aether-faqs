<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Stringable;

/**
 * Turns the stored Bard values of a FAQ set into markup.
 */
final class FaqMarkup
{
    /**
     * Augment a stored Bard value to HTML.
     *
     * @param  mixed  $stored  The stored value of the `answer` or `description` field.
     * @return string The markup, or an empty string when the value renders to nothing.
     */
    public function augment(mixed $stored): string
    {
        $field = new Field('answer', ['type' => 'bard']);
        $markup = new Value($stored, 'answer', $field->fieldtype())->value();

        return is_string($markup) || $markup instanceof Stringable ? (string) $markup : '';
    }
}
