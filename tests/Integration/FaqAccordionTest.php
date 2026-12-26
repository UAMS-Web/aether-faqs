<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Statamic\Entries\Entry as EntryInstance;
use Statamic\Facades\Entry;
use Statamic\Fields\Value;
use Statamic\Fields\Values;
use Statamic\Stache\Stores\CollectionsStore;
use Statamic\Stache\Stores\EntriesStore;
use Statamic\Tags\Context;
use UAMSWeb\Aether\Faqs\FaqAnchors;
use UAMSWeb\Aether\Faqs\FaqCollections;
use UAMSWeb\Aether\Faqs\Tags\Faqs;

/**
 * The `faqs:accordion` tag renders a resolved FAQ set as an accordion.
 *
 * @command  vendor/bin/pest tests/Integration/FaqAccordionTest.php
 */
beforeEach(function (): void {
    // Keep each test's content in a directory of its own, because workers run in parallel
    $this->contentPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-faqs-accordion-'.uniqid('', true);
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

});

afterEach(function (): void {
    // Remove the test's content files
    File::deleteDirectory($this->contentPath);
});

/**
 * Render the tag the way a template calls it: with the stored set as its `value` parameter.
 *
 * @param  array<string, mixed>|Values  $value  The stored fieldset values, or the object a blueprint field hands a template.
 */
function renderAccordion(array|Values $value): string
{
    $tag = new Faqs;
    $tag->setProperties([
        'parser' => null,
        'content' => '',
        'context' => new Context([]),
        'params' => ['value' => $value],
        'tag' => 'faqs:accordion',
        'tag_method' => 'accordion',
    ]);

    return $tag->accordion();
}

it('renders every question collapsed, with the set title and description', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Second?', 'answer' => 'Two.']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'description' => 'About shipping', 'faq_items' => ['item-a', 'item-b']]);

    $html = renderAccordion(['mode' => 'list', 'faq_list' => ['list-a']]);

    expect(substr_count($html, '<details'))->toBe(2)
        ->and($html)->not->toContain('<details open')
        ->and($html)->not->toContain(' open>')
        ->and($html)->toContain('<summary class="aether-faqs__question">First?</summary>')
        ->and($html)->toContain('Shipping')
        ->and($html)->toContain('About shipping');
});

it('gives each wrapper the id faq-<id>', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);

    $html = renderAccordion(['mode' => 'ad_hoc', 'title' => 'Set', 'faq_items' => ['item-a']]);

    expect($html)->toContain('id="faq-item-a"');
});

it('suffixes the id of a question that appears again on the same page', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    $value = ['mode' => 'ad_hoc', 'title' => 'Set', 'faq_items' => ['item-a']];

    $first = renderAccordion($value);
    $second = renderAccordion($value);

    expect($first)->toContain('id="faq-item-a"')
        ->and($second)->toContain('id="faq-item-a-2"')
        ->and($second)->not->toContain('id="faq-item-a"');
});

it('starts the numbering again for a new request', function (): void {
    expect(app(FaqAnchors::class)->claim('item-a'))->toBe('faq-item-a')
        ->and(app(FaqAnchors::class)->claim('item-a'))->toBe('faq-item-a-2');

    app()->forgetScopedInstances();

    expect(app(FaqAnchors::class)->claim('item-a'))->toBe('faq-item-a');
});

it('carries a visible focus style once per page', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    $value = ['mode' => 'ad_hoc', 'title' => 'Set', 'faq_items' => ['item-a']];

    $first = renderAccordion($value);
    $second = renderAccordion($value);

    expect($first)->toContain('summary:focus-visible{outline:3px solid currentColor')
        ->and($second)->not->toContain('focus-visible');
});

it('renders nothing for a set with no questions', function (): void {
    expect(trim(renderAccordion(['mode' => 'ad_hoc', 'title' => 'Empty', 'faq_items' => []])))->toBe('')
        ->and(trim(renderAccordion(['mode' => 'list', 'faq_list' => ['missing']])))->toBe('');
});

it('registers the tag under the faqs handle', function (): void {
    expect(app('statamic.tags')['faqs'])->toBe(Faqs::class);
});

it('renders a set held in the Values object a blueprint field hands a template', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-a']]);

    $html = renderAccordion(new Values(['mode' => new Value('list'), 'faq_list' => new Value('list-a')]));

    expect($html)->toContain('<summary class="aether-faqs__question">First?</summary>')
        ->and($html)->toContain('Shipping');
});
