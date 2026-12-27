# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-27

### Added
- Sliders with items, texts by store view, settings of every type and source they had, places and dates.
- A save that is all or nothing, is refused when somebody else saved meanwhile, and names every problem at once.
- A save under the id of a request: it ends also when the browser has gone, the same request saves once, and how it
  ended can be asked for during a day.
- Texts cleaned of scripts, frames and event handlers, and of all markup for a role that may not save CMS pages.
- Duplicating, switching and deleting a slider, and the order of the sliders in a place.
- The search for the items that name a file and the sliders that take a folder, and the change of its address.
- Five types to show items by, each with its settings; one that the engine does not support says why it is off.
- Links to a category, a product, a CMS page and an address, read for a store view; a target that is gone or hidden is told apart.
- The checks of a slider, and a nightly look at the addresses outside the shop.
- The slider a place shows, by its dates, store view and customer group, and the reason for each one it does not show.
- Pages of the page cache that are built again when a slider or an order is saved, when a date comes, and when a slider
  is made whose code they already name.
- The CMS pages and blocks that name a slider, read on every save and again at night.
- What the list and the question before a deletion tell of a slider.
- The settings of the shop with their defaults.
- A shop without a module that draws sliders saves them without cutting pictures.
