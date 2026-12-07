---
title: Getting started
nav_order: 2
---

# Getting started

## Install

While the package is in testing, add it as a path or VCS repository in your application's `composer.json`, then:

```bash
composer require manojkiran/filament-progressbar:@dev
php artisan filament:assets
```

`filament:assets` publishes the bundled Alpine component. Run it again after you update the package.

Optional publishing:

```bash
php artisan vendor:publish --tag=filament-progressbar-config   # defaults, stroke widths, sizes, presets
php artisan vendor:publish --tag=filament-progressbar-views
```

## A first bar

In an infolist or a resource's view page:

```php
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;

ProgressBarEntry::make('progress')
    ->barColor('success')
    ->barText('{percent}%');
```

In a table:

```php
use ManojKiran\FilamentProgressbar\Tables\Columns\ProgressBarColumn;

ProgressBarColumn::make('progress')->barColor('success')->barText();
```

In Blade, with no Filament component around it:

```blade
<x-filament-progressbar::progress-bar :value="72" shape="circle" color="success" label="Disk" />
```

The value is read from the record's attribute (`progress` above) and runs from 0 to 100 unless you change the
[range]({% link php-api.md %}#range-and-value).
