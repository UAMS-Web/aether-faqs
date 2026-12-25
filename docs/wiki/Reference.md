The collections, command and fieldset that the add-on provides.

## Command

| Command | Effect |
| --- | --- |
| `php artisan aether-faqs:install` | Creates the `faq_items` and `faq_lists` collections when the site lacks them. A collection that already exists is left as it is, so the command is safe to run again. It prints which collections it created, or that nothing was changed. |

The collections are created without routes, because an FAQ item or list is shown through the page that selects it and has no address of its own.

## Collections

| Collection | Blueprint | Fields |
| --- | --- | --- |
| `faq_items` | `faq_item` | `title` (the question), `answer` (Bard), `faq_list` (entries, limited to `faq_lists`) |
| `faq_lists` | `faq_list` | `title`, `description` (Bard), `faq_items` (entries, limited to `faq_items`) |

The add-on serves both blueprints, so a host adds nothing by hand.

## The `aether-faqs::faq` fieldset

Import the fieldset into the blueprint of any collection that should carry an FAQ set.

| Field | Shown when | Effect |
| --- | --- | --- |
| `mode` | always | Chooses `list` (List) or `ad_hoc` (Ad Hoc). The default is `list`. |
| `faq_list` | `mode` is `list` | Selects one FAQ list. Required in List mode. |
| `title` | `mode` is `ad_hoc` | The heading of the set. |
| `description` | `mode` is `ad_hoc` | The text shown under the heading. |
| `faq_items` | `mode` is `ad_hoc` | The chosen FAQ items, in the chosen order. |
