<?php

declare(strict_types=1);

use Statamic\Entries\Collection as CollectionInstance;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use UAMSWeb\Aether\Faqs\FaqCollections;

/**
 * The FAQ library's blueprints, fieldset and collections.
 *
 * @command  vendor/bin/pest tests/Integration/FaqLibraryTest.php
 */
beforeEach(function (): void {
    // Keep each test's collections in a directory of its own, because workers run in parallel
    $this->contentPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aether-faqs-'.uniqid('', true);
    mkdir($this->contentPath, 0777, true);
    config(['statamic.stache.stores.collections.directory' => $this->contentPath]);
    app('stache')->store('collections')->directory($this->contentPath);

    // The fields of the first blueprint a collection serves
    $this->blueprintFields = function (string $collection): Fields {
        $blueprint = Blueprint::in('collections/'.$collection)->first();
        assert($blueprint !== null);

        return $blueprint->fields();
    };

    // One field by handle
    $this->field = function (Fields $fields, string $handle): Field {
        $field = $fields->get($handle);
        assert($field instanceof Field);

        return $field;
    };

    // A collection by handle
    $this->collection = function (string $handle): CollectionInstance {
        $collection = Collection::findByHandle($handle);
        assert($collection instanceof CollectionInstance);

        return $collection;
    };
});

afterEach(function (): void {
    // Remove the test's collection files
    foreach (glob($this->contentPath.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($this->contentPath);
});

it('serves the item blueprint with a question, an answer and the lists that include it', function (): void {
    $fields = ($this->blueprintFields)(FaqCollections::ITEMS);

    expect(($this->field)($fields, 'title')->type())->toBe('text')
        ->and(($this->field)($fields, 'answer')->type())->toBe('bard')
        ->and(($this->field)($fields, 'faq_list')->get('collections'))->toBe([FaqCollections::LISTS]);
});

it('serves the list blueprint with a title, a description and the items it holds', function (): void {
    $fields = ($this->blueprintFields)(FaqCollections::LISTS);

    expect(($this->field)($fields, 'title')->type())->toBe('text')
        ->and(($this->field)($fields, 'description')->type())->toBe('bard')
        ->and(($this->field)($fields, 'faq_items')->get('collections'))->toBe([FaqCollections::ITEMS]);
});

it('ships a fieldset whose List and Ad Hoc fields each show for their own mode', function (): void {
    $fieldset = Fieldset::find('aether-faqs::faq');
    assert($fieldset !== null);
    $fields = $fieldset->fields();

    $options = ($this->field)($fields, 'mode')->get('options');
    assert(is_array($options));

    expect(($this->field)($fields, 'mode')->type())->toBe('radio')
        ->and(array_keys($options))->toBe(['list', 'ad_hoc'])
        ->and(($this->field)($fields, 'mode')->get('default'))->toBe('list')
        ->and(($this->field)($fields, 'faq_list')->get('collections'))->toBe([FaqCollections::LISTS])
        ->and(($this->field)($fields, 'faq_list')->get('max_items'))->toBe(1)
        ->and(($this->field)($fields, 'faq_list')->get('if'))->toBe(['mode' => 'equals list'])
        ->and(($this->field)($fields, 'title')->get('if'))->toBe(['mode' => 'equals ad_hoc'])
        ->and(($this->field)($fields, 'description')->get('if'))->toBe(['mode' => 'equals ad_hoc'])
        ->and(($this->field)($fields, 'faq_items')->get('collections'))->toBe([FaqCollections::ITEMS])
        ->and(($this->field)($fields, 'faq_items')->get('if'))->toBe(['mode' => 'equals ad_hoc']);
});

it('creates both collections without routes when the site has neither', function (): void {
    expect(app(FaqCollections::class)->ensure())->toBe([FaqCollections::ITEMS, FaqCollections::LISTS]);

    foreach ([FaqCollections::ITEMS, FaqCollections::LISTS] as $handle) {
        expect(($this->collection)($handle)->route('default'))->toBeNull();
    }
});

it('leaves a collection the site already has exactly as it is', function (): void {
    $existing = Collection::make(FaqCollections::ITEMS);
    assert($existing instanceof CollectionInstance);
    $existing->title('Site Questions')->routes('/questions/{slug}')->save();

    expect(app(FaqCollections::class)->ensure())->toBe([FaqCollections::LISTS])
        ->and(($this->collection)(FaqCollections::ITEMS)->title())->toBe('Site Questions')
        ->and(($this->collection)(FaqCollections::ITEMS)->route('default'))->toBe('/questions/{slug}');
});

it('creates nothing on a second run', function (): void {
    app(FaqCollections::class)->ensure();

    expect(app(FaqCollections::class)->ensure())->toBe([]);
});

it('reports what the install command created, then that nothing was left to create', function (): void {
    $this->artisan('aether-faqs:install')
        ->expectsOutputToContain('Created the collections: faq_items, faq_lists.')
        ->assertSuccessful();

    $this->artisan('aether-faqs:install')
        ->expectsOutputToContain('The FAQ collections already exist. Nothing was changed.')
        ->assertSuccessful();
});
