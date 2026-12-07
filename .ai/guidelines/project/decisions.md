# Decisions

Follows the owner's standards version 1.13 by reference (`C:/xampp/htdocs/ai-guidelines`), not synced.

## 2026-12-07 — Full control of progressbar.js comes from two escape hatches, not a method per option
Every progressbar.js option now has a way in. Instead of adding a method for each one (and for each one it adds
later), `rawOptions()` in PHP merges JSON over the library's options, and `FilamentProgressbar.configure()` /
`.mounted()` in JavaScript see the final options object and the built bar. Order: this package's options, then
`rawOptions()`, then the `configure` hooks. Named methods were added only where they are common or need wiring:
`delay()` (also on the Livewire control and in the config), `tween()` (a shorthand over `rawOptions`), a cubic
bezier for `easing()`, `FilamentProgressbar.easing(name, fn)`, and a public `destroy()` / `isDestroyed()`.
Deliberate limits: the `step` event is JavaScript only with no DOM event (one per frame would be wasteful) and costs
nothing until something listens; a function can never come from PHP, so functions are registered in JavaScript;
`rawOptions` ignores `__proto__`, `constructor` and `prototype` keys. In `update()`, `value` moves the bar and `id`
is ignored; `animateOnLoad`, `animateOnVisible` and `from` only matter at first render. Not checked in a real browser.

## 2026-12-07 — Licence stays MIT; third-party code is credited in THIRD-PARTY-NOTICES.md
The package is MIT (`LICENSE`, `composer.json`), the same licence as Filament and the libraries it bundles, so there
is no conflict and nothing to change. The bundle `resources/dist/components/progressbar.js` contains progressbar.js,
shifty and lodash.merge, whose MIT licences require their notices to travel with the code; a one-line banner was not
enough, so `THIRD-PARTY-NOTICES.md` carries them and the build banner points to it. shifty ships no licence file, only
`"license": "MIT"` and its author, so it is credited from that without a year. The old `LICENSE` also had a notice for
"Astryx" palettes in `resources/palettes/` and `resources/tokens/`; neither folder exists here, so the notice was
removed as wrong. Open: the owner has not been asked whether a different licence is wanted.

## 2026-12-07 — Documentation is a GitHub Pages site built from `docs/`
Jekyll with the Just the Docs theme (pinned `v0.10.0`), built by `.github/workflows/pages.yml` with GitHub's own
Jekyll action, no Node or Ruby toolchain to keep in the repository. It deploys on a push to `main` only, so docs go
live with a release (a pull request `develop` to `main`, per the git guideline); pull requests only build it. The
repository's Pages setting must be set to "GitHub Actions" once. The README stays the short version and links to the
site.

## 2026-12-07 — Which standards apply to a package
Checked each guideline against this package. **Followed:** git (branches, `--no-ff`, no trailer, `develop`), changelog,
testing (Pest, parallel), the Filament "methods, not properties" check and the namespace check in `ArchitectureTest`,
the Windows machine notes. **Not applicable, on purpose:** database, migrations, soft deletes, user stamps, permissions,
policies and Root (the package has no models, tables or users); panels and their width (it ships no panel); logging,
packages, deployment, settings, SSO, monitoring and Artisan commands (an app's concerns); Boost and the sync registry
(see 2026-12-04); Graphify (not used, `/graphify-out` is git-ignored in case a graph is built). The history was checked
for co-author trailers and AI references: none, so nothing to ask. `bin/test-filament-4.sh` is committed executable; the
shell-script guideline is for automation projects and is not applied to it beyond `bash -n`.

## 2026-12-07 — Tests run in parallel
The standard asks for a parallel run. Measured here on Windows: 31 tests took 97 s serial and 8.9 s with
`--parallel --processes=6`, because booting Testbench for every test is the cost. `composer test` and CI use it. There
is no Filament panel in the package, so the "scan the panel once" rule has nothing to do. There is no database either,
so "pass on both databases" is replaced by "pass on both Filament versions".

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
- Is MIT the licence you want for release? (It is the current one and matches Filament; nothing is blocked on it.)
