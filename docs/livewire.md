---
title: Livewire control
nav_order: 7
---

# Livewire control

Use the `ControlsProgressBars` trait in any Livewire component, such as a page or a widget, to move a bar from PHP:

```php
use ManojKiran\FilamentProgressbar\Concerns\ControlsProgressBars;

class ImportPage extends Page
{
    use ControlsProgressBars;

    public function start(): void
    {
        $this->progressBar('upload')->reset()->animate(90, duration: 2000)->text('Almost there');
    }
}
```

`progressBar($id)` returns a chainable control with `animate`, `set`, `reset`, `stop`, `pause`, `resume` and `text`. Each
call is sent to the browser as an event, so the bar moves without a re-render.

`animate($value, $duration, $easing, $delay)` takes milliseconds for the duration and the delay, and every argument
after the value is optional: `->animate(90, delay: 500)` waits half a second and then uses the bar's own duration.

The one-call helpers still work: `animateProgressBar('upload', 90)`, and also `set`, `reset`, `stop`, `pause`,
`resume` and `setProgressBarText`.

The id is the bar's id. Entries, columns and fields have a stable default one; set `barId()` to choose your own (see
[Building a bar]({% link php-api.md %}#ids)).
