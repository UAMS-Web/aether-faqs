# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently relitigating a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-12-05: A template repository skips the wiki currency check (#134)

**Decision.** `publish-wiki.yml` runs `check-wiki-current.mjs` before publishing, except where `github.event.repository.is_template` is true.

**Why.** The template's `docs/wiki/` pages are skeletons that hold placeholder text on purpose, so the check would fail every publish there. A generated repository is not a template, so its copy of the workflow runs the check with no edit. If the field were ever absent from the event, the check would run, which fails the publish and leaves the wiki as it was.

**Rejected.** A condition on the repository name: a rename of the template's name through a generated repository's files could carry the skip into it. Filling in the skeletons so that they pass: the placeholder text is what an add-on replaces. Removing the step from the template's copy: the add-ons would not inherit it.

**Companion.** `UAMS-Web/statamic-addon-template#134`.

## 2026-12-10: The FAQ library is its own add-on (repository setup)

**Decision.** `aether-faqs` (package `uams-web/aether-faqs`, namespace `UAMSWeb\Aether\Faqs`) holds the global FAQ library, as its own add-on rather than part of the UAMS site. The repository started from `UAMS-Web/statamic-addon-template`. It carries no `LICENSE` yet, and `composer.json` has no `license` field.

**Why.** The decision to move each collection family into an add-on was made in `UAMS-Web/uams-statamic#25`, so a site installs only the collections it uses. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Leaving the FAQ library in the site: the site stays the only place it can be reused. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/uams-statamic#25`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#19)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`. The repository owner decided that every repository raises its floor to that release.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is on the 6.43 or later line, so the older releases the constraint allowed were not tested.

**Rejected.** Keeping `^6.35`: it promises releases that no job or site runs.

**Companion.** `UAMS-Web/aether-faqs#19`.

## 2026-12-25: FAQPage structured data is its own object, built by this add-on (#54)

**Decision.** The add-on emits a separate `FAQPage` JSON-LD object through its own `faqs:json_ld` tag, built by `FaqPageSchema` from the resolved set. It does not merge into the page's existing JSON-LD.

**Why.** The page's other objects belong to the host and to `aether-schema`, whose output is driven by templates and field mappings in another repository. A separate object needs no change there and no new Composer requirement, and a page can carry several JSON-LD blocks. The add-on keeps ownership of its own code.

**Rejected.** Merging into the `aether-schema` output: it needs a contribution point in that add-on and a dependency on it here, and a host without it would lose the FAQ data. Adding the object to the page's `mainEntity`: the FAQ set is not the page's main entity on a location or service page.

**Companion.** `UAMS-Web/aether-faqs#54`.

