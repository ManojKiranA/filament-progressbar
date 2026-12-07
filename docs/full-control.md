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
