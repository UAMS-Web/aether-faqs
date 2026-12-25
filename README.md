# Aether FAQs

A Statamic add-on that holds a global FAQ library: questions and answers that editors maintain once, and that pages include as a whole list or curate by hand. It is its own package so a site installs it only when it needs FAQs (`UAMS-Web/aether-faqs#1`).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later
- `uams-web/aether-page-builder`, which Composer installs with the add-on and which offers the FAQs block

## Installation

```bash
composer require uams-web/aether-faqs
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-faqs-config
```

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest.
