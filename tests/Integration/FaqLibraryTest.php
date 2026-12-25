<?php

declare(strict_types=1);

use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Fieldset;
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
});

afterEach(function (): void {
    // Remove the test's collection files
    foreach (glob($this->contentPath.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($this->contentPath);
});

it('serves the item blueprint with a question, an answer and the lists that include it', function (): void {
    $blueprint = Blueprint::in('collections/'.FaqCollections::ITEMS)->first();

    expect($blueprint)->not->toBeNull()
        ->and($blueprint->handle())->toBe('faq_item')
        ->and($blueprint->field('title')->type())->toBe('text')
        ->and($blueprint->field('answer')->type())->toBe('bard')
        ->and($blueprint->field('faq_list')->get('collections'))->toBe([FaqCollections::LISTS]);
});

it('serves the list blueprint with a title, a description and the items it holds', function (): void {
    $blueprint = Blueprint::in('collections/'.FaqCollections::LISTS)->first();

    expect($blueprint)->not->toBeNull()
        ->and($blueprint->handle())->toBe('faq_list')
        ->and($blueprint->field('title')->type())->toBe('text')
        ->and($blueprint->field('description')->type())->toBe('bard')
        ->and($blueprint->field('faq_items')->get('collections'))->toBe([FaqCollections::ITEMS]);
});

it('ships a fieldset whose List and Ad Hoc fields each show for their own mode', function (): void {
    $fieldset = Fieldset::find('aether-faqs::faq');

    expect($fieldset)->not->toBeNull();

    $fields = $fieldset->fields();

    expect($fields->get('mode')->type())->toBe('radio')
        ->and(array_keys($fields->get('mode')->get('options')))->toBe(['list', 'ad_hoc'])
        ->and($fields->get('mode')->get('default'))->toBe('list')
        ->and($fields->get('faq_list')->get('collections'))->toBe([FaqCollections::LISTS])
        ->and($fields->get('faq_list')->get('max_items'))->toBe(1)
        ->and($fields->get('faq_list')->get('if'))->toBe(['mode' => 'equals list'])
        ->and($fields->get('title')->get('if'))->toBe(['mode' => 'equals ad_hoc'])
        ->and($fields->get('description')->get('if'))->toBe(['mode' => 'equals ad_hoc'])
        ->and($fields->get('faq_items')->get('collections'))->toBe([FaqCollections::ITEMS])
        ->and($fields->get('faq_items')->get('if'))->toBe(['mode' => 'equals ad_hoc']);
});

it('creates both collections without routes when the site has neither', function (): void {
    expect(app(FaqCollections::class)->ensure())->toBe([FaqCollections::ITEMS, FaqCollections::LISTS]);

    foreach ([FaqCollections::ITEMS, FaqCollections::LISTS] as $handle) {
        $collection = Collection::findByHandle($handle);

        expect($collection)->not->toBeNull()
            ->and($collection->route('default'))->toBeNull();
    }
});

it('leaves a collection the site already has exactly as it is', function (): void {
    Collection::make(FaqCollections::ITEMS)->title('Site Questions')->routes('/questions/{slug}')->save();

    expect(app(FaqCollections::class)->ensure())->toBe([FaqCollections::LISTS])
        ->and(Collection::findByHandle(FaqCollections::ITEMS)->title())->toBe('Site Questions')
        ->and(Collection::findByHandle(FaqCollections::ITEMS)->route('default'))->toBe('/questions/{slug}');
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
