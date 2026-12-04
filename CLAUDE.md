# Filament Progressbar

A Laravel package (PHP 8.2+) that adds animated SVG progress bars to Filament 4 and 5, built on progressbar.js and
Alpine. One `ProgressBar` options object feeds an infolist entry, a table column, a form field, a dashboard widget
and a Blade component. It is a package, not an app: there is no database, no panel and no users.

The owner's standards live in `C:/xampp/htdocs/ai-guidelines` (read `decisions/standards.md`, `core/git.md`,
`core/changelog.md`, `core/testing.md`, `patterns/filament-ui.md`). They are referenced, not copied into this
repository. This package's own decisions and deviations are in `.ai/guidelines/project/decisions.md`; they win where
they differ.

- Keep `CHANGELOG.md` up to date in the same commit as a change a user can notice.
- Branching: feature branches from `develop`, merged locally with `--no-ff`; never push to `main`; no push, tag or
  release unless the owner asks. No co-author trailer or AI reference in commits.
- Tests: `vendor/bin/pest` (on Windows pass the extension flags from `memory/dev-machine.md`), then
  `vendor/bin/pint --test`. After a JS change run `npm run build` and commit `resources/dist`.
- Supported: Filament `^4.0 || ^5.0`. Every change is tested against both.
