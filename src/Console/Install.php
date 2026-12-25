<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Console;

use Illuminate\Console\Command;
use UAMSWeb\Aether\Faqs\FaqCollections;

/**
 * Create the FAQ collections in the host's content.
 *
 * Safe to run again: a collection that exists is left alone.
 */
final class Install extends Command
{
    /**
     * The command's name and options.
     *
     * @var string
     */
    protected $signature = 'aether-faqs:install';

    /**
     * What the command does, as `php artisan list` shows it.
     *
     * @var string
     */
    protected $description = 'Create the FAQ Items and FAQ Lists collections when the site does not have them';

    /**
     * Create the missing collections and say which ones they were.
     *
     * @param  FaqCollections  $collections  The service that creates the collections.
     * @return int The command's exit status, always success: a collection that exists is not a failure.
     */
    public function handle(FaqCollections $collections): int
    {
        $created = $collections->ensure();

        // Say what changed, or that nothing needed to
        if ($created === []) {
            $this->components->info('The FAQ collections already exist. Nothing was changed.');

            return self::SUCCESS;
        }

        $this->components->info('Created the collections: '.implode(', ', $created).'.');

        return self::SUCCESS;
    }
}
