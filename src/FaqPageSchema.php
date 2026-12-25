<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

/**
 * Builds the `FAQPage` structured data of a resolved FAQ set.
 *
 * Each question becomes a `Question` with an `acceptedAnswer` of type `Answer`. Answer text keeps only
 * the markup Google's FAQPage guidance permits (`h1` to `h6`, `br`, `ol`, `ul`, `li`, `a`, `p`, `div`,
 * `b`, `strong`, `i`, `em`), and the only attribute it keeps is an `http`, `https` or `mailto` `href`.
 */
final class FaqPageSchema
{
    /**
     * The tags an answer may carry.
     */
    private const string ALLOWED_TAGS = '<h1><h2><h3><h4><h5><h6><br><ol><ul><li><a><p><div><b><strong><i><em>';

    public function __construct(private readonly FaqMarkup $markup) {}

    /**
     * Build the object.
     *
     * @return array<string, mixed>
     */
    public function build(FaqSet $set): array
    {
        $schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage'];

        if ($set->title !== '') {
            $schema['name'] = $set->title;
        }

        $description = trim(html_entity_decode(strip_tags($this->markup->augment($set->description)), ENT_QUOTES | ENT_HTML5));
        if ($description !== '') {
            $schema['description'] = $description;
        }

        $schema['mainEntity'] = array_map(fn (FaqQuestion $question): array => [
            '@type' => 'Question',
            'name' => $question->question,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $this->answerText($this->markup->augment($question->answer)),
            ],
        ], $set->questions);

        return $schema;
    }

    /**
     * Encode the object for a `script` element, so no value can close the element early.
     */
    public function json(FaqSet $set): string
    {
        return (string) json_encode(
            $this->build($set),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP,
        );
    }

    /**
     * Limit answer markup to what the guidance permits.
     */
    private function answerText(string $html): string
    {
        $allowed = strip_tags($html, self::ALLOWED_TAGS);

        // Drop every attribute but a safe href on a link
        $clean = preg_replace_callback(
            '/<([a-z0-9]+)(\s[^>]*)?>/i',
            static function (array $match): string {
                $tag = strtolower($match[1]);

                if ($tag === 'a' && preg_match('/\shref\s*=\s*"((?:https?:\/\/|mailto:)[^"]*)"/i', $match[2] ?? '', $href) === 1) {
                    return '<a href="'.$href[1].'">';
                }

                return "<{$tag}>";
            },
            $allowed,
        );

        return trim($clean ?? $allowed);
    }
}
