Create an FAQ item and an FAQ list that pages can include.

## Steps

1. Run `php artisan aether-faqs:install` once, so the `faq_items` and `faq_lists` collections exist.
2. In the Control Panel, open **FAQ Items** and create an item. The title is the question and the answer holds the reply.
3. Open **FAQ Lists** and create a list. Add a title and a description, then choose the items it holds, in the order they should appear.
4. In a blueprint that imports the `aether-faqs::faq` fieldset, choose **List** mode and select the list, or choose **Ad Hoc** mode and pick the items for that page alone.

## Reference

- [Reference](Reference.md): the command, the collections and the fieldset fields this guide used.
