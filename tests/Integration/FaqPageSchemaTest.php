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
use UAMSWeb\Aether\Faqs\FaqCollections;
use UAMSWeb\Aether\Faqs\FaqPageSchema;
use UAMSWeb\Aether\Faqs\Tags\Faqs;

/**
 * The `faqs:json_ld` tag and `FaqPageSchema` describe a resolved FAQ set as `FAQPage` structured data.
 *
 * @command  vendor/bin/pest tests/Integration/FaqPageSchemaTest.php
 */
beforeEach(function (): void {
    // Keep each test's content in a directory of its own, because workers run in parallel
    $this->contentPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-faqs-jsonld-'.uniqid('', true);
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
 * Render the structured data tag the way a template calls it: with the stored set as its `value` parameter.
 *
 * @param  array<string, mixed>|Values  $value  The stored fieldset values, or the object a blueprint field hands a template.
 */
function renderJsonLd(array|Values $value): string
{
    $tag = new Faqs;
    $tag->setProperties([
        'parser' => null,
        'content' => '',
        'context' => new Context([]),
        'params' => ['value' => $value],
        'tag' => 'faqs:json_ld',
        'tag_method' => 'json_ld',
    ]);

    return $tag->jsonLd();
}

// Decode the one JSON-LD object of a rendered `script` element
/**
 * @return array{'@context': string, '@type': string, name: string, description: string, mainEntity: list<array{'@type': string, name: string, acceptedAnswer: array{'@type': string, text: string}}>}
 */
function decodeJsonLd(string $html): array
{
    preg_match('#^<script type="application/ld\+json">(.*)</script>$#s', $html, $match);

    /** @var array{'@context': string, '@type': string, name: string, description: string, mainEntity: list<array{'@type': string, name: string, acceptedAnswer: array{'@type': string, text: string}}>} $decoded */
    $decoded = json_decode($match[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);

    return $decoded;
}

it('describes a List-mode set as a FAQPage whose questions and answers match', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-b', ['title' => 'Second?', 'answer' => 'Two.']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'description' => 'About shipping', 'faq_items' => ['item-b', 'item-a']]);

    $schema = decodeJsonLd(renderJsonLd(['mode' => 'list', 'faq_list' => ['list-a']]));

    expect($schema['@context'])->toBe('https://schema.org')
        ->and($schema['@type'])->toBe('FAQPage')
        ->and($schema['name'])->toBe('Shipping')
        ->and($schema['description'])->toBe('About shipping')
        ->and($schema['mainEntity'])->toHaveCount(2)
        ->and($schema['mainEntity'][0])->toBe([
            '@type' => 'Question',
            'name' => 'Second?',
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Two.'],
        ])
        ->and($schema['mainEntity'][1]['name'])->toBe('First?');
});

it('describes an Ad Hoc set as a FAQPage whose questions and answers match', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);

    $schema = decodeJsonLd(renderJsonLd(['mode' => 'ad_hoc', 'title' => 'Page questions', 'faq_items' => ['item-a']]));

    expect($schema['name'])->toBe('Page questions')
        ->and($schema)->not->toHaveKey('description')
        ->and($schema['mainEntity'][0]['acceptedAnswer']['text'])->toBe('One.');
});

it('emits nothing when there is no set or the set is empty', function (): void {
    expect(renderJsonLd([]))->toBe('')
        ->and(renderJsonLd(['mode' => 'ad_hoc', 'title' => 'Empty', 'faq_items' => []]))->toBe('')
        ->and(renderJsonLd(['mode' => 'list', 'faq_list' => ['missing']]))->toBe('');
});

it('limits a rich-text answer to the markup the guidance permits', function (): void {
    $answer = [
        ['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Bold', 'marks' => [['type' => 'bold']]],
            ['type' => 'text', 'text' => ' and a '],
            ['type' => 'text', 'text' => 'link', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.com/a']]]],
        ]],
    ];
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => $answer]);

    $schema = decodeJsonLd(renderJsonLd(['mode' => 'ad_hoc', 'title' => 'Set', 'faq_items' => ['item-a']]));
    $text = $schema['mainEntity'][0]['acceptedAnswer']['text'];

    expect($text)->toContain('<p>')
        ->and($text)->toContain('<strong>Bold</strong>')
        ->and($text)->toContain('<a href="https://example.com/a">link</a>');
});

it('strips disallowed markup, attributes and unsafe links from answer text', function (): void {
    $schema = new ReflectionMethod(FaqPageSchema::class, 'answerText');
    $instance = app(FaqPageSchema::class);

    $clean = $schema->invoke($instance, '<p class="x" onclick="evil()">Hi <script>alert(1)</script><span>there</span> <a href="javascript:alert(1)">bad</a> <a href="mailto:a@example.com" target="_blank">ok</a></p>');

    expect($clean)->toBe('<p>Hi alert(1)there <a>bad</a> <a href="mailto:a@example.com">ok</a></p>');
});

it('keeps a value from closing the script element', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'What about </script>?', 'answer' => 'One.']);

    $html = renderJsonLd(['mode' => 'ad_hoc', 'title' => 'Set', 'faq_items' => ['item-a']]);

    expect(substr_count($html, '</script>'))->toBe(1)
        ->and(decodeJsonLd($html)['mainEntity'][0]['name'])->toBe('What about </script>?');
});

it('describes a set held in the Values object a blueprint field hands a template', function (): void {
    ($this->makeEntry)(FaqCollections::ITEMS, 'item-a', ['title' => 'First?', 'answer' => 'One.']);
    ($this->makeEntry)(FaqCollections::LISTS, 'list-a', ['title' => 'Shipping', 'faq_items' => ['item-a']]);

    $html = renderJsonLd(new Values(['mode' => new Value('list'), 'faq_list' => new Value('list-a')]));

    expect($html)->toContain('"@type":"FAQPage"')
        ->and($html)->toContain('First?');
});
