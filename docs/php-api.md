---
title: Building a bar
nav_order: 3
---

# Building a bar

`ProgressBar` is a fluent object. It implements `Htmlable`, so you can echo it in Blade or return it from any
Filament method that renders HTML.

```php
use ManojKiran\FilamentProgressbar\Enums\ProgressBarEasing;
use ManojKiran\FilamentProgressbar\ProgressBar;

ProgressBar::make('upload')
    ->circle()
    ->size('8rem')
    ->value(72)
    ->gradient('danger', 'success')
    ->text('{value} / {max}', followColor: true)
    ->easing(ProgressBarEasing::Bounce)
    ->duration(1500)
    ->label('Upload progress');
```

## Options

| Group | Methods |
|---|---|
| Shape | `line()` `circle()` `semiCircle()` `square()` `svgPath($d, $viewBox)` |
| Range and value | `range()` `fractional()` `startFrom()` |
| Colour | `color()` `trailColor()` `fill()` `gradient()` |
| Stroke | `strokeWidth()` `trailWidth()` |
| Motion | `easing()` `duration()` `delay()` `animated()` `animateOnLoad()` `animateOnUpdate()` `animateOnVisible()` |
| Escape hatch | `rawOptions()` and `tween()`: see [Full control]({% link full-control.md %}) |
| Text | `text()` `withoutText()` |
| Layout | `size()` `svgStyle()` |
| Accessibility | `label()` sets the accessible name (`aria-label`) |

### Range and value

The default range is 0 to 100. `range(0, 10)` changes it and `fractional()` reads the value as 0 to 1.

### Colours

Colours are Filament colour names (`'success'`, `'danger'`), a shade (`'success:600'`), any CSS colour (`'#dc2626'`), or
a light and dark pair: `['light' => '#16a34a', 'dark' => '#4ade80']`. `gradient('danger', 'success')` blends two
colours along the bar.

### Text

`text()` takes a template. The placeholders are `{percent}`, `{value}`, `{min}`, `{max}` and `{raw}`. Anything else
in braces, `{constructor}` for example, is left as written.

### Motion

`easing()` takes a name from `ProgressBarEasing`, a cubic bezier (`[0.4, 0, 0.2, 1]`) or a name you registered in JavaScript: see [Full control]({% link full-control.md %}#custom-easing). `duration()` and `delay()` are in milliseconds. `delay(500)` makes every animation, the load animation included, wait
half a second before it starts. A delay only applies when the bar animates: with `duration(0)` the bar jumps at once.

`animated(false)` is a master switch: it wins over `duration()`, `delay()`, `animateOnLoad()` and
`animateOnUpdate()`, whatever order you call them in, and `animated(true)` turns animation back on.

## On entries, columns and fields

Every argument may be a `Closure`. It is resolved with Filament's `evaluate()`, also inside arrays:

```php
ProgressBarEntry::make('progress')->barColor(fn ($record) => $record->late ? 'danger' : 'success');
```

Filament already has methods called `min`, `max`, `color`, `fill`, `id`, `text` and `label`, so on these components the
bar versions are prefixed: `barMin`, `barMax`, `barColor`, `barFill`, `barId`, `barText`, `barLabel`.

## From an array or a preset

```php
ProgressBar::make()->with(['circle' => true, 'range' => [0, 10], 'gradient' => ['danger', 'success']]);
ProgressBar::make()->preset('ring');   // defined under `presets` in the config file
```

An array value is spread as the method's arguments and `true` calls the method with none. `with()` accepts only fluent
settings and throws on any other key, so an option array that comes from data can never call an arbitrary method.

## Ids

Entries, columns and fields get a stable default id built from the component, the state path and the record, so
`FilamentProgressbar.get()` and the [Livewire control]({% link livewire.md %}) keep working after a re-render. Two bars of the same
component and record share an id: set `barId()` when you want to tell them apart or address one from outside.
`ProgressBar::make()` with no id gets a random one.
