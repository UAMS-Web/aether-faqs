<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;
use UAMSWeb\Aether\Faqs\Listeners\AddFaqTabToBlueprints;
use UAMSWeb\Aether\Faqs\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * The FAQ block is offered in the page builder and shows the chosen set as the accordion.
 *
 * @command  vendor/bin/pest tests/Integration/FaqBlockTest.php
 */
it('registers the FAQ block with the page builder', function (): void {
    $registry = app(BlockRegistry::class);

    expect($registry->handles(BlockRegistry::BLOCK))->toContain(ServiceProvider::BLOCK);
});

it('holds the FAQ fieldset in a group of its fieldset', function (): void {
    $fieldset = Yaml::parseFile(dirname(__DIR__, 2).'/resources/fieldsets/'.ServiceProvider::BLOCK.'.yaml');

    /** @var array{fields: list<array{handle: string, field: array{type?: string, fields?: list<array{import?: string}>}}>} $fieldset */
    $faqs = collect($fieldset['fields'])->firstWhere('handle', 'faq');

    expect(collect($fieldset['fields'])->pluck('handle')->all())->toBe(['background_color', 'faq'])
        ->and($faqs['field']['type'] ?? null)->toBe('group')
        ->and($faqs['field']['fields'] ?? null)->toBe([['import' => 'aether-faqs::faq']]);
});

it('renders the chosen set through the accordion tag', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/page_builder/_'.ServiceProvider::BLOCK.'.antlers.html');

    expect($view)->toContain('{{ faqs:accordion :value="faq" }}');
});

it('does not store the set under the handle of the tag that renders it', function (): void {
    // Antlers reads `faqs:accordion` as a path into a `faqs` variable when one is in scope, so a field named
    // after the tag leaves the tag uncalled and the block empty.
    expect(AddFaqTabToBlueprints::FIELD)->not->toBe('faqs');

    $fieldset = Yaml::parseFile(dirname(__DIR__, 2).'/resources/fieldsets/'.ServiceProvider::BLOCK.'.yaml');

    /** @var array{fields: list<array{handle: string}>} $fieldset */
    expect(collect($fieldset['fields'])->pluck('handle')->all())->not->toContain('faqs');
});
