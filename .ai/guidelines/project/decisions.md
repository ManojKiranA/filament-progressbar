# Decisions

Follows the owner's standards version 1.13 by reference (`C:/xampp/htdocs/ai-guidelines`), not synced.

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
