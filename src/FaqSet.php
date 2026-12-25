<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

/**
 * The FAQ set a page selected, resolved to what a view or the structured data needs.
 */
final readonly class FaqSet
{
    /**
     * @param  string  $title  The heading of the set.
     * @param  mixed  $description  The stored description, a Bard value, or null when the set has none.
     * @param  list<FaqQuestion>  $questions  The questions in display order. Never empty.
     */
    public function __construct(
        public string $title,
        public mixed $description,
        public array $questions,
    ) {}
}
