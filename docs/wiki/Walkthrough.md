By the end of this page you will have an FAQ list with two questions, ready for a page to select.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-faqs#installation)) in a Statamic site you can sign in to as an editor.

## 1. Create the collections

Run `php artisan aether-faqs:install`. It reports the collections it created, `faq_items` and `faq_lists`. Running it again reports that nothing was changed.

## 2. Add two questions

In the Control Panel, open **FAQ Items** and create two items. Give each a question as its title and a reply as its answer.

## 3. Group them in a list

Open **FAQ Lists** and create a list titled for the topic. Choose the two items. The list now holds both questions in the order chosen.

**Note:** a page that should carry an FAQ set needs the `aether-faqs::faq` fieldset in its blueprint. The [Reference](Reference.md) lists its fields.

## Go further

- [Task guide](Task-guide.md): create items and lists, choose between List and Ad Hoc mode, and show a set on a page as an accordion, a page builder block and `FAQPage` structured data.
