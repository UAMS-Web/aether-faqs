<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

use Statamic\Entries\Entry as EntryInstance;
use Statamic\Facades\Entry;

/**
 * Turn the values the `aether-faqs::faq` fieldset stores into the set a page selected.
 *
 * In List mode the title and description come from the chosen list and the questions from
 * its items. In Ad Hoc mode they come from the fieldset's own `title`, `description` and
 * `faq_items`. Only the selected entries are loaded, each by id, and a missing or unpublished
 * entry is left out. A set with no questions left resolves to null rather than to an empty shell.
 */
final class FaqResolver
{
    /**
     * Resolve the stored fieldset values to a set.
     *
     * @param  array<string, mixed>  $value  The fieldset's stored values.
     * @return FaqSet|null The set, or null when nothing is left to show.
     */
    public function resolve(array $value): ?FaqSet
    {
        if (($value['mode'] ?? 'list') === 'ad_hoc') {
            return $this->build(
                $this->text($value['title'] ?? null),
                $value['description'] ?? null,
                $this->ids($value['faq_items'] ?? null),
            );
        }

        $listId = $this->ids($value['faq_list'] ?? null)[0] ?? null;
        $list = $listId === null ? null : $this->entry($listId, FaqCollections::LISTS);

        if (! $list instanceof EntryInstance) {
            return null;
        }

        return $this->build($this->text($list->get('title')), $list->get('description'), $this->ids($list->get('faq_items')));
    }

    /**
     * Load the items by id and assemble the set.
     *
     * @param  list<string>  $itemIds  The ids of the items, in display order.
     */
    private function build(string $title, mixed $description, array $itemIds): ?FaqSet
    {
        $questions = [];

        foreach ($itemIds as $itemId) {
            $item = $this->entry($itemId, FaqCollections::ITEMS);

            if ($item instanceof EntryInstance) {
                $questions[] = new FaqQuestion($itemId, $this->text($item->get('title')), $item->get('answer'));
            }
        }

        return $questions === [] ? null : new FaqSet($title, $description, $questions);
    }

    /**
     * Find a published entry of the given collection, or null.
     */
    private function entry(string $id, string $collection): ?EntryInstance
    {
        $entry = Entry::find($id);

        if (! $entry instanceof EntryInstance || $entry->collectionHandle() !== $collection || ! $entry->published()) {
            return null;
        }

        return $entry;
    }

    /**
     * The entry ids a relation field holds, whether it stores one id or a list of them.
     *
     * @return list<string>
     */
    private function ids(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];

        return array_values(array_map(
            static fn (mixed $id): string => (string) $id,
            array_filter($values, static fn (mixed $id): bool => is_string($id) && $id !== ''),
        ));
    }

    /**
     * A stored text value as a string, empty when it holds anything else.
     */
    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
