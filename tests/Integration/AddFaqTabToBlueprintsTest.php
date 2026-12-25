<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Facades\Blueprint;
use Statamic\Fields\Blueprint as BlueprintInstance;
use Statamic\Fields\Fields;
use UAMSWeb\Aether\Faqs\Listeners\AddFaqTabToBlueprints;

/**
 * The listener adds the FAQs tab to the blueprints the configuration names, and to no others.
 *
 * @command  vendor/bin/pest tests/Integration/AddFaqTabToBlueprintsTest.php
 */
beforeEach(function (): void {
    // Make a blueprint in a namespace and run the listener over it, as Statamic does when it finds one
    $this->found = function (string $namespace, string $handle): BlueprintInstance {
        /** @var BlueprintInstance $blueprint */
        $blueprint = Blueprint::make($handle);
        $blueprint->setNamespace($namespace);
        $blueprint->setContents([
            'tabs' => [
                'main' => ['display' => 'Main', 'sections' => [['fields' => [['handle' => 'title', 'field' => ['type' => 'text']]]]]],
            ],
        ]);

        event(new EntryBlueprintFound($blueprint));

        return $blueprint;
    };

    // The handles of a blueprint's tabs
    $this->tabHandles = function (BlueprintInstance $blueprint): array {
        $tabs = $blueprint->contents()['tabs'] ?? [];

        return is_array($tabs) ? array_keys($tabs) : [];
    };
});

it('adds the FAQs tab to the clinical location blueprint by default', function (): void {
    $blueprint = ($this->found)('collections.clinical_locations', 'location');

    expect(($this->tabHandles)($blueprint))->toBe(['main', AddFaqTabToBlueprints::TAB])
        ->and($blueprint->hasField(AddFaqTabToBlueprints::FIELD))->toBeTrue();
});

it('adds the tab when the blueprint is found under the slashed namespace', function (): void {
    $blueprint = ($this->found)('collections/clinical_locations', 'location');

    expect(($this->tabHandles)($blueprint))->toBe(['main', AddFaqTabToBlueprints::TAB]);
});

it('leaves a blueprint the configuration does not name alone', function (): void {
    $other = ($this->found)('collections.clinical_locations', 'landing_page');
    $pages = ($this->found)('collections.pages', 'page');

    expect(($this->tabHandles)($other))->toBe(['main'])
        ->and(($this->tabHandles)($pages))->toBe(['main']);
});

it('adds the tab to no blueprint when the configuration is empty', function (): void {
    config(['aether-faqs.blueprints' => []]);

    expect(($this->tabHandles)(($this->found)('collections.clinical_locations', 'location')))->toBe(['main']);
});

it('adds the tab to a collection the configuration opts in', function (): void {
    config(['aether-faqs.blueprints' => ['pages' => ['page']]]);

    expect(($this->tabHandles)(($this->found)('collections.pages', 'page')))->toBe(['main', AddFaqTabToBlueprints::TAB])
        ->and(($this->tabHandles)(($this->found)('collections.clinical_locations', 'location')))->toBe(['main']);
});

it('does not add the tab twice when the blueprint is found again', function (): void {
    $blueprint = ($this->found)('collections.clinical_locations', 'location');

    event(new EntryBlueprintFound($blueprint));

    expect(($this->tabHandles)($blueprint))->toBe(['main', AddFaqTabToBlueprints::TAB]);
});

it('keeps the chosen FAQ set when the entry values are processed', function (): void {
    $blueprint = ($this->found)('collections.clinical_locations', 'location');
    $chosen = ['mode' => 'ad_hoc', 'title' => 'Parking', 'description' => null, 'faq_items' => ['item-a'], 'faq_list' => []];

    /** @var Fields $withValues */
    $withValues = $blueprint->fields()->addValues(['faqs' => $chosen]);
    /** @var Fields $fields */
    $fields = $withValues->process();
    /** @var Collection<string, mixed> $values */
    $values = $fields->values();
    $faqs = $values->get('faqs');

    if (! is_array($faqs)) {
        throw new RuntimeException('The FAQ group did not survive processing.');
    }

    expect($faqs['mode'] ?? null)->toBe('ad_hoc')
        ->and($faqs['title'] ?? null)->toBe('Parking')
        ->and($faqs['faq_items'] ?? null)->toBe(['item-a']);
});
