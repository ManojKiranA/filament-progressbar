# Filament Progressbar

Animated SVG progress bars for **Filament 4 and 5**, powered by [progressbar.js](https://github.com/kimmobrunfeldt/progressbar.js) and Alpine. One options object (`ProgressBar`), five integrations:

| Where | Class |
|---|---|
| Infolist / schema | `Infolists\Components\ProgressBarEntry` |
| Table | `Tables\Columns\ProgressBarColumn` |
| Form (read-only, state-bound) | `Forms\Components\ProgressBarField` |
| Dashboard widget | `Widgets\ProgressBarWidget` |
| Anywhere in Blade | `ProgressBar::make()->…` (is `Htmlable`) or `<x-filament-progressbar::progress-bar … />` |

Requires PHP 8.2+, Filament `^4.0 || ^5.0` (Livewire 3 or 4 follows from that).

**Documentation:** <https://manojkiran.github.io/filament-progressbar/> (the source is in [`docs/`](docs/)). This page is the short version.

## Install

While the package is in testing, add it as a path (or VCS) repository, then:

```bash
composer require manojkiran/filament-progressbar:@dev
php artisan filament:assets
```

Optional: `php artisan vendor:publish --tag=filament-progressbar-config` (defaults, stroke widths, sizes, presets) and `--tag=filament-progressbar-views`.

## Usage

```php
use ManojKiran\FilamentProgressbar\ProgressBar;

ProgressBar::make('upload')->circle()->size('8rem')->value(72)
    ->gradient('danger', 'success')   // Filament colour names, hex, or ['light'=>, 'dark'=>]
    ->text('{value} / {max}', followColor: true)
    ->easing(ProgressBarEasing::Bounce)->duration(1500)
    ->label('Upload progress');       // accessible name

ProgressBarEntry::make('progress')->semiCircle()->range(0, 10)->barText('{value}', precision: 1);
ProgressBarColumn::make('progress')->barColor('success')->barText();
ProgressBarField::make('progress')->live()->gradient('danger', 'success');
```

On entries, columns and fields every argument may be a `Closure` (resolved with Filament's `evaluate()`, also inside arrays). Methods that would clash with Filament's own (`min`, `max`, `color`, `fill`, `id`, `text`, `label`) are prefixed: `barMin`, `barMax`, `barColor`, `barFill`, `barId`, `barText`, `barLabel`.

Options: `line() circle() semiCircle() square() svgPath($d, $viewBox)`, `range() fractional()`, `startFrom()`, `color() trailColor() fill() gradient()`, `strokeWidth() trailWidth()`, `easing() duration() delay() animated() animateOnLoad() animateOnUpdate() animateOnVisible()`, `rawOptions() tween()`, `text() withoutText()`, `size() svgStyle()`, `label()`. Text placeholders: `{percent} {value} {min} {max} {raw}`. `animated(false)` is a master switch that wins over `duration()`.

Entries, columns and fields get a stable default id from the component and record. Set `barId()` when you want to address a bar from outside.

### From an array, a preset or Blade props

```php
ProgressBar::make()->with(['circle' => true, 'range' => [0, 10], 'gradient' => ['danger', 'success']]);
ProgressBar::make()->preset('ring');   // defined under `presets` in config/filament-progressbar.php
```

An array value is spread as the method's arguments, `true` calls it without any. Only fluent settings are accepted.

```blade
<x-filament-progressbar::progress-bar :value="72" shape="circle" color="success" label="Disk" />
<x-filament-progressbar::progress-bar :value="4" preset="ring" :options="['range' => [0, 10]]" />
<x-filament-progressbar::progress-bar :bar="$bar" />
```

## Controlling bars at runtime

### From Livewire (PHP)

```php
use ManojKiran\FilamentProgressbar\Concerns\ControlsProgressBars;

// in any Livewire component (page, widget...)
$this->progressBar('upload')->reset()->animate(90, duration: 2000)->text('Almost there');

$this->animateProgressBar('upload', 90);   // one-call helpers: also set / reset / stop / pause / resume / setProgressBarText
```

### From JavaScript

Every method that changes a bar returns the bar, so calls chain:

```js
FilamentProgressbar.get('upload')
    .set(0)
    .animate(80, { duration: 1500 })
    .on('complete', () => console.log('done'))

await FilamentProgressbar.get('upload').animate(100).when('complete')   // a Promise

bar.increment(10)             // and decrement(), reset(), stop(), pause(), resume()
bar.setText('Halfway')        // literal label; setText() returns to the template
bar.update({ max: 500, color: '#dc2626', text: { template: '{value} MB' } })   // change a rendered bar
bar.value(); bar.fraction(); bar.instance()   // instance() is the progressbar.js object
```

Bars load lazily, so one may not exist yet when your script runs:

```js
FilamentProgressbar.whenReady('upload').then((bar) => bar.animate(50))
FilamentProgressbar.animate('upload', 50)   // same, shorter; also set() and reset()
FilamentProgressbar.dispatch({ id: 'upload', action: 'set', value: 0 })
```

Inside Alpine: `<button x-on:click="$progressbar('upload').increment(10)">` (or `$progressbar()` inside a bar).

Colours given to `update()` must be CSS colours (`#dc2626`, `var(--danger-500)`); Filament colour names are resolved by PHP only.

DOM events bubble from the bar: `filament-progressbar:change` and `filament-progressbar:complete` (`detail: { id, value }`). `change` fires on every move, not on first render.

## Full control

Anything progressbar.js can do is reachable. In PHP, `rawOptions([...])` merges plain data over its options,
`delay()` waits before each animation, `tween(from: [...], to: [...])` blends extra values such as the stroke width,
and `easing([0.4, 0, 0.2, 1])` takes a cubic bezier. In JavaScript:

```js
FilamentProgressbar.configure((options, { id }) => { options.warnings = true })   // change the options before a bar is built
FilamentProgressbar.mounted((bar) => bar.instance().path.classList.add('glow'))   // the raw progressbar.js object
FilamentProgressbar.easing('snap', (t) => t * t * (3 - 2 * t))                    // a custom easing, by name

FilamentProgressbar.get('upload')
    .on('step', ({ value, state }) => {})                                         // every animation frame
    .animate(80, { delay: 300, easing: 'snap' })
```

`bar.destroy()` and `bar.isDestroyed()` are part of the API too. See the documentation for all of it.

## Development

```bash
composer install && npm install
vendor/bin/pest --parallel --processes=6   # PHP tests (Filament 5 by default); also: composer test
bash bin/test-filament-4.sh     # the same suite against Filament 4, in a throwaway copy
vendor/bin/pint --test
npm test                        # JavaScript tests
npm run build                   # bundles resources/js into resources/dist (commit the result)
```

CI runs the PHP suite on PHP 8.2 to 8.4 against both Filament versions, the JavaScript tests, and checks that the committed bundle is up to date.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Credits

- [Manoj Kiran](https://github.com/ManojKiranA), author.
- [progressbar.js](https://github.com/kimmobrunfeldt/progressbar.js) by Kimmo Brunfeldt draws every bar. Its
  dependencies [shifty](https://github.com/jeremyckahn/shifty) (Jeremy Kahn) and
  [lodash.merge](https://github.com/lodash/lodash) (OpenJS Foundation and contributors) are bundled with it.
  All three are MIT licensed; their notices are in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
- Built for [Filament](https://filamentphp.com), [Alpine.js](https://alpinejs.dev) and [Livewire](https://livewire.laravel.com).
  They are dependencies of your application, not bundled here.

## License

The MIT License. See [LICENSE](LICENSE).
