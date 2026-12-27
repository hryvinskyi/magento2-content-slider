# Content slider for Magento 2

Keeps the sliders of a shop: their items, texts by store view, settings, places and order. It implements the contracts of `hryvinskyi/magento2-content-slider-api`. It draws nothing and has no page; the storefront and the admin are packages of their own.

## Requirements

- PHP 8.1 to 8.5 with `ext-curl`, `ext-dom`, `ext-intl` and `ext-zlib`.
- Cron of Magento, every minute. Without it a cached page does not change at midnight, and the nightly jobs do not run.
- Magento 2.4 with MySQL or MariaDB. The tables keep every sign, smiles included. A connection in `app/etc/env.php` whose `initStatements` still say `SET NAMES utf8` loses the smiles on the way.

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-content-slider
bin/magento module:enable Hryvinskyi_Icons Hryvinskyi_AdminUi Hryvinskyi_Base Hryvinskyi_HeadTagManager \
  Hryvinskyi_ThemeAssets Hryvinskyi_Carousel Hryvinskyi_Clock Hryvinskyi_UiFormElements Hryvinskyi_ContentProvider \
  Hryvinskyi_ContentSliderApi Hryvinskyi_ContentSlider
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
```

## What a save does

1. It holds the slider and compares its revision. When somebody saved it meanwhile, the save is refused and names the person and the time.
2. It cleans the texts. Scripts, styles, frames, forms and event handlers go out of the texts of the items. A person without the right to save CMS pages (`Magento_Cms::save`) writes words without markup; texts others wrote before keep theirs. An import from the console or a scheduled job has nobody signed in and may write markup. The heading and the name for screen readers are plain text: they are kept as typed, and who prints them escapes them.
3. It asks every rule and gives all the problems back together.
4. It writes the slider, its items and texts and the order of its places in one transaction. What is said for a store view or a customer group that is not there any more is left out, as it goes when one is deleted.

Directives such as `{{widget}}` are words here. Nothing runs them.

The rows of a place and of a slider are written by these services only. They hold the slider first and then its places in the order of their codes, so two saves do not block each other.

When two requests take the same code at the same moment, the second one is done again from its beginning, together with all that stands in its transaction. The name is taken by then, and the refusal says so.

### A save whose answer was lost

`Hryvinskyi\ContentSliderApi\Api\SliderSavesInterface` saves a slider under an id that the page makes up for this one save.

- The id is written in the transaction of the save, in the table `hryvinskyi_content_slider_save`. It is there exactly when the slider was saved.
- The save goes on to its end when the browser has gone.
- The same id saves once: the second request gets the slider as the shop has it now.
- `findSaved()` answers with the id of the slider, or null when nothing was saved. While the save is at work it throws `SaveRunningException`.

At 02:50 the cron job `hryvinskyi_content_slider_past_saves` forgets the ids older than a day.

## Types, links and checks

Five types come with the package: `slideshow`, `slider`, `slideset`, `panel` and `gridslider`. A type offers only the settings that have an effect with the values chosen so far. One that the chosen engine does not support is offered switched off, with the reason.

An item leads to a category, a product, a CMS page or an address. A target is `Open`, `Hidden` (it is there, but a visitor of the store view cannot open it) or `Gone`. A link that is not open has no address, so nothing is printed for it.

The checks tell a person who edits a slider what to look at: warnings first, then what is in order. They stop nothing and refuse nothing. What they say of the pictures themselves (their width, their weight, how light they are under the text) needs an implementation of `PictureFactsInterface`; the one here knows nothing, and those checks then say nothing.

## What a place shows

A place shows one slider: the first in its order that is switched on, is inside its dates, and is meant for the store view and the customer group of the visitor. The first and the last day are both included. Dates of sliders and items are read by the clock of the store view.

For every other slider of the place the package says why it is not shown: switched off, still waiting, over, for another store view, for other customers, or behind one that is shown.

The package brings no place. A module that prints sliders adds its places; `hryvinskyi/magento2-content-slider-api` says how.

## Cached pages

A page with a slider carries the tags `content_slider_<id>` and `content_slider_place_<code>`. In the tag of a place, every character other than a letter, a digit and `_` becomes `_`. Two more tags are the same for all sliders:

| Tag | A page carries it | It is cleaned |
|---|---|---|
| `content_slider_settings` | when it has a place or names a slider, also while sliders are switched off | by whoever changes the settings of the section |
| `content_slider_missing` | when it names a code that no slider has | after a new slider is saved |

The target of a link gives the tags Magento cleans when it changes: `cat_p_<id>`, `cms_p_<id>`, and `cat_c_<id>` of the category and of those above it, below the root of the store. It gives them also while it is hidden or gone, so a page learns that a target can be opened again.

- After a slider or an order is saved, the tags of the slider and of its old and new places are cleaned. That happens after the commit. When the cache does not answer, the save stands, the failure is logged, and the job of the next minute cleans the tags.
- Whoever prints a slider tells when it changes by itself. The cron job `hryvinskyi_content_slider_changes` (cron group `hryvinskyi_content_slider`) runs every minute and cleans the tags whose moment has come. It cleans them again a minute later, for a page that was being built at that moment.

The moments are kept in the table `hryvinskyi_content_slider_change`.

## Pages that name a slider

A CMS page or block names a slider by `{{content_slider id="…"}}`, or by a widget of any type with the parameter `content_slider`. Both hold the code of the slider. The table `hryvinskyi_content_slider_use` keeps which text names which slider.

- A page or block is read when it is saved or deleted in the shop.
- At 02:40 the cron job `hryvinskyi_content_slider_uses` reads all of them again, for texts that were changed in the database directly.
- Pages and blocks that are switched off count too.
- Widget instances and layout updates are not read.

## The nightly look at addresses

At 02:10 the cron job `hryvinskyi_content_slider_outside_addresses` (cron group `hryvinskyi_content_slider_addresses`) asks the http and https addresses outside the shop that sliders lead to.

- It asks each address once, for the headers only, and waits 5 seconds at most, redirects included.
- It asks 500 addresses a night at most and stops after ten minutes.
- It never asks an address that points or redirects inside the network.
- The checks name an address that does not answer, or answers with 404, 410 or a status from 500 up. One it may not ask, or that redirects more than three times, is not named.

The findings are one row of the table `flag`, with the code `hryvinskyi_content_slider_outside_addresses`. On a server that cannot reach the internet, every such address is named as one that does not answer.

## Settings

Under `hryvinskyi_content_slider` in the configuration:

| Path | Default | Scope |
|---|---|---|
| `general/enabled` | `1` | website |
| `movement/engine` | `builtin` | store view |
| `screens/tablet`, `screens/desktop` | `768`, `1200` | store view |
| `pictures/formats` | `avif` (`webp`, `original`) | global |
| `pictures/avif_quality`, `pictures/webp_quality` | `55`, `80` | global |
| `pictures/unsaved` | `background` (`shown`) | global |
| `video/ask` | empty | website |
| `video/no_cookie` | `1` | website |
| `video/youtube_key` | empty, kept encrypted | global |

## Rights

| Right | What it allows |
|---|---|
| `Hryvinskyi_ContentSlider::view` | see the sliders |
| `Hryvinskyi_ContentSlider::edit` | change items, display, dates, store views and customers, and switch a slider on and off |
| `Hryvinskyi_ContentSlider::place` | put sliders in places and in order |
| `Hryvinskyi_ContentSlider::delete` | delete sliders |
| `Hryvinskyi_ContentSlider::config` | change the settings |

A service of this package does not ask for a right, except for the markup of a text. The page or the endpoint that calls it does.

## Tests

```bash
vendor/bin/phpunit -c app/code/Hryvinskyi/ContentSlider/phpunit.xml.dist
```

## License

MIT
