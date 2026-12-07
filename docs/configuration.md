---
title: Configuration
nav_order: 8
---

# Configuration

Publish the file to change the defaults:

```bash
php artisan vendor:publish --tag=filament-progressbar-config
```

It is `config/filament-progressbar.php`. A setting made fluently on a bar always wins over these values.

| Key | What it sets |
|---|---|
| `defaults` | `min`, `max`, `duration`, `delay`, `easing`, `color`, `trail_color`, and the three `animate_on_*` switches |
| `presets` | Named bundles of options |
| `stroke_width` | Stroke width per shape, in SVG viewBox units (a line is 100 units wide) |
| `size` | Container width and height per shape |

## Presets

A preset is a name and the fluent methods to call. An array value is spread as the method's arguments and `true` calls
the method with none:

```php
'presets' => [
    'ring' => ['circle' => true, 'strokeWidth' => 8, 'text' => ['{percent}%']],
    'traffic-light' => ['gradient' => ['danger', 'success']],
],
```

Use one with `ProgressBar::make()->preset('ring')` or `<x-filament-progressbar::progress-bar preset="ring" />`. If you
published the config before presets existed, publish it again to get the `presets` key.
