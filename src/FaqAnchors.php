<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

/**
 * Hands out the anchor ids of one page, so no two questions on it share an id.
 *
 * The first use of a question gets `faq-<id>`, and each later use gets a numeric suffix
 * (`faq-<id>-2`, `faq-<id>-3`). The container keeps one instance per request.
 */
final class FaqAnchors
{
    /**
     * How many times each question id has been claimed.
     *
     * @var array<string, int>
     */
    private array $claimed = [];

    /**
     * Whether the page already carries the accordion's style block.
     */
    private bool $styled = false;

    /**
     * Claim the anchor id for a question.
     *
     * @param  string  $questionId  The id of the FAQ item entry.
     */
    public function claim(string $questionId): string
    {
        $count = ($this->claimed[$questionId] ?? 0) + 1;
        $this->claimed[$questionId] = $count;

        return $count === 1 ? "faq-{$questionId}" : "faq-{$questionId}-{$count}";
    }

    /**
     * Whether the style block is still owed to the page, marking it as sent.
     */
    public function claimStyle(): bool
    {
        $owed = ! $this->styled;
        $this->styled = true;

        return $owed;
    }
}
