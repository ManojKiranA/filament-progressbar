---
title: Development
nav_order: 8
---

# Development

```bash
composer install && npm install
vendor/bin/pest --parallel --processes=6   # PHP tests (Filament 5 by default); also: composer test
bash bin/test-filament-4.sh                # the same suite against Filament 4, in a throwaway copy
vendor/bin/pint --test                     # code style
npm test                                   # JavaScript tests (Vitest and jsdom)
npm run build                              # bundles resources/js into resources/dist
```

Commit the result of `npm run build`: Filament serves the bundled file from `resources/dist`, so it ships with the
package.

On Windows the command line PHP may have no `php.ini`. Pass the extensions with `-d extension=...`, or make a copy of
`php.ini` with them enabled and point `PHPRC` at it for parallel runs.

## Continuous integration

GitHub Actions runs the PHP suite on PHP 8.2 to 8.4 against Filament 4 and 5, the JavaScript tests, and checks that
the committed bundle is up to date. A pull request that changes `src/`, `config/` or `resources/` must also change
`CHANGELOG.md`.

## Documentation

These pages are in the `docs/` folder and are built by the `pages` workflow with Jekyll and the Just the Docs theme.
To preview locally you need Ruby: `cd docs`, then `bundle exec jekyll serve` with a `Gemfile` that lists `jekyll` and
`jekyll-remote-theme`.

## Contributing

Feature branches are cut from `develop` and merged back into it; a release is a pull request from `develop` into
`main`. Note any change a user can notice in `CHANGELOG.md` in the same commit.
