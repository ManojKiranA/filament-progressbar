# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Fixed
- A bar id or extra attribute containing quotes can no longer break out of the HTML attribute (they are escaped now).
- Entries, columns and fields get a stable default id, so `FilamentProgressbar.get()` and the Livewire controls keep
  working after a re-render. Set `barId()` to choose your own.
- Destroying an old bar no longer unregisters the new bar with the same id.
- `ProgressBarWidget` polling works again: override `getPollingInterval()` (the `$pollingInterval` property is gone).
- `animated(false)` now wins over `duration()` whatever the call order, and `animated(true)` turns it back on.
- Closures nested inside arguments (for example `barColor(['light' => fn () => ...])`) are resolved.
- The `change` event no longer fires on first render or on a dark-mode switch, and switching theme mid-animation no
  longer jumps to the end.
- `{constructor}` and similar words in a text template are left as they are.
- `bar.update({ value })` now moves the bar, and `update({ id })` is ignored instead of breaking the registry. The
  documentation lists which keys `update()` applies at once and which only matter when a bar first appears.

### Changed
- `LICENSE` no longer carries a third-party notice for palettes and design tokens that this package does not contain.
  The code that is bundled (progressbar.js, shifty and lodash.merge, all MIT) is credited in the new
  `THIRD-PARTY-NOTICES.md`, and the bundle's header points to it. The package itself stays MIT.
- `composer test` and CI run the PHP tests in parallel.

### Added
- Custom easing. `easing([0.4, 0, 0.2, 1])` takes a cubic bezier (also on the Livewire control), and
  `FilamentProgressbar.easing('snap', (t) => ...)` registers a function under a name that PHP or JavaScript can then
  use. A function can also be passed straight to `animate(80, { easing: fn })`.
- `bar.destroy()` and `bar.isDestroyed()` are now part of the JavaScript API, and a `destroy` event fires once just
  before a bar is removed. Calling `destroy()` twice (you, then Filament) is safe, and the other methods do nothing
  on a destroyed bar.
- A `step` event, fired on every animation frame with `{ value, fraction, state }` (`bar.on('step', ...)`; JavaScript
  only), and `tween(from: [...], to: [...])` to blend extra values such as `width` along the bar. `width` and `color`
  are applied to the stroke; any other key reaches the `step` event. A `step` function set in a `configure` hook runs
  after the package's own.
- A start delay for animations: `delay(500)` on a bar, `{ delay: 500 }` in `animate()` and `increment()`, and
  `->animate(90, delay: 500)` on the Livewire control. The default is `defaults.delay` in the config (republish it to
  see the new key). `animated(false)` still wins.
- Full control over progressbar.js. `rawOptions([...])` merges plain data over the options handed to the library, on
  `ProgressBar` and on entries, columns and fields, and in presets and `with()`. In JavaScript,
  `FilamentProgressbar.configure((options, { id, shape }) => ...)` changes the options of every bar (or one bar,
  `{ id }`) just before it is built, and `FilamentProgressbar.mounted((bar) => ...)` hands over each bar once it is
  built. See the new "Full control" page of the documentation.
- Documentation as a website: the pages in `docs/` are published with GitHub Pages by the new `pages` workflow when a
  release reaches `main`. The README links to them and now has credits and a license section.
- A GitHub Actions workflow that tests PHP 8.2 to 8.4 against Filament 4 and 5, runs the JavaScript tests and checks
  the committed bundle. The README documents the new APIs.
- A fluent JavaScript API. `FilamentProgressbar.get('id')` returns a bar whose methods chain:
  `.set()`, `.animate()`, `.increment()`, `.decrement()`, `.reset()`, `.stop()`, `.pause()`, `.resume()`,
  `.setText()`, `.setColor()` and `.update({ max, color, text, ... })` (change a bar after it was rendered),
  plus `.on()`, `.once()`, `.off()` and `.when('complete')` (a Promise) for the `change` and `complete` events.
- `FilamentProgressbar.whenReady('id')` waits for a bar that has not loaded yet, and shortcuts such as
  `FilamentProgressbar.animate('id', 80)` use it. The `$progressbar('id')` Alpine magic reaches a bar from any
  Alpine expression (`$progressbar()` inside a bar).
- JavaScript tests (`npm test`, Vitest and jsdom). The build now needs esbuild 0.28.
- `ProgressBar::with([...])` configures a bar from an array, and `preset('name')` applies a bundle from the new
  `presets` key in `config/filament-progressbar.php` (republish the config to get it; two examples are included).
- The Blade component can describe a bar in place: `<x-filament-progressbar::progress-bar :value="72" shape="circle" color="success" preset="ring" />`
  (also `min`, `max`, `label` and an `options` array). Passing `:bar` still works.
- A chainable control for Livewire components: `$this->progressBar('upload')->reset()->animate(90)->text('Almost')`.
  The one-call helpers (`animateProgressBar()` and others) still work.
- `label()` / `barLabel()` sets the bar's accessible name (`aria-label`); `aria-valuenow` follows the value.
- Support for Filament 4 and Filament 5 (`filament/filament ^4.0 || ^5.0`).
- Development tooling: Pest, Orchestra Testbench and Pint.
