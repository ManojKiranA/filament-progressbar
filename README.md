# Filament Progressbar

Animated SVG progress bars for **Filament v5**, powered by [progressbar.js](https://github.com/kimmobrunfeldt/progressbar.js) and Alpine. One options object (`ProgressBar`), five integrations:

| Where | Class |
|---|---|
| Infolist / schema | `Infolists\Components\ProgressBarEntry` |
| Table | `Tables\Columns\ProgressBarColumn` |
| Form (read-only, state-bound) | `Forms\Components\ProgressBarField` |
| Dashboard widget | `Widgets\ProgressBarWidget` |
| Anywhere in Blade | `ProgressBar::make()->…` (is `Htmlable`) or `<x-filament-progressbar::progress-bar :bar="$bar" />` |

## Install

Path repository (see `composer.json` of the demo), then:

```bash
composer require manojkiran/filament-progressbar:@dev
php artisan filament:assets
```

Optional: `php artisan vendor:publish --tag=filament-progressbar-config` (defaults, stroke widths, sizes) and `--tag=filament-progressbar-views`.

## Usage

```php
use ManojKiran\FilamentProgressbar\ProgressBar;

ProgressBar::make('upload')->circle()->size('8rem')->value(72)
    ->gradient('danger', 'success')   // Filament colour names, hex, or ['light'=>, 'dark'=>]
    ->text('{value} / {max}', followColor: true)
    ->easing(ProgressBarEasing::Bounce)->duration(1500);

ProgressBarEntry::make('progress')->semiCircle()->range(0, 10)->barText('{value}', precision: 1);
ProgressBarColumn::make('progress')->barColor('success')->barText();
ProgressBarField::make('progress')->live()->gradient('danger', 'success');
```

On entries, columns and fields every argument may be a `Closure` (resolved with Filament's `evaluate()`). Methods that would clash with Filament's own (`min`, `max`, `color`, `fill`, `id`, `text`) are prefixed: `barMin`, `barMax`, `barColor`, `barFill`, `barId`, `barText`.

Options: `line() circle() semiCircle() square() svgPath($d, $viewBox)`, `range() fractional()`, `startFrom()`, `color() trailColor() fill() gradient()`, `strokeWidth() trailWidth()`, `easing() duration() animated() animateOnLoad() animateOnUpdate() animateOnVisible()`, `text() withoutText()`, `size() svgStyle()`. Text placeholders: `{percent} {value} {min} {max} {raw}`.

## Controlling bars at runtime

```php
use ManojKiran\FilamentProgressbar\Concerns\ControlsProgressBars;

// in any Livewire component
$this->animateProgressBar('upload', 90, duration: 2000);
$this->setProgressBar('upload', 10);   // also reset / stop / pause / resume / setProgressBarText
```

```js
FilamentProgressbar.get('upload').animate(50)
FilamentProgressbar.dispatch({ id: 'upload', action: 'set', value: 0 })
```

DOM events bubble from the bar: `filament-progressbar:change` and `filament-progressbar:complete` (`detail: { id, value }`).

## Rebuilding the JS

```bash
npm install && npm run build   # bundles resources/js into resources/dist (commit the result)
```
