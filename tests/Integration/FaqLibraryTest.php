<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Statamic\Entries\Collection as CollectionInstance;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Blueprint as BlueprintInstance;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fields\Fieldset as FieldsetInstance;
use Statamic\Stache\Stores\CollectionsStore;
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
    $store = app('stache')->store('collections');
    if (! $store instanceof CollectionsStore) {
        throw new RuntimeException('The Stache has no collections store.');
    }
    $store->directory($this->contentPath);

    // The fields of the first blueprint a collection serves
    $this->blueprintFields = function (string $collection): Fields {
        $blueprint = Blueprint::in('collections/'.$collection)->first();
        if (! $blueprint instanceof BlueprintInstance) {
            throw new RuntimeException("No blueprint is served for the {$collection} collection.");
        }

        return $blueprint->fields();
    };

    // One field by handle
    $this->field = function (Fields $fields, string $handle): Field {
        $field = $fields->get($handle);
        if (! $field instanceof Field) {
            throw new RuntimeException("The blueprint has no {$handle} field.");
        }

        return $field;
    };

    // A collection by handle
    $this->collection = function (string $handle): CollectionInstance {
        $collection = Collection::findByHandle($handle);
        if (! $collection instanceof CollectionInstance) {
            throw new RuntimeException("The site has no {$handle} collection.");
        }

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
    if (! $fieldset instanceof FieldsetInstance) {
        throw new RuntimeException('The add-on serves no FAQ fieldset.');
    }
    $fields = $fieldset->fields();

    $options = ($this->field)($fields, 'mode')->get('options');
    if (! is_array($options)) {
        throw new RuntimeException('The mode field has no options.');
    }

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
    if (! $existing instanceof CollectionInstance) {
        throw new RuntimeException('Statamic did not make a collection.');
    }
    $existing->title('Site Questions');
    $existing->routes('/questions/{slug}');
    $existing->save();

    expect(app(FaqCollections::class)->ensure())->toBe([FaqCollections::LISTS])
        ->and(($this->collection)(FaqCollections::ITEMS)->title())->toBe('Site Questions')
        ->and(($this->collection)(FaqCollections::ITEMS)->route('default'))->toBe('/questions/{slug}');
});

it('creates nothing on a second run', function (): void {
    app(FaqCollections::class)->ensure();

    expect(app(FaqCollections::class)->ensure())->toBe([]);
});

it('reports what the install command created, then that nothing was left to create', function (): void {
    expect(Artisan::call('aether-faqs:install'))->toBe(0)
        ->and(Artisan::output())->toContain('Created the collections: faq_items, faq_lists.')
        ->and(Artisan::call('aether-faqs:install'))->toBe(0)
        ->and(Artisan::output())->toContain('The FAQ collections already exist. Nothing was changed.');
});
