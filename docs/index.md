---
title: Home
layout: home
nav_order: 1
---

# Filament Progressbar

Animated SVG progress bars for **Filament 4 and 5**, drawn by [progressbar.js](https://github.com/kimmobrunfeldt/progressbar.js)
and driven by Alpine. You describe a bar once, with a fluent `ProgressBar` object, and use it in five places:

| Where | Class |
|---|---|
| Infolist or schema | `Infolists\Components\ProgressBarEntry` |
| Table | `Tables\Columns\ProgressBarColumn` |
| Form (read-only, bound to state) | `Forms\Components\ProgressBarField` |
| Dashboard widget | `Widgets\ProgressBarWidget` |
| Anywhere in Blade | `ProgressBar::make()->...` or `<x-filament-progressbar::progress-bar />` |

```php
ProgressBar::make('upload')->circle()->value(72)->gradient('danger', 'success')->text('{percent}%');
```

Shapes: line, circle, semicircle, square and any SVG path. Colours use Filament's own colour names, light and dark
mode included. A bar can be changed while the page is open, from PHP (Livewire) or from JavaScript.

## Requirements

- PHP 8.2 or newer
- Filament `^4.0 || ^5.0` (Livewire 3 or 4 follows from that)

## Where to go next

- [Getting started]({% link getting-started.md %}): install it and show a first bar.
- [Building a bar]({% link php-api.md %}): every option of the `ProgressBar` object.
- [Where to use it]({% link integrations.md %}): entry, column, field, widget and Blade component.
- [JavaScript API]({% link javascript-api.md %}): `FilamentProgressbar.get('id').animate(80)` and friends.
- [Full control]({% link full-control.md %}): hooks and raw options for anything progressbar.js can do.
- [Livewire control]({% link livewire.md %}): move a bar from your PHP component.
- [Configuration]({% link configuration.md %}): defaults, presets, stroke widths and sizes.
- [Development]({% link development.md %}): run the tests, rebuild the bundle.
- [License and credits]({% link credits.md %}): MIT, and the libraries this package stands on.
