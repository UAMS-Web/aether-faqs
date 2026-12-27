The collections, command and fieldset that the add-on provides.

## Command

| Command | Effect |
| --- | --- |
| `php artisan aether-faqs:install` | Creates the `faq_items` and `faq_lists` collections when the site lacks them. A collection that already exists is left as it is, so the command is safe to run again. It prints which collections it created, or that nothing was changed. |

The collections are created without routes, because an FAQ item or list is shown through the page that selects it and has no address of its own.

## Collections

| Collection | Blueprint | Fields |
| --- | --- | --- |
| `faq_items` | `faq_item` | `title` (the question, required), `answer` (Bard, required), `faq_list` (entries, limited to `faq_lists`) |
| `faq_lists` | `faq_list` | `title` (required), `description` (Bard), `faq_items` (entries, limited to `faq_items`) |

The add-on serves both blueprints, so a host adds nothing by hand.

The two sides of the relation are kept in step. Saving a list adds it to each item it names and removes it from each item it no longer names, and saving an item does the same for its lists. The other entry is saved without firing events.

## Configuration

Publish the file with `php artisan vendor:publish --tag=aether-faqs-config`, then set the key in `config/aether-faqs.php`.

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `blueprints` | A map of collection handle to a list of blueprint handles | `clinical_locations` with `location` | The add-on adds an `FAQs` tab holding the fieldset, in a `faq` group, to each blueprint named here. A collection the site lacks is ignored, and an empty array adds the tab nowhere. |

```php
// config/aether-faqs.php
return [
    'blueprints' => [
        'clinical_locations' => ['location'],
        'pages' => ['page'],
    ],
];
```

## The `aether-faqs::faq` fieldset

Import the fieldset into the blueprint of any collection that should carry an FAQ set.

| Field | Shown when | Effect |
| --- | --- | --- |
| `mode` | always | Chooses `list` (List) or `ad_hoc` (Ad Hoc). The default is `list`. |
| `faq_list` | `mode` is `list` | Selects one FAQ list. Required in List mode. |
| `title` | `mode` is `ad_hoc` | The heading of the set. |
| `description` | `mode` is `ad_hoc` | The text shown under the heading. |
| `faq_items` | `mode` is `ad_hoc` | The chosen FAQ items, in the chosen order. Required in Ad Hoc mode. |

## Resolving a selected set

`UAMSWeb\Aether\Faqs\FaqResolver::resolve(array $value)` takes the values the fieldset stored and returns a `FaqSet`, or `null` when nothing is left to show.

| Mode | Title and description | Questions |
| --- | --- | --- |
| `list` | From the selected FAQ list | The list's items, in the list's order |
| `ad_hoc` | From the fieldset's own `title` and `description` | The fieldset's `faq_items`, in the chosen order |

A `FaqSet` holds `title`, `description` and `questions`. Each `FaqQuestion` holds the item's `id`, its `question` (the item's title) and its stored `answer`. `description` and `answer` are the stored Bard values, left for the view to augment.

The resolver loads only the selected entries, each by id, and runs no query over a whole collection. A missing or unpublished entry is left out, and a set with no questions left resolves to `null`.

## The accordion tag

`{{ faqs:accordion :value="<stored set>" }}` resolves the set with `FaqResolver` and renders the `aether-faqs::accordion` view. The view can be overridden by placing a file at `resources/views/vendor/aether-faqs/accordion.blade.php` in the host.

| Part | Markup |
| --- | --- |
| Set title | `h2.aether-faqs__title`, when the set has a title |
| Set description | `div.aether-faqs__description`, when the set has one |
| Question | `details.aether-faqs__item`, collapsed, with `id="faq-<id>"` |
| Question text | `summary.aether-faqs__question` |
| Answer | `div.aether-faqs__answer`, the augmented Bard value |

When the same question appears more than once on a page, each later copy takes a numeric suffix (`faq-<id>-2`, `faq-<id>-3`), so no two ids match. The numbering starts again for each request.

The first accordion on a page also emits a `style` element that gives the accordion's `summary` elements a visible focus outline (`.aether-faqs summary:focus-visible`). A host with a Content Security Policy that blocks inline styles can restyle the same selector in its own stylesheet. A set with no questions renders nothing.

## FAQPage structured data

`{{ faqs:json_ld :value="<stored set>" }}` resolves the set with `FaqResolver` and renders one `script` element of type `application/ld+json`. It renders nothing when the set has no questions. The object is separate from any other JSON-LD on the page.

| Property | Value |
| --- | --- |
| `@type` | `FAQPage` |
| `name` | The set's title, when it has one |
| `description` | The set's description as plain text, when it has one |
| `mainEntity` | One `Question` per item, in display order |
| `Question.name` | The item's question |
| `Question.acceptedAnswer` | An `Answer` whose `text` is the item's answer |

Answer text keeps only the markup Google's FAQPage guidance permits: `h1` to `h6`, `br`, `ol`, `ul`, `li`, `a`, `p`, `div`, `b`, `strong`, `i` and `em`. No attribute survives except an `http`, `https` or `mailto` `href` on a link. The JSON is encoded so that no value can close the `script` element.

## The page builder block

The add-on registers one block, `uamsweb_block_faq`, with `uams-web/aether-page-builder`, which it requires. The block is listed as **FAQs** in the Reusable Content group.

| Field | Handle | Notes |
| --- | --- | --- |
| Background Color | `background_color` | The page builder's simple background choices |
| FAQs | `faq` | A group holding the `aether-faqs::faq` fieldset, so the block stores the set under `faq` |

The block's view is `resources/views/page_builder/_uamsweb_block_faq.antlers.html`. It wraps `{{ faqs:accordion :value="faq" }}` in the page builder's block wrapper, so a set with no questions leaves an empty wrapper and no accordion. A site turns the block off by its handle in the page builder's configuration.

