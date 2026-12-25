<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Faqs\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use UAMSWeb\Aether\Faqs\FaqCollections;

/**
 * Create the FAQ collections in the host's content.
 *
 * Safe to run again: a collection that exists is left alone.
 */
#[Description('Create the FAQ Items and FAQ Lists collections when the site does not have them')]
#[Signature('aether-faqs:install')]
final class Install extends Command
{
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
