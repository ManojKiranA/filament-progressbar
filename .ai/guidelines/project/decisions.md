# Decisions

Follows the owner's standards version 1.13 by reference (`C:/xampp/htdocs/ai-guidelines`), not synced.

## 2026-12-05 — JavaScript tests use Vitest and jsdom; esbuild is 0.28
The Alpine component has real logic (registry, events, `update()`), so it gets unit tests: `npm test` runs Vitest in
jsdom against `resources/js`, with `getTotalLength` stubbed because jsdom has no SVG geometry. Vitest 5 needs
esbuild 0.27 or newer, so the build moved from 0.25 to 0.28. Not covered by these tests: dark-mode switching and
the visibility observer; they need a real browser.

## 2026-12-05 — `ProgressBar::with()` accepts a fixed list of options
`with()` (used by presets and Blade props) only calls the methods named in `ProgressBar::CONFIGURABLE` and throws on
anything else. Presets live in config and the Blade `options` prop may come from app data, so an arbitrary method name
must never be callable. A new fluent setting has to be added to that list to work in `with()`.

## 2026-12-05 — Entries, columns and fields get a stable default id
A random id changed on every Livewire render, so `FilamentProgressbar.get()` and the PHP control lost the bar. The
default id is now a hash of the component class, state path and record key. Two bars with the same component and record
share an id; set `barId()` to tell them apart. Plain `ProgressBar::make()` without an id is still random.

## 2026-12-04 — Standards are referenced, not synced
This is a package, not a Laravel app, so Boost and `.ai/guidelines/common/` do not apply. The owner chose to refer to
the guidelines repository directly and not to register the package in its sync registry.

## 2026-12-04 — `resources/dist` is committed
The checklist git-ignores `dist/`, but Filament serves the bundled Alpine component from `resources/dist`, so the
built file ships in the package. Rebuild with `npm run build` and commit the result.

## 2026-12-04 — Support Filament 4 and 5
`composer.json` allows `filament/filament ^4.0 || ^5.0`. The package is still in testing, so breaking changes to its
own API are acceptable until the first release.

## 2026-12-04 — Enums keep their names
The namespace guideline's `Enum` suffix is for apps. In this package the enums stay `ProgressBarShape` and
`ProgressBarEasing`, because they are part of the public API and a package's classes are outside that rule.

## 2026-12-04 — Baseline commit on `main`
The existing code was committed once on `main` (local, never pushed) so `develop` has a base. All later work goes
through `develop`.

## 2026-12-04 — CI on GitHub
CI will be GitHub Actions, running Pint, Pest and the build against Filament 4 and 5.

## Open questions
- None.
