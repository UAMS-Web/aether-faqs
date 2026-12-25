<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Listeners;

use Statamic\Events\EntryBlueprintFound;
use Statamic\Fields\Blueprint;

/**
 * Add an FAQs tab to the entry blueprints the host has named in `aether-faqs.blueprints`.
 *
 * The tab holds the `aether-faqs::faq` fieldset inside a `faqs` group, so the chosen set is
 * stored under one key of the entry, with the fieldset's own handles unchanged, and cannot
 * collide with a field the blueprint already has, such as `title`. A blueprint of any other
 * collection, or of a collection the site does not have, is left alone, and a blueprint that
 * already has the tab is not changed again.
 */
final class AddFaqTabToBlueprints
{
    /**
     * The handle of the tab the listener adds.
     */
    public const string TAB = 'faqs';

    /**
     * The handle of the group field that holds the fieldset's values on the entry.
     */
    public const string FIELD = 'faqs';

    /**
     * Add the tab to the blueprint when the configuration names it.
     *
     * @param  EntryBlueprintFound  $event  The event Statamic dispatches when it finds an entry blueprint.
     */
    public function handle(EntryBlueprintFound $event): void
    {
        $blueprint = $event->blueprint;

        // Leave a blueprint the configuration does not name alone
        if (! $blueprint instanceof Blueprint || ! $this->isTarget($blueprint)) {
            return;
        }

        $contents = $blueprint->contents();
        $tabs = is_array($contents['tabs'] ?? null) ? $contents['tabs'] : [];

        // A blueprint that already has the tab is already done
        if (array_key_exists(self::TAB, $tabs)) {
            return;
        }

        $tabs[self::TAB] = [
            'display' => 'FAQs',
            'sections' => [
                [
                    'fields' => [
                        [
                            'handle' => self::FIELD,
                            'field' => [
                                'type' => 'group',
                                'display' => 'FAQs',
                                'instructions' => 'The set of questions to show on this page.',
                                'fullscreen' => false,
                                'border' => false,
                                'fields' => [
                                    ['import' => 'aether-faqs::faq'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $contents['tabs'] = $tabs;

        $blueprint->setContents($contents);
    }

    /**
     * Whether the configuration names the blueprint's collection and handle.
     */
    private function isTarget(Blueprint $blueprint): bool
    {
        $namespace = $blueprint->namespace();
        $targets = config('aether-faqs.blueprints');

        if (! is_string($namespace) || ! is_array($targets)) {
            return false;
        }

        // A collection's blueprints are served under `collections.<handle>`, and found under `collections/<handle>`
        $collection = str_replace('/', '.', $namespace);
        if (! str_starts_with($collection, 'collections.')) {
            return false;
        }

        $handles = $targets[substr($collection, strlen('collections.'))] ?? null;

        return is_array($handles) && in_array($blueprint->handle(), $handles, true);
    }
}
