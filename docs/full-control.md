---
title: Full control
nav_order: 6
---

# Full control

The `ProgressBar` options cover what most pages need. When you need something that has no method, there are two
escape hatches that reach everything [progressbar.js](https://github.com/kimmobrunfeldt/progressbar.js) can do, now
and in later versions of it.

## `rawOptions()`: plain data from PHP

`rawOptions()` merges data over the options handed to progressbar.js. It is a deep merge, and later calls win:

```php
ProgressBar::make('upload')
    ->rawOptions([
        'warnings' => true,                       // warn about a container with the wrong aspect ratio
        'text' => ['style' => ['color' => '#555']],
    ]);
```

It works the same on entries, columns and fields, accepts closures, and can be used in a preset or in `with()`:

```php
ProgressBarEntry::make('progress')->rawOptions(fn ($record) => ['svgStyle' => ['height' => $record->height]]);
```

Only data can travel from PHP, so values must be JSON: strings, numbers, booleans, arrays. For a function, use the
JavaScript hooks below. Keys named `__proto__`, `constructor` and `prototype` are ignored.

## `FilamentProgressbar.configure()`: change the options in JavaScript

A `configure` callback runs just before each bar is built and gets the final options object. Change it in place, or
return a new object to replace it:

```js
FilamentProgressbar.configure((options, { id, shape, config, container }) => {
    options.warnings = true
    options.svgStyle = { ...options.svgStyle, borderRadius: '9999px' }
})

// only for one bar
FilamentProgressbar.configure((options) => { options.strokeWidth = 10 }, { id: 'upload' })
```

It runs again whenever a bar is rebuilt, such as on a dark-mode switch or after `update()`. Register it after the
script has loaded and before the bars render, for example in a script you add to the panel with Filament's asset
registration. It returns a function that removes the hook:

```js
const remove = FilamentProgressbar.configure(callback)
remove()
```

The order is: this package's options, then `rawOptions()`, then the `configure` callbacks.

## `FilamentProgressbar.mounted()`: get the bar after it is built

```js
FilamentProgressbar.mounted((bar) => {
    bar.instance().path.style.filter = 'drop-shadow(0 0 4px currentColor)'   // the raw progressbar.js object
})

FilamentProgressbar.mounted((bar) => console.log(bar.id()), { id: 'upload' })
```

The callback also runs at once for matching bars that are already on the page, and again when a bar is rebuilt.

## Every animation frame: `step`

`step` fires on each frame of an animation, with the value, the fraction (0 to 1) and the whole tween state:

```js
FilamentProgressbar.get('upload').on('step', ({ value, fraction, state }) => {
    document.title = `${Math.round(value)}% uploaded`
})
```

It is JavaScript only: there is no DOM event, because dispatching one per frame would be wasteful. It costs nothing
until something listens.

## Tweening extra values: `tween()`

progressbar.js blends a `from` state into a `to` state while the bar moves. `gradient()` uses it for the colour.
`tween()` lets you blend other values:

```php
ProgressBar::make('upload')->tween(from: ['width' => 2], to: ['width' => 10]);   // the stroke thickens as it fills
```

Two keys are applied to the stroke for you: `width` (the stroke width, in viewBox units) and `color` (hex or `rgb()`;
colour names are not understood here). Any other key reaches the `step` event, so you can apply it yourself:

```js
FilamentProgressbar.get('upload').on('step', ({ state }) => {
    document.querySelector('#glow').style.opacity = state.opacity
})
```

Use the same keys in `from` and `to`. `tween()` is a shorthand for `rawOptions(['from' => ..., 'to' => ...])`, and it
merges with the gradient, so both can be used together.

## Your own `step` function

A `configure` callback can set `options.step`. It runs after the package's own step, so the colour, width and text
keep updating:

```js
FilamentProgressbar.configure((options) => {
    options.step = (state, shape, attachment) => { /* every frame */ }
})
```

Prefer the `step` event when you can: it needs no hook and works on a bar that is already on the page.

## Custom easing

The built-in names (`ProgressBarEasing`, all 35 shifty formulas) cover most needs. There are three ways to go
further.

**A cubic bezier from PHP,** four numbers like a CSS `cubic-bezier()`:

```php
ProgressBar::make('upload')->easing([0.4, 0, 0.2, 1]);
```

In `with()` or a preset, wrap it once more, because a list there is spread as separate arguments:
`'easing' => [[0.4, 0, 0.2, 1]]`.

**A function registered by name in JavaScript,** then used by name from PHP or JavaScript:

```js
FilamentProgressbar.easing('snap', (t) => t * t * (3 - 2 * t))   // t is 0 to 1, return the eased 0 to 1
```

```php
ProgressBar::make('upload')->easing('snap');
```

Register it before the bar animates. A name registered later is picked up by the next animation. A name that matches a
built-in one replaces it, and `FilamentProgressbar.easing()` returns a function that removes the registration.

**A function passed to one call,** JavaScript only:

```js
FilamentProgressbar.get('upload').animate(80, { easing: (t) => t * t })
```
