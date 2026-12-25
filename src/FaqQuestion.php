<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

/**
 * One question of a resolved FAQ set.
 */
final readonly class FaqQuestion
{
    /**
     * @param  string  $id  The id of the FAQ item entry.
     * @param  string  $question  The question, which is the item's title.
     * @param  mixed  $answer  The item's stored answer, a Bard value ready to be augmented.
     */
    public function __construct(
        public string $id,
        public string $question,
        public mixed $answer,
    ) {}
}
