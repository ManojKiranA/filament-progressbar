---
title: JavaScript API
nav_order: 5
---

# JavaScript API

Every bar on the page is registered under its id. `FilamentProgressbar.get('id')` returns it, and every method that
changes a bar returns the bar, so calls chain:

```js
FilamentProgressbar.get('upload')
    .set(0)
    .animate(80, { duration: 1500 })
    .on('complete', () => console.log('done'))

await FilamentProgressbar.get('upload').animate(100).when('complete')   // a Promise
```

## Methods

```js
bar.set(40)                   // jump to a value
bar.animate(80, { duration: 1500, delay: 300, easing: 'bounce' })   // delay and duration in ms
bar.increment(10)             // and decrement(10); they take the same options as animate()
bar.reset()
bar.stop(); bar.pause(); bar.resume()

bar.setText('Halfway')        // a literal label; setText() with no argument returns to the template
bar.setColor('#dc2626')
bar.update({ max: 500, color: '#dc2626', text: { template: '{value} MB' } })   // change a rendered bar

bar.value(); bar.fraction(); bar.id()
bar.instance()                // the underlying progressbar.js object

bar.destroy()                 // remove the bar and unregister it; safe to call twice
bar.isDestroyed()             // true afterwards; every other method then does nothing
```

Colours given to `update()` and `setColor()` must be CSS colours (`#dc2626`, `var(--danger-500)`). Filament colour names
are resolved by PHP only.

## Changing a bar with `update()`

`update()` takes the same keys as the config PHP sends (see `ProgressBar::toArray()`), changes them, and rebuilds the
bar where it is now. It returns the bar, so it chains.

| Key | Effect |
|---|---|
| `min`, `max` | The range changes; the value stays and the fraction follows |
| `value` | Moves the bar there, without animation (use `animate()` to animate) |
| `shape`, `path` | The bar is rebuilt as the new shape |
| `color`, `trailColor`, `fill`, `colors` (`{ from, to }` for a gradient) | New colours, as CSS colours |
| `strokeWidth`, `trailWidth`, `svgStyle` | New stroke and SVG style |
| `easing`, `duration`, `delay` | Used by the next animation |
| `text` | `{ template, precision, ... }` adds or changes the text; `null` removes it |
| `rawOptions` | **Replaces** the previous raw options; it is not merged with them |
| `animateOnUpdate` | Takes effect at once |
| `animateOnLoad`, `animateOnVisible`, `from` | No effect: they only matter when the bar first appears |
| `id` | Ignored: a bar is registered under its id for good |

Every rebuild runs the `configure` and `mounted` hooks again (see [Full control]({% link full-control.md %})).

## Events

```js
bar.on('change', (event) => { /* every move */ })
bar.once('complete', () => { /* reached the maximum */ })
bar.on('step', ({ value, fraction, state }) => { /* every animation frame; JavaScript only */ })
bar.off('change', handler)
```

`step` is described on the [Full control]({% link full-control.md %}) page. `destroy` fires once, just before a bar is
removed, whether you called `destroy()` or Filament removed the element; it also bubbles through the DOM as
`filament-progressbar:destroy`.

The same events bubble through the DOM as `filament-progressbar:change` and `filament-progressbar:complete`, with
`detail: { id, value }`. `change` fires on every move, not on first render.

## A bar that has not loaded yet

Bars load lazily, so a bar may not exist when your script runs. Wait for it:

```js
FilamentProgressbar.whenReady('upload').then((bar) => bar.animate(50))

FilamentProgressbar.animate('upload', 50)   // the same, shorter; also set() and reset()
FilamentProgressbar.dispatch({ id: 'upload', action: 'set', value: 0 })
FilamentProgressbar.all()                   // every registered bar
```

## Inside Alpine

```html
<button x-on:click="$progressbar('upload').increment(10)">More</button>
```

`$progressbar()` with no id means the bar the element sits in.
