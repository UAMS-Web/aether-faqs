Create an FAQ item and an FAQ list that pages can include.

## Steps

1. Run `php artisan aether-faqs:install` once, so the `faq_items` and `faq_lists` collections exist.
2. In the Control Panel, open **FAQ Items** and create an item. The title is the question and the answer holds the reply.
3. Open **FAQ Lists** and create a list. Add a title and a description, then choose the items it holds, in the order they should appear.
4. In a blueprint that imports the `aether-faqs::faq` fieldset, choose **List** mode and select the list, or choose **Ad Hoc** mode and pick the items for that page alone.

## Add an FAQ set to a location

Once `aether-clinical` is installed, the add-on adds an **FAQs** tab to the location blueprint on its own.

1. Open a location in the Control Panel and choose the **FAQs** tab.
2. Choose **List** mode and select a saved FAQ list, or choose **Ad Hoc** mode and pick the items for this location alone.
3. Save the location. The chosen set is stored on the location under `faq`.

To add the tab to another collection, list its blueprint under `blueprints` in `config/aether-faqs.php`. The [Reference](Reference.md) lists the setting.

## Show an FAQ set on a page

In the template, pass the stored set to the `faqs:accordion` tag. For the location example above, the set is stored under `faq`:

```antlers
{{ faqs:accordion :value="faq" }}
```

The tag renders the set's title and description, then each question as a collapsed `details` element. A question can be linked to by its id, `faq-<id>`. A link to that id moves the page to the question, which stays collapsed until the reader opens it. The tag renders nothing when the set has no questions. The [Reference](Reference.md) lists the markup and the focus style.

## Add an FAQ block to a page

The add-on offers an **FAQs** block in the page builder, under Reusable Content.

1. Edit a page that uses the page builder and add the **FAQs** block.
2. Choose a background color, then **List** mode and a saved FAQ list, or **Ad Hoc** mode and the items for this page alone.
3. Save the page. The block shows the set as the accordion.

A host that keeps its own `page_builder/_uamsweb_block_faq` view keeps it, because the add-on's view is looked up last. To describe the same set to search engines, place `{{ faqs:json_ld :value="faq" }}` in the host's own copy of that view. The block's set is in scope only inside the block's view, so the tag finds nothing in the page's template.

## Describe an FAQ set to search engines

Place the structured data tag in the page's head or body, next to the accordion:

```antlers
{{ faqs:json_ld :value="faq" }}
```

It emits a `FAQPage` object built from the same set, and nothing when the set is empty. The [Reference](Reference.md) lists what it contains.

## Reference

- [Reference](Reference.md): the command, the collections and the fieldset fields this guide used.
