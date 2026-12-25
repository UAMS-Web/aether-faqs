<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

use Statamic\Entries\Collection as CollectionInstance;
use Statamic\Facades\Collection;

/**
 * The two collections that hold the global FAQ library.
 *
 * Statamic keeps a collection's definition in the host's content directory, so the add-on
 * cannot ship one the way it ships a blueprint. `ensure()` creates each one that is missing,
 * and leaves a collection the host already has exactly as the host set it.
 */
final class FaqCollections
{
    /**
     * The handle of the collection that holds the individual questions.
     */
    public const string ITEMS = 'faq_items';

    /**
     * The handle of the collection that holds the lists of questions.
     */
    public const string LISTS = 'faq_lists';

    /**
     * The title each collection is created with, by handle.
     *
     * @var array<string, string>
     */
    private const array TITLES = [
        self::ITEMS => 'FAQ Items',
        self::LISTS => 'FAQ Lists',
    ];

    /**
     * Create each FAQ collection the host does not have yet.
     *
     * A created collection has no route, so its entries have no URL of their own, and it uses the
     * blueprints this add-on serves under `collections/<handle>`.
     *
     * @return list<string> The handles of the collections this call created, in creation order.
     */
    public function ensure(): array
    {
        $created = [];

        foreach (self::TITLES as $handle => $title) {
            // Leave a collection the host already has as it is
            if (Collection::findByHandle($handle) !== null) {
                continue;
            }

            // A collection given no routes has no URL for its entries
            /** @var CollectionInstance $collection The new, unsaved collection. */
            $collection = Collection::make($handle);
            $collection->title($title);
            $collection->save();

            $created[] = $handle;
        }

        return $created;
    }
}
