<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\View;
use Statamic\Events\EntryBlueprintFound;
use Statamic\Events\EntrySaved;
use Statamic\Facades\Blueprint;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Tags\Tags;
use UAMSWeb\Aether\Faqs\Console\Install;
use UAMSWeb\Aether\Faqs\Listeners\AddFaqTabToBlueprints;
use UAMSWeb\Aether\Faqs\Listeners\SyncFaqRelations;
use UAMSWeb\Aether\Faqs\Tags\Faqs;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Register the add-on's tags, fieldtypes, listeners, routes and
 * the like here, using the properties `AddonServiceProvider` documents, or in
 * `bootAddon()` for anything that needs Statamic booted first.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The handle of the page builder block, which is also its fieldset and view name.
     */
    public const string BLOCK = 'uamsweb_block_faq';

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // The one marker below removes all four item mutants, for that one reason.
    // check-mutate-ignore-breadth reports a marker that removes more than one, so it is recorded
    // in tests/mutate-ignore-breadth.baseline.json; remove that entry when the marker goes.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * The artisan commands the add-on registers.
     *
     * @var list<class-string<Command>>
     */
    protected $commands = [
        Install::class,
    ];

    /**
     * The Antlers tags the add-on registers.
     *
     * @var list<class-string<Tags>>
     */
    protected $tags = [
        Faqs::class,
    ];

    /**
     * The listeners the add-on registers, by event.
     *
     * @var array<class-string, list<class-string>>
     */
    protected $listen = [
        EntryBlueprintFound::class => [AddFaqTabToBlueprints::class],
        EntrySaved::class => [SyncFaqRelations::class],
    ];

    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Offer the FAQ block in the page builder, and serve its view after the host's own views
        app(BlockRegistry::class)->registerBlock(self::BLOCK, 'aether-faqs::'.self::BLOCK, [
            'display' => 'FAQs',
            'instructions' => 'A FAQ list or a set of questions chosen for this page, shown as an accordion.',
            'group' => 'reusable_content',
        ]);
        View::addLocation(dirname(__DIR__).'/resources/views');

        // One anchor registry per request, so repeated questions on a page get distinct ids
        $this->app->scoped(FaqAnchors::class);

        // Serve the FAQ blueprints as the collections' own, with their handles unchanged. Statamic finds a
        // collection's files under the dotted name and reads each file under the slashed name it was asked
        // for (`Blueprint::in('collections/<handle>')`), so both names are registered.
        foreach ([FaqCollections::ITEMS, FaqCollections::LISTS] as $collection) {
            $directory = dirname(__DIR__)."/resources/collection-blueprints/{$collection}";
            Blueprint::addNamespace("collections.{$collection}", $directory);
            Blueprint::addNamespace("collections/{$collection}", $directory);
        }
    }
}
