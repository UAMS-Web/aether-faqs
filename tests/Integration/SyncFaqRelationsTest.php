<?php

declare(strict_types=1);

use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Entries\Entry as EntryInstance;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Stache\Stores\CollectionsStore;
use Statamic\Stache\Stores\EntriesStore;
use UAMSWeb\Aether\Faqs\FaqCollections;

/**
 * Saving an FAQ item or list brings the other side of their relation into step.
 *
 * @command  vendor/bin/pest tests/Integration/SyncFaqRelationsTest.php
 */
beforeEach(function (): void {
    // Keep each test's content in a directory of its own, because workers run in parallel
    $this->contentPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-faqs-sync-'.uniqid('', true);
    mkdir($this->contentPath.DIRECTORY_SEPARATOR.'collections', 0777, true);

    $collections = app('stache')->store('collections');
    $entries = app('stache')->store('entries');
    if (! $collections instanceof CollectionsStore || ! $entries instanceof EntriesStore) {
        throw new RuntimeException('The Stache has no collections or entries store.');
    }
    $collections->directory($this->contentPath.DIRECTORY_SEPARATOR.'collections');
    $entries->directory($this->contentPath.DIRECTORY_SEPARATOR.'collections');

    app(FaqCollections::class)->ensure();

    // Make and save an entry with an id, so a test can name it from the other side
    $this->makeEntry = function (string $collection, string $id, array $data): EntryContract {
        /** @var EntryInstance $entry */
        $entry = Entry::make();
        $entry->collection($collection)->id($id)->slug($id)->data($data);
        $entry->save();

        $found = Entry::find($id);
        if (! $found instanceof EntryContract) {
            throw new RuntimeException("The entry {$id} was not saved.");
        }

        return $found;
    };

    // Read an entry's stored field as a list of ids
    $this->idsOf = function (string $id, string $field): array {
        $found = Entry::find($id);
        if (! $found instanceof EntryContract) {
            throw new RuntimeException("The entry {$id} does not exist.");
        }
        $value = $found->get($field);

        return is_array($value) ? array_values($value) : [];
    };
});

afterEach(function (): void {
    // Remove the test's content files
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->contentPath, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($this->contentPath);
});

it('adds an item to a list when the item names the list', function (): void {
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => []]);

    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'How long?', 'faq_list' => ['list-a']]);

    expect(($this->idsOf)('list-a', 'faq_items'))->toBe(['item-a']);
});

it('removes an item from a list when the item stops naming the list', function (): void {
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => []]);
    $item = ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'How long?', 'faq_list' => ['list-a']]);

    $item->set('faq_list', []);
    $item->save();

    expect(($this->idsOf)('list-a', 'faq_items'))->toBe([]);
});

it('adds a list to each item the list names, and takes it from an item the list drops', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'One', 'faq_list' => []]);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Two', 'faq_list' => []]);
    $list = ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-a', 'item-b']]);

    expect(($this->idsOf)('item-a', 'faq_list'))->toBe(['list-a'])
        ->and(($this->idsOf)('item-b', 'faq_list'))->toBe(['list-a']);

    $list->set('faq_items', ['item-a']);
    $list->save();

    expect(($this->idsOf)('item-a', 'faq_list'))->toBe(['list-a'])
        ->and(($this->idsOf)('item-b', 'faq_list'))->toBe([]);
});

it('keeps an existing selection on the other side when it adds one', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'One', 'faq_list' => []]);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-a']]);

    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Two', 'faq_list' => ['list-a']]);

    expect(($this->idsOf)('list-a', 'faq_items'))->toBe(['item-a', 'item-b']);
});

it('leaves entries of other collections alone', function (): void {
    Collection::make('pages')->save();
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => []]);

    ($this->makeEntry)('pages', 'page-a', ['title' => 'Page', 'faq_list' => ['list-a']]);

    expect(($this->idsOf)('list-a', 'faq_items'))->toBe([]);
});
