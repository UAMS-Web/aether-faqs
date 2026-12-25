<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Entries\QueryBuilder;
use Statamic\Entries\Entry as EntryInstance;
use Statamic\Facades\Entry;
use Statamic\Stache\Repositories\EntryRepository;
use Statamic\Stache\Stores\CollectionsStore;
use Statamic\Stache\Stores\EntriesStore;
use UAMSWeb\Aether\Faqs\FaqCollections;
use UAMSWeb\Aether\Faqs\FaqQuestion;
use UAMSWeb\Aether\Faqs\FaqResolver;

/**
 * The resolver turns the fieldset's stored values into the set a page selected.
 *
 * @command  vendor/bin/pest tests/Integration/FaqResolverTest.php
 */
beforeEach(function (): void {
    // Keep each test's content in a directory of its own, because workers run in parallel
    $this->contentPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-faqs-resolver-'.uniqid('', true);
    mkdir($this->contentPath.DIRECTORY_SEPARATOR.'collections', 0777, true);

    $collections = app('stache')->store('collections');
    $entries = app('stache')->store('entries');
    if (! $collections instanceof CollectionsStore || ! $entries instanceof EntriesStore) {
        throw new RuntimeException('The Stache has no collections or entries store.');
    }
    $collections->directory($this->contentPath.DIRECTORY_SEPARATOR.'collections');
    $entries->directory($this->contentPath.DIRECTORY_SEPARATOR.'collections');

    app(FaqCollections::class)->ensure();

    // Save an entry with an id, optionally unpublished
    $this->makeEntry = function (string $collection, string $id, array $data, bool $published = true): void {
        /** @var EntryInstance $entry */
        $entry = Entry::make();
        $entry->collection($collection);
        $entry->id($id);
        $entry->slug($id);
        $entry->data($data);
        $entry->published($published);
        $entry->save();
    };

    // The questions' ids of a resolved set, or null when nothing resolved
    $this->questionIds = function (array $value): ?array {
        /** @var array<string, mixed> $value */
        $set = app(FaqResolver::class)->resolve($value);

        return $set === null ? null : array_map(static fn (FaqQuestion $question): string => $question->id, $set->questions);
    };
});

afterEach(function (): void {
    // Remove the test's content files
    File::deleteDirectory($this->contentPath);
});

it('resolves a list to its title, description and items in the list order', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Second?', 'answer' => 'Two.']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'description' => 'About shipping', 'faq_items' => ['item-b', 'item-a']]);

    $set = app(FaqResolver::class)->resolve(['mode' => 'list', 'faq_list' => ['list-a']]);

    if ($set === null) {
        throw new RuntimeException('The list did not resolve.');
    }

    expect($set->title)->toBe('Shipping')
        ->and($set->description)->toBe('About shipping')
        ->and(array_map(static fn (FaqQuestion $question): string => $question->question, $set->questions))->toBe(['Second?', 'First?'])
        ->and($set->questions[0]->answer)->toBe('Two.');
});

it('resolves an ad hoc value to its own title, description and the chosen items in order', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Second?']);

    $set = app(FaqResolver::class)->resolve([
        'mode' => 'ad_hoc',
        'title' => 'Page questions',
        'description' => 'Chosen for this page',
        'faq_items' => ['item-b', 'item-a'],
    ]);

    if ($set === null) {
        throw new RuntimeException('The ad hoc value did not resolve.');
    }

    expect($set->title)->toBe('Page questions')
        ->and($set->description)->toBe('Chosen for this page')
        ->and(array_map(static fn (FaqQuestion $question): string => $question->id, $set->questions))->toBe(['item-b', 'item-a']);
});

it('loads only the selected entries, each by id, and never queries a whole collection', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Second?']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-c', ['title' => 'Not selected']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-a', 'item-b']]);

    // Count the lookups by id, and the queries that run outside one
    $counter = new class(app('stache')) extends EntryRepository
    {
        /** @var list<string> */
        public array $found = [];

        /** The queries that ran outside a lookup by id. */
        public int $outsideQueries = 0;

        private bool $inFind = false;

        /**
         * @param  string  $id
         */
        public function find($id): ?EntryContract
        {
            $this->found[] = $id;
            $this->inFind = true;

            try {
                return parent::find($id);
            } finally {
                $this->inFind = false;
            }
        }

        public function query(): QueryBuilder
        {
            if (! $this->inFind) {
                $this->outsideQueries++;
            }

            /** @var QueryBuilder $builder */
            $builder = parent::query();

            return $builder;
        }
    };
    Entry::swap($counter);

    $set = app(FaqResolver::class)->resolve(['mode' => 'list', 'faq_list' => ['list-a']]);

    expect($set?->questions)->toHaveCount(2)
        ->and($counter->found)->toBe(['list-a', 'item-a', 'item-b'])
        ->and($counter->outsideQueries)->toBe(0);
});

it('leaves out a missing or unpublished entry', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-draft', ['title' => 'Draft?'], false);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-draft', 'item-gone', 'item-a']]);

    expect(($this->questionIds)(['mode' => 'list', 'faq_list' => ['list-a']]))->toBe(['item-a']);
});

it('resolves an unpublished or missing list to nothing', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-draft', ['title' => 'Draft', 'faq_items' => ['item-a']], false);

    expect(($this->questionIds)(['mode' => 'list', 'faq_list' => ['list-draft']]))->toBeNull()
        ->and(($this->questionIds)(['mode' => 'list', 'faq_list' => ['list-gone']]))->toBeNull()
        ->and(($this->questionIds)(['mode' => 'list']))->toBeNull();
});

it('resolves a set with no questions left to nothing', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-draft', ['title' => 'Draft?'], false);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Empty', 'faq_items' => []]);

    expect(($this->questionIds)(['mode' => 'list', 'faq_list' => ['list-a']]))->toBeNull()
        ->and(($this->questionIds)(['mode' => 'ad_hoc', 'title' => 'Page', 'faq_items' => ['item-draft']]))->toBeNull();
});

it('ignores an id that names an entry of another collection', function (): void {
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Not an item']);

    expect(($this->questionIds)(['mode' => 'ad_hoc', 'title' => 'Page', 'faq_items' => ['list-a']]))->toBeNull();
});
