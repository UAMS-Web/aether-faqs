<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Listeners;

use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Events\EntrySaved;
use Statamic\Facades\Entry;
use UAMSWeb\Aether\Faqs\FaqCollections;

/**
 * Keep the two sides of the FAQ item and FAQ list relation in step.
 *
 * An item names the lists that include it (`faq_list`) and a list names its items (`faq_items`).
 * Statamic stores each side on its own entry and has no inverse relation, so saving either side
 * brings the other into line: an entry the saved one names gains it, and an entry that names the
 * saved one without being named back loses it. The other entry is saved without events, so it
 * does not trigger the same pass again, and an entry already in step is not saved at all.
 */
final class SyncFaqRelations
{
    /**
     * The field on an item that names its lists.
     */
    private const string ITEM_FIELD = 'faq_list';

    /**
     * The field on a list that names its items.
     */
    private const string LIST_FIELD = 'faq_items';

    /**
     * Bring the other side of the relation into line with the entry just saved.
     *
     * @param  EntrySaved  $event  The event Statamic dispatches after an entry is saved.
     */
    public function handle(EntrySaved $event): void
    {
        $entry = $event->entry;

        // Leave every entry that is not an FAQ item or list alone
        if (! $entry instanceof EntryContract) {
            return;
        }

        match ($entry->collectionHandle()) {
            FaqCollections::ITEMS => $this->sync($entry, self::ITEM_FIELD, FaqCollections::LISTS, self::LIST_FIELD),
            FaqCollections::LISTS => $this->sync($entry, self::LIST_FIELD, FaqCollections::ITEMS, self::ITEM_FIELD),
            default => null,
        };
    }

    /**
     * Make each entry of the other collection name the saved entry exactly when the saved entry names it.
     *
     * @param  EntryContract  $saved  The entry just saved.
     * @param  string  $savedField  The field on the saved entry that names the other collection's entries.
     * @param  string  $otherCollection  The handle of the other collection.
     * @param  string  $otherField  The field on the other collection's entries that names the saved entry's collection.
     */
    private function sync(EntryContract $saved, string $savedField, string $otherCollection, string $otherField): void
    {
        $savedId = (string) $saved->id();
        $named = $this->ids($saved->get($savedField));

        foreach (Entry::query()->where('collection', $otherCollection)->get() as $other) {
            if (! $other instanceof EntryContract) {
                continue;
            }

            $otherId = (string) $other->id();
            $current = $this->ids($other->get($otherField));
            $namesSaved = in_array($savedId, $current, true);
            $shouldName = in_array($otherId, $named, true);

            // Leave an entry already in step as it is
            if ($namesSaved === $shouldName) {
                continue;
            }

            // Add the saved entry, or take it out
            $updated = $shouldName
                ? [...$current, $savedId]
                : array_values(array_filter($current, static fn (string $id): bool => $id !== $savedId));

            $other->set($otherField, $updated);
            $other->saveQuietly();
        }
    }

    /**
     * The entry ids a relation field holds, whether it stores one id or a list of them.
     *
     * @param  mixed  $value  The field's stored value.
     * @return list<string> The ids, in stored order.
     */
    private function ids(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];

        return array_values(array_map(
            static fn (mixed $id): string => (string) (is_scalar($id) ? $id : ''),
            array_filter($values, static fn (mixed $id): bool => is_string($id) && $id !== ''),
        ));
    }
}
