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

### Added
- `label()` / `barLabel()` sets the bar's accessible name (`aria-label`); `aria-valuenow` follows the value.
- Support for Filament 4 and Filament 5 (`filament/filament ^4.0 || ^5.0`).
- Development tooling: Pest, Orchestra Testbench and Pint.
