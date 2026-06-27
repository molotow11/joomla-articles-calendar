# Articles Calendar 2 (Joomla 6 package)

A **Joomla 6** extension package that adds a date-based calendar for browsing
`com_content` articles on the front end. Visitors get a month calendar where
every day shows how many articles fall on it, and clicking a day opens a
filtered listing of those articles.

This repository is the **Joomla 6 compatibility conversion** of the original
*Articles Calendar 2* extension by [Istopan](https://istopan.gr/).

- **Author:** Andrey Miasoedov — <molotow11@gmail.com> — <https://joomcar.net>
  (in collaboration with Istopan — <info@istopan.gr> — <https://istopan.gr/>)
- **Version:** 1.0.0
- **License:** GNU GPL v2 or later

## Why it exists

Joomla's built-in article views let you list articles by category, tag, author
or feature flag, but there is no first-class way to let visitors *pick a date*
and see what was published then. Articles Calendar 2 fills that gap with a
familiar calendar widget that is driven by real article counts and links
straight to the matching articles.

The "2" / J6 build in this repo exists because the original extension predates
Joomla 6's namespaced extensions, the new module/plugin service providers, and
the bundled jQuery removal — so the code was rewritten to run on Joomla 6 while
keeping the same behaviour.

## What's in the package

The installable package (`pkg_articles_calendar_2.xml`) bundles two extensions
that work together. Installing the package installs both, and the package
install script auto-enables the plugin so the feature works out of the box.

| Extension | Type | Folder | Role |
|-----------|------|--------|------|
| **Articles Calendar 2** | Site module | `mod_articles_calendar_2/` | Renders the calendar widget in a module position. |
| **System - Articles Calendar 2** | System plugin | `plg_articles_calendar_2/` | Serves the calendar's day counts (AJAX) and the filtered article listing page. |

### The module — `mod_articles_calendar_2`

A site module that renders a [jQuery UI](https://jqueryui.com/) datepicker
inside any module position. On load it asks the plugin (via AJAX) how many
articles exist for each day of the visible month, paints a count badge on each
day, and makes days with articles clickable. Changing month re-queries the
counts.

Configurable parameters (`mod_articles_calendar_2.xml`):

- **UI theme** — one of the jQuery UI themes (redmond, smoothness, cupertino, …).
- **Calendar language** — datepicker localisation; ships with en, ru, fr, it,
  es, zh-CN, pl, el and pt-BR month/day names.
- **Date field** — which article date drives the calendar (created / published /
  modified, or a custom date field).
- **Category restriction** — limit the calendar to selected categories
  (optionally including their sub-categories).
- **Listing menu item (`Itemid`)** — the menu item used to build the
  article-listing URL when a day is clicked.
- **Caching** — use the global cache setting or disable, plus cache time.

### The system plugin — `plg_articles_calendar_2`

A system plugin that hooks `onAfterDispatch` on the **site** application. It
only acts when the request carries an `articles_calendar_2` flag, then renders
one of two outputs based on the `search_mode` request parameter:

- **`dates`** — returns JSON: a per-day map of article counts (and link URLs)
  for the requested month. This is the endpoint the module calls over AJAX to
  fill the calendar badges.
- **`html`** (default) — renders the filtered article listing for a selected
  date, replacing the component output with a blog-style list of the matching
  articles.

The listing markup is template-driven and supports template overrides at
`templates/<your-template>/html/com_content/gsearch_blog.php`, falling back to
the plugin's bundled template otherwise.

## How a request flows

```
1. Module renders the calendar  ──► browser shows an empty datepicker + spinner
2. Module AJAX  ── articles_calendar_2=1 & search_mode=dates ──►  plugin
3. Plugin returns JSON counts    ──► module badges each day, enables non-empty days
4. Visitor clicks an active day  ──► navigates to listing URL
5. Plugin (search_mode=html)     ──► renders the articles for that date
```

## Requirements

- Joomla 6.x (the extensions declare `version="6.0"`).
- A front-end template that includes jQuery — the module loads jQuery and
  jQuery UI from `code.jquery.com` (jQuery 3.7.1, jQuery UI 1.14.2) and a
  jQuery UI theme stylesheet from the same CDN.

## Installation

This repo holds the **source** of the three pieces (package manifest, module,
plugin). To deploy to a Joomla 6 site you build the installable ZIPs and
install the package through **Extensions → Install**:

1. Zip `mod_articles_calendar_2/` → `mod_articles_calendar_2.zip`.
2. Zip `plg_articles_calendar_2/` → `plg_articles_calendar_2.zip`.
3. Zip the package root (the two ZIPs above + `pkg_articles_calendar_2.xml` +
   `pkg_script.php` + `language/`) → the installable package ZIP.
4. Upload and install the package ZIP in Joomla.

After installing, publish the **Articles Calendar 2** module to a position and
configure its parameters. The **System - Articles Calendar 2** plugin is
enabled automatically by the package install script.

## Repository layout

```
pkg_articles_calendar_2.xml      Package manifest (bundles module + plugin)
pkg_script.php                   Install script — auto-enables the plugin
language/                        Package-level language files (en-GB, el-GR)

mod_articles_calendar_2/         Site module (the calendar widget)
  mod_articles_calendar_2.php    Module entry point
  helper.php                     DB queries: categories, tags, authors, fields
  tmpl/default.php               Datepicker markup + AJAX/calendar JavaScript
  includes/                      Custom XML form field types (admin params)
  src/Dispatcher/                Joomla 6 module dispatcher
  services/provider.php          Service provider registration

plg_articles_calendar_2/         System plugin (counts + listing renderer)
  articles_calendar_2.php        Plugin bootstrap
  src/Extension/                 Plugin class (onAfterDispatch handler)
  models/com_content/            Query model for article dates/listings
  view/com_content/              dates (JSON) and html (listing) views
  template/com_content/          Default blog listing template (overridable)
  services/provider.php          Service provider registration
```

## Internationalisation

Both the module and the plugin ship English (`en-GB`) and Greek (`el-GR`)
language files. The calendar widget itself can additionally be localised to any
of the nine bundled datepicker locales via the module's **Calendar language**
parameter, independently of the site language.
```
