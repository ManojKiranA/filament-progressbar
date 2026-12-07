---
title: Where to use it
nav_order: 4
---

# Where to use it

All five share one set of options: see [Building a bar]({% link php-api.md %}).

## Infolist entry

```php
use ManojKiran\FilamentProgressbar\Infolists\Components\ProgressBarEntry;

ProgressBarEntry::make('progress')->semiCircle()->range(0, 10)->barText('{value}', precision: 1);
```

## Table column

```php
use ManojKiran\FilamentProgressbar\Tables\Columns\ProgressBarColumn;

ProgressBarColumn::make('progress')->barColor('success')->barText();
```

## Form field

A read-only field bound to form state. With `live()` it follows the state as it changes:

```php
use ManojKiran\FilamentProgressbar\Forms\Components\ProgressBarField;

ProgressBarField::make('progress')->live()->gradient('danger', 'success');
```

## Dashboard widget

Extend `ProgressBarWidget` and return the bar:

```php
use ManojKiran\FilamentProgressbar\ProgressBar;
use ManojKiran\FilamentProgressbar\Widgets\ProgressBarWidget;

class DiskUsageWidget extends ProgressBarWidget
{
    public function getProgressBar(): ProgressBar
    {
        return ProgressBar::make('disk')->circle()->value(72);   // read your real figure here
    }

    public function getHeading(): string
    {
        return 'Disk usage';
    }

    public function getPollingInterval(): ?string
    {
        return '5s';   // refresh every five seconds; the default is no polling
    }
}
```

The bar animates to the new value each time Livewire refreshes the widget.

## Blade

The object is `Htmlable`, so it can be printed directly, or you can use the component:

```blade
<x-filament-progressbar::progress-bar :value="72" shape="circle" color="success" label="Disk" />
<x-filament-progressbar::progress-bar :value="4" preset="ring" :options="['range' => [0, 10]]" />
<x-filament-progressbar::progress-bar :bar="$bar" />
```

The props are `bar`, `value`, `shape`, `preset`, `color`, `min`, `max`, `label` and `options` (an array in the format
`with()` takes). `bar` passes a ready-made `ProgressBar` and makes the others unnecessary.
