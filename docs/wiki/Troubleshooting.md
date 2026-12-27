One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The accordion or the structured data shows nothing](#the-accordion-or-the-structured-data-shows-nothing)
- [A question is missing from a set](#a-question-is-missing-from-a-set)
- [The FAQs tab is missing from a blueprint](#the-faqs-tab-is-missing-from-a-blueprint)
- [FAQ Items and FAQ Lists are missing from the Control Panel](#faq-items-and-faq-lists-are-missing-from-the-control-panel)
- [The FAQs block is missing from the picker](#the-faqs-block-is-missing-from-the-picker)
- [A link in an answer has no address in the structured data](#a-link-in-an-answer-has-no-address-in-the-structured-data)
- [Fixed](#fixed)

## The accordion or the structured data shows nothing

`{{ faqs:accordion }}` or `{{ faqs:json_ld }}` leaves nothing in the page, and nothing is logged.

**Cause:** the set has no questions to show. In List mode no list is selected, the list is unpublished or deleted, or none of its items is published. In Ad Hoc mode none of the chosen items is published. The same happens when the tag is given a value that is not in scope, such as a block's set in the page's template.

**Fix:** publish the list and at least one of its items, and pass the tag the field that holds the set, as the [Task guide](Task-guide.md#show-an-faq-set-on-a-page) shows.

## A question is missing from a set

**Cause:** the item is unpublished or deleted. The rest of the set is shown without it.

**Fix:** publish the item, or choose another one.

## The FAQs tab is missing from a blueprint

**Cause:** the add-on adds the tab only to the blueprints named in `aether-faqs.blueprints`, by collection handle and blueprint handle. The default names the `location` blueprint of `clinical_locations` alone.

**Fix:** add the collection and the blueprint to the setting (see [Reference](Reference.md#configuration)). A site that caches its configuration runs `php artisan config:cache` again.

## FAQ Items and FAQ Lists are missing from the Control Panel

**Cause:** the site does not have the two collections yet, or the user has no permission to view them.

**Fix:** run `php artisan aether-faqs:install`, then grant the role the permissions of the `faq_items` and `faq_lists` collections.

## The FAQs block is missing from the picker

**Cause:** `uamsweb_block_faq` is listed in the page builder's `blocks.disabled` setting.

**Fix:** remove the handle from that list.

## A link in an answer has no address in the structured data

**Cause:** the `FAQPage` object keeps an `href` only when it starts with `http://`, `https://` or `mailto:`. A relative link keeps its text and loses its address. The accordion is not affected.

**Fix:** use a full address in the answer when search engines need the link.

## Fixed

Problems fixed in a release are listed here, with the release that fixed them. There are none yet.
